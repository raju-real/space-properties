@echo off
REM Restore the CRM from a backup file on the command line (for large backups, or if the web panel cannot open).
REM Usage: restore.bat                      -> lists available backups
REM        restore.bat FILE-NAME-OR-PATH    -> restores that backup (asks for confirmation)
cd /d "%~dp0"
set PHP=%~dp0..\..\php\php.exe
if not exist "%PHP%" set PHP=php
if "%~1"=="" ("%PHP%" artisan crm:restore --list) else ("%PHP%" artisan crm:restore "%~1")
pause
