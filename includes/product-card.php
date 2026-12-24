<?php

$productUrl = BASE_URL . '/product.php?slug=' . urlencode($product['slug']);
$offPercent = discount_percent((float) $product['price'], (float) $product['sale_price']);
$hasSale = $offPercent > 0;
$ratingAvg = isset($product['rating_avg']) ? (float) $product['rating_avg'] : 0;
$reviewCount = (int) ($product['review_count'] ?? 0);
?>
<article class="product-card">
    <a class="product-media" href="<?= e($productUrl) ?>">
        <img src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
        <?php if ($hasSale): ?>
            <span class="product-badge">-<?= $offPercent ?>%</span>
        <?php endif; ?>
    </a>
    <div class="product-body">
        <span class="product-cat"><?= e($product['category_name'] ?? 'Văn phòng phẩm') ?></span>
        <h3 class="product-name"><a href="<?= e($productUrl) ?>"><?= e($product['name']) ?></a></h3>
        <div class="product-rating">
            <?= rating_stars($ratingAvg) ?>
            <span>(<?= $reviewCount ?>)</span>
        </div>
        <div class="product-foot">
            <div class="product-price">
                <span class="price-sale"><?= money(effective_price($product)) ?></span>
                <?php if ($hasSale): ?><span class="price-old"><?= money((float) $product['price']) ?></span><?php endif; ?>
            </div>
        </div>
        <?php if ((int) $product['stock'] > 0): ?>
            <button class="btn btn-buy-now" type="button"
                    data-buy-now
                    data-product-id="<?= (int) $product['id'] ?>"
                    data-product-name="<?= e($product['name']) ?>"
                    data-max-stock="<?= (int) $product['stock'] ?>">
                <?= icon('cart') ?> Mua ngay
            </button>
        <?php else: ?>
            <button class="btn btn-buy-now" type="button" disabled>Hết hàng</button>
        <?php endif; ?>
    </div>
</article>
