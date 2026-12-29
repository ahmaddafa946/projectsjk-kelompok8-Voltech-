<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

const CHARGEKITA_SESSION_NAME = 'CHARGEKITA_SESSID';
const CHARGEKITA_SESSION_TIMEOUT = 1800;
const CHARGEKITA_DUMMY_BCRYPT = '$2y$10$pe/goelHa8obc5T4.mKf9u8mLwfpEXQAEGDOzvUDUO3MLLVeWgEda';

function chargekita_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    return false;
}

function start_secure_session(int $idleTimeout = CHARGEKITA_SESSION_TIMEOUT): void
{
    if (session_status() === PHP_SESSION_NONE) {
        if (!headers_sent()) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.cookie_httponly', '1');
            ini_set('session.use_trans_sid', '0');

            session_name(CHARGEKITA_SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => chargekita_is_https(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        } elseif (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
    }

    if (isset($_SESSION['auth_user'], $_SESSION['last_activity'])) {
        $last = (int) $_SESSION['last_activity'];
        if ($idleTimeout > 0 && (time() - $last) > $idleTimeout) {
            logout_user_session();
            start_secure_session($idleTimeout);
            $_SESSION['auth_flash_error'] = 'Sesi Anda telah berakhir karena tidak aktif. Silakan masuk kembali.';
            return;
        }
    }

    if (isset($_SESSION['auth_user'])) {
        $_SESSION['last_activity'] = time();
    }
}

function send_no_cache_headers(): void
{
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) !== 64) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    start_secure_session();
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function role_home_url(string $role): string
{
    return match ($role) {
        'OPERATOR_PUSAT' => 'dashboard-operator.php',
        'PETUGAS_LOKASI' => 'dashboard-petugas.php',
        'TEKNISI'        => 'manajemen-teknisi.php',
        'MITRA'          => 'dashboard-mitra.php',
        default          => 'index.php',
    };
}

function role_display_label(string $role): string
{
    return match ($role) {
        'OPERATOR_PUSAT' => 'Operator Pusat',
        'PETUGAS_LOKASI' => 'Petugas Lokasi',
        'TEKNISI'        => 'Teknisi Lapangan',
        'MITRA'          => 'Mitra Lokasi',
        default          => 'Pengguna',
    };
}

function authenticate_account(PDO $pdo, string $email, string $password): array
{
    $genericError = 'Email atau kata sandi tidak valid. Silakan periksa kembali.';
    $normalizedEmail = strtolower(trim($email));

    if ($normalizedEmail === '' || $password === '') {
        return [
            'ok'    => false,
            'error' => 'Email dan kata sandi wajib diisi.',
        ];
    }

    if (strlen($normalizedEmail) > 120 || strlen($password) > 255 || filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) === false) {
        password_verify($password, CHARGEKITA_DUMMY_BCRYPT);
        return [
            'ok'    => false,
            'error' => $genericError,
        ];
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT
                a.akun_id,
                a.email,
                a.password_hash,
                a.personel_id,
                a.mitra_id,
                a.status_aktif AS akun_aktif,
                a.is_demo,
                p.nama_personel,
                p.peran AS personel_peran,
                p.status_aktif AS personel_aktif,
                m.nama_mitra
             FROM akun a
             LEFT JOIN personel p ON p.personel_id = a.personel_id
             LEFT JOIN mitra_lokasi m ON m.mitra_id = a.mitra_id
             WHERE LOWER(a.email) = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $normalizedEmail]);
        $row = $stmt->fetch();
    } catch (PDOException $e) {
        error_log('[ChargeKita Auth] Login query error: ' . $e->getMessage());
        return [
            'ok'    => false,
            'error' => 'Layanan autentikasi sedang tidak tersedia. Silakan coba lagi.',
        ];
    }

    if (!is_array($row)) {
        password_verify($password, CHARGEKITA_DUMMY_BCRYPT);
        return [
            'ok'    => false,
            'error' => $genericError,
        ];
    }

    $hashToCheck = is_string($row['password_hash'] ?? null) ? $row['password_hash'] : CHARGEKITA_DUMMY_BCRYPT;
    $passwordValid = password_verify($password, $hashToCheck);

    if (!$passwordValid || (int) ($row['akun_aktif'] ?? 0) !== 1) {
        return [
            'ok'    => false,
            'error' => $genericError,
        ];
    }

    $hasPersonel = $row['personel_id'] !== null;
    $hasMitra = $row['mitra_id'] !== null;

    if (($hasPersonel && $hasMitra) || (!$hasPersonel && !$hasMitra)) {
        return [
            'ok'    => false,
            'error' => $genericError,
        ];
    }

    if ($hasPersonel) {
        $role = (string) ($row['personel_peran'] ?? '');
        if ((int) ($row['personel_aktif'] ?? 0) !== 1 || !in_array($role, ['OPERATOR_PUSAT', 'PETUGAS_LOKASI', 'TEKNISI'], true)) {
            return [
                'ok'    => false,
                'error' => $genericError,
            ];
        }
        $displayName = trim((string) ($row['nama_personel'] ?? 'Personel ChargeKita'));
    } else {
        if ($row['nama_mitra'] === null) {
            return [
                'ok'    => false,
                'error' => $genericError,
            ];
        }
        $role = 'MITRA';
        $displayName = trim((string) $row['nama_mitra']);
    }

    return [
        'ok'   => true,
        'user' => [
            'akun_id'     => (int) $row['akun_id'],
            'email'       => (string) $row['email'],
            'nama'        => $displayName,
            'role'        => $role,
            'personel_id' => $hasPersonel ? (int) $row['personel_id'] : null,
            'mitra_id'    => $hasMitra ? (int) $row['mitra_id'] : null,
            'is_demo'     => (int) ($row['is_demo'] ?? 0) === 1,
        ],
    ];
}

