<?php
require_once __DIR__ . '/includes/init.php';

$id = get_int('id');
$order = find_order($id);
if (!$order || !can_view_order($order)) {
    flash('danger', 'Không tìm thấy đơn hàng hoặc bạn không có quyền xem đơn này.');
    redirect('index.php');
}

if (is_post() && post_str('action') === 'cancel') {
    verify_csrf();
    try {
        db()->begin_transaction();
        $locked = db_row('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id]);
        if (!$locked || !can_view_order($locked)) {
            throw new RuntimeException('Không tìm thấy đơn hàng.');
        }
        if (!can_cancel_order($locked)) {
            throw new RuntimeException('Khách vãng lai không thể hủy đơn trực tuyến. Vui lòng liên hệ cửa hàng để được hỗ trợ.');
        }
        if ($locked['status'] !== 'pending') {
            throw new RuntimeException('Chỉ có thể hủy đơn hàng đang chờ xử lý.');
        }
        restore_order_stock($id);
        db_exec("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?", [$id]);
        db()->commit();
        flash('success', 'Đã hủy đơn hàng ' . $locked['order_code'] . '.');
    } catch (Throwable $e) {
        db()->rollback();
        $message = $e instanceof RuntimeException ? $e->getMessage() : 'Không thể hủy đơn hàng, vui lòng thử lại.';
        flash('danger', $message);
    }
    redirect('order-detail.php?id=' . $id);
}

$items = order_items($id);
$guest = !is_logged_in();

$statusSteps = [
    'pending'   => 'Đặt hàng',
    'confirmed' => 'Xác nhận',
    'shipping'  => 'Đang giao',
    'completed' => 'Hoàn thành',
];
$rank = ['pending' => 1, 'confirmed' => 2, 'shipping' => 3, 'completed' => 4];
$currentRank = $rank[$order['status']] ?? 0;

$page_title = 'Chi tiết đơn hàng ' . $order['order_code'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/index.php">Trang chủ</a>
        <span class="sep">/</span>
        <?php if (!$guest): ?>
            <a href="<?= BASE_URL ?>/orders.php">Đơn hàng của tôi</a>
        <?php else: ?>
            <span>Đơn hàng</span>
        <?php endif; ?>
        <span class="sep">/</span>
        <span class="current"><?= e($order['order_code']) ?></span>
    </nav>

    <?php if ($guest): ?>
        <div class="account-panel">
            <div class="account-card">
                <div class="d-flex align-center justify-between flex-wrap gap-1 mb-2">
                    <div>
                        <h1 class="mb-0">Đơn hàng <?= e($order['order_code']) ?></h1>
                        <p class="sub mb-0">Đặt lúc <?= format_date($order['created_at'], true) ?></p>
                    </div>
                    <?= order_status_badge($order['status']) ?>
                </div>

                <div class="status-steps">
                    <?php $stepIndex = 0; foreach ($statusSteps as $key => $label): $stepIndex++; ?>
                        <div class="status-step <?= $stepIndex <= $currentRank ? 'done' : '' ?>">
                            <span class="dot"></span>
                            <?= e($label) ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <hr class="summary-divider">
                <div class="success-summary-row"><span>Số sản phẩm</span><strong><?= count($items) ?> sản phẩm</strong></div>
                <div class="success-summary-row"><span>Thanh toán</span><strong><?= e(payment_method_label($order['payment_method'])) ?></strong></div>
                <div class="summary-total"><span>Tổng thanh toán</span><strong><?= money((float) $order['total']) ?></strong></div>

                <div class="info-box mt-2 mb-0">
                    Khách vãng lai chỉ xem được thông tin tóm tắt của đơn vừa đặt trong phiên này. Để tra cứu chi tiết, in hóa đơn hoặc hủy đơn, vui lòng liên hệ cửa hàng<?= setting('site_phone', '') ? ' qua số ' . e(setting('site_phone', '')) : '' ?>.
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php $accountTab = 'orders'; require __DIR__ . '/includes/account-tabs.php'; ?>
        <div class="account-panel">
            <?php require __DIR__ . '/includes/order-detail-content.php'; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
