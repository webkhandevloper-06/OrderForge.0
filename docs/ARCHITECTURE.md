# Architecture

Apache exposes only public/. The root PHP entry point uses query-string routing, so no new rewrite or Apache configuration is needed. HTML responses come from shared PHP views, with local CSS and vanilla JavaScript.

| File | Responsibility |
| --- | --- |
| public/index.php | Session setup, route allowlist, authentication, CSRF, errors and availability JSON |
| app/actions.php | POST input, role checks and redirect-after-write |
| app/Database.php | PDO prepared execution, transaction boundary and auditing |
| app/Catalogue.php | Master-data and recipe updates from allowlisted tables and fields |
| app/Orders.php | Inventory ledger, reservations, production, transitions and invoices |
| app/Reports.php | Sales consolidation and XML output |
| app/Matrix.php | Dimension-checked matrix operations |
| app/views.php, app/layout.php | Escaped HTML rendering, forms and navigation |
| public/assets/ | UI, print, browser interactions and XML stylesheet |
| config/local.php | Ignored local connection settings |
| app/landing.php, public/assets/landing* | Database-independent public story, native fallback and desktop-only spatial enhancement |
| database/migrations/001-order-workflow.sql | Additive upgrade for delivery dates and duplicate order confirmation |

An authenticated role is read from the database on every request. Administrators maintain master data, stock adjustments, settings and audit visibility. Staff can maintain customers and operate orders, production and dispatch. Both roles can view business data. Account initialization runs through the CLI.

Order lifecycle: creation becomes ready when entirely reserved, or production when a shortage exists. Recording the last missing quantity makes the order ready. Dispatch is allowed only from ready. Cancellation is allowed from ready or production. Dispatched and cancelled orders are terminal.

Order writes lock the owning order before changing its existing lines. Multi-product allocation and release acquire product rows in ascending ID order. Every inventory delta checks the resulting physical and reserved balances while holding the product row lock. Invoice rows, stock movements, status and audit changes commit together. Browser estimates are advisory and final prices and stock come from locked database rows.

The public route responds before opening a session or database connection. Private routes retain session authentication and CSRF. Public metrics are explicitly illustrative. The operations dashboard uses Reports::overview() and Reports::sales() for its live data. The new-order form uses an actor-scoped request token. A database uniqueness constraint ensures retry submissions return the existing order before touching inventory.
