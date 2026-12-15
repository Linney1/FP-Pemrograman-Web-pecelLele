<?php
declare(strict_types=1);

/**
 * Returns a singleton PDO connection to the DoksliLeleSungut database.
 * Connection parameters default to XAMPP local settings and can be overridden
 * via DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASS environment variables.
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $envHost = getenv('DB_HOST');
    $envPort = getenv('DB_PORT');
    $envName = getenv('DB_NAME');
    $envUser = getenv('DB_USER');
    $envPass = getenv('DB_PASS');

    $host = ($envHost !== false && $envHost !== '') ? $envHost : '127.0.0.1';
    $port = ($envPort !== false && $envPort !== '') ? $envPort : '3306';
    $name = ($envName !== false && $envName !== '') ? $envName : 'DoksliLeleSungut';
    $user = ($envUser !== false && $envUser !== '') ? $envUser : 'root';
    $pass = ($envPass !== false) ? $envPass : '';

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $name
    );

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}
