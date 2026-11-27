@echo off
REM Starts Steady Ground at http://localhost:8080 and opens it in the browser.
cd /d "%~dp0"
set PHP=php
where php >nul 2>nul || set PHP=D:\xampp\php\php.exe
start "" http://localhost:8080
"%PHP%" -S 127.0.0.1:8080 index.php
