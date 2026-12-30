<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

date_default_timezone_set('Asia/Jakarta');

const CK_MAX_UPLOAD_BYTES = 5242880; // 5 MB

/**
 * Mengirim respons JSON terstandar dengan kode HTTP dan menghentikan eksekusi.
 *
 * @param array<string, mixed> $payload
 */
function ck_api_json_response(array $payload, int $status = 200): never
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Membaca payload request baik dari JSON body maupun form-data / x-www-form-urlencoded.
 *
 * @return array<string, mixed>
 */
function ck_api_read_input(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (strpos($contentType, 'multipart/form-data') !== false || strpos($contentType, 'application/x-www-form-urlencoded') !== false) {
        return is_array($_POST) ? $_POST : [];
    }

    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        parse_str($raw, $parsed);
        if (is_array($parsed) && !empty($parsed)) {
            return $parsed;
        }
    }

    return is_array($_POST) ? $_POST : [];
}

/**
 * Memvalidasi token CSRF secara wajib pada operasi perubahan data.
 *
 * @param array<string, mixed> $body
 */
function ck_api_require_csrf(array $body = []): void
{
    $headerToken = isset($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])
        ? trim($_SERVER['HTTP_X_CSRF_TOKEN'])
        : null;
    $bodyToken = isset($body['csrf_token']) && is_string($body['csrf_token'])
        ? trim($body['csrf_token'])
        : null;
    $postToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? trim($_POST['csrf_token'])
        : null;

    $token = ($headerToken !== null && $headerToken !== '')
        ? $headerToken
        : (($bodyToken !== null && $bodyToken !== '') ? $bodyToken : $postToken);

    if (!verify_csrf_token($token)) {
        ck_api_json_response([
            'ok'      => false,
            'success' => false,
            'error'   => 'Token keamanan CSRF tidak valid atau telah kedaluwarsa. Muat ulang halaman lalu coba kembali.',
        ], 403);
    }
}

/**
 * Mencatat audit trail aktivitas ke tabel `riwayat_aktivitas` sesuai identitas session (personel atau mitra).
 *
 * @param array<string, mixed> $authUser
 */
function ck_record_activity(PDO $pdo, array $authUser, ?int $stasiunId, string $jenisAktivitas, string $detailAktivitas): void
{
    $personelId = isset($authUser['personel_id']) && $authUser['personel_id'] !== null && (int) $authUser['personel_id'] > 0
        ? (int) $authUser['personel_id']
        : null;
    $mitraId = ($personelId === null && isset($authUser['mitra_id']) && $authUser['mitra_id'] !== null && (int) $authUser['mitra_id'] > 0)
        ? (int) $authUser['mitra_id']
        : null;

    $validStasiunId = ($stasiunId !== null && $stasiunId > 0) ? $stasiunId : null;
    $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO riwayat_aktivitas (personel_id, mitra_id, stasiun_id, jenis_aktivitas, detail_aktivitas, waktu_aktivitas)
             VALUES (:pid, :mid, :sid, :jenis, :detail, :waktu)'
        );
        $stmt->execute([
            ':pid'    => $personelId,
            ':mid'    => $mitraId,
            ':sid'    => $validStasiunId,
            ':jenis'  => mb_substr(trim($jenisAktivitas), 0, 60),
            ':detail' => mb_substr(trim($detailAktivitas), 0, 2000),
            ':waktu'  => $now,
        ]);
    } catch (PDOException $e) {
        // Fallback apabila skema lama belum mendukung mitra_id nullable
        if ($personelId !== null) {
            $fallback = $pdo->prepare(
                'INSERT INTO riwayat_aktivitas (personel_id, stasiun_id, jenis_aktivitas, detail_aktivitas, waktu_aktivitas)
                 VALUES (:pid, :sid, :jenis, :detail, :waktu)'
            );
            $fallback->execute([
                ':pid'    => $personelId,
                ':sid'    => $validStasiunId,
                ':jenis'  => mb_substr(trim($jenisAktivitas), 0, 60),
                ':detail' => mb_substr(trim($detailAktivitas), 0, 2000),
                ':waktu'  => $now,
            ]);
        } else {
            error_log('[ChargeKita Audit] Gagal mencatat aktivitas mitra: ' . $e->getMessage());
        }
    }
}

/**
 * Memvalidasi pasangan koordinat GPS (Latitude -90..90, Longitude -180..180, bukan 0,0).
 *
 * @return array{ok: bool, lat: ?float, lng: ?float, error: ?string}
 */
