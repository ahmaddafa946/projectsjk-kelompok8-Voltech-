Set-Location $PSScriptRoot

$network = "voltech_sjk"
$tgl = Get-Date -Format "yyyyMMdd-HHmm"
$objectKey = "s3://backup-sjk/harian/appdb-$tgl.sql.gz"

Write-Host "[1/4] Membuat dump database appdb..."
docker exec dbserver sh -c 'mariadb-dump -uroot -p$MARIADB_ROOT_PASSWORD --single-transaction appdb | gzip > /tmp/appdb.sql.gz'
if ($LASTEXITCODE -ne 0) { throw "Dump database gagal." }

Write-Host "[2/4] Menyalin file dump ke lokal..."
docker cp dbserver:/tmp/appdb.sql.gz .\appdb.sql.gz
if ($LASTEXITCODE -ne 0) { throw "docker cp gagal." }

Write-Host "[3/4] Mengunggah backup ke Garage ($objectKey)..."
docker run --rm --network $network -v "${PWD}:/aws" --env-file .env amazon/aws-cli --endpoint-url http://garage:3900 s3 cp appdb.sql.gz $objectKey
if ($LASTEXITCODE -ne 0) { throw "Unggah ke Garage gagal." }

Write-Host "[4/4] Membersihkan file sementara..."
docker exec dbserver sh -c 'rm -f /tmp/appdb.sql.gz'
Remove-Item .\appdb.sql.gz -ErrorAction SilentlyContinue

Write-Host "Backup selesai dan tersimpan di $objectKey"
