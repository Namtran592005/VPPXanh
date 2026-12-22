<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin();

$page_title = 'Quản lý nhân viên';
$page_subtitle = 'Tài khoản nhân viên có quyền làm việc trong trang quản trị.';
$active = 'employees';

$formValues = ['id' => 0, 'name' => '', 'email' => '', 'phone' => '', 'password' => '', 'status' => 1];
$errors = [];
$showModal = false;

$editId = get_int('edit');
if ($editId > 0) {
    $found = db_row("SELECT * FROM users WHERE id = ? AND role = 'staff'", [$editId]);
    if ($found) {
        $formValues = $found;
        $formValues['password'] = '';
        $showModal = true;
    }
}

if (is_post()) {
    verify_csrf();
    $action = post_str('action');

    if ($action === 'save') {
        $formValues = [
            'id'       => post_int('id'),
            'name'     => post_str('name'),
            'email'    => post_str('email'),
            'phone'    => post_str('phone'),
            'password' => (string) ($_POST['password'] ?? ''),
            'status'   => isset($_POST['status']) ? 1 : 0,
        ];
        $showModal = true;

        if (mb_strlen($formValues['name']) < 2 || mb_strlen($formValues['name']) > 100) {
            $errors[] = 'Họ tên cần từ 2 đến 100 ký tự.';
        }
        if ($formValues['phone'] === '') {
            $errors[] = 'Vui lòng nhập số điện thoại.';
        } elseif (!preg_match('/^[0-9+\s().-]{8,20}$/', $formValues['phone'])) {
            $errors[] = 'Số điện thoại không hợp lệ.';
        }
        if ($formValues['email'] !== '' && (mb_strlen($formValues['email']) > 150 || !filter_var($formValues['email'], FILTER_VALIDATE_EMAIL))) {
            $errors[] = 'Email không hợp lệ.';
        }
        if ($formValues['id'] === 0 && $formValues['password'] === '') {
            $errors[] = 'Vui lòng nhập mật khẩu cho nhân viên mới.';
        } elseif ($formValues['password'] !== '' && mb_strlen($formValues['password']) < 6) {
            $errors[] = 'Mật khẩu cần ít nhất 6 ký tự.';
        }
        if (!$errors && (int) db_value('SELECT COUNT(*) FROM users WHERE phone = ? AND id <> ?', [$formValues['phone'], $formValues['id']], 0) > 0) {
            $errors[] = 'Số điện thoại này đã được sử dụng.';
        }
        if (!$errors && $formValues['email'] !== '' && (int) db_value('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$formValues['email'], $formValues['id']], 0) > 0) {
            $errors[] = 'Email này đã được sử dụng.';
        }

        if (!$errors) {
            if ($formValues['id']) {
                if ($formValues['password'] !== '') {
                    db_exec('UPDATE users SET name = ?, email = ?, phone = ?, password = ?, status = ?, updated_at = NOW() WHERE id = ? AND role = \'staff\'', [
                        $formValues['name'], $formValues['email'] ?: null, $formValues['phone'],
                        password_hash($formValues['password'], PASSWORD_DEFAULT), $formValues['status'], $formValues['id'],
                    ]);
                } else {
                    db_exec('UPDATE users SET name = ?, email = ?, phone = ?, status = ?, updated_at = NOW() WHERE id = ? AND role = \'staff\'', [
                        $formValues['name'], $formValues['email'] ?: null, $formValues['phone'], $formValues['status'], $formValues['id'],
                    ]);
                }
                flash('success', 'Đã cập nhật tài khoản nhân viên.');
            } else {
                db_exec('INSERT INTO users (name, email, phone, password, role, status, created_at) VALUES (?, ?, ?, ?, \'staff\', ?, NOW())', [
                    $formValues['name'], $formValues['email'] ?: null, $formValues['phone'],
                    password_hash($formValues['password'], PASSWORD_DEFAULT), $formValues['status'],
                ]);
                flash('success', 'Đã tạo tài khoản nhân viên.');
            }
            redirect('admin/employees.php');
        }
    }

    if ($action === 'toggle') {
        $staffId = post_int('id');
        $staff = db_row("SELECT * FROM users WHERE id = ? AND role = 'staff'", [$staffId]);
        if ($staff) {
            db_exec('UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?', [(int) $staff['status'] ? 0 : 1, $staffId]);
            flash('success', (int) $staff['status'] ? 'Đã khóa tài khoản nhân viên.' : 'Đã mở khóa tài khoản nhân viên.');
        }
        redirect('admin/employees.php');
    }

    if ($action === 'delete') {
        $staffId = post_int('id');
        if ((int) db_value('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$staffId], 0) > 0) {
            flash('warning', 'Nhân viên đã có đơn hàng, không thể xóa. Hãy khóa tài khoản thay vì xóa.');
        } else {
            db_exec("DELETE FROM users WHERE id = ? AND role = 'staff'", [$staffId]);
            flash('success', 'Đã xóa tài khoản nhân viên.');
        }
        redirect('admin/employees.php');
    }
}

$staffList = db_rows("SELECT * FROM users WHERE role = 'staff' ORDER BY id DESC");

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-toolbar">
    <span class="muted small"><?= count($staffList) ?> tài khoản nhân viên</span>
    <?php if ((int) $formValues['id'] > 0): ?>
        <a class="btn" href="<?= BASE_URL ?>/admin/employees.php"><?= icon('plus') ?> Thêm nhân viên</a>
    <?php else: ?>
        <button class="btn" type="button" data-modal-open="#employeeModal"><?= icon('plus') ?> Thêm nhân viên</button>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('users') ?> Danh sách nhân viên</h2>
    </div>
    <div class="panel-body p0">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Nhân viên</th><th>Liên hệ</th><th class="center">Trạng thái</th><th>Ngày tạo</th><th></th></tr></thead>
                <tbody>
                <?php if (!$staffList): ?>
                    <tr><td colspan="5" class="table-empty">Chưa có tài khoản nhân viên nào.</td></tr>
                <?php endif; ?>
                <?php foreach ($staffList as $staff): ?>
                    <tr>
                        <td>
                            <div class="table-user">
                                <span class="table-avatar"><?= e(mb_strtoupper(mb_substr($staff['name'], 0, 1))) ?></span>
                                <div><strong><?= e($staff['name']) ?></strong><br><span class="muted small"><?= e($staff['email'] ?: 'Chưa có email') ?></span></div>
                            </div>
                        </td>
                        <td><?= e($staff['phone'] ?: '—') ?></td>
                        <td class="center"><?= (int) $staff['status'] ? '<span class="badge badge-success">Hoạt động</span>' : '<span class="badge badge-danger">Đã khóa</span>' ?></td>
                        <td class="nowrap"><?= format_date($staff['created_at']) ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/employees.php?edit=<?= (int) $staff['id'] ?>" title="Sửa / đổi mật khẩu"><?= icon('edit') ?></a>
                                <form method="post" action="<?= BASE_URL ?>/admin/employees.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int) $staff['id'] ?>">
                                    <button class="btn <?= (int) $staff['status'] ? 'btn-soft-danger' : 'btn-soft-success' ?> btn-sm" type="submit" data-confirm="<?= (int) $staff['status'] ? 'Khóa' : 'Mở khóa' ?> tài khoản <?= e($staff['name']) ?>?">
                                        <?= icon((int) $staff['status'] ? 'x' : 'check') ?>
                                    </button>
                                </form>
                                <form method="post" action="<?= BASE_URL ?>/admin/employees.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $staff['id'] ?>">
                                    <button class="btn btn-soft-danger btn-sm" type="submit" data-confirm="Xóa tài khoản nhân viên <?= e($staff['name']) ?>?"><?= icon('trash') ?></button>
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

<div class="admin-modal<?= $showModal ? ' open' : '' ?>" id="employeeModal" data-modal>
    <div class="admin-modal-backdrop" data-modal-close></div>
    <div class="admin-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="employeeModalTitle">
        <div class="admin-modal-head">
            <h2 id="employeeModalTitle"><?= (int) $formValues['id'] ? 'Sửa nhân viên' : 'Thêm nhân viên' ?></h2>
            <button class="admin-modal-close" type="button" data-modal-close aria-label="Đóng"><?= icon('x') ?></button>
        </div>
        <div class="admin-modal-body">
            <?php if ($errors): ?>
                <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form class="admin-form" method="post" action="<?= BASE_URL ?>/admin/employees.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) $formValues['id'] ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Họ tên <span class="required">*</span></label>
                        <input class="form-control" id="name" type="text" name="name" value="<?= e($formValues['name']) ?>" maxlength="100" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Số điện thoại <span class="required">*</span></label>
                        <input class="form-control" id="phone" type="tel" name="phone" value="<?= e($formValues['phone']) ?>" maxlength="20" required>
                    </div>
                    <div class="form-group full">
                        <label for="email">Email</label>
                        <input class="form-control" id="email" type="email" name="email" value="<?= e((string) $formValues['email']) ?>" maxlength="150">
                    </div>
                    <div class="form-group full">
                        <label for="password">Mật khẩu <?= (int) $formValues['id'] ? '' : '<span class="required">*</span>' ?></label>
                        <input class="form-control" id="password" type="password" name="password" minlength="6" <?= (int) $formValues['id'] ? 'placeholder="Để trống nếu không đổi mật khẩu"' : 'required' ?>>
                        <span class="form-hint">Nhập mật khẩu mới nếu muốn đổi mật khẩu của nhân viên.</span>
                    </div>
                    <div class="form-group full">
                        <label class="checkbox-line"><input type="checkbox" name="status" value="1" <?= (int) $formValues['status'] ? 'checked' : '' ?>> Cho phép đăng nhập quản trị</label>
                    </div>
                </div>
                <div class="admin-form-actions">
                    <button class="btn" type="submit"><?= icon('check') ?> Lưu nhân viên</button>
                    <button class="btn btn-ghost" type="button" data-modal-close>Hủy</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
