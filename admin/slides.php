<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin();

$page_title = 'Slide trang chủ';
$page_subtitle = 'Quản lý 3 banner hiển thị trên trang chủ.';
$active = 'slides';

$formValues = ['id' => 0, 'title' => '', 'image' => '', 'link_url' => '', 'status' => 1];
$errors = [];
$showModal = false;

$editId = get_int('edit');
if ($editId > 0) {
    $found = db_row('SELECT * FROM slides WHERE id = ?', [$editId]);
    if ($found) {
        $formValues = $found;
        $showModal = true;
    }
}

if (is_post()) {
    verify_csrf();

    if (post_str('action') === 'promo') {
        $promoTitle = post_str('home_promo_title');
        $promoText = post_str('home_promo_text');
        if ($promoTitle === '' || $promoText === '') {
            flash('danger', 'Vui lòng nhập đầy đủ tiêu đề và mô tả banner.');
        } elseif (mb_strlen($promoTitle) > 200 || mb_strlen($promoText) > 300) {
            flash('danger', 'Tiêu đề tối đa 200 ký tự, mô tả tối đa 300 ký tự.');
        } else {
            foreach (['home_promo_title' => $promoTitle, 'home_promo_text' => $promoText] as $key => $value) {
                db_exec('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?', [$key, $value, $value]);
            }
            flash('success', 'Đã cập nhật nội dung banner khuyến mãi.');
        }
        redirect('admin/slides.php');
    }

    $id = post_int('id');
    $slide = db_row('SELECT * FROM slides WHERE id = ?', [$id]);
    if (!$slide) {
        flash('danger', 'Không tìm thấy slide.');
        redirect('admin/slides.php');
    }

    $formValues = [
        'id'       => $id,
        'title'    => post_str('title'),
        'image'    => $slide['image'],
        'link_url' => post_str('link_url'),
        'status'   => isset($_POST['status']) ? 1 : 0,
    ];
    $showModal = true;

    if ($formValues['title'] === '' || mb_strlen($formValues['title']) > 200) {
        $errors[] = 'Tiêu đề slide cần từ 1 đến 200 ký tự.';
    }
    if (mb_strlen($formValues['link_url']) > 255) {
        $errors[] = 'Liên kết quá dài (tối đa 255 ký tự).';
    }

    $newImage = null;
    try {
        $newImage = upload_image($_FILES['image'] ?? [], 'banners');
    } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
    }

    if ($errors) {
        if ($newImage) {
            delete_upload($newImage);
        }
    } else {
        $image = $newImage ?: $slide['image'];
        db_exec('UPDATE slides SET title = ?, image = ?, link_url = ?, status = ? WHERE id = ?', [$formValues['title'], $image, $formValues['link_url'] ?: null, $formValues['status'], $id]);
        if ($newImage && $slide['image']) {
            delete_upload($slide['image']);
        }
        flash('success', 'Đã cập nhật slide.');
        redirect('admin/slides.php');
    }
}

