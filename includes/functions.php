<?php

/**
 * Các hàm tiện ích dùng chung
 */

/* ----------------------------- Đầu ra & chuyển trang ----------------------------- */

function e(mixed $value): string
{
    if (is_array($value) || is_object($value)) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    if (!preg_match('#^https?://#i', $path) && !str_starts_with($path, '/')) {
        $path = BASE_URL . '/' . ltrim($path, '/');
    }
    header('Location: ' . $path);
    exit;
}

/**
 * Chỉ cho phép chuyển hướng trong website, tránh open-redirect.
 */
function safe_redirect_target(?string $target, string $fallback = ''): string
{
    $target = trim((string) $target);
    if ($target === '' || preg_match('#^(https?:)?//#i', $target) || str_contains($target, '..')) {
        return $fallback;
    }
    return $target;
}

/**
 * URL quay lại sau khi lưu/hủy, ưu tiên tham số "return" do trang danh sách gửi kèm.
 */
function return_url(string $fallback = ''): string
{
    $target = post_str('return');
    if ($target === '') {
        $target = get_str('return');
    }
    $target = safe_redirect_target($target, '');
    if ($target === '') {
        $target = $fallback;
    }
    if ($target !== '' && !str_starts_with($target, '/')) {
        $target = BASE_URL . '/' . ltrim($target, '/');
    }
    return $target;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function get_str(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function post_str(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function get_int(string $key, int $default = 0): int
{
    $value = $_GET[$key] ?? null;
    return is_scalar($value) ? (int) $value : $default;
}

function post_int(string $key, int $default = 0): int
{
    $value = $_POST[$key] ?? null;
    return is_scalar($value) ? (int) $value : $default;
}

/* ----------------------------- Thông báo ----------------------------- */

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $flashes;
}

/* ----------------------------- CSRF ----------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Phiên làm việc đã hết hạn. Vui lòng quay lại và thử lại.');
    }
}

/* ----------------------------- Định dạng ----------------------------- */

function money(float|int|string|null $amount): string
{
    return number_format((float) $amount, 0, ',', '.') . ' đ';
}

function format_date(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '—';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $timestamp) : '—';
}

function truncate(string $text, int $length = 100): string
{
    $text = trim(strip_tags($text));
    if (mb_strlen($text, 'UTF-8') <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length, 'UTF-8') . '…';
}

/**
 * Làm sạch HTML nội dung trang tĩnh do quản trị viên nhập.
 */
function clean_page_html(string $html): string
{
    $html = strip_tags($html, '<h2><h3><p><ul><ol><li><strong><em><a><br><blockquote>');
    $html = preg_replace('/\son\w+="[^"]*"/i', '', $html);
    $html = preg_replace("/\son\w+='[^']*'/i", '', $html);
    $html = preg_replace('/\son\w+=[^\s>]+/i', '', $html);
    $html = preg_replace('/href=("|\')\s*javascript:[^"\']*\1/i', 'href="#"', $html);
    return trim((string) $html);
}

/**
 * Ẩn một phần họ tên khi tra cứu công khai.
 */
function mask_name(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return '—';
    }
    return mb_substr($name, 0, 1, 'UTF-8') . '***';
}

/**
 * Ẩn một phần số điện thoại khi tra cứu công khai.
 */
function mask_phone(string $phone): string
{
    $digits = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($digits) < 6) {
        return '***';
    }
    return substr($digits, 0, 3) . str_repeat('*', max(1, strlen($digits) - 5)) . substr($digits, -2);
}

function slugify(string $text): string
{
    $map = [
        'a' => 'áàảãạăắằẳẵặâấầẩẫậ',
        'd' => 'đ',
        'e' => 'éèẻẽẹêếềểễệ',
        'i' => 'íìỉĩị',
        'o' => 'óòỏõọôốồổỗộơớờởỡợ',
        'u' => 'úùủũụưứừửữự',
        'y' => 'ýỳỷỹỵ',
    ];
    $text = mb_strtolower($text, 'UTF-8');
    foreach ($map as $ascii => $chars) {
        $text = preg_replace('/[' . preg_quote($chars, '/') . ']/u', $ascii, $text);
    }
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'san-pham';
}

