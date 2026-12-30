<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * ChargeKita — Repository Data Fitur 06: Riwayat & Laporan
 *
 * Sumber data aktual sesuai mariadb/chargekita.sql:
 * - Tab 1: Riwayat Aktivitas (`riwayat_aktivitas` JOIN `personel` LEFT JOIN `stasiun`)
 * - Tab 2: Laporan Gangguan (`gangguan` JOIN `stasiun` JOIN `personel` pelapor LEFT JOIN `personel` teknisi)
 *
 * Seluruh query menggunakan PDO Prepared Statements dan timezone Asia/Jakarta.
 */

date_default_timezone_set('Asia/Jakarta');

/**
 * Memeriksa ketersediaan tabel pada database aktif.
 */
function ck_table_exists(PDO $pdo, string $tableName): bool
{
    static $cache = [];
    if (array_key_exists($tableName, $cache)) {
        return $cache[$tableName];
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tbl'
        );
        $stmt->execute([':tbl' => $tableName]);
        $cache[$tableName] = ((int) $stmt->fetchColumn()) > 0;
    } catch (PDOException $e) {
        error_log('[ChargeKita 06] Schema check error: ' . $e->getMessage());
        $cache[$tableName] = false;
    }

    return $cache[$tableName];
}

/**
 * Memvalidasi format tanggal YYYY-MM-DD.
 */
function ck_validate_date(?string $input): ?string
{
    if ($input === null || trim($input) === '') {
        return null;
    }
    $clean = trim($input);
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $clean, new DateTimeZone('Asia/Jakarta'));
    if ($dt === false || $dt->format('Y-m-d') !== $clean) {
        return null;
    }
    return $dt->format('Y-m-d');
}

/**
 * Memformat timestamp database ke format WIB yang mudah dibaca.
 */
function ck_format_timestamp(?string $datetime, string $nullFallback = '—'): string
{
    if ($datetime === null || trim($datetime) === '') {
        return $nullFallback;
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    try {
        $dt = new DateTimeImmutable($datetime, new DateTimeZone('Asia/Jakarta'));
        return $dt->format('d') . ' ' . $months[(int) $dt->format('n')] . ' ' . $dt->format('Y') . ', ' . $dt->format('H:i') . ' WIB';
    } catch (Exception $e) {
        return $datetime;
    }
}

/**
 * Memformat label peran dari enum `personel.peran`.
 */
function ck_format_peran(?string $peran): string
{
    return match ($peran) {
        'OPERATOR_PUSAT' => 'Operator Pusat',
        'PETUGAS_LOKASI' => 'Petugas Lokasi',
        'TEKNISI'        => 'Teknisi',
        'MITRA'          => 'Mitra Lokasi',
        default          => ($peran !== null && $peran !== '') ? $peran : '—',
    };
}

function ck_column_exists(PDO $pdo, string $tableName, string $columnName): bool
{
    static $colCache = [];
    $key = $tableName . '.' . $columnName;
    if (array_key_exists($key, $colCache)) {
        return $colCache[$key];
    }
    try {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tbl AND COLUMN_NAME = :col'
        );
        $stmt->execute([':tbl' => $tableName, ':col' => $columnName]);
        $colCache[$key] = ((int) $stmt->fetchColumn()) > 0;
    } catch (PDOException $e) {
        $colCache[$key] = false;
    }
    return $colCache[$key];
}

/**
 * Validasi dan normalisasi parameter filter dari query string.
 *
 * @param array<string, mixed> $query
 * @return array{
 *     tab: string,
 *     q: string,
 *     jenis_aktivitas: string,
 *     prioritas: string,
 *     status_penanganan: string,
 *     stasiun_id: int,
 *     date_from: string,
 *     date_to: string,
 *     date_error: ?string,
 *     sort: string,
 *     page: int,
 *     per_page: int
 * }
 */
