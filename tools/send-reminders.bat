@echo off
REM Daily payment reminders. Add to Windows Task Scheduler: Action = this file, Trigger = daily.
cd /d "%~dp0.."
"D:\xampp\php\php.exe" tools\send-reminders.php >> data\reminders.log 2>&1
