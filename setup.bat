@echo off
setlocal EnableExtensions EnableDelayedExpansion
cd /d "%~dp0"

set "NO_PAUSE=0"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"

echo ======================================================================
echo   CHARGEKITA (VOLTECH) - INITIAL SETUP ^& ENVIRONMENT GENERATOR
echo ======================================================================
echo.

where docker >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Docker CLI tidak ditemukan pada PATH sistem ini.
    echo Silakan instal Docker Desktop terlebih dahulu:
    echo   https://www.docker.com/products/docker-desktop/
    goto :END_FAIL
)

set "DOCKER_DESKTOP_EXE="
if exist "%ProgramFiles%\Docker\Docker\Docker Desktop.exe" set "DOCKER_DESKTOP_EXE=%ProgramFiles%\Docker\Docker\Docker Desktop.exe"
if exist "%LOCALAPPDATA%\Programs\Docker\Docker\Docker Desktop.exe" set "DOCKER_DESKTOP_EXE=%LOCALAPPDATA%\Programs\Docker\Docker\Docker Desktop.exe"
if exist "%LOCALAPPDATA%\Programs\DockerDesktop\Docker Desktop.exe" set "DOCKER_DESKTOP_EXE=%LOCALAPPDATA%\Programs\DockerDesktop\Docker Desktop.exe"

if defined DOCKER_DESKTOP_EXE (
    echo [OK] Docker Desktop terdeteksi.
) else (
    echo [INFO] Docker CLI tersedia ^(pastikan Docker Engine / WSL2 aktif saat menjalankan start.bat^).
)

if not exist "mariadb\backup" (
    mkdir "mariadb\backup"
)

if not exist ".env.example" (
    echo [ERROR] File .env.example tidak ditemukan di root repository.
    goto :END_FAIL
)

if exist ".env" (
    echo [INFO] File .env sudah tersedia. Melewati pembuatan ulang agar konfigurasi lokal tidak tertimpa.
    powershell -NoProfile -ExecutionPolicy Bypass -Command ^
      "$lines = Get-Content '.env'; " ^
      "$req = @('MARIADB_ROOT_PASSWORD','MARIADB_PASSWORD','DB_PASSWORD','NAGIOSADMIN_PASS','NAGIOS_MYSQL_PASSWORD'); " ^
      "$missing = @(); " ^
      "foreach ($k in $req) { if (-not ($lines | Where-Object { $_ -match ('^' + $k + '=.+$') })) { $missing += $k } }; " ^
      "if ($missing.Count -gt 0) { Write-Host ('[PERINGATAN] Variabel berikut di .env masih kosong: ' + ($missing -join ', ')) -ForegroundColor Yellow; exit 2 } else { Write-Host '[OK] Seluruh credential wajib di .env sudah terisi lengkap.' -ForegroundColor Green }"
    if errorlevel 2 (
        echo Silakan lengkapi variabel yang masih kosong pada file .env sebelum menjalankan start.bat.
        goto :END_FAIL
    )
) else (
    echo [PROSES] Membuat file .env dari .env.example dengan credential acak yang aman...
    powershell -NoProfile -ExecutionPolicy Bypass -Command ^
      "function New-SafeSecret([int]$len = 24) { " ^
      "  $chars = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'; " ^
      "  $bytes = New-Object byte[] $len; " ^
      "  [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes); " ^
      "  -join ($bytes | ForEach-Object { $chars[$_ %% $chars.Length] }) " ^
      "}; " ^
      "$rootPw = New-SafeSecret 28; " ^
      "$appPw  = New-SafeSecret 24; " ^
      "$nagAdm = New-SafeSecret 18; " ^
      "$nagDb  = New-SafeSecret 24; " ^
      "$tpl = (Get-Content -Raw '.env.example') -replace \"`r`n\", \"`n\"; " ^
      "$tpl = $tpl -replace '(?m)^MARIADB_ROOT_PASSWORD=.*$', ('MARIADB_ROOT_PASSWORD=' + $rootPw); " ^
      "$tpl = $tpl -replace '(?m)^MARIADB_PASSWORD=.*$', ('MARIADB_PASSWORD=' + $appPw); " ^
      "$tpl = $tpl -replace '(?m)^DB_PASSWORD=.*$', ('DB_PASSWORD=' + $appPw); " ^
      "$tpl = $tpl -replace '(?m)^NAGIOSADMIN_PASS=.*$', ('NAGIOSADMIN_PASS=' + $nagAdm); " ^
      "$tpl = $tpl -replace '(?m)^NAGIOS_MYSQL_PASSWORD=.*$', ('NAGIOS_MYSQL_PASSWORD=' + $nagDb); " ^
      "[System.IO.File]::WriteAllText((Join-Path (Get-Location) '.env'), $tpl, (New-Object System.Text.UTF8Encoding($false)))"
    if errorlevel 1 (
        echo [ERROR] Gagal membuat file .env.
        goto :END_FAIL
    )
    echo [OK] File .env berhasil dibuat dengan credential lokal yang aman.
    echo [INFO] Kredensial login dashboard Nagios tersimpan di dalam file .env ^(variabel NAGIOSADMIN_USER dan NAGIOSADMIN_PASS^).
)

echo.
echo [SELESAI] Setup awal ChargeKita berhasil.
echo Langkah berikutnya: jalankan start.bat untuk membangun dan menyalakan seluruh layanan.
if "%NO_PAUSE%"=="0" pause
exit /b 0

:END_FAIL
echo.
if "%NO_PAUSE%"=="0" pause
exit /b 1
