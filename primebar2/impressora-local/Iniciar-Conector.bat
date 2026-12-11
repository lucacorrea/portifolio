@echo off
cd /d "%~dp0"
where py >nul 2>nul
if not errorlevel 1 (
  py -3 conector.py
) else (
  python conector.py
)
if errorlevel 1 echo Verifique se o Python 3 esta instalado e se o conector ja esta aberto.
pause
