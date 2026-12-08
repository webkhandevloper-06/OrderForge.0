# BCSL504 syllabus mapping

| Requirement | Implementation | Demonstration |
| --- | --- | --- |
| HTML5 semantic elements, forms and tables | app/layout.php, app/views.php | Open Orders, inspect header, main, nav, labelled controls and table headers, then create an order. |
| External CSS | public/assets/app.css, public/assets/xml.css | Inspect the workspace stylesheet and open Catalogue XML. |
| Internal and limited inline CSS | app/layout.php print style and app/views.php revenue bars | Print an invoice and inspect the monthly chart bar property. |
| JavaScript arithmetic | public/assets/app.js | Pick product quantities to preview stock split and exact INR total using BigInt. |
| DOM manipulation | public/assets/app.js | Add/remove order lines, toggle the mobile menu, filter rows and dismiss a toast. |
| Timers and dynamic styling | public/assets/app.js, public/assets/app.css | Watch the overview clock change and a notification dismiss. |
| JavaScript validation and regex | public/assets/app.js | Enter an invalid SKU or phone, then select the same product on two lines. |
| Fetch API | public/assets/app.js, public/index.php | Select a product and inspect the availability JSON request. |
| PHP arithmetic | app/bootstrap.php, app/Orders.php | Verify purchase quantities, decimal money conversion and invoice totals. |
| PHP arrays and strings | app/views.php, app/bootstrap.php | Review catalogue field maps, escaping and status label formatting. |
| PHP regex | app/bootstrap.php, app/Catalogue.php | Submit an invalid price, SKU or phone. |
| PHP visitor counter | public/index.php, app/views.php | Reload Overview and verify that Overview visits increases. |
| Matrix multiplication | app/Orders.php, app/Matrix.php | Create a shortage and see remaining quantities multiplied by recipe consumption. |
| Matrix addition and transpose | app/Reports.php, app/Matrix.php | Dispatch an order, then view Sales reports. The first-half and second-half monthly matrices are added and transposed to metric series. |
| Object-oriented PHP and PDO | app/Database.php, app/Catalogue.php, app/Orders.php, app/Reports.php | Follow a product save or dispatch from POST handler to a prepared statement. |
| Database CRUD | app/Catalogue.php, app/views.php | Add, view, edit and delete an unlinked category. |
| XML generation and CSS | app/Reports.php, public/assets/xml.css | Open Catalogue XML and Sales XML in the browser. Inspect the stylesheet processing instruction. |
