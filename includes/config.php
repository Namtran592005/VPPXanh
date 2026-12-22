<?php

/**
 * Cấu hình chung của ứng dụng
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

define('BASE_PATH', dirname(__DIR__));

/* Tự động xác định đường dẫn gốc của ứng dụng (ví dụ: /vpp-shop) */
$docRoot  = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/\\')) : '';
$basePath = str_replace('\\', '/', BASE_PATH);
if ($docRoot !== '' && str_starts_with($basePath, $docRoot)) {
    $baseUrl = substr($basePath, strlen($docRoot));
} else {
    $baseUrl = '';
}
define('BASE_URL', rtrim($baseUrl, '/'));

/* Thông tin kết nối MySQL (XAMPP mặc định) */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'vpp_shop');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'Văn Phòng Phẩm Xanh');
define('APP_TIMEZONE', 'Asia/Ho_Chi_Minh');
define('UPLOAD_DIR', BASE_PATH . '/uploads');

date_default_timezone_set(APP_TIMEZONE);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
