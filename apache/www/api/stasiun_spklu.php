<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'PUT', 'PATCH'], true)) {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

function mapSpkluStatusToCore(string $status): array
{
    return match (strtolower(trim($status))) {
        'maintenance', 'perawatan' => ['PERAWATAN', 'PERAWATAN'],
        'nonaktif', 'offline'      => ['OFFLINE', 'OFFLINE'],
        default                    => ['AKTIF', 'TERSEDIA'],
    };
}

$conn = chargekita_get_db_connection();
if (!$conn['connected'] || !$conn['pdo'] instanceof PDO) {
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'error'   => 'Koneksi MariaDB sedang tidak tersedia.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = $conn['pdo'];

try {
    if ($method === 'PUT' || $method === 'PATCH') {
        require_role(['OPERATOR_PUSAT', 'PETUGAS_LOKASI', 'TEKNISI']);

        $raw = file_get_contents('php://input');
        $body = $raw ? json_decode($raw, true) : [];
        if (!is_array($body)) {
            $body = [];
        }

        $headerToken = isset($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])
            ? trim($_SERVER['HTTP_X_CSRF_TOKEN'])
            : null;
        $bodyToken = isset($body['csrf_token']) && is_string($body['csrf_token'])
            ? trim($body['csrf_token'])
            : null;
        $csrfTok = ($headerToken !== null && $headerToken !== '') ? $headerToken : $bodyToken;
        if (!verify_csrf_token($csrfTok)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Token CSRF tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $id = isset($body['id']) ? (int) $body['id'] : 0;
        $status = isset($body['status_operasional']) ? strtolower(trim((string) $body['status_operasional'])) : '';
        $allowed = ['aktif', 'maintenance', 'nonaktif'];

        if ($id <= 0 || !in_array($status, $allowed, true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'ID atau status_operasional tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $upd = $pdo->prepare('UPDATE spklu_yogyakarta SET status_operasional = ? WHERE id = ?');
        $upd->execute([$status, $id]);

        $sel = $pdo->prepare('SELECT id, nama_stasiun, tipe, wilayah, alamat, latitude, longitude, status_operasional, catatan, created_at FROM spklu_yogyakarta WHERE id = ? LIMIT 1');
        $sel->execute([$id]);
        $row = $sel->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Stasiun tidak ditemukan.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        [$coreOp, $coreAv] = mapSpkluStatusToCore($status);
        $syncStmt = $pdo->prepare('UPDATE stasiun SET status_operasional = ?, status_ketersediaan = ?, waktu_update_status = NOW() WHERE nama_stasiun = ?');
        $syncStmt->execute([$coreOp, $coreAv, (string) $row['nama_stasiun']]);

        echo json_encode([
            'success' => true,
            'station' => [
                'id'                 => (int) $row['id'],
                'nama_stasiun'       => (string) $row['nama_stasiun'],
                'tipe'               => (string) $row['tipe'],
                'wilayah'            => (string) $row['wilayah'],
                'alamat'             => (string) $row['alamat'],
                'latitude'           => $row['latitude'] !== null ? (float) $row['latitude'] : null,
                'longitude'          => $row['longitude'] !== null ? (float) $row['longitude'] : null,
                'status_operasional' => (string) $row['status_operasional'],
                'catatan'            => $row['catatan'] !== null ? (string) $row['catatan'] : '',
                'created_at'         => (string) $row['created_at'],
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $where = [];
    $params = [];

    if (!empty($_GET['wilayah'])) {
        $where[] = 'wilayah = ?';
        $params[] = trim((string) $_GET['wilayah']);
    }

    if (!empty($_GET['status'])) {
        $where[] = 'LOWER(status_operasional) = LOWER(?)';
        $params[] = trim((string) $_GET['status']);
    }

    if (!empty($_GET['q'])) {
        $q = '%' . trim((string) $_GET['q']) . '%';
        $where[] = '(nama_stasiun LIKE ? OR alamat LIKE ? OR wilayah LIKE ?)';
        $params[] = $q;
        $params[] = $q;
        $params[] = $q;
    }

    $sql = 'SELECT id, nama_stasiun, tipe, wilayah, alamat, latitude, longitude, status_operasional, catatan, created_at FROM spklu_yogyakarta';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $data = array_map(static function (array $row): array {
        return [
            'id'                 => (int) $row['id'],
            'nama_stasiun'       => (string) $row['nama_stasiun'],
            'tipe'               => (string) $row['tipe'],
            'wilayah'            => (string) $row['wilayah'],
            'alamat'             => (string) $row['alamat'],
            'latitude'           => $row['latitude'] !== null ? (float) $row['latitude'] : null,
            'longitude'          => $row['longitude'] !== null ? (float) $row['longitude'] : null,
            'status_operasional' => (string) $row['status_operasional'],
            'catatan'            => $row['catatan'] !== null ? (string) $row['catatan'] : '',
            'created_at'         => (string) $row['created_at'],
        ];
    }, $rows);

    $wilayahList = $pdo->query('SELECT DISTINCT wilayah FROM spklu_yogyakarta ORDER BY wilayah ASC')->fetchAll(PDO::FETCH_COLUMN);
    $statusList  = $pdo->query('SELECT DISTINCT status_operasional FROM spklu_yogyakarta ORDER BY status_operasional ASC')->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode([
        'success'      => true,
        'total'        => count($data),
        'wilayah_list' => $wilayahList,
        'status_list'  => $statusList,
        'data'         => $data,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[ChargeKita SPKLU API] Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Gagal memuat data stasiun SPKLU.',
    ], JSON_UNESCAPED_UNICODE);
}