function login_user_session(array $user): void
{
    start_secure_session();
    if (!headers_sent() && session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $_SESSION['auth_user'] = [
        'akun_id'     => (int) $user['akun_id'],
        'email'       => (string) $user['email'],
        'nama'        => (string) $user['nama'],
        'role'        => (string) $user['role'],
        'personel_id' => isset($user['personel_id']) && $user['personel_id'] !== null ? (int) $user['personel_id'] : null,
        'mitra_id'    => isset($user['mitra_id']) && $user['mitra_id'] !== null ? (int) $user['mitra_id'] : null,
        'is_demo'     => !empty($user['is_demo']),
    ];
    $_SESSION['authenticated_at'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function logout_user_session(): void
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_name(CHARGEKITA_SESSION_NAME);
        session_start();
    }

    $_SESSION = [];

    if (!headers_sent() && ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'] ?: '/',
            'domain'   => $params['domain'] ?: '',
            'secure'   => (bool) $params['secure'],
            'httponly' => true,
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function current_user(): ?array
{
    start_secure_session();
    $u = $_SESSION['auth_user'] ?? null;
    if (!is_array($u) || empty($u['akun_id']) || empty($u['role'])) {
        return null;
    }
    return $u;
}

function is_authenticated(): bool
{
    return current_user() !== null;
}

function chargekita_sync_session_account(): ?array
{
    $user = current_user();
    if ($user === null) {
        return null;
    }

    $conn = chargekita_get_db_connection();
    if (!$conn['connected'] || !$conn['pdo'] instanceof PDO) {
        logout_user_session();
        return null;
    }

    try {
        $stmt = $conn['pdo']->prepare(
            'SELECT
                a.akun_id,
                a.email,
                a.personel_id,
                a.mitra_id,
                a.status_aktif AS akun_aktif,
                a.is_demo,
                p.nama_personel,
                p.peran AS personel_peran,
                p.status_aktif AS personel_aktif,
                m.nama_mitra
             FROM akun a
             LEFT JOIN personel p ON p.personel_id = a.personel_id
             LEFT JOIN mitra_lokasi m ON m.mitra_id = a.mitra_id
             WHERE a.akun_id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => (int) $user['akun_id']]);
        $row = $stmt->fetch();
    } catch (PDOException $e) {
        error_log('[ChargeKita Auth] Session sync failed: ' . $e->getMessage());
        logout_user_session();
        return null;
    }

    if (!is_array($row) || (int) ($row['akun_aktif'] ?? 0) !== 1) {
        logout_user_session();
        return null;
    }

    $hasPersonel = $row['personel_id'] !== null;
    $hasMitra = $row['mitra_id'] !== null;
    if (($hasPersonel && $hasMitra) || (!$hasPersonel && !$hasMitra)) {
        logout_user_session();
        return null;
    }

    if ($hasPersonel) {
        $role = (string) ($row['personel_peran'] ?? '');
        if ((int) ($row['personel_aktif'] ?? 0) !== 1 || !in_array($role, ['OPERATOR_PUSAT', 'PETUGAS_LOKASI', 'TEKNISI'], true)) {
            logout_user_session();
            return null;
        }
        $nama = trim((string) ($row['nama_personel'] ?? 'Personel ChargeKita'));
    } else {
        if ($row['nama_mitra'] === null) {
            logout_user_session();
            return null;
        }
        $role = 'MITRA';
        $nama = trim((string) $row['nama_mitra']);
    }

    $fresh = [
        'akun_id'     => (int) $row['akun_id'],
        'email'       => (string) $row['email'],
        'nama'        => $nama,
        'role'        => $role,
        'personel_id' => $hasPersonel ? (int) $row['personel_id'] : null,
        'mitra_id'    => $hasMitra ? (int) $row['mitra_id'] : null,
        'is_demo'     => (int) ($row['is_demo'] ?? 0) === 1,
    ];

    $_SESSION['auth_user'] = $fresh;
    return $fresh;
}

function chargekita_relative_prefix(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if (preg_match('#(?:^|/)(?:auth|api)/[^/]+$#', $script)) {
        return '../';
    }
    return '';
}

function chargekita_wants_json(): bool
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if (strpos($script, '/api/') !== false) {
        return true;
    }
    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    return strpos($accept, 'application/json') !== false;
}

function render_forbidden_page(array $user): never
{
    http_response_code(403);
    $prefix = chargekita_relative_prefix();
    $homeHref = $prefix . role_home_url((string) $user['role']);
    $logoutHref = $prefix . 'auth/logout.php';
    $roleLabel = e(role_display_label((string) $user['role']));
    $userName = e((string) ($user['nama'] ?? $user['email']));

    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>403 Akses Ditolak — ChargeKita</title>';
    echo '<style>';
    echo 'body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:#F7F8F6;color:#111312;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;}';
    echo '.card{max-width:460px;width:100%;background:#FFFFFF;border:1px solid #E3E7E0;border-radius:20px;padding:32px;box-shadow:0 12px 30px rgba(17,19,18,0.06);}';
    echo '.badge{display:inline-block;padding:4px 10px;border-radius:999px;background:#FEE2E2;color:#991B1B;font-size:12px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;}';
    echo 'h1{margin:14px 0 8px;font-size:24px;line-height:1.25;}';
    echo 'p{margin:0 0 18px;color:#4D5550;font-size:14.5px;line-height:1.6;}';
    echo '.meta{padding:12px 14px;border-radius:12px;background:#EFF2EC;font-size:13px;color:#111312;margin-bottom:22px;}';
    echo '.actions{display:flex;gap:10px;flex-wrap:wrap;}';
    echo '.btn{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:0 18px;border-radius:999px;text-decoration:none;font-size:13.5px;font-weight:600;}';
    echo '.btn-primary{background:#A3E635;color:#111312;}';
    echo '.btn-ghost{background:#FFFFFF;color:#111312;border:1px solid #D5DDD0;}';
    echo '</style></head><body><main class="card">';
    echo '<span class="badge">HTTP 403 &middot; Akses Ditolak</span>';
    echo '<h1>Anda tidak memiliki izin ke halaman ini</h1>';
    echo '<p>Halaman yang Anda minta dibatasi untuk peran operasional lain sesuai kebijakan Role-Based Access Control ChargeKita.</p>';
    echo '<div class="meta">Masuk sebagai <strong>' . $userName . '</strong> (' . $roleLabel . ')</div>';
    echo '<div class="actions">';
    echo '<a class="btn btn-primary" href="' . e($homeHref) . '">Kembali ke Ruang Kerja</a>';
    echo '<a class="btn btn-ghost" href="' . e($logoutHref) . '">Keluar Akun</a>';
    echo '</div></main></body></html>';
    exit;
}

function require_auth(): array
{
    start_secure_session();
    send_no_cache_headers();

    $user = chargekita_sync_session_account();
    if ($user !== null) {
        return $user;
    }

    if (chargekita_wants_json()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'    => false,
            'error' => 'Autentikasi diperlukan untuk mengakses layanan ini.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $prefix = chargekita_relative_prefix();
    header('Location: ' . $prefix . 'login.php', true, 302);
    exit;
}

function require_role(array $allowedRoles): array
{
    $user = require_auth();
    if (in_array($user['role'], $allowedRoles, true)) {
        return $user;
    }

    if (chargekita_wants_json()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'    => false,
            'error' => 'Peran akun Anda tidak diizinkan mengakses sumber daya ini.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    render_forbidden_page($user);
}

function require_guest(): void
{
    start_secure_session();
    send_no_cache_headers();

    $user = chargekita_sync_session_account();
    if ($user !== null) {
        $prefix = chargekita_relative_prefix();
        header('Location: ' . $prefix . role_home_url((string) $user['role']), true, 302);
        exit;
    }
}

function require_mitra_ownership(?int $requestedMitraId = null): array
{
    $user = require_role(['MITRA']);
    $ownMitraId = (int) ($user['mitra_id'] ?? 0);

    if ($ownMitraId <= 0 || ($requestedMitraId !== null && $requestedMitraId !== $ownMitraId)) {
        if (chargekita_wants_json()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'    => false,
                'error' => 'Akses data mitra lain ditolak.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        render_forbidden_page($user);
    }

    return $user;
}
