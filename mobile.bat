@echo off
setlocal enabledelayedexpansion
cd /d "%~dp0"

REM Isi dengan static domain ngrok, mis. gudang-test.ngrok-free.app
REM (dashboard.ngrok.com/domains). Kosongkan untuk URL acak.
set DOMAIN=

php artisan about >nul 2>&1 || (echo [X] App gagal boot. Jalankan: php artisan about & exit /b 1)
ngrok config check >nul 2>&1 || (echo [X] Config ngrok invalid. Jalankan: ngrok config check & exit /b 1)
if exist public\hot (echo [X] public\hot ada. Hentikan npm run dev dulu. & exit /b 1)

if /i "%~1"=="build" call npm run build

taskkill /IM ngrok.exe /F >nul 2>&1
powershell -NoProfile -Command "Get-NetTCPConnection -LocalPort 8000 -State Listen -EA 0 | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force }"
start "Laravel" php artisan serve
start "Queue" php artisan queue:work --tries=3
call :sleep 2

if defined DOMAIN (
  start "ngrok" ngrok http --domain=%DOMAIN% 8000
  set FIXED=1
) else (
  start "ngrok" ngrok http 8000
  set FIXED=0
  for /l %%i in (1,1,10) do (
    for /f "delims=" %%u in ('powershell -NoProfile -Command "$u=(Invoke-RestMethod http://127.0.0.1:4040/api/tunnels -EA 0).tunnels[0].public_url; if($u){$u -replace '^https://',''}"') do set DOMAIN=%%u
    if defined DOMAIN goto got
    call :sleep 2
  )
)
:got

if not defined DOMAIN (
  echo [X] Gagal membaca URL ngrok. Cek window ngrok ^(config/authtoken^).
  exit /b 1
)

powershell -NoProfile -Command "(Get-Content .env) -replace '^APP_URL=.*','APP_URL=https://%DOMAIN%' | Set-Content .env"
php artisan config:clear >nul

echo.
echo   Buka di HP : https://%DOMAIN%
echo   Google URI : https://%DOMAIN%/auth/google/callback
if "%FIXED%"=="0" echo   URL acak: perbarui URI Google tiap URL berubah, atau isi DOMAIN di atas.
echo.
call :sleep 15
exit /b 0

:sleep
ping -n %1 127.0.0.1 >nul 2>&1
exit /b
