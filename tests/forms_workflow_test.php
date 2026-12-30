<?php
declare(strict_types=1);

/**
 * ChargeKita — Automated Integration Test Suite
 * Unified Form System, Incident Ticket Workflow, Uploads, Station/Swap CRUD & RBAC
 */

$failures = [];
$passed = 0;

function assert_form_test(bool $condition, string $label): void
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

function http_req_json(
    string $path,
    string $method = 'GET',
    ?array $jsonBody = null,
    array $cookies = [],
    array $extraHeaders = []
): array {
    $url = 'http://127.0.0.1/' . ltrim($path, '/');
    $headers = array_merge(['Host: localhost', 'Accept: application/json'], $extraHeaders);

    if (!empty($cookies)) {
        $pairs = [];
        foreach ($cookies as $k => $v) {
            $pairs[] = $k . '=' . $v;
        }
        $headers[] = 'Cookie: ' . implode('; ', $pairs);
    }

    $content = '';
    if ($jsonBody !== null) {
        $content = (string) json_encode($jsonBody, JSON_UNESCAPED_UNICODE);
        $headers[] = 'Content-Type: application/json';
        $headers[] = 'Content-Length: ' . strlen($content);
    }

    $ctx = stream_context_create([
        'http' => [
            'method'          => $method,
            'header'          => implode("\r\n", $headers),
            'content'         => $content,
            'follow_location' => 0,
            'ignore_errors'   => true,
            'timeout'         => 8,
        ],
    ]);

    $raw = @file_get_contents($url, false, $ctx);
    $respHeaders = $http_response_header ?? [];
    $status = 0;
    if (!empty($respHeaders[0]) && preg_match('/HTTP\/\S+\s+(\d{3})/', $respHeaders[0], $m)) {
        $status = (int) $m[1];
    }

    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    return [
        'status' => $status,
        'raw'    => is_string($raw) ? $raw : '',
        'json'   => is_array($decoded) ? $decoded : [],
    ];
}

function http_req_multipart(
    string $path,
    array $fields,
    array $files,
    array $cookies,
    string $csrfToken
): array {
    $url = 'http://127.0.0.1/' . ltrim($path, '/');
    $boundary = '----ChargeKitaFormBoundary' . bin2hex(random_bytes(8));
    $body = '';

    foreach ($fields as $name => $val) {
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"{$name}\"\r\n\r\n";
        $body .= (string) $val . "\r\n";
    }

    foreach ($files as $field => $fileSpec) {
        $filename = $fileSpec['filename'];
        $mime = $fileSpec['mime'];
        $bytes = $fileSpec['bytes'];
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"{$field}\"; filename=\"{$filename}\"\r\n";
        $body .= "Content-Type: {$mime}\r\n\r\n";
        $body .= $bytes . "\r\n";
    }

    $body .= "--{$boundary}--\r\n";

    $cookiePairs = [];
    foreach ($cookies as $k => $v) {
        $cookiePairs[] = $k . '=' . $v;
    }

    $headers = [
        'Host: localhost',
        'Accept: application/json',
        'X-CSRF-Token: ' . $csrfToken,
        'Cookie: ' . implode('; ', $cookiePairs),
        'Content-Type: multipart/form-data; boundary=' . $boundary,
        'Content-Length: ' . strlen($body),
    ];

    $ctx = stream_context_create([
        'http' => [
            'method'          => 'POST',
            'header'          => implode("\r\n", $headers),
            'content'         => $body,
            'follow_location' => 0,
            'ignore_errors'   => true,
            'timeout'         => 8,
        ],
    ]);

    $raw = @file_get_contents($url, false, $ctx);
    $respHeaders = $http_response_header ?? [];
    $status = 0;
    if (!empty($respHeaders[0]) && preg_match('/HTTP\/\S+\s+(\d{3})/', $respHeaders[0], $m)) {
        $status = (int) $m[1];
    }
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    return [
        'status' => $status,
        'raw'    => is_string($raw) ? $raw : '',
        'json'   => is_array($decoded) ? $decoded : [],
    ];
}

