@echo off
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0avvia-locale.ps1" -ApriChrome %*
if errorlevel 1 pause
