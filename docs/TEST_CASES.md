# Test cases

Run the smoke and integration suites from the repository root.

```powershell
& C:\xampp\php\php.exe tests/integration.php
powershell -NoProfile -ExecutionPolicy Bypass -File tests/verify.ps1
powershell -NoProfile -ExecutionPolicy Bypass -File tests/verify.ps1 -Browser
Get-ChildItem app,public,bin,config,tests -Recurse -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
git diff --check
```

The runner starts separate MariaDB and PHP processes on loopback with generated credentials, a fresh orderforge_verify schema and workspace-only data and sessions. It also exercises the exact permanent provision command against an orderforge_db schema inside that isolated server. Neither schema uses the running XAMPP MariaDB instance. The runner ends the test processes and removes their data.

| Case | Actual result |
| --- | --- |
| SQL schema, seed and CLI role creation | Passed with MariaDB 10.11.19 |
| Provision command and privileges | Passed on isolated MariaDB. The dedicated loopback user accessed the populated database and was denied CREATE TABLE. |
| NovaCraft fixture integrity | Passed for all 15 SKUs and exact prices and stocks, six categories, ten example.com customers, nine materials, three historical invoices in separate months, a partial cabinet task, and reconciled stock movements and reservations. |
| Matrix addition, transpose, multiplication and fixed-point conversion | Passed |
| Login gate, invalid password, SQL injection, administrator and staff login, logout | Passed |
| CSRF, HTML output escaping, role enforcement | Passed |
| Catalogue and customer CRUD, exact price updates, settings and AJAX availability | Passed |
| 50 physical, 20 previously reserved, new order of 100 | Passed, reserved 30 and planned 70 |
| Material requirement and partial production | Passed, 1.260 m3 of wood initially and ready after two 35-chair production updates |
| Invalid movement, premature dispatch, overproduction and duplicate dispatch | Passed, mutations rejected |
| Failed multi-line order and simultaneous reservations | Passed, failed writes rolled back and two competing orders reserved 20 and 2 of 22 available units |
| Dispatch, stock deduction, exact invoice and print rendering | Passed, INR 120,000 for 100 chairs, with the original 20-chair reservation intact |
| Cancellation and partial-production cancellation | Passed, reservations released and manufactured stock retained |
| Catalogue and sales XML parsing, XML escaping and stylesheet instruction | Passed |
| Main authenticated routes | Passed, HTTP 200 with seeded data |
| Apache virtual host | Public landing and local scene module returned 200 via hostname override. Login and dashboard remained 503 because the permanent private config was absent. Git and schema were denied and private config returned 404. |

## Browser acceptance and performance

- Chromium headless passed desktop and mobile layouts, workflow anchors, scroll progress, WebGL context loss, reduced motion, the static-view switch and its reload persistence, login, all eleven workspace navigation destinations, live order preview, XML styling and invoice PDF. JavaScript parsed and there were no browser console errors. All landing requests used the local origin.
- A 1.5-second scroll sample on AMD Radeon RX Vega 11 through ANGLE Direct3D11 measured 60 requestAnimationFrame callbacks per second. SwiftShader software rendering measured 6 fps in the same check. These are measurements on the test machine and browser, not guarantees for other systems.

Use the [demo guide](DEMO_GUIDE.md) for visual review on the demonstration laptop and physical printing. Use `--resolve orderforge.test:80:127.0.0.1` for Apache curl checks while the hosts entry is pending.
