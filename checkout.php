<?php
require_once __DIR__ . '/includes/init.php';

$items = cart_items();
if (!$items) {
    flash('info', 'Giỏ hàng đang trống, hãy chọn sản phẩm trước khi thanh toán.');
    redirect('cart.php');
}

$totals = cart_totals($items);

$userRow = [];
if (is_logged_in()) {
    $userRow = db_row('SELECT * FROM users WHERE id = ?', [user_id()]) ?: [];
}

$form = [
    'customer_name'    => $userRow['name'] ?? '',
    'customer_phone'   => $userRow['phone'] ?? '',
    'shipping_address' => $userRow['address'] ?? '',
    'ward'             => $userRow['ward'] ?? '',
    'city'             => $userRow['city'] ?? '',
    'note'             => '',
];
$errors = [];

if (is_post()) {
    verify_csrf();

    foreach (['customer_name', 'customer_phone', 'shipping_address', 'ward', 'city', 'note'] as $field) {
        $form[$field] = post_str($field);
    }

    if ($form['customer_name'] === '') {
        $errors[] = 'Vui lòng nhập họ tên người nhận.';
    } elseif (mb_strlen($form['customer_name']) > 100) {
        $errors[] = 'Họ tên tối đa 100 ký tự.';
    }
    if ($form['customer_phone'] === '') {
        $errors[] = 'Vui lòng nhập số điện thoại.';
    } elseif (!preg_match('/^[0-9+\s().-]{8,20}$/', $form['customer_phone'])) {
        $errors[] = 'Số điện thoại không hợp lệ.';
    }
    if ($form['shipping_address'] === '') {
        $errors[] = 'Vui lòng nhập địa chỉ giao hàng.';
    } elseif (mb_strlen($form['shipping_address']) > 255) {
        $errors[] = 'Địa chỉ giao hàng tối đa 255 ký tự.';
    }
    if ($form['city'] === '') {
        $errors[] = 'Vui lòng nhập Tỉnh/Thành phố.';
    } elseif (mb_strlen($form['city']) > 100) {
        $errors[] = 'Tỉnh/Thành phố tối đa 100 ký tự.';
    }
    if (mb_strlen($form['ward']) > 100) {
        $errors[] = 'Xã/Phường tối đa 100 ký tự.';
    }
    if (mb_strlen($form['note']) > 500) {
        $errors[] = 'Ghi chú tối đa 500 ký tự.';
    }

    if (!$errors) {
        try {
            db()->begin_transaction();

            $validatedItems = [];
            $subtotal = 0.0;

            foreach ($items as $item) {
                $p = db_row('SELECT id, name, price, sale_price, stock, status FROM products WHERE id = ? FOR UPDATE', [(int) $item['product_id']]);
                if (!$p || !(int) $p['status']) {
                    throw new RuntimeException('Sản phẩm “' . $item['name'] . '” đã ngừng bán.');
                }
                if ((int) $p['stock'] < (int) $item['qty']) {
                    throw new RuntimeException('Sản phẩm “' . $p['name'] . '” chỉ còn ' . (int) $p['stock'] . ' sản phẩm.');
                }
                $price = (float) $p['price'];
                if ((float) $p['sale_price'] > 0 && (float) $p['sale_price'] < $price) {
                    $price = (float) $p['sale_price'];
                }
                $lineTotal = $price * (int) $item['qty'];
                $subtotal += $lineTotal;
                $validatedItems[] = [
                    'product_id' => (int) $p['id'],
                    'name'       => $p['name'],
                    'price'      => $price,
                    'qty'        => (int) $item['qty'],
                    'total'      => $lineTotal,
                ];
            }

            $discount = 0.0;
            $coupon = null;
            if (current_coupon_code() !== '') {
                $couponResult = validate_coupon(current_coupon_code(), $subtotal);
                if ($couponResult['ok'] && $couponResult['coupon']) {
                    $couponRow = db_row('SELECT used, usage_limit FROM coupons WHERE id = ? FOR UPDATE', [(int) $couponResult['coupon']['id']]);
                    if ($couponRow && ($couponRow['usage_limit'] === null || (int) $couponRow['used'] < (int) $couponRow['usage_limit'])) {
                        $discount = (float) $couponResult['discount'];
                        $coupon = $couponResult['coupon'];
                    }
                }
            }

            $shipping = shipping_fee($subtotal - $discount);
            $total = max(0, $subtotal - $discount + $shipping);
            $tempCode = 'TMP-' . bin2hex(random_bytes(8));

            db_exec('INSERT INTO orders
                (order_code, user_id, customer_name, customer_email, customer_phone, shipping_address, ward, city, note,
                 subtotal, discount, coupon_code, shipping_fee, total, payment_method, payment_status, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())', [
                $tempCode,
                user_id(),
                $form['customer_name'],
                null,
                $form['customer_phone'],
                $form['shipping_address'],
                $form['ward'] ?: null,
                $form['city'],
                $form['note'] ?: null,
                $subtotal,
                $discount,
                $coupon ? $coupon['code'] : null,
                $shipping,
                $total,
                'cod',
                'unpaid',
                'pending',
            ]);

            $orderId = db_insert_id();
            $orderCode = 'DH' . date('ymd') . '-' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT);
            db_exec('UPDATE orders SET order_code = ? WHERE id = ?', [$orderCode, $orderId]);

            foreach ($validatedItems as $line) {
                db_exec('INSERT INTO order_items (order_id, product_id, product_name, price, qty, total) VALUES (?, ?, ?, ?, ?, ?)',
                    [$orderId, $line['product_id'], $line['name'], $line['price'], $line['qty'], $line['total']]);
                db_exec('UPDATE products SET stock = stock - ?, sold = sold + ? WHERE id = ?',
                    [$line['qty'], $line['qty'], $line['product_id']]);
            }

            $invoiceNo = 'HD' . date('Y') . '-' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT);
            db_exec('INSERT INTO invoices (order_id, invoice_no, issued_at) VALUES (?, ?, NOW())', [$orderId, $invoiceNo]);

            if ($coupon) {
                db_exec('UPDATE coupons SET used = used + 1 WHERE id = ?', [(int) $coupon['id']]);
            }

            $cart = current_cart(false);
            if ($cart) {
                db_exec('DELETE FROM cart_items WHERE cart_id = ?', [(int) $cart['id']]);
            }
            unset($_SESSION['coupon_code']);

            $_SESSION['recent_order_ids'][] = $orderId;
            $_SESSION['recent_order_ids'] = array_values(array_unique(array_map('intval', $_SESSION['recent_order_ids'])));

            db()->commit();
            flash('success', 'Đặt hàng thành công! Mã đơn hàng của bạn là ' . $orderCode . '.');
            redirect('order-success.php?code=' . urlencode($orderCode));
        } catch (Throwable $e) {
            db()->rollback();
            if ($e instanceof RuntimeException) {
                $errors[] = $e->getMessage();
            } else {
                error_log('Checkout error: ' . $e->getMessage());
                $errors[] = 'Có lỗi xảy ra khi đặt hàng. Vui lòng thử lại.';
            }
        }
    }
}

