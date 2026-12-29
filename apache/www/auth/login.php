<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

start_secure_session();
send_no_cache_headers();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ../login.php', true, 302);
    exit;
}

$submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
$rawEmail = isset($_POST['email']) && is_string($_POST['email'])
    ? $_POST['email']
    : (isset($_POST['identifier']) && is_string($_POST['identifier']) ? $_POST['identifier'] : '');
$rawPassword = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

$trimmedEmail = mb_substr(trim($rawEmail), 0, 120, 'UTF-8');

if (!verify_csrf_token($submittedToken)) {
    $_SESSION['auth_flash_error'] = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan ulangi.';
    $_SESSION['auth_old_email'] = $trimmedEmail;
    header('Location: ../login.php', true, 302);
    exit;
}

$conn = chargekita_get_db_connection();
if (!$conn['connected'] || !$conn['pdo'] instanceof PDO) {
    $_SESSION['auth_flash_error'] = 'Layanan autentikasi sedang tidak tersedia. Silakan coba beberapa saat lagi.';
    $_SESSION['auth_old_email'] = $trimmedEmail;
    header('Location: ../login.php', true, 302);
    exit;
}

$authResult = authenticate_account($conn['pdo'], $trimmedEmail, $rawPassword);
if (!$authResult['ok']) {
    $_SESSION['auth_flash_error'] = (string) ($authResult['error'] ?? 'Email atau kata sandi tidak valid.');
    $_SESSION['auth_old_email'] = $trimmedEmail;
    header('Location: ../login.php', true, 302);
    exit;
}

login_user_session($authResult['user']);

$target = role_home_url((string) $authResult['user']['role']);
header('Location: ../' . $target, true, 302);
exit;
