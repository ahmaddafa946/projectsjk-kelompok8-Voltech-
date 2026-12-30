<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/form_helpers.php';

$authUser = require_role(['OPERATOR_PUSAT', 'PETUGAS_LOKASI', 'TEKNISI', 'MITRA']);
$userRole = (string) $authUser['role'];
$userPersonelId = isset($authUser['personel_id']) && $authUser['personel_id'] !== null ? (int) $authUser['personel_id'] : null;
$userMitraId = isset($authUser['mitra_id']) && $authUser['mitra_id'] !== null ? (int) $authUser['mitra_id'] : null;

$conn = chargekita_get_db_connection();
if (!$conn['connected'] || !$conn['pdo'] instanceof PDO) {
    ck_api_json_response([
        'ok'    => false,
        'error' => 'Koneksi basis data MariaDB sedang tidak tersedia.',
    ], 503);
}
$pdo = $conn['pdo'];

const CK_TICKET_CATEGORIES = [
    'Kelistrikan & Daya',
    'Konektor & Kabel',
    'Loker & Modul Baterai',
    'Jaringan & Telemetri',
    'Keamanan & Fisik Unit',
    'Lainnya',
];

const CK_TICKET_PRIORITIES = ['RENDAH', 'SEDANG', 'TINGGI', 'KRITIS'];

function ck_normalize_ticket_status(string $raw): string
{
    $upper = strtoupper(trim($raw));
    if ($upper === 'MENUNGGU_TEKNISI' && $upper !== '') {
        return 'MENUNGGU';
    }
    return match ($upper) {
        'MENUNGGU', 'DITUGASKAN', 'DIPROSES', 'SELESAI', 'DIBATALKAN' => $upper,
        default => 'MENUNGGU',
    };
}

/**
 * Menghitung transisi status yang sah untuk Update Penanganan berdasarkan status saat ini & peran.
 *
 * @return list<string>
 */
function ck_allowed_progress_transitions(string $currentStatus, string $role): array
{
    $st = ck_normalize_ticket_status($currentStatus);
    if (in_array($st, ['SELESAI', 'DIBATALKAN'], true)) {
        return [];
    }

    if ($role === 'TEKNISI') {
        return match ($st) {
            'DITUGASKAN' => ['DIPROSES', 'MENUNGGU'],
            'DIPROSES'   => ['DIPROSES', 'SELESAI', 'DITUGASKAN'],
            default      => [],
        };
    }

    if ($role === 'OPERATOR_PUSAT') {
        return match ($st) {
            'MENUNGGU'   => ['DIBATALKAN'],
            'DITUGASKAN' => ['DIPROSES', 'MENUNGGU', 'DIBATALKAN'],
            'DIPROSES'   => ['DIPROSES', 'SELESAI', 'DITUGASKAN', 'DIBATALKAN'],
            default      => [],
        };
    }

    return [];
}

/**
 * Memuat satu baris tiket lengkap beserta metadata izin untuk pengguna saat ini.
 *
 * @param array<string, mixed> $authUser
 * @return ?array<string, mixed>
 */
function ck_fetch_ticket_by_id(PDO $pdo, int $gangguanId, array $authUser): ?array
{
    $sql = "SELECT
                g.gangguan_id,
                COALESCE(NULLIF(g.kode_tiket, ''), CONCAT('TKT-', LPAD(g.gangguan_id, 3, '0'))) AS kode_tiket,
                g.stasiun_id,
                g.pelapor_id,
                g.pelapor_mitra_id,
                g.teknisi_id,
                COALESCE(NULLIF(g.kategori_gangguan, ''), 'Kelistrikan & Daya') AS kategori_gangguan,
                g.judul,
                g.deskripsi,
                g.prioritas,
                g.status_penanganan,
                g.lampiran_foto,
                g.catatan_penugasan,
                g.waktu_lapor,
                g.waktu_penugasan,
                g.waktu_mulai_tangani,
                g.waktu_selesai,
                g.catatan_pemeriksaan,
                g.tindakan_perbaikan,
                g.lampiran_perbaikan,
                s.nama_stasiun,
                s.jenis_stasiun,
                s.kota,
                s.alamat AS alamat_stasiun,
                s.mitra_id AS stasiun_mitra_id,
                COALESCE(pel.nama_personel, pm.nama_mitra, 'Pelapor Operasional') AS nama_pelapor,
                COALESCE(pel.peran, IF(g.pelapor_mitra_id IS NOT NULL, 'MITRA', 'OPERATOR_PUSAT')) AS peran_pelapor,
                tek.nama_personel AS nama_teknisi,
                tek.no_telepon AS telepon_teknisi
            FROM gangguan g
            INNER JOIN stasiun s ON s.stasiun_id = g.stasiun_id
            LEFT JOIN personel pel ON pel.personel_id = g.pelapor_id
            LEFT JOIN mitra_lokasi pm ON pm.mitra_id = g.pelapor_mitra_id
            LEFT JOIN personel tek ON tek.personel_id = g.teknisi_id
            WHERE g.gangguan_id = :gid
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':gid' => $gangguanId]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return null;
    }

    return ck_format_ticket_row($row, $authUser);
}

/**
 * @param array<string, mixed> $row
 * @param array<string, mixed> $authUser
 * @return array<string, mixed>
 */