function ck_parse_filters(array $query): array
{
    $rawTab = isset($query['tab']) && is_string($query['tab']) ? strtolower(trim($query['tab'])) : 'aktivitas';
    $tab = in_array($rawTab, ['aktivitas', 'gangguan'], true) ? $rawTab : 'aktivitas';

    $q = isset($query['q']) && is_string($query['q']) ? mb_substr(trim($query['q']), 0, 100) : '';
    $jenis = isset($query['jenis_aktivitas']) && is_string($query['jenis_aktivitas']) ? mb_substr(trim($query['jenis_aktivitas']), 0, 60) : '';
    $prioritas = isset($query['prioritas']) && is_string($query['prioritas']) ? mb_substr(trim($query['prioritas']), 0, 20) : '';
    $status = isset($query['status_penanganan']) && is_string($query['status_penanganan']) ? mb_substr(trim($query['status_penanganan']), 0, 30) : '';
    $stasiunId = isset($query['stasiun_id']) ? max(0, (int) $query['stasiun_id']) : 0;

    $dateFrom = ck_validate_date(isset($query['date_from']) && is_string($query['date_from']) ? $query['date_from'] : null) ?? '';
    $dateTo   = ck_validate_date(isset($query['date_to']) && is_string($query['date_to']) ? $query['date_to'] : null) ?? '';
    $dateError = null;

    if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
        $dateError = 'Tanggal awal melebihi tanggal akhir. Rentang tanggal disesuaikan otomatis.';
        [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
    }

    $rawSort = isset($query['sort']) && is_string($query['sort']) ? strtolower(trim($query['sort'])) : 'newest';
    $sort = in_array($rawSort, ['newest', 'oldest'], true) ? $rawSort : 'newest';

    $page = isset($query['page']) ? max(1, (int) $query['page']) : 1;

    return [
        'tab'               => $tab,
        'q'                 => $q,
        'jenis_aktivitas'   => $jenis,
        'prioritas'         => $prioritas,
        'status_penanganan' => $status,
        'stasiun_id'        => $stasiunId,
        'date_from'         => $dateFrom,
        'date_to'           => $dateTo,
        'date_error'        => $dateError,
        'sort'              => $sort,
        'page'              => $page,
        'per_page'          => 10,
        'mitra_id'          => 0,
    ];
}

function ck_fetch_filter_options(?PDO $pdo, int $mitraId = 0): array
{
    $opts = [
        'stations'       => [],
        'jenis_list'     => [],
        'prioritas_list' => [],
        'status_list'    => [],
    ];

    if (!$pdo instanceof PDO) {
        return $opts;
    }

    try {
        if (ck_table_exists($pdo, 'stasiun')) {
            if ($mitraId > 0) {
                $stmtSt = $pdo->prepare('SELECT stasiun_id, nama_stasiun, kota FROM stasiun WHERE mitra_id = :mid ORDER BY nama_stasiun ASC');
                $stmtSt->execute([':mid' => $mitraId]);
                $opts['stations'] = $stmtSt->fetchAll();
            } else {
                $opts['stations'] = $pdo->query(
                    'SELECT stasiun_id, nama_stasiun, kota FROM stasiun ORDER BY nama_stasiun ASC'
                )->fetchAll();
            }
        }
        if (ck_table_exists($pdo, 'riwayat_aktivitas')) {
            $opts['jenis_list'] = $pdo->query(
                'SELECT DISTINCT jenis_aktivitas FROM riwayat_aktivitas WHERE jenis_aktivitas IS NOT NULL AND jenis_aktivitas <> "" ORDER BY jenis_aktivitas ASC'
            )->fetchAll(PDO::FETCH_COLUMN);
        }
        if (ck_table_exists($pdo, 'gangguan')) {
            $opts['prioritas_list'] = $pdo->query(
                'SELECT DISTINCT prioritas FROM gangguan WHERE prioritas IS NOT NULL AND prioritas <> "" ORDER BY prioritas ASC'
            )->fetchAll(PDO::FETCH_COLUMN);
            $opts['status_list'] = $pdo->query(
                'SELECT DISTINCT status_penanganan FROM gangguan WHERE status_penanganan IS NOT NULL AND status_penanganan <> "" ORDER BY status_penanganan ASC'
            )->fetchAll(PDO::FETCH_COLUMN);
        }
    } catch (PDOException $e) {
        error_log('[ChargeKita 06] Filter options error: ' . $e->getMessage());
    }

    return $opts;
}

