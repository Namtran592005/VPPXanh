<?php

$pageTitle = $page_title ?? 'Quản trị';
$active = $active ?? '';
$adminNav = [
    ['key' => 'dashboard', 'label' => 'Tổng quan', 'icon' => 'home', 'href' => 'index.php'],
    ['key' => 'reports', 'label' => 'Báo cáo', 'icon' => 'chart', 'href' => 'reports.php', 'admin_only' => true],
    ['key' => 'orders', 'label' => 'Đơn hàng', 'icon' => 'package', 'href' => 'orders.php'],
    ['key' => 'invoices', 'label' => 'Hóa đơn', 'icon' => 'file', 'href' => 'invoices.php'],
    ['key' => 'customers', 'label' => 'Khách hàng', 'icon' => 'users', 'href' => 'customers.php', 'admin_only' => true],
    ['key' => 'employees', 'label' => 'Nhân viên', 'icon' => 'users', 'href' => 'employees.php', 'admin_only' => true],
    ['key' => 'coupons', 'label' => 'Mã giảm giá', 'icon' => 'tag', 'href' => 'coupons.php', 'admin_only' => true],
    ['key' => 'products', 'label' => 'Sản phẩm', 'icon' => 'box', 'href' => 'products.php'],
    ['key' => 'inventory', 'label' => 'Tồn kho', 'icon' => 'package', 'href' => 'inventory.php'],
    ['key' => 'categories', 'label' => 'Danh mục', 'icon' => 'filter', 'href' => 'categories.php', 'admin_only' => true],
    ['key' => 'brands', 'label' => 'Thương hiệu', 'icon' => 'tag', 'href' => 'brands.php', 'admin_only' => true],
    ['key' => 'reviews', 'label' => 'Đánh giá', 'icon' => 'star', 'href' => 'reviews.php'],
    ['key' => 'slides', 'label' => 'Slide trang chủ', 'icon' => 'eye', 'href' => 'slides.php', 'admin_only' => true],
    ['key' => 'pages', 'label' => 'Trang nội dung', 'icon' => 'file', 'href' => 'pages.php', 'admin_only' => true],
    ['key' => 'settings', 'label' => 'Cài đặt', 'icon' => 'settings', 'href' => 'settings.php', 'admin_only' => true],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · Quản trị <?= e(setting('site_name', APP_NAME)) ?></title>
    <link rel="icon" href="<?= logo_url('mark') ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/admin.css') ?>">
</head>
<body class="admin-body">
<div class="admin-layout">
    <div class="admin-main">
        <header class="admin-topbar">
            <a class="admin-brand" href="<?= BASE_URL ?>/admin/index.php">
                <img src="<?= logo_url('full') ?>" alt="<?= e(setting('site_name', APP_NAME)) ?>">
            </a>
            <div class="admin-topbar-actions">
                <span class="admin-role-badge <?= is_admin() ? 'admin' : 'staff' ?>">
                    <?= icon(is_admin() ? 'shield' : 'user') ?>
                    <span class="role-full"><?= is_admin() ? 'Quản trị viên' : 'Nhân viên' ?></span>
                    <span class="role-short"><?= is_admin() ? 'Admin' : 'Staff' ?></span>
                </span>
                <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/logout.php"><?= icon('logout') ?><span class="admin-logout-text"> Đăng xuất</span></a>
            </div>
        </header>

        <div class="admin-navbar">
            <button class="admin-nav-arrow" type="button" data-admin-nav-prev aria-label="Xem thêm mục trước"><?= icon('chevron-left') ?></button>
            <nav class="admin-topnav" aria-label="Điều hướng quản trị" data-admin-nav>
                <?php foreach ($adminNav as $item): ?>
                    <?php if (!empty($item['admin_only']) && !is_admin()) continue; ?>
                    <a class="admin-nav-pill<?= $active === $item['key'] ? ' active' : '' ?>" href="<?= BASE_URL ?>/admin/<?= e($item['href']) ?>">
                        <?= icon($item['icon']) ?><span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <button class="admin-nav-arrow" type="button" data-admin-nav-next aria-label="Xem thêm mục sau"><?= icon('chevron-right') ?></button>
        </div>

        <?php foreach (get_flashes() as $flash): ?>
            <div class="admin-flash-wrap">
                <div class="flash flash-<?= e($flash['type']) ?>">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="flash-close" data-dismiss aria-label="Đóng">&times;</button>
                </div>
            </div>
        <?php endforeach; ?>

        <main class="admin-content">
