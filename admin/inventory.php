<?php
require_once __DIR__ . '/includes/admin-auth.php';

$page_title = 'Quản lý tồn kho';
$page_subtitle = 'Điều chỉnh nhanh số lượng tồn kho của sản phẩm.';
$active = 'inventory';

if (is_post()) {
    verify_csrf();
    $returnQuery = post_str('return_query');
    $returnUrl = 'admin/inventory.php' . ($returnQuery !== '' ? '?' . $returnQuery : '');

    $stockData = $_POST['stock'] ?? [];
    if (!is_array($stockData)) {
        $stockData = [];
    }

    $changes = [];
    $invalid = false;
    foreach ($stockData as $productId => $value) {
        $productId = (int) $productId;
        if ($productId <= 0 || !is_scalar($value)) {
            continue;
        }
        $validStock = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
        if ($validStock === false) {
            $invalid = true;
            break;
        }
        $current = db_value('SELECT stock FROM products WHERE id = ?', [$productId]);
        if ($current !== null && (int) $current !== (int) $validStock) {
            $changes[$productId] = (int) $validStock;
        }
    }

    if ($invalid) {
        flash('danger', 'Số lượng tồn kho không hợp lệ. Vui lòng nhập số nguyên từ 0 đến 1.000.000.');
    } elseif (!$changes) {
        flash('info', 'Không có thay đổi tồn kho nào.');
    } else {
        try {
            db()->begin_transaction();
            foreach ($changes as $productId => $value) {
                db_exec('UPDATE products SET stock = ?, updated_at = NOW() WHERE id = ?', [$value, $productId]);
            }
            db()->commit();
            flash('success', 'Đã cập nhật tồn kho cho ' . count($changes) . ' sản phẩm.');
        } catch (Throwable $e) {
            db()->rollback();
            flash('danger', 'Không thể cập nhật tồn kho. Vui lòng thử lại.');
        }
    }

    redirect($returnUrl);
}

$q = get_str('q');
$categoryId = get_int('category');
$stockStatus = get_str('stock_status');
$sortParam = get_str('sort', 'stock_asc');
$page = max(1, get_int('page', 1));
$perPage = 12;

$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like);
}
if ($categoryId > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
}
if ($stockStatus === 'out') {
    $where[] = 'p.stock = 0';
} elseif ($stockStatus === 'low') {
    $where[] = 'p.stock > 0 AND p.stock <= 10';
} elseif ($stockStatus === 'in') {
    $where[] = 'p.stock > 10';
} else {
    $stockStatus = '';
}
$whereSql = implode(' AND ', $where);

$sortMap = [
    'stock_asc'  => 'p.stock ASC, p.name ASC',
    'stock_desc' => 'p.stock DESC, p.name ASC',
    'name'       => 'p.name ASC',
    'newest'     => 'p.id DESC',
];
$sort = isset($sortMap[$sortParam]) ? $sortParam : 'stock_asc';
$orderBy = $sortMap[$sort];

