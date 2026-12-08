param(
    [Parameter(Mandatory=$true)][string]$Copy,
    [Parameter(Mandatory=$true)][int]$Port
)
$ErrorActionPreference = 'Stop'
if (!$env:ORDERFORGE_TEST_ROOT -or !$env:ORDERFORGE_TEST_PASSWORD -or $Port -eq 3306 -or (Test-Path Env:ORDERFORGE_CONFIG)) {
    throw 'Laptop checks require the disposable MariaDB and isolated checkout from verify.ps1.'
}
$setup = Join-Path $Copy 'bin/setup-laptop.ps1'
$local = Join-Path $Copy 'config/local.php'
$prompts = [Collections.Generic.List[string]]::new()
function Get-Credential {
    param([string]$UserName,[string]$Message)
    $prompts.Add($UserName)
    $value = if ($UserName -eq 'root') { $env:ORDERFORGE_TEST_ROOT } else { $env:ORDERFORGE_TEST_PASSWORD }
    [pscredential]::new($UserName,(ConvertTo-SecureString $value -AsPlainText -Force))
}

& $setup -CheckOnly
if ((Test-Path $local) -or $prompts.Count) { throw 'Preflight unexpectedly changed configuration.' }
& $setup -IncludeDefaultLocalhost -MariaDbPort $Port
if (!(Test-Path $local -PathType Leaf) -or $prompts.Count -ne 2) { throw 'Fresh laptop setup did not complete.' }
$before = (Get-FileHash -LiteralPath $local).Hash
& $setup -IncludeDefaultLocalhost -MariaDbPort $Port
if ($prompts.Count -ne 2 -or (Get-FileHash -LiteralPath $local).Hash -ne $before) {
    throw 'Laptop setup rerun requested credentials or altered private configuration.'
}
$snippet = Join-Path $Copy 'tmp/laptop-setup/orderforge-vhost.conf'
$path = $snippet.Replace('\','/')
& C:\xampp\apache\bin\httpd.exe -t -c ('Include "{0}"' -f $path)
if ($LASTEXITCODE) { throw 'Generated virtual host did not pass Apache syntax validation.' }
Write-Output 'PASS laptop setup preflight, fresh setup, prompt-free rerun and generated Apache syntax'