function login_session_with_csrf(string $email, string $password = 'DemoChargeKita#2026'): array
{
    $ctx1 = stream_context_create([
        'http' => [
            'method'          => 'GET',
            'header'          => "Host: localhost\r\n",
            'follow_location' => 0,
            'ignore_errors'   => true,
        ],
    ]);
    $loginHtml = (string) @file_get_contents('http://127.0.0.1/login.php', false, $ctx1);
    $sid = '';
    foreach (($http_response_header ?? []) as $h) {
        if (stripos($h, 'Set-Cookie:') === 0 && preg_match('/CHARGEKITA_SESSID=([^;\s]+)/', $h, $cm)) {
            $sid = $cm[1];
        }
    }
    preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/i', $loginHtml, $tm);
    $loginCsrf = $tm[1] ?? '';

    $postBody = http_build_query([
        'email'      => $email,
        'password'   => $password,
        'csrf_token' => $loginCsrf,
    ]);
    $ctx2 = stream_context_create([
        'http' => [
            'method'          => 'POST',
            'header'          => "Host: localhost\r\nCookie: CHARGEKITA_SESSID={$sid}\r\nContent-Type: application/x-www-form-urlencoded\r\nContent-Length: " . strlen($postBody),
            'content'         => $postBody,
            'follow_location' => 0,
            'ignore_errors'   => true,
        ],
    ]);
    @file_get_contents('http://127.0.0.1/auth/login.php', false, $ctx2);
    $authSid = '';
    $loc = '';
    foreach (($http_response_header ?? []) as $h) {
        if (stripos($h, 'Set-Cookie:') === 0 && preg_match('/CHARGEKITA_SESSID=([^;\s]+)/', $h, $cm)) {
            $authSid = $cm[1];
        } elseif (stripos($h, 'Location:') === 0) {
            $loc = trim(substr($h, strlen('Location:')));
        }
    }

    $homePath = ltrim(str_replace('../', '', $loc), '/');
    $ctx3 = stream_context_create([
        'http' => [
            'method'        => 'GET',
            'header'        => "Host: localhost\r\nCookie: CHARGEKITA_SESSID={$authSid}",
            'ignore_errors' => true,
        ],
    ]);
    $homeHtml = (string) @file_get_contents('http://127.0.0.1/' . $homePath, false, $ctx3);
    preg_match('/name="csrf-token"\s+content="([a-f0-9]{64})"/i', $homeHtml, $mm);
    $apiCsrf = $mm[1] ?? '';

    return [
        'sid'     => $authSid,
        'cookies' => ['CHARGEKITA_SESSID' => $authSid],
        'csrf'    => $apiCsrf,
        'home'    => $homeHtml,
    ];
}

echo "=== SUITE 1: UNIFIED FORM ASSETS & META CSRF PRESENCE ===\n";
$webRoot = '/var/www/html';
assert_form_test(is_file($webRoot . '/assets/css/forms.css'), 'Stylesheet reusable assets/css/forms.css tersedia');
assert_form_test(is_file($webRoot . '/assets/js/forms.js'), 'Controller modal/drawer reusable assets/js/forms.js tersedia');
assert_form_test(is_file($webRoot . '/api/tickets.php'), 'Endpoint backend api/tickets.php tersedia');
assert_form_test(is_file($webRoot . '/api/personel_mitra.php'), 'Endpoint backend api/personel_mitra.php tersedia');

$op = login_session_with_csrf('operator.demo@chargekita.id');
$pet = login_session_with_csrf('petugas.demo@chargekita.id');
$tek = login_session_with_csrf('teknisi.demo@chargekita.id');
$mit = login_session_with_csrf('mitra.demo@chargekita.id');

