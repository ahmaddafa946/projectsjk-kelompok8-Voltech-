<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function connectChargeKitaBatterySwap(): PDO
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

function formatBatterySwapRow(array $row): array
{
    return [
        'id'        => (int) $row['id'],
        'nama'      => (string) $row['nama'],
        'alamat'    => (string) $row['alamat'],
        'kecamatan' => $row['kecamatan'] !== null ? (string) $row['kecamatan'] : '',
        'kabupaten' => $row['kabupaten'] !== null ? (string) $row['kabupaten'] : '',
        'provinsi'  => $row['provinsi'] !== null ? (string) $row['provinsi'] : '',
        'kode_pos'  => $row['kode_pos'] !== null ? (string) $row['kode_pos'] : '',
        'plus_code' => $row['plus_code'] !== null ? (string) $row['plus_code'] : '',
        'latitude'  => $row['latitude'] !== null ? (float) $row['latitude'] : null,
        'longitude' => $row['longitude'] !== null ? (float) $row['longitude'] : null,
        'tipe'      => $row['tipe'] !== null ? (string) $row['tipe'] : 'battery_swap',
        'status'    => $row['status'] !== null ? (string) $row['status'] : 'aktif',
    ];
}

try {
    $pdo = connectChargeKitaBatterySwap();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $where = [];
        $params = [];

        if (!empty($_GET['kecamatan'])) {
            $where[] = 'kecamatan = ?';
            $params[] = trim((string) $_GET['kecamatan']);
        }
        if (!empty($_GET['status'])) {
            $where[] = 'LOWER(status) = LOWER(?)';
            $params[] = trim((string) $_GET['status']);
        }
        if (!empty($_GET['q'])) {
            $q = '%' . trim((string) $_GET['q']) . '%';
            $where[] = '(nama LIKE ? OR alamat LIKE ? OR kecamatan LIKE ? OR kode_pos LIKE ?)';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        $sql = 'SELECT id, nama, alamat, kecamatan, kabupaten, provinsi, kode_pos, plus_code, latitude, longitude, tipe, status FROM battery_swap_lokasi';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $data = array_map('formatBatterySwapRow', $rows);
        $kecamatanList = $pdo->query('SELECT DISTINCT kecamatan FROM battery_swap_lokasi WHERE kecamatan IS NOT NULL ORDER BY kecamatan ASC')->fetchAll(PDO::FETCH_COLUMN);
        $statusList = $pdo->query('SELECT DISTINCT status FROM battery_swap_lokasi WHERE status IS NOT NULL ORDER BY status ASC')->fetchAll(PDO::FETCH_COLUMN);

        echo json_encode([
            'success'        => true,
            'total'          => count($data),
            'kecamatan_list' => $kecamatanList,
            'status_list'    => $statusList,
            'data'           => $data,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $body = $raw ? json_decode($raw, true) : $_POST;
        if (!is_array($body)) {
            $body = [];
        }

        $nama = trim((string) ($body['nama'] ?? ''));
        $alamat = trim((string) ($body['alamat'] ?? ''));
        if ($nama === '' || $alamat === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Nama dan alamat wajib diisi.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $kecamatan = trim((string) ($body['kecamatan'] ?? ''));
        $kabupaten = trim((string) ($body['kabupaten'] ?? 'Sleman'));
        $provinsi = trim((string) ($body['provinsi'] ?? 'DI Yogyakarta'));
        $kodePos = trim((string) ($body['kode_pos'] ?? ''));
        $lat = isset($body['latitude']) && is_numeric($body['latitude']) ? (float) $body['latitude'] : null;
        $lng = isset($body['longitude']) && is_numeric($body['longitude']) ? (float) $body['longitude'] : null;
        $status = trim((string) ($body['status'] ?? 'aktif')) ?: 'aktif';

        $stmt = $pdo->prepare('
            INSERT INTO battery_swap_lokasi (nama, alamat, kecamatan, kabupaten, provinsi, kode_pos, latitude, longitude, tipe, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $nama,
            $alamat,
            $kecamatan !== '' ? $kecamatan : null,
            $kabupaten !== '' ? $kabupaten : null,
            $provinsi !== '' ? $provinsi : null,
            $kodePos !== '' ? $kodePos : null,
            $lat,
            $lng,
            'battery_swap',
            $status,
        ]);

        $id = (int) $pdo->lastInsertId();
        $sel = $pdo->prepare('SELECT id, nama, alamat, kecamatan, kabupaten, provinsi, kode_pos, plus_code, latitude, longitude, tipe, status FROM battery_swap_lokasi WHERE id = ? LIMIT 1');
        $sel->execute([$id]);
        $row = $sel->fetch();

        http_response_code(201);
        echo json_encode([
            'success' => true,
            'station' => $row ? formatBatterySwapRow($row) : null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $raw = file_get_contents('php://input');
        $body = $raw ? json_decode($raw, true) : [];
        if (!is_array($body)) {
            $body = [];
        }

        $id = isset($body['id']) ? (int) $body['id'] : 0;
        if ($id <= 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'ID lokasi wajib diisi.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $fields = [];
        $params = [];
        if (isset($body['status'])) {
            $status = strtolower(trim((string) $body['status']));
            if (!in_array($status, ['aktif', 'maintenance', 'nonaktif'], true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Status tidak valid.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $fields[] = 'status = ?';
            $params[] = $status;
        }
        if (array_key_exists('latitude', $body) && array_key_exists('longitude', $body)) {
            $fields[] = 'latitude = ?';
            $fields[] = 'longitude = ?';
            $params[] = is_numeric($body['latitude']) ? (float) $body['latitude'] : null;
            $params[] = is_numeric($body['longitude']) ? (float) $body['longitude'] : null;
        }

        if (!$fields) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Tidak ada field yang diperbarui.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $params[] = $id;
        $stmt = $pdo->prepare('UPDATE battery_swap_lokasi SET ' . implode(', ', $fields) . ' WHERE id = ?');
        $stmt->execute($params);

        $sel = $pdo->prepare('SELECT id, nama, alamat, kecamatan, kabupaten, provinsi, kode_pos, plus_code, latitude, longitude, tipe, status FROM battery_swap_lokasi WHERE id = ? LIMIT 1');
        $sel->execute([$id]);
        $row = $sel->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Lokasi tidak ditemukan.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode([
            'success' => true,
            'station' => formatBatterySwapRow($row),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Gagal mengakses battery_swap_lokasi: ' . $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
