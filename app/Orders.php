<?php
declare(strict_types=1);

final class Orders
{
    public function __construct(private readonly Database $db) {}

    private function movement(int $product, ?int $order, int $actor, int $physical, int $reserved, string $reason): void
    {
        $stock = $this->db->one('SELECT physical,reserved FROM products WHERE id=? FOR UPDATE', [$product]);
        $nextPhysical = (int) $stock['physical'] + $physical;
        $nextReserved = (int) $stock['reserved'] + $reserved;
        if ($nextReserved < 0 || $nextPhysical < $nextReserved || $nextPhysical > 2147483647) {
            throw new DomainException('The movement exceeds available inventory.');
        }
        $this->db->query('UPDATE products SET physical=?,reserved=? WHERE id=?', [$nextPhysical,$nextReserved,$product]);
        $this->db->query(
            'INSERT INTO stock_movements (product_id,order_id,actor_id,physical_delta,reserved_delta,reason) VALUES (?,?,?,?,?,?)',
            [$product,$order,$actor,$physical,$reserved,$reason]
        );
    }

    public function adjust(int $product, int $actor, int $delta): void
    {
        if (!$delta || abs($delta) > 1000000) {
            throw new DomainException('Enter a stock adjustment between 1 and 1,000,000 units in either direction.');
        }
        $this->db->transaction(function () use ($product,$actor,$delta) {
            $this->movement($product,null,$actor,$delta,0,'adjustment');
            $this->db->audit($actor,'inventory.adjust',"Product $product: $delta");
        });
    }

    public function create(int $customer, int $actor, array $lines, ?string $delivery = null, ?string $request = null): int
    {
        if (!$lines || count($lines) > 50) {
            throw new DomainException('An order requires 1 to 50 distinct products.');
        }
        ksort($lines, SORT_NUMERIC);
        return $this->db->transaction(function () use ($customer,$actor,$lines,$delivery,$request) {
            try {
                $this->db->query("INSERT INTO orders (customer_id,created_by,status,delivery_date,request_token) VALUES (?,?,'ready',?,?)",
                    [$customer,$actor,$delivery,$request]);
            } catch (PDOException $error) {
                if ($request === null || (int) ($error->errorInfo[1] ?? 0) !== 1062) {
                    throw $error;
                }
                return (int) $this->db->one('SELECT id FROM orders WHERE created_by=? AND request_token=?',
                    [$actor,$request])['id'];
            }
            $order = $this->db->id();
            $needsProduction = false;
            foreach ($lines as $product => $quantity) {
                if (!is_int($quantity) || $quantity < 1 || $quantity > 1000000) {
                    throw new DomainException('Order quantities must be between 1 and 1,000,000.');
                }
                $stock = $this->db->one('SELECT * FROM products WHERE id=? FOR UPDATE', [$product]);
                $reserved = min($quantity, $stock['physical'] - $stock['reserved']);
                $this->db->query(
                    'INSERT INTO order_items (order_id,product_id,product_name,quantity,reserved,price_cents) VALUES (?,?,?,?,?,?)',
                    [$order,$product,$stock['name'],$quantity,$reserved,$stock['price_cents']]
                );
                $item = $this->db->id();
                if ($reserved) {
                    $this->movement((int) $product,$order,$actor,0,$reserved,'order reservation');
                }
                if ($quantity > $reserved) {
                    $needsProduction = true;
                    $this->db->query('INSERT INTO production_tasks (order_item_id,required_qty) VALUES (?,?)', [$item,$quantity-$reserved]);
                }
            }
            if ($needsProduction) {
                $this->db->query("UPDATE orders SET status='production' WHERE id=?", [$order]);
            }
            $this->db->audit($actor,'order.create',"Order $order");
            return $order;
        });
    }

    public function produce(int $order, int $task, int $actor, int $units): void
    {
        $this->db->transaction(function () use ($order,$task,$actor,$units) {
            $current = $this->db->one('SELECT status FROM orders WHERE id=? FOR UPDATE', [$order]);
            if ($current['status'] !== 'production') {
                throw new DomainException('Only an order in production can receive manufactured units.');
            }
            $row = $this->db->one(
                'SELECT t.*,i.product_id FROM production_tasks t JOIN order_items i ON i.id=t.order_item_id WHERE t.id=? AND i.order_id=? FOR UPDATE',
                [$task,$order]
            );
            $completed = $row['completed_qty'] + $units;
            if ($units < 1 || $completed > $row['required_qty']) {
                throw new DomainException('Enter a quantity within the remaining production requirement.');
            }
            $status = $completed === (int) $row['required_qty'] ? 'completed' : 'in_progress';
            $this->movement((int) $row['product_id'],$order,$actor,$units,$units,'production');
            $this->db->query('UPDATE order_items SET reserved=reserved+? WHERE id=?', [$units,$row['order_item_id']]);
            $this->db->query('UPDATE production_tasks SET completed_qty=?,status=? WHERE id=?', [$completed,$status,$task]);
            $pending = $this->db->query('SELECT COUNT(*) FROM order_items WHERE order_id=? AND reserved<quantity', [$order])->fetchColumn();
            if ((int) $pending === 0) {
                $this->db->query("UPDATE orders SET status='ready' WHERE id=?", [$order]);
            }
            $this->db->audit($actor,'production.record',"Task $task: $units units");
        });
    }