assert_form_test($op['csrf'] !== '' && strlen($op['csrf']) === 64, 'Operator session memiliki meta csrf-token 64-hex');
assert_form_test($pet['csrf'] !== '' && strlen($pet['csrf']) === 64, 'Petugas session memiliki meta csrf-token 64-hex');
assert_form_test($tek['csrf'] !== '' && strlen($tek['csrf']) === 64, 'Teknisi session memiliki meta csrf-token 64-hex');
assert_form_test($mit['csrf'] !== '' && strlen($mit['csrf']) === 64, 'Mitra session memiliki meta csrf-token 64-hex');

echo "=== SUITE 2: INCIDENT TICKET CREATION, CSRF, UPLOAD SECURITY & AUDIT ===\n";
$noCsrfTicket = http_req_json('api/tickets.php', 'POST', [
    'action'            => 'create',
    'stasiun_id'        => 1,
    'kategori_gangguan' => 'Kelistrikan & Daya',
    'judul'             => 'Uji tanpa CSRF',
    'deskripsi'         => 'Deskripsi pengujian tanpa token CSRF.',
    'prioritas'         => 'TINGGI',
], $op['cookies']);
assert_form_test($noCsrfTicket['status'] === 403, 'Create tiket tanpa CSRF token ditolak 403');

$badInputTicket = http_req_json('api/tickets.php', 'POST', [
    'action'            => 'create',
    'stasiun_id'        => 0,
    'kategori_gangguan' => '',
    'judul'             => 'Ab',
    'deskripsi'         => 'Pendek',
    'prioritas'         => 'INVALID',
], $op['cookies'], ['X-CSRF-Token: ' . $op['csrf']]);
assert_form_test($badInputTicket['status'] === 422, 'Create tiket dengan input tidak valid ditolak 422 oleh server');

// Malicious PHP file disguised as image upload MUST be rejected
$maliciousUpload = http_req_multipart('api/tickets.php', [
    'action'            => 'create',
    'stasiun_id'        => '1',
    'kategori_gangguan' => 'Konektor & Kabel',
    'judul'             => 'Uji upload berbahaya',
    'deskripsi'         => 'Pengujian penolakan file script berbahaya pada lampiran.',
    'prioritas'         => 'SEDANG',
], [
    'lampiran_foto' => [
        'filename' => 'exploit.php.jpg',
        'mime'     => 'image/jpeg',
        'bytes'    => "<?php echo 'pwned'; ?>",
    ],
], $pet['cookies'], $pet['csrf']);
assert_form_test($maliciousUpload['status'] === 422, 'Upload file non-gambar / script PHP ditolak oleh validasi MIME server (422)');

// Valid 1x1 PNG upload by Petugas Lokasi
$validPngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
$createdByPetugas = http_req_multipart('api/tickets.php', [
    'action'            => 'create',
    'stasiun_id'        => '1',
    'kategori_gangguan' => 'Konektor & Kabel',
    'judul'             => '[TEST-FORM] Konektor CCS2 longgar pada slot A',
    'deskripsi'         => 'Pengunci mekanis konektor CCS2 nomor 1 terasa longgar saat pengujian harian petugas.',
    'prioritas'         => 'TINGGI',
], [
    'lampiran_foto' => [
        'filename' => 'temuan-konektor.png',
        'mime'     => 'image/png',
        'bytes'    => $validPngBytes,
    ],
], $pet['cookies'], $pet['csrf']);

$ticket1 = $createdByPetugas['json']['ticket'] ?? [];
$ticket1Id = (int) ($ticket1['gangguan_id'] ?? 0);
assert_form_test(
    $createdByPetugas['status'] === 201
    && $ticket1Id > 0
    && preg_match('/^TKT-\d{3,}$/', (string) ($ticket1['kode_tiket'] ?? '')) === 1
    && ($ticket1['status_penanganan'] ?? '') === 'MENUNGGU'
    && !empty($ticket1['lampiran_foto'])
    && strpos((string) $ticket1['lampiran_foto'], 'uploads/incidents/') === 0,
    'Petugas berhasil membuat tiket dengan ID otomatis TKT-xxx, status awal MENUNGGU, dan foto tervalidasi'
);

