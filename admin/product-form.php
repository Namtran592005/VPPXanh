<?php
require_once __DIR__ . '/includes/admin-auth.php';

$id = get_int('id');
$returnUrl = return_url('admin/products.php');
$editing = $id > 0;
$product = [
    'id'                => 0,
    'name'              => '',
    'sku'               => '',
    'category_id'       => 0,
    'brand_id'          => 0,
    'price'             => '',
    'sale_price'        => '',
    'stock'             => 0,
    'short_description' => '',
    'description'       => '',
    'image'             => '',
    'status'            => 1,
    'is_featured'       => 0,
];

if ($editing) {
    $found = db_row('SELECT * FROM products WHERE id = ?', [$id]);
    if (!$found) {
        flash('danger', 'Không tìm thấy sản phẩm.');
        redirect($returnUrl);
    }
    $product = $found;
}

$gallery = [];
if ($editing) {
    $gallery = db_rows('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id', [$id]);
}

$categories = db_rows('SELECT id, name FROM categories ORDER BY name');
$brands = db_rows('SELECT id, name FROM brands ORDER BY name');

$values = [
    'name'              => (string) $product['name'],
    'sku'               => (string) $product['sku'],
    'category_id'       => (int) $product['category_id'],
    'brand_id'          => (int) $product['brand_id'],
    'price'             => (string) $product['price'],
    'sale_price'        => $product['sale_price'] !== null ? (string) $product['sale_price'] : '',
    'stock'             => (int) $product['stock'],
    'short_description' => (string) $product['short_description'],
    'description'       => (string) $product['description'],
    'status'            => (int) $product['status'],
    'is_featured'       => (int) $product['is_featured'],
];
$errors = [];

