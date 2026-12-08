<?php
declare(strict_types=1);

final class Catalogue
{
    public const TABLES = [
        'categories'=>['name'=>'Name'],
        'products'=>['category_id'=>'Category','sku'=>'SKU','name'=>'Name','description'=>'Description',
            'stock_unit'=>'Stock unit','reorder_level'=>'Reorder level','price_cents'=>'Unit price (INR)'],
        'customers'=>['name'=>'Name','email'=>'Email','phone'=>'Phone','address'=>'Address'],
        'materials'=>['name'=>'Material','unit'=>'Unit'],
    ];

    public function __construct(private readonly Database $db) {}

    public function search(string $table, string $term): array
    {
        if (!isset(self::TABLES[$table])) {
            throw new DomainException('Invalid record type.');
        }
        if ($table === 'products') {
            return $this->db->rows("SELECT p.*,c.name AS category_name FROM products p
                JOIN categories c ON c.id=p.category_id WHERE LOCATE(?,CONCAT_WS(' ',p.name,p.sku,p.description,c.name))>0
                ORDER BY p.name",[$term]);
        }
        $columns = match ($table) {'customers'=>"CONCAT_WS(' ',name,email,phone,address)",'materials'=>"CONCAT_WS(' ',name,unit)",default=>'name'};
        return $this->db->rows("SELECT * FROM $table WHERE LOCATE(?,$columns)>0 ORDER BY name",[$term]);
    }

    public function save(string $table, int $id, int $actor, bool $delete): void
    {
        $fields = self::TABLES[$table] ?? throw new DomainException('Invalid record type.');
        $this->db->transaction(function () use ($fields,$table,$id,$actor,$delete) {
            if ($id) {
                $this->db->one("SELECT id FROM $table WHERE id=? FOR UPDATE",[$id]);
            }
            if ($delete) {
                if ($table === 'products') {
                    $product = $this->db->one('SELECT physical FROM products WHERE id=?',[$id]);
                    if ($product['physical'] > 0) {
                        throw new DomainException('Adjust physical stock to zero before deleting a product.');
                    }
                }
                $this->db->query("DELETE FROM $table WHERE id=?",[$id]);
            } else {
                $values = [];
                foreach ($fields as $key => $label) {
                    $values[] = $this->value($key);
                }
                $columns = array_keys($fields);
                if ($id) {
                    $assignments = implode(',',array_map(fn ($column) => "$column=?", $columns));
                    $this->db->query("UPDATE $table SET $assignments WHERE id=?",[...$values,$id]);
                } else {
                    $names = implode(',',$columns);
                    $slots = implode(',',array_fill(0,count($values),'?'));
                    $this->db->query("INSERT INTO $table ($names) VALUES ($slots)",$values);
                    $id = $this->db->id();
                }
            }
            $this->db->audit($actor,$delete ? "$table.delete" : "$table.save","Record $id");
        });
    }

    private function value(string $key): mixed
    {
        return match ($key) {
            'category_id' => whole($_POST[$key] ?? null),
            'price_cents' => amount(field($key,10)),
            'description' => field($key,255,true),
            'stock_unit' => field($key,24,true) ?: 'piece',
            'reorder_level' => whole($_POST[$key] ?? 5,0,1000000),
            'sku' => $this->pattern(strtoupper(field($key,40)), '/\A[A-Z0-9][A-Z0-9._-]*\z/', 'Enter a valid SKU.'),
            'email' => filter_var(field($key,254),FILTER_VALIDATE_EMAIL) ?: throw new DomainException('Enter a valid email.'),
            'phone' => $this->pattern(field($key,30), '/\A[+0-9][0-9 ()-]{5,29}\z/', 'Enter a valid phone number.'),
            'address' => field($key,255),
            'unit' => field($key,24),
            default => field($key,isset($_POST['category_id']) || isset($_POST['email']) || isset($_POST['unit']) ? 140 : 100),
        };
    }

    private function pattern(string $value, string $pattern, string $message): string
    {
        return preg_match($pattern,$value) ? $value : throw new DomainException($message);
    }

    public function recipe(int $actor, int $product, int $material, int $milli): void
    {
        $this->db->transaction(function () use ($actor,$product,$material,$milli) {
            $this->db->one('SELECT id FROM products WHERE id=? FOR UPDATE',[$product]);
            $this->db->one('SELECT id FROM materials WHERE id=?',[$material]);
            if ($milli === 0) {
                $this->db->query('DELETE FROM product_materials WHERE product_id=? AND material_id=?',[$product,$material]);
            } else {
                $this->db->query(
                    'INSERT INTO product_materials VALUES (?,?,?) ON DUPLICATE KEY UPDATE milli_per_unit=VALUES(milli_per_unit)',
                    [$product,$material,$milli]
                );
            }
            $this->db->audit($actor,'recipe.save',"Product $product, material $material");
        });
    }
}
