<?php

declare(strict_types=1);

function env_value(string $key, string $default): string
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = env_value('DB_HOST', 'db');
    $name = env_value('DB_NAME', 'crud_app');
    $user = env_value('DB_USER', 'crud_user');
    $pass = env_value('DB_PASS', 'crud_pass');
    $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";

    for ($attempt = 1; $attempt <= 10; $attempt++) {
        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            ensure_schema($pdo);
            return $pdo;
        } catch (PDOException $exception) {
            if ($attempt === 10) {
                throw $exception;
            }

            usleep(500000);
        }
    }

    throw new RuntimeException('Không thể kết nối database.');
}

function ensure_schema(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            sku VARCHAR(50) NOT NULL UNIQUE,
            price DECIMAL(12, 2) NOT NULL DEFAULT 0,
            quantity INT NOT NULL DEFAULT 0,
            description TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}
