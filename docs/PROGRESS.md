# Progress

- Phase 0 verified in the existing checkout. Apache serves the public directory.
- Phase 1 started. The application uses a PHP front controller, PDO and InnoDB. Future milestones and actual test results are recorded below.
- Phases 1-6 implemented in the workspace. Schema, account initialization, all business modules, responsive UI and XML exports are ready for verification.
- Phase 7 completed. The repeatable isolated MariaDB and HTTP suite passed. It verifies the order-to-invoice journey, security gates, concurrent reservation, transaction rollback, XML, analytics and matrices. The test server uses workspace session storage after a sandbox permission failure with the XAMPP default path.
- Apache verification passed using a temporary connection to the isolated database. The sign-in page and CSS returned 200. The private config URL returned 404 and the Git and schema URLs returned 403. The temporary config was removed.
- Phase 8 completed. Setup, syllabus mapping, test cases, demonstration, viva and limitations are documented. Persistent local database setup and the Windows hosts entry remain machine-specific actions. Responsive layout, visual chart styling and physical print output were not checked in a browser.
- Final polish audit: the unchanged integration suite passed. Apache and MariaDB were running. The ignored database configuration was absent and Apache returned HTTP 503 for the old root route. Existing MariaDB administrator credentials are required for permanent provisioning.
- Added the public, database-independent landing route, local spatial dependencies, operational UI refinements, live dashboard summaries, deadline migration, retry-safe order submission and prepared catalogue search. The expanded isolated integration suite passed the full workflow and new regressions.
- Chromium checks passed for desktop WebGL and scrolling, mobile and reduced-motion fallback, authentication, navigation, live order form, styled XML and PDF output. JavaScript parsed and the console showed no errors. Instrumented headless software scroll measured 8 fps after scene optimization. Hardware performance remains unmeasured.
- Apache served the landing and module assets using a hostname override. The configured virtual host still needs the Windows hosts entry for normal resolution and private MariaDB settings for permanent access to login and dashboard. The isolated tests generated and removed their own credentials and data.
- Application and test milestone committed locally as 3f9b790. The final isolated HTTP rerun also verified that the schema upgrade can be run again after demo installation.

## NovaCraft final acceptance

- Replaced the demo records with NovaCraft Furniture in Bengaluru. The fixture includes 15 exact product price and stock pairs, six categories, ten fictional customers, nine raw materials, three prior sales, one partial cabinet task, and a valid 20-chair reservation. Existing business databases are protected from demo reseeding.
- Added and tested the local permanent-provisioning command on an isolated MariaDB server. It generates private configuration and a DML-only runtime account. The running XAMPP MariaDB instance still requires the user's administrator credential prompt. Its login and dashboard remain blocked until that setup completes.
- The fresh isolated seed, schema upgrade, acceptance scenario, PHP lint, browser JavaScript parsing and browser checks passed. The chair order reserved 30, planned and produced 70, dispatched 100, and invoiced INR 120,000. The original 20 chairs remained reserved.
- Chromium passed desktop and mobile checks, reduced motion, manual static mode, WebGL fallback, same-origin assets, XML styles and printing to PDF. The hardware probe measured 60 fps on AMD Radeon RX Vega 11 during the scroll sample. Software rendering measured 6 fps.

## Workspace theme and UI polish

- Added a dark-default Light/Dark switch to the workspace and sign-in navigation. The choice is stored in localStorage. Refined forms, tables, inventory badges, chart labels, dashboard cards and confirmations. Dashboard INR display uses Indian digit grouping while invoice and stored amounts retain their existing precision.
- The isolated database regression passed. Chromium verified theme persistence, both themes on all eleven workspace pages, mobile login and navigation, product controls, confirmation cancellation and submission, dashboard chart labels, styled XML and invoice PDF output without console errors.

## Product design refresh

- Consolidated the workspace styles into theme tokens and shared components. The light workspace uses white surfaces throughout the shell. The dark workspace uses layered slate surfaces. Added an original SVG mark and icon set plus locally hosted Inter Latin Variable 5.2.5 with its SIL Open Font License.
- Refined the navigation, dashboards, numeric tables, product forms, order preview, production visibility and sign-in. The public landing uses the same brand and typography, with its existing 3D and static modes.
- Live Chromium screenshots are available locally under `tmp/design-review/`. Run `powershell -NoProfile -ExecutionPolicy Bypass -File tests/verify.ps1 -Screenshots` to regenerate them from the isolated NovaCraft fixture. The directory is Git-ignored and contains no production records.
- Verified both themes across all eleven workspace pages, mobile and tablet navigation, password visibility, order estimates, confirmations, XML styling and invoice PDF. The existing isolated workflow suite, PHP lint and JavaScript parsing also passed. The final capture contains ten screenshots.

## Flagship design polish

