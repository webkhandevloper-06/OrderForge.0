# BCSL504 syllabus mapping

| Concept | Source and implementation | Viva demonstration |
| --- | --- | --- |
| Semantic HTML, forms, tables and lists | app/landing.php uses header, nav, main, section, footer, dl and ol. app/layout.php provides shared regions. app/views.php::table() renders table headers and the new-order view renders labelled fields. | Navigate from the public workflow to New order and inspect its controls and table headings. |
| External CSS | public/assets/landing.css, app.css, workspace.css and xml.css style the public story, workspace and XML documents. | Inspect stylesheets in browser developer tools. |
| Internal and limited inline CSS | app/layout.php defines print rules in a style element. app/views.php supplies the revenue bar percentage as a numeric CSS custom property. | Compare the workspace and print styles. Inspect a revenue bar. |
| Responsive CSS | public/assets/landing.css and app.css adapt the public hero, tables and navigation. workspace.css updates metric cards and sidebar. | Switch from desktop to phone width and open Menu. |
| JavaScript arithmetic | public/assets/app.js order-form refresh computes stock split and exact preview totals with BigInt. | Set quantity above available stock and show the shortage and total. |
| DOM manipulation and events | public/assets/app.js handles the add/remove controls, filters, form events, dialogs, menu, and toast. | Add a second order line, remove it and filter orders by status. |
| JavaScript validation and regex | public/assets/app.js installs SKU/phone patterns and duplicate-product validation. | Type an invalid SKU and try choosing the same product twice. |
| JavaScript timers and dynamic text size/colour | public/assets/app.js tick() uses setInterval, toggles the clock class, and uses setTimeout for toasts. public/assets/workspace.css gives the clock two text sizes and colours. | Watch the overview clock and dismiss a toast. |
| Fetch API | public/assets/app.js fetches the selected product's stock and price. public/index.php validates the authenticated availability request and emits JSON. | Inspect the network request after choosing a product. |
| PHP arithmetic | app/bootstrap.php amount() and decimal() convert exact minor units. app/Orders.php::finish() multiplies quantities by integer prices. | Dispatch a two-product order and check invoice arithmetic. |
| PHP arrays and strings | app/views.php constructs metric/field maps. app/bootstrap.php e() escapes text and url() builds a query string. | Inspect status labels and follow an order detail link. |
| PHP pattern matching and regex | app/bootstrap.php field() and amount(), app/Catalogue.php::pattern(), app/actions.php order validation. | Submit malformed prices, SKU/phone or delivery dates. |
| PHP visitor counter | public/index.php upserts page_visits. app/Reports.php::overview() retrieves the count. | Reload Overview and check that Overview visits increases. |
| OOP PHP and PDO | app/Database.php::connect()/query(), app/Catalogue.php, app/Orders.php and app/Reports.php. | Trace a product save to the prepared PDO statement. |
| Sessions, roles and CSRF | public/index.php initializes and validates sessions. app/actions.php verifies password hashes, regenerates the session and enforces roles. | Sign in as staff and verify that administrator settings are blocked. |
| Matrix multiplication | app/Orders.php::materials() multiplies remaining production quantities by the recipe matrix via app/Matrix.php::multiply(). | For 70 remaining Wooden Chairs, verify 1.260 m3 of wood and 840 screws. |
| Matrix addition and transpose | app/Reports.php::sales() adds half-month matrices and transposes the result to monthly count and revenue series via app/Matrix.php. | Dispatch an order and verify revenue on Sales reports and Sales XML. |
| Database insert, retrieve, update, delete and search | app/Catalogue.php::save()/search(), app/views.php catalogue screens, app/Database.php::query(). | Create a category, submit a Search, edit it and delete it while unlinked. |
| Relational data | database/schema.sql links customers, orders, products, production tasks and invoices. app/Orders.php preserves these links transactionally. | Follow an order through production to its invoice. |
| Structured XML, generation, stylesheet PI and valid export | app/Reports.php::xml() generates catalogue and sales documents via XMLWriter and references public/assets/xml.css. tests/integration.php parses both documents. | Open Catalogue XML, inspect source for the processing instruction, and show the styled document. |
