<?php
declare(strict_types=1);

final class DemoFixtures
{
    private const OPENING_STOCK = ['NCF-001'=>50,'NCF-002'=>25,'NCF-003'=>18,'NCF-004'=>15,'NCF-005'=>10,'NCF-006'=>30,'NCF-007'=>80,'NCF-008'=>40,'NCF-009'=>12,'NCF-010'=>20,'NCF-011'=>35,'NCF-012'=>60,'NCF-013'=>25,'NCF-014'=>15,'NCF-015'=>20];

    public static function install(Database $db): void
    {
        $db->transaction(function () use ($db) {
            $profile = $db->one('SELECT business_name,business_address FROM settings WHERE id=1 FOR UPDATE');
            $existing = $db->query('SELECT EXISTS(SELECT 1 FROM categories) OR EXISTS(SELECT 1 FROM products)
                OR EXISTS(SELECT 1 FROM customers) OR EXISTS(SELECT 1 FROM materials) OR EXISTS(SELECT 1 FROM orders)')->fetchColumn();
            if ($existing || $profile['business_name'] !== 'OrderForge' || $profile['business_address'] !== 'Bengaluru, India') {
                throw new DomainException('Demo installation requires an empty business database with the default profile. Existing data was preserved.');
            }

            $db->pdo->exec(file_get_contents(dirname(__DIR__).'/database/seed.sql'));
            $db->query('UPDATE settings SET business_name=?,business_address=? WHERE id=1',
                ['NovaCraft Furniture','Bengaluru, Karnataka']);
            // Stock movements and invoices require a real actor. This fixture account has no usable login.
            $db->query("INSERT INTO users (username,password_hash,role) VALUES (?,'!','staff')",['novacraft-fixtures']);
            $actor = $db->id();
            $workflow = new Orders($db);
            $products = array_column($db->rows('SELECT sku,id FROM products'),'id','sku');
            $customers = array_column($db->rows('SELECT name,id FROM customers'),'id','name');
            $historicalSales = [
                ['Oakline Retail','NCF-004',3,3],
                ['Metro Office Solutions','NCF-003',5,2],
                ['Comfort Living Stores','NCF-014',2,1],
            ];
            $opening = self::OPENING_STOCK;
            foreach ($historicalSales as [,$sku,$quantity]) {
                $opening[$sku] += $quantity;
            }
            $opening['NCF-009'] -= 2; // Two cabinets are made by the open task below.
            foreach ($opening as $sku=>$quantity) {
                $workflow->adjust((int) $products[$sku],$actor,$quantity);
            }
            $db->query('UPDATE stock_movements SET created_at=DATE_SUB(NOW(),INTERVAL 4 MONTH)
                WHERE actor_id=? AND order_id IS NULL',[$actor]);
            foreach ($historicalSales as [$customer,$sku,$quantity,$monthsAgo]) {
                $order = $workflow->create((int) $customers[$customer],$actor,[(int) $products[$sku]=>$quantity]);
                $invoice = $workflow->finish($order,$actor,true);
                $db->query('UPDATE orders SET created_at=DATE_SUB(NOW(),INTERVAL ? MONTH) WHERE id=?',[$monthsAgo,$order]);
                $db->query('UPDATE invoices SET issued_at=DATE_SUB(NOW(),INTERVAL ? MONTH) WHERE id=?',[$monthsAgo,$invoice]);
                $db->query('UPDATE stock_movements SET created_at=DATE_SUB(NOW(),INTERVAL ? MONTH) WHERE order_id=?',[$monthsAgo,$order]);
            }
            $due = $db->query('SELECT DATE_ADD(CURRENT_DATE,INTERVAL 7 DAY)')->fetchColumn();
            $workflow->create((int) $customers['UrbanSpace Interiors'],$actor,[(int) $products['NCF-001']=>20],$due);
            $cabinet = $workflow->create((int) $customers['Maple Furniture Depot'],$actor,[(int) $products['NCF-009']=>14],$due);
            $task = $db->one('SELECT t.id FROM production_tasks t JOIN order_items i ON i.id=t.order_item_id WHERE i.order_id=?',[$cabinet]);
            $workflow->produce($cabinet,(int) $task['id'],$actor,2);
        });
    }
}
