@echo off
REM Space Property Management CRM - scheduled backup runner.
REM Runs any backup that is due (daily database, weekly full + CSV, monthly full + off-site copy).
REM Windows Task Scheduler calls this file every 30 minutes (see install-backup-task.bat).
cd /d "%~dp0"
set PHP=%~dp0..\..\php\php.exe
if not exist "%PHP%" set PHP=php
"%PHP%" artisan crm:backup >> "%~dp0storage\logs\backup-task.log" 2>&1