// Mitra creates ticket on own station (stasiun_id=1 belongs to mitra_id=1) vs other mitra's station (stasiun_id=4 belongs to mitra_id=2)
$mitraCrossDenied = http_req_json('api/tickets.php', 'POST', [
    'action'            => 'create',
    'stasiun_id'        => 4,
    'kategori_gangguan' => 'Kelistrikan & Daya',
    'judul'             => '[TEST-FORM] Percobaan lintas mitra',
    'deskripsi'         => 'Mitra 1 mencoba melapor pada stasiun milik Mitra 2.',
    'prioritas'         => 'SEDANG',
], $mit['cookies'], ['X-CSRF-Token: ' . $mit['csrf']]);
assert_form_test($mitraCrossDenied['status'] === 403, 'Mitra ditolak (403) saat membuat tiket pada stasiun milik mitra lain');

$mitraCreateOk = http_req_json('api/tickets.php', 'POST', [
    'action'            => 'create',
    'stasiun_id'        => 1,
    'kategori_gangguan' => 'Keamanan & Fisik Unit',
    'judul'             => '[TEST-FORM] Lampu kanopi SPKLU redup',
    'deskripsi'         => 'Penerangan area parkir pengisian daya SPKLU Mall Malioboro berkedip pada malam hari.',
    'prioritas'         => 'RENDAH',
], $mit['cookies'], ['X-CSRF-Token: ' . $mit['csrf']]);
$mitraTicketId = (int) ($mitraCreateOk['json']['ticket']['gangguan_id'] ?? 0);
assert_form_test($mitraCreateOk['status'] === 201 && $mitraTicketId > 0, 'Mitra berhasil membuat tiket pada stasiun properti miliknya');

echo "=== SUITE 3: EDIT RBAC, TECHNICIAN ASSIGNMENT & STRICT WORKFLOW ===\n";
// Teknisi MUST NOT edit base ticket info
$tekEditDenied = http_req_json('api/tickets.php', 'POST', [
    'action'            => 'edit',
    'gangguan_id'       => $ticket1Id,
    'stasiun_id'        => 1,
    'kategori_gangguan' => 'Lainnya',
    'judul'             => 'Judul diubah teknisi tanpa izin',
    'deskripsi'         => 'Teknisi tidak boleh mengubah informasi dasar laporan.',
    'prioritas'         => 'RENDAH',
], $tek['cookies'], ['X-CSRF-Token: ' . $tek['csrf']]);
assert_form_test($tekEditDenied['status'] === 403, 'RBAC: Teknisi ditolak (403) saat mencoba mengubah judul/identitas laporan dasar');

// Petugas can edit their own ticket while status is MENUNGGU
$petEditOwn = http_req_json('api/tickets.php', 'POST', [
    'action'            => 'edit',
    'gangguan_id'       => $ticket1Id,
    'stasiun_id'        => 1,
    'kategori_gangguan' => 'Konektor & Kabel',
    'judul'             => '[TEST-FORM] Konektor CCS2 longgar pada slot A (Diperbarui)',
    'deskripsi'         => 'Pengunci mekanis konektor CCS2 nomor 1 longgar dan perlu penggantian pegas pengunci.',
    'prioritas'         => 'TINGGI',
], $pet['cookies'], ['X-CSRF-Token: ' . $pet['csrf']]);
assert_form_test(
    $petEditOwn['status'] === 200
    && strpos((string) ($petEditOwn['json']['ticket']['judul'] ?? ''), '(Diperbarui)') !== false,
    'Petugas dapat mengedit tiket miliknya selama berstatus MENUNGGU'
);

