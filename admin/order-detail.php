<?php
require_once __DIR__ . '/includes/admin-auth.php';

$id = get_int('id');
$returnUrl = return_url('admin/orders.php');
$order = find_order($id);
if (!$order) {
    flash('danger', 'Không tìm thấy đơn hàng.');
    redirect('admin/orders.php');
}

$allowedTransitions = [
    'pending'   => ['confirmed', 'cancelled'],
    'confirmed' => ['shipping', 'cancelled'],
    'shipping'  => ['completed', 'cancelled'],
    'completed' => [],
    'cancelled' => [],
];

if (is_post()) {
    verify_csrf();
    $action = post_str('action');

    if ($action === 'status') {
        $newStatus = post_str('status');
        $oldStatus = $order['status'];
        if (!in_array($newStatus, $allowedTransitions[$oldStatus] ?? [], true)) {
            flash('danger', 'Không thể chuyển trạng thái từ “' . order_status_label($oldStatus) . '” sang “' . order_status_label($newStatus) . '”.');
        } else {
            try {
                db()->begin_transaction();
                $locked = db_row('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id]);
                if (!$locked || $locked['status'] !== $oldStatus) {
                    throw new RuntimeException('Đơn hàng vừa được thay đổi bởi thao tác khác.');
                }
                if ($newStatus === 'cancelled') {
                    restore_order_stock($id);
                }
                $paymentStatus = $locked['payment_status'];
                if ($newStatus === 'completed' && $locked['payment_method'] === 'cod') {
                    $paymentStatus = 'paid';
                }
                db_exec('UPDATE orders SET status = ?, payment_status = ?, updated_at = NOW() WHERE id = ?', [$newStatus, $paymentStatus, $id]);
                db()->commit();
                flash('success', 'Đã cập nhật trạng thái đơn hàng thành “' . order_status_label($newStatus) . '”.');
            } catch (Throwable $e) {
                db()->rollback();
                flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'Không thể cập nhật đơn hàng.');
            }
        }
    }

    if ($action === 'payment') {
        $payment = post_str('payment_status');
        if (in_array($payment, ['paid', 'unpaid'], true)) {
            db_exec('UPDATE orders SET payment_status = ?, updated_at = NOW() WHERE id = ?', [$payment, $id]);
            flash('success', 'Đã cập nhật trạng thái thanh toán.');
        }
    }

    if ($action === 'address') {
        try {
            db()->begin_transaction();
            $locked = db_row('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id]);
            if (!$locked) {
                throw new RuntimeException('Không tìm thấy đơn hàng.');
            }
            if ($locked['status'] !== 'pending') {
                throw new RuntimeException('Chỉ có thể sửa địa chỉ khi đơn hàng chưa được xác nhận.');
            }
            $address = post_str('shipping_address');
            $ward = post_str('ward');
            $city = post_str('city');
            if ($address === '' || $city === '') {
                throw new RuntimeException('Vui lòng nhập địa chỉ và tỉnh/thành phố.');
            }
            if (mb_strlen($address) > 255 || mb_strlen($ward) > 100 || mb_strlen($city) > 100) {
                throw new RuntimeException('Địa chỉ quá dài. Vui lòng kiểm tra lại.');
            }
            db_exec('UPDATE orders SET shipping_address = ?, ward = ?, city = ?, updated_at = NOW() WHERE id = ?', [
                $address, $ward ?: null, $city, $id,
            ]);
            db()->commit();
            flash('success', 'Đã cập nhật địa chỉ giao hàng.');
        } catch (Throwable $e) {
            db()->rollback();
            flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'Không thể cập nhật địa chỉ.');
        }
    }

    redirect('admin/order-detail.php?id=' . $id);
}

$items = order_items($id);
$fullAddress = implode(', ', array_filter([$order['shipping_address'], $order['ward'], $order['city']]));
$statusSteps = ['pending' => 'Đặt hàng', 'confirmed' => 'Xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành'];
$rank = ['pending' => 1, 'confirmed' => 2, 'shipping' => 3, 'completed' => 4];
$currentRank = $rank[$order['status']] ?? 0;

