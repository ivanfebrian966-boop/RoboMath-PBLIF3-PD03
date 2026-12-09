# Launcher idempoten untuk mesin AI Python (tanpa jendela).
# Dipakai oleh shortcut Startup; aman dijalankan berulang kali.

$ErrorActionPreference = 'Stop'

$aiDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$repoRoot = Split-Path -Parent $aiDir
$stateDir = Join-Path $aiDir '.state'
New-Item -ItemType Directory -Force -Path $stateDir | Out-Null

# Muat variabel AI_* dari .env agar token/port sama dengan Laravel.
$envFile = Join-Path $repoRoot '.env'
if (Test-Path $envFile) {
    foreach ($line in Get-Content $envFile -Encoding UTF8) {
        if ($line -match '^\s*#' -or $line -notmatch '=') { continue }
        $parts = $line -split '=', 2
        $name = $parts[0].Trim()
        $value = $parts[1].Trim().Trim('"').Trim("'")
        if ($name -match '^AI_[A-Z0-9_]+$') {
            Set-Item -Path "Env:$name" -Value $value
        }
    }
}

$url = if ($env:AI_PYTHON_URL) { $env:AI_PYTHON_URL } else { 'http://127.0.0.1:8765' }
try {
    $uri = [System.Uri]$url
    $hostName = if ($uri.Host) { $uri.Host } else { '127.0.0.1' }
    $port = if ($uri.Port -gt 0) { $uri.Port } else { 8765 }
} catch {
    $hostName = '127.0.0.1'
    $port = 8765
}

# Server memakai AI_SERVICE_TOKEN; Laravel menyimpannya sebagai AI_PYTHON_TOKEN.
if ($env:AI_PYTHON_TOKEN) { $env:AI_SERVICE_TOKEN = $env:AI_PYTHON_TOKEN }
$env:AI_HOST = $hostName
$env:AI_PORT = "$port"
$env:PYTHONIOENCODING = 'utf-8'

Set-Content -Path (Join-Path $stateDir 'server.url') -Value "http://${hostName}:${port}" -Encoding ASCII

# Jangan buat instance ganda.
$listening = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue
if ($listening) { exit 0 }

$py = Get-Command py -ErrorAction SilentlyContinue
if (-not $py) {
    "[$(Get-Date -Format s)] 'py' tidak ditemukan. Pasang Python dari python.org." |
        Out-File -FilePath (Join-Path $stateDir 'server.err.log') -Append -Encoding UTF8
    exit 1
}

$outLog = Join-Path $stateDir 'server.log'
$errLog = Join-Path $stateDir 'server.err.log'
"[$((Get-Date).ToString('s'))] mulai server di ${hostName}:${port}" |
    Out-File -FilePath $outLog -Append -Encoding UTF8

Start-Process -FilePath $py.Source `
    -ArgumentList '-m', 'engine.server' `
    -WorkingDirectory $aiDir `
    -WindowStyle Hidden `
    -RedirectStandardOutput $outLog `
    -RedirectStandardError $errLog

# Tunggu sampai server benar-benar menerima koneksi (maks ±30 detik).
for ($i = 0; $i -lt 60; $i++) {
    Start-Sleep -Milliseconds 500
    $ready = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue
    if ($ready) { exit 0 }
}

exit 1