// Direct jump MENUNGGU -> SELESAI must be rejected
$illegalJump = http_req_json('api/tickets.php', 'POST', [
    'action'              => 'progress',
    'gangguan_id'         => $ticket1Id,
    'status_penanganan'   => 'SELESAI',
    'tindakan_perbaikan'  => 'Langsung lompat selesai',
], $tek['cookies'], ['X-CSRF-Token: ' . $tek['csrf']]);
assert_form_test(in_array($illegalJump['status'], [403, 422], true), 'Workflow menolak perubahan status sembarangan MENUNGGU -> SELESAI');

// Petugas cannot assign technician
$petAssignDenied = http_req_json('api/tickets.php', 'POST', [
    'action'            => 'assign',
    'gangguan_id'       => $ticket1Id,
    'teknisi_id'        => 3,
    'catatan_penugasan' => 'Coba tugaskan',
], $pet['cookies'], ['X-CSRF-Token: ' . $pet['csrf']]);
assert_form_test($petAssignDenied['status'] === 403, 'RBAC: Non-operator ditolak (403) saat menugaskan teknisi');

// Operator assigns teknisi_id=3 (teknisi.demo@chargekita.id) -> status becomes DITUGASKAN
$opAssign = http_req_json('api/tickets.php', 'POST', [
    'action'            => 'assign',
    'gangguan_id'       => $ticket1Id,
    'teknisi_id'        => 3,
    'catatan_penugasan' => 'Bawa suku cadang pegas pengunci konektor CCS2 ke Mall Malioboro.',
], $op['cookies'], ['X-CSRF-Token: ' . $op['csrf']]);
assert_form_test(
    $opAssign['status'] === 200
    && ($opAssign['json']['ticket']['status_penanganan'] ?? '') === 'DITUGASKAN'
    && (int) ($opAssign['json']['ticket']['teknisi_id'] ?? 0) === 3
    && !empty($opAssign['json']['ticket']['waktu_penugasan']),
    'Operator berhasil menugaskan teknisi aktif -> status DITUGASKAN & waktu_penugasan tercatat'
);

// Once DITUGASKAN, Petugas cannot overwrite base report anymore
$petEditAfterAssign = http_req_json('api/tickets.php', 'POST', [
    'action'            => 'edit',
    'gangguan_id'       => $ticket1Id,
    'stasiun_id'        => 1,
    'kategori_gangguan' => 'Konektor & Kabel',
    'judul'             => 'Coba ubah setelah ditugaskan',
    'deskripsi'         => 'Percobaan edit petugas saat tiket sudah ditugaskan.',
    'prioritas'         => 'RENDAH',
], $pet['cookies'], ['X-CSRF-Token: ' . $pet['csrf']]);
assert_form_test(in_array($petEditAfterAssign['status'], [403, 422], true), 'Petugas tidak dapat mengubah laporan setelah status bukan MENUNGGU');

// Teknisi transitions DITUGASKAN -> DIPROSES
$tekStart = http_req_json('api/tickets.php', 'POST', [
    'action'              => 'progress',
    'gangguan_id'         => $ticket1Id,
    'status_penanganan'   => 'DIPROSES',
    'catatan_pemeriksaan' => 'Pegas pengunci konektor CCS2 aus dan sedang dilakukan penggantian modul.',
], $tek['cookies'], ['X-CSRF-Token: ' . $tek['csrf']]);
assert_form_test(
    $tekStart['status'] === 200
    && ($tekStart['json']['ticket']['status_penanganan'] ?? '') === 'DIPROSES'
    && !empty($tekStart['json']['ticket']['waktu_mulai_tangani']),
    'Teknisi berhasil memperbarui progres DITUGASKAN -> DIPROSES & waktu_mulai_tangani tercatat'
);

