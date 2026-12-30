<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/form_helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/**
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function formatBatterySwapRow(array $row): array
{
    return [
        'id'                  => (int) $row['id'],
        'stasiun_id'          => isset($row['stasiun_id']) && $row['stasiun_id'] !== null ? (int) $row['stasiun_id'] : null,
        'mitra_id'            => isset($row['mitra_id']) && $row['mitra_id'] !== null ? (int) $row['mitra_id'] : 1,
        'nama_mitra'          => isset($row['nama_mitra']) && $row['nama_mitra'] !== null ? (string) $row['nama_mitra'] : '',
        'nama'                => (string) $row['nama'],
        'alamat'              => (string) $row['alamat'],
        'kecamatan'           => $row['kecamatan'] !== null ? (string) $row['kecamatan'] : '',
        'kabupaten'           => $row['kabupaten'] !== null ? (string) $row['kabupaten'] : 'Kabupaten Sleman',
        'provinsi'            => $row['provinsi'] !== null ? (string) $row['provinsi'] : 'DI Yogyakarta',
        'kode_pos'            => $row['kode_pos'] !== null ? (string) $row['kode_pos'] : '',
        'plus_code'           => $row['plus_code'] !== null ? (string) $row['plus_code'] : '',
        'latitude'            => $row['latitude'] !== null ? (float) $row['latitude'] : null,
        'longitude'           => $row['longitude'] !== null ? (float) $row['longitude'] : null,
        'tipe'                => $row['tipe'] !== null ? (string) $row['tipe'] : 'battery_swap',
        'status'              => $row['status'] !== null ? (string) $row['status'] : 'aktif',
        'status_operasional'  => isset($row['status_operasional']) && $row['status_operasional'] !== null ? (string) $row['status_operasional'] : 'AKTIF',
        'status_ketersediaan' => isset($row['status_ketersediaan']) && $row['status_ketersediaan'] !== null ? (string) $row['status_ketersediaan'] : 'TERSEDIA',
    ];
}

/**
 * @return array{0: string, 1: string, 2: string}
 */
function mapSwapStatusToCore(string $status, ?string $ketersediaan = null): array
{
    $norm = strtolower(trim($status));
    if (in_array($norm, ['maintenance', 'perawatan'], true)) {
        return ['PERAWATAN', 'PERAWATAN', 'maintenance'];
    }
    if (in_array($norm, ['nonaktif', 'offline'], true)) {
        return ['OFFLINE', 'OFFLINE', 'nonaktif'];
    }

    $av = $ketersediaan !== null ? strtoupper(trim($ketersediaan)) : 'TERSEDIA';
    if (!in_array($av, ['TERSEDIA', 'DIGUNAKAN', 'PERAWATAN', 'OFFLINE'], true)) {
        $av = 'TERSEDIA';
    }
    if ($av === 'PERAWATAN') {
        return ['PERAWATAN', 'PERAWATAN', 'maintenance'];
    }
    if ($av === 'OFFLINE') {
        return ['OFFLINE', 'OFFLINE', 'nonaktif'];
    }
    return ['AKTIF', $av, 'aktif'];
}

$conn = chargekita_get_db_connection();
if (!$conn['connected'] || !$conn['pdo'] instanceof PDO) {
    ck_api_json_response([
        'ok'      => false,
        'success' => false,
        'error'   => 'Koneksi MariaDB sedang tidak tersedia.',
    ], 503);
}

