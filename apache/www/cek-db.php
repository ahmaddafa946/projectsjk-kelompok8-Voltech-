<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$conn = chargekita_get_db_connection(true);

if ($conn['connected'] && $conn['pdo'] instanceof PDO) {
    try {
        $stmt = $conn['pdo']->query('SELECT NOW() AS db_time, DATABASE() AS db_name');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        http_response_code(200);
        echo '<h1>Koneksi ke MariaDB BERHASIL</h1>';
        echo '<p>Database aktif: ' . htmlspecialchars((string) ($row['db_name'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>';
        echo '<p>Waktu server database: ' . htmlspecialchars((string) ($row['db_time'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>';
        exit;
    } catch (PDOException $e) {
        error_log('[ChargeKita Healthcheck] Query failed: ' . $e->getMessage());
    }
}

http_response_code(503);
echo '<h1>Koneksi ke MariaDB GAGAL</h1>';
echo '<p>Layanan basis data sedang tidak dapat dijangkau.</p>';
