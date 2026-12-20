<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, PUT, PATCH, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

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

function connectChargeKitaSpklu(): PDO
{
    $envHost = getenv('DB_HOST');
    $hosts = ($envHost !== false && $envHost !== '') ? [$envHost, '127.0.0.1'] : ['dbserver', '127.0.0.1'];
    $user = getenv('DB_USER') ?: 'appuser';
    $pass = getenv('DB_PASSWORD');
    $pass = ($pass !== false && $pass !== '') ? $pass : 'secret123';
    $db   = 'chargekita';

    $lastException = null;
    foreach (array_unique($hosts) as $host) {
        try {
            $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
            return new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 3,
            ]);
        } catch (PDOException $e) {
            $lastException = $e;
        }
    }

    throw $lastException ?? new RuntimeException('Unable to connect to MariaDB.');
}

try {
    $pdo = connectChargeKitaSpklu();

    if ($method === 'PUT' || $method === 'PATCH') {
        $raw = file_get_contents('php://input');
        $body = $raw ? json_decode($raw, true) : [];
        if (!is_array($body)) {
            $body = [];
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

        echo json_encode([
            'success' => true,
            'station' => [
                'id'                 => (int) $row['id'],
                'nama_stasiun'       => (string) $row['nama_stasiun'],
                'tipe'               => (string) $row['tipe'],
                'wilayah'            => (string) $row['wilayah'],
                'alamat'             => (string) $row['alamat'],
                'latitude'           => (float) $row['latitude'],
                'longitude'          => (float) $row['longitude'],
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
            'latitude'           => (float) $row['latitude'],
            'longitude'          => (float) $row['longitude'],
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
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Gagal mengambil data spklu_yogyakarta: ' . $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
