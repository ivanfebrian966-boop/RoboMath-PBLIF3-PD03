@echo off
setlocal
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0install-autostart.ps1" %*
if errorlevel 1 (
    echo.
    echo Gagal. Periksa pesan di atas.
) else (
    echo.
    echo Selesai.
)
pause