// Teknisi transitions DIPROSES -> SELESAI without tindakan_perbaikan -> rejected 422
$tekFinishMissingAction = http_req_json('api/tickets.php', 'POST', [
    'action'            => 'progress',
    'gangguan_id'       => $ticket1Id,
    'status_penanganan' => 'SELESAI',
], $tek['cookies'], ['X-CSRF-Token: ' . $tek['csrf']]);
assert_form_test($tekFinishMissingAction['status'] === 422, 'Penyelesaian tiket tanpa tindakan perbaikan ditolak 422');

// Teknisi transitions DIPROSES -> SELESAI with repair action & repair photo
$tekFinish = http_req_multipart('api/tickets.php', [
    'action'              => 'progress',
    'gangguan_id'         => (string) $ticket1Id,
    'status_penanganan'   => 'SELESAI',
    'catatan_pemeriksaan' => 'Pegas pengunci konektor CCS2 aus terverifikasi.',
    'tindakan_perbaikan'  => 'Mengganti unit latch CCS2 baru dan melakukan uji beban 50 kW normal.',
], [
    'lampiran_perbaikan' => [
        'filename' => 'hasil-perbaikan.png',
        'mime'     => 'image/png',
        'bytes'    => $validPngBytes,
    ],
], $tek['cookies'], $tek['csrf']);
assert_form_test(
    $tekFinish['status'] === 200
    && ($tekFinish['json']['ticket']['status_penanganan'] ?? '') === 'SELESAI'
    && !empty($tekFinish['json']['ticket']['waktu_selesai'])
    && !empty($tekFinish['json']['ticket']['lampiran_perbaikan']),
    'Teknisi berhasil menyelesaikan tiket DIPROSES -> SELESAI dengan waktu_selesai, catatan, dan foto perbaikan'
);

// Re-mutating a SELESAI ticket back to MENUNGGU is rejected
$reopenDenied = http_req_json('api/tickets.php', 'POST', [
    'action'            => 'progress',
    'gangguan_id'       => $ticket1Id,
    'status_penanganan' => 'MENUNGGU',
], $tek['cookies'], ['X-CSRF-Token: ' . $tek['csrf']]);
assert_form_test($reopenDenied['status'] === 422, 'Tiket berstatus SELESAI terkunci dari perubahan status mundur sembarangan (422)');

echo "=== SUITE 4: STATION, BATTERY SWAP, PERSONEL & MITRA UNIFIED CRUD ===\n";
// Invalid coordinates rejected on api/stations.php
$badCoordStation = http_req_json('api/stations.php', 'POST', [
    'nama_stasiun'        => 'SPKLU Koordinat Salah',
    'jenis_stasiun'       => 'SPKLU',
    'alamat'              => 'Jl. Uji Koordinat No. 1',
    'kota'                => 'Kota Yogyakarta',
    'latitude'            => '125.999',
    'longitude'           => '299.111',
    'status_operasional'  => 'AKTIF',
    'status_ketersediaan' => 'TERSEDIA',
    'mitra_id'            => 1,
], $op['cookies'], ['X-CSRF-Token: ' . $op['csrf']]);
assert_form_test($badCoordStation['status'] === 422, 'Validasi server menolak koordinat GPS di luar rentang valid (-90..90 / -180..180)');

// Create full 9-field station
$uniqSuffix = substr(bin2hex(random_bytes(3)), 0, 6);
$stName = "SPKLU Lempuyangan Uji {$uniqSuffix}";
$createStation = http_req_json('api/stations.php', 'POST', [
    'nama_stasiun'        => $stName,
    'jenis_stasiun'       => 'SPKLU',
    'alamat'              => 'Jl. Lempuyangan No. 14, Bausasran, Danurejan',
    'kota'                => 'Kota Yogyakarta',
    'latitude'            => -7.790312,
    'longitude'           => 110.375612,
    'status_operasional'  => 'AKTIF',
    'status_ketersediaan' => 'TERSEDIA',
    'mitra_id'            => 1,
    'kapasitas'           => 'CCS2 Fast (60 kW)',
], $op['cookies'], ['X-CSRF-Token: ' . $op['csrf']]);
$newStationCode = (string) ($createStation['json']['station']['code'] ?? '');
assert_form_test(
    $createStation['status'] === 201 && $newStationCode !== '',
    'Operator berhasil membuat stasiun baru dengan 9 field lengkap tersinkronisasi ke MariaDB'
);

