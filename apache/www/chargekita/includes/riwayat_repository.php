<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/riwayat_auth.php';

/**
 * ChargeKita — Repository Data & Validasi Filter Modul Riwayat & Laporan
 *
 * - Semua query menggunakan PDO Prepared Statements.
 * - Tidak ada data fiktif atau dummy yang disisipkan ke hasil query.
 * - Semua tanggal mengikuti timezone Asia/Jakarta.
 * - Read-only / append-only audit (tanpa INSERT/UPDATE/DELETE).
 */

date_default_timezone_set('Asia/Jakarta');

/**
 * Memeriksa apakah tabel tertentu tersedia di database aktif.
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
        error_log('[ChargeKita Riwayat] Schema inspection error: ' . $e->getMessage());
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
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', trim($input), new DateTimeZone('Asia/Jakarta'));
    if ($dt === false || $dt->format('Y-m-d') !== trim($input)) {
        return null;
    }
    return $dt->format('Y-m-d');
}

/**
 * Memformat tanggal YYYY-MM-DD menjadi label Indonesia (mis. 16 Des 2026).
 */
function ck_format_date_id(string $ymd): string
{
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $ymd, new DateTimeZone('Asia/Jakarta'));
    if ($dt === false) {
        return $ymd;
    }
    return $dt->format('d') . ' ' . $months[(int) $dt->format('n')] . ' ' . $dt->format('Y');
}

/**
 * Memformat timestamp database ke format WIB yang mudah dibaca.
 */