function ck_format_ticket_row(array $row, array $authUser): array
{
    $role = (string) $authUser['role'];
    $personelId = isset($authUser['personel_id']) && $authUser['personel_id'] !== null ? (int) $authUser['personel_id'] : null;
    $mitraId = isset($authUser['mitra_id']) && $authUser['mitra_id'] !== null ? (int) $authUser['mitra_id'] : null;

    $status = ck_normalize_ticket_status((string) ($row['status_penanganan'] ?? 'MENUNGGU'));
    $isTerminal = in_array($status, ['SELESAI', 'DIBATALKAN'], true);

    $rowPelaporId = $row['pelapor_id'] !== null ? (int) $row['pelapor_id'] : null;
    $rowPelaporMitraId = $row['pelapor_mitra_id'] !== null ? (int) $row['pelapor_mitra_id'] : null;
    $rowTeknisiId = $row['teknisi_id'] !== null ? (int) $row['teknisi_id'] : null;
    $stasiunMitraId = (int) ($row['stasiun_mitra_id'] ?? 0);

    $canEdit = false;
    if ($role === 'OPERATOR_PUSAT' && !$isTerminal) {
        $canEdit = true;
    } elseif ($role === 'PETUGAS_LOKASI' && $status === 'MENUNGGU' && $personelId !== null && $rowPelaporId === $personelId) {
        $canEdit = true;
    } elseif ($role === 'MITRA' && $status === 'MENUNGGU' && $mitraId !== null && $stasiunMitraId === $mitraId) {
        $canEdit = true;
    }

    $canAssign = ($role === 'OPERATOR_PUSAT' && !$isTerminal);

    $allowedTransitions = [];
    if ($role === 'TEKNISI' && $personelId !== null && $rowTeknisiId === $personelId) {
        $allowedTransitions = ck_allowed_progress_transitions($status, 'TEKNISI');
    } elseif ($role === 'OPERATOR_PUSAT') {
        $allowedTransitions = ck_allowed_progress_transitions($status, 'OPERATOR_PUSAT');
    }

    $canProgress = !empty($allowedTransitions) && (
        ($role === 'TEKNISI' && $personelId !== null && $rowTeknisiId === $personelId)
        || ($role === 'OPERATOR_PUSAT' && in_array($status, ['DITUGASKAN', 'DIPROSES', 'MENUNGGU'], true))
    );

    $canCancel = !$isTerminal && (
        $role === 'OPERATOR_PUSAT'
        || ($status === 'MENUNGGU' && $role === 'PETUGAS_LOKASI' && $personelId !== null && $rowPelaporId === $personelId)
        || ($status === 'MENUNGGU' && $role === 'MITRA' && $mitraId !== null && $stasiunMitraId === $mitraId)
    );

    return [
        'gangguan_id'           => (int) $row['gangguan_id'],
        'kode_tiket'            => (string) $row['kode_tiket'],
        'stasiun_id'            => (int) $row['stasiun_id'],
        'nama_stasiun'          => (string) $row['nama_stasiun'],
        'jenis_stasiun'         => (string) $row['jenis_stasiun'],
        'kota'                  => (string) ($row['kota'] ?? ''),
        'alamat_stasiun'        => (string) ($row['alamat_stasiun'] ?? ''),
        'stasiun_mitra_id'      => $stasiunMitraId,
        'pelapor_id'            => $rowPelaporId,
        'pelapor_mitra_id'      => $rowPelaporMitraId,
        'nama_pelapor'          => (string) $row['nama_pelapor'],
        'peran_pelapor'         => (string) $row['peran_pelapor'],
        'teknisi_id'            => $rowTeknisiId,
        'nama_teknisi'          => $row['nama_teknisi'] !== null ? (string) $row['nama_teknisi'] : null,
        'telepon_teknisi'       => $row['telepon_teknisi'] !== null ? (string) $row['telepon_teknisi'] : null,
        'kategori_gangguan'     => (string) $row['kategori_gangguan'],
        'judul'                 => (string) $row['judul'],
        'deskripsi'             => (string) $row['deskripsi'],
        'prioritas'             => strtoupper((string) $row['prioritas']),
        'status_penanganan'     => $status,
        'lampiran_foto'         => $row['lampiran_foto'] !== null && $row['lampiran_foto'] !== '' ? (string) $row['lampiran_foto'] : null,
        'catatan_penugasan'     => $row['catatan_penugasan'] !== null ? (string) $row['catatan_penugasan'] : '',
        'catatan_pemeriksaan'   => $row['catatan_pemeriksaan'] !== null ? (string) $row['catatan_pemeriksaan'] : '',
        'tindakan_perbaikan'    => $row['tindakan_perbaikan'] !== null ? (string) $row['tindakan_perbaikan'] : '',
        'lampiran_perbaikan'    => $row['lampiran_perbaikan'] !== null && $row['lampiran_perbaikan'] !== '' ? (string) $row['lampiran_perbaikan'] : null,
        'waktu_lapor'           => (string) $row['waktu_lapor'],
        'waktu_lapor_wib'       => ck_form_format_wib((string) $row['waktu_lapor']),
        'waktu_penugasan'       => $row['waktu_penugasan'] !== null ? (string) $row['waktu_penugasan'] : null,
        'waktu_penugasan_wib'   => ck_form_format_wib($row['waktu_penugasan'] !== null ? (string) $row['waktu_penugasan'] : null),
        'waktu_mulai_tangani'   => $row['waktu_mulai_tangani'] !== null ? (string) $row['waktu_mulai_tangani'] : null,
        'waktu_mulai_wib'       => ck_form_format_wib($row['waktu_mulai_tangani'] !== null ? (string) $row['waktu_mulai_tangani'] : null),
        'waktu_selesai'         => $row['waktu_selesai'] !== null ? (string) $row['waktu_selesai'] : null,
        'waktu_selesai_wib'     => ck_form_format_wib($row['waktu_selesai'] !== null ? (string) $row['waktu_selesai'] : null),
        'assigned_to_me'        => ($role === 'TEKNISI' && $personelId !== null && $rowTeknisiId === $personelId),
        'can_edit'              => $canEdit,
        'can_assign'            => $canAssign,
        'can_progress'          => $canProgress,
        'can_cancel'            => $canCancel,
        'allowed_next_statuses' => $allowedTransitions,
    ];
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        if (!empty($_GET['id']) && ctype_digit((string) $_GET['id'])) {
            $ticket = ck_fetch_ticket_by_id($pdo, (int) $_GET['id'], $authUser);
            if ($ticket === null) {
                ck_api_json_response(['ok' => false, 'error' => 'Tiket gangguan tidak ditemukan.'], 404);
            }
            if ($userRole === 'MITRA' && (int) $ticket['stasiun_mitra_id'] !== (int) $userMitraId) {
                ck_api_json_response(['ok' => false, 'error' => 'Anda tidak memiliki akses ke tiket lokasi mitra lain.'], 403);
            }
            ck_api_json_response(['ok' => true, 'ticket' => $ticket]);
        }

        $where = ['1 = 1'];
        $params = [];

        if ($userRole === 'MITRA') {
            $where[] = 's.mitra_id = :own_mitra';
            $params[':own_mitra'] = (int) $userMitraId;
        }

        if ($userRole === 'TEKNISI' && ($_GET['scope'] ?? '') === 'mine' && $userPersonelId !== null) {
            $where[] = 'g.teknisi_id = :own_tek';
            $params[':own_tek'] = $userPersonelId;
        }

        if (!empty($_GET['status']) && is_string($_GET['status'])) {
            $stFilter = strtoupper(trim($_GET['status']));
            if (in_array($stFilter, ['MENUNGGU', 'DITUGASKAN', 'DIPROSES', 'SELESAI', 'DIBATALKAN'], true)) {
                $where[] = 'UPPER(g.status_penanganan) = :st';
                $params[':st'] = $stFilter;
            }
        }

        if (!empty($_GET['prioritas']) && is_string($_GET['prioritas'])) {
            $prFilter = strtoupper(trim($_GET['prioritas']));
            if (in_array($prFilter, CK_TICKET_PRIORITIES, true)) {
                $where[] = 'UPPER(g.prioritas) = :pr';
                $params[':pr'] = $prFilter;
            }
        }

        if (!empty($_GET['q']) && is_string($_GET['q'])) {
            $q = '%' . trim($_GET['q']) . '%';
            $where[] = '(g.judul LIKE :q OR g.deskripsi LIKE :q OR g.kode_tiket LIKE :q OR s.nama_stasiun LIKE :q)';
            $params[':q'] = $q;
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT
                    g.gangguan_id,
                    COALESCE(NULLIF(g.kode_tiket, ''), CONCAT('TKT-', LPAD(g.gangguan_id, 3, '0'))) AS kode_tiket,
                    g.stasiun_id,
                    g.pelapor_id,
                    g.pelapor_mitra_id,
                    g.teknisi_id,
                    COALESCE(NULLIF(g.kategori_gangguan, ''), 'Kelistrikan & Daya') AS kategori_gangguan,
                    g.judul,
                    g.deskripsi,
                    g.prioritas,
                    g.status_penanganan,
                    g.lampiran_foto,
                    g.catatan_penugasan,
                    g.waktu_lapor,
                    g.waktu_penugasan,
                    g.waktu_mulai_tangani,
                    g.waktu_selesai,
                    g.catatan_pemeriksaan,
                    g.tindakan_perbaikan,
                    g.lampiran_perbaikan,
                    s.nama_stasiun,
                    s.jenis_stasiun,
                    s.kota,
                    s.alamat AS alamat_stasiun,
                    s.mitra_id AS stasiun_mitra_id,
                    COALESCE(pel.nama_personel, pm.nama_mitra, 'Pelapor Operasional') AS nama_pelapor,
                    COALESCE(pel.peran, IF(g.pelapor_mitra_id IS NOT NULL, 'MITRA', 'OPERATOR_PUSAT')) AS peran_pelapor,
                    tek.nama_personel AS nama_teknisi,
                    tek.no_telepon AS telepon_teknisi
                FROM gangguan g
                INNER JOIN stasiun s ON s.stasiun_id = g.stasiun_id
                LEFT JOIN personel pel ON pel.personel_id = g.pelapor_id
                LEFT JOIN mitra_lokasi pm ON pm.mitra_id = g.pelapor_mitra_id
                LEFT JOIN personel tek ON tek.personel_id = g.teknisi_id
                WHERE {$whereSql}
                ORDER BY
                    CASE UPPER(g.status_penanganan)
                        WHEN 'MENUNGGU' THEN 1
                        WHEN 'DITUGASKAN' THEN 2
                        WHEN 'DIPROSES' THEN 3
                        WHEN 'SELESAI' THEN 4
                        ELSE 5
                    END ASC,
                    g.waktu_lapor DESC,
                    g.gangguan_id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rawRows = $stmt->fetchAll();

        $tickets = array_map(static fn(array $r): array => ck_format_ticket_row($r, $authUser), $rawRows);

        $openCount = 0;
        $inProgressCount = 0;
        $doneCount = 0;
        foreach ($tickets as $t) {
            if ($t['status_penanganan'] === 'MENUNGGU') {
                $openCount++;
            } elseif (in_array($t['status_penanganan'], ['DITUGASKAN', 'DIPROSES'], true)) {
                $inProgressCount++;
            } elseif ($t['status_penanganan'] === 'SELESAI') {
                $doneCount++;
            }
        }

        if ($userRole === 'MITRA') {
            $stStmt = $pdo->prepare('SELECT stasiun_id, nama_stasiun, jenis_stasiun, kota, status_operasional FROM stasiun WHERE mitra_id = :mid ORDER BY nama_stasiun ASC');
            $stStmt->execute([':mid' => (int) $userMitraId]);
            $stationOptions = $stStmt->fetchAll();
        } else {
            $stationOptions = $pdo->query('SELECT stasiun_id, nama_stasiun, jenis_stasiun, kota, status_operasional FROM stasiun ORDER BY nama_stasiun ASC')->fetchAll();
        }

        $technicians = [];
        if (in_array($userRole, ['OPERATOR_PUSAT', 'TEKNISI'], true)) {
            $technicians = $pdo->query(
                "SELECT personel_id, nama_personel, email, COALESCE(no_telepon, '') AS no_telepon
                 FROM personel
                 WHERE peran = 'TEKNISI' AND status_aktif = 1
                 ORDER BY nama_personel ASC"
            )->fetchAll();
        }

        ck_api_json_response([
            'ok'          => true,
            'role'        => $userRole,
            'summary'     => [
                'total'       => count($tickets),
                'open'        => $openCount,
                'in_progress' => $inProgressCount,
                'done'        => $doneCount,
            ],
            'categories'  => CK_TICKET_CATEGORIES,
            'priorities'  => CK_TICKET_PRIORITIES,
            'stations'    => $stationOptions,
            'technicians' => $technicians,
            'tickets'     => $tickets,
        ]);
    }

    if ($method !== 'POST') {
        ck_api_json_response(['ok' => false, 'error' => 'Metode HTTP tidak didukung.'], 405);
    }

    $input = ck_api_read_input();
    ck_api_require_csrf($input);

    $action = strtolower(trim((string) ($input['action'] ?? 'create')));

    // =========================================================================
    // ACTION 1: CREATE TIKET GANGGUAN
    // =========================================================================
    if ($action === 'create') {
        $stasiunId = isset($input['stasiun_id']) ? (int) $input['stasiun_id'] : 0;
        $kategori = trim((string) ($input['kategori_gangguan'] ?? ''));
        $judul = trim((string) ($input['judul'] ?? ''));
        $deskripsi = trim((string) ($input['deskripsi'] ?? ''));
        $prioritas = strtoupper(trim((string) ($input['prioritas'] ?? '')));

        $fieldErrors = [];
        if ($stasiunId <= 0) {
            $fieldErrors['stasiun_id'] = 'Pilih stasiun terdampak.';
        }
        if (!in_array($kategori, CK_TICKET_CATEGORIES, true)) {
            $fieldErrors['kategori_gangguan'] = 'Pilih kategori gangguan yang valid.';
        }
        if (mb_strlen($judul) < 5 || mb_strlen($judul) > 150) {
            $fieldErrors['judul'] = 'Judul gangguan wajib diisi (5–150 karakter).';
        }
        if (mb_strlen($deskripsi) < 10 || mb_strlen($deskripsi) > 3000) {
            $fieldErrors['deskripsi'] = 'Deskripsi gangguan wajib diisi minimal 10 karakter.';
        }
        if (!in_array($prioritas, CK_TICKET_PRIORITIES, true)) {
            $fieldErrors['prioritas'] = 'Pilih tingkat prioritas gangguan (RENDAH, SEDANG, TINGGI, atau KRITIS).';
        }

        if (!empty($fieldErrors)) {
            ck_api_json_response([
                'ok'     => false,
                'error'  => (string) reset($fieldErrors),
                'errors' => $fieldErrors,
            ], 422);
        }

        $stCheck = $pdo->prepare('SELECT stasiun_id, mitra_id, nama_stasiun FROM stasiun WHERE stasiun_id = :sid LIMIT 1');
        $stCheck->execute([':sid' => $stasiunId]);
        $stationRow = $stCheck->fetch();
        if (!is_array($stationRow)) {
            ck_api_json_response(['ok' => false, 'error' => 'Stasiun yang dipilih tidak ditemukan di database.'], 422);
        }

        if ($userRole === 'MITRA' && (int) $stationRow['mitra_id'] !== (int) $userMitraId) {
            ck_api_json_response([
                'ok'    => false,
                'error' => 'Anda hanya dapat melaporkan tiket gangguan untuk stasiun milik akun mitra Anda.',
            ], 403);
        }

        $upload = ck_handle_image_upload('lampiran_foto', 'inc');
        if (!$upload['ok']) {
            ck_api_json_response([
                'ok'     => false,
                'error'  => (string) $upload['error'],
                'errors' => ['lampiran_foto' => (string) $upload['error']],
            ], 422);
        }

        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
        $pelaporPersonel = $userPersonelId;
        $pelaporMitra = ($pelaporPersonel === null) ? $userMitraId : null;

        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare(
                "INSERT INTO gangguan
                    (stasiun_id, pelapor_id, pelapor_mitra_id, kategori_gangguan, judul, deskripsi, prioritas, status_penanganan, lampiran_foto, waktu_lapor)
                 VALUES
                    (:sid, :pid, :mid, :kat, :judul, :desk, :prio, 'MENUNGGU', :foto, :waktu)"
            );
            $ins->execute([
                ':sid'   => $stasiunId,
                ':pid'   => $pelaporPersonel,
                ':mid'   => $pelaporMitra,
                ':kat'   => $kategori,
                ':judul' => $judul,
                ':desk'  => $deskripsi,
                ':prio'  => $prioritas,
                ':foto'  => $upload['path'],
                ':waktu' => $now,
            ]);

            $newId = (int) $pdo->lastInsertId();
            $kodeTiket = sprintf('TKT-%03d', $newId);

            $updCode = $pdo->prepare('UPDATE gangguan SET kode_tiket = :kode WHERE gangguan_id = :gid');
            $updCode->execute([':kode' => $kodeTiket, ':gid' => $newId]);

            ck_record_activity(
                $pdo,
                $authUser,
                $stasiunId,
                'LAPOR_GANGGUAN',
                sprintf(
                    'Membuat tiket %s [%s - %s] pada %s: %s',
                    $kodeTiket,
                    $kategori,
                    $prioritas,
                    (string) $stationRow['nama_stasiun'],
                    $judul
                )
            );

            $pdo->commit();
        } catch (Throwable $txErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($upload['path'] !== null) {
                @unlink(dirname(__DIR__) . '/' . $upload['path']);
            }
            throw $txErr;
        }

        $created = ck_fetch_ticket_by_id($pdo, $newId, $authUser);
        ck_api_json_response([
            'ok'      => true,
            'message' => 'Tiket gangguan ' . $kodeTiket . ' berhasil dibuat.',
            'ticket'  => $created,
        ], 201);
    }

    // =========================================================================
    // ACTION 2: EDIT TIKET GANGGUAN
    // =========================================================================
    if ($action === 'edit') {
        if ($userRole === 'TEKNISI') {
            ck_api_json_response([
                'ok'    => false,
                'error' => 'Teknisi tidak diizinkan mengubah informasi dasar laporan atau identitas pelapor. Gunakan menu Update Penanganan.',
            ], 403);
        }

        $gangguanId = isset($input['gangguan_id']) ? (int) $input['gangguan_id'] : 0;
        if ($gangguanId <= 0) {
            ck_api_json_response(['ok' => false, 'error' => 'ID tiket tidak valid.'], 422);
        }

        $existing = ck_fetch_ticket_by_id($pdo, $gangguanId, $authUser);
        if ($existing === null) {
            ck_api_json_response(['ok' => false, 'error' => 'Tiket gangguan tidak ditemukan.'], 404);
        }

        if ($userRole === 'PETUGAS_LOKASI') {
            if ((int) ($existing['pelapor_id'] ?? 0) !== (int) $userPersonelId) {
                ck_api_json_response(['ok' => false, 'error' => 'Petugas hanya dapat mengubah tiket yang dilaporkannya sendiri.'], 403);
            }
            if ($existing['status_penanganan'] !== 'MENUNGGU') {
                ck_api_json_response(['ok' => false, 'error' => 'Laporan yang sudah ditugaskan atau diproses tidak dapat diubah lagi oleh pelapor.'], 422);
            }
        } elseif ($userRole === 'MITRA') {
            if ((int) $existing['stasiun_mitra_id'] !== (int) $userMitraId) {
                ck_api_json_response(['ok' => false, 'error' => 'Anda tidak berwenang mengubah tiket milik mitra lain.'], 403);
            }
            if ($existing['status_penanganan'] !== 'MENUNGGU') {
                ck_api_json_response(['ok' => false, 'error' => 'Laporan yang sudah ditugaskan atau diproses tidak dapat diubah lagi oleh mitra.'], 422);
            }
        } elseif ($userRole === 'OPERATOR_PUSAT') {
            if (in_array($existing['status_penanganan'], ['SELESAI', 'DIBATALKAN'], true)) {
                ck_api_json_response(['ok' => false, 'error' => 'Tiket yang sudah selesai atau dibatalkan bersifat arsip dan tidak dapat diubah.'], 422);
            }
        }

        $stasiunId = isset($input['stasiun_id']) ? (int) $input['stasiun_id'] : (int) $existing['stasiun_id'];
        $kategori = trim((string) ($input['kategori_gangguan'] ?? $existing['kategori_gangguan']));
        $judul = trim((string) ($input['judul'] ?? ''));
        $deskripsi = trim((string) ($input['deskripsi'] ?? ''));
        $prioritas = strtoupper(trim((string) ($input['prioritas'] ?? '')));

        $fieldErrors = [];
        if ($stasiunId <= 0) {
            $fieldErrors['stasiun_id'] = 'Pilih stasiun terdampak.';
        }
        if (!in_array($kategori, CK_TICKET_CATEGORIES, true)) {
            $fieldErrors['kategori_gangguan'] = 'Kategori gangguan tidak valid.';
        }
        if (mb_strlen($judul) < 5 || mb_strlen($judul) > 150) {
            $fieldErrors['judul'] = 'Judul gangguan wajib diisi (5–150 karakter).';
        }
        if (mb_strlen($deskripsi) < 10 || mb_strlen($deskripsi) > 3000) {
            $fieldErrors['deskripsi'] = 'Deskripsi gangguan minimal 10 karakter.';
        }
        if (!in_array($prioritas, CK_TICKET_PRIORITIES, true)) {
            $fieldErrors['prioritas'] = 'Prioritas tidak valid.';
        }
        if (!empty($fieldErrors)) {
            ck_api_json_response(['ok' => false, 'error' => (string) reset($fieldErrors), 'errors' => $fieldErrors], 422);
        }

        $stCheck = $pdo->prepare('SELECT stasiun_id, mitra_id, nama_stasiun FROM stasiun WHERE stasiun_id = :sid LIMIT 1');
        $stCheck->execute([':sid' => $stasiunId]);
        $stationRow = $stCheck->fetch();
        if (!is_array($stationRow)) {
            ck_api_json_response(['ok' => false, 'error' => 'Stasiun tidak ditemukan.'], 422);
        }
        if ($userRole === 'MITRA' && (int) $stationRow['mitra_id'] !== (int) $userMitraId) {
            ck_api_json_response(['ok' => false, 'error' => 'Stasiun bukan milik akun mitra Anda.'], 403);
        }

        $upload = ck_handle_image_upload('lampiran_foto', 'inc');
        if (!$upload['ok']) {
            ck_api_json_response(['ok' => false, 'error' => (string) $upload['error'], 'errors' => ['lampiran_foto' => (string) $upload['error']]], 422);
        }

        $nextFoto = $upload['path'] !== null ? $upload['path'] : $existing['lampiran_foto'];

        // Operator can optionally update assignment directly from edit form if provided
        $nextTeknisiId = $existing['teknisi_id'];
        $nextCatatanTugas = $existing['catatan_penugasan'];
        $nextStatus = $existing['status_penanganan'];
        $nextWaktuTugas = $existing['waktu_penugasan'];

        if ($userRole === 'OPERATOR_PUSAT' && array_key_exists('teknisi_id', $input)) {
            $reqTekId = (int) $input['teknisi_id'];
            if ($reqTekId > 0) {
                $tekCheck = $pdo->prepare("SELECT personel_id FROM personel WHERE personel_id = :tid AND peran = 'TEKNISI' AND status_aktif = 1 LIMIT 1");
                $tekCheck->execute([':tid' => $reqTekId]);
                if (!$tekCheck->fetchColumn()) {
                    ck_api_json_response(['ok' => false, 'error' => 'Teknisi yang dipilih tidak aktif atau tidak valid.'], 422);
                }
                $nextTeknisiId = $reqTekId;
                if ($nextStatus === 'MENUNGGU') {
                    $nextStatus = 'DITUGASKAN';
                    $nextWaktuTugas = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
                }
            }
            if (isset($input['catatan_penugasan'])) {
                $nextCatatanTugas = trim((string) $input['catatan_penugasan']);
            }
        }

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare(
                'UPDATE gangguan
                 SET stasiun_id = :sid,
                     kategori_gangguan = :kat,
                     judul = :judul,
                     deskripsi = :desk,
                     prioritas = :prio,
                     lampiran_foto = :foto,
                     teknisi_id = :tid,
                     catatan_penugasan = :ctugas,
                     status_penanganan = :st,
                     waktu_penugasan = :wtugas
                 WHERE gangguan_id = :gid'
            );
            $upd->execute([
                ':sid'    => $stasiunId,
                ':kat'    => $kategori,
                ':judul'  => $judul,
                ':desk'   => $deskripsi,
                ':prio'   => $prioritas,
                ':foto'   => $nextFoto,
                ':tid'    => $nextTeknisiId,
                ':ctugas' => $nextCatatanTugas !== '' ? $nextCatatanTugas : null,
                ':st'     => $nextStatus,
                ':wtugas' => $nextWaktuTugas,
                ':gid'    => $gangguanId,
            ]);

            ck_record_activity(
                $pdo,
                $authUser,
                $stasiunId,
                'UBAH_TIKET_GANGGUAN',
                sprintf('Memperbarui informasi tiket %s (%s) — Prioritas: %s.', $existing['kode_tiket'], $judul, $prioritas)
            );

            $pdo->commit();
        } catch (Throwable $txErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $txErr;
        }

        $updated = ck_fetch_ticket_by_id($pdo, $gangguanId, $authUser);
        ck_api_json_response([
            'ok'      => true,
            'message' => 'Perubahan tiket ' . $existing['kode_tiket'] . ' berhasil disimpan.',
            'ticket'  => $updated,
        ]);
    }

    // =========================================================================
    // ACTION 3: PENUGASAN TEKNISI (OPERATOR_PUSAT ONLY)
    // =========================================================================
    if ($action === 'assign') {
        if ($userRole !== 'OPERATOR_PUSAT') {
            ck_api_json_response([
                'ok'    => false,
                'error' => 'Hanya Operator Pusat yang berwenang menugaskan teknisi.',
            ], 403);
        }

        $gangguanId = isset($input['gangguan_id']) ? (int) $input['gangguan_id'] : 0;
        $teknisiId = isset($input['teknisi_id']) ? (int) $input['teknisi_id'] : 0;
        $catatan = trim((string) ($input['catatan_penugasan'] ?? ''));

        if ($gangguanId <= 0 || $teknisiId <= 0) {
            ck_api_json_response([
                'ok'     => false,
                'error'  => 'Pilih tiket dan teknisi aktif yang akan ditugaskan.',
                'errors' => ['teknisi_id' => 'Pilih teknisi aktif dari daftar.'],
            ], 422);
        }

        $existing = ck_fetch_ticket_by_id($pdo, $gangguanId, $authUser);
        if ($existing === null) {
            ck_api_json_response(['ok' => false, 'error' => 'Tiket gangguan tidak ditemukan.'], 404);
        }

        if (in_array($existing['status_penanganan'], ['SELESAI', 'DIBATALKAN'], true)) {
            ck_api_json_response([
                'ok'    => false,
                'error' => 'Tiket yang sudah selesai atau dibatalkan tidak dapat ditugaskan ulang.',
            ], 422);
        }

        $tekStmt = $pdo->prepare("SELECT personel_id, nama_personel FROM personel WHERE personel_id = :tid AND peran = 'TEKNISI' AND status_aktif = 1 LIMIT 1");
        $tekStmt->execute([':tid' => $teknisiId]);
        $tekRow = $tekStmt->fetch();
        if (!is_array($tekRow)) {
            ck_api_json_response(['ok' => false, 'error' => 'Teknisi tidak ditemukan atau berstatus nonaktif.'], 422);
        }

        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
        $nextStatus = $existing['status_penanganan'] === 'DIPROSES' ? 'DITUGASKAN' : 'DITUGASKAN';

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare(
                'UPDATE gangguan
                 SET teknisi_id = :tid,
                     catatan_penugasan = :catatan,
                     status_penanganan = :st,
                     waktu_penugasan = :wtugas
                 WHERE gangguan_id = :gid'
            );
            $upd->execute([
                ':tid'     => $teknisiId,
                ':catatan' => $catatan !== '' ? $catatan : null,
                ':st'      => $nextStatus,
                ':wtugas'  => $now,
                ':gid'     => $gangguanId,
            ]);

            $detailLog = sprintf(
                'Menugaskan %s pada tiket %s (%s).%s',
                (string) $tekRow['nama_personel'],
                $existing['kode_tiket'],
                $existing['nama_stasiun'],
                $catatan !== '' ? ' Catatan: ' . $catatan : ''
            );
            ck_record_activity($pdo, $authUser, (int) $existing['stasiun_id'], 'PENUGASAN_TEKNISI', $detailLog);

            $pdo->commit();
        } catch (Throwable $txErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $txErr;
        }

        $updated = ck_fetch_ticket_by_id($pdo, $gangguanId, $authUser);
        ck_api_json_response([
            'ok'      => true,
            'message' => sprintf('Teknisi %s berhasil ditugaskan pada %s.', (string) $tekRow['nama_personel'], $existing['kode_tiket']),
            'ticket'  => $updated,
        ]);
    }

    // =========================================================================
    // ACTION 4: UPDATE PENANGANAN TEKNISI & WORKFLOW STATUS
    // =========================================================================
    if ($action === 'progress' || $action === 'cancel') {
        $gangguanId = isset($input['gangguan_id']) ? (int) $input['gangguan_id'] : 0;
        if ($gangguanId <= 0) {
            ck_api_json_response(['ok' => false, 'error' => 'ID tiket tidak valid.'], 422);
        }

        $existing = ck_fetch_ticket_by_id($pdo, $gangguanId, $authUser);
        if ($existing === null) {
            ck_api_json_response(['ok' => false, 'error' => 'Tiket gangguan tidak ditemukan.'], 404);
        }

        $currentStatus = $existing['status_penanganan'];
        $targetStatus = $action === 'cancel'
            ? 'DIBATALKAN'
            : strtoupper(trim((string) ($input['status_penanganan'] ?? '')));

        if (in_array($currentStatus, ['SELESAI', 'DIBATALKAN'], true)) {
            ck_api_json_response([
                'ok'    => false,
                'error' => 'Tiket berstatus ' . $currentStatus . ' sudah ditutup dan tidak dapat diubah kembali.',
            ], 422);
        }

        // Otorisasi per peran
        if ($action === 'cancel') {
            if (!$existing['can_cancel']) {
                ck_api_json_response(['ok' => false, 'error' => 'Anda tidak memiliki izin membatalkan tiket ini.'], 403);
            }
        } else {
            if ($userRole === 'TEKNISI') {
                if ((int) ($existing['teknisi_id'] ?? 0) !== (int) $userPersonelId) {
                    ck_api_json_response([
                        'ok'    => false,
                        'error' => 'Anda hanya dapat memperbarui penanganan tiket yang ditugaskan kepada Anda.',
                    ], 403);
                }
            } elseif ($userRole !== 'OPERATOR_PUSAT') {
                ck_api_json_response(['ok' => false, 'error' => 'Peran Anda tidak diizinkan memperbarui progres teknis.'], 403);
            }

            $allowedNext = ck_allowed_progress_transitions($currentStatus, $userRole);
            if (!in_array($targetStatus, $allowedNext, true)) {
                ck_api_json_response([
                    'ok'    => false,
                    'error' => sprintf(
                        'Transisi status dari %s ke %s tidak diizinkan oleh alur kerja operasional (MENUNGGU -> DITUGASKAN -> DIPROSES -> SELESAI).',
                        $currentStatus,
                        $targetStatus !== '' ? $targetStatus : '(kosong)'
                    ),
                ], 422);
            }
        }

        $catatanPemeriksaan = trim((string) ($input['catatan_pemeriksaan'] ?? $existing['catatan_pemeriksaan']));
        $tindakanPerbaikan = trim((string) ($input['tindakan_perbaikan'] ?? $existing['tindakan_perbaikan']));

        if ($targetStatus === 'SELESAI' && mb_strlen($tindakanPerbaikan) < 5) {
            ck_api_json_response([
                'ok'     => false,
                'error'  => 'Tindakan perbaikan wajib diisi sebelum menyelesaikan tiket.',
                'errors' => ['tindakan_perbaikan' => 'Jelaskan tindakan perbaikan yang telah dilakukan (minimal 5 karakter).'],
            ], 422);
        }

        if (in_array($targetStatus, ['MENUNGGU', 'DIBATALKAN'], true) && mb_strlen($catatanPemeriksaan) < 5) {
            ck_api_json_response([
                'ok'     => false,
                'error'  => 'Catatan alasan pengembalian atau pembatalan tiket wajib diisi (minimal 5 karakter).',
                'errors' => ['catatan_pemeriksaan' => 'Tuliskan alasan pengembalian atau pembatalan tiket.'],
            ], 422);
        }

        $upload = ck_handle_image_upload('lampiran_perbaikan', 'fix');
        if (!$upload['ok']) {
            ck_api_json_response([
                'ok'     => false,
                'error'  => (string) $upload['error'],
                'errors' => ['lampiran_perbaikan' => (string) $upload['error']],
            ], 422);
        }

        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
        $nextWaktuMulai = $existing['waktu_mulai_tangani'];
        $nextWaktuSelesai = $existing['waktu_selesai'];
        $nextTeknisiId = $existing['teknisi_id'];
        $nextLampiranFix = $upload['path'] !== null ? $upload['path'] : $existing['lampiran_perbaikan'];

        if ($targetStatus === 'DIPROSES' && $nextWaktuMulai === null) {
            $nextWaktuMulai = $now;
        }
        if ($targetStatus === 'SELESAI') {
            if ($nextWaktuMulai === null) {
                $nextWaktuMulai = $now;
            }
            $nextWaktuSelesai = $now;
        }
        if ($targetStatus === 'MENUNGGU') {
            $nextTeknisiId = null;
        }

        $auditType = match ($targetStatus) {
            'DIPROSES'   => $currentStatus === 'DIPROSES' ? 'UPDATE_PENANGANAN' : 'MULAI_PENANGANAN',
            'SELESAI'    => 'SELESAIKAN_GANGGUAN',
            'MENUNGGU'   => 'KEMBALIKAN_TIKET',
            'DIBATALKAN' => 'BATALKAN_TIKET',
            default      => 'UPDATE_PENANGANAN',
        };

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare(
                'UPDATE gangguan
                 SET status_penanganan = :st,
                     teknisi_id = :tid,
                     waktu_mulai_tangani = :wmulai,
                     waktu_selesai = :wselesai,
                     catatan_pemeriksaan = :cpemeriksaan,
                     tindakan_perbaikan = :tperbaikan,
                     lampiran_perbaikan = :lfix
                 WHERE gangguan_id = :gid'
            );
            $upd->execute([
                ':st'           => $targetStatus,
                ':tid'          => $nextTeknisiId,
                ':wmulai'       => $nextWaktuMulai,
                ':wselesai'     => $nextWaktuSelesai,
                ':cpemeriksaan' => $catatanPemeriksaan !== '' ? $catatanPemeriksaan : null,
                ':tperbaikan'   => $tindakanPerbaikan !== '' ? $tindakanPerbaikan : null,
                ':lfix'         => $nextLampiranFix,
                ':gid'          => $gangguanId,
            ]);

            $noteSummary = $targetStatus === 'SELESAI' ? $tindakanPerbaikan : $catatanPemeriksaan;
            ck_record_activity(
                $pdo,
                $authUser,
                (int) $existing['stasiun_id'],
                $auditType,
                sprintf(
                    'Tiket %s (%s) diperbarui ke status %s.%s',
                    $existing['kode_tiket'],
                    $existing['nama_stasiun'],
                    $targetStatus,
                    $noteSummary !== '' ? ' Catatan: ' . $noteSummary : ''
                )
            );

            $pdo->commit();
        } catch (Throwable $txErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($upload['path'] !== null) {
                @unlink(dirname(__DIR__) . '/' . $upload['path']);
            }
            throw $txErr;
        }

        $updated = ck_fetch_ticket_by_id($pdo, $gangguanId, $authUser);
        ck_api_json_response([
            'ok'      => true,
            'message' => sprintf('Status tiket %s berhasil diperbarui menjadi %s.', $existing['kode_tiket'], $targetStatus),
            'ticket'  => $updated,
        ]);
    }

    // =========================================================================
    // ACTION 5: CLEANUP KHUSUS DATA PENGUJIAN OTOMATIS ([TEST-FORM])
    // =========================================================================
    if ($action === 'delete_test') {
        if ($userRole !== 'OPERATOR_PUSAT') {
            ck_api_json_response(['ok' => false, 'error' => 'Akses ditolak.'], 403);
        }
        $gangguanId = isset($input['gangguan_id']) ? (int) $input['gangguan_id'] : 0;
        $chk = $pdo->prepare('SELECT gangguan_id, judul, kode_tiket FROM gangguan WHERE gangguan_id = :gid LIMIT 1');
        $chk->execute([':gid' => $gangguanId]);
        $row = $chk->fetch();
        if (is_array($row) && strpos((string) $row['judul'], '[TEST-FORM]') === 0) {
            $kode = (string) ($row['kode_tiket'] ?? '');
            $pdo->prepare('DELETE FROM gangguan WHERE gangguan_id = :gid')->execute([':gid' => $gangguanId]);
            if ($kode !== '') {
                $pdo->prepare('DELETE FROM riwayat_aktivitas WHERE detail_aktivitas LIKE :k')->execute([':k' => '%' . $kode . '%']);
            }
        }
        ck_api_json_response(['ok' => true]);
    }

    ck_api_json_response(['ok' => false, 'error' => 'Aksi tiket tidak dikenali.'], 422);
} catch (Throwable $e) {
    error_log('[ChargeKita Tickets API] Error: ' . $e->getMessage());
    ck_api_json_response([
        'ok'    => false,
        'error' => 'Permintaan tiket gangguan tidak dapat diproses saat ini.',
    ], 500);
}
