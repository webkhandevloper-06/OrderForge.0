# OrderForge final audit checklist

Use the [laptop setup](LAPTOP_SETUP.md) for installation. This checklist is a sign-off aid. Mark a check only after executing it and recording the environment, result and evidence. Run write and concurrency checks on the isolated database so the faculty demonstration begins with the fresh seed.

## Installation and security

- [ ] Clone the private repository and check the release commit, working tree and required offline assets.
- [ ] Run setup preflight and provisioning on a clean laptop or isolated instance. Rerun and confirm existing data and administrator remain intact.
- [ ] Verify Apache syntax and virtual host. Confirm the document root is public/ and access is loopback-only. Confirm the private config, SQL, Git metadata and directory listings are inaccessible over HTTP.
- [ ] Verify the dedicated account can read and change the OrderForge records it needs and cannot create tables or access unrelated schemas.
- [ ] Verify ignored config, secrets, temporary captures and logs remain absent from both current Git files and new commits.
- [ ] Sign in as admin and staff with separate accounts. Check invalid login, logout, session regeneration and no access to protected pages while signed out.
- [ ] Review CSRF rejection, prepared SQL, role checks, output escaping, input validation and safe error messages. Verify staff cannot perform admin-only actions.

## Operational modules and database integrity

- [ ] Dashboard counts, pending orders, deadlines, production, revenue, low-stock alerts and visitor count match the database.
- [ ] Categories, products, customers and materials support intended create, read, update, search and delete flows. Product metadata and recipes persist.
- [ ] Inventory adjustments maintain physical, reserved and available quantities and record movements. Negative or over-reserving updates are rejected.
- [ ] Create a multi-product order. Verify delivery date, exact price preview, reservation, production requirements and repeated-submit protection.
- [ ] Submit competing orders and confirm row locks prevent duplicate allocation. Force an invalid multi-line request and verify rollback of every line and stock change.
- [ ] Process partial and complete production. Verify material estimates decrease, stock is reserved for the correct order and readiness changes only after completion.
- [ ] Cancel a partially completed order. Verify reservations release, completed stock stays available and the remaining task closes.
- [ ] Dispatch a ready order exactly once. Reject premature and duplicate dispatch. Verify invoice uniqueness, stock deduction and transaction rollback on failure.
- [ ] Check invoice line prices, total, snapshots, two-decimal INR and print layout. Verify the academic non-GST limitation is visible.
- [ ] Confirm reports match invoices and styled catalogue and sales XML parse. Verify settings updates, audit-log visibility and relevant audit rows.
- [ ] Verify InnoDB relationships and constraints. Reconcile products against stock movement totals and live order-item reservations.

## Reproducible NovaCraft acceptance

- [ ] Start with Wooden Chair NCF-001 at 50 physical, 20 reserved by a real ready order and 30 available.
- [ ] Request 100 chairs at INR 1,200 each. Check 30 newly reserved and 70 planned.
- [ ] Verify 1.260 m3 wood and 840 screws for the 70 remaining chairs. Post 35 then 35 units and verify the order becomes ready.
- [ ] Dispatch the 100-chair order. Verify INR 120,000, 20 physical, 20 reserved for the original order and zero available.
- [ ] Confirm the dashboard, reports and XML reflect the issued invoice. Use the isolated suite for repeated runs.

## Syllabus, design and offline demo

- [ ] Demonstrate HTML forms, tables, lists, external/internal/inline CSS, vanilla JS arithmetic, DOM events, timers, regex validation and Fetch.
- [ ] Demonstrate PHP arithmetic, strings, arrays, regex, OOP, sessions, visitor counter and PDO CRUD/search.
- [ ] Run matrix addition and transpose for sales and matrix multiplication for material requirements. Verify XML and its stylesheet instruction. Use [syllabus mapping](SYLLABUS_MAPPING.md) for exact source locations.
- [ ] Check dark and light themes, saved preference across reloads and white light-mode inputs. Check keyboard focus and confirmations.
- [ ] Review major pages at desktop, tablet and phone widths. Check sidebar, table scrolling, charts, forms and touch controls.
- [ ] Scroll the four 3D beats. Check reduced motion, static switch and WebGL fallback. Record measured browser, device, rendering backend and fps rather than assuming a target.
- [ ] Disconnect internet and run the landing, sign-in, order preview, styled XML and invoice print steps with XAMPP running.
- [ ] Run PHP lint, browser JavaScript syntax/console checks and Git whitespace checks. Record automated and manual results separately.
