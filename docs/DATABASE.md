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

Demo data creates catalogue, customers and recipes. Initial stock is zero so all subsequent movements can be tracked. Adjust opening stock using Inventory. The seed option is intended for a fresh empty database. It never creates application logins.

After installation, the web account needs SELECT, INSERT, UPDATE and DELETE on the OrderForge schema. An installer account also needs CREATE, ALTER, INDEX and REFERENCES there. A database administrator can use a separate installer configuration via ORDERFORGE_CONFIG. Never place secrets or SQL files under public/.

For existing data, take a backup and run `bin/install.php upgrade` using the full XAMPP PHP path and installer privileges. The upgrade can be rerun. Previous orders retain their data and have no assigned delivery date or submission token. The dashboard shows outstanding dated orders and calculates overdue status using the database date.
