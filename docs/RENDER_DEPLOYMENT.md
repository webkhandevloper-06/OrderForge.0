# Render Deployment Guide (Temporary Academic Demo)

This guide explains how to deploy OrderForge on a **Render Free Docker Web Service** connected to an **external MariaDB 10.11+ database** (for example, Layerbase) for a temporary college demonstration.

> [!CAUTION]
> **Never import a raw dump of your local `orderforge_db` database to a public or cloud demo.** Local database dumps include your personal `users` rows (admin and staff password hashes) and `audit_logs`. Never commit `config/local.php`, `.sql` dumps, CA private keys, or passwords to GitHub.

---

## 1. Architecture Summary

- **Web Tier (Render Free Docker Web Service):** Builds from [Dockerfile](../Dockerfile) using `php:8.3-apache` (64-bit) with `pdo_mysql`, `mbstring`, `xmlwriter`, and `simplexml`. Apache serves only `public/` on `$PORT` (default `10000`) while `.dockerignore` excludes `.git/`, `config/`, `tests/`, `docs/`, `bin/`, and temporary files.
- **Database Tier (External MariaDB 10.11+):** Render does not provide native MariaDB/MySQL, and Render Free Web Services use an ephemeral filesystem without persistent disks. An external MariaDB instance is required to preserve data across container restarts and Render idle spin-downs.
- **Database Compatibility:** OrderForge uses MariaDB-specific migration syntax (`ADD COLUMN IF NOT EXISTS`, `ADD INDEX IF NOT EXISTS`) and inline `REFERENCES` constraints in `database/schema.sql`. Use **MariaDB 10.11+**, not PostgreSQL or MySQL 8.x.

---

## 2. Create a Separate External MariaDB Database

1. Provision a new MariaDB 10.11+ database on your chosen external provider (such as Layerbase or another MariaDB host).
2. Create a dedicated database (for example, `orderforge_demo`) with `utf8mb4` character set (`utf8mb4_unicode_ci` collation).
3. Create a dedicated runtime database user with least-privilege DML access (`SELECT`, `INSERT`, `UPDATE`, `DELETE` on `orderforge_demo.*`) for the web service, and use an administrator/owner account only during initial schema import.
4. Note the provider's connection details:
   - Hostname
   - Port (typically `3306` or provider-assigned TLS port)
   - Database name
   - Application username and generated password
   - TLS / CA certificate requirements (if enforced by the provider)

---

## 3. TLS Requirements

External database traffic travels over the public internet and should use TLS when supported or required by your MariaDB provider:

