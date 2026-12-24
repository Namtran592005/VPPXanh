<?php

$accountTab = $accountTab ?? 'profile';
$accountTabs = [
    ['key' => 'profile', 'label' => 'Thông tin cá nhân', 'icon' => 'user', 'href' => 'account.php?tab=profile'],
    ['key' => 'password', 'label' => 'Đổi mật khẩu', 'icon' => 'shield', 'href' => 'account.php?tab=password'],
    ['key' => 'orders', 'label' => 'Đơn hàng', 'icon' => 'package', 'href' => 'orders.php'],
    ['key' => 'cart', 'label' => 'Giỏ hàng', 'icon' => 'cart', 'href' => 'cart.php'],
    ['key' => 'contact', 'label' => 'Liên hệ', 'icon' => 'message', 'href' => 'contact.php'],
];
?>
<div class="account-tabs">
    <?php foreach ($accountTabs as $tabItem): ?>
        <a class="account-tab<?= $accountTab === $tabItem['key'] ? ' active' : '' ?>" href="<?= BASE_URL ?>/<?= e($tabItem['href']) ?>">
            <?= icon($tabItem['icon']) ?> <?= e($tabItem['label']) ?>
        </a>
    <?php endforeach; ?>
    <a class="account-tab danger" href="<?= BASE_URL ?>/logout.php"><?= icon('logout') ?> Đăng xuất</a>
</div>