$pdo = $conn['pdo'];

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // =========================================================================
    // GET: DIREKTORI LOKASI BATTERY SWAP + DATA MITRA
    // =========================================================================
    if ($method === 'GET') {
        if (!empty($_GET['id']) && ctype_digit((string) $_GET['id'])) {
            $stmt = $pdo->prepare(
                'SELECT b.*, s.stasiun_id, s.mitra_id, s.status_operasional, s.status_ketersediaan, m.nama_mitra
                 FROM battery_swap_lokasi b
                 LEFT JOIN stasiun s ON s.nama_stasiun = b.nama
                 LEFT JOIN mitra_lokasi m ON m.mitra_id = s.mitra_id
                 WHERE b.id = ?
                 LIMIT 1'
            );
            $stmt->execute([(int) $_GET['id']]);
            $row = $stmt->fetch();
            if (!is_array($row)) {
                ck_api_json_response(['ok' => false, 'success' => false, 'error' => 'Lokasi Battery Swap tidak ditemukan.'], 404);
            }
            ck_api_json_response(['ok' => true, 'success' => true, 'station' => formatBatterySwapRow($row)]);
        }

        $where = [];
        $params = [];

        if (!empty($_GET['kecamatan'])) {
            $where[] = 'b.kecamatan = ?';
            $params[] = trim((string) $_GET['kecamatan']);
        }
        if (!empty($_GET['status'])) {
            $where[] = 'LOWER(b.status) = LOWER(?)';
            $params[] = trim((string) $_GET['status']);
        }
        if (!empty($_GET['q'])) {
            $q = '%' . trim((string) $_GET['q']) . '%';
            $where[] = '(b.nama LIKE ? OR b.alamat LIKE ? OR b.kecamatan LIKE ? OR b.kode_pos LIKE ?)';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        $sql = 'SELECT b.id, b.nama, b.alamat, b.kecamatan, b.kabupaten, b.provinsi, b.kode_pos, b.plus_code,
                       b.latitude, b.longitude, b.tipe, b.status,
                       s.stasiun_id, s.mitra_id, s.status_operasional, s.status_ketersediaan, m.nama_mitra
                FROM battery_swap_lokasi b
                LEFT JOIN stasiun s ON s.nama_stasiun = b.nama
                LEFT JOIN mitra_lokasi m ON m.mitra_id = s.mitra_id';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY b.id ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $data = array_map('formatBatterySwapRow', $rows);
        $kecamatanList = $pdo->query('SELECT DISTINCT kecamatan FROM battery_swap_lokasi WHERE kecamatan IS NOT NULL ORDER BY kecamatan ASC')->fetchAll(PDO::FETCH_COLUMN);
        $statusList = $pdo->query('SELECT DISTINCT status FROM battery_swap_lokasi WHERE status IS NOT NULL ORDER BY status ASC')->fetchAll(PDO::FETCH_COLUMN);
        $mitraList = $pdo->query('SELECT mitra_id, nama_mitra FROM mitra_lokasi ORDER BY mitra_id ASC')->fetchAll();

        ck_api_json_response([
            'ok'             => true,
            'success'        => true,
            'total'          => count($data),
            'kecamatan_list' => $kecamatanList,
            'status_list'    => $statusList,
            'mitra_list'     => $mitraList,
            'data'           => $data,
        ]);
    }

    // =========================================================================
    // POST: TAMBAH LOKASI BATTERY SWAP BARU
    // =========================================================================
    if ($method === 'POST') {
        $authUser = require_role(['OPERATOR_PUSAT']);
        $body = ck_api_read_input();
        ck_api_require_csrf($body);

        $nama = trim((string) ($body['nama'] ?? ''));
        $alamat = trim((string) ($body['alamat'] ?? ''));
        $kecamatan = trim((string) ($body['kecamatan'] ?? ''));
        $kabupaten = trim((string) ($body['kabupaten'] ?? 'Kabupaten Sleman'));
        $provinsi = trim((string) ($body['provinsi'] ?? 'DI Yogyakarta'));
        $kodePos = trim((string) ($body['kode_pos'] ?? ''));
        $plusCode = trim((string) ($body['plus_code'] ?? ''));
        $rawStatus = trim((string) ($body['status'] ?? 'aktif')) ?: 'aktif';
        $rawKetersediaan = isset($body['status_ketersediaan']) ? (string) $body['status_ketersediaan'] : null;

        $coordCheck = ck_validate_coordinates($body['latitude'] ?? null, $body['longitude'] ?? null, false);

        $errors = [];
        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 150) {
            $errors['nama'] = 'Nama lokasi Battery Swap wajib diisi (3–150 karakter).';
        }
        if (mb_strlen($alamat) < 5) {
            $errors['alamat'] = 'Alamat lengkap lokasi wajib diisi (minimal 5 karakter).';
        }
        if (!$coordCheck['ok']) {
            $errors['latitude'] = (string) $coordCheck['error'];
        }
        if (!empty($errors)) {
            ck_api_json_response([
                'ok'      => false,
                'success' => false,
                'error'   => (string) reset($errors),
                'errors'  => $errors,
            ], 422);
        }

        $dup = $pdo->prepare('SELECT id FROM battery_swap_lokasi WHERE LOWER(nama) = LOWER(?) LIMIT 1');
        $dup->execute([$nama]);
        if ($dup->fetchColumn()) {
            ck_api_json_response([
                'ok'      => false,
                'success' => false,
                'error'   => 'Nama lokasi Battery Swap sudah terdaftar.',
                'errors'  => ['nama' => 'Gunakan nama lokasi yang unik.'],
            ], 422);
        }

        $mitraId = isset($body['mitra_id']) && (int) $body['mitra_id'] > 0 ? (int) $body['mitra_id'] : 0;
        if ($mitraId > 0) {
            $mChk = $pdo->prepare('SELECT mitra_id FROM mitra_lokasi WHERE mitra_id = ? LIMIT 1');
            $mChk->execute([$mitraId]);
            if (!$mChk->fetchColumn()) {
                ck_api_json_response(['ok' => false, 'success' => false, 'error' => 'Mitra pemilik tidak valid.'], 422);
            }
        } else {
            $mitraId = (int) $pdo->query('SELECT mitra_id FROM mitra_lokasi ORDER BY mitra_id ASC LIMIT 1')->fetchColumn();
        }

        [$coreOp, $coreAv, $simpleStatus] = mapSwapStatusToCore($rawStatus, $rawKetersediaan);
        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO battery_swap_lokasi (nama, alamat, kecamatan, kabupaten, provinsi, kode_pos, plus_code, latitude, longitude, tipe, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $nama,
                $alamat,
                $kecamatan !== '' ? $kecamatan : null,
                $kabupaten !== '' ? $kabupaten : 'Kabupaten Sleman',
                $provinsi !== '' ? $provinsi : 'DI Yogyakarta',
                $kodePos !== '' ? $kodePos : null,
                $plusCode !== '' ? $plusCode : null,
                $coordCheck['lat'],
                $coordCheck['lng'],
                'battery_swap',
                $simpleStatus,
            ]);
            $id = (int) $pdo->lastInsertId();

            $newStasiunId = null;
            if ($mitraId > 0) {
                $syncIns = $pdo->prepare(
                    "INSERT INTO stasiun (mitra_id, nama_stasiun, jenis_stasiun, alamat, kota, latitude, longitude, status_operasional, status_ketersediaan, waktu_update_status)
                     VALUES (?, ?, 'BATTERY_SWAP', ?, ?, ?, ?, ?, ?, ?)"
                );
                $syncIns->execute([
                    $mitraId,
                    $nama,
                    $alamat,
                    $kabupaten !== '' ? $kabupaten : 'Kabupaten Sleman',
                    $coordCheck['lat'],
                    $coordCheck['lng'],
                    $coreOp,
                    $coreAv,
                    $now,
                ]);
                $newStasiunId = (int) $pdo->lastInsertId();
            }

            ck_record_activity(
                $pdo,
                $authUser,
                $newStasiunId,
                'TAMBAH_BATTERY_SWAP',
                sprintf('Menambahkan lokasi Battery Swap %s (%s) — Status: %s.', $nama, $kecamatan ?: $kabupaten, $coreOp)
            );

            $pdo->commit();
        } catch (Throwable $txErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $txErr;
        }

        $sel = $pdo->prepare(
            'SELECT b.*, s.stasiun_id, s.mitra_id, s.status_operasional, s.status_ketersediaan, m.nama_mitra
             FROM battery_swap_lokasi b
             LEFT JOIN stasiun s ON s.nama_stasiun = b.nama
             LEFT JOIN mitra_lokasi m ON m.mitra_id = s.mitra_id
             WHERE b.id = ?
             LIMIT 1'
        );
        $sel->execute([$id]);
        $row = $sel->fetch();

        ck_api_json_response([
            'ok'      => true,
            'success' => true,
            'message' => 'Lokasi Battery Swap ' . $nama . ' berhasil ditambahkan.',
            'station' => is_array($row) ? formatBatterySwapRow($row) : null,
        ], 201);
    }

    // =========================================================================
    // PUT / PATCH: EDIT LOKASI BATTERY SWAP ATAU UBAH STATUS
    // =========================================================================
    if ($method === 'PUT' || $method === 'PATCH') {
        $body = ck_api_read_input();
        $isStatusOrCoordPatch = ($method === 'PATCH') && !isset($body['nama']) && !isset($body['alamat']);

        if ($isStatusOrCoordPatch) {
            $authUser = require_role(['OPERATOR_PUSAT', 'PETUGAS_LOKASI', 'TEKNISI']);
        } else {
            $authUser = require_role(['OPERATOR_PUSAT']);
        }
        ck_api_require_csrf($body);

        $id = isset($body['id']) ? (int) $body['id'] : 0;
        if ($id <= 0) {
            ck_api_json_response(['ok' => false, 'success' => false, 'error' => 'ID lokasi wajib diisi.'], 422);
        }

        $prevStmt = $pdo->prepare(
            'SELECT b.*, s.stasiun_id, s.mitra_id, s.status_operasional, s.status_ketersediaan
             FROM battery_swap_lokasi b
             LEFT JOIN stasiun s ON s.nama_stasiun = b.nama
             WHERE b.id = ?
             LIMIT 1'
        );
        $prevStmt->execute([$id]);
        $prevRow = $prevStmt->fetch();
        if (!is_array($prevRow)) {
            ck_api_json_response(['ok' => false, 'success' => false, 'error' => 'Lokasi Battery Swap tidak ditemukan.'], 404);
        }

        $prevName = (string) $prevRow['nama'];
        $nextNama = isset($body['nama']) ? trim((string) $body['nama']) : $prevName;
        $nextAlamat = isset($body['alamat']) ? trim((string) $body['alamat']) : (string) $prevRow['alamat'];
        $nextKecamatan = array_key_exists('kecamatan', $body) ? trim((string) $body['kecamatan']) : (string) ($prevRow['kecamatan'] ?? '');
        $nextKabupaten = array_key_exists('kabupaten', $body) ? trim((string) $body['kabupaten']) : (string) ($prevRow['kabupaten'] ?? 'Kabupaten Sleman');
        $nextProvinsi = array_key_exists('provinsi', $body) ? trim((string) $body['provinsi']) : (string) ($prevRow['provinsi'] ?? 'DI Yogyakarta');
        $nextKodePos = array_key_exists('kode_pos', $body) ? trim((string) $body['kode_pos']) : (string) ($prevRow['kode_pos'] ?? '');

        if (mb_strlen($nextNama) < 3 || mb_strlen($nextAlamat) < 5) {
            ck_api_json_response(['ok' => false, 'success' => false, 'error' => 'Nama dan alamat lokasi wajib diisi dengan lengkap.'], 422);
        }

        if (array_key_exists('latitude', $body) || array_key_exists('longitude', $body)) {
            $coordCheck = ck_validate_coordinates($body['latitude'] ?? null, $body['longitude'] ?? null, false);
            if (!$coordCheck['ok']) {
                ck_api_json_response(['ok' => false, 'success' => false, 'error' => (string) $coordCheck['error'], 'errors' => ['latitude' => (string) $coordCheck['error']]], 422);
            }
            $nextLat = $coordCheck['lat'];
            $nextLng = $coordCheck['lng'];
        } else {
            $nextLat = $prevRow['latitude'] !== null ? (float) $prevRow['latitude'] : null;
            $nextLng = $prevRow['longitude'] !== null ? (float) $prevRow['longitude'] : null;
        }

        $rawStatus = isset($body['status']) ? strtolower(trim((string) $body['status'])) : strtolower((string) ($prevRow['status'] ?? 'aktif'));
        if (!in_array($rawStatus, ['aktif', 'maintenance', 'nonaktif', 'perawatan', 'offline'], true)) {
            ck_api_json_response(['ok' => false, 'success' => false, 'error' => 'Status lokasi tidak valid.'], 422);
        }

        [$coreOp, $coreAv, $simpleStatus] = mapSwapStatusToCore(
            $rawStatus,
            isset($body['status_ketersediaan']) ? (string) $body['status_ketersediaan'] : ($prevRow['status_ketersediaan'] ?? null)
        );

        $nextMitraId = isset($body['mitra_id']) && (int) $body['mitra_id'] > 0
            ? (int) $body['mitra_id']
            : (int) ($prevRow['mitra_id'] ?? 1);

        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare(
                'UPDATE battery_swap_lokasi
                 SET nama = ?, alamat = ?, kecamatan = ?, kabupaten = ?, provinsi = ?, kode_pos = ?,
                     latitude = ?, longitude = ?, status = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $nextNama,
                $nextAlamat,
                $nextKecamatan !== '' ? $nextKecamatan : null,
                $nextKabupaten !== '' ? $nextKabupaten : 'Kabupaten Sleman',
                $nextProvinsi !== '' ? $nextProvinsi : 'DI Yogyakarta',
                $nextKodePos !== '' ? $nextKodePos : null,
                $nextLat,
                $nextLng,
                $simpleStatus,
                $id,
            ]);

            $stasiunIdRef = $prevRow['stasiun_id'] !== null ? (int) $prevRow['stasiun_id'] : null;
            if ($stasiunIdRef !== null) {
                $pdo->prepare(
                    'UPDATE stasiun
                     SET mitra_id = ?, nama_stasiun = ?, alamat = ?, kota = ?, latitude = ?, longitude = ?,
                         status_operasional = ?, status_ketersediaan = ?, waktu_update_status = ?
                     WHERE stasiun_id = ?'
                )->execute([
                    $nextMitraId,
                    $nextNama,
                    $nextAlamat,
                    $nextKabupaten !== '' ? $nextKabupaten : 'Kabupaten Sleman',
                    $nextLat,
                    $nextLng,
                    $coreOp,
                    $coreAv,
                    $now,
                    $stasiunIdRef,
                ]);
            }

            if ($nextLat !== null && $nextLng !== null) {
                $ckStatus = match ($coreAv) {
                    'DIGUNAKAN' => 'Digunakan',
                    'PERAWATAN' => 'Perawatan',
                    'OFFLINE'   => 'Offline',
                    default     => 'Tersedia',
                };
                $pdo->prepare('UPDATE ck_stations SET name = ?, latitude = ?, longitude = ?, status = ? WHERE name = ?')
                    ->execute([$nextNama, $nextLat, $nextLng, $ckStatus, $prevName]);
            }

            ck_record_activity(
                $pdo,
                $authUser,
                $stasiunIdRef,
                $isStatusOrCoordPatch ? 'UBAH_STATUS_SWAP' : 'UBAH_BATTERY_SWAP',
                sprintf('Memperbarui lokasi Battery Swap %s — Status: %s / %s.', $nextNama, $coreOp, $coreAv)
            );

            $pdo->commit();
        } catch (Throwable $txErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $txErr;
        }

        $sel = $pdo->prepare(
            'SELECT b.*, s.stasiun_id, s.mitra_id, s.status_operasional, s.status_ketersediaan, m.nama_mitra
             FROM battery_swap_lokasi b
             LEFT JOIN stasiun s ON s.nama_stasiun = b.nama
             LEFT JOIN mitra_lokasi m ON m.mitra_id = s.mitra_id
             WHERE b.id = ?
             LIMIT 1'
        );
        $sel->execute([$id]);
        $row = $sel->fetch();

        ck_api_json_response([
            'ok'      => true,
            'success' => true,
            'message' => 'Data lokasi Battery Swap berhasil diperbarui.',
            'station' => is_array($row) ? formatBatterySwapRow($row) : null,
        ]);
    }

    // =========================================================================
    // DELETE: HAPUS LOKASI BATTERY SWAP
    // =========================================================================
    if ($method === 'DELETE') {
        $authUser = require_role(['OPERATOR_PUSAT']);
        $body = ck_api_read_input();
        ck_api_require_csrf($body);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($body['id']) ? (int) $body['id'] : 0);
        if ($id <= 0) {
            ck_api_json_response(['ok' => false, 'success' => false, 'error' => 'ID lokasi wajib diisi.'], 422);
        }

        $prevStmt = $pdo->prepare(
            'SELECT b.id, b.nama, s.stasiun_id
             FROM battery_swap_lokasi b
             LEFT JOIN stasiun s ON s.nama_stasiun = b.nama
             WHERE b.id = ?
             LIMIT 1'
        );
        $prevStmt->execute([$id]);
        $prevRow = $prevStmt->fetch();
        if (!is_array($prevRow)) {
            ck_api_json_response(['ok' => false, 'success' => false, 'error' => 'Lokasi tidak ditemukan.'], 404);
        }

        $nama = (string) $prevRow['nama'];
        $sid = $prevRow['stasiun_id'] !== null ? (int) $prevRow['stasiun_id'] : null;

        if ($sid !== null) {
            $tChk = $pdo->prepare('SELECT COUNT(*) FROM gangguan WHERE stasiun_id = ?');
            $tChk->execute([$sid]);
            if ((int) $tChk->fetchColumn() > 0) {
                ck_api_json_response([
                    'ok'      => false,
                    'success' => false,
                    'error'   => 'Lokasi ini memiliki riwayat tiket gangguan sehingga tidak dapat dihapus permanen. Ubah status menjadi nonaktif.',
                ], 409);
            }
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM battery_swap_lokasi WHERE id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM ck_stations WHERE name = ?')->execute([$nama]);
            if ($sid !== null) {
                $pdo->prepare('UPDATE riwayat_aktivitas SET stasiun_id = NULL WHERE stasiun_id = ?')->execute([$sid]);
                $pdo->prepare('DELETE FROM stasiun WHERE stasiun_id = ?')->execute([$sid]);
            }
            ck_record_activity($pdo, $authUser, null, 'HAPUS_BATTERY_SWAP', sprintf('Menghapus lokasi Battery Swap %s dari database.', $nama));
            $pdo->commit();
        } catch (Throwable $txErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $txErr;
        }

        ck_api_json_response(['ok' => true, 'success' => true, 'deleted' => true, 'id' => $id]);
    }

    ck_api_json_response(['ok' => false, 'success' => false, 'error' => 'Method not allowed'], 405);
} catch (Throwable $e) {
    error_log('[ChargeKita Battery Swap API] Error: ' . $e->getMessage());
    ck_api_json_response([
        'ok'      => false,
        'success' => false,
        'error'   => 'Gagal mengakses data lokasi Battery Swap.',
    ], 500);
}