function ck_validate_coordinates(mixed $latRaw, mixed $lngRaw, bool $required = true): array
{
    $latStr = is_scalar($latRaw) ? trim((string) $latRaw) : '';
    $lngStr = is_scalar($lngRaw) ? trim((string) $lngRaw) : '';

    if ($latStr === '' && $lngStr === '') {
        if ($required) {
            return [
                'ok'    => false,
                'lat'   => null,
                'lng'   => null,
                'error' => 'Latitude dan Longitude wajib diisi.',
            ];
        }
        return [
            'ok'    => true,
            'lat'   => null,
            'lng'   => null,
            'error' => null,
        ];
    }

    if ($latStr === '' || $lngStr === '' || !is_numeric($latStr) || !is_numeric($lngStr)) {
        return [
            'ok'    => false,
            'lat'   => null,
            'lng'   => null,
            'error' => 'Latitude dan Longitude harus berupa angka desimal yang valid.',
        ];
    }

    $lat = (float) $latStr;
    $lng = (float) $lngStr;

    if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0 || ($lat == 0.0 && $lng == 0.0)) {
        return [
            'ok'    => false,
            'lat'   => null,
            'lng'   => null,
            'error' => 'Koordinat berada di luar rentang geografis yang valid (Latitude -90..90, Longitude -180..180).',
        ];
    }

    return [
        'ok'    => true,
        'lat'   => round($lat, 7),
        'lng'   => round($lng, 7),
        'error' => null,
    ];
}

/**
 * Menangani upload foto bukti gangguan / perbaikan secara aman.
 *
 * @return array{ok: bool, path: ?string, error: ?string}
 */
function ck_handle_image_upload(string $fieldName, string $prefix = 'inc'): array
{
    if (!isset($_FILES[$fieldName]) || !is_array($_FILES[$fieldName])) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    $file = $_FILES[$fieldName];
    $errCode = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;

    if ($errCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'path' => null, 'error' => 'Ukuran file lampiran melebihi batas maksimum 5 MB.'];
    }

    if ($errCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Gagal mengunggah file lampiran. Silakan coba lagi.'];
    }

    $tmpName = isset($file['tmp_name']) && is_string($file['tmp_name']) ? $file['tmp_name'] : '';
    $size = isset($file['size']) ? (int) $file['size'] : 0;

    if ($tmpName === '' || !is_uploaded_file($tmpName) || !is_file($tmpName)) {
        return ['ok' => false, 'path' => null, 'error' => 'Sumber file unggahan tidak valid.'];
    }

    if ($size <= 0 || $size > CK_MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'path' => null, 'error' => 'Ukuran foto harus antara 1 byte hingga 5 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = (string) $finfo->file($tmpName);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$detectedMime])) {
        return [
            'ok'    => false,
            'path'  => null,
            'error' => 'Format lampiran tidak didukung. Gunakan file gambar JPG, PNG, atau WEBP.',
        ];
    }

    $imgInfo = @getimagesize($tmpName);
    if (!is_array($imgInfo) || ($imgInfo[0] ?? 0) <= 0 || ($imgInfo[1] ?? 0) <= 0) {
        return [
            'ok'    => false,
            'path'  => null,
            'error' => 'File yang diunggah bukan gambar yang valid.',
        ];
    }

    $ext = $allowedMimes[$detectedMime];
    $safePrefix = preg_replace('/[^a-z0-9_]/i', '', $prefix) ?: 'inc';
    $stamp = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Ymd_His');
    $rand = bin2hex(random_bytes(8));
    $safeFilename = sprintf('%s_%s_%s.%s', strtolower($safePrefix), $stamp, $rand, $ext);

    $uploadRoot = dirname(__DIR__) . '/uploads/incidents';
    if (!is_dir($uploadRoot) && !@mkdir($uploadRoot, 0775, true) && !is_dir($uploadRoot)) {
        error_log('[ChargeKita Upload] Gagal membuat direktori uploads/incidents');
        return ['ok' => false, 'path' => null, 'error' => 'Direktori penyimpanan lampiran belum siap.'];
    }

    $destPath = $uploadRoot . '/' . $safeFilename;
    if (!@move_uploaded_file($tmpName, $destPath)) {
        error_log('[ChargeKita Upload] move_uploaded_file gagal ke ' . $destPath);
        return ['ok' => false, 'path' => null, 'error' => 'Gagal menyimpan file lampiran di server.'];
    }

    @chmod($destPath, 0644);
    return [
        'ok'    => true,
        'path'  => 'uploads/incidents/' . $safeFilename,
        'error' => null,
    ];
}

/**
 * Memformat waktu database ke string WIB ringkas untuk UI.
 */
function ck_form_format_wib(?string $datetime): ?string
{
    if ($datetime === null || trim($datetime) === '') {
        return null;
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
