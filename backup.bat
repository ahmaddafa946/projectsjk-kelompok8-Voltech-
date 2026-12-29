@echo off
setlocal EnableExtensions EnableDelayedExpansion
cd /d "%~dp0"

set "NO_PAUSE=0"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"

echo ======================================================================
echo   CHARGEKITA (VOLTECH) - MARIADB DATABASE BACKUP
echo ======================================================================
echo.

if not exist "mariadb\backup" mkdir "mariadb\backup"

for /f "delims=" %%S in ('docker inspect --format "{{.State.Running}}" dbserver 2^>nul') do set "DB_RUNNING=%%S"
if /i not "!DB_RUNNING!"=="true" (
    echo [ERROR] Container dbserver sedang tidak berjalan. Jalankan start.bat terlebih dahulu.
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)

for /f "delims=" %%T in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmmss"') do set "TS=%%T"
set "BACKUP_FILE=mariadb\backup\chargekita_backup_!TS!.sql"

echo [PROSES] Membuat dump SQL ke !BACKUP_FILE! ...
docker exec dbserver bash -c "MYSQL_PWD=\"$MARIADB_ROOT_PASSWORD\" mariadb-dump -u root --single-transaction --routines --triggers --events \"$MARIADB_DATABASE\" > /tmp/ck_dump.sql"
if errorlevel 1 (
    docker exec dbserver rm -f /tmp/ck_dump.sql >nul 2>&1
    echo [ERROR] Gagal menjalankan mariadb-dump di dalam container dbserver.
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)

docker cp dbserver:/tmp/ck_dump.sql "!BACKUP_FILE!"
set "CP_ERR=%ERRORLEVEL%"
docker exec dbserver rm -f /tmp/ck_dump.sql >nul 2>&1

if not "!CP_ERR!"=="0" (
    if exist "!BACKUP_FILE!" del /q "!BACKUP_FILE!"
    echo [ERROR] Gagal menyalin hasil backup ke host Windows.
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)

for %%F in ("!BACKUP_FILE!") do set "FSIZE=%%~zF"
if "!FSIZE!"=="0" (
    del /q "!BACKUP_FILE!"
    echo [ERROR] File backup kosong ^(0 bytes^).
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)

echo [OK] Backup database berhasil disimpan:
echo      Lokasi : !BACKUP_FILE!
echo      Ukuran : !FSIZE! bytes
if "%NO_PAUSE%"=="0" pause
exit /b 0
