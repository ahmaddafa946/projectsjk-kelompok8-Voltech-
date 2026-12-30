<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/form_helpers.php';
require_once __DIR__ . '/db.php';

function nextStationCode(PDO $pdo, string $category): string
{
    $prefix = $category === 'BATTERY_SWAP' ? 'SWP' : 'SPK';
    $stmt = $pdo->prepare('SELECT code FROM ck_stations WHERE code LIKE ?');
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

/**
 * Konversi antara status `ck_stations` ('Tersedia'|'Digunakan'|'Perawatan'|'Offline')
 * dan pasangan (`status_operasional`, `status_ketersediaan`, `simple_status`).
 *
 * @return array{0: string, 1: string, 2: string, 3: string}
 */
function ck_resolve_station_statuses(?string $opInput, ?string $avInput, ?string $ckStatusInput): array
{
    if ($opInput !== null && trim($opInput) !== '') {
        $op = strtoupper(trim($opInput));
        if (!in_array($op, ['AKTIF', 'PERAWATAN', 'OFFLINE', 'NONAKTIF'], true)) {
            $op = 'AKTIF';
        }
        if ($op === 'NONAKTIF') {
            $op = 'OFFLINE';
        }

        $av = ($avInput !== null && trim($avInput) !== '')
            ? strtoupper(trim($avInput))
            : ($op === 'AKTIF' ? 'TERSEDIA' : $op);
        if (!in_array($av, ['TERSEDIA', 'DIGUNAKAN', 'PERAWATAN', 'OFFLINE'], true)) {
            $av = 'TERSEDIA';
        }

        if ($op === 'PERAWATAN' || $av === 'PERAWATAN') {
            return ['PERAWATAN', 'PERAWATAN', 'maintenance', 'Perawatan'];
        }
        if ($op === 'OFFLINE' || $av === 'OFFLINE') {
            return ['OFFLINE', 'OFFLINE', 'nonaktif', 'Offline'];
        }
        if ($av === 'DIGUNAKAN') {
            return ['AKTIF', 'DIGUNAKAN', 'aktif', 'Digunakan'];
        }
        return ['AKTIF', 'TERSEDIA', 'aktif', 'Tersedia'];
    }

    $ck = trim((string) ($ckStatusInput ?? 'Tersedia'));
    return match ($ck) {
        'Digunakan' => ['AKTIF', 'DIGUNAKAN', 'aktif', 'Digunakan'],
        'Perawatan' => ['PERAWATAN', 'PERAWATAN', 'maintenance', 'Perawatan'],
        'Offline'   => ['OFFLINE', 'OFFLINE', 'nonaktif', 'Offline'],
        default     => ['AKTIF', 'TERSEDIA', 'aktif', 'Tersedia'],
    };
}

/**
 * Menggabungkan satu baris `ck_stations` dengan atribut relasional dari `stasiun` + `mitra_lokasi`.
 *
 * @param array<string, mixed> $ckRow
 * @return array<string, mixed>
 */
function ck_enrich_station_row(PDO $pdo, array $ckRow): array
{
    $stmt = $pdo->prepare(
        'SELECT s.stasiun_id, s.mitra_id, s.nama_stasiun, s.jenis_stasiun, s.alamat, s.kota,
                s.latitude, s.longitude, s.status_operasional, s.status_ketersediaan, s.waktu_update_status,
                m.nama_mitra
         FROM stasiun s
         LEFT JOIN mitra_lokasi m ON m.mitra_id = s.mitra_id
         WHERE s.nama_stasiun = :nama
         LIMIT 1'
    );
    $stmt->execute([':nama' => (string) $ckRow['name']]);
    $core = $stmt->fetch();

    if (is_array($core)) {
        $ckRow['stasiun_id'] = (int) $core['stasiun_id'];
        $ckRow['mitra_id'] = (int) $core['mitra_id'];
        $ckRow['nama_mitra'] = (string) ($core['nama_mitra'] ?? $ckRow['partner']);
        $ckRow['nama_stasiun'] = (string) $core['nama_stasiun'];
        $ckRow['jenis_stasiun'] = (string) $core['jenis_stasiun'];
        $ckRow['alamat'] = (string) $core['alamat'];
        $ckRow['kota'] = (string) $core['kota'];
        $ckRow['status_operasional'] = (string) $core['status_operasional'];
        $ckRow['status_ketersediaan'] = (string) $core['status_ketersediaan'];
        $ckRow['waktu_update_wib'] = ck_form_format_wib($core['waktu_update_status'] !== null ? (string) $core['waktu_update_status'] : null);
    } else {
        [$defOp, $defAv] = ck_resolve_station_statuses(null, null, (string) ($ckRow['status'] ?? 'Tersedia'));
        $ckRow['stasiun_id'] = null;
        $ckRow['mitra_id'] = 1;
        $ckRow['nama_mitra'] = (string) ($ckRow['partner'] ?? '');
        $ckRow['nama_stasiun'] = (string) $ckRow['name'];
        $ckRow['jenis_stasiun'] = (string) $ckRow['category'];
        $ckRow['alamat'] = (string) ($ckRow['partner'] ?? 'D.I. Yogyakarta');
        $ckRow['kota'] = 'Kota Yogyakarta';
        $ckRow['status_operasional'] = $defOp;
        $ckRow['status_ketersediaan'] = $defAv;
        $ckRow['waktu_update_wib'] = null;
    }
    $ckRow['kapasitas'] = (string) ($ckRow['capacity'] ?? '');
    return $ckRow;
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // =========================================================================
    // GET: DAFTAR / DETAIL STASIUN + DIREKTORI TERPADU `stasiun` + MITRA
    // =========================================================================
    if ($method === 'GET') {
        $authUser = require_role(['OPERATOR_PUSAT', 'PETUGAS_LOKASI', 'TEKNISI', 'MITRA']);
        $pdo = getDbConnection();

        if (!empty($_GET['stasiun_id']) && ctype_digit((string) $_GET['stasiun_id'])) {
            $sid = (int) $_GET['stasiun_id'];
            $stmt = $pdo->prepare(
                'SELECT s.*, m.nama_mitra, ck.code AS ck_code, ck.capacity AS ck_capacity, ck.status AS ck_status,
                        sp.id AS spklu_id, sp.tipe AS spklu_tipe,
                        bs.id AS swap_id, bs.kecamatan, bs.kode_pos
                 FROM stasiun s
                 LEFT JOIN mitra_lokasi m ON m.mitra_id = s.mitra_id
                 LEFT JOIN ck_stations ck ON ck.name = s.nama_stasiun
                 LEFT JOIN spklu_yogyakarta sp ON sp.nama_stasiun = s.nama_stasiun
                 LEFT JOIN battery_swap_lokasi bs ON bs.nama = s.nama_stasiun
                 WHERE s.stasiun_id = :sid
                 LIMIT 1'
            );
            $stmt->execute([':sid' => $sid]);
            $stRow = $stmt->fetch();
            if (!is_array($stRow)) {
                ck_api_json_response(['ok' => false, 'error' => 'Stasiun tidak ditemukan.'], 404);
            }
            $prefix = ($stRow['jenis_stasiun'] ?? 'SPKLU') === 'BATTERY_SWAP' ? 'SWP' : 'SPK';
            $refNum = $stRow['jenis_stasiun'] === 'BATTERY_SWAP'
                ? ((int) ($stRow['swap_id'] ?: $stRow['stasiun_id']))
                : ((int) ($stRow['spklu_id'] ?: $stRow['stasiun_id']));
            $stRow['code'] = $stRow['ck_code'] ?: sprintf('%s-%02d', $prefix, $refNum);
            $stRow['kapasitas'] = $stRow['spklu_tipe'] ?: ($stRow['ck_capacity'] ?: ($stRow['jenis_stasiun'] === 'BATTERY_SWAP' ? '10 slot baterai' : 'CCS2 & Type 2'));
            $stRow['waktu_update_wib'] = ck_form_format_wib($stRow['waktu_update_status'] !== null ? (string) $stRow['waktu_update_status'] : null);
            ck_api_json_response(['ok' => true, 'station' => $stRow]);
        }

        if (!empty($_GET['code'])) {
            $codeReq = trim((string) $_GET['code']);
            $stmt = $pdo->prepare('SELECT * FROM ck_stations WHERE code = ? LIMIT 1');
            $stmt->execute([$codeReq]);
            $station = $stmt->fetch();
            if (!is_array($station)) {
                ck_api_json_response(['error' => 'Stasiun tidak ditemukan.'], 404);
            }
            ck_api_json_response(['station' => ck_enrich_station_row($pdo, $station)]);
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

        $sql = 'SELECT * FROM ck_stations';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY code ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rawCk = $stmt->fetchAll();
        $stations = array_map(static fn(array $r): array => ck_enrich_station_row($pdo, $r), $rawCk);

        // Canonical unified directory from `stasiun`
        $dirRows = $pdo->query(
            'SELECT s.stasiun_id, s.mitra_id, s.nama_stasiun, s.jenis_stasiun, s.alamat, s.kota,
                    s.latitude, s.longitude, s.status_operasional, s.status_ketersediaan, s.waktu_update_status,
                    m.nama_mitra,
                    ck.code AS ck_code, ck.capacity AS ck_capacity,
                    sp.id AS spklu_id, sp.tipe AS spklu_tipe,
                    bs.id AS swap_id, bs.kecamatan, bs.kode_pos
             FROM stasiun s
             LEFT JOIN mitra_lokasi m ON m.mitra_id = s.mitra_id
             LEFT JOIN ck_stations ck ON ck.name = s.nama_stasiun
             LEFT JOIN spklu_yogyakarta sp ON sp.nama_stasiun = s.nama_stasiun
             LEFT JOIN battery_swap_lokasi bs ON bs.nama = s.nama_stasiun
             ORDER BY s.jenis_stasiun ASC, s.stasiun_id ASC'
        )->fetchAll();

        $directory = [];
        foreach ($dirRows as $dr) {
            $isSwap = ($dr['jenis_stasiun'] ?? '') === 'BATTERY_SWAP';
            $refId = $isSwap ? ((int) ($dr['swap_id'] ?: $dr['stasiun_id'])) : ((int) ($dr['spklu_id'] ?: $dr['stasiun_id']));
            $displayCode = $dr['ck_code'] ?: sprintf('%s-%02d', $isSwap ? 'SWP' : 'SPK', $refId);
            $directory[] = [
                'stasiun_id'          => (int) $dr['stasiun_id'],
                'code'                => (string) $displayCode,
                'ck_code'             => $dr['ck_code'] !== null ? (string) $dr['ck_code'] : null,
                'spklu_id'            => $dr['spklu_id'] !== null ? (int) $dr['spklu_id'] : null,
                'swap_id'             => $dr['swap_id'] !== null ? (int) $dr['swap_id'] : null,
                'mitra_id'            => (int) $dr['mitra_id'],
                'nama_mitra'          => (string) ($dr['nama_mitra'] ?? 'Mitra ChargeKita'),
                'nama_stasiun'        => (string) $dr['nama_stasiun'],
                'jenis_stasiun'       => $isSwap ? 'BATTERY_SWAP' : 'SPKLU',
                'alamat'              => (string) $dr['alamat'],
                'kota'                => (string) $dr['kota'],
                'kecamatan'           => $dr['kecamatan'] !== null ? (string) $dr['kecamatan'] : '',
                'kode_pos'            => $dr['kode_pos'] !== null ? (string) $dr['kode_pos'] : '',
                'latitude'            => $dr['latitude'] !== null ? (float) $dr['latitude'] : null,
                'longitude'           => $dr['longitude'] !== null ? (float) $dr['longitude'] : null,
                'kapasitas'           => (string) ($dr['spklu_tipe'] ?: ($dr['ck_capacity'] ?: ($isSwap ? '10 slot baterai' : 'CCS2 & Type 2 (50 kW)'))),
                'status_operasional'  => strtoupper((string) $dr['status_operasional']),
                'status_ketersediaan' => strtoupper((string) $dr['status_ketersediaan']),
                'waktu_update_wib'    => ck_form_format_wib($dr['waktu_update_status'] !== null ? (string) $dr['waktu_update_status'] : null),
            ];
        }

        $mitraList = $pdo->query('SELECT mitra_id, nama_mitra, jenis_mitra FROM mitra_lokasi ORDER BY mitra_id ASC')->fetchAll();

        $summaryRow = $pdo->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN jenis_stasiun = 'SPKLU' THEN 1 ELSE 0 END) AS spklu,
                SUM(CASE WHEN jenis_stasiun = 'BATTERY_SWAP' THEN 1 ELSE 0 END) AS swap
             FROM stasiun"
        )->fetch();

        ck_api_json_response([
            'ok'         => true,
            'stations'   => $stations,
            'directory'  => $directory,
            'mitra_list' => $mitraList,
            'counts'     => [
                'total' => (int) ($summaryRow['total'] ?? count($stations)),
                'spklu' => (int) ($summaryRow['spklu'] ?? 0),
                'swap'  => (int) ($summaryRow['swap'] ?? 0),
            ],
        ]);
    }

    // =========================================================================
    // POST: TAMBAH STASIUN BARU (9 FIELD LENGKAP + KOMPATIBILITAS PAYLOAD)
    // =========================================================================
    if ($method === 'POST') {
        $authUser = require_role(['OPERATOR_PUSAT']);
        $data = ck_api_read_input();
        ck_api_require_csrf($data);
        $pdo = getDbConnection();

        $name = trim((string) ($data['nama_stasiun'] ?? $data['name'] ?? ''));
        $rawType = strtoupper(trim((string) ($data['jenis_stasiun'] ?? $data['category'] ?? 'SPKLU')));
        $category = $rawType === 'BATTERY_SWAP' ? 'BATTERY_SWAP' : 'SPKLU';

        $alamat = trim((string) ($data['alamat'] ?? $data['partner'] ?? ''));
        $kota = trim((string) ($data['kota'] ?? 'Kota Yogyakarta'));
        $kapasitas = trim((string) ($data['kapasitas'] ?? $data['capacity'] ?? ($category === 'BATTERY_SWAP' ? '10 slot baterai' : 'CCS2 & Type 2 (50 kW)')));

        $coordCheck = ck_validate_coordinates($data['latitude'] ?? null, $data['longitude'] ?? null, true);

        $errors = [];
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            $errors['nama_stasiun'] = 'Nama stasiun wajib diisi (3–120 karakter).';
        }
        if (!$coordCheck['ok']) {
            $errors['latitude'] = (string) $coordCheck['error'];
        }
        if ($alamat === '') {
            $alamat = $kota !== '' ? $kota : 'D.I. Yogyakarta';
        }
        if ($kota === '') {
            $kota = 'D.I. Yogyakarta';
        }
        if (!empty($errors)) {
            ck_api_json_response([
                'ok'     => false,
                'error'  => (string) reset($errors),
                'errors' => $errors,
            ], 422);
        }

        $mitraId = isset($data['mitra_id']) && (int) $data['mitra_id'] > 0 ? (int) $data['mitra_id'] : 0;
        $partnerName = trim((string) ($data['partner'] ?? ''));

        if ($mitraId > 0) {
            $mStmt = $pdo->prepare('SELECT mitra_id, nama_mitra FROM mitra_lokasi WHERE mitra_id = :mid LIMIT 1');
            $mStmt->execute([':mid' => $mitraId]);
            $mRow = $mStmt->fetch();
            if (!is_array($mRow)) {
                ck_api_json_response(['ok' => false, 'error' => 'Mitra pemilik tidak ditemukan di database.', 'errors' => ['mitra_id' => 'Pilih mitra pemilik yang terdaftar.']], 422);
            }
            if ($partnerName === '') {
                $partnerName = (string) $mRow['nama_mitra'];
            }
        } else {
            $mRow = $pdo->query('SELECT mitra_id, nama_mitra FROM mitra_lokasi ORDER BY mitra_id ASC LIMIT 1')->fetch();
            $mitraId = is_array($mRow) ? (int) $mRow['mitra_id'] : 1;
            if ($partnerName === '') {
                $partnerName = is_array($mRow) ? (string) $mRow['nama_mitra'] : 'D.I. Yogyakarta';
            }
        }

        [$coreOp, $coreAv, $simpleOp, $ckStatus] = ck_resolve_station_statuses(
            isset($data['status_operasional']) ? (string) $data['status_operasional'] : null,
            isset($data['status_ketersediaan']) ? (string) $data['status_ketersediaan'] : null,
            isset($data['status']) ? (string) $data['status'] : null
        );

        $lat = (float) $coordCheck['lat'];
        $lng = (float) $coordCheck['lng'];
        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');

        $dupStmt = $pdo->prepare('SELECT stasiun_id FROM stasiun WHERE LOWER(nama_stasiun) = LOWER(:nama) LIMIT 1');
        $dupStmt->execute([':nama' => $name]);
        if ($dupStmt->fetchColumn()) {
            ck_api_json_response([
                'ok'     => false,
                'error'  => 'Nama stasiun sudah terdaftar di database.',
                'errors' => ['nama_stasiun' => 'Gunakan nama stasiun yang unik.'],
            ], 422);
        }

        $pdo->beginTransaction();
        try {
            $code = nextStationCode($pdo, $category);

            $insCore = $pdo->prepare(
                'INSERT INTO stasiun
                    (mitra_id, nama_stasiun, jenis_stasiun, alamat, kota, latitude, longitude, status_operasional, status_ketersediaan, waktu_update_status)
                 VALUES
                    (:mid, :nama, :jenis, :alamat, :kota, :lat, :lng, :op, :av, :waktu)'
            );
            $insCore->execute([
                ':mid'    => $mitraId,
                ':nama'   => $name,
                ':jenis'  => $category,
                ':alamat' => $alamat,
                ':kota'   => $kota,
                ':lat'    => $lat,
                ':lng'    => $lng,
                ':op'     => $coreOp,
                ':av'     => $coreAv,
                ':waktu'  => $now,
            ]);
            $newStasiunId = (int) $pdo->lastInsertId();

            $insCk = $pdo->prepare(
                'INSERT INTO ck_stations (code, name, category, latitude, longitude, partner, capacity, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insCk->execute([$code, $name, $category, $lat, $lng, $partnerName, $kapasitas, $ckStatus]);

            if ($category === 'SPKLU') {
                $syncSpklu = $pdo->prepare(
                    'INSERT INTO spklu_yogyakarta (nama_stasiun, tipe, wilayah, alamat, latitude, longitude, status_operasional, catatan)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE tipe = VALUES(tipe), wilayah = VALUES(wilayah), alamat = VALUES(alamat), latitude = VALUES(latitude), longitude = VALUES(longitude), status_operasional = VALUES(status_operasional)'
                );
                $syncSpklu->execute([$name, $kapasitas, $kota, $alamat, $lat, $lng, $simpleOp, $code]);
            } else {
                $kecamatan = trim((string) ($data['kecamatan'] ?? $kota));
                $syncSwap = $pdo->prepare(
                    "INSERT INTO battery_swap_lokasi (nama, alamat, kecamatan, kabupaten, provinsi, latitude, longitude, tipe, status)
                     VALUES (?, ?, ?, ?, 'DI Yogyakarta', ?, ?, 'battery_swap', ?)
                     ON DUPLICATE KEY UPDATE alamat = VALUES(alamat), kecamatan = VALUES(kecamatan), kabupaten = VALUES(kabupaten), latitude = VALUES(latitude), longitude = VALUES(longitude), status = VALUES(status)"
                );
                $syncSwap->execute([$name, $alamat, $kecamatan, $kota, $lat, $lng, $simpleOp]);
            }

            ck_record_activity(
                $pdo,
                $authUser,
                $newStasiunId,
                'TAMBAH_STASIUN',
                sprintf('Menambahkan %s %s (%s) di %s — Status: %s / %s.', $category, $name, $code, $kota, $coreOp, $coreAv)
            );

            $pdo->commit();
        } catch (Throwable $txErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $txErr;
        }

        $created = $pdo->prepare('SELECT * FROM ck_stations WHERE code = ? LIMIT 1');
        $created->execute([$code]);
        $ckCreated = $created->fetch();
        ck_api_json_response([
            'ok'      => true,
            'message' => 'Stasiun ' . $name . ' berhasil ditambahkan.',
            'station' => is_array($ckCreated) ? ck_enrich_station_row($pdo, $ckCreated) : ['code' => $code, 'name' => $name],
        ], 201);
    }

    // =========================================================================
    // PUT / PATCH: EDIT STASIUN PENUH ATAU UBAH STATUS OPERASIONAL
    // =========================================================================
    if ($method === 'PUT' || $method === 'PATCH') {
        $data = ck_api_read_input();
        $isStatusOnlyPatch = ($method === 'PATCH')
            && !isset($data['name'])
            && !isset($data['nama_stasiun'])
            && !isset($data['latitude'])
            && !isset($data['longitude'])
            && !isset($data['alamat'])
            && !isset($data['mitra_id']);

        if ($isStatusOnlyPatch) {
            $authUser = require_role(['OPERATOR_PUSAT', 'PETUGAS_LOKASI', 'TEKNISI']);
        } else {
            $authUser = require_role(['OPERATOR_PUSAT']);
        }

        ck_api_require_csrf($data);
        $pdo = getDbConnection();

        $stasiunId = isset($data['stasiun_id']) ? (int) $data['stasiun_id'] : 0;
        $code = trim((string) ($data['code'] ?? $_GET['code'] ?? ''));

        $coreRow = null;
        $ckRow = null;

        if ($stasiunId > 0) {
            $sStmt = $pdo->prepare('SELECT * FROM stasiun WHERE stasiun_id = :sid LIMIT 1');
            $sStmt->execute([':sid' => $stasiunId]);
            $coreRow = $sStmt->fetch();
            if (is_array($coreRow)) {
                $cStmt = $pdo->prepare('SELECT * FROM ck_stations WHERE name = :nm LIMIT 1');
                $cStmt->execute([':nm' => (string) $coreRow['nama_stasiun']]);
                $ckRow = $cStmt->fetch() ?: null;
            }
        } elseif ($code !== '') {
            $cStmt = $pdo->prepare('SELECT * FROM ck_stations WHERE code = :cd LIMIT 1');
            $cStmt->execute([':cd' => $code]);
            $ckRow = $cStmt->fetch() ?: null;
            if (is_array($ckRow)) {
                $sStmt = $pdo->prepare('SELECT * FROM stasiun WHERE nama_stasiun = :nm LIMIT 1');
                $sStmt->execute([':nm' => (string) $ckRow['name']]);
                $coreRow = $sStmt->fetch() ?: null;
            }
        }

        if (!is_array($coreRow) && !is_array($ckRow)) {
            ck_api_json_response(['ok' => false, 'error' => 'Stasiun tidak ditemukan.'], 404);
        }

        $prevName = is_array($coreRow) ? (string) $coreRow['nama_stasiun'] : (string) $ckRow['name'];
        $prevCategory = is_array($coreRow) ? (string) $coreRow['jenis_stasiun'] : (string) $ckRow['category'];

        $nextName = trim((string) ($data['nama_stasiun'] ?? $data['name'] ?? $prevName));
        if ($nextName === '') {
            ck_api_json_response(['ok' => false, 'error' => 'Nama stasiun tidak boleh kosong.'], 422);
        }

        $rawType = strtoupper(trim((string) ($data['jenis_stasiun'] ?? $data['category'] ?? $prevCategory)));
        $nextCategory = $rawType === 'BATTERY_SWAP' ? 'BATTERY_SWAP' : 'SPKLU';

        $nextAlamat = trim((string) ($data['alamat'] ?? (is_array($coreRow) ? $coreRow['alamat'] : ($data['partner'] ?? $ckRow['partner'] ?? 'D.I. Yogyakarta'))));
        $nextKota = trim((string) ($data['kota'] ?? (is_array($coreRow) ? $coreRow['kota'] : 'Kota Yogyakarta')));
        $nextKapasitas = trim((string) ($data['kapasitas'] ?? $data['capacity'] ?? (is_array($ckRow) ? $ckRow['capacity'] : 'CCS2 & Type 2 (50 kW)')));

        $hasCoordInput = array_key_exists('latitude', $data) || array_key_exists('longitude', $data);
        if ($hasCoordInput) {
            $coordRequired = is_array($ckRow); // ck_stations requires non-null coordinates
            $coordCheck = ck_validate_coordinates($data['latitude'] ?? null, $data['longitude'] ?? null, $coordRequired);
            if (!$coordCheck['ok']) {
                ck_api_json_response(['ok' => false, 'error' => (string) $coordCheck['error'], 'errors' => ['latitude' => (string) $coordCheck['error']]], 422);
            }
            $nextLat = $coordCheck['lat'];
            $nextLng = $coordCheck['lng'];
        } else {
            $nextLat = is_array($coreRow) ? ($coreRow['latitude'] !== null ? (float) $coreRow['latitude'] : null) : (float) $ckRow['latitude'];
            $nextLng = is_array($coreRow) ? ($coreRow['longitude'] !== null ? (float) $coreRow['longitude'] : null) : (float) $ckRow['longitude'];
        }

        $nextMitraId = isset($data['mitra_id']) && (int) $data['mitra_id'] > 0
            ? (int) $data['mitra_id']
            : (is_array($coreRow) ? (int) $coreRow['mitra_id'] : 1);

        $mStmt = $pdo->prepare('SELECT mitra_id, nama_mitra FROM mitra_lokasi WHERE mitra_id = :mid LIMIT 1');
        $mStmt->execute([':mid' => $nextMitraId]);
        $mRow = $mStmt->fetch();
        if (!is_array($mRow)) {
            ck_api_json_response(['ok' => false, 'error' => 'Mitra pemilik tidak valid.'], 422);
        }
        $nextPartnerName = isset($data['partner']) && trim((string) $data['partner']) !== ''
            ? trim((string) $data['partner'])
            : (string) $mRow['nama_mitra'];

        [$coreOp, $coreAv, $simpleOp, $ckStatus] = ck_resolve_station_statuses(
            isset($data['status_operasional']) ? (string) $data['status_operasional'] : (
                !isset($data['status']) && is_array($coreRow) ? (string) $coreRow['status_operasional'] : null
            ),
            isset($data['status_ketersediaan']) ? (string) $data['status_ketersediaan'] : (
                !isset($data['status']) && is_array($coreRow) ? (string) $coreRow['status_ketersediaan'] : null
            ),
            isset($data['status']) ? (string) $data['status'] : (is_array($ckRow) ? (string) $ckRow['status'] : null)
        );

        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');

        $pdo->beginTransaction();
        try {
            $auditStasiunId = is_array($coreRow) ? (int) $coreRow['stasiun_id'] : null;

            if (is_array($coreRow)) {
                $updCore = $pdo->prepare(
                    'UPDATE stasiun
                     SET mitra_id = :mid,
                         nama_stasiun = :nama,
                         jenis_stasiun = :jenis,
                         alamat = :alamat,
                         kota = :kota,
                         latitude = :lat,
                         longitude = :lng,
                         status_operasional = :op,
                         status_ketersediaan = :av,
                         waktu_update_status = :waktu
                     WHERE stasiun_id = :sid'
                );
                $updCore->execute([
                    ':mid'    => $nextMitraId,
                    ':nama'   => $nextName,
                    ':jenis'  => $nextCategory,
                    ':alamat' => $nextAlamat,
                    ':kota'   => $nextKota,
                    ':lat'    => $nextLat,
                    ':lng'    => $nextLng,
                    ':op'     => $coreOp,
                    ':av'     => $coreAv,
                    ':waktu'  => $now,
                    ':sid'    => (int) $coreRow['stasiun_id'],
                ]);
            }

            if (is_array($ckRow) && $nextLat !== null && $nextLng !== null) {
                $updCk = $pdo->prepare(
                    'UPDATE ck_stations
                     SET name = ?, category = ?, latitude = ?, longitude = ?, partner = ?, capacity = ?, status = ?
                     WHERE code = ?'
                );
                $updCk->execute([
                    $nextName,
                    $nextCategory,
                    $nextLat,
                    $nextLng,
                    $nextPartnerName,
                    $nextKapasitas,
                    $ckStatus,
                    (string) $ckRow['code'],
                ]);
            }

            if ($nextCategory === 'SPKLU') {
                $pdo->prepare(
                    'UPDATE spklu_yogyakarta
                     SET nama_stasiun = ?, tipe = ?, wilayah = ?, alamat = ?, latitude = ?, longitude = ?, status_operasional = ?
                     WHERE nama_stasiun = ?'
                )->execute([$nextName, $nextKapasitas, $nextKota, $nextAlamat, $nextLat, $nextLng, $simpleOp, $prevName]);
            } else {
                $pdo->prepare(
                    'UPDATE battery_swap_lokasi
                     SET nama = ?, alamat = ?, kabupaten = ?, latitude = ?, longitude = ?, status = ?
                     WHERE nama = ?'
                )->execute([$nextName, $nextAlamat, $nextKota, $nextLat, $nextLng, $simpleOp, $prevName]);
            }

            ck_record_activity(
                $pdo,
                $authUser,
                $auditStasiunId,
                $isStatusOnlyPatch ? 'UBAH_STATUS_STASIUN' : 'UBAH_STASIUN',
                sprintf(
                    '%s %s — Status: %s / %s.',
                    $isStatusOnlyPatch ? 'Memperbarui status unit' : 'Memperbarui data stasiun',
                    $nextName,
                    $coreOp,
                    $coreAv
                )
            );

            $pdo->commit();
        } catch (Throwable $txErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $txErr;
        }

        if (is_array($ckRow)) {
            $updated = $pdo->prepare('SELECT * FROM ck_stations WHERE code = ? LIMIT 1');
            $updated->execute([(string) $ckRow['code']]);
            $freshCk = $updated->fetch();
            ck_api_json_response([
                'ok'      => true,
                'message' => 'Data stasiun berhasil diperbarui.',
                'station' => is_array($freshCk) ? ck_enrich_station_row($pdo, $freshCk) : null,
            ]);
        }

        $sOut = $pdo->prepare('SELECT * FROM stasiun WHERE stasiun_id = :sid LIMIT 1');
        $sOut->execute([':sid' => (int) $coreRow['stasiun_id']]);
        $freshCore = $sOut->fetch();
        if (is_array($freshCore)) {
            $freshCore['status'] = $ckStatus;
        }
        ck_api_json_response([
            'ok'      => true,
            'message' => 'Data stasiun berhasil diperbarui.',
            'station' => $freshCore,
        ]);
    }

    // =========================================================================
    // DELETE: HAPUS STASIUN DENGAN PEMERIKSAAN RELASI & AUDIT
    // =========================================================================
    if ($method === 'DELETE') {
        $authUser = require_role(['OPERATOR_PUSAT']);
        $data = ck_api_read_input();
        ck_api_require_csrf($data);
        $pdo = getDbConnection();

        $code = trim((string) ($_GET['code'] ?? $data['code'] ?? ''));
        $stasiunId = isset($_GET['stasiun_id']) ? (int) $_GET['stasiun_id'] : (isset($data['stasiun_id']) ? (int) $data['stasiun_id'] : 0);

        if ($code === '' && $stasiunId <= 0) {
            ck_api_json_response(['ok' => false, 'error' => 'Kode atau ID stasiun wajib disertakan.'], 422);
        }

        $targetName = '';
        $coreId = null;

        if ($code !== '') {
            $prevStmt = $pdo->prepare('SELECT * FROM ck_stations WHERE code = ? LIMIT 1');
            $prevStmt->execute([$code]);
            $prevRow = $prevStmt->fetch();
            if (is_array($prevRow)) {
                $targetName = (string) $prevRow['name'];
            }
        }
        if ($stasiunId > 0) {
            $cStmt = $pdo->prepare('SELECT stasiun_id, nama_stasiun FROM stasiun WHERE stasiun_id = ? LIMIT 1');
            $cStmt->execute([$stasiunId]);
            $cRow = $cStmt->fetch();
            if (is_array($cRow)) {
                $coreId = (int) $cRow['stasiun_id'];
                $targetName = (string) $cRow['nama_stasiun'];
            }
        } elseif ($targetName !== '') {
            $cStmt = $pdo->prepare('SELECT stasiun_id FROM stasiun WHERE nama_stasiun = ? LIMIT 1');
            $cStmt->execute([$targetName]);
            $foundId = $cStmt->fetchColumn();
            if ($foundId) {
                $coreId = (int) $foundId;
            }
        }

        if ($targetName === '') {
            ck_api_json_response(['ok' => false, 'error' => 'Stasiun tidak ditemukan.'], 404);
        }

        if ($coreId !== null) {
            $ticketCountStmt = $pdo->prepare('SELECT COUNT(*) FROM gangguan WHERE stasiun_id = ?');
            $ticketCountStmt->execute([$coreId]);
            if ((int) $ticketCountStmt->fetchColumn() > 0 && $code === '') {
                ck_api_json_response([
                    'ok'    => false,
                    'error' => 'Stasiun ini memiliki riwayat tiket gangguan aktif/arsip sehingga tidak dapat dihapus permanen. Ubah status operasional menjadi OFFLINE.',
                ], 409);
            }
        }

        $pdo->beginTransaction();
        try {
            if ($code !== '') {
                $pdo->prepare('DELETE FROM ck_stations WHERE code = ?')->execute([$code]);
            } else {
                $pdo->prepare('DELETE FROM ck_stations WHERE name = ?')->execute([$targetName]);
            }

            $pdo->prepare('DELETE FROM spklu_yogyakarta WHERE nama_stasiun = ?')->execute([$targetName]);
            $pdo->prepare('DELETE FROM battery_swap_lokasi WHERE nama = ?')->execute([$targetName]);

            if ($coreId !== null) {
                $tCheck = $pdo->prepare('SELECT COUNT(*) FROM gangguan WHERE stasiun_id = ?');
                $tCheck->execute([$coreId]);
                if ((int) $tCheck->fetchColumn() === 0) {
                    $pdo->prepare('UPDATE riwayat_aktivitas SET stasiun_id = NULL WHERE stasiun_id = ?')->execute([$coreId]);
                    $pdo->prepare('DELETE FROM stasiun WHERE stasiun_id = ?')->execute([$coreId]);
                }
            }

            ck_record_activity(
                $pdo,
                $authUser,
                null,
                'HAPUS_STASIUN',
                sprintf('Menghapus stasiun %s%s dari direktori.', $targetName, $code !== '' ? " ({$code})" : '')
            );

            $pdo->commit();
        } catch (Throwable $txErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $txErr;
        }

        ck_api_json_response([
            'ok'      => true,
            'deleted' => true,
            'code'    => $code,
            'name'    => $targetName,
        ]);
    }

    ck_api_json_response(['ok' => false, 'error' => 'Metode tidak didukung.'], 405);
} catch (Throwable $e) {
    error_log('[ChargeKita Stations API] Error: ' . $e->getMessage());
    ck_api_json_response(['ok' => false, 'error' => 'Permintaan stasiun tidak dapat diproses saat ini.'], 500);
}
