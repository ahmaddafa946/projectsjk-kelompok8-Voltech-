<?php
declare(strict_types=1);

function getDbConnection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'dbserver';
    $db   = getenv('DB_NAME') ?: 'appdb';
    $user = getenv('DB_USER') ?: 'appuser';
    $pass = getenv('DB_PASSWORD');
    $pass = ($pass !== false) ? $pass : '';

    $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    ensureSchemaAndSeed($pdo);
    return $pdo;
}

function ensureSchemaAndSeed(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ck_stations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(20) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL,
            category ENUM('SPKLU', 'BATTERY_SWAP') NOT NULL DEFAULT 'SPKLU',
            latitude DECIMAL(10, 4) NOT NULL,
            longitude DECIMAL(10, 4) NOT NULL,
            partner VARCHAR(120) NOT NULL DEFAULT '',
            capacity VARCHAR(60) NOT NULL DEFAULT '1 konektor',
            status ENUM('Tersedia', 'Digunakan', 'Offline', 'Perawatan') NOT NULL DEFAULT 'Tersedia',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $count = (int) $pdo->query("SELECT COUNT(*) FROM ck_stations")->fetchColumn();
    if ($count === 0) {
        $seed = [
            ['SPK-01', 'Mall Malioboro', 'SPKLU', -7.7928, 110.3658, 'Mall Malioboro', '3 konektor', 'Tersedia'],
            ['SPK-02', 'Kawasan Kaliurang', 'SPKLU', -7.6875, 110.4142, 'Kawasan Kaliurang', '2 konektor', 'Digunakan'],
            ['SPK-03', 'Ringroad Utara', 'SPKLU', -7.7584, 110.3980, 'Ringroad Utara', '2 konektor', 'Offline'],
            ['SWP-01', 'Hub Seturan', 'BATTERY_SWAP', -7.7681, 110.4095, 'Hub Seturan', '12 slot', 'Tersedia'],
            ['SWP-02', 'Stasiun Tugu', 'BATTERY_SWAP', -7.7892, 110.3635, 'Stasiun Tugu', '10 slot', 'Perawatan'],
        ];

        $stmt = $pdo->prepare("
            INSERT INTO ck_stations (code, name, category, latitude, longitude, partner, capacity, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($seed as $row) {
            $stmt->execute($row);
        }
    }
}
