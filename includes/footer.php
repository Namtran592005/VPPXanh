<?php

$footerCategories = $navCategories ?? db_rows('SELECT id, name, slug FROM categories WHERE status = 1 ORDER BY name LIMIT 4');
$footerCategories = array_slice($footerCategories, 0, 4);
$footerName = setting('site_name', APP_NAME);
$footerPhone = (string) setting('site_phone', '');
?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-col footer-about">
            <a class="brand footer-brand" href="<?= BASE_URL ?>/index.php">
                <img src="<?= logo_url('full') ?>" alt="<?= e($footerName) ?>" class="footer-logo">
            </a>
            <p class="footer-tagline">Văn phòng phẩm chính hãng, giá tốt, giao nhanh toàn quốc và thanh toán COD khi nhận hàng.</p>
            <div class="footer-contact-line"><?= icon('pin') ?><span><?= e(setting('site_address', '')) ?></span></div>
            <div class="footer-contact-line"><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/\s+/', '', $footerPhone)) ?>"><?= e($footerPhone) ?></a></div>
            <div class="footer-contact-line"><?= icon('mail') ?><a href="mailto:<?= e(setting('site_email', '')) ?>"><?= e(setting('site_email', '')) ?></a></div>
        </div>

        <div class="footer-col">
            <h4>Danh mục</h4>
            <ul>
                <?php foreach ($footerCategories as $cat): ?>
                    <li><a href="<?= BASE_URL ?>/products.php?category=<?= e(urlencode($cat['slug'])) ?>"><?= e($cat['name']) ?></a></li>
                <?php endforeach; ?>
                <li><a href="<?= BASE_URL ?>/products.php">Tất cả sản phẩm</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Hỗ trợ</h4>
            <ul>
                <li><a href="<?= BASE_URL ?>/cart.php">Giỏ hàng</a></li>
                <li><a href="<?= BASE_URL ?>/order-lookup.php">Tra cứu đơn hàng</a></li>
                <li><a href="<?= BASE_URL ?>/orders.php">Đơn hàng của tôi</a></li>
                <li><a href="<?= BASE_URL ?>/account.php">Tài khoản</a></li>
                <li><a href="<?= BASE_URL ?>/contact.php">Liên hệ</a></li>
                <li><a href="<?= BASE_URL ?>/page.php?slug=chinh-sach-mua-hang-doi-tra">Chính sách mua hàng &amp; đổi trả</a></li>
                <li><a href="<?= BASE_URL ?>/page.php?slug=chinh-sach-bao-mat">Chính sách bảo mật</a></li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <p>© <?= date('Y') ?> <?= e($footerName) ?></p>
            <p><span class="footer-badge">COD</span> Thanh toán khi nhận hàng · Giao hàng toàn quốc</p>
        </div>
    </div>
</footer>

<div class="toast-stack" data-toast-stack aria-live="polite"></div>

<div class="buy-modal" data-buy-modal>
    <div class="buy-modal-backdrop" data-buy-close></div>
    <div class="buy-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="buyModalTitle">
        <div class="buy-modal-head">
            <h3 id="buyModalTitle">Chọn số lượng</h3>
            <button class="buy-modal-close" type="button" data-buy-close aria-label="Đóng"><?= icon('x') ?></button>
        </div>
        <form class="buy-modal-body" method="post" action="<?= BASE_URL ?>/cart-action.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="" data-buy-product-id>
            <input type="hidden" name="redirect" value="checkout.php">
            <p class="buy-modal-product" data-buy-product-name></p>
            <div class="buy-modal-qty">
                <span>Số lượng</span>
                <div class="qty-control">
                    <button type="button" data-qty="minus" aria-label="Giảm số lượng"><?= icon('minus') ?></button>
                    <input type="number" name="qty" value="1" min="1" max="1" aria-label="Số lượng sản phẩm">
                    <button type="button" data-qty="plus" aria-label="Tăng số lượng"><?= icon('plus') ?></button>
                </div>
                <span class="muted small" data-buy-stock-note></span>
            </div>
            <button class="btn btn-block btn-lg" type="submit"><?= icon('cart') ?> Mua ngay</button>
        </form>
    </div>
</div>

<button class="scroll-top" type="button" data-scroll-top aria-label="Cuộn lên đầu trang"><?= icon('chevron-up') ?></button>

<script src="<?= asset_url('assets/js/address-picker.js') ?>"></script>
<script src="<?= asset_url('assets/js/main.js') ?>"></script>
</body>
</html>
