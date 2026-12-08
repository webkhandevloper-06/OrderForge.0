# Known limitations

- Designed for a local academic environment. XAMPP setup uses HTTP for the application virtual host. Production hosting requires additional operational security and TLS setup.
- A Windows hosts entry is needed for ordinary browser resolution of orderforge.test. A curl hostname override works for local HTTP checks.
- The dashboard compares available stock to each product's reorder level. Upcoming deadlines require delivery dates on orders.
- The landing uses a static fallback on mobile, with reduced motion, or when WebGL is unavailable. Desktop visitors can also choose the static view.
- The target MariaDB database and its credentials must be provisioned. Integration tests use a disposable instance with generated test-only credentials.
- Raw materials are planning estimates based on current recipes. Material stock, purchasing, waste and recipe history are outside the current scope.
- Invoices are academic demonstrations. Tax computation, payments, credit notes and GST compliance are outside the current scope.
- Accounts are created through the CLI. Password reset and user administration UI are outside the current scope.
- Sales charts show six months. The audit view and movement panel show the latest 200 and 50 entries respectively.
- Physical printer output depends on local printer settings. The test cases distinguish automated browser print rendering from manual demonstration checks.