$total = (int) db_value("SELECT COUNT(*) FROM products p WHERE {$whereSql}", $params, 0);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$products = db_rows("SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE {$whereSql}
    ORDER BY {$orderBy}
    LIMIT {$perPage} OFFSET {$offset}", $params);

$categories = db_rows('SELECT id, name FROM categories ORDER BY name');

$summary = db_row("SELECT COUNT(*) AS product_count,
        COALESCE(SUM(stock), 0) AS total_stock,
        COALESCE(SUM(stock = 0), 0) AS out_count,
        COALESCE(SUM(stock > 0 AND stock <= 10), 0) AS low_count
    FROM products");

$currentParams = array_filter([
    'q'            => $q ?: null,
    'category'     => $categoryId ?: null,
    'stock_status' => $stockStatus ?: null,
    'sort'         => $sort !== 'stock_asc' ? $sort : null,
], static fn ($value) => $value !== null && $value !== '');
$currentQuery = http_build_query($currentParams);

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon"><?= icon('box') ?></span>
        <div class="stat-info"><div class="stat-value"><?= (int) $summary['product_count'] ?></div><div class="stat-label">Sản phẩm trong kho</div></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon info"><?= icon('package') ?></span>
        <div class="stat-info"><div class="stat-value"><?= number_format((int) $summary['total_stock'], 0, ',', '.') ?></div><div class="stat-label">Tổng số lượng tồn</div></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon warning"><?= icon('chart') ?></span>
        <div class="stat-info"><div class="stat-value"><?= (int) $summary['low_count'] ?></div><div class="stat-label">Sắp hết hàng (≤ 10)</div></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon danger"><?= icon('x') ?></span>
        <div class="stat-info"><div class="stat-value"><?= (int) $summary['out_count'] ?></div><div class="stat-label">Đã hết hàng</div></div>
    </div>
</div>

<div class="admin-toolbar">
    <form class="admin-filters" method="get" action="<?= BASE_URL ?>/admin/inventory.php">
        <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm tên hoặc SKU…">
        <select class="form-select" name="category">
            <option value="">Tất cả danh mục</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="form-select" name="stock_status">
            <option value="">Mọi tồn kho</option>
            <option value="out" <?= $stockStatus === 'out' ? 'selected' : '' ?>>Hết hàng (= 0)</option>
            <option value="low" <?= $stockStatus === 'low' ? 'selected' : '' ?>>Sắp hết (1 – 10)</option>
            <option value="in" <?= $stockStatus === 'in' ? 'selected' : '' ?>>Còn nhiều (&gt; 10)</option>
        </select>
        <select class="form-select" name="sort">
            <option value="stock_asc" <?= $sort === 'stock_asc' ? 'selected' : '' ?>>Tồn kho tăng dần</option>
            <option value="stock_desc" <?= $sort === 'stock_desc' ? 'selected' : '' ?>>Tồn kho giảm dần</option>
            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Tên A → Z</option>
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
        </select>
        <button class="btn btn-sm" type="submit"><?= icon('search') ?> Lọc</button>
        <?php if ($currentParams): ?>
            <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/admin/inventory.php">Xóa lọc</a>
        <?php endif; ?>
    </form>
</div>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('package') ?> Tồn kho sản phẩm</h2>
        <span class="muted small"><?= $total ?> sản phẩm · chỉnh số lượng rồi bấm Lưu thay đổi</span>
    </div>
    <div class="panel-body p0">
        <form method="post" action="<?= BASE_URL ?>/admin/inventory.php">
            <?= csrf_field() ?>
            <input type="hidden" name="return_query" value="<?= e($currentQuery) ?>">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Danh mục</th>
                        <th class="num">Giá bán</th>
                        <th class="center">Tồn kho</th>
                        <th class="center">Đã bán</th>
                        <th class="center">Trạng thái</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$products): ?>
                        <tr><td colspan="6" class="table-empty">Không có sản phẩm phù hợp.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($products as $product): ?>
                        <?php
                        $stock = (int) $product['stock'];
                        $stockClass = $stock === 0 ? ' stock-out' : ($stock <= 10 ? ' stock-low' : '');
                        ?>
                        <tr>
                            <td>
                                <div class="table-product">
                                    <img src="<?= e(product_image($product['image'])) ?>" alt="">
                                    <div>
                                        <strong><a href="<?= BASE_URL ?>/admin/product-form.php?id=<?= (int) $product['id'] ?>"><?= e(truncate($product['name'], 42)) ?></a></strong>
                                        <span><?= e($product['sku']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($product['category_name'] ?: '—') ?></td>
                            <td class="num"><?= money(effective_price($product)) ?></td>
                            <td class="center">
                                <div class="stock-cell">
                                    <div class="stock-editor">
                                        <button type="button" data-stock-step="-1" aria-label="Giảm tồn kho"><?= icon('minus') ?></button>
                                        <input class="form-control<?= $stockClass ?>" type="number" name="stock[<?= (int) $product['id'] ?>]" value="<?= $stock ?>" min="0" step="1" aria-label="Tồn kho <?= e($product['name']) ?>">
                                        <button type="button" data-stock-step="1" aria-label="Tăng tồn kho"><?= icon('plus') ?></button>
                                    </div>
                                    <?php if ($stock === 0): ?>
                                        <span class="badge badge-danger">Hết hàng</span>
                                    <?php elseif ($stock <= 10): ?>
                                        <span class="badge badge-warning">Sắp hết</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="center"><?= (int) $product['sold'] ?></td>
                            <td class="center"><?= (int) $product['status'] ? '<span class="badge badge-success">Đang bán</span>' : '<span class="badge badge-secondary">Ngừng bán</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($products): ?>
                <div class="inventory-actions">
                    <span class="muted small">Thay đổi chỉ được áp dụng sau khi bấm Lưu.</span>
                    <div class="d-flex gap-1 flex-wrap">
                        <button class="btn btn-ghost" type="reset">Hoàn tác</button>
                        <button class="btn" type="submit"><?= icon('check') ?> Lưu thay đổi</button>
                    </div>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?= pager($page, $total, $perPage, $currentParams) ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
