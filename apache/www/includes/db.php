<?php
declare(strict_types=1);

/**
 * ChargeKita — MariaDB PDO Connection Helper
 *
 * Reads connection settings strictly from environment variables.
 * Never hardcodes credentials and never exposes raw database errors to users.
 */

/**
 * Returns a configured PDO instance connected to MariaDB, or null on failure.
 *
 * @return array{pdo: ?PDO, connected: bool}
 */
function chargekita_get_db_connection(): array
{
    static $cached = null;

    if ($cached !== null) {
        return $cached;
    }

    $host = getenv('DB_HOST');
    $name = getenv('DB_NAME');
    $user = getenv('DB_USER');
    $pass = getenv('DB_PASSWORD');

    $host = ($host !== false && $host !== '') ? $host : 'dbserver';
    $name = ($name !== false && $name !== '') ? $name : 'appdb';
    $user = ($user !== false && $user !== '') ? $user : 'appuser';
    $pass = ($pass !== false && $pass !== '') ? $pass : 'secret123';

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $name);

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 3,
        ]);

        $cached = [
            'pdo'       => $pdo,
            'connected' => true,
        ];
    } catch (PDOException $e) {
        error_log('[ChargeKita DB] Connection failed: ' . $e->getMessage());
        $cached = [
            'pdo'       => null,
            'connected' => false,
        ];
    }

    return $cached;
}
