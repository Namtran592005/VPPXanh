<?php

require_once __DIR__ . '/includes/init.php';

logout_user();
flash('success', 'Bạn đã đăng xuất khỏi tài khoản.');
redirect('index.php');
