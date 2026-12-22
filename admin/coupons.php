<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin();

$page_title = 'Mã giảm giá';
$page_subtitle = 'Tạo và quản lý voucher khuyến mãi.';
$active = 'coupons';

$formValues = [
    'id' => 0, 'code' => '', 'name' => '', 'type' => 'percent', 'value' => '',
    'min_order' => '0', 'max_discount' => '', 'usage_limit' => '', 'used' => 0,
    'starts_at' => null, 'ends_at' => null, 'status' => 1,
];
$errors = [];
$showModal = false;

$editId = get_int('edit');
if ($editId > 0) {
    $found = db_row('SELECT * FROM coupons WHERE id = ?', [$editId]);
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
            'id'           => post_int('id'),
            'code'         => strtoupper(post_str('code')),
            'name'         => post_str('name'),
            'type'         => in_array(post_str('type'), ['percent', 'fixed'], true) ? post_str('type') : 'percent',
            'value'        => post_str('value'),
            'min_order'    => post_str('min_order'),
            'max_discount' => post_str('max_discount'),
            'usage_limit'  => post_str('usage_limit'),
            'used'         => 0,
            'starts_at'    => post_str('starts_at') ? str_replace('T', ' ', post_str('starts_at')) . ':00' : null,
            'ends_at'      => post_str('ends_at') ? str_replace('T', ' ', post_str('ends_at')) . ':00' : null,
            'status'       => isset($_POST['status']) ? 1 : 0,
        ];
        $showModal = true;

        if (!preg_match('/^[A-Z0-9_-]{3,50}$/', $formValues['code'])) {
            $errors[] = 'Mã giảm giá gồm 3–50 ký tự chữ, số, gạch ngang hoặc gạch dưới.';
        }
        if ($formValues['name'] === '') {
            $errors[] = 'Vui lòng nhập tên chương trình giảm giá.';
        } elseif (mb_strlen($formValues['name']) > 150) {
            $errors[] = 'Tên chương trình tối đa 150 ký tự.';
        }
        $maxMoney = 9999999999.99;
        if (!is_numeric($formValues['value']) || (float) $formValues['value'] <= 0 || (float) $formValues['value'] > $maxMoney) {
            $errors[] = 'Giá trị giảm phải lớn hơn 0 và không vượt quá 9.999.999.999,99đ.';
        } elseif ($formValues['type'] === 'percent' && (float) $formValues['value'] > 100) {
            $errors[] = 'Mức giảm theo phần trăm không được vượt quá 100%.';
        }
        if ($formValues['min_order'] !== '' && (!is_numeric($formValues['min_order']) || (float) $formValues['min_order'] < 0 || (float) $formValues['min_order'] > $maxMoney)) {
            $errors[] = 'Đơn tối thiểu không hợp lệ.';
        }
        if ($formValues['max_discount'] !== '' && (!is_numeric($formValues['max_discount']) || (float) $formValues['max_discount'] < 0 || (float) $formValues['max_discount'] > $maxMoney)) {
            $errors[] = 'Giảm tối đa không hợp lệ.';
        }
        if ($formValues['usage_limit'] !== '' && (!is_numeric($formValues['usage_limit']) || (int) $formValues['usage_limit'] < 1 || (int) $formValues['usage_limit'] > 1000000)) {
            $errors[] = 'Số lượt sử dụng không hợp lệ (tối đa 1.000.000).';
        }
        if ($formValues['starts_at'] && $formValues['ends_at'] && $formValues['ends_at'] <= $formValues['starts_at']) {
            $errors[] = 'Thời gian kết thúc phải sau thời gian bắt đầu.';
        }
        if (!$errors) {
            if ((int) db_value('SELECT COUNT(*) FROM coupons WHERE code = ? AND id <> ?', [$formValues['code'], $formValues['id']], 0) > 0) {
                $errors[] = 'Mã giảm giá này đã tồn tại.';
            }
        }

        if (!$errors) {
            $maxDiscount = $formValues['max_discount'] !== '' ? (float) $formValues['max_discount'] : null;
            $usageLimit = $formValues['usage_limit'] !== '' ? (int) $formValues['usage_limit'] : null;
            if ($formValues['id']) {
                db_exec('UPDATE coupons SET code = ?, name = ?, type = ?, value = ?, min_order = ?, max_discount = ?, usage_limit = ?, starts_at = ?, ends_at = ?, status = ? WHERE id = ?', [
                    $formValues['code'], $formValues['name'], $formValues['type'], (float) $formValues['value'],
                    (float) $formValues['min_order'], $maxDiscount, $usageLimit, $formValues['starts_at'],
                    $formValues['ends_at'], $formValues['status'], $formValues['id'],
                ]);
                flash('success', 'Đã cập nhật mã giảm giá.');
            } else {
                db_exec('INSERT INTO coupons (code, name, type, value, min_order, max_discount, usage_limit, used, starts_at, ends_at, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, NOW())', [
                    $formValues['code'], $formValues['name'], $formValues['type'], (float) $formValues['value'],
                    (float) $formValues['min_order'], $maxDiscount, $usageLimit, $formValues['starts_at'],
                    $formValues['ends_at'], $formValues['status'],
                ]);
                flash('success', 'Đã tạo mã giảm giá mới.');
            }
            redirect('admin/coupons.php');
        }
    }

    if ($action === 'delete') {
        db_exec('DELETE FROM coupons WHERE id = ?', [post_int('id')]);
        flash('success', 'Đã xóa mã giảm giá.');
        redirect('admin/coupons.php');
    }
}

