# PHP MySQL CRUD Docker

Dự án CRUD đơn giản để quản lý sản phẩm bằng PHP thuần, MySQL và Docker.

## Chức năng

- Xem danh sách sản phẩm
- Tìm kiếm theo tên hoặc SKU
- Lọc theo trạng thái tồn kho
- Sắp xếp theo ngày tạo, tên, giá hoặc số lượng
- Xem thống kê nhanh: tổng sản phẩm, tổng tồn kho, giá trị tồn kho, sản phẩm sắp hết/hết hàng
- Xuất danh sách sản phẩm ra CSV theo bộ lọc hiện tại
- Thêm sản phẩm
- Sửa sản phẩm
- Xóa sản phẩm
- Validate dữ liệu cơ bản
- Kết nối database bằng PDO và prepared statement
- Seed dữ liệu mẫu và dùng UTF-8/utf8mb4 cho tiếng Việt

## Cấu trúc

```text
.
├── Dockerfile
├── docker-compose.yml
├── database/
│   └── init.sql
└── src/
    ├── config.php
    ├── index.php
    └── assets/
        └── styles.css
```

## Chạy dự án

Yêu cầu máy đã cài Docker Desktop.

```bash
docker compose up --build
```

Sau khi container chạy xong:

- App CRUD: http://localhost:8080
- phpMyAdmin: http://localhost:8081

Thông tin database:

```text
Host: db
Database: crud_app
User: crud_user
Password: crud_pass
Root password: root_secret
```

## Dừng dự án

```bash
docker compose down
```

Nếu muốn xóa luôn dữ liệu MySQL đã lưu trong Docker volume:

```bash
docker compose down -v
```

## Gitflow

Luồng làm việc truyền thống cho dự án:

```bash
git switch develop
git switch -c feature/ten-chuc-nang
# code, test
git add .
git commit -m "feat: mo ta chuc nang"
git switch develop
git merge --no-ff feature/ten-chuc-nang
git branch -d feature/ten-chuc-nang
```
