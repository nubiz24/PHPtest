CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  sku VARCHAR(50) NOT NULL UNIQUE,
  price DECIMAL(12, 2) NOT NULL DEFAULT 0,
  quantity INT NOT NULL DEFAULT 0,
  description TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO products (name, sku, price, quantity, description)
VALUES
  ('Laptop văn phòng', 'LAP-001', 14500000, 8, 'Máy tính xách tay cho công việc hằng ngày.'),
  ('Chuột không dây', 'MOU-002', 250000, 35, 'Chuột bluetooth nhỏ gọn.'),
  ('Bàn phím cơ', 'KEY-003', 890000, 14, 'Bàn phím cơ layout TKL.');
