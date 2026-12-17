@echo off
cd /d "%~dp0"
node scripts\start-preview.mjs
if errorlevel 1 (
    echo See INSTALLATION.md for local preview setup.
    pause
    exit /b 1
)
start "" "http://127.0.0.1:8000/"