if (is_post()) {
    verify_csrf();

    $values = [
        'name'              => post_str('name'),
        'sku'               => post_str('sku'),
        'category_id'       => post_int('category_id'),
        'brand_id'          => post_int('brand_id'),
        'price'             => post_str('price'),
        'sale_price'        => post_str('sale_price'),
        'stock'             => post_int('stock'),
        'short_description' => post_str('short_description'),
        'description'       => post_str('description'),
        'status'            => isset($_POST['status']) ? 1 : 0,
        'is_featured'       => isset($_POST['is_featured']) ? 1 : 0,
    ];

    $maxMoney = 9999999999.99;
    if (mb_strlen($values['name']) < 2 || mb_strlen($values['name']) > 200) {
        $errors[] = 'Tên sản phẩm cần từ 2 đến 200 ký tự.';
    }
    if ($values['sku'] !== '' && mb_strlen($values['sku']) > 50) {
        $errors[] = 'SKU tối đa 50 ký tự.';
    }
    if (mb_strlen($values['short_description']) > 500) {
        $errors[] = 'Mô tả ngắn tối đa 500 ký tự.';
    }
    if (mb_strlen($values['description']) > 20000 || strlen($values['description']) > 60000) {
        $errors[] = 'Mô tả chi tiết quá dài (tối đa 20.000 ký tự).';
    }
    if ($values['price'] === '' || !is_numeric($values['price']) || (float) $values['price'] < 0 || (float) $values['price'] > $maxMoney) {
        $errors[] = 'Giá bán không hợp lệ.';
    }
    if ($values['sale_price'] !== '') {
        if (!is_numeric($values['sale_price']) || (float) $values['sale_price'] < 0 || (float) $values['sale_price'] > $maxMoney) {
            $errors[] = 'Giá khuyến mãi không hợp lệ.';
        } elseif ((float) $values['sale_price'] >= (float) $values['price']) {
            $errors[] = 'Giá khuyến mãi phải nhỏ hơn giá bán.';
        }
    }
    if ($values['stock'] < 0 || $values['stock'] > 1000000) {
        $errors[] = 'Tồn kho phải từ 0 đến 1.000.000.';
    }
    if ($values['sku'] !== '') {
        if ((int) db_value('SELECT COUNT(*) FROM products WHERE sku = ? AND id <> ?', [$values['sku'], $id], 0) > 0) {
            $errors[] = 'SKU đã tồn tại, vui lòng chọn mã khác.';
        }
    } else {
        do {
            $values['sku'] = 'SP-' . strtoupper(bin2hex(random_bytes(3)));
        } while ((int) db_value('SELECT COUNT(*) FROM products WHERE sku = ?', [$values['sku']], 0) > 0);
    }

    $newMainImage = null;
    $newGalleryImages = [];
    try {
        $newMainImage = upload_image($_FILES['image'] ?? [], 'products');
        foreach (normalize_uploaded_files($_FILES['gallery'] ?? []) as $file) {
            $saved = upload_image($file, 'products');
            if ($saved) {
                $newGalleryImages[] = $saved;
            }
        }
    } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
    }

    $deleteGalleryIds = array_map('intval', (array) ($_POST['delete_gallery'] ?? []));

    if (!$errors) {
        try {
            db()->begin_transaction();
            $slug = unique_slug('products', slugify($values['name']), $editing ? $id : null);
            $salePrice = $values['sale_price'] !== '' ? (float) $values['sale_price'] : null;

            if ($editing) {
                db_exec('UPDATE products SET category_id = ?, brand_id = ?, sku = ?, name = ?, slug = ?, short_description = ?, description = ?, price = ?, sale_price = ?, stock = ?, image = ?, status = ?, is_featured = ?, updated_at = NOW() WHERE id = ?', [
                    $values['category_id'] ?: null,
                    $values['brand_id'] ?: null,
                    $values['sku'],
                    $values['name'],
                    $slug,
                    $values['short_description'] ?: null,
                    $values['description'] ?: null,
                    (float) $values['price'],
                    $salePrice,
                    $values['stock'],
                    $newMainImage ?: $product['image'],
                    $values['status'],
                    $values['is_featured'],
                    $id,
                ]);
            } else {
                db_exec('INSERT INTO products (category_id, brand_id, sku, name, slug, short_description, description, price, sale_price, stock, sold, image, status, is_featured, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, NOW())', [
                    $values['category_id'] ?: null,
                    $values['brand_id'] ?: null,
                    $values['sku'],
                    $values['name'],
                    $slug,
                    $values['short_description'] ?: null,
                    $values['description'] ?: null,
                    (float) $values['price'],
                    $salePrice,
                    $values['stock'],
                    $newMainImage,
                    $values['status'],
                    $values['is_featured'],
                ]);
                $id = db_insert_id();
            }

            if ($deleteGalleryIds) {
                $placeholders = implode(',', array_fill(0, count($deleteGalleryIds), '?'));
                $deleteImages = db_rows("SELECT * FROM product_images WHERE product_id = ? AND id IN ($placeholders)", array_merge([$id], $deleteGalleryIds));
                db_exec("DELETE FROM product_images WHERE product_id = ? AND id IN ($placeholders)", array_merge([$id], $deleteGalleryIds));
            } else {
                $deleteImages = [];
            }

            foreach ($newGalleryImages as $index => $path) {
                db_exec('INSERT INTO product_images (product_id, image, sort_order) VALUES (?, ?, ?)', [$id, $path, $index]);
            }

            db()->commit();

            foreach ($deleteImages as $image) {
                delete_upload($image['image']);
            }
            if ($newMainImage && $product['image']) {
                delete_upload($product['image']);
            }

            flash('success', $editing ? 'Đã cập nhật sản phẩm.' : 'Đã thêm sản phẩm mới.');
            redirect($returnUrl);
        } catch (Throwable $e) {
            db()->rollback();
            $errors[] = 'Không thể lưu sản phẩm: ' . $e->getMessage();
        }
    }

    if ($errors) {
        if ($newMainImage) {
            delete_upload($newMainImage);
        }
        foreach ($newGalleryImages as $path) {
            delete_upload($path);
        }
    }
}

$page_title = $editing ? 'Sửa sản phẩm' : 'Thêm sản phẩm';
$page_subtitle = $editing ? 'Cập nhật thông tin sản phẩm #' . $id : 'Tạo sản phẩm mới cho cửa hàng.';
$active = 'products';
$mainImage = media_url($product['image'], BASE_URL . '/assets/img/products/placeholder.svg');

