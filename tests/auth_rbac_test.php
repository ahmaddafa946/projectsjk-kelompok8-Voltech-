<?php
declare(strict_types=1);

ob_start();

$failures = [];
$passed = 0;

function assert_true(bool $condition, string $label): void
{
    global $failures, $passed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failures[] = $label;
        echo "[FAIL] {$label}\n";
    }
}

function http_request(string $path, string $method = 'GET', array $postData = [], array $cookies = [], array $extraHeaders = [], string $basePrefix = '/'): array
{
    $normalizedBase = rtrim($basePrefix, '/');
    $url = 'http://127.0.0.1' . $normalizedBase . '/' . ltrim($path, '/');
    $headers = array_merge(['Host: localhost'], $extraHeaders);

    if (!empty($cookies)) {
        $pairs = [];
        foreach ($cookies as $k => $v) {
            $pairs[] = $k . '=' . $v;
        }
        $headers[] = 'Cookie: ' . implode('; ', $pairs);
    }

    $content = '';
    if ($method === 'POST') {
        $content = http_build_query($postData);
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        $headers[] = 'Content-Length: ' . strlen($content);
    }

    $ctx = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $content,
            'follow_location' => 0,
            'ignore_errors' => true,
            'timeout' => 5,
        ],
    ]);

    $body = @file_get_contents($url, false, $ctx);
    $respHeaders = $http_response_header ?? [];
    $status = 0;
    if (!empty($respHeaders[0]) && preg_match('/HTTP\/\S+\s+(\d{3})/', $respHeaders[0], $m)) {
        $status = (int) $m[1];
    }

    $setCookies = [];
    $rawSetCookies = [];
    $location = '';
    $cacheControl = '';
    foreach ($respHeaders as $h) {
        if (stripos($h, 'Set-Cookie:') === 0) {
            $raw = trim(substr($h, strlen('Set-Cookie:')));
            $rawSetCookies[] = $raw;
            $firstPart = explode(';', $raw)[0];
            if (strpos($firstPart, '=') !== false) {
                [$ckName, $ckVal] = explode('=', $firstPart, 2);
                $setCookies[trim($ckName)] = trim($ckVal);
            }
        } elseif (stripos($h, 'Location:') === 0) {
            $location = trim(substr($h, strlen('Location:')));
        } elseif (stripos($h, 'Cache-Control:') === 0) {
            $cacheControl = trim(substr($h, strlen('Cache-Control:')));
        }
    }

    return [
        'status' => $status,
        'body' => is_string($body) ? $body : '',
        'headers' => $respHeaders,
        'cookies' => $setCookies,
        'raw_cookies' => $rawSetCookies,
        'location' => $location,
        'cache_control' => $cacheControl,
    ];
}

echo "=== PHASE 1: WEB ROOT CLEANLINESS & CORE FILE EXISTENCE ===\n";
$webRoot = '/var/www/html';
$authIncludePath = $webRoot . '/includes/auth.php';
assert_true(is_file($authIncludePath), 'File includes/auth.php tersedia di web root');
assert_true(is_file($webRoot . '/index.php'), 'File index.php tersedia di web root');
assert_true(is_file($webRoot . '/login.php'), 'File login.php tersedia di web root');
assert_true(is_file($webRoot . '/auth/login.php'), 'File auth/login.php tersedia di web root');
assert_true(is_file($webRoot . '/auth/logout.php'), 'File auth/logout.php tersedia di web root');
assert_true(is_file($webRoot . '/cek-db.php'), 'File healthcheck cek-db.php tersedia di web root');
assert_true(!is_dir($webRoot . '/wp-admin') && !is_dir($webRoot . '/wp-includes') && !is_file($webRoot . '/wp-login.php'), 'Instalasi WordPress sudah dibersihkan sepenuhnya dari web root');

echo "=== PHASE 2: UNAUTHENTICATED PROTECTION & PUBLIC ENDPOINT CHECKS ===\n";
$protectedCheckPaths = [
    'dashboard-operator.php',
    'dashboard-operator.html',
    'dashboard-mitra.php',
    'dashboard-mitra.html',
    'dashboard-petugas.php',
    'manajemen-stasiun.php',
    'manajemen-stasiun.html',
    'manajemen-teknisi.php',
    'manajemen-teknisi.html',
    'riwayat-laporan.php',
    'tambah-stasiun.php',
    'edit-stasiun.php',
    'konfirmasi-hapus.php',
    'status-menu.php',
    'teknisi-status-menu.php',
    'map.php?from=operator',
    'map.php?from=reports',
];

