<section class="hero">
    <div class="container">
        <div class="hero-badge">
            <i class="fa-solid fa-sparkles"></i> Hệ thống đề xuất cá nhân hóa thế hệ mới
        </div>
        <h1 class="hero-title">
            Khám phá <span class="gradient-text">Phương pháp học tập tối ưu</span> dành riêng cho bạn
        </h1>
        <p class="hero-subtitle">
            Không còn học vẹt hay lãng phí thời gian. Hệ thống kết hợp phân tích hành vi học tập, thuật toán chấm điểm trọng số (Weighted Scoring), luật đề xuất và Trí tuệ nhân tạo để kiến tạo lộ trình học tập hiệu quả nhất cho từng môn học.
        </p>
        <div class="hero-actions">
            <a href="<?= url('assessment') ?>" class="btn btn-primary btn-lg">
                <i class="fa-solid fa-play"></i> Bắt đầu làm bài đánh giá ngay
            </a>
            <a href="<?= url('methods') ?>" class="btn btn-outline btn-lg">
                <i class="fa-solid fa-book-open"></i> Xem các phương pháp
            </a>
        </div>
    </div>
</section>

<!-- 4-Step Interactive Workflow -->
<section style="padding: 40px 0 80px;">
    <div class="container">
        <div style="text-align: center; margin-bottom: 50px;">
            <h2 style="font-size: 2.2rem; margin-bottom: 12px;">Quy trình 4 bước cá nhân hóa học tập</h2>
            <p style="color: var(--text-muted); max-width: 650px; margin: 0 auto;">Dẫn dắt bạn từ việc thấu hiểu thói quen bản thân đến xây dựng kế hoạch và bứt phá điểm số.</p>
        </div>

        <div class="grid-4">
            <div class="card" style="text-align: center;">
                <div class="method-icon" style="margin: 0 auto 16px; background: rgba(99, 102, 241, 0.2);">
                    <i class="fa-solid fa-bullseye"></i>
                </div>
                <h3 style="font-size: 1.15rem; margin-bottom: 8px;">1. Chọn môn & Mục tiêu</h3>
                <p style="color: var(--text-muted); font-size: 0.88rem;">Xác định môn học cụ thể (Toán, Lập trình, Ngoại ngữ...) để hệ thống không đưa ra gợi ý chung chung.</p>
            </div>

            <div class="card" style="text-align: center;">
                <div class="method-icon" style="margin: 0 auto 16px; background: rgba(139, 92, 246, 0.2);">
                    <i class="fa-solid fa-list-check"></i>
                </div>
                <h3 style="font-size: 1.15rem; margin-bottom: 8px;">2. Khảo sát hành vi</h3>
                <p style="color: var(--text-muted); font-size: 0.88rem;">18 câu hỏi trắc nghiệm đánh giá 6 khía cạnh: quản lý thời gian, độ tập trung, ôn tập, tự học, chủ động và kiên trì.</p>
            </div>

            <div class="card" style="text-align: center;">
                <div class="method-icon" style="margin: 0 auto 16px; background: rgba(6, 182, 212, 0.2);">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <h3 style="font-size: 1.15rem; margin-bottom: 8px;">3. Nhận đề xuất & AI</h3>
                <p style="color: var(--text-muted); font-size: 0.88rem;">Thuật toán Weighted Scoring xếp hạng độ phù hợp, kết hợp AI giải thích lý do và hướng dẫn cách áp dụng.</p>
            </div>

            <div class="card" style="text-align: center;">
                <div class="method-icon" style="margin: 0 auto 16px; background: rgba(16, 185, 129, 0.2);">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>
                <h3 style="font-size: 1.15rem; margin-bottom: 8px;">4. Kế hoạch & Phân tích</h3>
                <p style="color: var(--text-muted); font-size: 0.88rem;">Ghi nhận phiên học thực tế, theo dõi khung giờ học vàng và nhận gợi ý điều chỉnh lộ trình thích ứng.</p>
            </div>
        </div>
    </div>
</section>

<!-- Featured Study Methods -->
<section style="padding: 40px 0 80px; background: rgba(255, 255, 255, 0.01); border-top: 1px solid var(--border-glass);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 40px; flex-wrap: wrap; gap: 20px;">
            <div>
                <h2 style="font-size: 2.2rem; margin-bottom: 8px;">Các phương pháp học tập khoa học</h2>
                <p style="color: var(--text-muted);">Được kiểm chứng bởi các nhà khoa học giáo dục hàng đầu thế giới.</p>
            </div>
            <a href="<?= url('methods') ?>" class="btn btn-outline btn-sm">Xem toàn bộ 8 phương pháp <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="grid-3">
            <?php foreach (array_slice($methods, 0, 6) as $m): ?>
                <div class="method-card">
                    <div>
                        <div class="method-icon">
                            <i class="fa-solid fa-<?= e($m['icon'] ?: 'lightbulb') ?>"></i>
                        </div>
                        <h3 class="method-title"><?= e($m['ten_phuong_phap']) ?></h3>
                        <p class="method-desc"><?= e($m['mo_ta_ngan']) ?></p>
                    </div>
                    <div>
                        <div style="margin-bottom: 16px; font-size: 0.85rem; color: var(--text-dim);">
                            <i class="fa-solid fa-circle-check" style="color: var(--success);"></i> Phù hợp cho môn học đòi hỏi tư duy sâu
                        </div>
                        <a href="<?= url("methods/detail?code={$m['ma_phuong_phap']}") ?>" class="btn btn-outline btn-sm" style="width: 100%;">
                            Xem chi tiết & cách học <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Community Snippet -->
<?php if (!empty($recentPosts)): ?>
<section style="padding: 40px 0 80px; border-top: 1px solid var(--border-glass);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 40px; flex-wrap: wrap; gap: 20px;">
            <div>
                <h2 style="font-size: 2.2rem; margin-bottom: 8px;">Kinh nghiệm từ cộng đồng</h2>
                <p style="color: var(--text-muted);">Học hỏi chia sẻ thực tế từ học sinh, sinh viên đã áp dụng thành công.</p>
            </div>
            <a href="<?= url('community') ?>" class="btn btn-outline btn-sm">Ghé thăm cộng đồng <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="grid-3">
            <?php foreach ($recentPosts as $p): ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; gap: 8px; margin-bottom: 12px; flex-wrap: wrap;">
                            <span class="badge badge-primary"><?= e($p['ten_phuong_phap']) ?></span>
                            <?php foreach ($p['mon_hoc'] as $mh): ?>
                                <span class="badge badge-success"><?= e($mh['ten_mon']) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <h3 style="font-size: 1.15rem; margin-bottom: 10px;">
                            <a href="<?= url("community/detail?id={$p['id']}") ?>"><?= e($p['tieu_de']) ?></a>
                        </h3>
                        <p style="color: var(--text-muted); font-size: 0.9rem; line-height: 1.5; margin-bottom: 16px;">
                            <?= e(mb_substr($p['noi_dung'], 0, 120)) ?>...
                        </p>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-glass); padding-top: 12px; font-size: 0.82rem; color: var(--text-dim);">
                        <span><i class="fa-solid fa-user"></i> <?= e($p['tac_gia']) ?></span>
                        <span><i class="fa-solid fa-comment"></i> <?= (int)$p['so_binh_luan'] ?> phản hồi</span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
