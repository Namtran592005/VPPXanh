<?php
require_once __DIR__ . '/includes/init.php';

$page_title = 'Trang chủ';

$productSelect = "SELECT p.*, c.name AS category_name,
        (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved') AS rating_avg,
        (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved') AS review_count
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.status = 1";

$featured = db_rows($productSelect . ' AND p.is_featured = 1 ORDER BY p.id DESC LIMIT 8');
if (!$featured) {
    $featured = db_rows($productSelect . ' ORDER BY p.id DESC LIMIT 8');
}
$latest = db_rows($productSelect . ' ORDER BY p.created_at DESC, p.id DESC LIMIT 8');

$categories = db_rows('SELECT * FROM categories WHERE status = 1 ORDER BY name');
$slides = db_rows('SELECT * FROM slides WHERE status = 1 ORDER BY sort_order, id LIMIT 3');
$promoTitle = (string) setting('home_promo_title', 'Nhập mã WELCOME10 – giảm 10% đơn đầu tiên');
$promoText = (string) setting('home_promo_text', 'Giảm tới 50.000đ cho đơn hàng từ 100.000đ. Áp dụng khi thanh toán COD.');
$promoTitleHtml = preg_replace('/\b([A-Z0-9]{4,})\b/', '<span class="promo-highlight">$1</span>', e($promoTitle));

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($slides): ?>
<section class="hero-slider-section">
    <div class="container">
        <div class="hero-slider" data-slider>
            <div class="slider-track" data-slider-track>
                <?php foreach ($slides as $index => $slide): ?>
                    <?php
                    $slideLink = $slide['link_url'] ?: 'products.php';
                    $slideHref = preg_match('#^https?://#i', $slideLink) ? $slideLink : BASE_URL . '/' . ltrim($slideLink, '/');
                    ?>
                    <a class="slide<?= $index === 0 ? ' active' : '' ?>" href="<?= e($slideHref) ?>" data-slide>
                        <img src="<?= e(media_url($slide['image'], BASE_URL . '/assets/img/banners/b1.png')) ?>" alt="<?= e($slide['title']) ?>">
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if (count($slides) > 1): ?>
                <button class="slider-arrow prev" type="button" data-slider-prev aria-label="Slide trước"><?= icon('chevron-left') ?></button>
                <button class="slider-arrow next" type="button" data-slider-next aria-label="Slide sau"><?= icon('chevron-right') ?></button>
                <div class="slider-dots">
                    <?php foreach ($slides as $index => $slide): ?>
                        <button class="slider-dot<?= $index === 0 ? ' active' : '' ?>" type="button" data-slide-dot="<?= $index ?>" aria-label="Chuyển đến slide <?= $index + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php else: ?>
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-content">
            <span class="hero-badge"><?= icon('star') ?> Hơn 3.000 khách hàng tin dùng</span>
            <h1 class="hero-title">Văn phòng phẩm <span>chất lượng</span> cho mọi nhà</h1>
            <p class="hero-text">Bút viết, vở, giấy in, dụng cụ và thiết bị văn phòng chính hãng – giao nhanh tận nơi, thanh toán khi nhận hàng (COD) tiện lợi.</p>
            <div class="hero-actions">
                <a class="btn btn-lg" href="<?= BASE_URL ?>/products.php"><?= icon('cart') ?> Mua sắm ngay</a>
                <a class="btn btn-outline btn-lg" href="<?= BASE_URL ?>/products.php?sort=popular">Sản phẩm bán chạy</a>
            </div>
            <div class="hero-stats">
                <div class="hero-stat"><strong>200+</strong><span>Sản phẩm các loại</span></div>
                <div class="hero-stat"><strong>24h</strong><span>Xử lý đơn hàng</span></div>
                <div class="hero-stat"><strong>7 ngày</strong><span>Đổi trả miễn phí</span></div>
            </div>
        </div>
        <div class="hero-art">
            <img src="<?= BASE_URL ?>/assets/img/hero.svg" alt="Minh họa văn phòng phẩm" width="520" height="440">
        </div>
    </div>
</section>
<?php endif; ?>

<div class="container">
    <section class="section">
        <div class="section-head">
            <div>
                <h2>Danh mục sản phẩm</h2>
                <p>Chọn nhanh nhóm sản phẩm bạn cần</p>
            </div>
        </div>
        <div class="category-grid">
            <?php foreach ($categories as $category): ?>
                <a class="category-card" href="<?= BASE_URL ?>/products.php?category=<?= e(urlencode($category['slug'])) ?>">
                    <img src="<?= e(media_url($category['image'], BASE_URL . '/assets/img/products/placeholder.svg')) ?>" alt="" loading="lazy">
                    <strong><?= e($category['name']) ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <div>
                <h2>Sản phẩm nổi bật</h2>
                <p>Được khách hàng lựa chọn nhiều nhất</p>
            </div>
            <a class="section-link" href="<?= BASE_URL ?>/products.php">Xem tất cả <?= icon('chevron-right') ?></a>
        </div>
        <div class="product-grid">
            <?php foreach ($featured as $product): ?>
                <?php include __DIR__ . '/includes/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="promo-banner">
        <div>
            <h3><?= $promoTitleHtml ?></h3>
            <p><?= e($promoText) ?></p>
        </div>
        <a class="btn btn-light btn-lg" href="<?= BASE_URL ?>/products.php">Mua ngay</a>
    </div>

    <section class="section">
        <div class="section-head">
            <div>
                <h2>Sản phẩm mới về</h2>
                <p>Cập nhật liên tục mỗi tuần</p>
            </div>
            <a class="section-link" href="<?= BASE_URL ?>/products.php?sort=newest">Xem tất cả <?= icon('chevron-right') ?></a>
        </div>
        <div class="product-grid">
            <?php foreach ($latest as $product): ?>
                <?php include __DIR__ . '/includes/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="perks">
        <div class="perk">
            <span class="perk-icon"><?= icon('truck') ?></span>
            <div><strong>Giao hàng toàn quốc</strong><span>Miễn phí đơn từ <?= money((float) setting('free_shipping_threshold', '500000')) ?></span></div>
        </div>
        <div class="perk">
            <span class="perk-icon"><?= icon('shield') ?></span>
            <div><strong>Hàng chính hãng</strong><span>Cam kết 100% chất lượng</span></div>
        </div>
        <div class="perk">
            <span class="perk-icon"><?= icon('refresh') ?></span>
            <div><strong>Đổi trả 7 ngày</strong><span>Hỗ trợ nhanh chóng</span></div>
        </div>
        <div class="perk">
            <span class="perk-icon"><?= icon('credit-card') ?></span>
            <div><strong>Thanh toán COD</strong><span>Nhận hàng rồi mới trả tiền</span></div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