$coupons = db_rows('SELECT * FROM coupons ORDER BY id DESC');

$toInputDate = static fn (?string $value): string => $value ? date('Y-m-d\TH:i', strtotime($value)) : '';

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-toolbar">
    <span class="muted small"><?= count($coupons) ?> mã giảm giá</span>
    <?php if ((int) $formValues['id'] > 0): ?>
        <a class="btn" href="<?= BASE_URL ?>/admin/coupons.php"><?= icon('plus') ?> Tạo mã giảm giá</a>
    <?php else: ?>
        <button class="btn" type="button" data-modal-open="#couponModal"><?= icon('plus') ?> Tạo mã giảm giá</button>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('tag') ?> Danh sách mã giảm giá</h2>
    </div>
    <div class="panel-body p0">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Mã</th><th>Giá trị</th><th class="num">Đơn tối thiểu</th><th class="center">Đã dùng</th><th>Hiệu lực</th><th class="center">Trạng thái</th><th></th></tr></thead>
                <tbody>
                <?php if (!$coupons): ?>
                    <tr><td colspan="7" class="table-empty">Chưa có mã giảm giá nào.</td></tr>
                <?php endif; ?>
                <?php foreach ($coupons as $coupon): ?>
                    <tr>
                        <td><strong><?= e($coupon['code']) ?></strong><br><span class="muted small"><?= e($coupon['name']) ?></span></td>
                        <td><?= $coupon['type'] === 'percent' ? (int) $coupon['value'] . '%' : money((float) $coupon['value']) ?><?= $coupon['max_discount'] ? '<br><span class="muted small">Tối đa ' . money((float) $coupon['max_discount']) . '</span>' : '' ?></td>
                        <td class="num"><?= money((float) $coupon['min_order']) ?></td>
                        <td class="center"><?= (int) $coupon['used'] ?><?= $coupon['usage_limit'] !== null ? ' / ' . (int) $coupon['usage_limit'] : '' ?></td>
                        <td class="small"><?= $coupon['starts_at'] ? format_date($coupon['starts_at']) : 'Không giới hạn' ?><br>→ <?= $coupon['ends_at'] ? format_date($coupon['ends_at']) : 'Không giới hạn' ?></td>
                        <td class="center"><?= (int) $coupon['status'] ? '<span class="badge badge-success">Hoạt động</span>' : '<span class="badge badge-secondary">Đã khóa</span>' ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/coupons.php?edit=<?= (int) $coupon['id'] ?>" title="Sửa"><?= icon('edit') ?></a>
                                <form method="post" action="<?= BASE_URL ?>/admin/coupons.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $coupon['id'] ?>">
                                    <button class="btn btn-soft-danger btn-sm" type="submit" data-confirm="Xóa mã “<?= e($coupon['code']) ?>”?" title="Xóa"><?= icon('trash') ?></button>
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

