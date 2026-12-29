@echo off
setlocal EnableExtensions EnableDelayedExpansion
cd /d "%~dp0"

set "TARGET_FILE="
set "AUTO_CONFIRM=0"
set "NO_PAUSE=0"

for %%A in (%*) do (
    if /i "%%~A"=="--yes" (
        set "AUTO_CONFIRM=1"
    ) else if /i "%%~A"=="--no-pause" (
        set "NO_PAUSE=1"
    ) else if "!TARGET_FILE!"=="" (
        set "TARGET_FILE=%%~A"
    )
)

echo ======================================================================
echo   CHARGEKITA (VOLTECH) - MARIADB DATABASE RESTORE
echo ======================================================================
echo.

for /f "delims=" %%S in ('docker inspect --format "{{.State.Running}}" dbserver 2^>nul') do set "DB_RUNNING=%%S"
if /i not "!DB_RUNNING!"=="true" (
    echo [ERROR] Container dbserver sedang tidak berjalan. Jalankan start.bat terlebih dahulu.
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)

if not "!TARGET_FILE!"=="" goto :VALIDATE_FILE

set /a COUNT=0
for /f "delims=" %%F in ('dir /b /o-d "mariadb\backup\*.sql" 2^>nul') do (
    set /a COUNT+=1
    set "FILE_!COUNT!=mariadb\backup\%%F"
    echo   [!COUNT!] %%F
)

if !COUNT! equ 0 (
    echo [INFO] Belum ada file backup *.sql di folder mariadb\backup\.
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)

echo.
set "PICK="
set /p "PICK=Pilih nomor file backup yang ingin di-restore [1-!COUNT!]: "
if "!PICK!"=="" goto :CANCELLED
if not defined FILE_!PICK! (
    echo [ERROR] Pilihan nomor tidak valid.
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)
for %%I in (!PICK!) do set "TARGET_FILE=!FILE_%%I!"

:VALIDATE_FILE
if not exist "!TARGET_FILE!" (
    echo [ERROR] File backup tidak ditemukan: !TARGET_FILE!
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)
if exist "!TARGET_FILE!\*" (
    echo [ERROR] Path yang diberikan adalah direktori, bukan file .sql: !TARGET_FILE!
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)

echo.
echo File backup terpilih: !TARGET_FILE!
if "!AUTO_CONFIRM!"=="0" (
    echo [PERINGATAN] Proses restore akan menimpa data pada database chargekita saat ini.
    set "CONFIRM="
    set /p "CONFIRM=Ketik YA untuk melanjutkan restore: "
    if /i not "!CONFIRM!"=="YA" goto :CANCELLED
)

echo [PROSES] Memulihkan database dari !TARGET_FILE! ...
docker cp "!TARGET_FILE!" dbserver:/tmp/ck_restore.sql
if errorlevel 1 (
    echo [ERROR] Gagal mengirim file backup ke container dbserver.
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)

docker exec dbserver bash -c "MYSQL_PWD=\"$MARIADB_ROOT_PASSWORD\" mariadb -u root \"$MARIADB_DATABASE\" < /tmp/ck_restore.sql"
set "RESTORE_ERR=%ERRORLEVEL%"
docker exec dbserver rm -f /tmp/ck_restore.sql >nul 2>&1

if not "!RESTORE_ERR!"=="0" (
    echo [ERROR] Gagal melakukan restore database.
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)

echo [OK] Database berhasil dipulihkan dari !TARGET_FILE!.
if "%NO_PAUSE%"=="0" pause
exit /b 0

:CANCELLED
echo [BATAL] Proses restore dibatalkan. Tidak ada perubahan pada database.
if "%NO_PAUSE%"=="0" pause
exit /b 0
