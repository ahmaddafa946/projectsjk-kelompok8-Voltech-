<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';

date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'ok'         => false,
        'error_code' => 'METHOD_NOT_ALLOWED',
        'message'    => 'Metode HTTP tidak diizinkan.',
        'stations'   => [],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function ck_map_normalize_status(string $operasional, string $ketersediaan): array
{
    $op = mb_strtolower(trim($operasional));
    $av = mb_strtolower(trim($ketersediaan));

    if (
        str_contains($op, 'rawat') || str_contains($op, 'mainten') || str_contains($op, 'servis') ||
        str_contains($av, 'rawat') || str_contains($av, 'mainten') || str_contains($av, 'servis')
    ) {
        return ['key' => 'perawatan', 'label' => 'Perawatan', 'short' => 'MTN'];
    }

    if (
        str_contains($op, 'offline') || str_contains($op, 'nonaktif') || str_contains($op, 'mati') ||
        str_contains($op, 'tutup') || str_contains($op, 'gangguan') ||
        str_contains($av, 'offline') || str_contains($av, 'nonaktif') || str_contains($av, 'gangguan')
    ) {
        return ['key' => 'offline', 'label' => 'Offline', 'short' => 'OFF'];
    }

    if (
        str_contains($av, 'guna') || str_contains($av, 'pakai') || str_contains($av, 'penuh') ||
        str_contains($av, 'sibuk') || str_contains($av, 'charg')
    ) {
        return ['key' => 'digunakan', 'label' => 'Digunakan', 'short' => 'USE'];
    }

    return ['key' => 'tersedia', 'label' => 'Tersedia', 'short' => 'OK'];
}

function ck_map_format_updated(?string $datetime): ?string
{
    if ($datetime === null || trim($datetime) === '') {
        return null;
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    try {
        $dt = new DateTimeImmutable($datetime, new DateTimeZone('Asia/Jakarta'));
        return $dt->format('d') . ' ' . $months[(int) $dt->format('n')] . ' ' . $dt->format('Y') . ', ' . $dt->format('H:i') . ' WIB';
    } catch (Exception $e) {
        return null;
    }
}

$conn = chargekita_get_db_connection();
if (!$conn['connected'] || !$conn['pdo'] instanceof PDO) {
    http_response_code(503);
    echo json_encode([
        'ok'         => false,
        'error_code' => 'DB_OFFLINE',
        'message'    => 'Koneksi ke basis data MariaDB sedang tidak tersedia.',
        'stations'   => [],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = $conn['pdo'];

try {
    $tblStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tbl'
    );
    $tblStmt->execute([':tbl' => 'stasiun']);
    $tableExists = ((int) $tblStmt->fetchColumn()) > 0;

    if (!$tableExists) {
        echo json_encode([
            'ok'           => true,
            'schema_ready' => false,
            'total'        => 0,
            'stations'     => [],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $sql = "SELECT stasiun_id, mitra_id, nama_stasiun, jenis_stasiun, alamat, kota,
                   latitude, longitude, status_operasional, status_ketersediaan, waktu_update_status
            FROM stasiun
            WHERE jenis_stasiun IN ('SPKLU', 'BATTERY_SWAP')
            ORDER BY nama_stasiun ASC, stasiun_id ASC";

    $rows = $pdo->query($sql)->fetchAll();
    $stations = [];

    foreach ($rows as $row) {
        $rawLat = $row['latitude'];
        $rawLng = $row['longitude'];
        $hasValidCoords = false;
        $lat = null;
        $lng = null;

        if ($rawLat !== null && $rawLng !== null && is_numeric($rawLat) && is_numeric($rawLng)) {
            $fLat = (float) $rawLat;
            $fLng = (float) $rawLng;
            if ($fLat >= -90.0 && $fLat <= 90.0 && $fLng >= -180.0 && $fLng <= 180.0 && !($fLat == 0.0 && $fLng == 0.0)) {
                $hasValidCoords = true;
                $lat = round($fLat, 7);
                $lng = round($fLng, 7);
            }
        }

        $jenis = ((string) $row['jenis_stasiun']) === 'BATTERY_SWAP' ? 'BATTERY_SWAP' : 'SPKLU';
        $statusOp = trim((string) ($row['status_operasional'] ?? ''));
        $statusAv = trim((string) ($row['status_ketersediaan'] ?? ''));
        $mapped = ck_map_normalize_status($statusOp, $statusAv);

        $stations[] = [
            'id'                  => (int) $row['stasiun_id'],
            'mitra_id'            => (int) $row['mitra_id'],
            'nama_stasiun'        => trim((string) ($row['nama_stasiun'] ?? '')),
            'jenis_stasiun'       => $jenis,
            'jenis_label'         => $jenis === 'BATTERY_SWAP' ? 'Battery Swap' : 'SPKLU',
            'alamat'              => trim((string) ($row['alamat'] ?? '')),
            'kota'                => trim((string) ($row['kota'] ?? '')),
            'latitude'            => $lat,
            'longitude'           => $lng,
            'has_valid_coords'    => $hasValidCoords,
            'status_operasional'  => $statusOp !== '' ? $statusOp : 'Tidak diketahui',
            'status_ketersediaan' => $statusAv !== '' ? $statusAv : 'Tidak diketahui',
            'status_key'          => $mapped['key'],
            'status_label'        => $mapped['label'],
            'status_short'        => $mapped['short'],
            'waktu_update'        => ck_map_format_updated(
                isset($row['waktu_update_status']) ? (string) $row['waktu_update_status'] : null
            ),
        ];
    }

    echo json_encode([
        'ok'           => true,
        'schema_ready' => true,
        'total'        => count($stations),
        'stations'     => $stations,
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('[ChargeKita Public Map] Query failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok'         => false,
        'error_code' => 'QUERY_ERROR',
        'message'    => 'Terjadi kendala saat memuat data stasiun.',
        'stations'   => [],
    ], JSON_UNESCAPED_UNICODE);
}
