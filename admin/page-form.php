<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin();

$id = get_int('id');
$contentPage = $id > 0 ? db_row('SELECT * FROM pages WHERE id = ?', [$id]) : null;
if (!$contentPage) {
    flash('danger', 'Không tìm thấy trang nội dung.');
    redirect('admin/pages.php');
}

$errors = [];

if (is_post()) {
    verify_csrf();
    $title = post_str('title');
    $content = post_str('content');
    $status = isset($_POST['status']) ? 1 : 0;

    if ($title === '' || mb_strlen($title) > 200) {
        $errors[] = 'Tiêu đề cần từ 1 đến 200 ký tự.';
    }
    if (trim(strip_tags($content)) === '') {
        $errors[] = 'Nội dung không được để trống.';
    }

    if (!$errors) {
        db_exec('UPDATE pages SET title = ?, content = ?, status = ?, updated_at = NOW() WHERE id = ?',
            [$title, clean_page_html($content), $status, $id]);
        flash('success', 'Đã cập nhật nội dung trang.');
        redirect('admin/pages.php');
    }

    $contentPage['title'] = $title;
    $contentPage['content'] = $content;
    $contentPage['status'] = $status;
}

$page_title = 'Sửa trang nội dung';
$page_subtitle = $contentPage['title'];
$active = 'pages';

require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if ($errors): ?>
    <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('file') ?> <?= e($contentPage['title']) ?></h2>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/page.php?slug=<?= e(urlencode($contentPage['slug'])) ?>" target="_blank"><?= icon('eye') ?> Xem trang</a>
    </div>
    <div class="panel-body">
        <form class="admin-form" method="post" action="<?= BASE_URL ?>/admin/page-form.php?id=<?= (int) $contentPage['id'] ?>">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="title">Tiêu đề</label>
                    <input class="form-control" id="title" type="text" name="title" value="<?= e($contentPage['title']) ?>" maxlength="200" required>
                </div>
                <div class="form-group">
                    <label>Đường dẫn</label>
                    <input class="form-control" type="text" value="<?= e($contentPage['slug']) ?>" disabled>
                </div>
                <div class="form-group full">
                    <label for="content">Nội dung (HTML cơ bản)</label>
                    <textarea class="form-control code-textarea" id="content" name="content" rows="20" required><?= e($contentPage['content']) ?></textarea>
                    <span class="form-hint">Hỗ trợ: &lt;h2&gt;, &lt;h3&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;ol&gt;, &lt;li&gt;, &lt;strong&gt;, &lt;em&gt;, &lt;a&gt;, &lt;br&gt;, &lt;blockquote&gt;.</span>
                </div>
                <div class="form-group full">
                    <label class="checkbox-line"><input type="checkbox" name="status" value="1" <?= (int) $contentPage['status'] ? 'checked' : '' ?>> Hiển thị trang trên cửa hàng</label>
                </div>
            </div>
            <div class="admin-form-actions">
                <button class="btn" type="submit"><?= icon('check') ?> Lưu nội dung</button>
                <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/pages.php">Hủy</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
