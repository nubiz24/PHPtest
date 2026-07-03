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
                PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
            ]);

            ensure_schema($pdo);
            seed_products($pdo);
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

function seed_products(PDO $pdo): void
{
    $products = [
        ['Laptop văn phòng', 'LAP-001', 14500000, 8, 'Máy tính xách tay cho công việc hằng ngày.'],
        ['Chuột không dây', 'MOU-002', 250000, 35, 'Chuột bluetooth nhỏ gọn.'],
        ['Bàn phím cơ', 'KEY-003', 890000, 14, 'Bàn phím cơ layout TKL.'],
        ['Màn hình 24 inch', 'MON-004', 3200000, 11, 'Màn hình IPS Full HD phù hợp làm việc văn phòng.'],
        ['Tai nghe chống ồn', 'AUD-005', 1250000, 6, 'Tai nghe không dây có micro dùng cho họp trực tuyến.'],
        ['Ổ cứng SSD 1TB', 'SSD-006', 1890000, 19, 'SSD NVMe tốc độ cao cho laptop và máy bàn.'],
        ['USB-C Hub 7 cổng', 'HUB-007', 690000, 4, 'Hub mở rộng HDMI, USB-A, USB-C và khe đọc thẻ.'],
        ['Webcam Full HD', 'CAM-008', 780000, 9, 'Webcam 1080p có micro tích hợp.'],
        ['Ghế công thái học', 'CHA-009', 2650000, 3, 'Ghế lưng lưới hỗ trợ ngồi làm việc lâu.'],
        ['Bàn nâng hạ', 'DES-010', 5200000, 2, 'Bàn làm việc chỉnh độ cao bằng điện.'],
        ['Router Wi-Fi 6', 'NET-011', 1590000, 7, 'Router Wi-Fi 6 cho văn phòng nhỏ.'],
        ['Máy in laser', 'PRN-012', 3490000, 5, 'Máy in laser trắng đen tiết kiệm mực.'],
        ['Pin sạc dự phòng', 'PWR-013', 590000, 22, 'Pin 20.000 mAh hỗ trợ sạc nhanh.'],
        ['Đèn bàn LED', 'LGT-014', 420000, 16, 'Đèn bàn LED có chỉnh nhiệt độ màu.'],
        ['Cáp HDMI 2m', 'CAB-015', 150000, 40, 'Cáp HDMI bọc dù dài 2 mét.'],
        ['Micro thu âm USB', 'MIC-016', 980000, 0, 'Micro condenser USB cho podcast và họp online.'],
        ['Máy chiếu mini', 'PRJ-017', 4100000, 1, 'Máy chiếu nhỏ gọn cho phòng họp.'],
        ['Giá đỡ laptop', 'STD-018', 360000, 28, 'Giá đỡ nhôm gấp gọn, hỗ trợ tản nhiệt.'],
    ];

    $statement = $pdo->prepare(
        'INSERT INTO products (name, sku, price, quantity, description)
         VALUES (:name, :sku, :price, :quantity, :description)
         ON DUPLICATE KEY UPDATE
            name = IF(name LIKE "%Ã%" OR name LIKE "%Â%" OR name LIKE "%Ä%" OR name LIKE "%á»%" OR name LIKE "%áº%", VALUES(name), name),
            description = IF(description LIKE "%Ã%" OR description LIKE "%Â%" OR description LIKE "%Ä%" OR description LIKE "%á»%" OR description LIKE "%áº%", VALUES(description), description)'
    );

    foreach ($products as [$name, $sku, $price, $quantity, $description]) {
        $statement->execute([
            'name' => $name,
            'sku' => $sku,
            'price' => $price,
            'quantity' => $quantity,
            'description' => $description,
        ]);
    }
}
