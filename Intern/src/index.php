<?php

declare(strict_types=1);

require __DIR__ . '/config.php';

session_start();

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(mixed $value): string
{
    return number_format((float) $value, 0, ',', '.') . ' VND';
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        flash('error', 'Phiên làm việc không hợp lệ. Vui lòng thử lại.');
        redirect('index.php');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function consume_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function product_defaults(): array
{
    return [
        'id' => null,
        'name' => '',
        'sku' => '',
        'price' => '',
        'quantity' => '',
        'description' => '',
    ];
}

function product_from_post(): array
{
    return [
        'name' => trim((string) ($_POST['name'] ?? '')),
        'sku' => strtoupper(trim((string) ($_POST['sku'] ?? ''))),
        'price' => trim((string) ($_POST['price'] ?? '')),
        'quantity' => trim((string) ($_POST['quantity'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
    ];
}

function validate_product(PDO $pdo, array &$product, ?int $currentId = null): array
{
    $errors = [];

    if ($product['name'] === '') {
        $errors[] = 'Tên sản phẩm không được để trống.';
    } elseif (text_length($product['name']) > 150) {
        $errors[] = 'Tên sản phẩm tối đa 150 ký tự.';
    }

    if ($product['sku'] === '') {
        $errors[] = 'SKU không được để trống.';
    } elseif (!preg_match('/^[A-Z0-9._-]{2,50}$/', $product['sku'])) {
        $errors[] = 'SKU chỉ gồm chữ in hoa, số, dấu chấm, gạch ngang hoặc gạch dưới; độ dài 2-50 ký tự.';
    } else {
        $sql = 'SELECT id FROM products WHERE sku = :sku';
        $params = ['sku' => $product['sku']];

        if ($currentId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $currentId;
        }

        $statement = $pdo->prepare($sql . ' LIMIT 1');
        $statement->execute($params);

        if ($statement->fetch()) {
            $errors[] = 'SKU đã tồn tại. Vui lòng dùng mã khác.';
        }
    }

    if ($product['price'] === '' || !is_numeric($product['price'])) {
        $errors[] = 'Giá phải là số hợp lệ.';
    } elseif ((float) $product['price'] < 0) {
        $errors[] = 'Giá không được âm.';
    } else {
        $product['price'] = number_format((float) $product['price'], 2, '.', '');
    }

    $quantity = filter_var($product['quantity'], FILTER_VALIDATE_INT);
    if ($quantity === false) {
        $errors[] = 'Số lượng phải là số nguyên.';
    } elseif ($quantity < 0) {
        $errors[] = 'Số lượng không được âm.';
    } else {
        $product['quantity'] = (string) $quantity;
    }

    if (text_length($product['description']) > 1000) {
        $errors[] = 'Mô tả tối đa 1000 ký tự.';
    }

    return $errors;
}

function product_id_from_query(): int
{
    return max(0, (int) ($_GET['id'] ?? 0));
}

function find_product(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $id]);
    $product = $statement->fetch();

    return $product === false ? null : $product;
}

function default_inventory_summary(): array
{
    return [
        'total_products' => 0,
        'total_quantity' => 0,
        'inventory_value' => 0,
        'low_stock' => 0,
        'out_of_stock' => 0,
    ];
}

function inventory_summary(PDO $pdo): array
{
    $statement = $pdo->query(
        'SELECT
            COUNT(*) AS total_products,
            COALESCE(SUM(quantity), 0) AS total_quantity,
            COALESCE(SUM(price * quantity), 0) AS inventory_value,
            COALESCE(SUM(CASE WHEN quantity > 0 AND quantity <= 5 THEN 1 ELSE 0 END), 0) AS low_stock,
            COALESCE(SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END), 0) AS out_of_stock
         FROM products'
    );

    $summary = $statement->fetch();

    return $summary === false ? default_inventory_summary() : $summary;
}

function stock_class(mixed $quantity): string
{
    $quantity = (int) $quantity;

    if ($quantity === 0) {
        return 'out';
    }

    return $quantity <= 5 ? 'low' : '';
}

function filtered_products(PDO $pdo, string $search, string $stockFilter, string $orderBy): array
{
    $where = [];
    $params = [];

    if ($search !== '') {
        $keyword = '%' . $search . '%';
        $where[] = '(name LIKE :name_keyword OR sku LIKE :sku_keyword)';
        $params['name_keyword'] = $keyword;
        $params['sku_keyword'] = $keyword;
    }

    if ($stockFilter === 'available') {
        $where[] = 'quantity > 0';
    } elseif ($stockFilter === 'low') {
        $where[] = 'quantity > 0 AND quantity <= 5';
    } elseif ($stockFilter === 'out') {
        $where[] = 'quantity = 0';
    }

    $sql = 'SELECT * FROM products';
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY ' . $orderBy;

    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll();
}

function csv_safe_value(mixed $value): string
{
    $value = (string) $value;

    if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
        return "'" . $value;
    }

    return $value;
}

