<?php
declare(strict_types=1);

/**
 * ChargeKita — Server-Side Session & Role-Based Access Control (RBAC)
 * untuk modul Riwayat & Laporan.
 *
 * Menggunakan nilai peran resmi sesuai schema `personel.peran`:
 * - OPERATOR_PUSAT  (Operator Pusat)
 * - PETUGAS_LOKASI  (Mitra Lokasi)
 * - TEKNISI         (Teknisi Lapangan)
 */

const CK_ROLE_OPERATOR = 'OPERATOR_PUSAT';
const CK_ROLE_MITRA    = 'PETUGAS_LOKASI';
const CK_ROLE_TEKNISI  = 'TEKNISI';

/**
 * Memulai sesi PHP secara aman.
 */
function ck_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Menghasilkan / mengambil token CSRF sesi.
 */
function ck_csrf_token(): string
{
    ck_start_session();
    if (empty($_SESSION['ck_csrf_token']) || !is_string($_SESSION['ck_csrf_token'])) {
        $_SESSION['ck_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['ck_csrf_token'];
}

/**
 * Memvalidasi token CSRF pada permintaan POST.
 */
function ck_verify_csrf(?string $token): bool
{
    if ($token === null || $token === '') {
        return false;
    }
    return hash_equals(ck_csrf_token(), $token);
}

/**
 * Daftar seluruh view resmi pada modul Riwayat & Laporan (whitelist).
 *
 * @return array<string, array{
 *     label: string,
 *     eyebrow: string,
 *     title: string,
 *     description: string,
 *     card_title: string,
 *     allowed_roles: list<string>
 * }>
 */
function ck_report_views(): array
{
    return [
        'transaksi' => [
            'label'         => 'Transaksi pengisian',
            'eyebrow'       => 'PUSAT OPERASI / LAPORAN',
            'title'         => 'Riwayat & laporan',
            'description'   => 'Telusuri transaksi pengisian daya dan perubahan operasional di seluruh jaringan.',
            'card_title'    => 'Arsip aktivitas',
            'allowed_roles' => [CK_ROLE_OPERATOR],
        ],
        'log_operasional' => [
            'label'         => 'Log operasional',
            'eyebrow'       => 'PUSAT OPERASI / LAPORAN',
            'title'         => 'Riwayat & laporan',
            'description'   => 'Rekaman aktivitas operasional jaringan SPKLU dan Battery Swap berdasarkan basis data.',
            'card_title'    => 'Arsip aktivitas',
            'allowed_roles' => [CK_ROLE_OPERATOR],
        ],
        'audit_teknisi' => [
            'label'         => 'Audit teknisi',
            'eyebrow'       => 'PUSAT OPERASI / AUDIT TEKNISI',
            'title'         => 'Audit teknisi',
            'description'   => 'Pemeriksaan jejak penugasan, tindakan teknis, dan penyelesaian tiket gangguan teknisi.',
            'card_title'    => 'Jejak pekerjaan teknisi',
            'allowed_roles' => [CK_ROLE_OPERATOR],
        ],
        'riwayat_mitra' => [
            'label'         => 'Riwayat mitra',
            'eyebrow'       => 'MITRA LOKASI / LAPORAN',
            'title'         => 'Riwayat mitra',
            'description'   => 'Riwayat sesi pengisian daya pada stasiun yang berada di bawah pengelolaan mitra.',
            'card_title'    => 'Arsip transaksi mitra',
            'allowed_roles' => [CK_ROLE_OPERATOR, CK_ROLE_MITRA],
        ],
        'log_mitra' => [
            'label'         => 'Log mitra',
            'eyebrow'       => 'MITRA LOKASI / LOG OPERASIONAL',
            'title'         => 'Log mitra',
            'description'   => 'Catatan aktivitas operasional dan pemeliharaan pada fasilitas lokasi mitra.',
            'card_title'    => 'Log aktivitas lokasi mitra',
            'allowed_roles' => [CK_ROLE_OPERATOR, CK_ROLE_MITRA],
        ],
        'audit_operator' => [
            'label'         => 'Audit operator',
            'eyebrow'       => 'PUSAT OPERASI / AUDIT INTERNAL',
            'title'         => 'Audit operator',
            'description'   => 'Jejak tindakan Operator Pusat yang bersifat baca-saja (append-only) pada sistem.',
            'card_title'    => 'Log audit operator pusat',
            'allowed_roles' => [CK_ROLE_OPERATOR],
        ],
        'riwayat_teknisi' => [
            'label'         => 'Riwayat teknisi',
            'eyebrow'       => 'TEKNISI / JEJAK PERBAIKAN',
            'title'         => 'Log perbaikan saya',
            'description'   => 'Verifikasi catatan penugasan dan penyelesaian tiket perbaikan yang terkait dengan akun Anda.',
            'card_title'    => 'Riwayat penugasan',
            'allowed_roles' => [CK_ROLE_OPERATOR, CK_ROLE_TEKNISI],
        ],
    ];
}

/**
 * Daftar profil peran standar untuk inisialisasi sesi saat autentikasi server-side
 * dari portal login belum terintegrasi penuh.
 *
 * @return array<string, array{
 *     personel_id: int,
 *     mitra_id: ?int,
 *     nama: string,
 *     role: string,
 *     role_label: string,
 *     default_view: string
 * }>
 */
function ck_role_profiles(): array
{
    return [
        CK_ROLE_OPERATOR => [
            'personel_id'  => 1,
            'mitra_id'     => null,
            'nama'         => 'Operator Pusat',
            'role'         => CK_ROLE_OPERATOR,
            'role_label'   => 'Operator pusat',
            'default_view' => 'transaksi',
        ],
        CK_ROLE_MITRA => [
            'personel_id'  => 0,
            'mitra_id'     => 1,
            'nama'         => 'Mitra Lokasi',
            'role'         => CK_ROLE_MITRA,
            'role_label'   => 'Mitra lokasi',
            'default_view' => 'riwayat_mitra',
        ],
        CK_ROLE_TEKNISI => [
            'personel_id'  => 2,
            'mitra_id'     => null,
            'nama'         => 'Teknisi Lapangan',
            'role'         => CK_ROLE_TEKNISI,
            'role_label'   => 'Teknisi lapangan',
            'default_view' => 'riwayat_teknisi',
        ],
    ];
}

/**
 * Mengambil konteks pengguna aktif dari sesi server-side PHP.
 * Mendukung perpindahan konteks peran pengujian melalui POST + CSRF token.
 *
 * @return array{
 *     personel_id: int,
 *     mitra_id: ?int,
 *     nama: string,
 *     role: string,
 *     role_label: string,
 *     default_view: string
 * }
 */
function ck_current_user(): array
{
    ck_start_session();
    $profiles = ck_role_profiles();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ck_switch_role'])) {
        $csrf = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;
        $requestedRole = (string) $_POST['ck_switch_role'];
        if (ck_verify_csrf($csrf) && isset($profiles[$requestedRole])) {
            $_SESSION['chargekita_user'] = $profiles[$requestedRole];
            $targetView = $profiles[$requestedRole]['default_view'];
            header('Location: riwayat-laporan.php?view=' . rawurlencode($targetView));
            exit;
        }
    }

    if (
        !isset($_SESSION['chargekita_user'])
        || !is_array($_SESSION['chargekita_user'])
        || !isset($_SESSION['chargekita_user']['role'])
        || !isset($profiles[$_SESSION['chargekita_user']['role']])
    ) {
        $_SESSION['chargekita_user'] = $profiles[CK_ROLE_OPERATOR];
    }

    return $_SESSION['chargekita_user'];
}

/**
 * Mengembalikan daftar view yang diizinkan untuk peran aktif (server-side RBAC).
 *
 * @return array<string, array<string, mixed>>
 */
function ck_allowed_views_for_role(string $role): array
{
    $allowed = [];
    foreach (ck_report_views() as $key => $meta) {
        if (in_array($role, $meta['allowed_roles'], true)) {
            $allowed[$key] = $meta;
        }
    }
    return $allowed;
}

/**
 * Memeriksa apakah peran aktif berhak mengakses view tertentu.
 */
function ck_can_access_view(string $role, string $view): bool
{
    $views = ck_report_views();
    if (!isset($views[$view])) {
        return false;
    }
    return in_array($role, $views[$view]['allowed_roles'], true);
}

/**
 * Daftar menu sidebar sesuai peran aktif.
 *
 * @return list<array{label: string, href: string, icon: string, active: bool}>
 */
function ck_sidebar_items_for_role(string $role): array
{
    if ($role === CK_ROLE_MITRA) {
        return [
            ['label' => 'Ikhtisar jaringan', 'href' => 'dashboard-mitra.html', 'icon' => 'assets/workspace/nav-dash.svg', 'active' => false],
            ['label' => 'Riwayat & laporan', 'href' => 'riwayat-laporan.php', 'icon' => 'assets/workspace/nav-report.svg', 'active' => true],
            ['label' => 'Peta publik', 'href' => 'map.html', 'icon' => 'assets/workspace/nav-map.svg', 'active' => false],
        ];
    }

    if ($role === CK_ROLE_TEKNISI) {
        return [
            ['label' => 'Manajemen stasiun', 'href' => 'manajemen-stasiun.html', 'icon' => 'assets/workspace/nav-station.svg', 'active' => false],
            ['label' => 'Tiket gangguan', 'href' => 'dashboard-operator.html#gangguan', 'icon' => 'assets/workspace/nav-ticket.svg', 'active' => false],
            ['label' => 'Riwayat & laporan', 'href' => 'riwayat-laporan.php', 'icon' => 'assets/workspace/nav-report.svg', 'active' => true],
            ['label' => 'Peta publik', 'href' => 'map.html', 'icon' => 'assets/workspace/nav-map.svg', 'active' => false],
        ];
    }

    return [
        ['label' => 'Ikhtisar jaringan', 'href' => 'dashboard-operator.html', 'icon' => 'assets/workspace/nav-dash.svg', 'active' => false],
        ['label' => 'Manajemen stasiun', 'href' => 'manajemen-stasiun.html', 'icon' => 'assets/workspace/nav-station.svg', 'active' => false],
        ['label' => 'Tiket gangguan', 'href' => 'dashboard-operator.html#gangguan', 'icon' => 'assets/workspace/nav-ticket.svg', 'active' => false],
        ['label' => 'Riwayat & laporan', 'href' => 'riwayat-laporan.php', 'icon' => 'assets/workspace/nav-report.svg', 'active' => true],
        ['label' => 'Peta publik', 'href' => 'map.html', 'icon' => 'assets/workspace/nav-map.svg', 'active' => false],
    ];
}
