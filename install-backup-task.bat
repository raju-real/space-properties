@echo off
REM Registers the automatic backup in Windows Task Scheduler (run once, as Administrator).
REM The task runs every 30 minutes; a backup is only created when one is due.
schtasks /Create /SC MINUTE /MO 30 /TN "Space Property CRM Backup" /TR "\"%~dp0backup.bat\"" /RU SYSTEM /RL HIGHEST /F
if %errorlevel%==0 (echo Backup task installed. Check it in Task Scheduler: "Space Property CRM Backup") else (echo FAILED - right-click this file and choose "Run as administrator".)
pause
