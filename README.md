# OrderForge.0

Smart Inventory, Production, Order and Billing Management System for the BCSL504 Web Technology Project.

## Local development setup

OrderForge manages inventory, production, orders and invoices for small-scale manufacturers and wholesalers. **From Order to Production.** This is a BCSL504 Web Technology Laboratory project at BMS Institute of Technology and Management.

The checkout lives at `C:\dev\OrderForge`, outside `C:\xampp\htdocs`. Apache serves only `public/` for `orderforge.test`. Keep private configuration, database files, and backups outside `public/`.

The verified XAMPP environment uses PHP 8.5.13, Apache 2.4.71, MariaDB 10.11.19, and Git 2.56.1.

### Install the application database

1. Connect to MariaDB using your existing database administrator account. Use the password prompt or phpMyAdmin. Run the following SQL after replacing the password placeholder with your own strong password. Run this setup against a new OrderForge database.

   ```sql
   CREATE DATABASE orderforge_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'orderforge_app'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_YOUR_OWN_PASSWORD';
   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
     ON orderforge_db.* TO 'orderforge_app'@'127.0.0.1';
   ```

2. Copy `config/database.example.php` to `config/local.php` and enter the actual database settings. Git ignores this local file.

3. From `C:\dev\OrderForge`, install tables and fictional demo catalogue, customers and recipes. Use `schema` instead of `demo` for empty business records.

   ```powershell
   & C:\xampp\php\php.exe bin/install.php demo
   ```

4. Create the first administrator. The credential dialog keeps the password out of command history. The installer reads it from standard input and stores a hash. Use a password between 12 and 72 bytes.

   ```powershell
   $credential = Get-Credential -UserName 'orderforge_admin' -Message 'Choose the new OrderForge administrator password'
   $credential.GetNetworkCredential().Password | & C:\xampp\php\php.exe bin/install.php user orderforge_admin admin
   Remove-Variable credential
   ```

   To add a staff account, choose a new username and password and use `staff` as the last installer argument. Use ASCII passwords with Windows PowerShell's default pipeline encoding.

5. Once the schema is installed, remove schema-management privileges from the application account as the database administrator.

   ```sql
   REVOKE CREATE, ALTER, INDEX, REFERENCES
     ON orderforge_db.* FROM 'orderforge_app'@'127.0.0.1';
   ```

6. Open [the landing page](http://orderforge.test/), then [sign in](http://orderforge.test/?page=login) to reach the [dashboard](http://orderforge.test/?page=dashboard). Demo products begin with zero physical stock. Follow the [demo guide](docs/DEMO_GUIDE.md) to add opening stock and run an order through production and billing.

For an existing OrderForge database, back it up and run `& C:\xampp\php\php.exe bin/install.php upgrade` with an installer account. This adds optional delivery dates and duplicate confirmation protection without reseeding existing records. See [database setup and privileges](docs/DATABASE.md).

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