/**
 * Mengambil ringkasan statistik, data tabel terpaginasi, dan distribusi visualisasi
 * untuk Tab 1: Riwayat Aktivitas (`riwayat_aktivitas`).
 *
 * @param array<string, mixed> $filters
 * @return array<string, mixed>
 */
function ck_fetch_aktivitas_report(array $filters, bool $forExport = false): array
{
    $conn = chargekita_get_db_connection();
    $res = [
        'db_connected'  => $conn['connected'],
        'schema_ready'  => false,
        'stats'         => [
            'total'          => 0,
            'hari_ini'       => 0,
            'personel_aktif' => 0,
        ],
        'charts'        => [
            'by_jenis'    => [],
            'by_personel' => [],
        ],
        'rows'          => [],
        'total'         => 0,
        'page'          => (int) $filters['page'],
        'per_page'      => (int) $filters['per_page'],
        'total_pages'   => 1,
        'empty_title'   => 'Belum ada aktivitas yang tercatat.',
        'empty_message' => 'Data riwayat aktivitas operasional akan muncul di sini setelah tercatat pada tabel `riwayat_aktivitas`.',
    ];

    if (!$conn['connected'] || !$conn['pdo'] instanceof PDO) {
        $res['empty_title'] = 'Koneksi database tidak tersedia.';
        $res['empty_message'] = 'Server MariaDB sedang tidak dapat dijangkau. Silakan periksa layanan database.';
        return $res;
    }

    $pdo = $conn['pdo'];
    if (!ck_table_exists($pdo, 'riwayat_aktivitas') || !ck_table_exists($pdo, 'personel')) {
        $res['empty_message'] = 'Tabel `riwayat_aktivitas` belum tersedia pada database aktif. Tidak ada data fiktif yang ditampilkan.';
        return $res;
    }

    $res['schema_ready'] = true;
    $hasStasiun = ck_table_exists($pdo, 'stasiun');
    $sortDir = $filters['sort'] === 'oldest' ? 'ASC' : 'DESC';
    $limit   = $forExport ? 5000 : (int) $filters['per_page'];
    $offset  = $forExport ? 0 : (((int) $filters['page'] - 1) * $limit);

    try {
        // 1. Statistik global dari tabel riwayat_aktivitas
        $res['stats']['total'] = (int) $pdo->query('SELECT COUNT(*) FROM riwayat_aktivitas')->fetchColumn();
        $todayStr = (new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        $stmtToday = $pdo->prepare('SELECT COUNT(*) FROM riwayat_aktivitas WHERE DATE(waktu_aktivitas) = :today');
        $stmtToday->execute([':today' => $todayStr]);
        $res['stats']['hari_ini'] = (int) $stmtToday->fetchColumn();
        $res['stats']['personel_aktif'] = (int) $pdo->query('SELECT COUNT(DISTINCT personel_id) FROM riwayat_aktivitas')->fetchColumn();

        $where = ['1 = 1'];
        $params = [];
        $mitraFilterId = isset($filters['mitra_id']) ? (int) $filters['mitra_id'] : 0;

        if ($mitraFilterId > 0 && $hasStasiun) {
            $where[] = 's.mitra_id = :mitra_id';
            $params[':mitra_id'] = $mitraFilterId;
        }

        $hasAktMitra = ck_column_exists($pdo, 'riwayat_aktivitas', 'mitra_id') && ck_table_exists($pdo, 'mitra_lokasi');
        $mitraJoin = $hasAktMitra ? 'LEFT JOIN mitra_lokasi rm ON rm.mitra_id = r.mitra_id' : '';
        $personelNameExpr = $hasAktMitra ? "COALESCE(p.nama_personel, rm.nama_mitra, 'Sistem')" : "COALESCE(p.nama_personel, 'Sistem')";
        $peranExpr = $hasAktMitra ? "COALESCE(p.peran, IF(r.mitra_id IS NOT NULL, 'MITRA', 'OPERATOR_PUSAT'))" : 'p.peran';

        if ($filters['q'] !== '') {
            $where[] = $hasAktMitra
                ? '(p.nama_personel LIKE :q OR rm.nama_mitra LIKE :q OR r.detail_aktivitas LIKE :q OR r.jenis_aktivitas LIKE :q)'
                : '(p.nama_personel LIKE :q OR r.detail_aktivitas LIKE :q OR r.jenis_aktivitas LIKE :q)';
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if ($filters['jenis_aktivitas'] !== '') {
            $where[] = 'r.jenis_aktivitas = :jenis';
            $params[':jenis'] = $filters['jenis_aktivitas'];
        }
        if ($filters['stasiun_id'] > 0) {
            $where[] = 'r.stasiun_id = :stasiun_id';
            $params[':stasiun_id'] = (int) $filters['stasiun_id'];
        }
        if ($filters['date_from'] !== '') {
            $where[] = 'r.waktu_aktivitas >= :date_from';
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if ($filters['date_to'] !== '') {
            $where[] = 'r.waktu_aktivitas <= :date_to';
            $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        $whereSql = implode(' AND ', $where);
        $stasiunJoin = $hasStasiun ? 'LEFT JOIN stasiun s ON s.stasiun_id = r.stasiun_id' : '';
        $stasiunSelect = $hasStasiun ? 's.nama_stasiun' : 'NULL AS nama_stasiun';

        // 3. Total hasil terfilter
        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM riwayat_aktivitas r LEFT JOIN personel p ON p.personel_id = r.personel_id {$mitraJoin} {$stasiunJoin} WHERE {$whereSql}"
        );
        $countStmt->execute($params);
        $res['total'] = (int) $countStmt->fetchColumn();

        // 4. Baris data terpaginasi
        $sql = "SELECT r.aktivitas_id, r.personel_id, r.stasiun_id, r.jenis_aktivitas, r.detail_aktivitas, r.waktu_aktivitas,
                       {$personelNameExpr} AS nama_personel, {$peranExpr} AS peran, {$stasiunSelect}
                FROM riwayat_aktivitas r
                LEFT JOIN personel p ON p.personel_id = r.personel_id
                {$mitraJoin}
                {$stasiunJoin}
                WHERE {$whereSql}
                ORDER BY r.waktu_aktivitas {$sortDir}, r.aktivitas_id {$sortDir}
                LIMIT :lim OFFSET :off";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $res['rows'] = $stmt->fetchAll();

        // 5. Visualisasi distribusi (hanya jika ada data aktual)
        if (!$forExport && $res['stats']['total'] > 0) {
            $res['charts']['by_jenis'] = $pdo->query(
                'SELECT jenis_aktivitas AS label, COUNT(*) AS total FROM riwayat_aktivitas GROUP BY jenis_aktivitas ORDER BY total DESC LIMIT 6'
            )->fetchAll();
            $res['charts']['by_personel'] = $pdo->query(
                'SELECT p.nama_personel AS label, COUNT(*) AS total FROM riwayat_aktivitas r INNER JOIN personel p ON p.personel_id = r.personel_id GROUP BY r.personel_id, p.nama_personel ORDER BY total DESC LIMIT 6'
            )->fetchAll();
        }
    } catch (PDOException $e) {
        error_log('[ChargeKita 06] Aktivitas query error: ' . $e->getMessage());
        $res['empty_title'] = 'Gagal memuat riwayat aktivitas.';
        $res['empty_message'] = 'Terjadi kendala saat membaca data aktivitas dari database.';
    }

    $res['total_pages'] = max(1, (int) ceil($res['total'] / $res['per_page']));
    if ($res['page'] > $res['total_pages']) {
        $res['page'] = $res['total_pages'];
    }

    return $res;
}

/**
 * Mengambil ringkasan statistik, data tabel terpaginasi, dan distribusi visualisasi
 * untuk Tab 2: Laporan Gangguan (`gangguan`).
 *
 * @param array<string, mixed> $filters
 * @return array<string, mixed>
 */
function ck_fetch_gangguan_report(array $filters, bool $forExport = false): array
{
    $conn = chargekita_get_db_connection();
    $res = [
        'db_connected'  => $conn['connected'],
        'schema_ready'  => false,
        'stats'         => [
            'total'     => 0,
            'menunggu'  => 0,
            'ditangani' => 0,
            'selesai'   => 0,
        ],
        'charts'        => [
            'by_prioritas' => [],
            'by_status'    => [],
            'by_tanggal'   => [],
        ],
        'rows'          => [],
        'total'         => 0,
        'page'          => (int) $filters['page'],
        'per_page'      => (int) $filters['per_page'],
        'total_pages'   => 1,
        'empty_title'   => 'Belum ada laporan gangguan.',
        'empty_message' => 'Laporan kendala operasional stasiun akan tampil di sini setelah tercatat pada tabel `gangguan`.',
    ];

    if (!$conn['connected'] || !$conn['pdo'] instanceof PDO) {
        $res['empty_title'] = 'Koneksi database tidak tersedia.';
        $res['empty_message'] = 'Server MariaDB sedang tidak dapat dijangkau. Silakan periksa layanan database.';
        return $res;
    }

    $pdo = $conn['pdo'];
    if (!ck_table_exists($pdo, 'gangguan') || !ck_table_exists($pdo, 'stasiun') || !ck_table_exists($pdo, 'personel')) {
        $res['empty_message'] = 'Tabel `gangguan`, `stasiun`, atau `personel` belum tersedia pada database aktif. Tidak ada data fiktif yang ditampilkan.';
        return $res;
    }

    $res['schema_ready'] = true;
    $sortDir = $filters['sort'] === 'oldest' ? 'ASC' : 'DESC';
    $limit   = $forExport ? 5000 : (int) $filters['per_page'];
    $offset  = $forExport ? 0 : (((int) $filters['page'] - 1) * $limit);

    try {
        // 1. Statistik berdasarkan status_penanganan aktual
        $statusRows = $pdo->query(
            'SELECT status_penanganan, COUNT(*) AS total FROM gangguan GROUP BY status_penanganan'
        )->fetchAll();

        foreach ($statusRows as $sr) {
            $cnt = (int) ($sr['total'] ?? 0);
            $st  = mb_strtolower(trim((string) ($sr['status_penanganan'] ?? '')));
            $res['stats']['total'] += $cnt;
            if (str_contains($st, 'selesai') || str_contains($st, 'tutup') || str_contains($st, 'closed') || str_contains($st, 'resolved')) {
                $res['stats']['selesai'] += $cnt;
            } elseif (str_contains($st, 'proses') || str_contains($st, 'tangan') || str_contains($st, 'tugas') || str_contains($st, 'progress')) {
                $res['stats']['ditangani'] += $cnt;
            } else {
                $res['stats']['menunggu'] += $cnt;
            }
        }

        $where = ['1 = 1'];
        $params = [];
        $mitraFilterId = isset($filters['mitra_id']) ? (int) $filters['mitra_id'] : 0;

        if ($mitraFilterId > 0) {
            $where[] = 's.mitra_id = :mitra_id';
            $params[':mitra_id'] = $mitraFilterId;
        }

        if ($filters['q'] !== '') {
            $where[] = '(g.judul LIKE :q OR g.deskripsi LIKE :q OR s.nama_stasiun LIKE :q)';
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if ($filters['prioritas'] !== '') {
            $where[] = 'g.prioritas = :prioritas';
            $params[':prioritas'] = $filters['prioritas'];
        }
        if ($filters['status_penanganan'] !== '') {
            $where[] = 'g.status_penanganan = :status_penanganan';
            $params[':status_penanganan'] = $filters['status_penanganan'];
        }
        if ($filters['stasiun_id'] > 0) {
            $where[] = 'g.stasiun_id = :stasiun_id';
            $params[':stasiun_id'] = (int) $filters['stasiun_id'];
        }
        if ($filters['date_from'] !== '') {
            $where[] = 'g.waktu_lapor >= :date_from';
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if ($filters['date_to'] !== '') {
            $where[] = 'g.waktu_lapor <= :date_to';
            $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        $whereSql = implode(' AND ', $where);

        // 3. Total hasil terfilter
        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM gangguan g INNER JOIN stasiun s ON s.stasiun_id = g.stasiun_id WHERE {$whereSql}"
        );
        $countStmt->execute($params);
        $res['total'] = (int) $countStmt->fetchColumn();

        $hasPelaporMitra = ck_column_exists($pdo, 'gangguan', 'pelapor_mitra_id') && ck_table_exists($pdo, 'mitra_lokasi');
        $pelaporMitraJoin = $hasPelaporMitra ? 'LEFT JOIN mitra_lokasi pm ON pm.mitra_id = g.pelapor_mitra_id' : '';
        $pelaporSelect = $hasPelaporMitra ? "COALESCE(pel.nama_personel, pm.nama_mitra, 'Pelapor') AS nama_pelapor" : "COALESCE(pel.nama_personel, 'Pelapor') AS nama_pelapor";

        // 4. Baris data terpaginasi dengan JOIN lengkap
        $sql = "SELECT g.gangguan_id, g.stasiun_id, g.pelapor_id, g.teknisi_id,
                       g.judul, g.deskripsi, g.prioritas, g.status_penanganan,
                       g.waktu_lapor, g.waktu_mulai_tangani, g.waktu_selesai,
                       s.nama_stasiun, s.jenis_stasiun,
                       {$pelaporSelect},
                       tek.nama_personel AS nama_teknisi
                FROM gangguan g
                INNER JOIN stasiun s ON s.stasiun_id = g.stasiun_id
                LEFT JOIN personel pel ON pel.personel_id = g.pelapor_id
                {$pelaporMitraJoin}
                LEFT JOIN personel tek ON tek.personel_id = g.teknisi_id
                WHERE {$whereSql}
                ORDER BY g.waktu_lapor {$sortDir}, g.gangguan_id {$sortDir}
                LIMIT :lim OFFSET :off";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $res['rows'] = $stmt->fetchAll();

        // 5. Visualisasi distribusi & tren (hanya jika ada data aktual)
        if (!$forExport && $res['stats']['total'] > 0) {
            $res['charts']['by_prioritas'] = $pdo->query(
                'SELECT prioritas AS label, COUNT(*) AS total FROM gangguan GROUP BY prioritas ORDER BY total DESC'
            )->fetchAll();
            $res['charts']['by_status'] = $pdo->query(
                'SELECT status_penanganan AS label, COUNT(*) AS total FROM gangguan GROUP BY status_penanganan ORDER BY total DESC'
            )->fetchAll();
            $res['charts']['by_tanggal'] = $pdo->query(
                'SELECT DATE(waktu_lapor) AS label, COUNT(*) AS total FROM gangguan GROUP BY DATE(waktu_lapor) ORDER BY label DESC LIMIT 7'
            )->fetchAll();
        }
    } catch (PDOException $e) {
        error_log('[ChargeKita 06] Gangguan query error: ' . $e->getMessage());
        $res['empty_title'] = 'Gagal memuat laporan gangguan.';
        $res['empty_message'] = 'Terjadi kendala saat membaca data gangguan dari database.';
    }

    $res['total_pages'] = max(1, (int) ceil($res['total'] / $res['per_page']));
    if ($res['page'] > $res['total_pages']) {
        $res['page'] = $res['total_pages'];
    }

    return $res;
}
