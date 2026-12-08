param([switch]$Browser,[switch]$Screenshots)
$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$php = 'C:\xampp\php\php.exe'
$mysql = 'C:\xampp\mysql\bin'
$scratch = Join-Path $project 'tmp'
$run = Join-Path $scratch ('verify-' + [guid]::NewGuid().ToString('N'))
$database = $null
$web = $null
$keys = @('ORDERFORGE_CONFIG', 'ORDERFORGE_TEST_ROOT', 'ORDERFORGE_TEST_PASSWORD')
$previous = @{}
foreach ($key in $keys) { $previous[$key] = [Environment]::GetEnvironmentVariable($key) }

function Get-LoopbackPort {
    $socket = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, 0)
    $socket.Start()
    try { return $socket.LocalEndpoint.Port }
    finally { $socket.Stop() }
}

function Invoke-Php {
    & $php @args
    if ($LASTEXITCODE -ne 0) { throw "PHP command failed with exit code $LASTEXITCODE." }
}

Push-Location $project
try {
    New-Item -ItemType Directory -Path $run,(Join-Path $run 'sessions') -Force | Out-Null
    $dbPort = Get-LoopbackPort
    do { $webPort = Get-LoopbackPort } while ($webPort -eq $dbPort)
    $env:ORDERFORGE_CONFIG = Join-Path $run 'config.php'
    $env:ORDERFORGE_TEST_ROOT = [guid]::NewGuid().ToString('N')
    $env:ORDERFORGE_TEST_PASSWORD = [guid]::NewGuid().ToString('N')
    & (Join-Path $mysql 'mariadb-install-db.exe') "--datadir=$run/data" "--password=$env:ORDERFORGE_TEST_ROOT" "--port=$dbPort"
    if ($LASTEXITCODE -ne 0) { throw 'MariaDB initialization failed.' }
    $database = Start-Process -FilePath (Join-Path $mysql 'mariadbd.exe') -ArgumentList @(
        '--no-defaults', ('--datadir="{0}/data"' -f $run), '--bind-address=127.0.0.1', "--port=$dbPort"
    ) -WindowStyle Hidden -PassThru
    if ($database.WaitForExit(1600)) { throw 'Isolated MariaDB exited.' }
    Invoke-Php tests/provision.php $dbPort
    $suiteConfig = $env:ORDERFORGE_CONFIG
    $laptopCopy = Join-Path $run 'laptop'
    New-Item -ItemType Directory -Path $laptopCopy,(Join-Path $laptopCopy 'config') -Force | Out-Null
    Copy-Item -LiteralPath @('app','bin','database','public') -Destination $laptopCopy -Recurse
    Remove-Item Env:ORDERFORGE_CONFIG
    & (Join-Path $PSScriptRoot 'verify-laptop.ps1') -Copy $laptopCopy -Port $dbPort
    $env:ORDERFORGE_CONFIG = Join-Path $laptopCopy 'config/local.php'
    Invoke-Php tests/check-provision.php
    $env:ORDERFORGE_CONFIG = $suiteConfig
    Invoke-Php bin/install.php demo
    Invoke-Php bin/install.php upgrade
    foreach ($role in @('admin','staff')) {
        $env:ORDERFORGE_TEST_PASSWORD | & $php bin/install.php user "test_$role" $role
        if ($LASTEXITCODE -ne 0) { throw "Test account initialization failed for $role." }
    }
    Remove-Item Env:ORDERFORGE_TEST_ROOT
    $web = Start-Process -FilePath $php -ArgumentList @(
        '-d', ('session.save_path="{0}/sessions"' -f $run), '-S', "127.0.0.1:$webPort", '-t', 'public'
    ) -WorkingDirectory $project -RedirectStandardError (Join-Path $run 'http.log') -WindowStyle Hidden -PassThru
    if ($web.WaitForExit(500)) { throw 'The loopback PHP test server exited.' }
    Invoke-Php tests/integration.php "http://127.0.0.1:$webPort"
    if ($Browser -or $Screenshots) {
        $capturePath = ''
        if ($Screenshots) {
            $capturePath = Join-Path $scratch 'design-review'
            New-Item -ItemType Directory -Path $capturePath -Force | Out-Null
        }
        & (Join-Path $PSScriptRoot 'browser.ps1') -Base "http://127.0.0.1:$webPort" -Scratch $run -CapturePath $capturePath
        & (Join-Path $PSScriptRoot 'browser.ps1') -Base "http://127.0.0.1:$webPort" -Scratch $run -CapturePath $capturePath -HardwareProbe
    }
} finally {
    foreach ($process in @($web,$database)) {
        if ($process -and !$process.HasExited) {
            Stop-Process -InputObject $process
            $process.WaitForExit(5000) | Out-Null
        }
    }
    foreach ($key in $keys) { [Environment]::SetEnvironmentVariable($key,$previous[$key]) }
    if (Test-Path -LiteralPath $run) {
        $resolved = (Resolve-Path -LiteralPath $run).Path
        if ($resolved -eq $run -and (Split-Path -Parent $resolved) -eq $scratch) {
            Remove-Item -LiteralPath $resolved -Recurse
        }
    }
    Pop-Location
}