function unique_slug(string $table, string $slug, ?int $ignoreId = null): string
{
    if (!in_array($table, ['products', 'categories', 'brands'], true)) {
        throw new InvalidArgumentException('Bảng không hợp lệ.');
    }
    $limits = ['products' => 220, 'categories' => 180, 'brands' => 180];
    $maxLength = $limits[$table] ?? 180;
    $base = mb_substr($slug !== '' ? $slug : 'san-pham', 0, $maxLength, 'UTF-8');
    $i = 1;
    while (true) {
        $suffix = $i > 1 ? '-' . $i : '';
        $candidate = mb_substr($base, 0, $maxLength - mb_strlen($suffix, 'UTF-8'), 'UTF-8') . $suffix;
        $sql = "SELECT COUNT(*) FROM {$table} WHERE slug = ?";
        $params = [$candidate];
        if ($ignoreId) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreId;
        }
        if ((int) db_value($sql, $params) === 0) {
            return $candidate;
        }
        $i++;
    }
}

function media_url(?string $path, string $fallback = ''): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return $fallback;
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * URL tài nguyên kèm phiên bản theo thời gian sửa file để tránh cache cũ.
 */
function asset_url(string $path): string
{
    $path = ltrim($path, '/');
    $full = BASE_PATH . '/' . $path;
    $version = is_file($full) ? filemtime($full) : false;
    return BASE_URL . '/' . $path . ($version ? '?v=' . $version : '');
}

/**
 * Logo cửa hàng: 'full' có tên, 'mark' chỉ biểu tượng.
 */
function logo_url(string $type = 'full'): string
{
    return asset_url($type === 'mark' ? 'assets/img/logo/logo.png' : 'assets/img/logo/logo_full.png');
}

function product_image(?string $image): string
{
    return media_url($image, BASE_URL . '/assets/img/products/placeholder.svg');
}

function effective_price(array $product): float
{
    $sale = (float) ($product['sale_price'] ?? 0);
    $price = (float) ($product['price'] ?? 0);
    return ($sale > 0 && $sale < $price) ? $sale : $price;
}

function discount_percent(float $price, float $sale): int
{
    return ($price > 0 && $sale > 0 && $sale < $price) ? (int) round((1 - $sale / $price) * 100) : 0;
}

function rating_stars(float $rating): string
{
    $html = '<span class="stars" aria-label="' . number_format($rating, 1) . ' trên 5">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<span class="star' . ($i <= round($rating) ? ' filled' : '') . '">★</span>';
    }
    return $html . '</span>';
}

/* ----------------------------- Trạng thái ----------------------------- */

function order_status_badge(string $status): string
{
    $map = [
        'pending'   => ['Chờ xử lý', 'warning'],
        'confirmed' => ['Đã xác nhận', 'info'],
        'shipping'  => ['Đang giao', 'primary'],
        'completed' => ['Hoàn thành', 'success'],
        'cancelled' => ['Đã hủy', 'danger'],
    ];
    [$label, $type] = $map[$status] ?? [ucfirst($status), 'secondary'];
    return '<span class="badge badge-' . $type . '">' . e($label) . '</span>';
}

function payment_status_badge(string $status): string
{
    return $status === 'paid'
        ? '<span class="badge badge-success">Đã thanh toán</span>'
        : '<span class="badge badge-warning">Chưa thanh toán</span>';
}

function payment_method_label(string $method): string
{
    return $method === 'bank' ? 'Chuyển khoản' : 'Thanh toán khi nhận hàng (COD)';
}

function order_status_label(string $status): string
{
    return [
        'pending'   => 'Chờ xử lý',
        'confirmed' => 'Đã xác nhận',
        'shipping'  => 'Đang giao',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ][$status] ?? $status;
}

/* ----------------------------- Cài đặt ----------------------------- */

function setting(string $key, ?string $default = null): ?string
{
    static $settings = null;
    if ($settings === null) {
        $settings = array_column(db_rows('SELECT setting_key, setting_value FROM settings'), 'setting_value', 'setting_key');
    }
    return $settings[$key] ?? $default;
}

/* ----------------------------- Phân trang ----------------------------- */

