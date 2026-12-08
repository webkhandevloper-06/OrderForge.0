param(
    [string]$XamppRoot = 'C:\xampp',
    [ValidateRange(1,65535)][int]$MariaDbPort = 3306,
    [switch]$IncludeDefaultLocalhost,
    [switch]$CheckOnly
)
$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$xampp = (Resolve-Path -LiteralPath $XamppRoot).Path
$php = Join-Path $xampp 'php\php.exe'
$apache = Join-Path $xampp 'apache\bin\httpd.exe'
$maria = Join-Path $xampp 'mysql\bin\mariadb.exe'
if (!(Test-Path -LiteralPath $maria -PathType Leaf)) {
    $maria = Join-Path $xampp 'mysql\bin\mysql.exe'
}
$htdocs = Join-Path $xampp 'htdocs'

if ($project -eq $htdocs -or $project.StartsWith($htdocs+'\',[StringComparison]::OrdinalIgnoreCase)) {
    throw 'Move the checkout outside XAMPP htdocs before setup.'
}
foreach ($program in @($php,$apache,$maria)) {
    if (!(Test-Path -LiteralPath $program -PathType Leaf)) { throw "XAMPP prerequisite missing: $program" }
}
$required = @(
    'public/index.php', 'database/schema.sql', 'database/seed.sql', 'bin/install.php',
    'database/migrations/001-order-workflow.sql','database/migrations/002-product-details.sql',
    'public/assets/landing-scene.js','public/assets/fonts/inter-latin.woff2','public/assets/fonts/Inter-OFL.txt',
    'public/assets/vendor/three.module.min.js','public/assets/vendor/gsap.min.js',
    'public/assets/vendor/ScrollTrigger.min.js','public/assets/vendor/lenis.min.js',
    'public/assets/vendor/NOTICES.txt','public/assets/vendor/three-LICENSE.txt','public/assets/vendor/lenis-LICENSE.txt'
)
foreach ($path in $required) {
    $file = Get-Item -LiteralPath (Join-Path $project $path) -ErrorAction SilentlyContinue
    if (!$file -or $file.PSIsContainer -or !$file.Length) { throw "Required release file missing or empty: $path" }
}

& $php (Join-Path $PSScriptRoot 'laptop-status.php')
if ($LASTEXITCODE) { throw 'PHP prerequisites failed. See docs/LAPTOP_SETUP.md.' }
Write-Output 'XAMPP executables, PHP extensions and local frontend assets are available.'
if ($CheckOnly) { return }
if (Test-Path Env:ORDERFORGE_CONFIG) {
    throw 'Clear ORDERFORGE_CONFIG for laptop setup so only this checkout configuration is used.'
}

$public = (Join-Path $project 'public').Replace('\','/')
$defaultRoot = $htdocs.Replace('\','/')
$default = if ($IncludeDefaultLocalhost) {
@"
<VirtualHost *:80>
    ServerName localhost
    DocumentRoot "$defaultRoot"
</VirtualHost>

"@
} else { '' }
$snippet = $default + @"

<VirtualHost *:80>
    ServerName orderforge.test
    DocumentRoot "$public"
    <Directory "$public">
        Options None
        AllowOverride None
        DirectoryIndex index.php
        Require ip 127.0.0.1 ::1
    </Directory>
    <LocationMatch "(?i)(?:^/(?:cgi-bin|php-cgi|phpmyadmin|licenses|webalizer|icons|examples|server-status|server-info)(?:/|$)|/\.[^/]+|\.(?:ini|sql|sqlite3?|db|bak|log)(?:/|$))">
        Require all denied
    </LocationMatch>
</VirtualHost>
"@
$target = Join-Path $project 'tmp\laptop-setup'
New-Item -ItemType Directory -Path $target -Force | Out-Null
$snippetPath = Join-Path $target 'orderforge-vhost.conf'
[IO.File]::WriteAllText($snippetPath, $snippet, [Text.UTF8Encoding]::new($false))
Write-Output "Generated Apache snippet: $snippetPath"
Write-Output 'Review and install it using docs/LAPTOP_SETUP.md. Apache and hosts were not changed.'

Push-Location $project
try {
    if (!(Test-Path -LiteralPath 'config/local.php' -PathType Leaf)) {
        $client = [Net.Sockets.TcpClient]::new()
        try { $client.Connect('127.0.0.1',$MariaDbPort) }
        catch { throw "Start XAMPP MariaDB on port $MariaDbPort and rerun setup." }
        finally { $client.Dispose() }

        $databaseAdmin = Get-Credential -UserName 'root' -Message 'Enter your existing MariaDB administrator credentials'
        if (!$databaseAdmin) { throw 'Database credential prompt cancelled.' }
        try {
            [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($databaseAdmin.GetNetworkCredential().Password)) |
                & $php bin/install.php provision $databaseAdmin.UserName $MariaDbPort
            if ($LASTEXITCODE) { throw 'Provisioning stopped. See docs/LAPTOP_SETUP.md before retrying.' }
        } finally { Remove-Variable databaseAdmin }
    }

    $state = & $php bin/laptop-status.php database
    if ($LASTEXITCODE) { throw 'Existing configuration needs review. See docs/LAPTOP_SETUP.md.' }
    if ($state -eq 'needs-admin') {
        $administrator = Get-Credential -UserName 'orderforge_admin' -Message 'Choose the first OrderForge administrator username and password'
        if (!$administrator) { throw 'OrderForge administrator prompt cancelled. Rerun setup to resume.' }
        try {
            if ($administrator.GetNetworkCredential().Password -cmatch '[^\x20-\x7E]') {
                throw 'Use a password with ASCII characters in Windows PowerShell.'
            }
            $administrator.GetNetworkCredential().Password |
                & $php bin/install.php user $administrator.UserName admin
            if ($LASTEXITCODE) { throw 'Administrator creation stopped. Rerun setup to resume.' }
        } finally { Remove-Variable administrator }
    } else {
        Write-Output 'An OrderForge administrator already exists. The account and demo data were preserved.'
    }
    Write-Output 'OrderForge database is ready. Finish the Apache/hosts steps, then open http://orderforge.test/.'
} finally { Pop-Location }
