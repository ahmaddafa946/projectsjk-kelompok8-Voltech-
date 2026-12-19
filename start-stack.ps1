<#
.SYNOPSIS
    Menjalankan seluruh stack Docker ChargeKita (MariaDB, Apache + PHP, Nagios Core).
.DESCRIPTION
    Memeriksa Docker Desktop, keberadaan file .env & secrets (tanpa menampilkan isinya),
    network 'voltech', volume 'mariadb_db_data', lalu menjalankan ketiga service secara berurutan.
#>

$ErrorActionPreference = 'Stop'
$RepoRoot = $PSScriptRoot

Write-Host "=== ChargeKita Stack Startup ===" -ForegroundColor Cyan

# 1. Periksa apakah Docker Desktop berjalan
Write-Host "[1/8] Memeriksa Docker Desktop..." -ForegroundColor Yellow
docker info *> $null
if ($LASTEXITCODE -ne 0) {
    Write-Error "Docker Desktop belum berjalan. Jalankan Docker Desktop terlebih dahulu lalu ulangi."
    exit 1
}
Write-Host "      Docker aktif." -ForegroundColor Green

# 2. Pastikan file .env dan secret tersedia (tanpa menampilkan isinya)
Write-Host "[2/8] Memeriksa file konfigurasi (.env & secrets)..." -ForegroundColor Yellow
$RequiredFiles = @(
    (Join-Path $RepoRoot "apache\.env"),
    (Join-Path $RepoRoot "mariadb\.env"),
    (Join-Path $RepoRoot "mariadb\secrets\db_root_password.txt"),
    (Join-Path $RepoRoot "mariadb\secrets\db_app_password.txt")
)
$MissingFiles = @()
foreach ($file in $RequiredFiles) {
    if (-not (Test-Path -LiteralPath $file -PathType Leaf)) {
        $MissingFiles += $file.Replace($RepoRoot + "\", "")
    }
}
if ($MissingFiles.Count -gt 0) {
    Write-Error ("File konfigurasi berikut belum tersedia: " + ($MissingFiles -join ", "))
    exit 1
}
Write-Host "      Seluruh file .env dan secrets tersedia." -ForegroundColor Green

# 3. Pastikan Docker network 'voltech' tersedia
Write-Host "[3/8] Memeriksa Docker network 'voltech'..." -ForegroundColor Yellow
$netExists = docker network ls --filter "name=^voltech$" --format "{{.Name}}"
if ($netExists -ne "voltech") {
    Write-Host "      Membuat network 'voltech'..."
    docker network create voltech | Out-Null
    if ($LASTEXITCODE -ne 0) { exit 1 }
}
Write-Host "      Network 'voltech' siap." -ForegroundColor Green

# 4. Pastikan Docker volume 'mariadb_db_data' tersedia
Write-Host "[4/8] Memeriksa Docker volume 'mariadb_db_data'..." -ForegroundColor Yellow
$volExists = docker volume ls --filter "name=^mariadb_db_data$" --format "{{.Name}}"
if ($volExists -ne "mariadb_db_data") {
    Write-Host "      Membuat volume 'mariadb_db_data'..."
    docker volume create mariadb_db_data | Out-Null
    if ($LASTEXITCODE -ne 0) { exit 1 }
}
Write-Host "      Volume 'mariadb_db_data' siap." -ForegroundColor Green

# 5. Jalankan MariaDB terlebih dahulu
Write-Host "[5/8] Menjalankan MariaDB (dbserver)..." -ForegroundColor Yellow
docker compose -f (Join-Path $RepoRoot "mariadb\docker-compose.db.yml") --env-file (Join-Path $RepoRoot "mariadb\.env") up -d
if ($LASTEXITCODE -ne 0) {
    Write-Error "Gagal menjalankan container MariaDB."
    exit 1
}

# 6. Tunggu MariaDB siap menerima koneksi
Write-Host "[6/8] Menunggu MariaDB siap..." -ForegroundColor Yellow
$MaxWaitSeconds = 45
$Elapsed = 0
$DbReady = $false
while ($Elapsed -lt $MaxWaitSeconds) {
    docker exec dbserver mariadb-admin ping -h localhost --silent *> $null
    if ($LASTEXITCODE -eq 0) {
        $DbReady = $true
        break
    }
    Start-Sleep -Seconds 2
    $Elapsed += 2
}
if (-not $DbReady) {
    Write-Warning "MariaDB belum merespons ping dalam ${MaxWaitSeconds} detik. Melanjutkan startup web server."
} else {
    Write-Host "      MariaDB siap menerima koneksi." -ForegroundColor Green
}

# 7. Jalankan Apache + PHP
Write-Host "[7/8] Menjalankan Apache + PHP (webserver)..." -ForegroundColor Yellow
docker compose -f (Join-Path $RepoRoot "apache\docker-compose.web.yml") --env-file (Join-Path $RepoRoot "apache\.env") up -d --build
if ($LASTEXITCODE -ne 0) {
    Write-Error "Gagal menjalankan container Apache + PHP."
    exit 1
}

# 8. Jalankan Nagios Core
Write-Host "[8/8] Menjalankan Nagios Core (nagios_container)..." -ForegroundColor Yellow
docker compose -f (Join-Path $RepoRoot "nagios\docker-compose.nagios.yml") up -d
if ($LASTEXITCODE -ne 0) {
    Write-Error "Gagal menjalankan container Nagios."
    exit 1
}

Write-Host ""
Write-Host "=== Status Container ===" -ForegroundColor Cyan
docker ps --filter "name=^(dbserver|webserver|nagios_container)$" --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}"

Write-Host ""
Write-Host "=== Alamat Akses Aplikasi ===" -ForegroundColor Cyan
Write-Host "  Homepage ChargeKita : http://localhost:8082/chargekita/"
Write-Host "  Cek Koneksi DB      : http://localhost:8082/cek-db.php"
Write-Host "  Nagios Monitoring   : http://localhost:8000/"
Write-Host ""