function pager(int $page, int $totalItems, int $perPage, array $params = []): string
{
    $pages = max(1, (int) ceil($totalItems / max(1, $perPage)));
    if ($pages <= 1) {
        return '';
    }
    $page = max(1, min($page, $pages));
    unset($params['page']);
    $make = function (int $p, string $label, string $class = '') use ($params): string {
        $params['page'] = $p;
        return '<li class="page-item ' . $class . '"><a class="page-link" href="?' . e(http_build_query($params)) . '">' . $label . '</a></li>';
    };

    $html = '<nav class="pagination" aria-label="Phân trang"><ul>';
    if ($page > 1) {
        $html .= $make($page - 1, '&laquo;');
    }
    for ($i = 1; $i <= $pages; $i++) {
        if ($pages > 9 && abs($i - $page) > 2 && $i !== 1 && $i !== $pages) {
            if ($i === 2 || $i === $pages - 1) {
                $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            continue;
        }
        $html .= $make($i, (string) $i, $i === $page ? 'active' : '');
    }
    if ($page < $pages) {
        $html .= $make($page + 1, '&raquo;');
    }
    return $html . '</ul></nav>';
}

/* ----------------------------- Upload ảnh ----------------------------- */

/**
 * Lưu ảnh tải lên vào thư mục uploads. Trả về đường dẫn tương đối hoặc null nếu không có file.
 * @throws RuntimeException
 */
function upload_image(array $file, string $folder = 'products'): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Tải ảnh lên thất bại (mã lỗi ' . (int) $file['error'] . ').');
    }
    if ((int) $file['size'] > 3 * 1024 * 1024) {
        throw new RuntimeException('Ảnh vượt quá dung lượng tối đa 3MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!isset($extMap[$mime])) {
        throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG, WEBP hoặc GIF.');
    }
    $folder = preg_replace('/[^a-z0-9_\-]/i', '', $folder) ?: 'products';
    $dir = UPLOAD_DIR . '/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
    }
    $name = date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extMap[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Không thể lưu ảnh tải lên.');
    }
    return 'uploads/' . $folder . '/' . $name;
}

function delete_upload(?string $path): void
{
    $path = trim((string) $path);
    if ($path === '' || !str_starts_with($path, 'uploads/')) {
        return;
    }
    $full = BASE_PATH . '/' . $path;
    $uploadRoot = realpath(UPLOAD_DIR);
    $real = realpath($full);
    if ($uploadRoot && $real && str_starts_with($real, $uploadRoot) && is_file($real)) {
        @unlink($real);
    }
}

/**
 * Chuẩn hóa $_FILES của input multiple thành danh sách file.
 */
function normalize_uploaded_files(array $files): array
{
    $result = [];
    if (!isset($files['name']) || !is_array($files['name'])) {
        return $result;
    }
    foreach ($files['name'] as $index => $name) {
        if (($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $result[] = [
            'name'     => $name,
            'type'     => $files['type'][$index] ?? '',
            'tmp_name' => $files['tmp_name'][$index] ?? '',
            'error'    => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $files['size'][$index] ?? 0,
        ];
    }
    return $result;
}

/* ----------------------------- Đơn hàng ----------------------------- */

function find_order(int $id, ?int $userId = null): ?array
{
    $sql = 'SELECT o.*, i.invoice_no, u.email AS user_email
            FROM orders o
            LEFT JOIN invoices i ON i.order_id = o.id
            LEFT JOIN users u ON u.id = o.user_id
            WHERE o.id = ?';
    $params = [$id];
    if ($userId !== null) {
        $sql .= ' AND o.user_id = ?';
        $params[] = $userId;
    }
    return db_row($sql, $params);
}

/**
 * Kiểm tra người dùng hiện tại có được xem đơn hàng không:
 * quản trị viên, chủ đơn hàng, hoặc khách vừa đặt đơn trong phiên hiện tại.
 */
function can_view_order(array $order): bool
{
    if (is_admin_area_user()) {
        return true;
    }
    if (!empty($order['user_id']) && (int) $order['user_id'] === user_id()) {
        return true;
    }
    $recent = array_map('intval', $_SESSION['recent_order_ids'] ?? []);
    return in_array((int) $order['id'], $recent, true);
}

function order_items(int $orderId): array
{
    return db_rows('SELECT oi.*, p.image, p.slug FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ? ORDER BY oi.id', [$orderId]);
}

/**
 * Hoàn lại tồn kho khi đơn hàng bị hủy.
 */
function restore_order_stock(int $orderId): void
{
    foreach (db_rows('SELECT product_id, qty FROM order_items WHERE order_id = ?', [$orderId]) as $item) {
        if (!empty($item['product_id'])) {
            db_exec(
                'UPDATE products SET stock = stock + ?, sold = GREATEST(0, sold - ?) WHERE id = ?',
                [(int) $item['qty'], (int) $item['qty'], (int) $item['product_id']]
            );
        }
    }
}
