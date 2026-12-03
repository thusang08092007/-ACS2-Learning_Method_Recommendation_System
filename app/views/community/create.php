<div class="container" style="padding: 40px 0 80px; max-width: 800px;">
    <div style="margin-bottom: 24px;">
        <a href="<?= url('community') ?>" style="color: var(--text-muted); font-size: 0.9rem;">
            <i class="fa-solid fa-arrow-left"></i> Quay lại cộng đồng
        </a>
    </div>

    <div class="card">
        <h1 style="font-size: 2rem; margin-bottom: 8px;">Đăng bài chia sẻ kinh nghiệm</h1>
        <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 28px;">
            Hãy chia sẻ cách bạn đã áp dụng phương pháp học tập, những khó khăn ban đầu và kinh nghiệm bứt phá điểm số để giúp ích cho cộng đồng.
        </p>

        <form action="<?= url('community/create') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Tiêu đề bài viết</label>
                <input type="text" name="tieu_de" class="form-control" placeholder="Ví dụ: Cách mình áp dụng Kỹ thuật Feynman để hiểu sâu môn Cấu trúc dữ liệu..." required>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Phương pháp học tập trọng tâm</label>
                    <select name="phuong_phap_id" class="form-control" required>
                        <option value="">-- Chọn phương pháp --</option>
                        <?php foreach ($methods as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= e($m['ten_phuong_phap']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Thẻ môn học liên quan</label>
                    <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 4px;">
                        <?php foreach ($subjects as $s): ?>
                            <label style="background: var(--bg-glass); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); padding: 6px 12px; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; gap: 6px;">
                                <input type="checkbox" name="mon_hoc_ids[]" value="<?= $s['id'] ?>">
                                <span><?= e($s['ten_mon']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Nội dung chia sẻ chi tiết</label>
                <textarea name="noi_dung" class="form-control" rows="10" placeholder="Viết kinh nghiệm, lịch học, bí quyết và kết quả đạt được của bạn..." required></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 14px; margin-top: 24px;">
                <a href="<?= url('community') ?>" class="btn btn-outline">Hủy bỏ</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-paper-plane"></i> Đăng bài chia sẻ ngay
                </button>
            </div>
        </form>
    </div>
</div>
