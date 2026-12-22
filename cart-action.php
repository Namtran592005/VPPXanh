<?php

require_once __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('cart.php');
}

verify_csrf();

$action = post_str('action');
$redirect = safe_redirect_target(post_str('redirect'), '');
$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
$json = static function (array $payload): never {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
};

switch ($action) {
    case 'add':
        [$ok, $message] = add_to_cart(post_int('product_id'), max(1, post_int('qty', 1)));
        if ($isAjax) {
            $json([
                'ok'         => $ok,
                'message'    => $message,
                'cart_count' => cart_count(),
                'redirect'   => ($ok && post_str('buy_now') === '1') ? BASE_URL . '/checkout.php' : null,
            ]);
        }
        flash($ok ? 'success' : 'danger', $message);
        if ($ok && post_str('buy_now') === '1') {
            $redirect = 'checkout.php';
        } else {
            $redirect = $redirect !== '' ? $redirect : 'cart.php';
        }
        break;

    case 'update':
        update_cart_item(post_int('product_id'), post_int('qty'));
        flash('success', 'Đã cập nhật số lượng trong giỏ hàng.');
        $redirect = $redirect !== '' ? $redirect : 'cart.php';
        break;

    case 'remove':
        $couponBefore = current_coupon_code();
        remove_cart_item(post_int('product_id'));
        if ($isAjax) {
            $items = cart_items();
            $totals = cart_totals($items);
            $threshold = (float) setting('free_shipping_threshold', '0');
            $missing = max(0, $threshold - ($totals['subtotal'] - $totals['discount']));
            $json([
                'ok'         => true,
                'message'    => 'Đã xóa sản phẩm khỏi giỏ hàng.',
                'cart_count' => cart_count(),
                'empty'      => count($items) === 0,
                'reload'     => $couponBefore !== '' && $totals['coupon'] === null,
                'totals'     => [
                    'subtotal'       => money($totals['subtotal']),
                    'discount'       => money($totals['discount']),
                    'discount_value' => $totals['discount'],
                    'shipping'       => $totals['shipping'] > 0 ? money($totals['shipping']) : 'Miễn phí',
                    'total'          => money($totals['total']),
                    'count'          => (int) $totals['count'],
                ],
                'free_ship_text' => $missing > 0
                    ? 'Thêm ' . money($missing) . ' để miễn phí giao hàng.'
                    : 'Đơn hàng đã được miễn phí giao hàng.',
            ]);
        }
        flash('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
        $redirect = $redirect !== '' ? $redirect : 'cart.php';
        break;

    case 'clear':
        clear_cart();
        flash('success', 'Đã xóa toàn bộ giỏ hàng.');
        $redirect = $redirect !== '' ? $redirect : 'cart.php';
        break;

    case 'coupon':
        $code = post_str('code');
        $items = cart_items();
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (float) $item['price'] * (int) $item['qty'];
        }
        if ($code === '') {
            set_coupon(null);
            flash('info', 'Đã bỏ mã giảm giá.');
        } else {
            $result = validate_coupon($code, $subtotal);
            if ($result['ok']) {
                set_coupon($result['coupon']['code']);
                flash('success', 'Đã áp dụng mã ' . $result['coupon']['code'] . ', giảm ' . money($result['discount']) . '.');
            } else {
                flash('danger', $result['message']);
            }
        }
        $redirect = $redirect !== '' ? $redirect : 'cart.php';
        break;

    default:
        flash('danger', 'Thao tác không hợp lệ.');
}

redirect($redirect);