<div class="admin-modal<?= $showModal ? ' open' : '' ?>" id="couponModal" data-modal>
    <div class="admin-modal-backdrop" data-modal-close></div>
    <div class="admin-modal-dialog wide" role="dialog" aria-modal="true" aria-labelledby="couponModalTitle">
        <div class="admin-modal-head">
            <h2 id="couponModalTitle"><?= (int) $formValues['id'] ? 'Sửa mã giảm giá' : 'Tạo mã giảm giá' ?></h2>
            <button class="admin-modal-close" type="button" data-modal-close aria-label="Đóng"><?= icon('x') ?></button>
        </div>
        <div class="admin-modal-body">
            <?php if ($errors): ?>
                <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form class="admin-form" method="post" action="<?= BASE_URL ?>/admin/coupons.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) $formValues['id'] ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="code">Mã giảm giá <span class="required">*</span></label>
                        <input class="form-control" id="code" type="text" name="code" value="<?= e($formValues['code']) ?>" maxlength="50" placeholder="VD: WELCOME10" required>
                    </div>
                    <div class="form-group">
                        <label for="name">Tên chương trình <span class="required">*</span></label>
                        <input class="form-control" id="name" type="text" name="name" value="<?= e($formValues['name']) ?>" maxlength="150" required>
                    </div>
                    <div class="form-group">
                        <label for="type">Loại giảm</label>
                        <select class="form-select" id="type" name="type">
                            <option value="percent" <?= $formValues['type'] === 'percent' ? 'selected' : '' ?>>Phần trăm (%)</option>
                            <option value="fixed" <?= $formValues['type'] === 'fixed' ? 'selected' : '' ?>>Số tiền (đ)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="value">Giá trị <span class="required">*</span></label>
                        <input class="form-control" id="value" type="number" name="value" value="<?= e((string) $formValues['value']) ?>" min="0" step="any" required>
                    </div>
                    <div class="form-group">
                        <label for="min_order">Đơn tối thiểu (đ)</label>
                        <input class="form-control" id="min_order" type="number" name="min_order" value="<?= e((string) $formValues['min_order']) ?>" min="0" step="1000">
                    </div>
                    <div class="form-group">
                        <label for="max_discount">Giảm tối đa (đ)</label>
                        <input class="form-control" id="max_discount" type="number" name="max_discount" value="<?= e((string) ($formValues['max_discount'] ?? '')) ?>" min="0" step="1000" placeholder="Không giới hạn">
                    </div>
                    <div class="form-group">
                        <label for="usage_limit">Số lượt sử dụng</label>
                        <input class="form-control" id="usage_limit" type="number" name="usage_limit" value="<?= e((string) ($formValues['usage_limit'] ?? '')) ?>" min="1" placeholder="Không giới hạn">
                    </div>
                    <div class="form-group">
                        <label>Đã dùng</label>
                        <input class="form-control" type="text" value="<?= (int) $formValues['used'] ?> lượt" disabled>
                    </div>
                    <div class="form-group">
                        <label for="starts_at">Bắt đầu</label>
                        <input class="form-control" id="starts_at" type="datetime-local" name="starts_at" value="<?= e($toInputDate($formValues['starts_at'])) ?>">
                    </div>
                    <div class="form-group">
                        <label for="ends_at">Kết thúc</label>
                        <input class="form-control" id="ends_at" type="datetime-local" name="ends_at" value="<?= e($toInputDate($formValues['ends_at'])) ?>">
                    </div>
                    <div class="form-group full">
                        <label class="checkbox-line"><input type="checkbox" name="status" value="1" <?= (int) $formValues['status'] ? 'checked' : '' ?>> Kích hoạt mã giảm giá</label>
                    </div>
                </div>
                <div class="admin-form-actions">
                    <button class="btn" type="submit"><?= icon('check') ?> Lưu mã giảm giá</button>
                    <button class="btn btn-ghost" type="button" data-modal-close>Hủy</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
