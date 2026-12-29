@echo off
setlocal EnableExtensions EnableDelayedExpansion
cd /d "%~dp0"

if not "%~1"=="" (
    docker compose logs --tail=120 %*
    exit /b %ERRORLEVEL%
)

echo ======================================================================
echo   CHARGEKITA (VOLTECH) - CONTAINER LOG VIEWER
echo ======================================================================
echo   1. Semua layanan ^(webserver, dbserver, nagios^)
echo   2. Webserver ^(Apache + PHP 8.2^)
echo   3. Database Server ^(MariaDB^)
echo   4. Monitoring ^(Nagios Core^)
echo ======================================================================
set "CHOICE=1"
set /p "CHOICE=Pilih nomor layanan [1-4, default=1]: "

if "%CHOICE%"=="2" (
    docker compose logs -f --tail=100 webserver
) else if "%CHOICE%"=="3" (
    docker compose logs -f --tail=100 dbserver
) else if "%CHOICE%"=="4" (
    docker compose logs -f --tail=100 nagios
) else (
    docker compose logs -f --tail=100
)
exit /b 0
