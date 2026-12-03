<div class="container" style="padding: 50px 0 80px; max-width: 760px;">
    <div style="text-align: center; margin-bottom: 36px;">
        <div class="hero-badge"><i class="fa-solid fa-compass"></i> Bước 1 / 3: Thiết lập ngữ cảnh học tập</div>
        <h1 style="font-size: 2.4rem; margin-bottom: 12px;">Chọn môn học & Mục tiêu cần cải thiện</h1>
        <p style="color: var(--text-muted); font-size: 1.05rem;">
            Để hệ thống đưa ra các gợi ý chính xác và không bị chung chung, hãy xác định môn học bạn đang muốn nâng cao kết quả học tập.
        </p>
    </div>

    <div class="card">
        <form action="<?= url('assessment/quiz') ?>" method="GET">
            <div class="form-group">
                <label class="form-label" style="font-size: 1rem;">
                    <i class="fa-solid fa-book-bookmark" style="color: var(--primary);"></i> 1. Chọn môn học cần áp dụng phương pháp:
                </label>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-top: 8px;">
                    <?php foreach ($subjects as $idx => $s): ?>
                        <label style="border: 1px solid var(--border-glass); background: var(--bg-glass); border-radius: var(--radius-md); padding: 14px; display: flex; align-items: center; gap: 12px; cursor: pointer; transition: var(--transition);" class="subject-choice">
                            <input type="radio" name="mon_hoc_id" value="<?= $s['id'] ?>" <?= $idx === 0 ? 'checked' : '' ?> required>
                            <div>
                                <div style="font-weight: 600; color: #ffffff;"><?= e($s['ten_mon']) ?></div>
                                <div style="font-size: 0.78rem; color: var(--text-dim);"><?= e($s['mo_ta']) ?></div>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group" style="margin-top: 24px;">
                <label class="form-label" style="font-size: 1rem;">
                    <i class="fa-solid fa-bullseye" style="color: var(--secondary);"></i> 2. Mục tiêu học tập cụ thể của bạn đối với môn này:
                </label>
                <input type="text" name="muc_tieu" class="form-control" 
                       value="<?= e($user['muc_tieu_hoc_tap'] ?? 'Đạt điểm A/B+ và nắm chắc kiến thức cốt lõi để thi qua môn') ?>" 
                       placeholder="Ví dụ: Nắm vững cấu trúc giải thuật, ôn thi TOEIC 650+, đạt điểm A môn Giải tích..." required>
                <small style="color: var(--text-dim); display: block; margin-top: 6px;">
                    Mục tiêu rõ ràng giúp thuật toán và AI cố vấn thiết kế lộ trình thực tế nhất.
                </small>
            </div>

            <div style="margin-top: 32px;">
                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                    Tiếp tục: Bắt đầu bài đánh giá 18 câu hỏi <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </form>
    </div>
</div>
