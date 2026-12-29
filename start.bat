@echo off
setlocal EnableExtensions EnableDelayedExpansion
cd /d "%~dp0"

set "NO_PAUSE=0"
set "NO_BROWSER=0"
for %%A in (%*) do (
    if /i "%%~A"=="--no-pause" set "NO_PAUSE=1"
    if /i "%%~A"=="--no-browser" set "NO_BROWSER=1"
)

echo ======================================================================
echo   CHARGEKITA (VOLTECH) - ONE-CLICK DOCKER LAUNCHER
echo ======================================================================
echo.

where docker >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Docker tidak ditemukan. Pastikan Docker Desktop sudah terpasang.
    goto :END_FAIL
)

if not exist ".env" (
    echo [INFO] File .env belum ditemukan. Menjalankan setup.bat secara otomatis...
    call "%~dp0setup.bat" --no-pause
    if errorlevel 1 goto :END_FAIL
)

docker info >nul 2>&1
if errorlevel 1 (
    echo [INFO] Docker Engine belum aktif. Mencoba menyalakan Docker Desktop...
    set "DOCKER_DESKTOP_EXE="
    if exist "%ProgramFiles%\Docker\Docker\Docker Desktop.exe" set "DOCKER_DESKTOP_EXE=%ProgramFiles%\Docker\Docker\Docker Desktop.exe"
    if exist "%LOCALAPPDATA%\Programs\Docker\Docker\Docker Desktop.exe" set "DOCKER_DESKTOP_EXE=%LOCALAPPDATA%\Programs\Docker\Docker\Docker Desktop.exe"
    if exist "%LOCALAPPDATA%\Programs\DockerDesktop\Docker Desktop.exe" set "DOCKER_DESKTOP_EXE=%LOCALAPPDATA%\Programs\DockerDesktop\Docker Desktop.exe"

    if not defined DOCKER_DESKTOP_EXE (
        echo [ERROR] Docker Engine belum berjalan dan aplikasi Docker Desktop tidak ditemukan otomatis.
        echo Silakan buka Docker Desktop terlebih dahulu lalu jalankan kembali start.bat.
        goto :END_FAIL
    )

    start "" "!DOCKER_DESKTOP_EXE!"
    echo [TUNGGU] Menunggu Docker Engine siap ^(maksimal 90 detik^)...
    set /a WAIT_COUNT=0
    :WAIT_DOCKER
    timeout /t 3 /nobreak >nul
    docker info >nul 2>&1
    if not errorlevel 1 goto :DOCKER_READY
    set /a WAIT_COUNT+=1
    if !WAIT_COUNT! lss 30 goto :WAIT_DOCKER
    echo [ERROR] Docker Engine belum siap setelah 90 detik. Periksa status Docker Desktop / WSL2.
    goto :END_FAIL
)

:DOCKER_READY
echo [OK] Docker Engine aktif.
echo [PROSES] Menjalankan docker compose up -d --build ...
echo.

docker compose up -d --build
if errorlevel 1 (
    echo.
    echo [ERROR] Gagal menjalankan layanan Docker Compose. Periksa pesan error di atas atau jalankan logs.bat.
    goto :END_FAIL
)

echo.
echo [TUNGGU] Memverifikasi kesiapan webserver dan dbserver...
set /a HEALTH_TRIES=0
:WAIT_HEALTH
set "WEB_HEALTH="
for /f "delims=" %%H in ('docker inspect --format "{{.State.Health.Status}}" webserver 2^>nul') do set "WEB_HEALTH=%%H"
if /i "!WEB_HEALTH!"=="healthy" goto :SERVICES_HEALTHY
set /a HEALTH_TRIES+=1
if !HEALTH_TRIES! geq 25 goto :SHOW_STATUS
timeout /t 2 /nobreak >nul
goto :WAIT_HEALTH

:SERVICES_HEALTHY
echo [OK] Webserver dan koneksi MariaDB dinyatakan HEALTHY.

:SHOW_STATUS
echo.
echo ======================================================================
echo   STATUS LAYANAN CHARGEKITA
echo ======================================================================
docker compose ps

set "WEB_PORT=8082"
set "NAGIOS_PORT=8083"
for /f "tokens=1,2 delims==" %%K in ('findstr /b "WEB_PORT= NAGIOS_PORT=" .env 2^>nul') do (
    if /i "%%K"=="WEB_PORT" if not "%%L"=="" set "WEB_PORT=%%L"
    if /i "%%K"=="NAGIOS_PORT" if not "%%L"=="" set "NAGIOS_PORT=%%L"
)

echo.
echo   Aplikasi ChargeKita : http://localhost:!WEB_PORT!
echo   Peta Publik 3D      : http://localhost:!WEB_PORT!/map.php?from=public
echo   Monitoring Nagios   : http://localhost:!NAGIOS_PORT!/nagios/
echo ======================================================================

if "%NO_BROWSER%"=="0" (
    echo Membuka ChargeKita di browser default...
    start "" "http://localhost:!WEB_PORT!"
)

if "%NO_PAUSE%"=="0" pause
exit /b 0

:END_FAIL
echo.
if "%NO_PAUSE%"=="0" pause
exit /b 1
