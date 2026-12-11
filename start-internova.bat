
@echo off
title Internova System Launcher
cd /d "%~dp0"

echo Starting Internova System...

set "PHP=C:\New folder\php\php.exe"

if not exist "%PHP%" (
    echo ERROR: PHP executable not found.
    pause
    exit /b 1
)

if not exist "backend\index.php" (
    echo ERROR: Backend index.php was not found.
    pause
    exit /b 1
)

start "Internova Server" cmd /k ""%PHP%" -S 127.0.0.1:8000 -t backend backend/index.php"

timeout /t 3 /nobreak >nul

start "" "http://127.0.0.1:8000/"

exit
