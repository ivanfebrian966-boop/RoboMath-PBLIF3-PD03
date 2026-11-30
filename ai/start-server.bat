@echo off
setlocal
cd /d "%~dp0"

echo Starting AlgoKids Python AI service...
echo URL: http://127.0.0.1:8765
echo Press Ctrl+C to stop.
echo.

py -m pip install -r requirements.txt
if errorlevel 1 goto :error

py -m engine.server
if errorlevel 1 goto :error

exit /b 0

:error
echo.
echo Failed to start the AI service.
echo Make sure Python is installed and available as "py".
pause
exit /b 1