$page_title = 'Đơn hàng ' . $order['order_code'];
$page_subtitle = 'Chi tiết và xử lý đơn hàng.';
$active = 'orders';

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-toolbar">
    <a class="btn btn-outline btn-sm" href="<?= e($returnUrl) ?>"><?= icon('chevron-left') ?> Danh sách đơn hàng</a>
    <div class="d-flex gap-1 flex-wrap">
        <a class="btn btn-sm" href="<?= BASE_URL ?>/invoice.php?id=<?= (int) $order['id'] ?>" target="_blank"><?= icon('printer') ?> In hóa đơn</a>
    </div>
</div>

<div class="detail-grid">
    <div>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2><?= icon('package') ?> Đơn hàng <?= e($order['order_code']) ?></h2>
                    <p>Đặt lúc <?= format_date($order['created_at'], true) ?> · Mã hóa đơn: <?= e($order['invoice_no'] ?: '—') ?></p>
                </div>
                <div class="d-flex gap-1 flex-wrap"><?= order_status_badge($order['status']) ?><?= payment_status_badge($order['payment_status']) ?></div>
            </div>
            <div class="panel-body">
                <?php if ($order['status'] === 'cancelled'): ?>
                    <div class="form-errors">Đơn hàng đã bị hủy.</div>
                <?php else: ?>
                    <div class="status-steps">
                        <?php $i = 0; foreach ($statusSteps as $key => $label): $i++; ?>
                            <div class="status-step <?= $i <= $currentRank ? 'done' : '' ?>"><span class="dot"></span><?= e($label) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="table-wrap mt-2">
                    <table class="data-table">
                        <thead><tr><th>Sản phẩm</th><th class="num">Đơn giá</th><th class="center">SL</th><th class="num">Thành tiền</th></tr></thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <div class="table-product">
                                        <img src="<?= e(product_image($item['image'])) ?>" alt="">
                                        <div><strong><?= e($item['product_name']) ?></strong><span><?= $item['product_id'] ? 'SP #' . (int) $item['product_id'] : 'Sản phẩm đã xóa' ?></span></div>
                                    </div>
                                </td>
                                <td class="num"><?= money((float) $item['price']) ?></td>
                                <td class="center"><?= (int) $item['qty'] ?></td>
                                <td class="num"><?= money((float) $item['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="summary-row"><span>Tạm tính</span><strong><?= money((float) $order['subtotal']) ?></strong></div>
                <?php if ((float) $order['discount'] > 0): ?>
                    <div class="summary-row discount"><span>Giảm giá<?= $order['coupon_code'] ? ' (' . e($order['coupon_code']) . ')' : '' ?></span><strong>−<?= money((float) $order['discount']) ?></strong></div>
                <?php endif; ?>
                <div class="summary-row"><span>Phí giao hàng</span><strong><?= money((float) $order['shipping_fee']) ?></strong></div>
                <div class="summary-total"><span>Tổng cộng</span><strong><?= money((float) $order['total']) ?></strong></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><h2><?= icon('truck') ?> Thông tin giao hàng</h2></div>
            <div class="panel-body">
                <dl class="info-list">
                    <div><dt>Người nhận</dt><dd><?= e($order['customer_name']) ?></dd></div>
                    <div><dt>Điện thoại</dt><dd><?= e($order['customer_phone']) ?></dd></div>
                    <div><dt>Email</dt><dd><?= e($order['customer_email'] ?: '—') ?></dd></div>
                    <div><dt>Tài khoản</dt><dd><?= e($order['user_email'] ?: 'Khách vãng lai') ?></dd></div>
                    <div><dt>Địa chỉ</dt><dd><?= e($fullAddress) ?></dd></div>
                    <div><dt>Ghi chú</dt><dd><?= e($order['note'] ?: '—') ?></dd></div>
                </dl>
            </div>
        </div>
    </div>

    <div>
        <div class="panel">
            <div class="panel-head"><h2><?= icon('refresh') ?> Cập nhật trạng thái</h2></div>
            <div class="panel-body">
                <?php if ($allowedTransitions[$order['status']] ?? []): ?>
                    <form method="post" action="<?= BASE_URL ?>/admin/order-detail.php?id=<?= (int) $order['id'] ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="status">
                        <div class="form-group mb-2">
                            <label for="status">Trạng thái mới</label>
                            <select class="form-select" id="status" name="status">
                                <?php foreach ($allowedTransitions[$order['status']] as $newStatus): ?>
                                    <option value="<?= e($newStatus) ?>"><?= e(order_status_label($newStatus)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn btn-block" type="submit"><?= icon('check') ?> Cập nhật</button>
                    </form>
                <?php else: ?>
                    <p class="muted mb-0">Đơn hàng ở trạng thái cuối, không thể chuyển tiếp.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><h2><?= icon('credit-card') ?> Thanh toán</h2></div>
            <div class="panel-body">
                <dl class="info-list mb-2">
                    <div><dt>Hình thức</dt><dd><?= e(payment_method_label($order['payment_method'])) ?></dd></div>
                    <div><dt>Trạng thái</dt><dd><?= payment_status_badge($order['payment_status']) ?></dd></div>
                </dl>
                <form method="post" action="<?= BASE_URL ?>/admin/order-detail.php?id=<?= (int) $order['id'] ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="payment">
                    <input type="hidden" name="payment_status" value="<?= $order['payment_status'] === 'paid' ? 'unpaid' : 'paid' ?>">
                    <button class="btn btn-outline btn-block" type="submit"><?= icon($order['payment_status'] === 'paid' ? 'x' : 'check') ?> Đánh dấu <?= $order['payment_status'] === 'paid' ? 'chưa thanh toán' : 'đã thanh toán' ?></button>
                </form>
            </div>
        </div>

        <?php if ($order['status'] === 'pending'): ?>
            <div class="panel panel-visible">
                <div class="panel-head"><h2><?= icon('pin') ?> Sửa địa chỉ giao hàng</h2></div>
                <div class="panel-body">
                    <p class="muted small">Chỉ sửa được trước khi đơn hàng được xác nhận.</p>
                    <form method="post" action="<?= BASE_URL ?>/admin/order-detail.php?id=<?= (int) $order['id'] ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="address">
                        <div class="form-group mb-2">
                            <label for="shipping_address">Địa chỉ (số nhà, đường)</label>
                            <input class="form-control" id="shipping_address" type="text" name="shipping_address" value="<?= e($order['shipping_address']) ?>" maxlength="255" required>
                        </div>
                        <?= address_picker('province', 'city', 'city_edit', (string) $order['city'], 'Tỉnh / Thành phố', true) ?>
                        <?= address_picker('ward', 'ward', 'ward_edit', (string) $order['ward'], 'Xã / Phường') ?>
                        <button class="btn btn-block mt-2" type="submit"><?= icon('check') ?> Cập nhật địa chỉ</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="panel">
            <div class="panel-head"><h2><?= icon('user') ?> Khách hàng</h2></div>
            <div class="panel-body">
                <div class="table-user mb-2">
                    <span class="table-avatar"><?= e(mb_strtoupper(mb_substr($order['customer_name'], 0, 1))) ?></span>
                    <div><strong><?= e($order['customer_name']) ?></strong><br><span class="muted small"><?= e($order['customer_email'] ?: $order['customer_phone']) ?></span></div>
                </div>
                <a class="btn btn-outline btn-sm btn-block" href="<?= BASE_URL ?>/admin/orders.php?q=<?= e(urlencode($order['customer_phone'])) ?>"><?= icon('package') ?> Xem các đơn khác</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
