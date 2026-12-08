# Database

The installer targets the MariaDB database named in config/local.php. Create the database and its account before running it. See [README](../README.md) for commands. All tables use InnoDB and the database should use utf8mb4.

| Tables | Purpose |
| --- | --- |
| users | Hashed credentials and admin or staff role |
| categories, products | Product catalogue, exact price, physical and reserved quantities |
| customers | Customer identity and contact details |
| orders, order_items | Customer, creator, status, optional delivery date, actor-scoped request token, and product name and price snapshots |
| production_tasks | One active requirement record per shortage line and its cumulative completion |
| stock_movements | Signed physical and reservation deltas with actor, reason and optional order |
| materials, product_materials | Units and bill-of-materials consumption per product |
| invoices, invoice_items | Unique order reference, captured business and customer details and exact totals |
| page_visits | Atomic server-side overview hit count |
| settings | Singleton invoice business profile |
| audit_logs | Actor, operation, record reference and timestamp |

Amounts are integer hundredths of INR. Recipes use integer thousandths of the material unit. No float participates in calculating persisted invoices. Available stock equals physical minus reserved, and both DB constraints and the order service prevent impossible balances. Foreign keys protect linked history. Product deletion also requires zero physical stock. A UNIQUE constraint on the invoice order ID protects against duplicate invoices.

NovaCraft demo data creates product descriptions, stock units, reorder levels, customers and recipes. The fixture installer records opening inventory with stock movements and creates valid sales and production history using the existing order service. Demo seeding requires an empty business database with the default settings profile. The fixture actor is used only for audit and stock history and has a disabled password. Initialize the real application administrator separately.

After installation, the web account needs SELECT, INSERT, UPDATE and DELETE on the OrderForge schema. An installer account also needs CREATE, ALTER, INDEX and REFERENCES there. A database administrator can use a separate installer configuration via ORDERFORGE_CONFIG. Never place secrets or SQL files under public/.

For existing data, take a backup and run `bin/install.php upgrade` using the full XAMPP PHP path and installer privileges. The upgrade can be rerun. It adds missing delivery and product metadata fields, retaining existing records. The dashboard shows outstanding dated orders and calculates overdue status using the database date. The fresh-database provision command uses administrator privileges for DDL and assigns only schema-scoped DML privileges to the loopback application account.
