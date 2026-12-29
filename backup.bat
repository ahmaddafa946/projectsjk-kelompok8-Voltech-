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
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$cmd = 'mariadb-dump -u root -p\"$MARIADB_ROOT_PASSWORD\" --single-transaction --routines --triggers --events \"$MARIADB_DATABASE\"' + \"`n\"; " ^
  "$out = $cmd | docker exec -i dbserver sh; " ^
  "if ($LASTEXITCODE -ne 0 -or -not $out) { exit 1 }; " ^
  "[System.IO.File]::WriteAllText($env:BACKUP_FILE, ($out -join \"`n\"), (New-Object System.Text.UTF8Encoding($false)))"

if errorlevel 1 (
    if exist "!BACKUP_FILE!" del /q "!BACKUP_FILE!"
    echo [ERROR] Backup database gagal dibuat.
    if "%NO_PAUSE%"=="0" pause
    exit /b 1
)

for %%F in ("!BACKUP_FILE!") do set "FSIZE=%%~zF"
echo [OK] Backup database berhasil disimpan:
echo      Lokasi : !BACKUP_FILE!
echo      Ukuran : !FSIZE! bytes
if "%NO_PAUSE%"=="0" pause
exit /b 0