function ck_format_timestamp(?string $datetime): string
{
    if ($datetime === null || trim($datetime) === '') {
        return '—';
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    try {
        $dt = new DateTimeImmutable($datetime, new DateTimeZone('Asia/Jakarta'));
        return $dt->format('d') . ' ' . $months[(int) $dt->format('n')] . ' ' . $dt->format('Y') . ' · ' . $dt->format('H.i');
    } catch (Exception $e) {
        return $datetime;
    }
}

/**
 * Memvalidasi dan menormalkan seluruh parameter filter dari query string.
 *
 * @param array<string, mixed> $query
 * @return array{
 *     date_from: string,
 *     date_to: string,
 *     date_error: ?string,
 *     stasiun_id: int,
 *     teknisi_id: int,
 *     jenis_aktivitas: string,
 *     status_pekerjaan: string,
 *     q: string,
 *     page: int,
 *     per_page: int,
 *     sort_dir: string
 * }
 */
function ck_parse_filters(array $query): array
{
    $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
    $defaultFrom = $today->modify('-29 days')->format('Y-m-d');
    $defaultTo   = $today->format('Y-m-d');

    $rawFrom = isset($query['date_from']) && is_string($query['date_from']) ? $query['date_from'] : null;
    $rawTo   = isset($query['date_to']) && is_string($query['date_to']) ? $query['date_to'] : null;

    $dateFrom = ck_validate_date($rawFrom) ?? $defaultFrom;
    $dateTo   = ck_validate_date($rawTo) ?? $defaultTo;
    $dateError = null;

    if ($dateFrom > $dateTo) {
        $dateError = 'Tanggal awal tidak boleh melebihi tanggal akhir. Rentang tanggal disesuaikan otomatis.';
        [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
    }

    $stasiunId = isset($query['stasiun_id']) ? max(0, (int) $query['stasiun_id']) : 0;
    $teknisiId = isset($query['teknisi_id']) ? max(0, (int) $query['teknisi_id']) : 0;

    $jenis = isset($query['jenis_aktivitas']) && is_string($query['jenis_aktivitas'])
        ? mb_substr(trim($query['jenis_aktivitas']), 0, 60)
        : '';

    $status = isset($query['status_pekerjaan']) && is_string($query['status_pekerjaan'])
        ? mb_substr(trim($query['status_pekerjaan']), 0, 30)
        : '';

    $q = isset($query['q']) && is_string($query['q'])
        ? mb_substr(trim($query['q']), 0, 100)
        : '';

    $page = isset($query['page']) ? max(1, (int) $query['page']) : 1;
    $perPage = 10;

    $rawSort = isset($query['sort_dir']) && is_string($query['sort_dir']) ? strtoupper(trim($query['sort_dir'])) : 'DESC';
    $sortDir = in_array($rawSort, ['ASC', 'DESC'], true) ? $rawSort : 'DESC';

    return [
        'date_from'        => $dateFrom,
        'date_to'          => $dateTo,
        'date_error'       => $dateError,
        'stasiun_id'       => $stasiunId,
        'teknisi_id'       => $teknisiId,
        'jenis_aktivitas'  => $jenis,
        'status_pekerjaan' => $status,
        'q'                => $q,
        'page'             => $page,
        'per_page'         => $perPage,
        'sort_dir'         => $sortDir,
    ];
}

/**
 * Mengambil opsi dropdown stasiun dari database sesuai hak akses peran.
 *
 * @param array<string, mixed> $user
 * @return list<array{stasiun_id: int, nama_stasiun: string, kota: string}>
 */
function ck_fetch_station_options(?PDO $pdo, array $user): array
{
    if (!$pdo instanceof PDO || !ck_table_exists($pdo, 'stasiun')) {
        return [];
    }

    try {
        if ($user['role'] === CK_ROLE_MITRA && !empty($user['mitra_id'])) {
            $stmt = $pdo->prepare(
                'SELECT stasiun_id, nama_stasiun, kota FROM stasiun WHERE mitra_id = :mitra_id ORDER BY nama_stasiun ASC'
            );
            $stmt->execute([':mitra_id' => (int) $user['mitra_id']]);
            return $stmt->fetchAll();
        }

        $stmt = $pdo->query('SELECT stasiun_id, nama_stasiun, kota FROM stasiun ORDER BY nama_stasiun ASC');
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('[ChargeKita Riwayat] Failed fetching stations: ' . $e->getMessage());
        return [];
    }
}

/**
 * Mengambil opsi dropdown teknisi dari tabel `personel` (tanpa email/telepon).
 *
 * @return list<array{personel_id: int, nama_personel: string}>
 */
function ck_fetch_technician_options(?PDO $pdo): array
{
    if (!$pdo instanceof PDO || !ck_table_exists($pdo, 'personel')) {
        return [];
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT personel_id, nama_personel FROM personel WHERE peran = :peran ORDER BY nama_personel ASC"
        );
        $stmt->execute([':peran' => CK_ROLE_TEKNISI]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('[ChargeKita Riwayat] Failed fetching technicians: ' . $e->getMessage());
        return [];
    }
}

/**
 * Mengambil opsi jenis aktivitas yang benar-benar tercatat pada `riwayat_aktivitas`.
 *
 * @return list<string>
 */
function ck_fetch_activity_types(?PDO $pdo): array
{
    if (!$pdo instanceof PDO || !ck_table_exists($pdo, 'riwayat_aktivitas')) {
        return [];
    }

    try {
        $stmt = $pdo->query(
            'SELECT DISTINCT jenis_aktivitas FROM riwayat_aktivitas WHERE jenis_aktivitas IS NOT NULL AND jenis_aktivitas <> "" ORDER BY jenis_aktivitas ASC'
        );
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log('[ChargeKita Riwayat] Failed fetching activity types: ' . $e->getMessage());
        return [];
    }
}

/**
 * Mengambil opsi status penanganan dari tabel `gangguan`.
 *
 * @return list<string>
 */
function ck_fetch_ticket_statuses(?PDO $pdo): array
{
    if (!$pdo instanceof PDO || !ck_table_exists($pdo, 'gangguan')) {
        return [];
    }

    try {
        $stmt = $pdo->query(
            'SELECT DISTINCT status_penanganan FROM gangguan WHERE status_penanganan IS NOT NULL AND status_penanganan <> "" ORDER BY status_penanganan ASC'
        );
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log('[ChargeKita Riwayat] Failed fetching ticket statuses: ' . $e->getMessage());
        return [];
    }
}

/**
 * Menjalankan query utama modul Riwayat & Laporan berdasarkan view aktif,
 * filter tervalidasi, dan RBAC server-side.
 *
 * @param array<string, mixed> $user
 * @param array<string, mixed> $filters
 * @return array{
 *     db_connected: bool,
 *     source_available: bool,
 *     source_tables: list<string>,
 *     empty_title: string,
 *     empty_message: string,
 *     rows: list<array<string, mixed>>,
 *     total: int,
 *     page: int,
 *     per_page: int,
 *     total_pages: int
 * }
 */
function ck_fetch_report_data(string $view, array $user, array $filters, bool $forExport = false): array
{
    $conn = chargekita_get_db_connection();
    $result = [
        'db_connected'     => $conn['connected'],
        'source_available' => false,
        'source_tables'    => [],
        'empty_title'      => 'Belum ada data tercatat',
        'empty_message'    => 'Tidak ditemukan catatan pada rentang periode dan filter yang dipilih.',
        'rows'             => [],
        'total'            => 0,
        'page'             => (int) $filters['page'],
        'per_page'         => (int) $filters['per_page'],
        'total_pages'      => 1,
    ];

    if (!$conn['connected'] || !$conn['pdo'] instanceof PDO) {
        $result['empty_title'] = 'Koneksi database tidak tersedia';
        $result['empty_message'] = 'Server MariaDB sedang tidak dapat dijangkau. Data riwayat tidak dapat dimuat saat ini.';
        return $result;
    }

    $pdo = $conn['pdo'];
    $fromTs = $filters['date_from'] . ' 00:00:00';
    $toTs   = $filters['date_to'] . ' 23:59:59';
    $sortDir = $filters['sort_dir'] === 'ASC' ? 'ASC' : 'DESC';
    $limit   = $forExport ? 5000 : (int) $filters['per_page'];
    $offset  = $forExport ? 0 : (((int) $filters['page'] - 1) * $limit);

    try {
        switch ($view) {
            /* -------------------------------------------------------------
               A. TRANSAKSI PENGISIAN (2:61) & D. RIWAYAT MITRA (2:64)
               ------------------------------------------------------------- */
            case 'transaksi':
            case 'riwayat_mitra':
                $result['source_tables'] = ['transaksi_pengisian', 'stasiun'];
                if (!ck_table_exists($pdo, 'transaksi_pengisian') || !ck_table_exists($pdo, 'stasiun')) {
                    $result['empty_title'] = 'Sumber data transaksi pengisian belum tersedia';
                    $result['empty_message'] = 'Tabel `transaksi_pengisian` atau `stasiun` belum tersedia pada database aktif. Tidak ada data fiktif yang ditampilkan.';
                    return $result;
                }
                $result['source_available'] = true;

                $where = ['t.waktu_selesai BETWEEN :from_ts AND :to_ts'];
                $params = [':from_ts' => $fromTs, ':to_ts' => $toTs];

                if ($view === 'riwayat_mitra' && $user['role'] === CK_ROLE_MITRA) {
                    $where[] = 's.mitra_id = :scope_mitra_id';
                    $params[':scope_mitra_id'] = (int) ($user['mitra_id'] ?? 0);
                }
                if ($filters['stasiun_id'] > 0) {
                    $where[] = 't.stasiun_id = :stasiun_id';
                    $params[':stasiun_id'] = (int) $filters['stasiun_id'];
                }
                if ($filters['q'] !== '') {
                    $where[] = '(s.nama_stasiun LIKE :q OR t.konektor LIKE :q)';
                    $params[':q'] = '%' . $filters['q'] . '%';
                }

                $whereSql = implode(' AND ', $where);
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM transaksi_pengisian t INNER JOIN stasiun s ON s.stasiun_id = t.stasiun_id WHERE {$whereSql}");
                $countStmt->execute($params);
                $result['total'] = (int) $countStmt->fetchColumn();

                $sql = "SELECT t.transaksi_id, t.waktu_selesai, s.nama_stasiun, t.konektor, t.durasi_menit, t.energi_kwh
                        FROM transaksi_pengisian t
                        INNER JOIN stasiun s ON s.stasiun_id = t.stasiun_id
                        WHERE {$whereSql}
                        ORDER BY t.waktu_selesai {$sortDir}
                        LIMIT :lim OFFSET :off";
                $stmt = $pdo->prepare($sql);
                foreach ($params as $k => $v) {
                    $stmt->bindValue($k, $v);
                }
                $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
                $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
                $stmt->execute();
                $result['rows'] = $stmt->fetchAll();
                break;

            /* -------------------------------------------------------------
               B. LOG OPERASIONAL (2:62) & E. LOG MITRA (2:65)
               ------------------------------------------------------------- */
            case 'log_operasional':
            case 'log_mitra':
                $result['source_tables'] = ['riwayat_aktivitas', 'stasiun', 'personel'];
                if (!ck_table_exists($pdo, 'riwayat_aktivitas') || !ck_table_exists($pdo, 'stasiun')) {
                    $result['empty_title'] = 'Tabel log operasional belum tersedia di database aktif';
                    $result['empty_message'] = 'Tabel `riwayat_aktivitas` atau `stasiun` belum ditemukan pada database aktif (`appdb`). Silakan impor skema `mariadb/chargekita.sql` terlebih dahulu.';
                    return $result;
                }
                $result['source_available'] = true;

                $where = ['r.waktu_aktivitas BETWEEN :from_ts AND :to_ts'];
                $params = [':from_ts' => $fromTs, ':to_ts' => $toTs];

                if ($view === 'log_mitra' && $user['role'] === CK_ROLE_MITRA) {
                    $where[] = 's.mitra_id = :scope_mitra_id';
                    $params[':scope_mitra_id'] = (int) ($user['mitra_id'] ?? 0);
                }
                if ($filters['stasiun_id'] > 0) {
                    $where[] = 'r.stasiun_id = :stasiun_id';
                    $params[':stasiun_id'] = (int) $filters['stasiun_id'];
                }
                if ($filters['jenis_aktivitas'] !== '') {
                    $where[] = 'r.jenis_aktivitas = :jenis_aktivitas';
                    $params[':jenis_aktivitas'] = $filters['jenis_aktivitas'];
                }
                if ($filters['q'] !== '') {
                    $where[] = '(s.nama_stasiun LIKE :q OR r.jenis_aktivitas LIKE :q OR r.detail_aktivitas LIKE :q)';
                    $params[':q'] = '%' . $filters['q'] . '%';
                }

                $joinType = ($view === 'log_mitra') ? 'INNER JOIN' : 'LEFT JOIN';
                $whereSql = implode(' AND ', $where);

                $countSql = "SELECT COUNT(*) FROM riwayat_aktivitas r {$joinType} stasiun s ON s.stasiun_id = r.stasiun_id WHERE {$whereSql}";
                $countStmt = $pdo->prepare($countSql);
                $countStmt->execute($params);
                $result['total'] = (int) $countStmt->fetchColumn();

                $sql = "SELECT r.aktivitas_id, r.waktu_aktivitas, COALESCE(s.nama_stasiun, 'Umum / Sistem') AS nama_stasiun,
                               r.jenis_aktivitas, r.detail_aktivitas
                        FROM riwayat_aktivitas r
                        {$joinType} stasiun s ON s.stasiun_id = r.stasiun_id
                        WHERE {$whereSql}
                        ORDER BY r.waktu_aktivitas {$sortDir}
                        LIMIT :lim OFFSET :off";
                $stmt = $pdo->prepare($sql);
                foreach ($params as $k => $v) {
                    $stmt->bindValue($k, $v);
                }
                $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
                $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
                $stmt->execute();
                $result['rows'] = $stmt->fetchAll();
                break;

            /* -------------------------------------------------------------
               C. AUDIT TEKNISI (2:63) & G. RIWAYAT TEKNISI (2:70)
               ------------------------------------------------------------- */
            case 'audit_teknisi':
            case 'riwayat_teknisi':
                $result['source_tables'] = ['gangguan', 'stasiun', 'personel'];
                if (!ck_table_exists($pdo, 'gangguan') || !ck_table_exists($pdo, 'stasiun') || !ck_table_exists($pdo, 'personel')) {
                    $result['empty_title'] = 'Data audit teknisi belum tersedia di database aktif';
                    $result['empty_message'] = 'Tabel `gangguan`, `stasiun`, atau `personel` belum tersedia pada database aktif. Tidak ada data audit fiktif yang ditampilkan.';
                    return $result;
                }
                $result['source_available'] = true;

                $where = ['g.waktu_lapor BETWEEN :from_ts AND :to_ts'];
                $params = [':from_ts' => $fromTs, ':to_ts' => $toTs];

                if ($user['role'] === CK_ROLE_TEKNISI) {
                    $where[] = 'g.teknisi_id = :scope_teknisi_id';
                    $params[':scope_teknisi_id'] = (int) ($user['personel_id'] ?? 0);
                } elseif ($filters['teknisi_id'] > 0) {
                    $where[] = 'g.teknisi_id = :teknisi_id';
                    $params[':teknisi_id'] = (int) $filters['teknisi_id'];
                } else {
                    $where[] = 'g.teknisi_id IS NOT NULL';
                }

                if ($filters['stasiun_id'] > 0) {
                    $where[] = 'g.stasiun_id = :stasiun_id';
                    $params[':stasiun_id'] = (int) $filters['stasiun_id'];
                }
                if ($filters['status_pekerjaan'] !== '') {
                    $where[] = 'g.status_penanganan = :status_pekerjaan';
                    $params[':status_pekerjaan'] = $filters['status_pekerjaan'];
                }
                if ($filters['q'] !== '') {
                    $where[] = '(s.nama_stasiun LIKE :q OR g.judul LIKE :q OR g.deskripsi LIKE :q OR p.nama_personel LIKE :q OR CAST(g.gangguan_id AS CHAR) LIKE :q)';
                    $params[':q'] = '%' . $filters['q'] . '%';
                }

                $whereSql = implode(' AND ', $where);
                $countSql = "SELECT COUNT(*)
                             FROM gangguan g
                             INNER JOIN stasiun s ON s.stasiun_id = g.stasiun_id
                             LEFT JOIN personel p ON p.personel_id = g.teknisi_id
                             WHERE {$whereSql}";
                $countStmt = $pdo->prepare($countSql);
                $countStmt->execute($params);
                $result['total'] = (int) $countStmt->fetchColumn();

                $sql = "SELECT g.gangguan_id, s.nama_stasiun, COALESCE(p.nama_personel, 'Belum ditugaskan') AS nama_teknisi,
                               g.judul, g.deskripsi, g.prioritas, g.status_penanganan,
                               g.waktu_lapor, g.waktu_mulai_tangani, g.waktu_selesai
                        FROM gangguan g
                        INNER JOIN stasiun s ON s.stasiun_id = g.stasiun_id
                        LEFT JOIN personel p ON p.personel_id = g.teknisi_id
                        WHERE {$whereSql}
                        ORDER BY COALESCE(g.waktu_selesai, g.waktu_mulai_tangani, g.waktu_lapor) {$sortDir}
                        LIMIT :lim OFFSET :off";
                $stmt = $pdo->prepare($sql);
                foreach ($params as $k => $v) {
                    $stmt->bindValue($k, $v);
                }
                $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
                $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
                $stmt->execute();
                $result['rows'] = $stmt->fetchAll();
                break;

            /* -------------------------------------------------------------
               F. AUDIT OPERATOR (2:69)
               ------------------------------------------------------------- */
            case 'audit_operator':
                $result['source_tables'] = ['riwayat_aktivitas', 'personel', 'stasiun'];
                if (!ck_table_exists($pdo, 'riwayat_aktivitas') || !ck_table_exists($pdo, 'personel')) {
                    $result['empty_title'] = 'Data audit operator belum tersedia di database aktif';
                    $result['empty_message'] = 'Tabel `riwayat_aktivitas` atau `personel` belum ditemukan pada database aktif. Riwayat audit operator hanya membaca catatan aktual.';
                    return $result;
                }
                $result['source_available'] = true;

                $where = [
                    'r.waktu_aktivitas BETWEEN :from_ts AND :to_ts',
                    'p.peran = :operator_role',
                ];
                $params = [
                    ':from_ts'       => $fromTs,
                    ':to_ts'         => $toTs,
                    ':operator_role' => CK_ROLE_OPERATOR,
                ];

                if ($filters['stasiun_id'] > 0) {
                    $where[] = 'r.stasiun_id = :stasiun_id';
                    $params[':stasiun_id'] = (int) $filters['stasiun_id'];
                }
                if ($filters['jenis_aktivitas'] !== '') {
                    $where[] = 'r.jenis_aktivitas = :jenis_aktivitas';
                    $params[':jenis_aktivitas'] = $filters['jenis_aktivitas'];
                }
                if ($filters['q'] !== '') {
                    $where[] = '(p.nama_personel LIKE :q OR s.nama_stasiun LIKE :q OR r.jenis_aktivitas LIKE :q OR r.detail_aktivitas LIKE :q)';
                    $params[':q'] = '%' . $filters['q'] . '%';
                }

                $whereSql = implode(' AND ', $where);
                $countSql = "SELECT COUNT(*)
                             FROM riwayat_aktivitas r
                             INNER JOIN personel p ON p.personel_id = r.personel_id
                             LEFT JOIN stasiun s ON s.stasiun_id = r.stasiun_id
                             WHERE {$whereSql}";
                $countStmt = $pdo->prepare($countSql);
                $countStmt->execute($params);
                $result['total'] = (int) $countStmt->fetchColumn();

                $sql = "SELECT r.aktivitas_id, r.waktu_aktivitas, p.nama_personel AS nama_operator,
                               COALESCE(s.nama_stasiun, 'Sistem Pusat') AS nama_stasiun,
                               r.jenis_aktivitas, r.detail_aktivitas
                        FROM riwayat_aktivitas r
                        INNER JOIN personel p ON p.personel_id = r.personel_id
                        LEFT JOIN stasiun s ON s.stasiun_id = r.stasiun_id
                        WHERE {$whereSql}
                        ORDER BY r.waktu_aktivitas {$sortDir}
                        LIMIT :lim OFFSET :off";
                $stmt = $pdo->prepare($sql);
                foreach ($params as $k => $v) {
                    $stmt->bindValue($k, $v);
                }
                $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
                $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
                $stmt->execute();
                $result['rows'] = $stmt->fetchAll();
                break;
        }
    } catch (PDOException $e) {
        error_log('[ChargeKita Riwayat] Query error on view ' . $view . ': ' . $e->getMessage());
        $result['empty_title'] = 'Gagal memuat data laporan';
        $result['empty_message'] = 'Terjadi kendala saat membaca data dari basis data. Silakan coba beberapa saat lagi.';
        $result['rows'] = [];
        $result['total'] = 0;
    }

    $result['total_pages'] = max(1, (int) ceil($result['total'] / $result['per_page']));
    if ($result['page'] > $result['total_pages']) {
        $result['page'] = $result['total_pages'];
    }

    return $result;
}