foreach ($protectedCheckPaths as $p) {
    $res = http_request($p);
    assert_true(in_array($res['status'], [301, 302, 303], true), "Akses tanpa login ke /{$p} ditolak dengan redirect ({$res['status']})");
}

$apiUnauth = http_request('api/stations.php', 'GET', [], [], ['Accept: application/json']);
assert_true($apiUnauth['status'] === 401, "API internal api/stations.php menolak akses tanpa login dengan 401 ({$apiUnauth['status']})");

$pubLandingRoot = http_request('');
assert_true($pubLandingRoot['status'] === 200 && strpos($pubLandingRoot['body'], 'Solusi Cerdas') !== false, 'Root URL / langsung menampilkan Landing Page ChargeKita (200)');

$aliasLanding = http_request('', 'GET', [], [], [], '/chargekita');
assert_true($aliasLanding['status'] === 200 && strpos($aliasLanding['body'], 'Solusi Cerdas') !== false, 'Kompatibilitas Alias /chargekita/ tetap menampilkan Landing Page ChargeKita (200)');

$healthCheck = http_request('cek-db.php');
assert_true($healthCheck['status'] === 200 && strpos($healthCheck['body'], 'BERHASIL') !== false, 'Endpoint healthcheck /cek-db.php melaporkan koneksi MariaDB BERHASIL (200)');

$pubMap = http_request('map.php?from=public');
assert_true(
    $pubMap['status'] === 200
    && strpos($pubMap['body'], 'ckMap3dCanvas') !== false
    && strpos($pubMap['body'], 'maplibre-gl') !== false
    && strpos($pubMap['body'], 'assets/js/map-3d.js') !== false,
    'Peta publik 3D map.php?from=public memuat MapLibre GL JS dan kanvas 3D tanpa login (200)'
);

$pubApi = http_request('api/public-stations.php');
$pubJson = json_decode($pubApi['body'], true);
assert_true(
    $pubApi['status'] === 200
    && is_array($pubJson)
    && ($pubJson['ok'] ?? false) === true
    && ($pubJson['total'] ?? 0) >= 10,
    'API publik api/public-stations.php mengembalikan data stasiun MariaDB chargekita (200)'
);

$nullCoordHandled = false;
if (is_array($pubJson['stations'] ?? null)) {
    foreach ($pubJson['stations'] as $stRow) {
        if (($stRow['has_valid_coords'] ?? true) === false && $stRow['latitude'] === null && $stRow['longitude'] === null) {
            $nullCoordHandled = true;
            break;
        }
    }
}
assert_true($nullCoordHandled, 'Stasiun tanpa koordinat ditandai has_valid_coords=false tanpa koordinat palsu');

$spkluApi = http_request('api/stasiun_spklu.php');
$spkluJson = json_decode($spkluApi['body'], true);
assert_true($spkluApi['status'] === 200 && ($spkluJson['success'] ?? false) === true && ($spkluJson['total'] ?? 0) > 0, 'API api/stasiun_spklu.php terhubung ke database tunggal chargekita (200)');

$swapApi = http_request('api/battery_swap.php');
$swapJson = json_decode($swapApi['body'], true);
assert_true($swapApi['status'] === 200 && ($swapJson['success'] ?? false) === true && ($swapJson['total'] ?? 0) > 0, 'API api/battery_swap.php terhubung ke database tunggal chargekita (200)');

echo "=== PHASE 3: ISOLATED TEST DATABASE (chargekita_test) & SCHEMA CONSTRAINTS ===\n";
putenv('DB_NAME=chargekita_test');
$_ENV['DB_NAME'] = 'chargekita_test';

require_once $webRoot . '/includes/db.php';
require_once $authIncludePath;

$conn = chargekita_get_db_connection(true);
assert_true($conn['connected'] && $conn['pdo'] instanceof PDO, 'Terhubung ke database pengujian terpisah chargekita_test');
$pdo = $conn['pdo'];
$activeDb = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
assert_true($activeDb === 'chargekita_test', "Database pengujian aktif adalah chargekita_test ({$activeDb})");