    public function finish(int $order, int $actor, bool $dispatch): ?int
    {
        return $this->db->transaction(function () use ($order,$actor,$dispatch) {
            $current = $this->db->one('SELECT * FROM orders WHERE id=? FOR UPDATE', [$order]);
            if ($dispatch ? $current['status'] !== 'ready' : !in_array($current['status'], ['ready','production'], true)) {
                throw new DomainException('This order cannot make that status transition.');
            }
            $items = $this->db->rows('SELECT * FROM order_items WHERE order_id=? ORDER BY product_id FOR UPDATE', [$order]);
            $total = 0;
            foreach ($items as $item) {
                $quantity = (int) $item['quantity'];
                $reserved = (int) $item['reserved'];
                if ($dispatch && $quantity !== $reserved) {
                    throw new DomainException('All ordered units must be reserved before dispatch.');
                }
                if ($reserved) {
                    $this->movement((int) $item['product_id'],$order,$actor,$dispatch ? -$quantity : 0,-$reserved,$dispatch ? 'dispatch' : 'cancellation');
                }
                $total += $quantity * (int) $item['price_cents'];
            }
            $this->db->query('UPDATE order_items SET reserved=0 WHERE order_id=?', [$order]);
            $this->db->query('UPDATE orders SET status=? WHERE id=?', [$dispatch ? 'dispatched' : 'cancelled',$order]);
            $this->db->audit($actor,$dispatch ? 'order.dispatch' : 'order.cancel',"Order $order");
            if (!$dispatch) {
                $this->db->query(
                    "UPDATE production_tasks t JOIN order_items i ON i.id=t.order_item_id SET t.status='cancelled' WHERE i.order_id=? AND t.status IN ('pending','in_progress')",
                    [$order]
                );
                return null;
            }
            $customer = $this->db->one('SELECT name,address FROM customers WHERE id=?', [$current['customer_id']]);
            $business = $this->db->one('SELECT business_name,business_address FROM settings WHERE id=1');
            $this->db->query(
                'INSERT INTO invoices (order_id,customer_name,customer_address,business_name,business_address,total_cents) VALUES (?,?,?,?,?,?)',
                [$order,$customer['name'],$customer['address'],$business['business_name'],$business['business_address'],$total]
            );
            $invoice = $this->db->id();
            foreach ($items as $item) {
                $this->db->query('INSERT INTO invoice_items (invoice_id,product_name,quantity,price_cents) VALUES (?,?,?,?)',
                    [$invoice,$item['product_name'],$item['quantity'],$item['price_cents']]);
            }
            return $invoice;
        });
    }

    public function materials(int $order): array
    {
        $tasks = $this->db->rows('SELECT i.product_id,t.required_qty-t.completed_qty AS remaining
            FROM production_tasks t JOIN order_items i ON i.id=t.order_item_id
            WHERE i.order_id=? AND t.status IN (\'pending\',\'in_progress\') ORDER BY i.product_id', [$order]);
        $materials = $this->db->rows('SELECT * FROM materials ORDER BY id');
        if (!$tasks || !$materials) {
            return [];
        }
        $recipes = [];
        foreach ($this->db->rows('SELECT * FROM product_materials') as $recipe) {
            $recipes[$recipe['product_id']][$recipe['material_id']] = (int) $recipe['milli_per_unit'];
        }
        $matrix = [];
        foreach ($tasks as $task) {
            $matrix[] = array_map(fn ($material) => $recipes[$task['product_id']][$material['id']] ?? 0, $materials);
        }
        $totals = Matrix::multiply([array_column($tasks,'remaining')], $matrix)[0];
        $result = [];
        foreach ($materials as $index => $material) {
            if ($totals[$index] > 0) {
                $result[] = ['name'=>$material['name'],'unit'=>$material['unit'],'amount'=>decimal($totals[$index],3)];
            }
        }
        return $result;
    }
}
