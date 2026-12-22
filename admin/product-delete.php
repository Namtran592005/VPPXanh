<?php

require_once __DIR__ . '/includes/admin-auth.php';

if (!is_post()) {
    redirect($returnUrl);
}
verify_csrf();

$id = post_int('id');
$mode = post_str('mode', 'toggle');
$returnUrl = return_url('admin/products.php');

if ($mode === 'delete' && !is_admin()) {
    flash('danger', 'Chỉ quản trị viên mới có thể xóa sản phẩm.');
    redirect($returnUrl);
}

$product = db_row('SELECT * FROM products WHERE id = ?', [$id]);
if (!$product) {
    flash('danger', 'Không tìm thấy sản phẩm.');
    redirect($returnUrl);
}

if ($mode === 'toggle') {
    db_exec('UPDATE products SET status = ?, updated_at = NOW() WHERE id = ?', [(int) $product['status'] ? 0 : 1, $id]);
    flash('success', (int) $product['status'] ? 'Đã ngừng bán sản phẩm.' : 'Đã bật bán lại sản phẩm.');
    redirect($returnUrl);
}

if ($mode === 'delete') {
    foreach (array_column(db_rows('SELECT image FROM product_images WHERE product_id = ?', [$id]), 'image') as $image) {
        delete_upload($image);
    }
    delete_upload($product['image']);
    db_exec('DELETE FROM products WHERE id = ?', [$id]);
    flash('success', 'Đã xóa sản phẩm. Lịch sử đơn hàng cũ vẫn được giữ nguyên.');
    redirect($returnUrl);
}

flash('danger', 'Thao tác không hợp lệ.');
redirect($returnUrl);