- Compared the prior Chromium captures with the updated workspace. The baseline sales chart lacked an axis, the order line compressed pricing and stock into one sentence, and the landing machinery hid the conveyor and inspection stages. Before captures remain under ignored `tmp/flagship-before/` and updated Chromium captures under `tmp/design-review/`.
- Added a labelled INR sales axis and keyboard-accessible tooltips, segmented order status, a live order allocation breakdown, a status-based order timeline, inventory reorder levels, and clearer invoice metadata. The authenticated availability response exposes physical and reserved quantities only when the UI requests detail. Existing callers retain their response shape.
- Light and dark mode now declare explicit browser colour schemes. Tested normal Chromium and simulated Chromium auto darkening. The light sign-in inputs computed white and a sampled top-bar pixel stayed white under auto darkening. Browser extensions can independently restyle pages and were outside this test.
- Refined the local Three.js assembly with instanced rollers, beveled components and an inspection station. Updated 1.5-second scroll samples measured 60 fps in headless Chromium on AMD Radeon RX Vega 11 and 5 to 7 fps in SwiftShader software rendering. Static mode remains available. The permanent database was outside the isolated verification run.
- The invoice uses Indian digit grouping with two decimal places on its printed prices and total. Validation compares the underlying cents separately from the display. Chromium checked both themes across all eleven workspace pages and at dashboard widths of 1920, 1440, 1366, 1024, 768 and 390 pixels.

## Final version freeze and laptop portability

- Added a Windows preflight and interactive installer, a laptop setup guide and a final audit checklist. The installer writes a checkout-specific virtual-host snippet, provisions NovaCraft through the existing installer and skips credential prompts on a configured rerun. Apache configuration, hosts edits and service restarts are manual.
- The isolated verification passed preflight, fresh provisioning, administrator creation, a prompt-free rerun with an unchanged private config, DML-only account checks and syntax validation of the generated Apache snippet. The workflow suite also reconfirmed 50 physical, 20 already reserved, 30 newly reserved, 70 to produce and INR 120,000 invoiced. The permanent database was outside the tests.

## Interactive analytics and motion

- Overview and Sales Reports share the server-rendered six-month revenue series. Bar, line, area and revenue-share donut views switch locally and remember the selected mode. The bar remains available with JavaScript disabled. INR tooltips and legends use the server-formatted amounts.
- Added eased KPI counters with exact accessible totals, immediately updated order estimates with brief value transitions, animated allocation and production fills, and an inventory stock-mix indicator. Reduced motion skips animated values and entry effects.
- Chromium verified all four modes in both themes, preference persistence, keyboard tooltip focus, exact KPI completion, the zero-revenue donut fixture, reduced motion, and unchanged allocation amounts. The isolated database and workflow suite passed. The permanent database and public 3D scene were unchanged.

## Audit fixes and operational polish

- Preserved the active page context, error banner, and safely escaped submitted form values on authenticated POST validation (`422`) and constraint (`409`) errors in `public/index.php`, `app/layout.php`, and `app/views.php`, with safe fallback when a target record cannot be loaded.
- Added Edit and Remove controls to the Product recipes table on `materials`, clean whole-rupee zero-revenue Y-axis scaling via `Reports::scale()`, `COALESCE` around the dashboard visit-count scalar subquery, and safe failed-login audit logging (`auth.failed` without credentials) with progressive throttling in `app/actions.php`.
- Corrected `OrderForge` repository references in `README.md` and `docs/LAPTOP_SETUP.md`, and restored `docs/DATABASE.md` line endings without altering content.
- PHP syntax checks (22 files), `git diff --check`, and the full isolated `tests/verify.ps1 -Browser` suite passed with zero browser console errors (`60` fps hardware scroll RAF, `6` fps software). The permanent `orderforge_db` NovaCraft data and schema remained unchanged.

## Render deployment preparation

- Added `Dockerfile` (`php:8.3-apache`, 64-bit, `pdo_mysql`/`mbstring`/`xmlwriter`/`simplexml`), `.dockerignore`, `docker/apache-orderforge.conf` (serving `public/` only), `docker/entrypoint.sh` (binding Apache to `$PORT` without auto-seeding), and `docs/RENDER_DEPLOYMENT.md`.
- Updated `app/Database.php` to fall back to `ORDERFORGE_DB_*` environment variables and optional `ORDERFORGE_DB_SSL_CA` PDO TLS verification when `ORDERFORGE_CONFIG` and `config/local.php` are absent, preserving existing XAMPP behavior.
- Updated `app/bootstrap.php` and `public/index.php` (`is_https_request()`) to enable `Secure` session cookies behind trusted Render HTTPS proxy headers, and added `ORDERFORGE_DEMO_READONLY` protection in `app/actions.php` blocking all mutating POST actions (`403`) after CSRF validation while permitting `login`, `logout`, and `GET` views.
- PHP syntax checks (22 files), `git diff --check`, `bin/laptop-status.php database` (`configured`), Apache `httpd.exe -t` (`Syntax OK`), and the isolated `tests/verify.ps1 -Browser` suite (including env DB, TLS options, proxy HTTPS, and read-only HTTP tests) passed. Local Docker image build (`docker` CLI absent on host) and live Render deployment remain unexecuted.
