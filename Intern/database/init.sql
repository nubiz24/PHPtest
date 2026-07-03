SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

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
  ('Bàn phím cơ', 'KEY-003', 890000, 14, 'Bàn phím cơ layout TKL.'),
  ('Màn hình 24 inch', 'MON-004', 3200000, 11, 'Màn hình IPS Full HD phù hợp làm việc văn phòng.'),
  ('Tai nghe chống ồn', 'AUD-005', 1250000, 6, 'Tai nghe không dây có micro dùng cho họp trực tuyến.'),
  ('Ổ cứng SSD 1TB', 'SSD-006', 1890000, 19, 'SSD NVMe tốc độ cao cho laptop và máy bàn.'),
  ('USB-C Hub 7 cổng', 'HUB-007', 690000, 4, 'Hub mở rộng HDMI, USB-A, USB-C và khe đọc thẻ.'),
  ('Webcam Full HD', 'CAM-008', 780000, 9, 'Webcam 1080p có micro tích hợp.'),
  ('Ghế công thái học', 'CHA-009', 2650000, 3, 'Ghế lưng lưới hỗ trợ ngồi làm việc lâu.'),
  ('Bàn nâng hạ', 'DES-010', 5200000, 2, 'Bàn làm việc chỉnh độ cao bằng điện.'),
  ('Router Wi-Fi 6', 'NET-011', 1590000, 7, 'Router Wi-Fi 6 cho văn phòng nhỏ.'),
  ('Máy in laser', 'PRN-012', 3490000, 5, 'Máy in laser trắng đen tiết kiệm mực.'),
  ('Pin sạc dự phòng', 'PWR-013', 590000, 22, 'Pin 20.000 mAh hỗ trợ sạc nhanh.'),
  ('Đèn bàn LED', 'LGT-014', 420000, 16, 'Đèn bàn LED có chỉnh nhiệt độ màu.'),
  ('Cáp HDMI 2m', 'CAB-015', 150000, 40, 'Cáp HDMI bọc dù dài 2 mét.'),
  ('Micro thu âm USB', 'MIC-016', 980000, 0, 'Micro condenser USB cho podcast và họp online.'),
  ('Máy chiếu mini', 'PRJ-017', 4100000, 1, 'Máy chiếu nhỏ gọn cho phòng họp.'),
  ('Giá đỡ laptop', 'STD-018', 360000, 28, 'Giá đỡ nhôm gấp gọn, hỗ trợ tản nhiệt.');
