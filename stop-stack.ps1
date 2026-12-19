<#
.SYNOPSIS
    Menghentikan seluruh stack Docker ChargeKita secara aman tanpa menghapus volume database.
#>

$ErrorActionPreference = 'Continue'
$RepoRoot = $PSScriptRoot

Write-Host "=== ChargeKita Stack Shutdown ===" -ForegroundColor Cyan

docker info *> $null
if ($LASTEXITCODE -ne 0) {
    Write-Error "Docker Desktop tidak berjalan."
    exit 1
}

Write-Host "[1/3] Menghentikan Nagios Core (nagios_container)..." -ForegroundColor Yellow
docker compose -f (Join-Path $RepoRoot "nagios\docker-compose.nagios.yml") down

Write-Host "[2/3] Menghentikan Apache + PHP (webserver)..." -ForegroundColor Yellow
docker compose -f (Join-Path $RepoRoot "apache\docker-compose.web.yml") --env-file (Join-Path $RepoRoot "apache\.env") down

Write-Host "[3/3] Menghentikan MariaDB (dbserver)..." -ForegroundColor Yellow
docker compose -f (Join-Path $RepoRoot "mariadb\docker-compose.db.yml") --env-file (Join-Path $RepoRoot "mariadb\.env") down

Write-Host ""
Write-Host "Seluruh service telah dihentikan dengan aman. Volume 'mariadb_db_data' tetap dipertahankan." -ForegroundColor Green