- If your provider uses a publicly trusted certificate authority (e.g., Let's Encrypt or DigiCert), set:
  - `ORDERFORGE_DB_SSL_CA=/etc/ssl/certs/ca-certificates.crt`
- If your provider gives a custom CA certificate (`ca.pem`):
  1. Upload the CA certificate in Render under **Secret Files** (for example, mounted at `/etc/secrets/mariadb-ca.pem`).
  2. Set `ORDERFORGE_DB_SSL_CA=/etc/secrets/mariadb-ca.pem`.
- When `ORDERFORGE_DB_SSL_CA` is set, [Database.php](../app/Database.php) validates that the file is readable and enables PDO MySQL TLS with server certificate verification (`ATTR_SSL_CA` and `ATTR_SSL_VERIFY_SERVER_CERT = true`).

---

## 4. Import a Clean Demo Database (From Your Local Machine)

Render's free web service tier does not include an interactive dashboard shell, and the Docker image intentionally does **not** run automatic migrations or seeds at startup. Initialize the remote MariaDB database from your laptop before starting traffic:

1. **Apply the base schema and migrations** using the MariaDB client against your external database (replace placeholders with your external provider's values):
   ```powershell
   & C:\xampp\mysql\bin\mariadb.exe -h <EXTERNAL_HOST> -P <EXTERNAL_PORT> -u <EXTERNAL_ADMIN_USER> -p --ssl-ca=<PATH_TO_CA_OR_REMOVE_IF_DEFAULT> <EXTERNAL_DB_NAME> < database\schema.sql
   & C:\xampp\mysql\bin\mariadb.exe -h <EXTERNAL_HOST> -P <EXTERNAL_PORT> -u <EXTERNAL_ADMIN_USER> -p <EXTERNAL_DB_NAME> < database\migrations\001-order-workflow.sql
   & C:\xampp\mysql\bin\mariadb.exe -h <EXTERNAL_HOST> -P <EXTERNAL_PORT> -u <EXTERNAL_ADMIN_USER> -p <EXTERNAL_DB_NAME> < database\migrations\002-product-details.sql
   ```
2. **Load the fictional NovaCraft demo data** using a temporary external configuration file stored **outside the repository** (for example, in `$env:TEMP\orderforge-render-init.php`—never inside `C:\dev\OrderForge` and never committed):
   ```powershell
   $env:ORDERFORGE_CONFIG = "$env:TEMP\orderforge-render-init.php"
   & C:\xampp\php\php.exe bin\install.php demo
   ```
   Wait for `Completed: demo`, then verify the fixture counts and remove the temporary `$env:TEMP\orderforge-render-init.php` file when finished.

---

## 5. Create Separate Demo-Only Login Credentials

Create dedicated demo accounts with **new, unique passwords** (never reuse your local XAMPP `orderforge_db` admin or staff passwords):

```powershell
$env:ORDERFORGE_CONFIG = "$env:TEMP\orderforge-render-init.php"

$demoAdmin = Get-Credential -UserName 'demo_admin' -Message 'Choose a demo-only OrderForge administrator password (12-72 ASCII chars)'
$demoAdmin.GetNetworkCredential().Password | & C:\xampp\php\php.exe bin\install.php user demo_admin admin
Remove-Variable demoAdmin

$demoStaff = Get-Credential -UserName 'demo_staff' -Message 'Choose a demo-only OrderForge staff password (12-72 ASCII chars)'
$demoStaff.GetNetworkCredential().Password | & C:\xampp\php\php.exe bin\install.php user demo_staff staff
Remove-Variable demoStaff

Remove-Item Env:ORDERFORGE_CONFIG
Remove-Item "$env:TEMP\orderforge-render-init.php" -ErrorAction SilentlyContinue
```

---

## 6. Configure the Render Web Service

1. In the Render Dashboard, create a **New Web Service** connected to `https://github.com/webkhandevloper-06/OrderForge` (`main` branch).
2. Set:
   - **Language / Environment:** `Docker`
   - **Instance Type:** `Free`
   - **Dockerfile Path:** `./Dockerfile`
   - **Health Check Path:** `/` (the public landing page returns HTTP `200` independently of MariaDB)
3. Add the following **Environment Variables** in Render (keep secrets strictly in Render, never in Git):

| Variable | Value / Purpose | Required |
| --- | --- | --- |
| `ORDERFORGE_DB_HOST` | External MariaDB hostname | Yes |
| `ORDERFORGE_DB_PORT` | External MariaDB port (defaults to `3306` if omitted) | Recommended |
| `ORDERFORGE_DB_NAME` | External demo database name (e.g., `orderforge_demo`) | Yes |
| `ORDERFORGE_DB_USER` | Dedicated external MariaDB runtime username | Yes |
| `ORDERFORGE_DB_PASSWORD` | Dedicated external MariaDB runtime password | Yes |
| `ORDERFORGE_DB_SSL_CA` | Path to CA certificate inside container (e.g., `/etc/ssl/certs/ca-certificates.crt` or `/etc/secrets/mariadb-ca.pem`) | Recommended / Provider-dependent |
| `ORDERFORGE_DEMO_READONLY` | Set to `1` to enable read-only mode (see Section 7); omit or `0` for interactive demo | Optional |

Render automatically sets `RENDER=true` and `PORT` (default `10000`), and passes `X-Forwarded-Proto: https`, enabling `Secure; HttpOnly; SameSite=Strict` session cookies in [public/index.php](../public/index.php).

---

## 7. Read-Only Public Demo Mode (`ORDERFORGE_DEMO_READONLY`)

To let evaluators browse dashboards, inventory, orders, invoices, reports, and XML exports without modifying or deleting demo records:

1. Set `ORDERFORGE_DEMO_READONLY=1` in Render's **Environment Variables** and trigger a restart/redeploy.
2. **Allowed in read-only mode:**
   - Public landing page (`/`)
   - Signing in (`login`) and signing out (`logout`)
   - All authenticated `GET` views, search queries, JSON availability previews, invoice views, and XML exports
3. **Blocked in read-only mode:**
   - Every state-changing `POST` action (`save`, `delete`, `stock`, `recipe`, `order`, `produce`, `cancel`, `dispatch`, `settings`, or unknown actions) is rejected after CSRF verification with HTTP `403` and `"This public demonstration is read-only. Changes are disabled."`
4. **Database writes still active in read-only mode:**
   - `POST login` still records `auth.login` and `auth.failed` events in `audit_logs`, and `GET ?page=dashboard` still updates the `page_visits` counter.
   - Because of these telemetry/audit writes, the external MariaDB runtime user must retain schema-scoped `SELECT, INSERT, UPDATE, DELETE` privileges on `orderforge_demo.*` (do **not** restrict the database user to `SELECT`-only).
5. Keep `ORDERFORGE_DEMO_READONLY` unset (disabled) for local XAMPP development and interactive live demos where creating/producing/dispatching orders is required.

---

## 8. Rollback & Cleanup After Demonstration

- **Take the online demo offline:** In the Render Dashboard, **Suspend** or **Delete** the Web Service (your local XAMPP setup and `orderforge_db` are completely independent and unaffected).
- **Remove remote demo data:** Drop the external MariaDB demo database and user in your external provider dashboard, and delete any temporary `$env:TEMP\orderforge-render-init.php` file on your laptop.
- **Keep local XAMPP as live fallback:** Render Free Web Services sleep after ~15 minutes of inactivity (~30–60s cold start), and free external MariaDB hosts may also sleep on idle. Always keep your local `http://orderforge.test/` XAMPP setup ready as a zero-latency offline backup during assessment.
