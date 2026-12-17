<?php
$currentUser = $_SESSION['user'] ?? null;
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Khu vực quản trị - SmartStudy') ?></title>
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
</head>
<body>
    <div class="admin-layout">
        <!-- Admin Sidebar -->
        <aside class="admin-sidebar">
            <a href="<?= url('admin') ?>" class="brand-logo" style="margin-bottom: 10px;">
                <div class="brand-icon"><i class="fa-solid fa-shield-halved"></i></div>
                <span>Admin Panel</span>
            </a>
            <div style="font-size: 0.8rem; color: var(--text-dim); margin-bottom: 20px;">
                Quản trị viên: <?= e($currentUser['ho_ten'] ?? 'Admin') ?>
            </div>

            <ul class="admin-nav">
                <li class="admin-nav-item"><a href="<?= url('admin') ?>"><i class="fa-solid fa-chart-pie"></i> Bảng điều khiển</a></li>
                <li class="admin-nav-item"><a href="<?= url('admin/methods') ?>"><i class="fa-solid fa-book-open"></i> Phương pháp</a></li>
                <li class="admin-nav-item"><a href="<?= url('admin/subjects') ?>"><i class="fa-solid fa-layer-group"></i> Môn học</a></li>
                <li class="admin-nav-item"><a href="<?= url('admin/questions') ?>"><i class="fa-solid fa-circle-question"></i> Câu hỏi đánh giá</a></li>
                <li class="admin-nav-item"><a href="<?= url('admin/rules') ?>"><i class="fa-solid fa-sliders"></i> Luật đề xuất & Trọng số</a></li>
                <li class="admin-nav-item"><a href="<?= url('admin/users') ?>"><i class="fa-solid fa-users"></i> Quản lý người dùng</a></li>
                <li class="admin-nav-item"><a href="<?= url('admin/moderation') ?>"><i class="fa-solid fa-shield-cat"></i> Kiểm duyệt nội dung</a></li>
                <li class="admin-nav-item"><a href="<?= url('admin/profanity') ?>"><i class="fa-solid fa-ban"></i> Quản lý từ ngữ tục</a></li>
                <li class="admin-nav-item"><a href="<?= url('admin/export-report') ?>"><i class="fa-solid fa-file-export"></i> Xuất báo cáo ẩn danh</a></li>
                <li style="margin-top: 30px; border-top: 1px solid var(--border-glass); padding-top: 15px;" class="admin-nav-item">
                    <a href="<?= url() ?>"><i class="fa-solid fa-arrow-left"></i> Trở về Website</a>
                </li>
            </ul>
        </aside>

        <!-- Admin Content Area -->
        <main class="admin-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <i class="fa-solid fa-circle-info"></i>
                    <div><?= e($flash['message']) ?></div>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </main>
    </div>

    <script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
