<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Safely escapes output for HTML contexts.
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Formats an integer count for Indonesian locale display.
 */
function format_count(int $count): string
{
    return number_format($count, 0, ',', '.');
}

/**
 * Fetches public homepage summary metrics from MariaDB using SELECT COUNT(*).
 *
 * Strictly read-only. Never queries personal data from `personel`.
 * Gracefully falls back to 0 when tables are empty, not yet initialized,
 * or when the database server is temporarily unreachable.
 *
 * @return array{
 *     total_stasiun: int,
 *     total_spklu: int,
 *     total_battery_swap: int,
 *     total_mitra: int,
 *     db_connected: bool,
 *     schema_ready: bool,
 *     has_data: bool,
 *     status_label: string,
 *     status_detail: string
 * }
 */
function chargekita_get_homepage_stats(): array
{
    $stats = [
        'total_stasiun'      => 0,
        'total_spklu'        => 0,
        'total_battery_swap' => 0,
        'total_mitra'        => 0,
        'db_connected'       => false,
        'schema_ready'       => false,
        'has_data'           => false,
        'status_label'       => 'Mode Fallback',
        'status_detail'      => 'Koneksi database sedang tidak tersedia. Menampilkan nilai default sementara.',
    ];

    $conn = chargekita_get_db_connection();
    if (!$conn['connected'] || !$conn['pdo'] instanceof PDO) {
        return $stats;
    }

    $pdo = $conn['pdo'];
    $stats['db_connected'] = true;

    try {
        $stmtTotal = $pdo->query('SELECT COUNT(*) AS total FROM stasiun');
        $stats['total_stasiun'] = (int) ($stmtTotal->fetch()['total'] ?? 0);

        $stmtSpklu = $pdo->prepare('SELECT COUNT(*) AS total FROM stasiun WHERE jenis_stasiun = :jenis');
        $stmtSpklu->execute([':jenis' => 'SPKLU']);
        $stats['total_spklu'] = (int) ($stmtSpklu->fetch()['total'] ?? 0);

        $stmtSwap = $pdo->prepare('SELECT COUNT(*) AS total FROM stasiun WHERE jenis_stasiun = :jenis');
        $stmtSwap->execute([':jenis' => 'BATTERY_SWAP']);
        $stats['total_battery_swap'] = (int) ($stmtSwap->fetch()['total'] ?? 0);

        $stmtMitra = $pdo->query('SELECT COUNT(*) AS total FROM mitra_lokasi');
        $stats['total_mitra'] = (int) ($stmtMitra->fetch()['total'] ?? 0);

        $stats['schema_ready'] = true;
        $stats['has_data'] = ($stats['total_stasiun'] > 0 || $stats['total_mitra'] > 0);

        if ($stats['has_data']) {
            $stats['status_label'] = 'Terhubung ke MariaDB';
            $stats['status_detail'] = 'Ringkasan data ditarik langsung dari tabel stasiun dan mitra_lokasi.';
        } else {
            $stats['status_label'] = 'Terhubung · Data Belum Tersedia';
            $stats['status_detail'] = 'Koneksi database aktif, namun belum ada entri stasiun atau mitra yang tercatat.';
        }
    } catch (PDOException $e) {
        error_log('[ChargeKita DB] Query failed (schema may not be initialized): ' . $e->getMessage());
        $stats['schema_ready'] = false;
        $stats['status_label'] = 'Terhubung · Menunggu Skema Data';
        $stats['status_detail'] = 'Server MariaDB aktif, namun tabel ChargeKita belum diinisialisasi pada database ini.';
    }

    return $stats;
}
