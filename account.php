<?php
require_once __DIR__ . '/includes/init.php';

require_login('account.php');

$userRow = db_row('SELECT * FROM users WHERE id = ?', [user_id()]);
if (!$userRow) {
    redirect('logout.php');
}

$tab = get_str('tab', 'profile');
if (!in_array($tab, ['profile', 'password'], true)) {
    $tab = 'profile';
}

$errorsProfile = [];
$errorsPassword = [];
$needsCurrentPassword = !in_array($userRow['role'], ['customer', 'staff'], true);

if (is_post() && post_str('form') === 'profile') {
    verify_csrf();
    $tab = 'profile';
    $name = post_str('name');
    $phone = post_str('phone');
    $address = post_str('address');
    $ward = post_str('ward');
    $city = post_str('city');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errorsProfile[] = 'Họ tên cần từ 2 đến 100 ký tự.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+\s().-]{8,20}$/', $phone)) {
        $errorsProfile[] = 'Số điện thoại không hợp lệ.';
    }
    if (mb_strlen($address) > 255 || mb_strlen($ward) > 100 || mb_strlen($city) > 100) {
        $errorsProfile[] = 'Địa chỉ quá dài. Vui lòng kiểm tra lại.';
    }
    if (!$errorsProfile && $phone !== '') {
        if ((int) db_value('SELECT COUNT(*) FROM users WHERE phone = ? AND id <> ?', [$phone, user_id()], 0) > 0) {
            $errorsProfile[] = 'Số điện thoại đã được tài khoản khác sử dụng.';
        }
    }
    if (!$errorsProfile) {
        db_exec('UPDATE users SET name = ?, phone = ?, address = ?, ward = ?, city = ?, updated_at = NOW() WHERE id = ?',
            [$name, $phone ?: null, $address ?: null, $ward ?: null, $city ?: null, user_id()]);
        $_SESSION['user']['name'] = $name;
        flash('success', 'Đã cập nhật thông tin tài khoản.');
        redirect('account.php?tab=profile');
    }
}

if (is_post() && post_str('form') === 'password') {
    verify_csrf();
    $tab = 'password';
    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if ($needsCurrentPassword && !password_verify($current, $userRow['password'])) {
        $errorsPassword[] = 'Mật khẩu hiện tại không đúng.';
    }
    if (mb_strlen($new) < 6) {
        $errorsPassword[] = 'Mật khẩu mới cần ít nhất 6 ký tự.';
    }
    if ($new !== $confirm) {
        $errorsPassword[] = 'Mật khẩu nhập lại không khớp.';
    }
    if (!$errorsPassword) {
        db_exec('UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), user_id()]);
        flash('success', 'Đã đổi mật khẩu thành công.');
        redirect('account.php?tab=password');
    }
}

$page_title = 'Tài khoản của tôi';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/index.php">Trang chủ</a>
        <span class="sep">/</span>
        <span class="current">Tài khoản</span>
    </nav>

    <div class="page-head">
        <div>
            <h1>Tài khoản của tôi</h1>
            <p><?= e($userRow['name']) ?> · <?= e($userRow['email']) ?></p>
        </div>
    </div>

    <?php $accountTab = $tab; require __DIR__ . '/includes/account-tabs.php'; ?>

    <div class="account-panel">
        <?php if ($tab === 'profile'): ?>
            <div class="account-card">
                <h2>Thông tin cá nhân</h2>
                <p class="sub">Cập nhật thông tin giao hàng để đặt hàng nhanh hơn.</p>

                <?php if ($errorsProfile): ?>
                    <div class="form-errors"><ul><?php foreach ($errorsProfile as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>

                <form method="post" action="<?= BASE_URL ?>/account.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form" value="profile">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Họ và tên</label>
                            <input class="form-control" id="name" type="text" name="name" value="<?= e($userRow['name']) ?>" required maxlength="100">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input class="form-control" type="email" value="<?= e($userRow['email'] ?? '') ?>" placeholder="Chưa cập nhật email" disabled>
                        </div>
                        <div class="form-group">
                            <label for="phone">Số điện thoại</label>
                            <input class="form-control" id="phone" type="tel" name="phone" value="<?= e($userRow['phone'] ?? '') ?>" maxlength="20">
                        </div>
                        <?= address_picker('province', 'city', 'city', (string) ($userRow['city'] ?? ''), 'Tỉnh / Thành phố') ?>
                        <?= address_picker('ward', 'ward', 'ward', (string) ($userRow['ward'] ?? ''), 'Xã / Phường') ?>
                        <div class="form-group full">
                            <label for="address">Địa chỉ</label>
                            <input class="form-control" id="address" type="text" name="address" value="<?= e($userRow['address'] ?? '') ?>" maxlength="255">
                        </div>
                    </div>
                    <button class="btn mt-2" type="submit"><?= icon('check') ?> Lưu thay đổi</button>
                </form>
            </div>
        <?php else: ?>
            <div class="account-card">
                <h2>Đổi mật khẩu</h2>
                <p class="sub"><?= $needsCurrentPassword ? 'Nên dùng mật khẩu từ 6 ký tự, có chữ và số.' : 'Chỉ cần nhập mật khẩu mới 2 lần.' ?></p>

                <?php if ($errorsPassword): ?>
                    <div class="form-errors"><ul><?php foreach ($errorsPassword as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>

                <form method="post" action="<?= BASE_URL ?>/account.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form" value="password">
                    <div class="form-grid">
                        <?php if ($needsCurrentPassword): ?>
                            <div class="form-group full">
                                <label for="current_password">Mật khẩu hiện tại</label>
                                <input class="form-control" id="current_password" type="password" name="current_password" required>
                            </div>
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="new_password">Mật khẩu mới</label>
                            <input class="form-control" id="new_password" type="password" name="new_password" required>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Nhập lại mật khẩu mới</label>
                            <input class="form-control" id="confirm_password" type="password" name="confirm_password" required>
                        </div>
                    </div>
                    <button class="btn btn-outline mt-2" type="submit"><?= icon('shield') ?> Đổi mật khẩu</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
