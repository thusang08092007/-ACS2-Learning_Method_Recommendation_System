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
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle ?? 'SmartStudy - Gợi ý phương pháp học tập cá nhân hóa') ?></title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js for Visualization (NFR-39, NFR-40) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom Modern Stylesheet -->
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
    <!-- Top Navigation Bar -->
    <header class="navbar">
        <div class="container nav-container">
            <a href="<?= url() ?>" class="brand-logo">
                <div class="brand-icon">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <span>SmartStudy</span>
            </a>

            <nav>
                <ul class="nav-menu">
                    <li><a href="<?= url() ?>" class="nav-link"><i class="fa-solid fa-house"></i> Trang chủ</a></li>
                    <li><a href="<?= url('methods') ?>" class="nav-link"><i class="fa-solid fa-book-open"></i> Phương pháp</a></li>
                    <li><a href="<?= url('assessment') ?>" class="nav-link"><i class="fa-solid fa-clipboard-check"></i> Đánh giá hành vi</a></li>
                    <?php if ($currentUser): ?>
                        <li><a href="<?= url('plan') ?>" class="nav-link"><i class="fa-solid fa-calendar-check"></i> Kế hoạch</a></li>
                        <li><a href="<?= url('analytics') ?>" class="nav-link"><i class="fa-solid fa-chart-line"></i> Phân tích</a></li>
                    <?php endif; ?>
                    <li><a href="<?= url('community') ?>" class="nav-link"><i class="fa-solid fa-users"></i> Cộng đồng</a></li>
                </ul>
            </nav>

            <div class="nav-actions">
                <?php if ($currentUser): ?>
                    <?php if ($currentUser['vai_tro'] === 'quan_tri_vien'): ?>
                        <a href="<?= url('admin') ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-shield-halved"></i> Quản trị</a>
                    <?php endif; ?>
                    <a href="<?= url('profile') ?>" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-user"></i> <?= e($currentUser['ho_ten']) ?>
                    </a>
                    <a href="<?= url('logout') ?>" class="btn btn-sm btn-danger"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</a>
                <?php else: ?>
                    <a href="<?= url('login') ?>" class="btn btn-outline btn-sm">Đăng nhập</a>
                    <a href="<?= url('register') ?>" class="btn btn-primary btn-sm">Bắt đầu miễn phí</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Flash Notifications (NFR-20) -->
    <div class="container">
        <?php if ($flash): ?>
            <div class="flash-container">
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <i class="fa-solid fa-circle-info"></i>
                    <div><?= e($flash['message']) ?></div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Main Content Area -->
    <main style="flex-grow: 1;">
        <?= $content ?>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
            <div>
                <div style="font-weight: 700; color: #fff; font-size: 1.1rem; margin-bottom: 6px;">
                    <i class="fa-solid fa-graduation-cap" style="color: var(--primary);"></i> SmartStudy - Hệ thống gợi ý phương pháp học tập cá nhân hóa
                </div>
                <div>Đồ án cơ sở 2 - Ứng dụng Weighted Scoring, Rule-based Recommendation & AI Assistant</div>
            </div>
            <div style="font-size: 0.85rem; color: var(--text-dim);">
                &copy; <?= date('Y') ?> Bản quyền thuộc nhóm nghiên cứu sinh viên.
            </div>
        </div>
    </footer>

    <!-- Main Interactive Script -->
    <script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
