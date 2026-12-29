<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';

function getDbConnection(): PDO
{
    $conn = chargekita_get_db_connection();
    if (!$conn['connected'] || !$conn['pdo'] instanceof PDO) {
        throw new RuntimeException('Koneksi ke basis data MariaDB tidak tersedia.');
    }

    $pdo = $conn['pdo'];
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
            latitude DECIMAL(10, 7) NOT NULL,
            longitude DECIMAL(10, 7) NOT NULL,
            partner VARCHAR(120) NOT NULL DEFAULT '',
            capacity VARCHAR(60) NOT NULL DEFAULT '2 konektor',
            status ENUM('Tersedia', 'Digunakan', 'Offline', 'Perawatan') NOT NULL DEFAULT 'Tersedia',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    $count = (int) $pdo->query("SELECT COUNT(*) FROM ck_stations")->fetchColumn();
    if ($count === 0) {
        $seed = [
            ['SPK-01', 'SPKLU Mall Malioboro', 'SPKLU', -7.7928000, 110.3658000, 'Mitra Malioboro', '3 konektor', 'Tersedia'],
            ['SPK-02', 'SPKLU Kawasan Kaliurang', 'SPKLU', -7.6875000, 110.4142000, 'Mitra Kaliurang & Sleman', '2 konektor', 'Digunakan'],
            ['SPK-03', 'SPKLU Ringroad Utara', 'SPKLU', -7.7584000, 110.3980000, 'Mitra Kaliurang & Sleman', '2 konektor', 'Offline'],
            ['SWP-01', 'Battery Swap Hub Seturan', 'BATTERY_SWAP', -7.7681000, 110.4095000, 'Mitra Kaliurang & Sleman', '12 slot', 'Tersedia'],
            ['SWP-02', 'Battery Swap Stasiun Tugu', 'BATTERY_SWAP', -7.7892000, 110.3635000, 'Mitra Malioboro', '10 slot', 'Perawatan'],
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
