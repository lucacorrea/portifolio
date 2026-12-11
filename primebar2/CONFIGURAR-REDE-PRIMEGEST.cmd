@echo off
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0local\servidor.ps1" -ConfigurarRede
if errorlevel 1 pause