function export_products_csv(array $products): never
{
    $filename = 'products-' . date('Ymd-His') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";

    $output = fopen('php://output', 'w');
    if ($output === false) {
        throw new RuntimeException('Không thể tạo file CSV.');
    }

    fputcsv($output, ['ID', 'Tên sản phẩm', 'SKU', 'Giá', 'Số lượng', 'Mô tả', 'Ngày tạo', 'Ngày cập nhật']);

    foreach ($products as $item) {
        fputcsv($output, [
            csv_safe_value($item['id']),
            csv_safe_value($item['name']),
            csv_safe_value($item['sku']),
            csv_safe_value($item['price']),
            csv_safe_value($item['quantity']),
            csv_safe_value($item['description'] ?? ''),
            csv_safe_value($item['created_at'] ?? ''),
            csv_safe_value($item['updated_at'] ?? ''),
        ]);
    }

    fclose($output);
    exit;
}

$action = (string) ($_GET['action'] ?? 'index');
$page = 'list';
$pageTitle = 'Quản lý sản phẩm';
$errors = [];
$product = product_defaults();
$products = [];
$summary = default_inventory_summary();
$search = trim((string) ($_GET['q'] ?? ''));
$stockOptions = [
    'all' => 'Tất cả tồn kho',
    'available' => 'Còn hàng',
    'low' => 'Sắp hết hàng',
    'out' => 'Hết hàng',
];
$stockFilter = (string) ($_GET['stock'] ?? 'all');
if (!array_key_exists($stockFilter, $stockOptions)) {
    $stockFilter = 'all';
}
$sortOptions = [
    'newest' => [
        'label' => 'Mới nhất',
        'sql' => 'created_at DESC, id DESC',
    ],
    'name_asc' => [
        'label' => 'Tên A-Z',
        'sql' => 'name ASC, id ASC',
    ],
    'price_asc' => [
        'label' => 'Giá tăng dần',
        'sql' => 'price ASC, id ASC',
    ],
    'price_desc' => [
        'label' => 'Giá giảm dần',
        'sql' => 'price DESC, id DESC',
    ],
    'quantity_asc' => [
        'label' => 'Tồn kho ít nhất',
        'sql' => 'quantity ASC, id ASC',
    ],
];
$sort = (string) ($_GET['sort'] ?? 'newest');
if (!array_key_exists($sort, $sortOptions)) {
    $sort = 'newest';
}
$hasActiveFilters = $search !== '' || $stockFilter !== 'all' || $sort !== 'newest';
$isEditing = false;
$dbError = null;

