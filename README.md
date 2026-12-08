# OrderForge.0

Smart Inventory, Production, Order and Billing Management System for the BCSL504 Web Technology Project.

## Local development setup

OrderForge manages inventory, production, orders and invoices for small-scale manufacturers and wholesalers. **From Order to Production.** This is a BCSL504 Web Technology Laboratory project at BMS Institute of Technology and Management.

The checkout lives at `C:\dev\OrderForge`, outside `C:\xampp\htdocs`. Apache serves only `public/` for `orderforge.test`. Keep private configuration, database files, and backups outside `public/`.

The verified XAMPP environment uses PHP 8.5.13, Apache 2.4.71, MariaDB 10.11.19, and Git 2.56.1.

For a second Windows laptop, follow the [laptop setup guide](docs/LAPTOP_SETUP.md). It covers cloning, the interactive `bin/setup-laptop.ps1` installer, the Apache and hosts steps, and offline verification. Use the [final audit checklist](docs/FINAL_AUDIT.md) for demonstration sign-off.

### Provision a new NovaCraft demonstration database

With XAMPP MariaDB running, open PowerShell in `C:\dev\OrderForge`. Enter your **existing MariaDB administrator** credentials in the local prompt. The installer checks that the database, account, and private config are absent. It creates `orderforge_db`, installs the schema and fixtures, generates a random application password, and stores it in ignored `config/local.php`. The local application account receives SELECT, INSERT, UPDATE and DELETE only.

```powershell
Set-Location C:\dev\OrderForge
$dbAdmin = Get-Credential -UserName 'root' -Message 'Existing MariaDB administrator credentials'
if ($null -eq $dbAdmin) { throw 'MariaDB credential prompt cancelled.' }
try {
    [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($dbAdmin.GetNetworkCredential().Password)) |
        & C:\xampp\php\php.exe bin/install.php provision $dbAdmin.UserName
    if ($LASTEXITCODE -ne 0) { throw 'OrderForge provisioning did not complete.' }
} finally {
    Remove-Variable dbAdmin
}
```

Use your real MariaDB administrator username if it differs. The prompt passes the password directly to PHP without displaying it. Do not run the base64 expression by itself. If provisioning reports an existing database or account, leave it intact. A partially completed installation may also leave database objects for the administrator to inspect.

For a database already created and configured privately, `& C:\xampp\php\php.exe bin/install.php demo` installs NovaCraft fixtures only into an empty business database with default settings. This mode needs schema privileges. Use `schema` for an empty install, or run `& C:\xampp\php\php.exe bin/install.php upgrade` with a separately configured installer account for an existing installation. Back up an existing database before upgrading. The upgrade adds missing schema fields and preserves its records. See [database details](docs/DATABASE.md).

### Initialize the OrderForge administrator

After database provisioning, create the separate application login. Use a password of 12 to 72 ASCII bytes in Windows PowerShell. This password is hashed before storage.

```powershell
$credential = Get-Credential -UserName 'orderforge_admin' -Message 'Choose the new OrderForge administrator password'
if ($null -eq $credential) { throw 'OrderForge credential prompt cancelled.' }
try {
    $credential.GetNetworkCredential().Password |
        & C:\xampp\php\php.exe bin/install.php user orderforge_admin admin
    if ($LASTEXITCODE -ne 0) { throw 'OrderForge administrator creation did not complete.' }
} finally {
    Remove-Variable credential
}
```

