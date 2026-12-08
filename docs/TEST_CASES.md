# Test cases

Run the smoke and integration suites from the repository root.

```powershell
& C:\xampp\php\php.exe tests/integration.php
powershell -NoProfile -ExecutionPolicy Bypass -File tests/verify.ps1
powershell -NoProfile -ExecutionPolicy Bypass -File tests/verify.ps1 -Browser
Get-ChildItem app,public,bin,config,tests -Recurse -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
git diff --check
```

The PowerShell runner starts separate MariaDB and PHP processes on loopback with generated credentials, a fresh orderforge_verify schema and workspace-only data and sessions. It ends both processes and removes its run directory afterward. It uses no existing XAMPP database credentials.

| Case | Actual result |
| --- | --- |
| SQL schema, seed and CLI role creation | Passed with MariaDB 10.11.19 |
| Matrix addition, transpose, multiplication and fixed-point conversion | Passed |
| Login gate, invalid password, SQL injection, administrator and staff login, logout | Passed |
| CSRF, HTML output escaping, role enforcement | Passed |
| Catalogue and customer CRUD, exact price updates, settings and AJAX availability | Passed |
| 50 physical, 20 previously reserved, new order of 100 | Passed, reserved 30 and planned 70 |
| Material requirement and partial production | Passed, 87.500 m foil initially and ready after 70 units |
| Invalid movement, premature dispatch, overproduction and duplicate dispatch | Passed, mutations rejected |
| Failed multi-line order and simultaneous reservations | Passed, failed writes rolled back and two competing orders reserved 20 and 2 of 22 available units |
| Dispatch, stock deduction, exact multi-line invoice and invoice rendering | Passed, INR 9750.00 |
| Cancellation and partial-production cancellation | Passed, reservations released and manufactured stock retained |
| Catalogue and sales XML parsing, XML escaping and stylesheet instruction | Passed |
| Main authenticated routes | Passed, HTTP 200 with seeded data |
| Apache virtual host with temporary isolated DB configuration | Passed, sign-in and CSS HTTP 200, private config 404, schema and Git paths 403 |

## Final-polish regression

- The original suite passed before modifications. The expanded isolated MariaDB and HTTP suite passed after modifications, including a rerun of the additive upgrade, prepared catalogue search, delivery deadlines, repeat submissions with one stock reservation, and the 50/20/100 acceptance scenario through an INR 9750.00 invoice.
- Chromium headless passed the desktop and mobile layouts, workflow anchor, 3D loading and scroll progress, WebGL-loss fallback, reduced motion, login, mobile navigation, all eleven workspace navigation destinations, collapsible desktop sidebar, dynamic form preview, XML CSS and invoice PDF. The browser checked application JavaScript parsing and reported no console errors. Landing resources loaded from the same origin.
- The instrumented desktop scroll using SwiftShader software rendering measured approximately 8 requestAnimationFrame callbacks per second after instancing and resolution limits, versus 7 before. These figures describe the software test environment. Hardware-accelerated 60 fps remains unmeasured.
- Apache returned 200 for the public landing page and JavaScript module via the hostname override. Login and dashboard returned 503 because persistent database settings were absent. Apache returned 403 for Git and migration SQL and 404 for private configuration.

Use the [demo guide](DEMO_GUIDE.md) for visual review on the demonstration laptop and physical printing. Use `--resolve orderforge.test:80:127.0.0.1` for Apache curl checks while the hosts entry is pending.