try {
    $pdo = db();

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'export_csv') {
        $products = filtered_products($pdo, $search, $stockFilter, $sortOptions[$sort]['sql']);
        export_products_csv($products);
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();

        if ($action === 'store') {
            $product = product_from_post();
            $errors = validate_product($pdo, $product);

            if ($errors === []) {
                $statement = $pdo->prepare(
                    'INSERT INTO products (name, sku, price, quantity, description)
                     VALUES (:name, :sku, :price, :quantity, :description)'
                );
                $statement->execute($product);

                flash('success', 'Đã thêm sản phẩm mới.');
                redirect('index.php');
            }

            $page = 'form';
            $pageTitle = 'Thêm sản phẩm';
        } elseif ($action === 'update') {
            $id = product_id_from_query();
            $existing = find_product($pdo, $id);

            if ($existing === null) {
                flash('error', 'Không tìm thấy sản phẩm cần sửa.');
                redirect('index.php');
            }

            $product = product_from_post();
            $product['id'] = $id;
            $errors = validate_product($pdo, $product, $id);

            if ($errors === []) {
                $statement = $pdo->prepare(
                    'UPDATE products
                     SET name = :name, sku = :sku, price = :price, quantity = :quantity, description = :description
                     WHERE id = :id'
                );
                $statement->execute($product);

                flash('success', 'Đã cập nhật sản phẩm.');
                redirect('index.php');
            }

            $page = 'form';
            $pageTitle = 'Sửa sản phẩm';
            $isEditing = true;
        } elseif ($action === 'delete') {
            $id = product_id_from_query();
            $statement = $pdo->prepare('DELETE FROM products WHERE id = :id');
            $statement->execute(['id' => $id]);

            flash('success', $statement->rowCount() > 0 ? 'Đã xóa sản phẩm.' : 'Sản phẩm không còn tồn tại.');
            redirect('index.php');
        } else {
            redirect('index.php');
        }
    } elseif ($action === 'new') {
        $page = 'form';
        $pageTitle = 'Thêm sản phẩm';
    } elseif ($action === 'edit') {
        $id = product_id_from_query();
        $product = find_product($pdo, $id);

        if ($product === null) {
            flash('error', 'Không tìm thấy sản phẩm cần sửa.');
            redirect('index.php');
        }

        $page = 'form';
        $pageTitle = 'Sửa sản phẩm';
        $isEditing = true;
    } else {
        $summary = inventory_summary($pdo);
        $products = filtered_products($pdo, $search, $stockFilter, $sortOptions[$sort]['sql']);
    }
} catch (Throwable $throwable) {
    $dbError = $throwable->getMessage();
}

