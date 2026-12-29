@echo off
setlocal EnableExtensions
cd /d "%~dp0"

set "NO_PAUSE=0"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"

echo ======================================================================
echo   CHARGEKITA (VOLTECH) - STOP SERVICES ^(SAFE / DATA PERSISTENT^)
echo ======================================================================
echo.

docker compose stop
if errorlevel 1 (
    echo [ERROR] Gagal menghentikan container. Pastikan Docker Desktop sedang berjalan.
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)

echo.
echo [OK] Seluruh container ChargeKita telah dihentikan.
echo [INFO] Volume database ^(chargekita_mariadb_data^) TETAP AMAN dan tidak dihapus.
if "%NO_PAUSE%"=="0" pause
exit /b 0
