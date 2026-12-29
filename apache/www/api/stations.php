<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/db.php';

function jsonResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return $_POST ?: [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function requireApiCsrf(array $body): void
{
    $headerToken = isset($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])
        ? $_SERVER['HTTP_X_CSRF_TOKEN']
        : null;
    $bodyToken = isset($body['csrf_token']) && is_string($body['csrf_token'])
        ? $body['csrf_token']
        : null;
    $token = $headerToken ?? $bodyToken;

    if (!verify_csrf_token($token)) {
        jsonResponse(['ok' => false, 'error' => 'Token keamanan CSRF tidak valid.'], 403);
    }
}

function nextStationCode(PDO $pdo, string $category): string
{
    $prefix = $category === 'BATTERY_SWAP' ? 'SWP' : 'SPK';
    $stmt = $pdo->prepare("SELECT code FROM ck_stations WHERE code LIKE ?");
    $stmt->execute([$prefix . '-%']);
    $maxNum = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $code) {
        if (preg_match('/^' . $prefix . '-(\d+)$/', (string) $code, $m)) {
            $num = (int) $m[1];
            if ($num > $maxNum) {
                $maxNum = $num;
            }
        }
    }
    return sprintf('%s-%02d', $prefix, $maxNum + 1);
}

function mapCkStatusToCore(string $status): array
{
    return match ($status) {
        'Digunakan' => ['AKTIF', 'DIGUNAKAN', 'aktif'],
        'Perawatan' => ['PERAWATAN', 'PERAWATAN', 'maintenance'],
        'Offline'   => ['OFFLINE', 'OFFLINE', 'nonaktif'],
        default     => ['AKTIF', 'TERSEDIA', 'aktif'],
    };
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        require_role(['OPERATOR_PUSAT', 'PETUGAS_LOKASI', 'TEKNISI', 'MITRA']);
        $pdo = getDbConnection();

        if (!empty($_GET['code'])) {
            $stmt = $pdo->prepare("SELECT * FROM ck_stations WHERE code = ? LIMIT 1");
            $stmt->execute([trim((string) $_GET['code'])]);
            $station = $stmt->fetch();
            if (!$station) {
                jsonResponse(['error' => 'Stasiun tidak ditemukan.'], 404);
            }
            jsonResponse(['station' => $station]);
        }

        $where = [];
        $params = [];

        if (!empty($_GET['category']) && in_array($_GET['category'], ['SPKLU', 'BATTERY_SWAP'], true)) {
            $where[] = 'category = ?';
            $params[] = $_GET['category'];
        }
        if (!empty($_GET['q'])) {
            $q = '%' . trim((string) $_GET['q']) . '%';
            $where[] = '(code LIKE ? OR name LIKE ? OR partner LIKE ?)';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        $sql = "SELECT * FROM ck_stations";
        if ($where) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY code ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $stations = $stmt->fetchAll();

        $summaryRow = $pdo->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN category = 'SPKLU' THEN 1 ELSE 0 END) AS spklu,
                SUM(CASE WHEN category = 'BATTERY_SWAP' THEN 1 ELSE 0 END) AS swap
            FROM ck_stations
        ")->fetch();

        jsonResponse([
            'stations' => $stations,
            'counts' => [
                'total' => (int) ($summaryRow['total'] ?? 0),
                'spklu' => (int) ($summaryRow['spklu'] ?? 0),
                'swap'  => (int) ($summaryRow['swap'] ?? 0),
            ],
        ]);
    }

    if ($method === 'POST') {
        require_role(['OPERATOR_PUSAT']);
        $data = getJsonBody();
        requireApiCsrf($data);
        $pdo = getDbConnection();

        $name = trim((string) ($data['name'] ?? ''));
        $latRaw = trim((string) ($data['latitude'] ?? ''));
        $lngRaw = trim((string) ($data['longitude'] ?? ''));
        $partner = trim((string) ($data['partner'] ?? ''));
        $category = ($data['category'] ?? 'SPKLU') === 'BATTERY_SWAP' ? 'BATTERY_SWAP' : 'SPKLU';

        if ($name === '' || $latRaw === '' || $lngRaw === '' || !is_numeric($latRaw) || !is_numeric($lngRaw)) {
            jsonResponse(['error' => 'Nama dan koordinat wajib diisi dengan angka yang valid.'], 422);
        }

        $lat = (float) $latRaw;
        $lng = (float) $lngRaw;
        $code = nextStationCode($pdo, $category);
        $capacity = trim((string) ($data['capacity'] ?? ($category === 'BATTERY_SWAP' ? '10 slot' : '2 konektor')));
        $partnerVal = $partner !== '' ? $partner : 'D.I. Yogyakarta';

        $stmt = $pdo->prepare("
            INSERT INTO ck_stations (code, name, category, latitude, longitude, partner, capacity, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Tersedia')
        ");
        $stmt->execute([$code, $name, $category, $lat, $lng, $partnerVal, $capacity]);

        $defaultMitraId = (int) $pdo->query('SELECT mitra_id FROM mitra_lokasi ORDER BY mitra_id ASC LIMIT 1')->fetchColumn();
        if ($defaultMitraId > 0) {
            $syncCore = $pdo->prepare("
                INSERT INTO stasiun (mitra_id, nama_stasiun, jenis_stasiun, alamat, kota, latitude, longitude, status_operasional, status_ketersediaan, waktu_update_status)
                VALUES (?, ?, ?, ?, 'D.I. Yogyakarta', ?, ?, 'AKTIF', 'TERSEDIA', NOW())
            ");
            $syncCore->execute([$defaultMitraId, $name, $category, $partnerVal, $lat, $lng]);
        }

        if ($category === 'SPKLU') {
            $syncSpklu = $pdo->prepare("
                INSERT INTO spklu_yogyakarta (nama_stasiun, tipe, wilayah, alamat, latitude, longitude, status_operasional, catatan)
                VALUES (?, ?, 'D.I. Yogyakarta', ?, ?, ?, 'aktif', ?)
                ON DUPLICATE KEY UPDATE latitude = VALUES(latitude), longitude = VALUES(longitude)
            ");
            $syncSpklu->execute([$name, $capacity, $partnerVal, $lat, $lng, $code]);
        } else {
            $syncSwap = $pdo->prepare("
                INSERT INTO battery_swap_lokasi (nama, alamat, kecamatan, kabupaten, provinsi, latitude, longitude, tipe, status)
                VALUES (?, ?, 'Depok', 'Sleman', 'DI Yogyakarta', ?, ?, 'battery_swap', 'aktif')
                ON DUPLICATE KEY UPDATE latitude = VALUES(latitude), longitude = VALUES(longitude)
            ");
            $syncSwap->execute([$name, $partnerVal, $lat, $lng]);
        }

        $created = $pdo->prepare("SELECT * FROM ck_stations WHERE code = ? LIMIT 1");
        $created->execute([$code]);
        jsonResponse(['station' => $created->fetch()], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $data = getJsonBody();
        $isStatusOnlyPatch = ($method === 'PATCH')
            && !isset($data['name'])
            && !isset($data['latitude'])
            && !isset($data['longitude'])
            && !isset($data['partner']);

        if ($isStatusOnlyPatch) {
            require_role(['OPERATOR_PUSAT', 'PETUGAS_LOKASI', 'TEKNISI']);
        } else {
            require_role(['OPERATOR_PUSAT']);
        }

        requireApiCsrf($data);
        $pdo = getDbConnection();

        $code = trim((string) ($data['code'] ?? $_GET['code'] ?? ''));
        if ($code === '') {
            jsonResponse(['error' => 'Kode stasiun wajib disertakan.'], 422);
        }

        $prevStmt = $pdo->prepare("SELECT * FROM ck_stations WHERE code = ? LIMIT 1");
        $prevStmt->execute([$code]);
        $prevRow = $prevStmt->fetch();
        if (!$prevRow) {
            jsonResponse(['error' => 'Stasiun tidak ditemukan.'], 404);
        }

        $fields = [];
        $params = [];

        if (isset($data['name']) && trim((string) $data['name']) !== '') {
            $fields[] = 'name = ?';
            $params[] = trim((string) $data['name']);
        }
        if (isset($data['latitude']) && is_numeric($data['latitude'])) {
            $fields[] = 'latitude = ?';
            $params[] = (float) $data['latitude'];
        }
        if (isset($data['longitude']) && is_numeric($data['longitude'])) {
            $fields[] = 'longitude = ?';
            $params[] = (float) $data['longitude'];
        }
        if (isset($data['partner'])) {
            $fields[] = 'partner = ?';
            $params[] = trim((string) $data['partner']);
        }
        if (isset($data['status']) && in_array($data['status'], ['Tersedia', 'Digunakan', 'Offline', 'Perawatan'], true)) {
            $fields[] = 'status = ?';
            $params[] = $data['status'];
        }

        if (!$fields) {
            jsonResponse(['error' => 'Tidak ada perubahan yang dikirim.'], 422);
        }

        $params[] = $code;
        $stmt = $pdo->prepare("UPDATE ck_stations SET " . implode(', ', $fields) . " WHERE code = ?");
        $stmt->execute($params);

        $updated = $pdo->prepare("SELECT * FROM ck_stations WHERE code = ? LIMIT 1");
        $updated->execute([$code]);
        $row = $updated->fetch();

        [$coreOp, $coreAv, $opSimple] = mapCkStatusToCore((string) $row['status']);
        $syncCoreUpd = $pdo->prepare("
            UPDATE stasiun
            SET nama_stasiun = ?, latitude = ?, longitude = ?, status_operasional = ?, status_ketersediaan = ?, waktu_update_status = NOW()
            WHERE nama_stasiun = ?
        ");
        $syncCoreUpd->execute([
            (string) $row['name'],
            (float) $row['latitude'],
            (float) $row['longitude'],
            $coreOp,
            $coreAv,
            (string) $prevRow['name'],
        ]);

        if (($row['category'] ?? '') === 'SPKLU') {
            $pdo->prepare("UPDATE spklu_yogyakarta SET nama_stasiun = ?, latitude = ?, longitude = ?, status_operasional = ? WHERE nama_stasiun = ?")
                ->execute([(string) $row['name'], (float) $row['latitude'], (float) $row['longitude'], $opSimple, (string) $prevRow['name']]);
        } else {
            $pdo->prepare("UPDATE battery_swap_lokasi SET nama = ?, latitude = ?, longitude = ?, status = ? WHERE nama = ?")
                ->execute([(string) $row['name'], (float) $row['latitude'], (float) $row['longitude'], $opSimple, (string) $prevRow['name']]);
        }

        jsonResponse(['station' => $row]);
    }

    if ($method === 'DELETE') {
        require_role(['OPERATOR_PUSAT']);
        $data = getJsonBody();
        requireApiCsrf($data);
        $pdo = getDbConnection();

        $code = trim((string) ($_GET['code'] ?? $data['code'] ?? ''));
        if ($code === '') {
            jsonResponse(['error' => 'Kode stasiun wajib disertakan.'], 422);
        }

        $prevStmt = $pdo->prepare("SELECT * FROM ck_stations WHERE code = ? LIMIT 1");
        $prevStmt->execute([$code]);
        $prevRow = $prevStmt->fetch();

        $stmt = $pdo->prepare("DELETE FROM ck_stations WHERE code = ?");
        $stmt->execute([$code]);
        if ($stmt->rowCount() === 0) {
            jsonResponse(['error' => 'Stasiun tidak ditemukan.'], 404);
        }

        if ($prevRow) {
            $pdo->prepare("DELETE FROM spklu_yogyakarta WHERE nama_stasiun = ?")->execute([(string) $prevRow['name']]);
            $pdo->prepare("DELETE FROM battery_swap_lokasi WHERE nama = ?")->execute([(string) $prevRow['name']]);
            $delCore = $pdo->prepare("
                DELETE FROM stasiun
                WHERE nama_stasiun = ?
                  AND NOT EXISTS (SELECT 1 FROM gangguan g WHERE g.stasiun_id = stasiun.stasiun_id)
                  AND NOT EXISTS (SELECT 1 FROM riwayat_aktivitas r WHERE r.stasiun_id = stasiun.stasiun_id)
            ");
            $delCore->execute([(string) $prevRow['name']]);
        }

        jsonResponse(['deleted' => true, 'code' => $code]);
    }

    jsonResponse(['error' => 'Metode tidak didukung.'], 405);
} catch (Throwable $e) {
    error_log('[ChargeKita Stations API] Error: ' . $e->getMessage());
    jsonResponse(['error' => 'Permintaan tidak dapat diproses saat ini.'], 500);
}