$messages = consume_flash();
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?> | PHP CRUD</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <main class="app-shell">
        <header class="topbar">
            <div class="brand">
                <h1>Quản lý sản phẩm</h1>
                <span>CRUD đơn giản với PHP, MySQL và Docker</span>
            </div>
            <nav class="toolbar" aria-label="Điều hướng chính">
                <a class="button secondary" href="index.php">Danh sách</a>
                <a class="button" href="index.php?action=new">Thêm sản phẩm</a>
            </nav>
        </header>

        <?php foreach ($messages as $message): ?>
            <div class="alert <?= h($message['type'] === 'error' ? 'error' : '') ?>">
                <?= h($message['message']) ?>
            </div>
        <?php endforeach; ?>

        <?php if ($dbError !== null): ?>
            <div class="alert error">
                Không thể kết nối hoặc thao tác với database: <?= h($dbError) ?>
            </div>
        <?php elseif ($page === 'form'): ?>
            <section class="panel">
                <div class="panel-header">
                    <h2><?= $isEditing ? 'Sửa sản phẩm' : 'Thêm sản phẩm' ?></h2>
                    <a class="button secondary" href="index.php">Quay lại</a>
                </div>

                <?php if ($errors !== []): ?>
                    <ul class="error-list">
                        <?php foreach ($errors as $error): ?>
                            <li><?= h($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form method="post" action="index.php?action=<?= $isEditing ? 'update&amp;id=' . h($product['id']) : 'store' ?>">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

                    <div class="form-grid">
                        <div class="field">
                            <label for="name">Tên sản phẩm</label>
                            <input id="name" name="name" value="<?= h($product['name']) ?>" maxlength="150" required>
                        </div>

                        <div class="field">
                            <label for="sku">SKU</label>
                            <input id="sku" name="sku" value="<?= h($product['sku']) ?>" maxlength="50" required>
                        </div>

                        <div class="field">
                            <label for="price">Giá</label>
                            <input id="price" name="price" type="number" min="0" step="1000" value="<?= h($product['price']) ?>" required>
                        </div>

                        <div class="field">
                            <label for="quantity">Số lượng</label>
                            <input id="quantity" name="quantity" type="number" min="0" step="1" value="<?= h($product['quantity']) ?>" required>
                        </div>

                        <div class="field full">
                            <label for="description">Mô tả</label>
                            <textarea id="description" name="description" maxlength="1000"><?= h($product['description']) ?></textarea>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a class="button secondary" href="index.php">Hủy</a>
                        <button type="submit"><?= $isEditing ? 'Lưu thay đổi' : 'Tạo sản phẩm' ?></button>
                    </div>
                </form>
            </section>
        <?php else: ?>
            <section class="summary-grid" aria-label="Tổng quan kho">
                <article class="summary-card">
                    <span>Tổng sản phẩm</span>
                    <strong><?= h($summary['total_products']) ?></strong>
                </article>
                <article class="summary-card">
                    <span>Tổng tồn kho</span>
                    <strong><?= h($summary['total_quantity']) ?></strong>
                </article>
                <article class="summary-card">
                    <span>Giá trị tồn kho</span>
                    <strong><?= h(money($summary['inventory_value'])) ?></strong>
                </article>
                <article class="summary-card warning">
                    <span>Sắp hết hàng</span>
                    <strong><?= h($summary['low_stock']) ?></strong>
                </article>
                <article class="summary-card danger">
                    <span>Hết hàng</span>
                    <strong><?= h($summary['out_of_stock']) ?></strong>
                </article>
            </section>

            <section class="panel">
                <div class="panel-header">
                    <h2>Danh sách sản phẩm</h2>
                    <form class="search-form" method="get" action="index.php">
                        <input name="q" value="<?= h($search) ?>" placeholder="Tìm theo tên hoặc SKU" aria-label="Từ khóa tìm kiếm">
                        <select name="stock" aria-label="Lọc tồn kho">
                            <?php foreach ($stockOptions as $value => $label): ?>
                                <option value="<?= h($value) ?>" <?= $stockFilter === $value ? 'selected' : '' ?>>
                                    <?= h($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="sort" aria-label="Sắp xếp">
                            <?php foreach ($sortOptions as $value => $option): ?>
                                <option value="<?= h($value) ?>" <?= $sort === $value ? 'selected' : '' ?>>
                                    <?= h($option['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">Áp dụng</button>
                        <button class="secondary" type="submit" name="action" value="export_csv">Xuất CSV</button>
                        <?php if ($hasActiveFilters): ?>
                            <a class="button secondary" href="index.php">Đặt lại</a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if ($products === []): ?>
                    <div class="empty-state">
                        Chưa có sản phẩm nào<?= $hasActiveFilters ? ' phù hợp với bộ lọc.' : '.' ?>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tên sản phẩm</th>
                                    <th>SKU</th>
                                    <th>Giá</th>
                                    <th>Số lượng</th>
                                    <th>Mô tả</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $item): ?>
                                    <tr>
                                        <td>
                                            <strong><?= h($item['name']) ?></strong>
                                            <div class="muted">#<?= h($item['id']) ?></div>
                                        </td>
                                        <td><?= h($item['sku']) ?></td>
                                        <td class="price"><?= h(money($item['price'])) ?></td>
                                        <td>
                                            <span class="stock <?= h(stock_class($item['quantity'])) ?>">
                                                <?= h($item['quantity']) ?>
                                            </span>
                                        </td>
                                        <td><?= h($item['description'] ?: 'Không có mô tả') ?></td>
                                        <td class="actions">
                                            <div class="row-actions">
                                                <a class="button secondary" href="index.php?action=edit&amp;id=<?= h($item['id']) ?>">Sửa</a>
                                                <form method="post" action="index.php?action=delete&amp;id=<?= h($item['id']) ?>" onsubmit="return confirm('Bạn chắc chắn muốn xóa sản phẩm này?');">
                                                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                                    <button class="danger" type="submit">Xóa</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
