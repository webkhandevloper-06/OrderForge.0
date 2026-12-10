<?php
declare(strict_types=1);

final class Reports
{
    public function __construct(private readonly Database $db) {}

    public static function scale(array $revenues): array
    {
        $max = max(0, ...$revenues);
        if ($max === 0) {
            return ['step' => 10000, 'max' => 40000];
        }
        $scaleStep = 10 ** max(0, strlen((string) $max) - 2);
        $axisStep = intdiv($max - 1, 4 * $scaleStep) * $scaleStep + $scaleStep;
        return ['step' => $axisStep, 'max' => 4 * $axisStep];
    }

    public function overview(): array
    {
        return [
            'totals' => $this->db->one("SELECT
                (SELECT COALESCE(SUM(total_cents),0) FROM invoices) AS sales,
                (SELECT COUNT(*) FROM products) AS products,
                (SELECT COUNT(*) FROM customers) AS customers,
                (SELECT COUNT(*) FROM orders WHERE status IN ('production','ready')) AS pending,
                (SELECT COUNT(*) FROM orders WHERE status='ready') AS ready,
                (SELECT COALESCE(SUM(required_qty-completed_qty),0) FROM production_tasks WHERE status IN ('pending','in_progress')) AS production,
                COALESCE((SELECT visits FROM page_visits WHERE page='dashboard'),0) AS visits"),
            'stock' => $this->db->rows('SELECT sku,name,stock_unit,reorder_level,physical-reserved AS available FROM products
                WHERE physical-reserved <= reorder_level ORDER BY available,name LIMIT 6'),
            'deadlines' => $this->db->rows("SELECT o.id,c.name,o.delivery_date,o.status,o.delivery_date<CURRENT_DATE AS overdue
                FROM orders o JOIN customers c ON c.id=o.customer_id WHERE o.status IN ('production','ready')
                AND o.delivery_date IS NOT NULL ORDER BY o.delivery_date,o.id LIMIT 6"),
            'recent' => $this->db->rows('SELECT id,customer_name,total_cents,issued_at FROM invoices ORDER BY issued_at DESC,id DESC LIMIT 6'),
            'statuses' => array_column($this->db->rows('SELECT status,COUNT(*) AS total FROM orders GROUP BY status'),'total','status'),
        ];
    }

    public function sales(): array
    {
        $periods = [];
        $today = $this->db->query('SELECT CURRENT_DATE')->fetchColumn();
        $calendar = (new DateTimeImmutable($today))->modify('first day of this month');
        for ($offset = 5; $offset >= 0; $offset--) {
            $periods[$calendar->modify("-$offset months")->format('Y-m')] = [0,0];
        }
        $split = [array_values($periods),array_values($periods)];
        $indexes = array_flip(array_keys($periods));
        $first = array_key_first($periods).'-01';
        $rows = $this->db->rows(
            "SELECT DATE_FORMAT(issued_at,'%Y-%m') AS month_key, DAY(issued_at)>15 AS late,
                COUNT(*) AS invoices, SUM(total_cents) AS revenue
             FROM invoices WHERE issued_at >= ? GROUP BY month_key,late",
            [$first]
        );
        foreach ($rows as $row) {
            if (isset($indexes[$row['month_key']])) {
                $split[(int) $row['late']][$indexes[$row['month_key']]] = [(int) $row['invoices'],(int) $row['revenue']];
            }
        }
        [$count,$revenue] = Matrix::transpose(Matrix::add(...$split));
        return ['month'=>array_keys($periods),'count'=>$count,'revenue'=>$revenue];
    }

    public function xml(string $kind): never
    {
        $data = $kind === 'catalogue'
            ? $this->db->rows('SELECT p.sku,p.name,c.name AS category,p.description,p.stock_unit,p.price_cents
                FROM products p JOIN categories c ON c.id=p.category_id ORDER BY p.name')
            : array_map(null,...array_values($this->sales()));
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0','UTF-8');
        $xml->writePi('xml-stylesheet','type="text/css" href="/assets/xml.css"');
        $xml->startElement($kind);
        foreach ($data as $row) {
            $xml->startElement($kind === 'catalogue' ? 'product' : 'month');
            if ($kind === 'catalogue') {
                $row['price_inr'] = decimal((int) $row['price_cents']);
                unset($row['price_cents']);
            } else {
                $row = ['period'=>$row[0],'invoices'=>$row[1],'revenue_inr'=>decimal($row[2])];
            }
            foreach ($row as $key => $value) {
                $xml->writeElement($key,(string) $value);
            }
            $xml->endElement();
        }
        $xml->endElement();
        header('Content-Type: application/xml; charset=UTF-8');
        echo $xml->outputMemory();
        exit;
    }
}