$slides = db_rows('SELECT * FROM slides ORDER BY sort_order, id');

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('tag') ?> Nội dung banner khuyến mãi</h2>
    </div>
    <div class="panel-body">
        <form class="admin-form" method="post" action="<?= BASE_URL ?>/admin/slides.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="promo">
            <div class="form-grid">
                <div class="form-group full">
                    <label for="home_promo_title">Tiêu đề</label>
                    <input class="form-control" id="home_promo_title" type="text" name="home_promo_title" value="<?= e((string) setting('home_promo_title', 'Nhập mã WELCOME10 – giảm 10% đơn đầu tiên')) ?>" maxlength="200" required>
                </div>
                <div class="form-group full">
                    <label for="home_promo_text">Mô tả</label>
                    <textarea class="form-control" id="home_promo_text" name="home_promo_text" rows="2" maxlength="300" required><?= e((string) setting('home_promo_text', 'Giảm tới 50.000đ cho đơn hàng từ 100.000đ. Áp dụng khi thanh toán COD.')) ?></textarea>
                </div>
            </div>
            <div class="admin-form-actions">
                <button class="btn" type="submit"><?= icon('check') ?> Lưu nội dung</button>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('eye') ?> Banner trang chủ</h2>
        <span class="muted small"><?= count($slides) ?> slide cố định</span>
    </div>
    <div class="panel-body p0">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Ảnh banner</th><th>Tiêu đề</th><th>Liên kết</th><th class="center">Trạng thái</th><th></th></tr></thead>
                <tbody>
                <?php if (!$slides): ?>
                    <tr><td colspan="5" class="table-empty">Chưa có slide nào. Hãy import lại file seed.sql.</td></tr>
                <?php endif; ?>
                <?php foreach ($slides as $index => $slide): ?>
                    <tr>
                        <td><img class="slide-thumb" src="<?= e(media_url($slide['image'], BASE_URL . '/assets/img/banners/b1.png')) ?>" alt=""></td>
                        <td><strong><?= e($slide['title']) ?></strong><br><span class="muted small">Slide <?= $index + 1 ?></span></td>
                        <td class="small"><?= e($slide['link_url'] ?: '—') ?></td>
                        <td class="center"><?= (int) $slide['status'] ? '<span class="badge badge-success">Hiển thị</span>' : '<span class="badge badge-secondary">Ẩn</span>' ?></td>
                        <td><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/slides.php?edit=<?= (int) $slide['id'] ?>" title="Sửa"><?= icon('edit') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($slides): ?>
    <div class="admin-modal<?= $showModal ? ' open' : '' ?>" id="slideModal" data-modal>
        <div class="admin-modal-backdrop" data-modal-close></div>
        <div class="admin-modal-dialog wide" role="dialog" aria-modal="true" aria-labelledby="slideModalTitle">
            <div class="admin-modal-head">
                <h2 id="slideModalTitle">Sửa slide <?= (int) $formValues['id'] ?></h2>
                <button class="admin-modal-close" type="button" data-modal-close aria-label="Đóng"><?= icon('x') ?></button>
            </div>
            <div class="admin-modal-body">
                <?php if ($errors): ?>
                    <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form class="admin-form" method="post" action="<?= BASE_URL ?>/admin/slides.php" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="slide">
                    <input type="hidden" name="id" value="<?= (int) $formValues['id'] ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="title">Tiêu đề (alt / rê chuột)</label>
                            <input class="form-control" id="title" type="text" name="title" value="<?= e($formValues['title']) ?>" maxlength="200" required>
                        </div>
                        <div class="form-group">
                            <label for="link_url">Liên kết khi bấm</label>
                            <input class="form-control" id="link_url" type="text" name="link_url" value="<?= e((string) $formValues['link_url']) ?>" maxlength="255" placeholder="products.php hoặc https://...">
                        </div>
                        <div class="form-group full">
                            <label for="image">Đổi ảnh banner (JPG, PNG, WEBP – tối đa 3MB)</label>
                            <input class="form-control" id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview="#slidePreview">
                        </div>
                        <div class="form-group full">
                            <label>Ảnh hiện tại</label>
                            <img class="banner-preview" id="slidePreview" src="<?= e(media_url($formValues['image'], BASE_URL . '/assets/img/banners/b1.png')) ?>" alt="">
                        </div>
                        <div class="form-group full">
                            <label class="checkbox-line"><input type="checkbox" name="status" value="1" <?= (int) $formValues['status'] ? 'checked' : '' ?>> Hiển thị slide này trên trang chủ</label>
                        </div>
                    </div>
                    <div class="admin-form-actions">
                        <button class="btn" type="submit"><?= icon('check') ?> Lưu slide</button>
                        <button class="btn btn-ghost" type="button" data-modal-close>Hủy</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