$page_title = 'Thanh toán';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/index.php">Trang chủ</a>
        <span class="sep">/</span>
        <a href="<?= BASE_URL ?>/cart.php">Giỏ hàng</a>
        <span class="sep">/</span>
        <span class="current">Thanh toán</span>
    </nav>

    <div class="page-head">
        <div>
            <h1>Thanh toán</h1>
        </div>
    </div>

    <?php if ($errors): ?>
        <div class="form-errors">
            <strong>Vui lòng kiểm tra lại:</strong>
            <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= BASE_URL ?>/checkout.php">
        <?= csrf_field() ?>
        <div class="checkout-layout">
            <div>
                <section class="checkout-section">
                    <h2><?= icon('truck') ?> Thông tin giao hàng</h2>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="customer_name">Họ tên người nhận <span class="required">*</span></label>
                            <input class="form-control" id="customer_name" type="text" name="customer_name" value="<?= e($form['customer_name']) ?>" required maxlength="100">
                        </div>
                        <div class="form-group">
                            <label for="customer_phone">Số điện thoại <span class="required">*</span></label>
                            <input class="form-control" id="customer_phone" type="tel" name="customer_phone" value="<?= e($form['customer_phone']) ?>" required maxlength="20">
                        </div>
                        <div class="form-group full">
                            <label for="shipping_address">Địa chỉ nhận hàng <span class="required">*</span></label>
                            <input class="form-control" id="shipping_address" type="text" name="shipping_address" value="<?= e($form['shipping_address']) ?>" placeholder="Số nhà, tên đường…" required maxlength="255">
                        </div>
                        <?= address_picker('province', 'city', 'city', (string) $form['city'], 'Tỉnh / Thành phố', true) ?>
                        <?= address_picker('ward', 'ward', 'ward', (string) $form['ward'], 'Xã / Phường') ?>
                        <div class="form-group full">
                            <label for="note">Ghi chú đơn hàng</label>
                            <textarea class="form-control" id="note" name="note" maxlength="500" placeholder="Ví dụ: giao giờ hành chính, gọi trước khi giao…"><?= e($form['note']) ?></textarea>
                        </div>
                    </div>
                </section>

                <section class="checkout-section">
                    <h2><?= icon('credit-card') ?> Phương thức thanh toán</h2>
                    <input type="hidden" name="payment_method" value="cod">
                    <div class="payment-option">
                        <input type="radio" checked disabled>
                        <div>
                            <strong>Thanh toán khi nhận hàng (COD)</strong>
                            <span>Bạn thanh toán bằng tiền mặt cho nhân viên giao hàng sau khi nhận và kiểm tra hàng.</span>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="summary-card">
                <h2>Đơn hàng của bạn</h2>
                <?php foreach ($items as $item): ?>
                    <div class="mini-item">
                        <span class="mini-thumb"><img src="<?= e(product_image($item['image'])) ?>" alt=""></span>
                        <div class="mini-info">
                            <strong><?= e($item['name']) ?></strong>
                            <span><?= (int) $item['qty'] ?> × <?= money((float) $item['price']) ?></span>
                        </div>
                        <span class="mini-total"><?= money((float) $item['price'] * (int) $item['qty']) ?></span>
                    </div>
                <?php endforeach; ?>

                <hr class="summary-divider">
                <div class="summary-row"><span>Tạm tính</span><strong><?= money($totals['subtotal']) ?></strong></div>
                <?php if ($totals['discount'] > 0): ?>
                    <div class="summary-row discount"><span>Giảm giá (<?= e($totals['coupon']['code'] ?? '') ?>)</span><strong>−<?= money($totals['discount']) ?></strong></div>
                <?php endif; ?>
                <div class="summary-row"><span>Phí giao hàng</span><strong><?= $totals['shipping'] > 0 ? money($totals['shipping']) : 'Miễn phí' ?></strong></div>
                <hr class="summary-divider">
                <div class="summary-total"><span>Tổng cộng</span><strong><?= money($totals['total']) ?></strong></div>

                <button class="btn btn-block btn-lg" type="submit"><?= icon('check') ?> Đặt hàng</button>
                <p class="small muted text-center mt-1 mb-0">Bằng cách đặt hàng, bạn đồng ý với chính sách mua hàng.</p>
            </aside>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