$schemaSql = file_get_contents('/tmp/01_schema.sql');
$seedSql = file_get_contents('/tmp/02_seed.sql');

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['schema_migrations', 'ck_stations', 'battery_swap_lokasi', 'spklu_yogyakarta', 'akun', 'gangguan', 'riwayat_aktivitas', 'stasiun', 'personel', 'mitra_lokasi'] as $tbl) {
    $pdo->exec("DROP TABLE IF EXISTS `{$tbl}`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$pdo->exec($schemaSql);
$pdo->exec($seedSql);

$hasAkun = $pdo->query("SHOW TABLES LIKE 'akun'")->fetchColumn();
assert_true($hasAkun === 'akun', 'Tabel akun berhasil dibuat melalui skema SQL terpadu');

$migCount = (int) $pdo->query("SELECT COUNT(*) FROM schema_migrations")->fetchColumn();
assert_true($migCount >= 2, 'Tabel pelacak migrasi schema_migrations mencatat versi migrasi aktif');

$dualIdentityRejected = false;
try {
    $stmtDual = $pdo->prepare('INSERT INTO akun (email, password_hash, personel_id, mitra_id, status_aktif) VALUES (:e, :h, 1, 1, 1)');
    $stmtDual->execute([
        ':e' => 'dual@chargekita.id',
        ':h' => password_hash('Secret#1234', PASSWORD_BCRYPT),
    ]);
} catch (PDOException $e) {
    $dualIdentityRejected = true;
}
assert_true($dualIdentityRejected, 'Constraint menolak satu akun memiliki personel_id dan mitra_id sekaligus');

$emptyIdentityRejected = false;
try {
    $stmtNull = $pdo->prepare('INSERT INTO akun (email, password_hash, personel_id, mitra_id, status_aktif) VALUES (:e, :h, NULL, NULL, 1)');
    $stmtNull->execute([
        ':e' => 'orphan@chargekita.id',
        ':h' => password_hash('Secret#1234', PASSWORD_BCRYPT),
    ]);
} catch (PDOException $e) {
    $emptyIdentityRejected = true;
}
assert_true($emptyIdentityRejected, 'Constraint menolak akun tanpa personel_id maupun mitra_id');

$dupPersonelRejected = false;
try {
    $existingPid = (int) $pdo->query('SELECT personel_id FROM akun WHERE personel_id IS NOT NULL LIMIT 1')->fetchColumn();
    $stmtDup = $pdo->prepare('INSERT INTO akun (email, password_hash, personel_id, mitra_id, status_aktif) VALUES (:e, :h, :pid, NULL, 1)');
    $stmtDup->execute([
        ':e' => 'duppersonel@chargekita.id',
        ':h' => password_hash('Secret#1234', PASSWORD_BCRYPT),
        ':pid' => $existingPid,
    ]);
} catch (PDOException $e) {
    $dupPersonelRejected = true;
}
assert_true($dupPersonelRejected, 'Unique constraint menolak satu personel memiliki dua akun');

$allHashes = $pdo->query('SELECT password_hash FROM akun')->fetchAll(PDO::FETCH_COLUMN);
$allBcrypt = count($allHashes) >= 4;
foreach ($allHashes as $hashVal) {
    if (!is_string($hashVal) || strpos($hashVal, '$2y$') !== 0 || strlen($hashVal) < 60) {
        $allBcrypt = false;
    }
}
assert_true($allBcrypt, 'Seluruh password pada tabel akun disimpan sebagai hash bcrypt (bukan plaintext)');

echo "=== PHASE 4: AUTHENTICATION & VALIDATION LOGIC ===\n";
$resEmpty = authenticate_account($pdo, '', '');
assert_true($resEmpty['ok'] === false, 'Login menolak form kosong');

$resBadFmt = authenticate_account($pdo, 'bukan-email-valid', 'ChargeKita#2026');
assert_true($resBadFmt['ok'] === false, 'Login menolak email dengan format tidak valid');

$resUnknown = authenticate_account($pdo, 'tidak.terdaftar@chargekita.id', 'ChargeKita#2026');
assert_true($resUnknown['ok'] === false, 'Login menolak email yang tidak terdaftar');

$resWrongPass = authenticate_account($pdo, 'operator.demo@chargekita.id', 'SalahPassword123!');
assert_true($resWrongPass['ok'] === false, 'Login menolak password yang salah');

assert_true(
    $resUnknown['error'] === $resWrongPass['error'] && $resUnknown['error'] !== '',
    'Pesan error tidak membocorkan apakah email atau password yang salah'
);

$pdo->exec("UPDATE akun SET status_aktif = 0 WHERE email = 'teknisi.demo@chargekita.id'");
$resInactive = authenticate_account($pdo, 'teknisi.demo@chargekita.id', 'DemoChargeKita#2026');
assert_true($resInactive['ok'] === false, 'Login menolak akun nonaktif (status_aktif = 0)');
$pdo->exec("UPDATE akun SET status_aktif = 1 WHERE email = 'teknisi.demo@chargekita.id'");

$expectedAccounts = [
    ['email' => 'operator.demo@chargekita.id', 'role' => 'OPERATOR_PUSAT'],
    ['email' => 'petugas.demo@chargekita.id', 'role' => 'PETUGAS_LOKASI'],
    ['email' => 'teknisi.demo@chargekita.id', 'role' => 'TEKNISI'],
    ['email' => 'mitra.demo@chargekita.id', 'role' => 'MITRA'],
];

foreach ($expectedAccounts as $acc) {
    $okRes = authenticate_account($pdo, $acc['email'], 'DemoChargeKita#2026');
    assert_true(
        $okRes['ok'] === true && ($okRes['user']['role'] ?? '') === $acc['role'] && !isset($okRes['user']['password_hash']),
        "Login valid untuk {$acc['email']} menghasilkan role efektif {$acc['role']} tanpa menyimpan password_hash"
    );
}

echo "=== PHASE 5: HTTP SESSION, CSRF, REGENERATION, RBAC & LOGOUT ===\n";
$loginPage = http_request('login.php');
assert_true($loginPage['status'] === 200, 'Halaman login.php dapat dibuka (200)');
$preSessionId = $loginPage['cookies']['CHARGEKITA_SESSID'] ?? '';
assert_true($preSessionId !== '', 'Cookie session CHARGEKITA_SESSID terbentuk pada halaman login');

$cookieFlagsOk = false;
foreach ($loginPage['raw_cookies'] as $rc) {
    if (stripos($rc, 'CHARGEKITA_SESSID=') === 0 && stripos($rc, 'HttpOnly') !== false && stripos($rc, 'SameSite=Lax') !== false) {
        $cookieFlagsOk = true;
    }
}
assert_true($cookieFlagsOk, 'Cookie session menggunakan flag HttpOnly dan SameSite=Lax');

preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/i', $loginPage['body'], $csrfMatch);
$csrfToken = $csrfMatch[1] ?? '';
assert_true($csrfToken !== '', 'Form login.php menyertakan CSRF token 64-hex');

$badCsrfPost = http_request('auth/login.php', 'POST', [
    'email' => 'operator.demo@chargekita.id',
    'password' => 'DemoChargeKita#2026',
    'csrf_token' => 'token_palsu',
], ['CHARGEKITA_SESSID' => $preSessionId]);
assert_true(
    strpos($badCsrfPost['location'], 'login.php') !== false && !isset($badCsrfPost['cookies']['CHARGEKITA_SESSID']),
    'POST login dengan CSRF token tidak valid ditolak'
);

$opLogin = http_request('auth/login.php', 'POST', [
    'email' => 'operator.demo@chargekita.id',
    'password' => 'DemoChargeKita#2026',
    'csrf_token' => $csrfToken,
], ['CHARGEKITA_SESSID' => $preSessionId]);

$opSessId = $opLogin['cookies']['CHARGEKITA_SESSID'] ?? '';
assert_true($opLogin['status'] === 302 && strpos($opLogin['location'], '../dashboard-operator.php') !== false, 'Login Operator Pusat redirect ke ../dashboard-operator.php dari /auth/login.php');
assert_true($opSessId !== '' && $opSessId !== $preSessionId, 'Session ID diregenerasi setelah login (anti session fixation)');

$oldSessTry = http_request('dashboard-operator.php', 'GET', [], ['CHARGEKITA_SESSID' => $preSessionId]);
assert_true($oldSessTry['status'] === 302, 'Session ID pra-login tidak berlaku untuk membuka halaman internal');

$opDash = http_request('dashboard-operator.php', 'GET', [], ['CHARGEKITA_SESSID' => $opSessId]);
assert_true($opDash['status'] === 200, 'Operator Pusat dapat membuka dashboard-operator.php (200)');
assert_true(stripos($opDash['cache_control'], 'no-store') !== false, 'Halaman internal mengirim header Cache-Control no-store');

$opMap = http_request('map.php?from=operator', 'GET', [], ['CHARGEKITA_SESSID' => $opSessId]);
assert_true($opMap['status'] === 200 && strpos($opMap['body'], 'ckMap3dCanvas') !== false, 'Operator Pusat dapat membuka Peta Jaringan 3D map.php?from=operator (200)');

$opReports = http_request('riwayat-laporan.php', 'GET', [], ['CHARGEKITA_SESSID' => $opSessId]);
assert_true($opReports['status'] === 200, 'Operator Pusat dapat membuka riwayat-laporan.php (200)');

$opToMitra = http_request('dashboard-mitra.php', 'GET', [], ['CHARGEKITA_SESSID' => $opSessId]);
assert_true($opToMitra['status'] === 403, 'Operator Pusat ditolak (403) saat membuka dashboard khusus Mitra');

$opLogout = http_request('auth/logout.php', 'GET', [], ['CHARGEKITA_SESSID' => $opSessId]);
assert_true($opLogout['status'] === 302 && strpos($opLogout['location'], '../login.php') !== false, 'Logout mengarahkan kembali ke ../login.php');

$replayAfterLogout = http_request('dashboard-operator.php', 'GET', [], ['CHARGEKITA_SESSID' => $opSessId]);
assert_true($replayAfterLogout['status'] === 302, 'Session lama tidak dapat digunakan kembali setelah logout');

function perform_http_login(string $email, string $password): array
{
    $lp = http_request('login.php');
    $sid = $lp['cookies']['CHARGEKITA_SESSID'] ?? '';
    preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/i', $lp['body'], $m);
    $tok = $m[1] ?? '';
    $post = http_request('auth/login.php', 'POST', [
        'email' => $email,
        'password' => $password,
        'csrf_token' => $tok,
    ], ['CHARGEKITA_SESSID' => $sid]);
    return [
        'status' => $post['status'],
        'location' => $post['location'],
        'sid' => $post['cookies']['CHARGEKITA_SESSID'] ?? '',
    ];
}

$tekLogin = perform_http_login('teknisi.demo@chargekita.id', 'DemoChargeKita#2026');
assert_true($tekLogin['status'] === 302 && strpos($tekLogin['location'], 'manajemen-teknisi.php') !== false, 'Login Teknisi redirect ke manajemen-teknisi.php');
$tekOk = http_request('manajemen-teknisi.php', 'GET', [], ['CHARGEKITA_SESSID' => $tekLogin['sid']]);
assert_true($tekOk['status'] === 200, 'Teknisi dapat mengakses manajemen-teknisi.php (200)');
$tekForbiddenOp = http_request('dashboard-operator.php', 'GET', [], ['CHARGEKITA_SESSID' => $tekLogin['sid']]);
assert_true($tekForbiddenOp['status'] === 403, 'Teknisi ditolak (403) saat mengakses dashboard-operator.php');
$tekForbiddenMapOp = http_request('map.php?from=operator', 'GET', [], ['CHARGEKITA_SESSID' => $tekLogin['sid']]);
assert_true($tekForbiddenMapOp['status'] === 403, 'Teknisi ditolak (403) saat mengakses map.php?from=operator');
http_request('auth/logout.php', 'GET', [], ['CHARGEKITA_SESSID' => $tekLogin['sid']]);

$petLogin = perform_http_login('petugas.demo@chargekita.id', 'DemoChargeKita#2026');
assert_true($petLogin['status'] === 302 && strpos($petLogin['location'], 'dashboard-petugas.php') !== false, 'Login Petugas Lokasi redirect ke dashboard-petugas.php');
$petOk = http_request('dashboard-petugas.php', 'GET', [], ['CHARGEKITA_SESSID' => $petLogin['sid']]);
assert_true($petOk['status'] === 200, 'Petugas Lokasi dapat mengakses dashboard-petugas.php (200)');
$petStatusOk = http_request('status-menu.php', 'GET', [], ['CHARGEKITA_SESSID' => $petLogin['sid']]);
assert_true($petStatusOk['status'] === 200, 'Petugas Lokasi dapat mengakses status-menu.php (200)');
$petForbiddenAdmin = http_request('tambah-stasiun.php', 'GET', [], ['CHARGEKITA_SESSID' => $petLogin['sid']]);
assert_true($petForbiddenAdmin['status'] === 403, 'Petugas Lokasi ditolak (403) saat mengakses tambah-stasiun.php');
http_request('auth/logout.php', 'GET', [], ['CHARGEKITA_SESSID' => $petLogin['sid']]);

$mitraLogin = perform_http_login('mitra.demo@chargekita.id', 'DemoChargeKita#2026');
assert_true($mitraLogin['status'] === 302 && strpos($mitraLogin['location'], 'dashboard-mitra.php') !== false, 'Login Mitra redirect ke dashboard-mitra.php');
$mitraOwn = http_request('dashboard-mitra.php', 'GET', [], ['CHARGEKITA_SESSID' => $mitraLogin['sid']]);
assert_true($mitraOwn['status'] === 200, 'Mitra dapat mengakses dashboard-mitra.php miliknya (200)');
$mitraOther = http_request('dashboard-mitra.php?mitra_id=999', 'GET', [], ['CHARGEKITA_SESSID' => $mitraLogin['sid']]);
assert_true($mitraOther['status'] === 403, 'Isolasi data mitra: Mitra ditolak (403) saat meminta mitra_id milik mitra lain');
$mitraForbiddenOp = http_request('riwayat-laporan.php', 'GET', [], ['CHARGEKITA_SESSID' => $mitraLogin['sid']]);
assert_true($mitraForbiddenOp['status'] === 403, 'Mitra ditolak (403) saat mengakses riwayat-laporan.php global operator');
http_request('auth/logout.php', 'GET', [], ['CHARGEKITA_SESSID' => $mitraLogin['sid']]);

echo "=== PHASE 6: API CSRF, RBAC MUTATIONS, SESSION TIMEOUT & REGRESSION ===\n";
$op2 = perform_http_login('operator.demo@chargekita.id', 'DemoChargeKita#2026');
$stPage = http_request('tambah-stasiun.php', 'GET', [], ['CHARGEKITA_SESSID' => $op2['sid']]);
assert_true($stPage['status'] === 200, 'Operator Pusat dapat membuka tambah-stasiun.php (200)');
preg_match('/name="csrf-token"\s+content="([a-f0-9]{64})"/i', $stPage['body'], $apiCsrfMatch);
$opApiCsrf = $apiCsrfMatch[1] ?? '';
assert_true($opApiCsrf !== '', 'Halaman form internal menyertakan meta csrf-token');

$apiNoCsrf = http_request('api/stations.php', 'POST', ['name' => 'Uji', 'latitude' => '-7.79', 'longitude' => '110.36'], ['CHARGEKITA_SESSID' => $op2['sid']], ['Accept: application/json']);
assert_true($apiNoCsrf['status'] === 403, 'API POST tanpa CSRF token ditolak dengan 403');

$regMgmt = http_request('manajemen-stasiun.php', 'GET', [], ['CHARGEKITA_SESSID' => $op2['sid']]);
assert_true($regMgmt['status'] === 200, 'Regresi Manajemen Stasiun berjalan baik (200)');

$regGangguan = http_request('riwayat-laporan.php?tab=gangguan', 'GET', [], ['CHARGEKITA_SESSID' => $op2['sid']]);
assert_true($regGangguan['status'] === 200, 'Regresi Riwayat & Laporan tab gangguan berjalan baik (200)');

$regExport = http_request('riwayat-laporan.php?tab=aktivitas&export=csv', 'GET', [], ['CHARGEKITA_SESSID' => $op2['sid']]);
assert_true($regExport['status'] === 200 && strpos($regExport['body'], 'REGISTRASI_STASIUN') !== false, 'Ekspor CSV Riwayat & Laporan menghasilkan data aktual database (200)');
http_request('auth/logout.php', 'GET', [], ['CHARGEKITA_SESSID' => $op2['sid']]);

$tek2 = perform_http_login('teknisi.demo@chargekita.id', 'DemoChargeKita#2026');
$tekStMenu = http_request('teknisi-status-menu.php', 'GET', [], ['CHARGEKITA_SESSID' => $tek2['sid']]);
preg_match('/name="csrf-token"\s+content="([a-f0-9]{64})"/i', $tekStMenu['body'], $tekCsrfM);
$tekCsrf = $tekCsrfM[1] ?? '';
$tekPostDenied = http_request('api/stations.php', 'POST', ['name' => 'Uji', 'latitude' => '-7.79', 'longitude' => '110.36', 'csrf_token' => $tekCsrf], ['CHARGEKITA_SESSID' => $tek2['sid']], ['Accept: application/json']);
assert_true($tekPostDenied['status'] === 403, 'RBAC API: Teknisi ditolak (403) saat mencoba POST tambah stasiun');
http_request('auth/logout.php', 'GET', [], ['CHARGEKITA_SESSID' => $tek2['sid']]);

start_secure_session();
start_secure_session();
assert_true(session_status() === PHP_SESSION_ACTIVE, 'Pemanggilan ganda start_secure_session() aman tanpa duplicate warning');

$_SESSION['auth_user'] = [
    'akun_id' => 1,
    'email' => 'operator.demo@chargekita.id',
    'nama' => 'Operator Uji',
    'role' => 'OPERATOR_PUSAT',
    'personel_id' => 1,
    'mitra_id' => null,
    'is_demo' => true,
];
$_SESSION['last_activity'] = time() - 3600;
start_secure_session(60);
assert_true(is_authenticated() === false, 'Session timeout otomatis mengakhiri sesi yang melampaui batas tidak aktif');

echo "=== PHASE 7: TOP NAVBAR, LOGIN AUTH.CSS, 3D MAP ASSETS & ROLE MENU ARCHITECTURE ===\n";
assert_true(is_file($webRoot . '/assets/css/auth.css'), 'Stylesheet khusus login assets/css/auth.css tersedia');
assert_true(is_file($webRoot . '/assets/css/map-3d.css'), 'Stylesheet khusus peta 3D assets/css/map-3d.css tersedia');
assert_true(is_file($webRoot . '/assets/js/map-3d.js'), 'Script peta 3D MapLibre assets/js/map-3d.js tersedia');
assert_true(is_file($webRoot . '/includes/workspace_header.php'), 'Shared partial includes/workspace_header.php tersedia');
assert_true(is_file($webRoot . '/includes/workspace_footer.php'), 'Shared partial includes/workspace_footer.php tersedia');
assert_true(is_file($webRoot . '/tiket-gangguan.php'), 'Halaman tiket-gangguan.php tersedia');

$authCssHttp = http_request('assets/css/auth.css');
assert_true($authCssHttp['status'] === 200, 'File assets/css/auth.css dapat dimuat melalui HTTP (200)');

$map3dCssHttp = http_request('assets/css/map-3d.css');
$map3dJsHttp = http_request('assets/js/map-3d.js');
assert_true($map3dCssHttp['status'] === 200 && $map3dJsHttp['status'] === 200, 'Aset CSS dan JS Peta 3D MapLibre dapat dimuat melalui HTTP (200)');

$legacyTicketHtml = http_request('index.html');
assert_true(in_array($legacyTicketHtml['status'], [301, 302, 303], true), 'Akses index.html lama diarahkan ke tiket-gangguan.php yang terlindungi');

$opNavSession = perform_http_login('operator.demo@chargekita.id', 'DemoChargeKita#2026');
$opPagesToCheck = [
    'dashboard-operator.php',
    'manajemen-stasiun.php',
    'manajemen-battery-swap.php',
    'manajemen-perawatan.php',
    'manajemen-setelah-tambah.php',
    'manajemen-terhapus.php',
    'tiket-gangguan.php',
    'riwayat-laporan.php',
    'map.php?from=operator',
];
foreach ($opPagesToCheck as $opPath) {
    $pg = http_request($opPath, 'GET', [], ['CHARGEKITA_SESSID' => $opNavSession['sid']]);
    $hasTopNav = strpos($pg['body'], 'class="ws-navbar"') !== false;
    $noOldSidebar = strpos($pg['body'], 'class="rl-sidebar"') === false && strpos($pg['body'], '<aside class="sidebar"') === false;
    assert_true($pg['status'] === 200 && $hasTopNav && $noOldSidebar, "Halaman {$opPath} memakai top navbar ws-navbar tanpa sidebar lama");
}
http_request('auth/logout.php', 'GET', [], ['CHARGEKITA_SESSID' => $opNavSession['sid']]);

$mitraNavSession = perform_http_login('mitra.demo@chargekita.id', 'DemoChargeKita#2026');
$mitraDashPage = http_request('dashboard-mitra.php', 'GET', [], ['CHARGEKITA_SESSID' => $mitraNavSession['sid']]);
assert_true(
    $mitraDashPage['status'] === 200
    && strpos($mitraDashPage['body'], 'class="ws-navbar"') !== false
    && strpos($mitraDashPage['body'], 'manajemen-stasiun.php') === false
    && strpos($mitraDashPage['body'], 'tiket-gangguan.php') === false,
    'Navbar Mitra Lokasi hanya merender menu hak akses Mitra (tanpa Manajemen Stasiun / Tiket Gangguan)'
);
$mitraReportsPage = http_request('riwayat-laporan.php?role=mitra', 'GET', [], ['CHARGEKITA_SESSID' => $mitraNavSession['sid']]);
assert_true($mitraReportsPage['status'] === 200 && strpos($mitraReportsPage['body'], 'class="ws-navbar"') !== false, 'Mitra Lokasi dapat membuka riwayat-laporan.php?role=mitra dengan top navbar (200)');
$mitraMapPage = http_request('map.php?from=mitra', 'GET', [], ['CHARGEKITA_SESSID' => $mitraNavSession['sid']]);
assert_true($mitraMapPage['status'] === 200 && strpos($mitraMapPage['body'], 'ckMap3dCanvas') !== false, 'Mitra Lokasi dapat membuka Peta Jaringan 3D map.php?from=mitra (200)');
assert_true(
    strpos($mitraDashPage['body'], '<span>Dashboard</span>') !== false
    && strpos($mitraDashPage['body'], 'Ikhtisar jaringan') === false,
    'Navbar Mitra Lokasi menggunakan label navigasi Dashboard (bukan Ikhtisar jaringan)'
);
http_request('auth/logout.php', 'GET', [], ['CHARGEKITA_SESSID' => $mitraNavSession['sid']]);

echo "=== PHASE 8: GLOBAL THEME SYSTEM, NAVIGATION REDESIGN & ADAPTIVE 3D MAP ===\n";
assert_true(is_file($webRoot . '/assets/js/theme.js'), 'Global theme manager assets/js/theme.js tersedia');
$themeJsHttp = http_request('assets/js/theme.js');
assert_true($themeJsHttp['status'] === 200, 'File assets/js/theme.js dapat dimuat melalui HTTP (200)');

$opThemeSession = perform_http_login('operator.demo@chargekita.id', 'DemoChargeKita#2026');
$opDashHtml = http_request('dashboard-operator.php', 'GET', [], ['CHARGEKITA_SESSID' => $opThemeSession['sid']]);
assert_true(
    strpos($opDashHtml['body'], 'data-theme="light"') !== false
    && strpos($opDashHtml['body'], 'data-theme-toggle') !== false
    && strpos($opDashHtml['body'], 'chargekita_theme') !== false,
    'Halaman workspace merender Light Mode default, anti-FOUC script, dan tombol Theme Switcher'
);
assert_true(
    strpos($opDashHtml['body'], '<span>Dashboard</span>') !== false
    && strpos($opDashHtml['body'], '>Ikhtisar jaringan<') === false,
    'Navbar Operator Pusat menggunakan label Dashboard'
);

$opMapHtml = http_request('map.php?from=operator', 'GET', [], ['CHARGEKITA_SESSID' => $opThemeSession['sid']]);
assert_true(
    strpos($opMapHtml['body'], 'data-style-light="https://tiles.openfreemap.org/styles/bright"') !== false
    && strpos($opMapHtml['body'], 'data-style-dark="https://tiles.openfreemap.org/styles/dark"') !== false
    && strpos($opMapHtml['body'], 'ws-body--map3d') === false,
    'Halaman Peta 3D menyediakan MAP_STYLE_LIGHT_URL & MAP_STYLE_DARK_URL tanpa memaksa dark mode pada body'
);
http_request('auth/logout.php', 'GET', [], ['CHARGEKITA_SESSID' => $opThemeSession['sid']]);

$petNavSession = perform_http_login('petugas.demo@chargekita.id', 'DemoChargeKita#2026');
$petDashHtml = http_request('dashboard-petugas.php', 'GET', [], ['CHARGEKITA_SESSID' => $petNavSession['sid']]);
assert_true(
    strpos($petDashHtml['body'], '<span>Dashboard</span>') !== false,
    'Navbar Petugas Lokasi menggunakan label Dashboard secara konsisten'
);
http_request('auth/logout.php', 'GET', [], ['CHARGEKITA_SESSID' => $petNavSession['sid']]);

echo "\nSUMMARY: {$passed} passed, " . count($failures) . " failed.\n";
exit(count($failures) > 0 ? 1 : 0);
