# Set up OrderForge on a second Windows laptop

OrderForge runs locally with XAMPP. The private GitHub repository contains the source, schema, migrations, fictional NovaCraft seed, and browser assets. Each installation generates its own database password and application login.

## 1. Install the prerequisites

- Windows with Windows PowerShell 5.1 or newer and an account that can approve a hosts-file edit.
- Git for Windows and authorized access to `webkhandevloper-06/OrderForge.0`.
- XAMPP with 64-bit PHP 8.1 or newer, Apache 2.4 and MariaDB. The verified versions are PHP 8.5.13, Apache 2.4.71 and MariaDB 10.11.19. PHP needs PDO MySQL, mbstring, XMLWriter and SimpleXML.
- A recent Chrome or Edge browser. Hardware-accelerated WebGL is optional. Internet access is needed to install the software and clone, then the application can run offline.

In a normal PowerShell window, clone outside `htdocs`. Sign in using Git Credential Manager if prompted.

```powershell
New-Item -ItemType Directory -Force C:\dev | Out-Null
Set-Location C:\dev
git clone https://github.com/webkhandevloper-06/OrderForge.0.git OrderForge
Set-Location C:\dev\OrderForge
powershell -NoProfile -ExecutionPolicy Bypass -File .\bin\setup-laptop.ps1 -CheckOnly
```

If XAMPP uses another location, pass `-XamppRoot 'D:\xampp'` to the setup commands and adapt the Apache and PHP paths below. A non-default MariaDB port can be passed with `-MariaDbPort 3307` on a fresh installation.

## 2. Provision the database and generate the virtual host

Start MariaDB in the XAMPP Control Panel. From the checkout, check the Apache virtual-host layout.

```powershell
& C:\xampp\apache\bin\httpd.exe -S
```

If **no port 80 virtual host exists**, run setup with `-IncludeDefaultLocalhost`. This adds a default XAMPP localhost entry before the OrderForge entry. If port 80 already has a configured default, omit the switch to preserve it. If `orderforge.test` is already configured, inspect its document root and use the existing entry if it points at the right checkout.

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\bin\setup-laptop.ps1 -IncludeDefaultLocalhost
```

1. Enter your existing MariaDB administrator credentials in the local prompt. The script uses them to provision only `orderforge_db`, load NovaCraft, and create `orderforge_app@127.0.0.1` with SELECT, INSERT, UPDATE and DELETE. Its generated password is stored in Git-ignored `config/local.php`.
2. Choose a separate OrderForge administrator username and a password of 12 to 72 printable ASCII bytes. Use that application login in the browser.
3. The script creates `tmp/laptop-setup/orderforge-vhost.conf` for inspection. It needs no Windows elevation and leaves Apache and the Windows hosts file for the next step.

To resume after canceling the application login prompt, rerun setup. When the private config exists, setup verifies it and preserves the database and any existing administrator. If the database or user exists but the config is missing, setup stops rather than resetting credentials. An interrupted creation may leave a partially provisioned database or account. Ask the MariaDB administrator to inspect those objects before retrying.

## 3. Configure Apache and the Windows hosts file

Use elevation only for the files Windows protects. These steps add an OrderForge-specific include and hosts entry. Preserve any other application or service settings.

1. Back up `C:\xampp\apache\conf\httpd.conf` before editing. Copy the generated file to `C:\xampp\apache\conf\extra\orderforge-vhost.conf`. If that destination already exists, compare the contents before replacing an OrderForge-only file. Leave a different or shared configuration intact.
2. Add the line below once at the end of `httpd.conf`, after existing virtual-host includes. On reruns verify the existing line before adding anything. If `httpd.exe -S` already shows OrderForge from another included file, update that one OrderForge block if needed, with a backup.
   ```apache
   Include conf/extra/orderforge-vhost.conf
   ```
   The virtual host uses the checkout's `public/` directory. It disables directory listing and overrides, limits access to loopback, and blocks private paths and XAMPP aliases for the OrderForge host.
3. In **PowerShell as Administrator**, back up the hosts file, then open it in Notepad. Keep a single mapping for the name. If it exists with a different address, review the conflict before editing.
   ```powershell
   $hostsPath = Join-Path $env:SystemRoot 'System32\drivers\etc\hosts'
   Copy-Item -LiteralPath $hostsPath -Destination ($hostsPath + '.orderforge-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.bak') -ErrorAction Stop
   notepad.exe $hostsPath
   ```
   Add `127.0.0.1 orderforge.test` on its own line, save, then run `ipconfig /flushdns`.
4. Validate before restarting Apache in the XAMPP Control Panel.
   ```powershell
   & C:\xampp\apache\bin\httpd.exe -t
   & C:\xampp\apache\bin\httpd.exe -S
   ```
   Expect `Syntax OK`, one `orderforge.test` on port 80, and the previous localhost/default host. If validation fails, restore the backed-up Apache files and validate again before restarting.

## 4. Launch and verify offline

1. Open `http://orderforge.test/`, then Sign in. The dashboard should identify NovaCraft Furniture.
2. Open Inventory. A fresh demo shows 50 physical Wooden Chairs, 20 reserved, and 30 available.
3. Follow the [demo walkthrough](DEMO_GUIDE.md). For a rehearsal without touching this database, run the isolated suite in [test cases](TEST_CASES.md).
4. With the network disconnected and XAMPP still running, reload the landing page and sign in again. Confirm the local font, WebGL or static scene, order preview, catalogue XML CSS, and printable invoice load. The setup preflight verifies presence of the corresponding local assets. The [audit checklist](FINAL_AUDIT.md) covers demo acceptance.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| GitHub clone denied | Sign into Git Credential Manager with an account allowed to read the private repository. |
| Hostname fails | Reopen the hosts file as Administrator and verify the mapping. Try `curl.exe --noproxy "*" --resolve orderforge.test:80:127.0.0.1 http://orderforge.test/` to separate DNS from Apache. |
| Wrong page or localhost changed | Run `httpd.exe -S` and inspect virtual-host order, duplicate names and the configured document root. |
| Port 80 already in use | Check XAMPP and `netstat -ano`. Resolve the port conflict with the laptop owner. |
| Login HTTP 503 | Check that MariaDB is running and `config/local.php` describes the intended database. Rerun setup for the read-only connection check. Keep configuration values private. |
| Provisioning reports existing objects | Preserve the existing data and have the administrator verify the account and configuration. A source clone does not restore another laptop's records. |
| Blank or slow 3D scene | Choose **Use static view** or enable browser reduced motion. The workspace does not require WebGL. |
| Apache serves private paths | Before demo use, verify `/.git/config`, `/config/local.php` and `/database/schema.sql` cannot be retrieved. Correct the document root or virtual-host rules and validate before restart. |

The generated rules protect the OrderForge host. They do not change the network bindings of the existing XAMPP Apache or MariaDB services. On a shared network, use the site's existing firewall and loopback policy. Git backs up source and seed data. Moving real database records requires a separate authorized export and restore.
