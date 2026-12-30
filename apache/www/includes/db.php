<?php
declare(strict_types=1);

function chargekita_read_env_string(string $key, string $default = ''): string
{
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    if (isset($_ENV[$key]) && is_string($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    return $default;
}

function chargekita_resolve_db_password(): string
{
    $envPass = chargekita_read_env_string('DB_PASSWORD', '');
    if ($envPass !== '') {
        return $envPass;
    }

    $secretFile = chargekita_read_env_string('DB_PASSWORD_FILE', '/run/secrets/db_app_password');
    if ($secretFile !== '' && is_readable($secretFile)) {
        $raw = @file_get_contents($secretFile);
        if (is_string($raw)) {
            return trim($raw);
        }
    }

    return 'secret123';
}

function chargekita_get_db_connection(bool $forceRefresh = false): array
{
    static $cached = null;
    static $cachedKey = '';

    $host = chargekita_read_env_string('DB_HOST', 'dbserver');
    $port = chargekita_read_env_string('DB_PORT', '3306');
    $name = chargekita_read_env_string('DB_NAME', 'chargekita');
    $user = chargekita_read_env_string('DB_USER', 'appuser');
    $pass = chargekita_resolve_db_password();

    $connKey = "{$host}:{$port}/{$name}@{$user}";
    if (!$forceRefresh && $cached !== null && $cachedKey === $connKey) {
        return $cached;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 4,
        ]);

        $cachedKey = $connKey;
        $cached = [
            'pdo'       => $pdo,
            'connected' => true,
        ];
    } catch (PDOException $e) {
        error_log('[ChargeKita DB] Connection failed: ' . $e->getMessage());
        $cachedKey = $connKey;
        $cached = [
            'pdo'       => null,
            'connected' => false,
        ];
    }

    return $cached;
}
