<?php

$page_title = $page_title ?? APP_NAME;
$siteName   = setting('site_name', APP_NAME);
$sitePhone  = setting('site_phone', '');
$user       = current_user();
$cartQty    = cart_count();
$navCategories = db_rows('SELECT id, name, slug FROM categories WHERE status = 1 ORDER BY name LIMIT 8');
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$activeCategorySlug = $activeCategorySlug ?? '';
$isActive = static fn (string $file): string => $currentScript === $file ? ' active' : '';
$isAllProducts = $currentScript === 'products.php' && $activeCategorySlug === '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> · <?= e($siteName) ?></title>
    <link rel="icon" href="<?= logo_url('mark') ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
</head>
<body class="<?= e($body_class ?? '') ?>">
<div class="topbar">
    <div class="container topbar-inner">
        <p class="topbar-note"><?= icon('truck') ?> Miễn phí giao hàng cho đơn từ <?= money((float) setting('free_shipping_threshold', '500000')) ?></p>
        <div class="topbar-links">
            <div class="topbar-group">
                <?php if ($sitePhone): ?>
                    <a href="tel:<?= e(preg_replace('/\s+/', '', (string) $sitePhone)) ?>"><?= icon('phone') ?><span><?= e($sitePhone) ?></span></a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/order-lookup.php"><?= icon('package') ?> Tra cứu đơn hàng</a>
            </div>
            <?php if ($user): ?>
                <div class="topbar-group">
                    <a href="<?= BASE_URL ?>/logout.php"><?= icon('logout') ?> Đăng xuất</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<header class="site-header">
    <div class="container header-main" id="headerMain">
        <button class="menu-toggle" type="button" data-menu-toggle aria-label="Mở menu" aria-controls="mainNav" aria-expanded="false">
            <?= icon('menu') ?>
        </button>
        <a class="brand" href="<?= BASE_URL ?>/index.php">
            <img src="<?= logo_url('full') ?>" alt="<?= e($siteName) ?>" class="brand-logo-full">
        </a>

        <form class="search-form" action="<?= BASE_URL ?>/products.php" method="get" role="search">
            <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Tìm bút, vở, giấy in, máy tính…" aria-label="Tìm sản phẩm">
            <button class="search-clear" type="button" data-search-clear aria-label="Xóa nội dung tìm kiếm" hidden><?= icon('x') ?></button>
            <button class="search-submit" type="submit"><?= icon('search') ?><span>Tìm</span></button>
        </form>

        <div class="header-actions">
            <button class="search-toggle" type="button" data-search-toggle aria-label="Tìm kiếm" aria-expanded="false">
                <?= icon('search') ?>
            </button>
            <a class="action-link" href="<?= BASE_URL ?>/<?= $user ? 'account.php' : 'login.php' ?>">
                <?= icon('user') ?>
                <span><small>Tài khoản</small><?= $user ? 'Của tôi' : 'Đăng nhập' ?></span>
            </a>
            <a class="action-link cart-link" href="<?= BASE_URL ?>/cart.php">
                <?= icon('cart') ?>
                <span><small>Giỏ hàng</small><?= $cartQty ?> sản phẩm</span>
                <?php if ($cartQty > 0): ?><em class="cart-badge"><?= $cartQty ?></em><?php endif; ?>
            </a>
        </div>
    </div>

    <nav class="main-nav" id="mainNav">
        <div class="nav-drawer-head">
            <span>Menu</span>
            <button class="nav-close" type="button" data-menu-close aria-label="Đóng menu"><?= icon('x') ?></button>
        </div>
        <div class="container nav-inner">
            <a class="nav-link<?= $isActive('index.php') ?>" href="<?= BASE_URL ?>/index.php"><?= icon('home') ?> Trang chủ</a>
            <a class="nav-link<?= $isAllProducts ? ' active' : '' ?>" href="<?= BASE_URL ?>/products.php">Tất cả sản phẩm</a>
            <?php foreach ($navCategories as $cat): ?>
                <a class="nav-link<?= $activeCategorySlug === $cat['slug'] ? ' active' : '' ?>" href="<?= BASE_URL ?>/products.php?category=<?= e(urlencode($cat['slug'])) ?>"><?= e($cat['name']) ?></a>
            <?php endforeach; ?>
            <a class="nav-link<?= $isActive('contact.php') ?>" href="<?= BASE_URL ?>/contact.php">Liên hệ</a>
            <button class="nav-collapse-btn" type="button" data-header-collapse aria-label="Thu gọn header" aria-expanded="true" aria-controls="headerMain">
                <?= icon('chevron-up') ?>
            </button>
        </div>
    </nav>
    <div class="nav-backdrop" data-menu-close></div>
</header>

<?php foreach (get_flashes() as $flash): ?>
    <div class="container flash-wrap">
        <div class="flash flash-<?= e($flash['type']) ?>">
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="flash-close" data-dismiss aria-label="Đóng">&times;</button>
        </div>
    </div>
<?php endforeach; ?>

<main class="site-main">
