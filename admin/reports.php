<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin();

$validDate = static fn (string $d): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$from = get_str('from', date('Y-m-01'));
$to = get_str('to', date('Y-m-d'));
if (!$validDate($from)) {
    $from = date('Y-m-01');
}
if (!$validDate($to)) {
    $to = date('Y-m-d');
}
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
$fromDateTime = $from . ' 00:00:00';
$toDateTime = $to . ' 23:59:59';
$range = [$fromDateTime, $toDateTime];

if (get_str('export') === 'csv') {
    $rows = db_rows('SELECT * FROM orders WHERE created_at BETWEEN ? AND ? ORDER BY created_at', $range);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="bao-cao-don-hang-' . $from . '_' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Mã đơn', 'Ngày đặt', 'Khách hàng', 'Điện thoại', 'Tổng tiền', 'Thanh toán', 'TT thanh toán', 'Trạng thái']);
    foreach ($rows as $row) {
        fputcsv($out, [
            $row['order_code'],
            $row['created_at'],
            $row['customer_name'],
            $row['customer_phone'],
            $row['total'],
            payment_method_label($row['payment_method']),
            $row['payment_status'] === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán',
            order_status_label($row['status']),
        ]);
    }
    fclose($out);
    exit;
}

$summary = db_row("SELECT COUNT(*) AS total_orders, COALESCE(SUM(total), 0) AS revenue
    FROM orders WHERE status <> 'cancelled' AND created_at BETWEEN ? AND ?", $range);
$totalOrders = (int) $summary['total_orders'];
$revenue = (float) $summary['revenue'];
$avgOrder = $totalOrders > 0 ? $revenue / $totalOrders : 0;

$itemsSold = (int) db_value("SELECT COALESCE(SUM(oi.qty), 0) FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    WHERE o.status <> 'cancelled' AND o.created_at BETWEEN ? AND ?", $range, 0);

$buyers = (int) db_value("SELECT COUNT(DISTINCT user_id) FROM orders WHERE created_at BETWEEN ? AND ? AND user_id IS NOT NULL", $range, 0);

$statusMap = [];
foreach (db_rows("SELECT status, COUNT(*) AS total, COALESCE(SUM(total), 0) AS amount
    FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY status", $range) as $row) {
    $statusMap[$row['status']] = $row;
}

$topProducts = db_rows("SELECT oi.product_name, oi.product_id, SUM(oi.qty) AS qty, SUM(oi.total) AS revenue
    FROM order_items oi JOIN orders o ON o.id = oi.order_id
    WHERE o.status <> 'cancelled' AND o.created_at BETWEEN ? AND ?
    GROUP BY oi.product_id, oi.product_name
    ORDER BY qty DESC LIMIT 8", $range);

$months = [];
for ($i = 11; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("-{$i} months"));
    $months[$key] = ['label' => date('m/Y', strtotime("-{$i} months")), 'revenue' => 0.0, 'orders' => 0];
}
foreach (db_rows("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS order_count, SUM(total) AS revenue
    FROM orders WHERE status <> 'cancelled' AND created_at >= ? GROUP BY ym", [date('Y-m-01', strtotime('-11 months'))]) as $row) {
    if (isset($months[$row['ym']])) {
        $months[$row['ym']]['revenue'] = (float) $row['revenue'];
        $months[$row['ym']]['orders'] = (int) $row['order_count'];
    }
}
$maxRevenue = max(1.0, ...array_column($months, 'revenue'));
$shortMoney = static fn (float $value): string => $value >= 1000000
    ? number_format($value / 1000000, 1, ',', '.') . 'tr'
    : ($value >= 1000 ? number_format($value / 1000, 0, ',', '.') . 'k' : number_format($value, 0, ',', '.'));

$page_title = 'Báo cáo doanh thu';
$page_subtitle = 'Thống kê từ ' . format_date($from) . ' đến ' . format_date($to) . '.';
$active = 'reports';

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-toolbar">
    <form class="admin-filters" method="get" action="<?= BASE_URL ?>/admin/reports.php">
        <label class="small muted">Từ ngày</label>
        <input class="form-control" type="date" name="from" value="<?= e($from) ?>">
        <label class="small muted">Đến ngày</label>
        <input class="form-control" type="date" name="to" value="<?= e($to) ?>">
        <button class="btn btn-sm" type="submit"><?= icon('chart') ?> Xem báo cáo</button>
    </form>
    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/reports.php?from=<?= e($from) ?>&to=<?= e($to) ?>&export=csv"><?= icon('file') ?> Xuất CSV</a>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon"><?= icon('chart') ?></span>
        <div class="stat-info"><div class="stat-value"><?= money($revenue) ?></div><div class="stat-label">Doanh thu trong kỳ</div></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon info"><?= icon('package') ?></span>
        <div class="stat-info"><div class="stat-value"><?= $totalOrders ?></div><div class="stat-label">Đơn hàng (không tính hủy)</div></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon accent"><?= icon('credit-card') ?></span>
        <div class="stat-info"><div class="stat-value"><?= money($avgOrder) ?></div><div class="stat-label">Giá trị trung bình / đơn</div></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon warning"><?= icon('box') ?></span>
        <div class="stat-info"><div class="stat-value"><?= $itemsSold ?></div><div class="stat-label">Sản phẩm bán ra · <?= $buyers ?> người mua</div></div>
    </div>
</div>

<div class="dashboard-grid">
    <div>
        <div class="panel">
            <div class="panel-head">
                <div><h2><?= icon('chart') ?> Doanh thu 12 tháng gần nhất</h2><p>Tính đến hôm nay, không gồm đơn đã hủy</p></div>
            </div>
            <div class="panel-body">
                <div class="chart-bars">
                    <?php foreach ($months as $month): ?>
                        <?php $height = max(4, (int) round($month['revenue'] / $maxRevenue * 100)); ?>
                        <div class="chart-col">
                            <span class="chart-value"><?= $month['revenue'] > 0 ? $shortMoney($month['revenue']) : '' ?></span>
                            <div class="chart-bar" style="height: <?= $height ?>%"></div>
                            <span class="chart-label"><?= e(substr($month['label'], 0, 2)) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><h2><?= icon('package') ?> Tình hình đơn hàng trong kỳ</h2></div>
            <div class="panel-body p0">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Trạng thái</th><th class="center">Số đơn</th><th class="num">Giá trị</th></tr></thead>
                        <tbody>
                        <?php foreach (['pending', 'confirmed', 'shipping', 'completed', 'cancelled'] as $status): ?>
                            <tr>
                                <td><?= order_status_badge($status) ?></td>
                                <td class="center"><?= (int) ($statusMap[$status]['total'] ?? 0) ?></td>
                                <td class="num"><?= money((float) ($statusMap[$status]['amount'] ?? 0)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><h2><?= icon('file') ?> Doanh thu theo tháng</h2></div>
            <div class="panel-body p0">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Tháng</th><th class="center">Số đơn</th><th class="num">Doanh thu</th></tr></thead>
                        <tbody>
                        <?php foreach (array_reverse($months, true) as $month): ?>
                            <tr>
                                <td><?= e($month['label']) ?></td>
                                <td class="center"><?= (int) $month['orders'] ?></td>
                                <td class="num"><?= money((float) $month['revenue']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div>
        <div class="panel">
            <div class="panel-head"><h2><?= icon('star') ?> Sản phẩm bán chạy trong kỳ</h2></div>
            <div class="panel-body">
                <?php if (!$topProducts): ?><p class="muted mb-0">Chưa có dữ liệu trong khoảng thời gian này.</p><?php endif; ?>
                <?php $topIndex = 0; foreach ($topProducts as $item): $topIndex++; ?>
                    <div class="low-stock-item">
                        <span class="badge badge-primary">#<?= $topIndex ?></span>
                        <div style="min-width:0"><strong><?= e(truncate($item['product_name'], 34)) ?></strong><span>Đã bán <?= (int) $item['qty'] ?></span></div>
                        <span class="badge badge-success" style="margin-left:auto"><?= money((float) $item['revenue']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><h2><?= icon('credit-card') ?> Trạng thái thanh toán</h2></div>
            <div class="panel-body">
                <?php
                $paymentRows = db_rows("SELECT payment_status, COUNT(*) AS total, COALESCE(SUM(total),0) AS amount FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY payment_status", $range);
                ?>
                <?php if (!$paymentRows): ?><p class="muted mb-0">Chưa có dữ liệu.</p><?php endif; ?>
                <?php foreach ($paymentRows as $payment): ?>
                    <div class="summary-row">
                        <span><?= payment_status_badge($payment['payment_status']) ?></span>
                        <strong><?= (int) $payment['total'] ?> đơn · <?= money((float) $payment['amount']) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
