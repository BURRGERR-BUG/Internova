
@echo off
title Internova System Launcher
cd /d "%~dp0"

echo Starting Internova System...

where php >nul 2>&1
if errorlevel 1 (
    echo ERROR: PHP is not installed or not in PATH.
    pause
    exit /b 1
)

if not exist "backend\index.php" (
    echo ERROR: Backend index.php was not found.
    pause
    exit /b 1
)

start "Internova Server" cmd /k php -S 127.0.0.1:8000 -t backend backend/index.php

timeout /t 3 /nobreak >nul

start "" "http://127.0.0.1:8000/"

exit
