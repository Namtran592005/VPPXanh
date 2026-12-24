<?php
require_once __DIR__ . '/includes/init.php';

$id = get_int('id');
$order = find_order($id);
if (!$order || !is_logged_in() || !can_view_order($order)) {
    http_response_code(403);
    exit('Bạn không có quyền xem hóa đơn này. Vui lòng đăng nhập hoặc liên hệ cửa hàng.');
}

$items = order_items($id);
$invoiceNo = $order['invoice_no'] ?: $order['order_code'];
$issuedAt = $order['created_at'];
$paid = $order['payment_status'] === 'paid';
$remaining = $paid ? 0 : (float) $order['total'];
$fullAddress = implode(', ', array_filter([$order['shipping_address'], $order['ward'], $order['city']]));
$backUrl = is_admin_area_user() ? BASE_URL . '/admin/orders.php' : BASE_URL . '/order-detail.php?id=' . $id;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hóa đơn <?= e($invoiceNo) ?> – <?= e($order['order_code']) ?></title>
    <style>
        @font-face {
            font-family: "Roboto";
            src: url("assets/fonts/roboto-v51-latin/roboto-v51-latin-regular.woff2") format("woff2");
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: "Roboto";
            src: url("assets/fonts/roboto-v51-latin/roboto-v51-latin-700.woff2") format("woff2");
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }
        @page { size: A4 portrait; margin: 12mm 13mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #eef2f7; font-family: "Roboto", "Segoe UI", system-ui, Arial, sans-serif; color: #111827; font-size: 13.5px; line-height: 1.55; }
        .toolbar { max-width: 210mm; margin: 18px auto 10px; display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
        .toolbar a, .toolbar button { border: 1px solid #cbd5e1; background: #fff; color: #0f172a; text-decoration: none; padding: 8px 16px; border-radius: 8px; font: inherit; cursor: pointer; }
        .toolbar button { background: #079B48; border-color: #079B48; color: #fff; font-weight: 600; }
        .sheet { width: 100%; max-width: 210mm; margin: 0 auto 30px; background: #fff; padding: 14mm 15mm; box-shadow: 0 12px 30px rgba(15, 23, 42, .1); }
        .head { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #079B48; padding-bottom: 18px; margin-bottom: 20px; }
        .company { display: flex; gap: 12px; align-items: flex-start; }
        .company img { width: 52px; height: 52px; }
        .company h1 { font-size: 18px; margin: 0 0 2px; color: #079B48; }
        .company p { margin: 0; font-size: 12px; color: #475569; }
        .title { text-align: right; }
        .title h2 { margin: 0 0 4px; font-size: 20px; letter-spacing: .5px; }
        .title p { margin: 0; font-size: 12.5px; color: #475569; }
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 30px; margin-bottom: 18px; font-size: 13px; }
        .parties p { margin: 0; }
        .parties strong { color: #0f172a; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .table-scroll { width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; vertical-align: top; }
        th { background: #ecfdf3; font-size: 12.5px; text-transform: uppercase; letter-spacing: .3px; color: #056B32; }
        td.num, th.num { text-align: right; white-space: nowrap; }
        td.center, th.center { text-align: center; }
        tfoot td { font-weight: 600; }
        .bottom { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 30px; align-items: start; }
        .totals { width: 100%; max-width: 100%; }
        .totals p { display: flex; justify-content: space-between; gap: 20px; margin: 0; padding: 4px 0; }
        .totals p.grand { border-top: 2px solid #079B48; margin-top: 6px; padding-top: 8px; font-size: 16px; font-weight: 700; color: #079B48; }
        .totals p.remain { color: #b91c1c; font-weight: 600; }
        .payment-note { background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 10px 14px; font-size: 12.5px; max-width: none; }
        .signatures { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 34px; text-align: center; }
        .signatures div { min-height: 94px; }
        .signatures strong { display: block; }
        .signatures span { font-size: 12px; color: #64748b; }
        .thanks { margin-top: 26px; text-align: center; font-size: 12.5px; color: #64748b; border-top: 1px dashed #cbd5e1; padding-top: 14px; }
        .stamp { display: inline-block; border: 2px solid #16a34a; color: #16a34a; padding: 4px 12px; border-radius: 6px; transform: rotate(-6deg); font-weight: 700; letter-spacing: 1px; margin-top: 8px; }
        @media print {
            body { background: #fff; font-size: 12px; }
            .toolbar { display: none; }
            .sheet { width: auto; max-width: none; margin: 0; padding: 0; box-shadow: none; }
            .head { padding-bottom: 12px; margin-bottom: 14px; }
            .company img { width: 44px; height: 44px; }
            .title h2 { font-size: 17px; }
            .parties { gap: 5px 24px; margin-bottom: 12px; font-size: 12px; }
            table { font-size: 11.5px; margin-bottom: 12px; }
            th, td { padding: 5px 7px; }
            tr { page-break-inside: avoid; }
            .bottom { grid-template-columns: minmax(0, 1fr) 300px; gap: 24px; page-break-inside: avoid; }
            .payment-note { max-width: none; margin-bottom: 0; page-break-inside: avoid; }
            .totals { width: 100%; margin-left: 0; page-break-inside: avoid; }
            .totals p { padding: 3px 0; }
            .signatures { margin-top: 26px; page-break-inside: avoid; }
            .signatures div { min-height: 78px; }
            .thanks { margin-top: 16px; padding-top: 10px; }
        }
        @media (max-width: 640px) {
            .sheet { padding: 22px; }
            .head { flex-direction: column; }
            .bottom { grid-template-columns: 1fr; gap: 14px; }
            .title { text-align: left; }
            .parties { grid-template-columns: 1fr; }
            .table-scroll { overflow-x: auto; }
            .table-scroll table { min-width: 520px; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <a href="<?= e($backUrl) ?>">← Quay lại</a>
    <button type="button" onclick="window.print()">In hóa đơn</button>
</div>

<div class="sheet">
    <div class="head">
        <div class="company">
            <img src="<?= logo_url('mark') ?>" alt="">
            <div>
                <h1><?= e(setting('site_name', APP_NAME)) ?></h1>
                <p><?= e(setting('site_address', '')) ?></p>
                <p>ĐT: <?= e(setting('site_phone', '')) ?> · Email: <?= e(setting('site_email', '')) ?></p>
            </div>
        </div>
        <div class="title">
            <h2>HÓA ĐƠN BÁN HÀNG</h2>
            <p>Số: <strong><?= e($invoiceNo) ?></strong></p>
            <p>Ngày lập: <?= format_date($issuedAt, true) ?></p>
            <p>Mã đơn: <?= e($order['order_code']) ?></p>
        </div>
    </div>

    <div class="parties">
        <p><strong>Khách hàng:</strong> <?= e($order['customer_name']) ?></p>
        <p><strong>Điện thoại:</strong> <?= e($order['customer_phone']) ?></p>
        <p><strong>Email:</strong> <?= e($order['customer_email'] ?: '—') ?></p>
        <p><strong>Địa chỉ:</strong> <?= e($fullAddress) ?></p>
        <p><strong>Hình thức thanh toán:</strong> <?= e(payment_method_label($order['payment_method'])) ?></p>
        <p><strong>Trạng thái:</strong> <?= $paid ? 'Đã thanh toán' : 'Chưa thanh toán' ?></p>
    </div>

    <div class="table-scroll">
    <table>
        <thead>        <tr>
            <th class="center" style="width:44px">STT</th>
            <th>Sản phẩm</th>
            <th class="num">Đơn giá</th>
            <th class="center">SL</th>
            <th class="num">Thành tiền</th>
        </tr>
        </thead>
        <tbody>
        <?php $i = 0; foreach ($items as $item): $i++; ?>
            <tr>
                <td class="center"><?= $i ?></td>
                <td><?= e($item['product_name']) ?></td>
                <td class="num"><?= money((float) $item['price']) ?></td>
                <td class="center"><?= (int) $item['qty'] ?></td>
                <td class="num"><?= money((float) $item['total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr>
            <td colspan="4" class="num">Tạm tính</td>
            <td class="num"><?= money((float) $order['subtotal']) ?></td>
        </tr>
        </tfoot>
    </table>
    </div>

    <div class="bottom">
        <div class="payment-note">
            <strong>Ghi chú thanh toán</strong><br>
            Thanh toán khi nhận hàng (COD). Vui lòng kiểm tra sản phẩm trước khi thanh toán.
            <?php if ($order['note']): ?><br>Ghi chú đơn: <?= e($order['note']) ?><?php endif; ?>
        </div>
        <div class="totals">
            <p><span>Tạm tính</span><span><?= money((float) $order['subtotal']) ?></span></p>
            <?php if ((float) $order['discount'] > 0): ?>
                <p><span>Giảm giá</span><span>−<?= money((float) $order['discount']) ?></span></p>
            <?php endif; ?>
            <p><span>Phí giao hàng</span><span><?= money((float) $order['shipping_fee']) ?></span></p>
            <p class="grand"><span>Tổng cộng</span><span><?= money((float) $order['total']) ?></span></p>
            <p><span>Đã thanh toán</span><span><?= money($paid ? (float) $order['total'] : 0) ?></span></p>
            <p class="remain"><span>Còn lại</span><span><?= money($remaining) ?></span></p>
            <?php if ($paid): ?><div class="stamp">ĐÃ THANH TOÁN</div><?php endif; ?>
        </div>
    </div>

    <div class="signatures">
        <div><strong>Người mua hàng</strong><span>(Ký, ghi rõ họ tên)</span></div>
        <div><strong>Người bán hàng</strong><span>(Ký, ghi rõ họ tên)</span></div>
    </div>

    <div class="thanks">Cảm ơn quý khách đã mua hàng tại <?= e(setting('site_name', APP_NAME)) ?>!</div>
</div>
</body>
</html>
