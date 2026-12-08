# OrderForge feature summary

## Problem and objectives

Small manufacturers and wholesalers often track customer orders, available stock, work in progress and sales in different records. Physical stock can include units already promised to a customer. Manual reconciliation can overcommit the same inventory, hide production shortages or delay billing.

OrderForge connects order capture to inventory reservation, production planning, dispatch and billing. It gives staff a common view of deadlines and remaining work, and gives administrators a record of stock movements and business activity.

## Proposed system

- Public workflow walkthrough with a procedural manufacturing assembly and a static accessible fallback.
- Role-based workspace covering products, categories, customers, inventory, materials, orders, production, invoices, reports, business settings and audit history.
- Transactional reservation checks available inventory and creates production tasks for shortages. Recorded output adds units to physical stock and reserves them for the originating order.
- Material demand uses matrix multiplication. Monthly sales use matrix addition and transpose. Orders gain optional delivery dates with outstanding deadlines in the dashboard.
- A database-backed request token makes repeated order confirmation safe. The order status and unique invoice relationship protect dispatch from duplication.

## Architecture and data

HTML5/PHP templates, CSS3 and vanilla JavaScript provide the interface. PHP services use prepared PDO statements against MariaDB. XMLWriter generates CSS-styled exports. XAMPP serves the public document root. Pinned Three.js, GSAP, ScrollTrigger and Lenis enhance the public story.

Customers have many orders. Orders have several product lines and a shortage line can have one production task. Product recipes connect products and materials. Orders can own one invoice containing price and description snapshots. Stock movements and audit entries reference their actors.

## Verification and demonstration

The NovaCraft Furniture fixture includes 15 products across six categories, ten fictional customers, nine materials, three past invoices, a cabinet task in progress and a ready order reserving 20 Wooden Chairs. The isolated suite verifies authentication, CRUD, the 50/20/100 chair workflow, INR 120,000 billing, competing orders, duplicate confirmation and XML. See [test cases](TEST_CASES.md) and the [demo guide](DEMO_GUIDE.md).

## Future enhancements

Material inventory and purchasing, configurable replenishment policies, customer payment reconciliation, account administration and production capacity scheduling are useful extensions. The [known limitations](KNOWN_LIMITATIONS.md) document the boundaries of the academic build.
