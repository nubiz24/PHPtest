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

$action = (string) ($_GET['action'] ?? 'index');
$page = 'list';
$pageTitle = 'Quản lý sản phẩm';
$errors = [];
$product = product_defaults();
$products = [];
$search = trim((string) ($_GET['q'] ?? ''));
$isEditing = false;
$dbError = null;

try {
    $pdo = db();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        if ($search !== '') {
            $keyword = '%' . $search . '%';
            $statement = $pdo->prepare(
                'SELECT * FROM products
                 WHERE name LIKE :name_keyword OR sku LIKE :sku_keyword
                 ORDER BY created_at DESC, id DESC'
            );
            $statement->execute([
                'name_keyword' => $keyword,
                'sku_keyword' => $keyword,
            ]);
        } else {
            $statement = $pdo->query('SELECT * FROM products ORDER BY created_at DESC, id DESC');
        }

        $products = $statement->fetchAll();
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
            <section class="panel">
                <div class="panel-header">
                    <h2>Danh sách sản phẩm</h2>
                    <form class="search-form" method="get" action="index.php">
                        <input name="q" value="<?= h($search) ?>" placeholder="Tìm theo tên hoặc SKU" aria-label="Từ khóa tìm kiếm">
                        <button type="submit">Tìm</button>
                        <?php if ($search !== ''): ?>
                            <a class="button secondary" href="index.php">Xóa lọc</a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if ($products === []): ?>
                    <div class="empty-state">
                        Chưa có sản phẩm nào<?= $search !== '' ? ' phù hợp với từ khóa tìm kiếm.' : '.' ?>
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
                                            <span class="stock <?= (int) $item['quantity'] <= 5 ? 'low' : '' ?>">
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
