<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin();

$page_title = 'Thương hiệu';
$page_subtitle = 'Quản lý nhãn hiệu sản phẩm.';
$active = 'brands';

$formValues = ['id' => 0, 'name' => '', 'status' => 1];
$errors = [];
$showModal = false;

$editId = get_int('edit');
if ($editId > 0) {
    $found = db_row('SELECT * FROM brands WHERE id = ?', [$editId]);
    if ($found) {
        $formValues = $found;
        $showModal = true;
    }
}

if (is_post()) {
    verify_csrf();
    $action = post_str('action');

    if ($action === 'save') {
        $formValues = [
            'id'     => post_int('id'),
            'name'   => post_str('name'),
            'status' => isset($_POST['status']) ? 1 : 0,
        ];
        $showModal = true;
        if (mb_strlen($formValues['name']) < 2 || mb_strlen($formValues['name']) > 150) {
            $errors[] = 'Tên thương hiệu cần từ 2 đến 150 ký tự.';
        }
        if (!$errors) {
            $slug = unique_slug('brands', slugify($formValues['name']), $formValues['id'] ?: null);
            if ($formValues['id']) {
                db_exec('UPDATE brands SET name = ?, slug = ?, status = ? WHERE id = ?', [$formValues['name'], $slug, $formValues['status'], $formValues['id']]);
                flash('success', 'Đã cập nhật thương hiệu.');
            } else {
                db_exec('INSERT INTO brands (name, slug, status, created_at) VALUES (?, ?, ?, NOW())', [$formValues['name'], $slug, $formValues['status']]);
                flash('success', 'Đã thêm thương hiệu mới.');
            }
            redirect('admin/brands.php');
        }
    }

    if ($action === 'delete') {
        $deleteId = post_int('id');
        if ((int) db_value('SELECT COUNT(*) FROM products WHERE brand_id = ?', [$deleteId], 0) > 0) {
            flash('warning', 'Thương hiệu đang có sản phẩm, không thể xóa.');
        } else {
            db_exec('DELETE FROM brands WHERE id = ?', [$deleteId]);
            flash('success', 'Đã xóa thương hiệu.');
        }
        redirect('admin/brands.php');
    }
}

$brands = db_rows('SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id = b.id) AS product_count
    FROM brands b ORDER BY b.name');

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-toolbar">
    <span class="muted small"><?= count($brands) ?> thương hiệu</span>
    <?php if ((int) $formValues['id'] > 0): ?>
        <a class="btn" href="<?= BASE_URL ?>/admin/brands.php"><?= icon('plus') ?> Thêm thương hiệu</a>
    <?php else: ?>
        <button class="btn" type="button" data-modal-open="#brandModal"><?= icon('plus') ?> Thêm thương hiệu</button>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('tag') ?> Danh sách thương hiệu</h2>
    </div>
    <div class="panel-body p0">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Thương hiệu</th><th class="center">Sản phẩm</th><th class="center">Trạng thái</th><th></th></tr></thead>
                <tbody>
                <?php if (!$brands): ?>
                    <tr><td colspan="4" class="table-empty">Chưa có thương hiệu nào.</td></tr>
                <?php endif; ?>
                <?php foreach ($brands as $brand): ?>
                    <tr>
                        <td><strong><?= e($brand['name']) ?></strong><br><span class="muted small"><?= e($brand['slug']) ?></span></td>
                        <td class="center"><?= (int) $brand['product_count'] ?></td>
                        <td class="center"><?= (int) $brand['status'] ? '<span class="badge badge-success">Hiển thị</span>' : '<span class="badge badge-secondary">Ẩn</span>' ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/brands.php?edit=<?= (int) $brand['id'] ?>" title="Sửa"><?= icon('edit') ?></a>
                                <form method="post" action="<?= BASE_URL ?>/admin/brands.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $brand['id'] ?>">
                                    <button class="btn btn-soft-danger btn-sm" type="submit" data-confirm="Xóa thương hiệu “<?= e($brand['name']) ?>”?" title="Xóa"><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="admin-modal<?= $showModal ? ' open' : '' ?>" id="brandModal" data-modal>
    <div class="admin-modal-backdrop" data-modal-close></div>
    <div class="admin-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="brandModalTitle">
        <div class="admin-modal-head">
            <h2 id="brandModalTitle"><?= (int) $formValues['id'] ? 'Sửa thương hiệu' : 'Thêm thương hiệu' ?></h2>
            <button class="admin-modal-close" type="button" data-modal-close aria-label="Đóng"><?= icon('x') ?></button>
        </div>
        <div class="admin-modal-body">
            <?php if ($errors): ?>
                <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form class="admin-form" method="post" action="<?= BASE_URL ?>/admin/brands.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) $formValues['id'] ?>">
                <div class="form-group mb-2">
                    <label for="name">Tên thương hiệu <span class="required">*</span></label>
                    <input class="form-control" id="name" type="text" name="name" value="<?= e($formValues['name']) ?>" maxlength="150" required>
                </div>
                <label class="checkbox-line mb-2"><input type="checkbox" name="status" value="1" <?= (int) $formValues['status'] ? 'checked' : '' ?>> Hiển thị thương hiệu</label>
                <div class="admin-form-actions">
                    <button class="btn" type="submit"><?= icon('check') ?> Lưu thương hiệu</button>
                    <button class="btn btn-ghost" type="button" data-modal-close>Hủy</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
