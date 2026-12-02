@echo off
setlocal
set "DIR=D:\backup\gudang"
if not exist "%DIR%" mkdir "%DIR%"
for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd-HHmm"') do set "TS=%%i"
"C:\xampp\mysql\bin\mysqldump.exe" -u root --single-transaction db_gudang > "%DIR%\gudang-%TS%.sql"
forfiles /p "%DIR%" /m gudang-*.sql /d -14 /c "cmd /c del @path" >nul 2>&1
endlocal