// Edit full 9-field station
$editStation = http_req_json('api/stations.php', 'PUT', [
    'code'                => $newStationCode,
    'nama_stasiun'        => $stName . ' Rev',
    'jenis_stasiun'       => 'SPKLU',
    'alamat'              => 'Jl. Lempuyangan No. 16, Danurejan',
    'kota'                => 'Kota Yogyakarta',
    'latitude'            => -7.790450,
    'longitude'           => 110.375700,
    'status_operasional'  => 'PERAWATAN',
    'status_ketersediaan' => 'PERAWATAN',
    'mitra_id'            => 1,
    'kapasitas'           => 'CCS2 Fast (60 kW)',
], $op['cookies'], ['X-CSRF-Token: ' . $op['csrf']]);
assert_form_test(
    $editStation['status'] === 200
    && ($editStation['json']['station']['status'] ?? '') === 'Perawatan',
    'Operator berhasil mengedit seluruh atribut stasiun dan menyinkronkan status operasional'
);

// Battery Swap create + edit + mandatory CSRF check
$swapNoCsrf = http_req_json('api/battery_swap.php', 'POST', [
    'nama'   => 'Swap Tanpa CSRF',
    'alamat' => 'Jl. Kaliurang',
], $op['cookies']);
assert_form_test($swapNoCsrf['status'] === 403, 'Battery Swap POST tanpa CSRF token ditolak 403');

$swapName = "Battery Swap Denggung Uji {$uniqSuffix}";
$createSwap = http_req_json('api/battery_swap.php', 'POST', [
    'nama'                => $swapName,
    'alamat'              => 'Jl. Magelang KM 9, Tridadi',
    'kecamatan'           => 'Sleman',
    'kabupaten'           => 'Kabupaten Sleman',
    'provinsi'            => 'DI Yogyakarta',
    'kode_pos'            => '55511',
    'latitude'            => -7.716500,
    'longitude'           => 110.355400,
    'status'              => 'aktif',
    'status_ketersediaan' => 'TERSEDIA',
    'mitra_id'            => 2,
], $op['cookies'], ['X-CSRF-Token: ' . $op['csrf']]);
$newSwapId = (int) ($createSwap['json']['station']['id'] ?? 0);
assert_form_test($createSwap['status'] === 201 && $newSwapId > 0, 'Operator berhasil menambah lokasi Battery Swap baru ke MariaDB');

$editSwap = http_req_json('api/battery_swap.php', 'PUT', [
    'id'                  => $newSwapId,
    'nama'                => $swapName . ' Updated',
    'alamat'              => 'Jl. Magelang KM 9.2, Tridadi',
    'kecamatan'           => 'Sleman',
    'kabupaten'           => 'Kabupaten Sleman',
    'kode_pos'            => '55511',
    'latitude'            => -7.716800,
    'longitude'           => 110.355600,
    'status'              => 'maintenance',
    'status_ketersediaan' => 'PERAWATAN',
    'mitra_id'            => 2,
], $op['cookies'], ['X-CSRF-Token: ' . $op['csrf']]);
assert_form_test(
    $editSwap['status'] === 200
    && ($editSwap['json']['station']['status'] ?? '') === 'maintenance',
    'Operator berhasil mengedit lokasi Battery Swap secara penuh'
);

