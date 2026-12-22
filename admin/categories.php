<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin();

$page_title = 'Danh mục sản phẩm';
$page_subtitle = 'Quản lý nhóm sản phẩm hiển thị trên cửa hàng.';
$active = 'categories';

$formValues = ['id' => 0, 'name' => '', 'description' => '', 'image' => '', 'status' => 1];
$errors = [];
$showModal = false;

$editId = get_int('edit');
if ($editId > 0) {
    $found = db_row('SELECT * FROM categories WHERE id = ?', [$editId]);
    if ($found) {
        $formValues = $found;
        $showModal = true;
    }
}

if (is_post()) {
    verify_csrf();
    $action = post_str('action');

    if ($action === 'save') {
        $id = post_int('id');
        $existingImage = '';
        if ($id > 0) {
            $existingImage = (string) (db_value('SELECT image FROM categories WHERE id = ?', [$id], '') ?? '');
        }

        $formValues = [
            'id'          => $id,
            'name'        => post_str('name'),
            'description' => post_str('description'),
            'image'       => $existingImage,
            'status'      => isset($_POST['status']) ? 1 : 0,
        ];
        $showModal = true;

        if (mb_strlen($formValues['name']) < 2 || mb_strlen($formValues['name']) > 150) {
            $errors[] = 'Tên danh mục cần từ 2 đến 150 ký tự.';
        }
        if (mb_strlen((string) $formValues['description']) > 500) {
            $errors[] = 'Mô tả danh mục tối đa 500 ký tự.';
        }

        $newImage = null;
        try {
            $newImage = upload_image($_FILES['image'] ?? [], 'categories');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }

        if ($newImage) {
            $formValues['image'] = $newImage;
        }

        if (!$errors) {
            $slug = unique_slug('categories', slugify($formValues['name']), $formValues['id'] ?: null);
            if ($formValues['id']) {
                db_exec('UPDATE categories SET name = ?, slug = ?, description = ?, image = ?, status = ? WHERE id = ?', [
                    $formValues['name'], $slug, $formValues['description'] ?: null,
                    $formValues['image'] ?: null, $formValues['status'], $formValues['id'],
                ]);
                if ($newImage && $existingImage) {
                    delete_upload($existingImage);
                }
                flash('success', 'Đã cập nhật danh mục.');
            } else {
                db_exec('INSERT INTO categories (name, slug, description, image, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())', [
                    $formValues['name'], $slug, $formValues['description'] ?: null,
                    $formValues['image'] ?: null, $formValues['status'],
                ]);
                flash('success', 'Đã thêm danh mục mới.');
            }
            redirect('admin/categories.php');
        }

        if ($newImage) {
            delete_upload($newImage);
            $formValues['image'] = $existingImage;
        }
    }

    if ($action === 'delete') {
        $deleteId = post_int('id');
        if ((int) db_value('SELECT COUNT(*) FROM products WHERE category_id = ?', [$deleteId], 0) > 0) {
            flash('warning', 'Danh mục đang có sản phẩm, không thể xóa.');
        } else {
            $image = db_value('SELECT image FROM categories WHERE id = ?', [$deleteId]);
            db_exec('DELETE FROM categories WHERE id = ?', [$deleteId]);
            if ($image) {
                delete_upload($image);
            }
            flash('success', 'Đã xóa danh mục.');
        }
        redirect('admin/categories.php');
    }
}

$categories = db_rows('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
    FROM categories c ORDER BY c.name');

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-toolbar">
    <span class="muted small"><?= count($categories) ?> danh mục</span>
    <?php if ((int) $formValues['id'] > 0): ?>
        <a class="btn" href="<?= BASE_URL ?>/admin/categories.php"><?= icon('plus') ?> Thêm danh mục</a>
    <?php else: ?>
        <button class="btn" type="button" data-modal-open="#categoryModal"><?= icon('plus') ?> Thêm danh mục</button>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('filter') ?> Danh sách danh mục</h2>
    </div>
    <div class="panel-body p0">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Danh mục</th><th class="center">Sản phẩm</th><th class="center">Trạng thái</th><th></th></tr></thead>
                <tbody>
                <?php if (!$categories): ?>
                    <tr><td colspan="4" class="table-empty">Chưa có danh mục nào.</td></tr>
                <?php endif; ?>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td>
                            <div class="table-product">
                                <img src="<?= e(media_url($category['image'], BASE_URL . '/assets/img/products/placeholder.svg')) ?>" alt="">
                                <div>
                                    <strong><?= e($category['name']) ?></strong>
                                    <span><?= e($category['slug']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td class="center"><?= (int) $category['product_count'] ?></td>
                        <td class="center"><?= (int) $category['status'] ? '<span class="badge badge-success">Hiển thị</span>' : '<span class="badge badge-secondary">Ẩn</span>' ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/categories.php?edit=<?= (int) $category['id'] ?>" title="Sửa"><?= icon('edit') ?></a>
                                <form method="post" action="<?= BASE_URL ?>/admin/categories.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                    <button class="btn btn-soft-danger btn-sm" type="submit" data-confirm="Xóa danh mục “<?= e($category['name']) ?>”?" title="Xóa"><?= icon('trash') ?></button>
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

<div class="admin-modal<?= $showModal ? ' open' : '' ?>" id="categoryModal" data-modal>
    <div class="admin-modal-backdrop" data-modal-close></div>
    <div class="admin-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="categoryModalTitle">
        <div class="admin-modal-head">
            <h2 id="categoryModalTitle"><?= (int) $formValues['id'] ? 'Sửa danh mục' : 'Thêm danh mục' ?></h2>
            <button class="admin-modal-close" type="button" data-modal-close aria-label="Đóng"><?= icon('x') ?></button>
        </div>
        <div class="admin-modal-body">
            <?php if ($errors): ?>
                <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form class="admin-form" method="post" action="<?= BASE_URL ?>/admin/categories.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) $formValues['id'] ?>">
                <div class="form-group mb-2">
                    <label for="name">Tên danh mục <span class="required">*</span></label>
                    <input class="form-control" id="name" type="text" name="name" value="<?= e($formValues['name']) ?>" maxlength="150" required>
                </div>
                <div class="form-group mb-2">
                    <label for="description">Mô tả</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?= e((string) $formValues['description']) ?></textarea>
                </div>
                <div class="form-group mb-2">
                    <label for="image">Hình ảnh danh mục (JPG, PNG, WEBP – tối đa 3MB)</label>
                    <input class="form-control" id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview="#categoryPreview">
                </div>
                <div class="form-group mb-2">
                    <label>Ảnh hiện tại</label>
                    <img class="image-preview" id="categoryPreview" src="<?= e(media_url($formValues['image'], BASE_URL . '/assets/img/products/placeholder.svg')) ?>" alt="">
                </div>
                <label class="checkbox-line mb-2"><input type="checkbox" name="status" value="1" <?= (int) $formValues['status'] ? 'checked' : '' ?>> Hiển thị danh mục</label>
                <div class="admin-form-actions">
                    <button class="btn" type="submit"><?= icon('check') ?> Lưu danh mục</button>
                    <button class="btn btn-ghost" type="button" data-modal-close>Hủy</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
