<?php
require_once __DIR__ . '/includes/init.php';

$redirect = safe_redirect_target(get_str('redirect'), '');

if (is_logged_in()) {
    redirect($redirect !== '' ? $redirect : 'index.php');
}

$form = ['name' => '', 'email' => '', 'phone' => '', 'address' => ''];
$errors = [];

if (is_post()) {
    verify_csrf();
    foreach ($form as $field => $_) {
        $form[$field] = post_str($field);
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 100) {
        $errors[] = 'Họ tên cần từ 2 đến 100 ký tự.';
    }
    if ($form['phone'] === '') {
        $errors[] = 'Vui lòng nhập số điện thoại.';
    } elseif (!preg_match('/^[0-9+\s().-]{8,20}$/', $form['phone'])) {
        $errors[] = 'Số điện thoại không hợp lệ.';
    }
    if ($form['email'] !== '' && (mb_strlen($form['email']) > 150 || !filter_var($form['email'], FILTER_VALIDATE_EMAIL))) {
        $errors[] = 'Email không hợp lệ.';
    }
    if (mb_strlen($form['address']) > 255) {
        $errors[] = 'Địa chỉ tối đa 255 ký tự.';
    }
    if (mb_strlen($password) < 6) {
        $errors[] = 'Mật khẩu cần ít nhất 6 ký tự.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Mật khẩu nhập lại không khớp.';
    }
    if (!$errors) {
        if ($form['email'] !== '') {
            if ((int) db_value('SELECT COUNT(*) FROM users WHERE email = ?', [$form['email']], 0) > 0) {
                $errors[] = 'Email này đã được sử dụng.';
            }
        }
        if ((int) db_value('SELECT COUNT(*) FROM users WHERE phone = ?', [$form['phone']], 0) > 0) {
            $errors[] = 'Số điện thoại này đã được sử dụng.';
        }
    }

    if (!$errors) {
        db_exec('INSERT INTO users (name, email, phone, password, role, address, status, created_at)
            VALUES (?, ?, ?, ?, \'customer\', ?, 1, NOW())', [
            $form['name'],
            $form['email'] ?: null,
            $form['phone'],
            password_hash($password, PASSWORD_DEFAULT),
            $form['address'] ?: null,
        ]);
        $newId = db_insert_id();
        merge_guest_cart($newId);
        $newUser = db_row('SELECT * FROM users WHERE id = ?', [$newId]);
        login_user($newUser);
        flash('success', 'Tạo tài khoản thành công. Chào mừng bạn đến với ' . setting('site_name', APP_NAME) . '!');
        redirect($redirect !== '' ? $redirect : 'index.php');
    }
}

$page_title = 'Đăng ký';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="auth-layout single">
        <div class="auth-card">
            <h1>Đăng ký</h1>
            <p class="sub">Tạo tài khoản để theo dõi đơn hàng và nhận ưu đãi thành viên.</p>

            <?php if ($errors): ?>
                <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/register.php<?= $redirect !== '' ? '?redirect=' . urlencode($redirect) : '' ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="name">Họ và tên <span class="required">*</span></label>
                    <input class="form-control" id="name" type="text" name="name" value="<?= e($form['name']) ?>" placeholder="Nguyễn Văn A" maxlength="100" autocomplete="name" required autofocus>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input class="form-control" id="email" type="email" name="email" value="<?= e($form['email']) ?>" placeholder="ban@example.com (không bắt buộc)" maxlength="150" autocomplete="email">
                </div>
                <div class="form-group">
                    <label for="phone">Số điện thoại <span class="required">*</span></label>
                    <input class="form-control" id="phone" type="tel" name="phone" value="<?= e($form['phone']) ?>" placeholder="0909 123 456" maxlength="20" autocomplete="tel" required>
                </div>
                <div class="form-group">
                    <label for="address">Địa chỉ</label>
                    <input class="form-control" id="address" type="text" name="address" value="<?= e($form['address']) ?>" placeholder="Số nhà, đường, xã/phường, tỉnh/thành" maxlength="255" autocomplete="street-address">
                </div>
                <div class="form-group">
                    <label for="password">Mật khẩu <span class="required">*</span></label>
                    <div class="password-field">
                        <input class="form-control" id="password" type="password" name="password" placeholder="Tối thiểu 6 ký tự" autocomplete="new-password" required>
                        <button class="password-toggle" type="button" data-toggle-password="#password" aria-label="Xem mật khẩu">
                            <span class="eye-show"><?= icon('eye') ?></span>
                            <span class="eye-hide"><?= icon('eye-off') ?></span>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="password_confirm">Nhập lại mật khẩu <span class="required">*</span></label>
                    <div class="password-field">
                        <input class="form-control" id="password_confirm" type="password" name="password_confirm" placeholder="Nhập lại mật khẩu" autocomplete="new-password" required>
                        <button class="password-toggle" type="button" data-toggle-password="#password_confirm" aria-label="Xem mật khẩu">
                            <span class="eye-show"><?= icon('eye') ?></span>
                            <span class="eye-hide"><?= icon('eye-off') ?></span>
                        </button>
                    </div>
                </div>
                <button class="btn btn-block btn-lg" type="submit">Tạo tài khoản</button>
            </form>

            <p class="auth-footer">Đã có tài khoản? <a href="<?= BASE_URL ?>/login.php<?= $redirect !== '' ? '?redirect=' . urlencode($redirect) : '' ?>">Đăng nhập</a></p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
