# Test cases

Run the smoke and integration suites from the repository root.

```powershell
& C:\xampp\php\php.exe tests/integration.php
powershell -NoProfile -ExecutionPolicy Bypass -File tests/verify.ps1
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

Manual browser verification: follow [DEMO_GUIDE.md](DEMO_GUIDE.md) and check responsive navigation, dynamic form controls, filtering, visual chart rendering, browser XML styling and print output. Use `--resolve orderforge.test:80:127.0.0.1` for Apache curl checks when the hosts entry is pending.
