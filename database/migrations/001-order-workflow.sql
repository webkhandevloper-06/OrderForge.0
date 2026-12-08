ALTER TABLE orders
 ADD COLUMN IF NOT EXISTS delivery_date DATE NULL,
 ADD COLUMN IF NOT EXISTS request_token CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
 ADD UNIQUE INDEX IF NOT EXISTS orders_actor_request (created_by,request_token),
 ADD INDEX IF NOT EXISTS orders_status_delivery (status,delivery_date);
