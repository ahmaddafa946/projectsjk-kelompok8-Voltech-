<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/form_helpers.php';

$authUser = require_role(['OPERATOR_PUSAT', 'MITRA']);
$userRole = (string) $authUser['role'];
$ownMitraId = isset($authUser['mitra_id']) && $authUser['mitra_id'] !== null ? (int) $authUser['mitra_id'] : 0;

$conn = chargekita_get_db_connection();
if (!$conn['connected'] || !$conn['pdo'] instanceof PDO) {
    ck_api_json_response(['ok' => false, 'error' => 'Koneksi MariaDB sedang tidak tersedia.'], 503);
}
$pdo = $conn['pdo'];

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        if ($userRole === 'MITRA') {
            $stmt = $pdo->prepare('SELECT mitra_id, nama_mitra, jenis_mitra, kontak_mitra, email_mitra, alamat_kantor FROM mitra_lokasi WHERE mitra_id = :mid LIMIT 1');
            $stmt->execute([':mid' => $ownMitraId]);
            $mitraRow = $stmt->fetch();
            ck_api_json_response([
                'ok'    => true,
                'mitra' => $mitraRow ? [$mitraRow] : [],
            ]);
        }

        $mitraList = $pdo->query(
            'SELECT m.mitra_id, m.nama_mitra, m.jenis_mitra, m.kontak_mitra, m.email_mitra, m.alamat_kantor,
                    COUNT(s.stasiun_id) AS total_stasiun
             FROM mitra_lokasi m
             LEFT JOIN stasiun s ON s.mitra_id = m.mitra_id
             GROUP BY m.mitra_id, m.nama_mitra, m.jenis_mitra, m.kontak_mitra, m.email_mitra, m.alamat_kantor
             ORDER BY m.mitra_id ASC'
        )->fetchAll();

        $personelList = $pdo->query(
            'SELECT personel_id, nama_personel, email, COALESCE(no_telepon, "") AS no_telepon, peran, status_aktif
             FROM personel
             ORDER BY personel_id ASC'
        )->fetchAll();

        ck_api_json_response([
            'ok'       => true,
            'mitra'    => $mitraList,
            'personel' => $personelList,
        ]);
    }

    if ($method !== 'POST') {
        ck_api_json_response(['ok' => false, 'error' => 'Metode HTTP tidak didukung.'], 405);
    }

    $input = ck_api_read_input();
    ck_api_require_csrf($input);

    $entity = strtolower(trim((string) ($input['entity'] ?? '')));
    $action = strtolower(trim((string) ($input['action'] ?? 'create')));

    // =========================================================================
    // ENTITY: PERSONEL (OPERATOR_PUSAT ONLY)
    // =========================================================================
    if ($entity === 'personel') {
        if ($userRole !== 'OPERATOR_PUSAT') {
            ck_api_json_response(['ok' => false, 'error' => 'Hanya Operator Pusat yang dapat mengelola data personel.'], 403);
        }

        $nama = trim((string) ($input['nama_personel'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $telepon = trim((string) ($input['no_telepon'] ?? ''));
        $peran = strtoupper(trim((string) ($input['peran'] ?? '')));
        $statusAktif = isset($input['status_aktif']) ? ((int) $input['status_aktif'] === 1 ? 1 : 0) : 1;

        $errors = [];
        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 120) {
            $errors['nama_personel'] = 'Nama personel wajib diisi (3–120 karakter).';
        }
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Masukkan alamat email personel yang valid.';
        }
        if (!in_array($peran, ['OPERATOR_PUSAT', 'PETUGAS_LOKASI', 'TEKNISI'], true)) {
            $errors['peran'] = 'Pilih peran operasional yang valid.';
        }
        if (!empty($errors)) {
            ck_api_json_response(['ok' => false, 'error' => (string) reset($errors), 'errors' => $errors], 422);
        }

        if ($action === 'create') {
            $dup = $pdo->prepare('SELECT personel_id FROM personel WHERE LOWER(email) = :email LIMIT 1');
            $dup->execute([':email' => $email]);
            if ($dup->fetchColumn()) {
                ck_api_json_response(['ok' => false, 'error' => 'Email personel sudah terdaftar.', 'errors' => ['email' => 'Email sudah digunakan.']], 422);
            }

            $pdo->beginTransaction();
            $ins = $pdo->prepare(
                'INSERT INTO personel (nama_personel, email, no_telepon, peran, status_aktif)
                 VALUES (:nama, :email, :telp, :peran, :aktif)'
            );
            $ins->execute([
                ':nama'  => $nama,
                ':email' => $email,
                ':telp'  => $telepon !== '' ? $telepon : null,
                ':peran' => $peran,
                ':aktif' => $statusAktif,
            ]);
            $pid = (int) $pdo->lastInsertId();
            ck_record_activity($pdo, $authUser, null, 'TAMBAH_PERSONEL', sprintf('Menambahkan personel %s (%s).', $nama, $peran));
            $pdo->commit();

            $sel = $pdo->prepare('SELECT personel_id, nama_personel, email, COALESCE(no_telepon, "") AS no_telepon, peran, status_aktif FROM personel WHERE personel_id = :id');
            $sel->execute([':id' => $pid]);
            ck_api_json_response(['ok' => true, 'message' => 'Data personel berhasil ditambahkan.', 'personel' => $sel->fetch()], 201);
        }

        if ($action === 'update') {
            $pid = isset($input['personel_id']) ? (int) $input['personel_id'] : 0;
            if ($pid <= 0) {
                ck_api_json_response(['ok' => false, 'error' => 'ID personel tidak valid.'], 422);
            }

            $dup = $pdo->prepare('SELECT personel_id FROM personel WHERE LOWER(email) = :email AND personel_id <> :id LIMIT 1');
            $dup->execute([':email' => $email, ':id' => $pid]);
            if ($dup->fetchColumn()) {
                ck_api_json_response(['ok' => false, 'error' => 'Email sudah dipakai oleh personel lain.', 'errors' => ['email' => 'Email sudah digunakan.']], 422);
            }

            $pdo->beginTransaction();
            $upd = $pdo->prepare(
                'UPDATE personel
                 SET nama_personel = :nama, email = :email, no_telepon = :telp, peran = :peran, status_aktif = :aktif
                 WHERE personel_id = :id'
            );
            $upd->execute([
                ':nama'  => $nama,
                ':email' => $email,
                ':telp'  => $telepon !== '' ? $telepon : null,
                ':peran' => $peran,
                ':aktif' => $statusAktif,
                ':id'    => $pid,
            ]);
            ck_record_activity($pdo, $authUser, null, 'UBAH_PERSONEL', sprintf('Memperbarui data personel #%d %s (%s).', $pid, $nama, $peran));
            $pdo->commit();

            $sel = $pdo->prepare('SELECT personel_id, nama_personel, email, COALESCE(no_telepon, "") AS no_telepon, peran, status_aktif FROM personel WHERE personel_id = :id');
            $sel->execute([':id' => $pid]);
            ck_api_json_response(['ok' => true, 'message' => 'Data personel berhasil diperbarui.', 'personel' => $sel->fetch()]);
        }
    }

    // =========================================================================
    // ENTITY: MITRA LOKASI (OPERATOR_PUSAT OR OWN MITRA)
    // =========================================================================
    if ($entity === 'mitra') {
        $namaMitra = trim((string) ($input['nama_mitra'] ?? ''));
        $jenisMitra = trim((string) ($input['jenis_mitra'] ?? ''));
        $kontakMitra = trim((string) ($input['kontak_mitra'] ?? ''));
        $emailMitra = strtolower(trim((string) ($input['email_mitra'] ?? '')));
        $alamatKantor = trim((string) ($input['alamat_kantor'] ?? ''));

        $errors = [];
        if (mb_strlen($namaMitra) < 3 || mb_strlen($namaMitra) > 120) {
            $errors['nama_mitra'] = 'Nama mitra lokasi wajib diisi (3–120 karakter).';
        }
        if ($emailMitra !== '' && filter_var($emailMitra, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email_mitra'] = 'Format email mitra tidak valid.';
        }
        if (!empty($errors)) {
            ck_api_json_response(['ok' => false, 'error' => (string) reset($errors), 'errors' => $errors], 422);
        }

        if ($action === 'create') {
            if ($userRole !== 'OPERATOR_PUSAT') {
                ck_api_json_response(['ok' => false, 'error' => 'Hanya Operator Pusat yang dapat mendaftarkan mitra lokasi baru.'], 403);
            }

            $pdo->beginTransaction();
            $ins = $pdo->prepare(
                'INSERT INTO mitra_lokasi (nama_mitra, jenis_mitra, kontak_mitra, email_mitra, alamat_kantor)
                 VALUES (:nama, :jenis, :kontak, :email, :alamat)'
            );
            $ins->execute([
                ':nama'   => $namaMitra,
                ':jenis'  => $jenisMitra !== '' ? $jenisMitra : null,
                ':kontak' => $kontakMitra !== '' ? $kontakMitra : null,
                ':email'  => $emailMitra !== '' ? $emailMitra : null,
                ':alamat' => $alamatKantor !== '' ? $alamatKantor : null,
            ]);
            $mid = (int) $pdo->lastInsertId();
            ck_record_activity($pdo, $authUser, null, 'TAMBAH_MITRA', sprintf('Mendaftarkan mitra lokasi baru: %s (#%d).', $namaMitra, $mid));
            $pdo->commit();

            $sel = $pdo->prepare('SELECT mitra_id, nama_mitra, jenis_mitra, kontak_mitra, email_mitra, alamat_kantor FROM mitra_lokasi WHERE mitra_id = :id');
            $sel->execute([':id' => $mid]);
            ck_api_json_response(['ok' => true, 'message' => 'Mitra lokasi berhasil ditambahkan.', 'mitra' => $sel->fetch()], 201);
        }

        if ($action === 'update') {
            $mid = isset($input['mitra_id']) ? (int) $input['mitra_id'] : 0;
            if ($mid <= 0) {
                ck_api_json_response(['ok' => false, 'error' => 'ID mitra tidak valid.'], 422);
            }

            if ($userRole === 'MITRA' && $mid !== $ownMitraId) {
                ck_api_json_response(['ok' => false, 'error' => 'Anda tidak diizinkan mengubah profil mitra lokasi lain.'], 403);
            }

            $chk = $pdo->prepare('SELECT mitra_id FROM mitra_lokasi WHERE mitra_id = :id LIMIT 1');
            $chk->execute([':id' => $mid]);
            if (!$chk->fetchColumn()) {
                ck_api_json_response(['ok' => false, 'error' => 'Data mitra tidak ditemukan.'], 404);
            }

            $pdo->beginTransaction();
            $upd = $pdo->prepare(
                'UPDATE mitra_lokasi
                 SET nama_mitra = :nama, jenis_mitra = :jenis, kontak_mitra = :kontak, email_mitra = :email, alamat_kantor = :alamat
                 WHERE mitra_id = :id'
            );
            $upd->execute([
                ':nama'   => $namaMitra,
                ':jenis'  => $jenisMitra !== '' ? $jenisMitra : null,
                ':kontak' => $kontakMitra !== '' ? $kontakMitra : null,
                ':email'  => $emailMitra !== '' ? $emailMitra : null,
                ':alamat' => $alamatKantor !== '' ? $alamatKantor : null,
                ':id'     => $mid,
            ]);
            ck_record_activity($pdo, $authUser, null, 'UBAH_MITRA', sprintf('Memperbarui profil mitra lokasi #%d %s.', $mid, $namaMitra));
            $pdo->commit();

            $sel = $pdo->prepare('SELECT mitra_id, nama_mitra, jenis_mitra, kontak_mitra, email_mitra, alamat_kantor FROM mitra_lokasi WHERE mitra_id = :id');
            $sel->execute([':id' => $mid]);
            ck_api_json_response(['ok' => true, 'message' => 'Profil mitra lokasi berhasil diperbarui.', 'mitra' => $sel->fetch()]);
        }
    }

    ck_api_json_response(['ok' => false, 'error' => 'Entitas atau aksi tidak valid.'], 422);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[ChargeKita Personel/Mitra API] Error: ' . $e->getMessage());
    ck_api_json_response(['ok' => false, 'error' => 'Permintaan data personel/mitra tidak dapat diproses saat ini.'], 500);
}
