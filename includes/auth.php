<?php

/**
 * Xác thực & phân quyền
 */

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function user_id(): ?int
{
    return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function is_staff(): bool
{
    return (current_user()['role'] ?? '') === 'staff';
}

function is_admin_area_user(): bool
{
    return in_array(current_user()['role'] ?? '', ['admin', 'staff'], true);
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];
}

function logout_user(): void
{
    unset($_SESSION['user']);
    session_regenerate_id(true);
}

/**
 * Bắt buộc đăng nhập, chuyển về trang login kèm đường dẫn quay lại.
 */
function require_login(string $redirectTo = ''): void
{
    if (!is_logged_in()) {
        flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        $target = $redirectTo !== '' ? $redirectTo : ($_SERVER['REQUEST_URI'] ?? '');
        redirect('login.php?redirect=' . urlencode($target));
    }
}

/**
 * Bắt buộc đăng nhập khu vực quản trị (quản trị viên hoặc nhân viên).
 */
function require_admin_area(): void
{
    if (!is_admin_area_user()) {
        flash('warning', 'Vui lòng đăng nhập bằng tài khoản quản trị hoặc nhân viên.');
        redirect('admin/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? 'admin/index.php'));
    }
}

/**
 * Bắt buộc quyền quản trị viên đầy đủ.
 */
function require_admin(): void
{
    if (!is_admin_area_user()) {
        flash('warning', 'Vui lòng đăng nhập bằng tài khoản quản trị.');
        redirect('admin/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? 'admin/index.php'));
    }
    if (!is_admin()) {
        flash('danger', 'Bạn không có quyền truy cập chức năng này.');
        redirect('admin/index.php');
    }
}
