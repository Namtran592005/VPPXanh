<?php
require_once __DIR__ . '/includes/init.php';

$code = get_str('code');
$order = db_row('SELECT * FROM orders WHERE order_code = ? LIMIT 1', [$code]);

if (!$order || !can_view_order($order)) {
    flash('danger', 'Không tìm thấy đơn hàng hoặc bạn không có quyền xem đơn này.');
    redirect('index.php');
}

$items = order_items((int) $order['id']);
$invoiceNo = (string) db_value('SELECT invoice_no FROM invoices WHERE order_id = ? LIMIT 1', [(int) $order['id']], '');
$guest = !is_logged_in();

$page_title = 'Đặt hàng thành công';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="success-wrap">
        <div class="success-card">
            <span class="success-icon"><?= icon('check') ?></span>
            <h1>Đặt hàng thành công!</h1>
            <p>Cảm ơn bạn đã mua sắm tại <?= e(setting('site_name', APP_NAME)) ?>. Chúng tôi sẽ liên hệ xác nhận đơn hàng sớm nhất.</p>
            <div class="order-code-box"><?= icon('file') ?> <?= e($order['order_code']) ?></div>

            <div class="success-summary">
                <?php if (!$guest): ?>
                    <div class="success-summary-row"><span>Người nhận</span><strong><?= e($order['customer_name']) ?> · <?= e($order['customer_phone']) ?></strong></div>
                    <div class="success-summary-row"><span>Địa chỉ</span><strong><?= e(implode(', ', array_filter([$order['shipping_address'], $order['ward'], $order['city']]))) ?></strong></div>
                <?php endif; ?>
                <div class="success-summary-row"><span>Trạng thái</span><strong><?= order_status_badge($order['status']) ?></strong></div>
                <div class="success-summary-row"><span>Số sản phẩm</span><strong><?= count($items) ?> sản phẩm</strong></div>
                <div class="success-summary-row total"><span>Tổng thanh toán</span><span><?= money((float) $order['total']) ?></span></div>
            </div>

            <div class="info-box mb-2">Bạn sẽ thanh toán <strong><?= money((float) $order['total']) ?></strong> bằng tiền mặt khi nhận hàng (COD).</div>

            <div class="success-actions">
                <a class="btn" href="<?= BASE_URL ?>/order-detail.php?id=<?= (int) $order['id'] ?>"><?= icon('package') ?> <?= $guest ? 'Xem tóm tắt đơn hàng' : 'Xem đơn hàng' ?></a>
                <?php if (!$guest && $invoiceNo !== ''): ?>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/invoice.php?id=<?= (int) $order['id'] ?>" target="_blank"><?= icon('printer') ?> In hóa đơn</a>
                <?php endif; ?>
                <a class="btn btn-ghost" href="<?= BASE_URL ?>/products.php">Tiếp tục mua sắm</a>
            </div>

            <?php if ($guest): ?>
                <p class="small muted text-center mt-2 mb-0">Khách vãng lai chỉ xem được thông tin tóm tắt của đơn vừa đặt trong phiên này. Để xem chi tiết, in hóa đơn hoặc hủy đơn, vui lòng liên hệ cửa hàng<?= setting('site_phone', '') ? ' qua số ' . e(setting('site_phone', '')) : '' ?>.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