require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if ($errors): ?>
    <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form class="admin-form" method="post" action="<?= BASE_URL ?>/admin/product-form.php<?= $editing ? '?id=' . $id : '' ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
    <div class="detail-grid">
        <div>
            <div class="panel">
                <div class="panel-head"><h2><?= icon('box') ?> Thông tin sản phẩm</h2></div>
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="form-group full">
                            <label for="name">Tên sản phẩm <span class="required">*</span></label>
                            <input class="form-control" id="name" type="text" name="name" value="<?= e($values['name']) ?>" maxlength="200" required>
                        </div>
                        <div class="form-group">
                            <label for="sku">SKU</label>
                            <input class="form-control" id="sku" type="text" name="sku" value="<?= e($values['sku']) ?>" maxlength="50" placeholder="Để trống để tự sinh">
                        </div>
                        <div class="form-group">
                            <label for="category_id">Danh mục</label>
                            <select class="form-select" id="category_id" name="category_id">
                                <option value="0">— Chọn danh mục —</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>" <?= (int) $values['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="brand_id">Thương hiệu</label>
                            <select class="form-select" id="brand_id" name="brand_id">
                                <option value="0">— Chọn thương hiệu —</option>
                                <?php foreach ($brands as $brand): ?>
                                    <option value="<?= (int) $brand['id'] ?>" <?= (int) $values['brand_id'] === (int) $brand['id'] ? 'selected' : '' ?>><?= e($brand['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group full">
                            <label for="short_description">Mô tả ngắn</label>
                            <input class="form-control" id="short_description" type="text" name="short_description" value="<?= e($values['short_description']) ?>" maxlength="500">
                        </div>
                        <div class="form-group full">
                            <label for="description">Mô tả chi tiết</label>
                            <textarea class="form-control" id="description" name="description" rows="10"><?= e($values['description']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head"><h2><?= icon('tag') ?> Giá &amp; tồn kho</h2></div>
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="price">Giá bán (đ) <span class="required">*</span></label>
                            <input class="form-control" id="price" type="number" name="price" value="<?= e($values['price']) ?>" min="0" step="1000" required>
                        </div>
                        <div class="form-group">
                            <label for="sale_price">Giá khuyến mãi (đ)</label>
                            <input class="form-control" id="sale_price" type="number" name="sale_price" value="<?= e($values['sale_price']) ?>" min="0" step="1000" placeholder="Bỏ trống nếu không giảm giá">
                        </div>
                        <div class="form-group">
                            <label for="stock">Tồn kho</label>
                            <input class="form-control" id="stock" type="number" name="stock" value="<?= (int) $values['stock'] ?>" min="0">
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head"><h2><?= icon('eye') ?> Hình ảnh sản phẩm</h2></div>
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="image">Ảnh chính (JPG, PNG, WEBP – tối đa 3MB)</label>
                            <input class="form-control" id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview="#mainPreview">
                        </div>
                        <div class="form-group">
                            <label>Ảnh hiện tại</label>
                            <img class="image-preview" id="mainPreview" src="<?= e($mainImage) ?>" alt="">
                        </div>
                        <div class="form-group full">
                            <label for="gallery">Thêm ảnh phụ (có thể chọn nhiều ảnh)</label>
                            <input class="form-control" id="gallery" type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple>
                        </div>
                        <?php if ($gallery): ?>
                            <div class="form-group full">
                                <label>Thư viện ảnh hiện có (tích chọn để xóa)</label>
                                <div class="gallery-grid">
                                    <?php foreach ($gallery as $image): ?>
                                        <div class="gallery-item">
                                            <img src="<?= e(media_url($image['image'])) ?>" alt="">
                                            <label><input type="checkbox" name="delete_gallery[]" value="<?= (int) $image['id'] ?>"> Xóa ảnh</label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="panel">
                <div class="panel-head"><h2><?= icon('settings') ?> Trạng thái</h2></div>
                <div class="panel-body">
                    <label class="checkbox-line mb-2"><input type="checkbox" name="status" value="1" <?= $values['status'] ? 'checked' : '' ?>> Đang bán (hiển thị trên cửa hàng)</label>
                    <label class="checkbox-line"><input type="checkbox" name="is_featured" value="1" <?= $values['is_featured'] ? 'checked' : '' ?>> Sản phẩm nổi bật (hiển thị trang chủ)</label>
                </div>
            </div>
            <div class="panel">
                <div class="panel-body">
                    <button class="btn btn-block" type="submit"><?= icon('check') ?> <?= $editing ? 'Cập nhật sản phẩm' : 'Thêm sản phẩm' ?></button>
                    <a class="btn btn-ghost btn-block mt-1" href="<?= e($returnUrl) ?>">Hủy &amp; quay lại</a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
