<?php
require_once __DIR__ . '/includes/init.php';

$slug = get_str('slug');
$product = db_row("SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN brands b ON b.id = p.brand_id
    WHERE p.slug = ? LIMIT 1", [$slug]);

if (!$product || !(int) $product['status']) {
    http_response_code(404);
    $page_title = 'Không tìm thấy sản phẩm';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container"><div class="empty-state mt-3">' . icon('search')
        . '<h3>Không tìm thấy sản phẩm</h3><p>Sản phẩm có thể đã ngừng bán hoặc đường dẫn không đúng.</p>'
        . '<a class="btn" href="' . BASE_URL . '/products.php">Xem danh sách sản phẩm</a></div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$productId = (int) $product['id'];
$productUrl = BASE_URL . '/product.php?slug=' . urlencode($product['slug']);

if (is_post() && isset($_POST['review_submit'])) {
    verify_csrf();
    if (!is_logged_in()) {
        flash('warning', 'Vui lòng đăng nhập để đánh giá sản phẩm.');
        redirect('login.php?redirect=' . urlencode($productUrl));
    }
    $rating = post_int('rating');
    $comment = post_str('comment');
    if ($rating < 1 || $rating > 5) {
        flash('danger', 'Vui lòng chọn số sao từ 1 đến 5.');
    } elseif (mb_strlen($comment) < 5) {
        flash('danger', 'Nội dung đánh giá cần ít nhất 5 ký tự.');
    } elseif (mb_strlen($comment) > 1000) {
        flash('danger', 'Nội dung đánh giá tối đa 1000 ký tự.');
    } else {
        db_exec("INSERT INTO reviews (product_id, user_id, rating, comment, status, created_at)
            VALUES (?, ?, ?, ?, 'pending', NOW())", [$productId, user_id(), $rating, $comment]);
        flash('success', 'Cảm ơn bạn! Đánh giá đã được gửi và đang chờ duyệt.');
    }
    redirect($productUrl . '#reviews');
}

$reviewStats = db_row("SELECT COUNT(*) AS total, ROUND(AVG(rating), 1) AS avg_rating FROM reviews WHERE product_id = ? AND status = 'approved'", [$productId]);
$avgRating = (float) ($reviewStats['avg_rating'] ?? 0);
$reviewTotal = (int) ($reviewStats['total'] ?? 0);

$reviews = db_rows("SELECT r.*, u.name AS user_name FROM reviews r JOIN users u ON u.id = r.user_id
    WHERE r.product_id = ? AND r.status = 'approved' ORDER BY r.created_at DESC LIMIT 20", [$productId]);

$galleryImages = db_rows('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id', [$productId]);

$related = db_rows("SELECT p.*, c.name AS category_name,
        (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved') AS rating_avg,
        (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved') AS review_count
    FROM products p LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.status = 1 AND p.category_id = ? AND p.id <> ? ORDER BY p.sold DESC LIMIT 4", [(int) $product['category_id'], $productId]);

$offPercent = discount_percent((float) $product['price'], (float) $product['sale_price']);
$stock = (int) $product['stock'];
$stockClass = $stock <= 0 ? 'out' : ($stock <= 10 ? 'low' : '');
$stockLabel = $stock <= 0 ? 'Hết hàng' : ($stock <= 10 ? 'Sắp hết hàng – chỉ còn ' . $stock . ' sản phẩm' : 'Còn hàng (' . $stock . ' sản phẩm)');
$mainImage = product_image($product['image']);
$page_title = $product['name'];
$activeCategorySlug = (string) ($product['category_slug'] ?? '');

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/index.php">Trang chủ</a>
        <span class="sep">/</span>
        <a href="<?= BASE_URL ?>/products.php">Sản phẩm</a>
        <?php if ($product['category_name']): ?>
            <span class="sep">/</span>
            <a href="<?= BASE_URL ?>/products.php?category=<?= e(urlencode($product['category_slug'])) ?>"><?= e($product['category_name']) ?></a>
        <?php endif; ?>
        <span class="sep">/</span>
        <span class="current"><?= e($product['name']) ?></span>
    </nav>

    <div class="product-detail" data-gallery>
        <div class="gallery">
            <button type="button" class="gallery-main" data-lightbox-open aria-label="Xem ảnh sản phẩm lớn hơn">
                <img data-gallery-main src="<?= e($mainImage) ?>" alt="<?= e($product['name']) ?>">
            </button>
            <div class="gallery-thumbs">
                <button type="button" class="active" data-gallery-thumb data-src="<?= e($mainImage) ?>">
                    <img src="<?= e($mainImage) ?>" alt="">
                </button>
                <?php foreach ($galleryImages as $img): ?>
                    <?php $imgUrl = media_url($img['image'], $mainImage); ?>
                    <button type="button" data-gallery-thumb data-src="<?= e($imgUrl) ?>">
                        <img src="<?= e($imgUrl) ?>" alt="">
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="product-info">
            <?php if ($product['category_name']): ?>
                <a class="product-cat" href="<?= BASE_URL ?>/products.php?category=<?= e(urlencode($product['category_slug'])) ?>"><?= e($product['category_name']) ?></a>
            <?php endif; ?>
            <h1 class="product-title"><?= e($product['name']) ?></h1>

            <div class="product-meta-line">
                <span><?= rating_stars($avgRating) ?> <?= $avgRating > 0 ? number_format($avgRating, 1) : '0' ?>/5 (<?= $reviewTotal ?> đánh giá)</span>
                <span class="divider"></span>
                <span>Đã bán <?= (int) $product['sold'] ?></span>
                <span class="divider"></span>
                <span>Mã: <?= e($product['sku']) ?></span>
            </div>

            <div class="price-box">
                <span class="current"><?= money(effective_price($product)) ?></span>
                <?php if ($offPercent > 0): ?>
                    <span class="old"><?= money((float) $product['price']) ?></span>
                    <span class="off">-<?= $offPercent ?>%</span>
                <?php endif; ?>
            </div>

            <?php if ($product['short_description']): ?>
                <p class="short-desc"><?= e($product['short_description']) ?></p>
            <?php endif; ?>

            <div class="stock-line">
                <span class="stock-dot <?= $stockClass ?>"></span>
                <span><?= e($stockLabel) ?></span>
            </div>

            <form class="buy-row" method="post" action="<?= BASE_URL ?>/cart-action.php" data-ajax-add>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= $productId ?>">
                <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? '') ?>">
                <div class="qty-control">
                    <button type="button" data-qty="minus" aria-label="Giảm"><?= icon('minus') ?></button>
                    <input type="number" name="qty" value="1" min="1" max="<?= max(1, $stock) ?>" aria-label="Số lượng">
                    <button type="button" data-qty="plus" aria-label="Tăng"><?= icon('plus') ?></button>
                </div>
                <button class="btn btn-lg" type="submit" <?= $stock <= 0 ? 'disabled' : '' ?>><?= icon('cart') ?> Thêm vào giỏ</button>
                <button class="btn btn-accent btn-lg" type="submit" name="buy_now" value="1" <?= $stock <= 0 ? 'disabled' : '' ?>><?= icon('credit-card') ?> Mua ngay</button>
            </form>

            <div class="meta-list">
                <span><strong>Thương hiệu:</strong> <?= e($product['brand_name'] ?: 'Đang cập nhật') ?></span>
                <span><strong>Giao hàng:</strong> Toàn quốc, 2 – 4 ngày làm việc</span>
                <span><strong>Thanh toán:</strong> Thanh toán khi nhận hàng (COD)</span>
                <span><strong>Đổi trả:</strong> Trong 7 ngày nếu lỗi từ nhà sản xuất</span>
            </div>
        </div>
    </div>

    <div class="tab-card">
        <h2>Mô tả sản phẩm</h2>
        <div class="prose">
            <?= $product['description'] ? nl2br(e($product['description'])) : '<p>Thông tin mô tả đang được cập nhật.</p>' ?>
        </div>
    </div>

    <div class="tab-card" id="reviews">
        <h2>Đánh giá sản phẩm</h2>
        <div class="review-summary">
            <span class="review-score"><?= number_format($avgRating, 1) ?></span>
            <div>
                <?= rating_stars($avgRating) ?>
                <div class="muted small"><?= $reviewTotal ?> đánh giá đã được duyệt</div>
            </div>
        </div>

        <?php if ($reviews): ?>
            <div class="review-list">
                <?php foreach ($reviews as $review): ?>
                    <div class="review-item">
                        <div class="review-head">
                            <span class="review-avatar"><?= e(mb_strtoupper(mb_substr($review['user_name'], 0, 1))) ?></span>
                            <strong><?= e($review['user_name']) ?></strong>
                            <?= rating_stars((float) $review['rating']) ?>
                            <span class="date"><?= format_date($review['created_at'], true) ?></span>
                        </div>
                        <p class="review-comment"><?= nl2br(e($review['comment'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted">Chưa có đánh giá nào cho sản phẩm này. Hãy là người đầu tiên đánh giá!</p>
        <?php endif; ?>

        <?php if (is_logged_in()): ?>
            <form class="review-form" method="post" action="<?= e($productUrl) ?>#reviews">
                <?= csrf_field() ?>
                <input type="hidden" name="review_submit" value="1">
                <div class="form-group mb-2">
                    <label>Chất lượng sản phẩm</label>
                    <div class="star-input">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= $i === 5 ? 'required' : '' ?>>
                            <label for="star<?= $i ?>" title="<?= $i ?> sao">★</label>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="form-group mb-2">
                    <label for="comment">Nhận xét của bạn</label>
                    <textarea class="form-control" id="comment" name="comment" maxlength="1000" placeholder="Chia sẻ cảm nhận về sản phẩm…" required></textarea>
                </div>
                <button class="btn" type="submit"><?= icon('message') ?> Gửi đánh giá</button>
            </form>
        <?php else: ?>
            <div class="info-box mt-2">
                Bạn cần <a href="<?= BASE_URL ?>/login.php?redirect=<?= e(urlencode($productUrl)) ?>">đăng nhập</a> để gửi đánh giá cho sản phẩm.
            </div>
        <?php endif; ?>
    </div>

    <?php if ($related): ?>
        <section class="section">
            <div class="section-head">
                <div><h2>Sản phẩm liên quan</h2><p>Cùng danh mục, bạn có thể thích</p></div>
                <a class="section-link" href="<?= BASE_URL ?>/products.php?category=<?= e(urlencode($product['category_slug'])) ?>">Xem thêm <?= icon('chevron-right') ?></a>
            </div>
            <div class="product-grid">
                <?php foreach ($related as $product): ?>
                    <?php include __DIR__ . '/includes/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<div class="lightbox" data-lightbox role="dialog" aria-modal="true" aria-label="Xem ảnh sản phẩm">
    <button class="lightbox-close" type="button" data-lightbox-close aria-label="Đóng"><?= icon('x') ?></button>
    <button class="lightbox-nav prev" type="button" data-lightbox-prev aria-label="Ảnh trước"><?= icon('chevron-left') ?></button>
    <img data-lightbox-img src="" alt="">
    <button class="lightbox-nav next" type="button" data-lightbox-next aria-label="Ảnh sau"><?= icon('chevron-right') ?></button>
    <span class="lightbox-count" data-lightbox-count></span>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