// Personel & Mitra API RBAC
$mitraEditOwn = http_req_json('api/personel_mitra.php', 'POST', [
    'entity'        => 'mitra',
    'action'        => 'update',
    'mitra_id'      => 1,
    'nama_mitra'    => 'Mitra Malioboro [DEMO PENGUJIAN]',
    'jenis_mitra'   => 'Pusat Perbelanjaan',
    'kontak_mitra'  => '0274-550101',
    'email_mitra'   => 'mitra.demo@chargekita.id',
    'alamat_kantor' => 'Jl. Malioboro, Kota Yogyakarta',
], $mit['cookies'], ['X-CSRF-Token: ' . $mit['csrf']]);
assert_form_test($mitraEditOwn['status'] === 200, 'Mitra dapat memperbarui profil lokasinya sendiri melalui form reusable');

$mitraEditOther = http_req_json('api/personel_mitra.php', 'POST', [
    'entity'     => 'mitra',
    'action'     => 'update',
    'mitra_id'   => 2,
    'nama_mitra' => 'Bajak Mitra Lain',
], $mit['cookies'], ['X-CSRF-Token: ' . $mit['csrf']]);
assert_form_test($mitraEditOther['status'] === 403, 'Mitra ditolak (403) saat mencoba mengedit profil mitra lain');

// Audit trail verification in riwayat_aktivitas via Riwayat & Laporan CSV export
$ctxCsv = stream_context_create([
    'http' => [
        'method'        => 'GET',
        'header'        => "Host: localhost\r\nCookie: CHARGEKITA_SESSID={$op['sid']}",
        'ignore_errors' => true,
    ],
]);
$csvBody = (string) @file_get_contents('http://127.0.0.1/riwayat-laporan.php?tab=aktivitas&export=csv', false, $ctxCsv);
assert_form_test(
    strpos($csvBody, 'LAPOR_GANGGUAN') !== false
    && strpos($csvBody, 'PENUGASAN_TEKNISI') !== false
    && strpos($csvBody, 'SELESAIKAN_GANGGUAN') !== false,
    'Audit trail mencatat seluruh siklus tiket (lapor, penugasan, penyelesaian) pada riwayat_aktivitas'
);

// Clean up test records so live demo data stays tidy
if (!empty($ticket1['lampiran_foto']) && is_file($webRoot . '/' . $ticket1['lampiran_foto'])) {
    @unlink($webRoot . '/' . $ticket1['lampiran_foto']);
}
if (!empty($tekFinish['json']['ticket']['lampiran_perbaikan']) && is_file($webRoot . '/' . $tekFinish['json']['ticket']['lampiran_perbaikan'])) {
    @unlink($webRoot . '/' . $tekFinish['json']['ticket']['lampiran_perbaikan']);
}
if ($ticket1Id > 0) {
    http_req_json('api/tickets.php', 'POST', ['action' => 'delete_test', 'gangguan_id' => $ticket1Id], $op['cookies'], ['X-CSRF-Token: ' . $op['csrf']]);
}
if ($mitraTicketId > 0) {
    http_req_json('api/tickets.php', 'POST', ['action' => 'delete_test', 'gangguan_id' => $mitraTicketId], $op['cookies'], ['X-CSRF-Token: ' . $op['csrf']]);
}
if ($newStationCode !== '') {
    http_req_json('api/stations.php?code=' . rawurlencode($newStationCode), 'DELETE', [], $op['cookies'], ['X-CSRF-Token: ' . $op['csrf']]);
}
if ($newSwapId > 0) {
    http_req_json('api/battery_swap.php', 'DELETE', ['id' => $newSwapId], $op['cookies'], ['X-CSRF-Token: ' . $op['csrf']]);
}

echo "\nFORMS_WORKFLOW_SUMMARY: {$passed} passed, " . count($failures) . " failed.\n";
if (!empty($failures)) {
    foreach ($failures as $f) {
        echo "  - FAIL: {$f}\n";
    }
    exit(1);
}
exit(0);
