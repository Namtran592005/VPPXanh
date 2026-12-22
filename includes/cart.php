<?php

/**
 * Giỏ hàng lưu trong cơ sở dữ liệu (hỗ trợ khách vãng lai và thành viên)
 */

function cart_session_key(): string
{
    if (empty($_SESSION['cart_session'])) {
        $_SESSION['cart_session'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['cart_session'];
}

function current_cart(bool $create = true): ?array
{
    $cart = is_logged_in()
        ? db_row('SELECT * FROM carts WHERE user_id = ? ORDER BY id LIMIT 1', [user_id()])
        : db_row('SELECT * FROM carts WHERE session_id = ? AND user_id IS NULL ORDER BY id LIMIT 1', [cart_session_key()]);

    if (!$cart && $create) {
        db_exec('INSERT INTO carts (user_id, session_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())', [
            is_logged_in() ? user_id() : null,
            is_logged_in() ? null : cart_session_key(),
        ]);
        $cart = db_row('SELECT * FROM carts WHERE id = ?', [db_insert_id()]);
    }

    return $cart ?: null;
}

/**
 * @return array{0: bool, 1: string}
 */
function add_to_cart(int $productId, int $qty = 1): array
{
    $qty = max(1, $qty);
    $product = db_row('SELECT id, name, stock, status FROM products WHERE id = ?', [$productId]);

    if (!$product || !(int) $product['status']) {
        return [false, 'Sản phẩm không tồn tại hoặc đã ngừng bán.'];
    }
    if ((int) $product['stock'] <= 0) {
        return [false, 'Sản phẩm đã hết hàng.'];
    }

    $cart = current_cart();
    if (!$cart) {
        return [false, 'Không thể tạo giỏ hàng.'];
    }

    $existing = (int) db_value('SELECT qty FROM cart_items WHERE cart_id = ? AND product_id = ?', [(int) $cart['id'], $productId], 0);
    $newQty = min((int) $product['stock'], $existing + $qty);

    if ($newQty <= $existing) {
        return [false, 'Số lượng trong giỏ đã đạt mức tồn kho tối đa.'];
    }

    db_exec('INSERT INTO cart_items (cart_id, product_id, qty, created_at) VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE qty = ?', [(int) $cart['id'], $productId, $newQty, $newQty]);

    return [true, 'Đã thêm sản phẩm vào giỏ hàng.'];
}

function update_cart_item(int $productId, int $qty): void
{
    $cart = current_cart(false);
    if (!$cart) {
        return;
    }
    if ($qty <= 0) {
        remove_cart_item($productId);
        return;
    }
    $stock = (int) db_value('SELECT stock FROM products WHERE id = ?', [$productId], 0);
    $qty = min($qty, $stock);
    if ($qty <= 0) {
        remove_cart_item($productId);
        return;
    }
    db_exec('UPDATE cart_items SET qty = ? WHERE cart_id = ? AND product_id = ?', [$qty, (int) $cart['id'], $productId]);
}

function remove_cart_item(int $productId): void
{
    $cart = current_cart(false);
    if (!$cart) {
        return;
    }
    db_exec('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?', [(int) $cart['id'], $productId]);
}

function clear_cart(): void
{
    $cart = current_cart(false);
    if ($cart) {
        db_exec('DELETE FROM cart_items WHERE cart_id = ?', [(int) $cart['id']]);
    }
    unset($_SESSION['coupon_code']);
}

function cart_items(): array
{
    $cart = current_cart(false);
    if (!$cart) {
        return [];
    }
    return db_rows('SELECT ci.product_id, ci.qty, p.name, p.slug, p.image, p.stock, p.status,
            p.price AS original_price,
            CASE WHEN p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price
                 THEN p.sale_price ELSE p.price END AS price
        FROM cart_items ci
        JOIN products p ON p.id = ci.product_id
        WHERE ci.cart_id = ?
        ORDER BY ci.id', [(int) $cart['id']]);
}

function cart_count(): int
{
    $cart = current_cart(false);
    if (!$cart) {
        return 0;
    }
    return (int) db_value('SELECT COALESCE(SUM(qty), 0) FROM cart_items WHERE cart_id = ?', [(int) $cart['id']], 0);
}

/* ----------------------------- Mã giảm giá ----------------------------- */

function find_coupon(string $code): ?array
{
    return db_row('SELECT * FROM coupons WHERE code = ? LIMIT 1', [strtoupper(trim($code))]);
}

/**
 * @return array{ok: bool, coupon: ?array, discount: float, message: string}
 */
function validate_coupon(string $code, float $subtotal): array
{
    $coupon = find_coupon($code);
    if (!$coupon) {
        return ['ok' => false, 'coupon' => null, 'discount' => 0, 'message' => 'Mã giảm giá không tồn tại.'];
    }
    if (!(int) $coupon['status']) {
        return ['ok' => false, 'coupon' => null, 'discount' => 0, 'message' => 'Mã giảm giá đã bị khóa.'];
    }
    $now = date('Y-m-d H:i:s');
    if ($coupon['starts_at'] && $coupon['starts_at'] > $now) {
        return ['ok' => false, 'coupon' => null, 'discount' => 0, 'message' => 'Mã giảm giá chưa đến thời gian sử dụng.'];
    }
    if ($coupon['ends_at'] && $coupon['ends_at'] < $now) {
        return ['ok' => false, 'coupon' => null, 'discount' => 0, 'message' => 'Mã giảm giá đã hết hạn.'];
    }
    if ($coupon['usage_limit'] !== null && (int) $coupon['used'] >= (int) $coupon['usage_limit']) {
        return ['ok' => false, 'coupon' => null, 'discount' => 0, 'message' => 'Mã giảm giá đã hết lượt sử dụng.'];
    }
    if ($subtotal < (float) $coupon['min_order']) {
        return ['ok' => false, 'coupon' => null, 'discount' => 0, 'message' => 'Đơn hàng tối thiểu để dùng mã là ' . money((float) $coupon['min_order']) . '.'];
    }

    $discount = $coupon['type'] === 'percent'
        ? $subtotal * (float) $coupon['value'] / 100
        : (float) $coupon['value'];
    if ($coupon['max_discount'] !== null && (float) $coupon['max_discount'] > 0) {
        $discount = min($discount, (float) $coupon['max_discount']);
    }
    $discount = min($discount, $subtotal);

    return [
        'ok'       => true,
        'coupon'   => $coupon,
        'discount' => round($discount),
        'message'  => 'Áp dụng mã giảm giá thành công.',
    ];
}

function set_coupon(?string $code): void
{
    if ($code === null || trim($code) === '') {
        unset($_SESSION['coupon_code']);
        return;
    }
    $_SESSION['coupon_code'] = strtoupper(trim($code));
}

function current_coupon_code(): string
{
    return (string) ($_SESSION['coupon_code'] ?? '');
}

/* ----------------------------- Tổng tiền ----------------------------- */

function shipping_fee(float $goodsTotal, bool $hasItems = true): float
{
    if (!$hasItems) {
        return 0;
    }
    $threshold = (float) setting('free_shipping_threshold', '0');
    if ($threshold > 0 && $goodsTotal >= $threshold) {
        return 0;
    }
    return (float) setting('shipping_fee', '30000');
}

/**
 * @return array{subtotal: float, discount: float, coupon: ?array, coupon_message: string, shipping: float, total: float, count: int}
 */
function cart_totals(?array $items = null): array
{
    $items ??= cart_items();
    $subtotal = 0.0;
    foreach ($items as $item) {
        $subtotal += (float) $item['price'] * (int) $item['qty'];
    }

    $discount = 0.0;
    $coupon = null;
    $couponMessage = '';
    if (current_coupon_code() !== '' && $items) {
        $result = validate_coupon(current_coupon_code(), $subtotal);
        if ($result['ok']) {
            $discount = $result['discount'];
            $coupon = $result['coupon'];
        } else {
            set_coupon(null);
            $couponMessage = $result['message'];
        }
    }

    $shipping = shipping_fee($subtotal - $discount, (bool) $items);
    $total = max(0, $subtotal - $discount + $shipping);

    return [
        'subtotal'       => $subtotal,
        'discount'       => $discount,
        'coupon'         => $coupon,
        'coupon_message' => $couponMessage,
        'shipping'       => $shipping,
        'total'          => $total,
        'count'          => array_sum(array_map(fn ($item) => (int) $item['qty'], $items)),
    ];
}

/* ----------------------------- Gộp giỏ khách vào giỏ thành viên ----------------------------- */

function merge_guest_cart(int $userId): void
{
    if (empty($_SESSION['cart_session'])) {
        return;
    }
    $guestCart = db_row('SELECT * FROM carts WHERE session_id = ? AND user_id IS NULL ORDER BY id LIMIT 1', [$_SESSION['cart_session']]);
    if (!$guestCart) {
        return;
    }

    $userCart = db_row('SELECT * FROM carts WHERE user_id = ? ORDER BY id LIMIT 1', [$userId]);
    if (!$userCart) {
        db_exec('UPDATE carts SET user_id = ?, session_id = NULL, updated_at = NOW() WHERE id = ?', [$userId, (int) $guestCart['id']]);
        return;
    }

    foreach (db_rows('SELECT product_id, qty FROM cart_items WHERE cart_id = ?', [(int) $guestCart['id']]) as $item) {
        $stock = (int) db_value('SELECT stock FROM products WHERE id = ?', [(int) $item['product_id']], 0);
        $existing = (int) db_value('SELECT qty FROM cart_items WHERE cart_id = ? AND product_id = ?', [(int) $userCart['id'], (int) $item['product_id']], 0);
        $qty = min($stock, $existing + (int) $item['qty']);
        if ($qty > 0) {
            db_exec('INSERT INTO cart_items (cart_id, product_id, qty, created_at) VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE qty = ?', [(int) $userCart['id'], (int) $item['product_id'], $qty, $qty]);
        }
    }

    db_exec('DELETE FROM carts WHERE id = ?', [(int) $guestCart['id']]);
}