For staff, use a new username and `staff` in place of the final role argument. Open the [landing page](http://orderforge.test/), [sign in](http://orderforge.test/?page=login), and verify the [dashboard](http://orderforge.test/?page=dashboard). NovaCraft starts with 50 Wooden Chairs in stock and an existing order reserving 20. Follow the [demo guide](docs/DEMO_GUIDE.md) to complete the scenario.

### Enable the local hostname when Apache is already configured

Open PowerShell **as Administrator**. Back up the hosts file with a unique suffix, then open it in Notepad.

```powershell
$hostsPath = Join-Path $env:SystemRoot 'System32\drivers\etc\hosts'
Copy-Item -LiteralPath $hostsPath -Destination ($hostsPath + '.orderforge-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.bak') -ErrorAction Stop
notepad.exe $hostsPath
```

In Notepad, add `127.0.0.1 orderforge.test` on its own line if it is missing. Save and close the editor, then run `ipconfig /flushdns` and open the landing URL. Use the Apache instructions below only for a machine without the virtual host already configured.


### Configure XAMPP on Windows if Phase 0 has not been applied

1. Back up each system file before editing it. Use an elevated editor for the hosts file and obtain approval before changing system configuration or starting or restarting services.
2. In `C:\xampp\apache\conf\httpd.conf`, ensure `Include conf/extra/httpd-vhosts.conf` is active. Replace `Listen 80` with the following lines.
   ```apache
   Listen 127.0.0.1:80
   Listen [::1]:80
   ```
3. In `C:\xampp\apache\conf\extra\httpd-ssl.conf`, replace `Listen 443` with the following lines.
   ```apache
   Listen 127.0.0.1:443
   Listen [::1]:443
   ```
4. Add these virtual hosts to `C:\xampp\apache\conf\extra\httpd-vhosts.conf`. Keep the localhost virtual host first so it remains the default on port 80. If a localhost virtual host already exists, reuse it.
   ```apache
   <VirtualHost *:80>
       ServerName localhost
       DocumentRoot "C:/xampp/htdocs"
   </VirtualHost>

   <VirtualHost *:80>
       ServerName orderforge.test
       DocumentRoot "C:/dev/OrderForge/public"

       <Directory "C:/dev/OrderForge/public">
           Options None
           AllowOverride None
           DirectoryIndex index.php
           Require ip 127.0.0.1 ::1
       </Directory>

       <LocationMatch "(?i)(?:^/(?:cgi-bin|php-cgi|phpmyadmin|licenses|webalizer|icons|examples|server-status|server-info)(?:/|$)|/\.[^/]+|\.(?:ini|sql|sqlite3?|db|bak|log)(?:/|$))">
           Require all denied
       </LocationMatch>
   </VirtualHost>
   ```
5. Add this line to `C:\Windows\System32\drivers\etc\hosts`.
   ```text
   127.0.0.1 orderforge.test
   ```
6. Validate Apache before starting or restarting it in the XAMPP Control Panel.
   ```powershell
   & C:\xampp\apache\bin\httpd.exe -t
   & C:\xampp\apache\bin\httpd.exe -S
   & C:\xampp\php\php.exe -l .\public\index.php
   ```
   Expect `Syntax OK`, `localhost` as the default host on port 80, and `orderforge.test` listed on port 80. Restore the backed-up configuration if validation fails.

### Verify the setup

Run these checks after Apache starts. Use `curl.exe -i` with each URL to see its status and response. Until the Windows hosts entry is in place, test OrderForge with `curl.exe --noproxy "*" --resolve orderforge.test:80:127.0.0.1 -i http://orderforge.test/`.

| URL | Expected result |
| --- | --- |
| `http://orderforge.test/` | HTTP 200 with the public landing page, independently of database setup |
| `http://orderforge.test/?page=login` | HTTP 200 after database setup, with a safe setup error (HTTP 503) while the connection is unavailable |
| `http://localhost/` | XAMPP dashboard, possibly after a redirect |
| `http://localhost/phpmyadmin/` | phpMyAdmin opens on localhost |
| `http://orderforge.test/.git/config` | HTTP 403 |
| `http://orderforge.test/.env` | HTTP 403 |
| `http://orderforge.test/config/database.php` | HTTP 404 when the file is outside `public/` |
| `http://orderforge.test/database/schema.sql` | HTTP 403 |
| `http://localhost/OrderForge/` and `http://localhost/OrderForge.0/` | HTTP 404 |

Use `netstat -ano -p TCP` to review listening addresses. Apache should listen on loopback for ports 80 and 443. MariaDB was observed listening on `0.0.0.0:3306` and `[::]:3306`, which includes all IPv4 and IPv6 interfaces. Phase 0 does not change MariaDB settings. For a local-only database, review existing client connections before separately approving a change to `bind-address=127.0.0.1` and a MariaDB restart.

Keep the Windows hosts entry and Apache configuration outside the repository. To roll back, restore the system file backups, validate Apache, and then restart Apache through XAMPP.

### Tests and project documentation

Run `powershell -NoProfile -ExecutionPolicy Bypass -File tests/verify.ps1` from the repository root for end-to-end HTTP checks with an isolated MariaDB instance. See the [test cases](docs/TEST_CASES.md) for results and manual checks.

Use `-Browser` with the test runner for Chromium checks when Chrome or Edge is installed. The public scene uses vendored Three.js 0.160.1, GSAP and ScrollTrigger 3.13.0, and Lenis 1.3.8. It can run offline. Mobile, reduced-motion and WebGL fallback modes use a static CSS assembly. See [vendor notices](public/assets/vendor/NOTICES.txt).

- [Project blueprint](docs/PROJECT_BLUEPRINT.md), [architecture](docs/ARCHITECTURE.md) and [database](docs/DATABASE.md)
- [Syllabus mapping](docs/SYLLABUS_MAPPING.md), [demo guide](docs/DEMO_GUIDE.md) and [viva preparation](docs/VIVA_PREPARATION.md)
- [Progress](docs/PROGRESS.md) and [known limitations](docs/KNOWN_LIMITATIONS.md)
- [Feature summary](docs/FEATURE_SUMMARY.md)
