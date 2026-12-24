<?php

?>
<div class="account-card">
    <div class="d-flex align-center justify-between flex-wrap gap-1 mb-2">
        <div>
            <h1 class="mb-0">Đơn hàng <?= e($order['order_code']) ?></h1>
            <p class="sub mb-0">Đặt lúc <?= format_date($order['created_at'], true) ?></p>
        </div>
        <div class="d-flex gap-1 flex-wrap">
            <?= order_status_badge($order['status']) ?>
            <?= payment_status_badge($order['payment_status']) ?>
        </div>
    </div>

    <?php if ($order['status'] === 'cancelled'): ?>
        <div class="form-errors">Đơn hàng này đã bị hủy.</div>
    <?php else: ?>
        <div class="status-steps">
            <?php $stepIndex = 0; foreach ($statusSteps as $key => $label): $stepIndex++; ?>
                <div class="status-step <?= $stepIndex <= $currentRank ? 'done' : '' ?>">
                    <span class="dot"></span>
                    <?= e($label) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="order-items mt-2">
        <?php foreach ($items as $item): ?>
            <div class="order-item">
                <span class="mini-thumb"><img src="<?= e(product_image($item['image'] ?? null)) ?>" alt=""></span>
                <div class="order-item-info">
                    <strong><?= e($item['product_name']) ?></strong>
                    <span><?= (int) $item['qty'] ?> × <?= money((float) $item['price']) ?></span>
                </div>
                <span class="order-item-total"><?= money((float) $item['total']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <hr class="summary-divider">
    <div class="summary-row"><span>Tạm tính</span><strong><?= money((float) $order['subtotal']) ?></strong></div>
    <?php if ((float) $order['discount'] > 0): ?>
        <div class="summary-row discount"><span>Giảm giá<?= $order['coupon_code'] ? ' (' . e($order['coupon_code']) . ')' : '' ?></span><strong>−<?= money((float) $order['discount']) ?></strong></div>
    <?php endif; ?>
    <div class="summary-row"><span>Phí giao hàng</span><strong><?= (float) $order['shipping_fee'] > 0 ? money((float) $order['shipping_fee']) : 'Miễn phí' ?></strong></div>
    <div class="summary-total"><span>Tổng cộng</span><strong><?= money((float) $order['total']) ?></strong></div>

    <div class="d-flex gap-1 flex-wrap">
        <?php if (is_logged_in()): ?>
            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/invoice.php?id=<?= (int) $order['id'] ?>" target="_blank"><?= icon('printer') ?> In hóa đơn</a>
        <?php endif; ?>
        <?php if ($order['status'] === 'pending' && can_cancel_order($order)): ?>
            <form method="post" action="<?= BASE_URL ?>/order-detail.php?id=<?= (int) $order['id'] ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel">
                <button class="btn btn-danger btn-sm" type="submit" data-confirm="Bạn chắc chắn muốn hủy đơn hàng này?"><?= icon('x') ?> Hủy đơn</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="account-card">
    <div class="order-detail-grid">
        <div>
            <h2 class="mb-2"><?= icon('truck') ?> Thông tin giao hàng</h2>
            <dl class="info-list">
                <div><dt>Người nhận</dt><dd><?= e($order['customer_name']) ?></dd></div>
                <div><dt>Điện thoại</dt><dd><?= e($order['customer_phone']) ?></dd></div>
                <div><dt>Email</dt><dd><?= e($order['customer_email'] ?: '—') ?></dd></div>
                <div><dt>Địa chỉ</dt><dd><?= e(implode(', ', array_filter([$order['shipping_address'], $order['ward'], $order['city']]))) ?></dd></div>
                <?php if ($order['note']): ?>
                    <div><dt>Ghi chú</dt><dd><?= e($order['note']) ?></dd></div>
                <?php endif; ?>
            </dl>
        </div>
        <div>
            <h2 class="mb-2"><?= icon('credit-card') ?> Thanh toán</h2>
            <dl class="info-list">
                <div><dt>Hình thức</dt><dd><?= e(payment_method_label($order['payment_method'])) ?></dd></div>
                <div><dt>Trạng thái</dt><dd><?= payment_status_badge($order['payment_status']) ?></dd></div>
                <div><dt>Mã hóa đơn</dt><dd><?= e($order['invoice_no'] ?: '—') ?></dd></div>
                <div><dt>Ngày đặt</dt><dd><?= format_date($order['created_at'], true) ?></dd></div>
            </dl>
        </div>
    </div>
</div>
