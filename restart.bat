@echo off
setlocal EnableExtensions
cd /d "%~dp0"

set "NO_PAUSE=0"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"

echo ======================================================================
echo   CHARGEKITA (VOLTECH) - RESTART SERVICES
echo ======================================================================
echo.

docker compose restart
if errorlevel 1 (
    echo [ERROR] Gagal me-restart layanan ChargeKita.
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)

echo.
docker compose ps
echo.
echo [OK] Seluruh layanan ChargeKita berhasil di-restart.
if "%NO_PAUSE%"=="0" pause
exit /b 0
