INSERT INTO categories (name) VALUES ('Garlands'),('Buntings'),('Confetti');
INSERT INTO products (category_id,sku,name,price_cents)
 SELECT id,'GAR-001','Metallic garlands',9500 FROM categories WHERE name='Garlands'
 UNION ALL SELECT id,'BUN-001','Decorative buntings',12500 FROM categories WHERE name='Buntings'
 UNION ALL SELECT id,'CON-001','Tissue confetti',4500 FROM categories WHERE name='Confetti';
INSERT INTO customers (name,email,phone,address) VALUES
 ('Marigold Celebration Supplies','orders@marigold.example','+91 55501 01010','Demo Market, Bengaluru'),
 ('Lantern Lane Wholesale','sales@lanternlane.example','+91 55501 02020','Demo Bazaar, Mysuru');
INSERT INTO materials (name,unit) VALUES ('Metallic foil','m'),('Cotton string','m'),('Tissue paper','kg');
INSERT INTO product_materials
 SELECT p.id,m.id,CASE p.sku WHEN 'GAR-001' THEN 1250 WHEN 'BUN-001' THEN 2000 ELSE 250 END
 FROM products p JOIN materials m ON (p.sku='GAR-001' AND m.name='Metallic foil')
 OR (p.sku='BUN-001' AND m.name='Cotton string') OR (p.sku='CON-001' AND m.name='Tissue paper');
