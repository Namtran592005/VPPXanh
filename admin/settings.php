<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin();

$page_title = 'Cài đặt cửa hàng';
$page_subtitle = 'Thông tin liên hệ, giao hàng và thanh toán.';
$active = 'settings';

$keys = [
    'site_name', 'site_tagline', 'site_phone', 'site_email', 'site_address', 'working_hours',
    'shipping_fee', 'free_shipping_threshold',
    'facebook_url', 'zalo_url',
];

$current = array_column(db_rows('SELECT setting_key, setting_value FROM settings'), 'setting_value', 'setting_key');
$values = [];
foreach ($keys as $key) {
    $values[$key] = (string) ($current[$key] ?? '');
}
$errors = [];

if (is_post()) {
    verify_csrf();
    foreach ($keys as $key) {
        $values[$key] = post_str($key);
        if (mb_strlen($values[$key]) > 5000) {
            $errors[] = 'Giá trị cài đặt quá dài (tối đa 5.000 ký tự).';
            break;
        }
    }
    if ($values['site_name'] === '') {
        $errors[] = 'Tên cửa hàng không được để trống.';
    }
    foreach (['shipping_fee', 'free_shipping_threshold'] as $numericKey) {
        if (!is_numeric($values[$numericKey]) || (float) $values[$numericKey] < 0) {
            $errors[] = 'Phí giao hàng và ngưỡng miễn phí phải là số không âm.';
            break;
        }
    }
    if (!filter_var($values['site_email'], FILTER_VALIDATE_EMAIL) && $values['site_email'] !== '') {
        $errors[] = 'Email cửa hàng không hợp lệ.';
    }

    if (!$errors) {
        foreach ($keys as $key) {
            db_exec('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                ON DUPLICATE KEY UPDATE setting_value = ?', [$key, $values[$key], $values[$key]]);
        }
        flash('success', 'Đã lưu cài đặt cửa hàng.');
        redirect('admin/settings.php');
    }
}

require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if ($errors): ?>
    <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form class="admin-form settings-form" method="post" action="<?= BASE_URL ?>/admin/settings.php">
    <?= csrf_field() ?>
    <div class="detail-grid">
        <div>
            <div class="panel">
                <div class="panel-head"><h2><?= icon('home') ?> Thông tin cửa hàng</h2></div>
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="site_name">Tên cửa hàng <span class="required">*</span></label>
                            <input class="form-control" id="site_name" type="text" name="site_name" value="<?= e($values['site_name']) ?>" maxlength="150" required>
                        </div>
                        <div class="form-group">
                            <label for="site_tagline">Khẩu hiệu</label>
                            <input class="form-control" id="site_tagline" type="text" name="site_tagline" value="<?= e($values['site_tagline']) ?>" maxlength="200">
                        </div>
                        <div class="form-group">
                            <label for="site_phone">Hotline</label>
                            <input class="form-control" id="site_phone" type="text" name="site_phone" value="<?= e($values['site_phone']) ?>" maxlength="30">
                        </div>
                        <div class="form-group">
                            <label for="site_email">Email</label>
                            <input class="form-control" id="site_email" type="email" name="site_email" value="<?= e($values['site_email']) ?>" maxlength="150">
                        </div>
                        <div class="form-group full">
                            <label for="site_address">Địa chỉ cửa hàng</label>
                            <input class="form-control" id="site_address" type="text" name="site_address" value="<?= e($values['site_address']) ?>" maxlength="255">
                        </div>
                        <div class="form-group full">
                            <label for="working_hours">Giờ mở cửa</label>
                            <input class="form-control" id="working_hours" type="text" name="working_hours" value="<?= e($values['working_hours']) ?>" maxlength="100">
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head"><h2><?= icon('truck') ?> Giao hàng</h2></div>
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="shipping_fee">Phí giao hàng mặc định (đ)</label>
                            <input class="form-control" id="shipping_fee" type="number" name="shipping_fee" value="<?= e($values['shipping_fee']) ?>" min="0" step="1000">
                        </div>
                        <div class="form-group">
                            <label for="free_shipping_threshold">Miễn phí giao hàng từ (đ)</label>
                            <input class="form-control" id="free_shipping_threshold" type="number" name="free_shipping_threshold" value="<?= e($values['free_shipping_threshold']) ?>" min="0" step="1000">
                            <span class="form-hint">Đặt 0 nếu không áp dụng miễn phí giao hàng.</span>
                        </div>
                        <div class="form-group full">
                            <div class="info-box">Cửa hàng hiện chỉ hỗ trợ thanh toán khi nhận hàng (COD).</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="panel">
                <div class="panel-head"><h2><?= icon('message') ?> Mạng xã hội</h2></div>
                <div class="panel-body">
                    <div class="form-group mb-2">
                        <label for="facebook_url">Facebook</label>
                        <input class="form-control" id="facebook_url" type="url" name="facebook_url" value="<?= e($values['facebook_url']) ?>" maxlength="255">
                    </div>
                    <div class="form-group">
                        <label for="zalo_url">Zalo</label>
                        <input class="form-control" id="zalo_url" type="text" name="zalo_url" value="<?= e($values['zalo_url']) ?>" maxlength="255">
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-body">
                    <button class="btn btn-block" type="submit"><?= icon('check') ?> Lưu cài đặt</button>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
