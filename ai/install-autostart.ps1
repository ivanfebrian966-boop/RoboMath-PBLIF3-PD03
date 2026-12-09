# Pasang/lepas auto-start mesin AI Python saat user login.
#
# Pemakaian:
#   powershell -NoProfile -ExecutionPolicy Bypass -File ai/install-autostart.ps1
#   powershell -NoProfile -ExecutionPolicy Bypass -File ai/install-autostart.ps1 -Uninstall
#   powershell -NoProfile -ExecutionPolicy Bypass -File ai/install-autostart.ps1 -NoStart

param(
    [switch]$Uninstall,
    [switch]$NoStart
)

$ErrorActionPreference = 'Stop'

$aiDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$launcher = Join-Path $aiDir 'run-server.ps1'
$stateDir = Join-Path $aiDir '.state'
$startupDir = [Environment]::GetFolderPath('Startup')
$shortcutPath = Join-Path $startupDir 'AlgoKids AI.lnk'

$powershell = Join-Path $env:SystemRoot 'System32\WindowsPowerShell\v1.0\powershell.exe'
if (-not (Test-Path $powershell)) { $powershell = 'powershell.exe' }

if ($Uninstall) {
    if (Test-Path $shortcutPath) {
        Remove-Item $shortcutPath -Force
        Write-Host 'Auto-start dihapus.' -ForegroundColor Yellow
    } else {
        Write-Host 'Auto-start memang belum terpasang.' -ForegroundColor Yellow
    }
    Write-Host 'Server yang sedang berjalan tidak dihentikan.'
    exit 0
}

if (-not (Test-Path $launcher)) {
    throw "Launcher tidak ditemukan: $launcher"
}

$shell = New-Object -ComObject WScript.Shell
$shortcut = $shell.CreateShortcut($shortcutPath)
$shortcut.TargetPath = $powershell
$shortcut.Arguments = "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$launcher`""
$shortcut.WorkingDirectory = $aiDir
$shortcut.WindowStyle = 7
$shortcut.Description = 'Menjalankan mesin AI Python AlgoKids saat login.'
$shortcut.Save()

Write-Host "Auto-start terpasang: $shortcutPath" -ForegroundColor Green

if ($NoStart) { exit 0 }

$process = Start-Process -FilePath $powershell `
    -ArgumentList '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', "`"$launcher`"" `
    -WindowStyle Hidden `
    -Wait `
    -PassThru

if ($process.ExitCode -ne 0) {
    Write-Host 'Server belum siap; periksa ai/.state/server.err.log.' -ForegroundColor Red
    exit 1
}

$urlFile = Join-Path $stateDir 'server.url'
$baseUrl = if (Test-Path $urlFile) { (Get-Content $urlFile -Raw).Trim() } else { 'http://127.0.0.1:8765' }

try {
    $health = Invoke-RestMethod -Uri "$baseUrl/health" -TimeoutSec 5
    Write-Host "Server AI aktif: $($health.status) ($($health.engine))" -ForegroundColor Green
} catch {
    Write-Host "Server berjalan, tetapi health check gagal di $baseUrl." -ForegroundColor Yellow
}
