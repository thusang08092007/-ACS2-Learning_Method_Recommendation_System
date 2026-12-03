<div class="container" style="padding: 40px 0 80px; max-width: 960px;">
    <div style="margin-bottom: 24px;">
        <a href="<?= url('methods') ?>" style="color: var(--text-muted); font-size: 0.9rem;">
            <i class="fa-solid fa-arrow-left"></i> Quay lại danh mục phương pháp
        </a>
    </div>

    <div class="card" style="margin-bottom: 30px;">
        <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 24px; flex-wrap: wrap;">
            <div class="method-icon" style="width: 64px; height: 64px; font-size: 1.8rem; margin-bottom: 0;">
                <i class="fa-solid fa-<?= e($method['icon'] ?: 'lightbulb') ?>"></i>
            </div>
            <div>
                <span class="badge badge-primary"><?= e($method['ma_phuong_phap']) ?></span>
                <h1 style="font-size: 2.2rem; margin-top: 6px;"><?= e($method['ten_phuong_phap']) ?></h1>
            </div>
        </div>

        <p style="font-size: 1.15rem; color: #a5b4fc; margin-bottom: 24px; font-weight: 500; line-height: 1.6;">
            <?= e($method['mo_ta_ngan']) ?>
        </p>

        <div style="border-top: 1px solid var(--border-glass); padding-top: 20px; margin-bottom: 24px;">
            <h3 style="font-size: 1.25rem; margin-bottom: 12px;"><i class="fa-solid fa-book-open" style="color: var(--primary);"></i> Nguyên lý hoạt động</h3>
            <p style="color: var(--text-muted); white-space: pre-line; line-height: 1.7;"><?= e($method['mo_ta_chi_tiet']) ?></p>
        </div>

        <div style="border-top: 1px solid var(--border-glass); padding-top: 20px; margin-bottom: 24px;">
            <h3 style="font-size: 1.25rem; margin-bottom: 12px;"><i class="fa-solid fa-list-ol" style="color: var(--secondary);"></i> Hướng dẫn các bước áp dụng</h3>
            <div style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--border-glass); border-radius: var(--radius-md); padding: 20px; color: #e2e8f0; white-space: pre-line; line-height: 1.8;">
<?= e($method['cach_ap_dung']) ?>
            </div>
        </div>

        <div class="grid-2" style="margin-bottom: 28px;">
            <div style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: var(--radius-md); padding: 20px;">
                <h4 style="color: #34d399; margin-bottom: 10px;"><i class="fa-solid fa-circle-check"></i> Ưu điểm vượt trội</h4>
                <p style="color: var(--text-muted); font-size: 0.92rem; white-space: pre-line; line-height: 1.6;"><?= e($method['uu_diem']) ?></p>
            </div>

            <div style="background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.2); border-radius: var(--radius-md); padding: 20px;">
                <h4 style="color: #f87171; margin-bottom: 10px;"><i class="fa-solid fa-triangle-exclamation"></i> Mặt hạn chế cần lưu ý</h4>
                <p style="color: var(--text-muted); font-size: 0.92rem; white-space: pre-line; line-height: 1.6;"><?= e($method['han_che']) ?></p>
            </div>
        </div>

        <!-- Môn học phù hợp -->
        <?php if (!empty($compatibleSubjects)): ?>
            <div style="border-top: 1px solid var(--border-glass); padding-top: 20px; margin-bottom: 28px;">
                <h3 style="font-size: 1.25rem; margin-bottom: 14px;"><i class="fa-solid fa-graduation-cap" style="color: var(--accent);"></i> Môn học có độ tương thích cao</h3>
                <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                    <?php foreach ($compatibleSubjects as $cs): ?>
                        <div style="background: var(--bg-glass); border: 1px solid var(--border-glass); border-radius: var(--radius-md); padding: 10px 18px; display: flex; align-items: center; gap: 10px;">
                            <i class="fa-solid fa-<?= e($cs['icon'] ?: 'book') ?>" style="color: var(--accent);"></i>
                            <span><?= e($cs['ten_mon']) ?></span>
                            <span class="badge badge-success"><?= (int)$cs['muc_do_phu_hop'] ?>% tương thích</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div style="display: flex; gap: 14px; justify-content: flex-end;">
            <a href="<?= url("assessment?method_id={$method['id']}") ?>" class="btn btn-outline">
                <i class="fa-solid fa-clipboard-check"></i> Kiểm tra mức độ phù hợp của bạn
            </a>
            <a href="<?= url("plan?method_id={$method['id']}") ?>" class="btn btn-primary">
                <i class="fa-solid fa-calendar-plus"></i> Đưa vào kế hoạch học tập
            </a>
        </div>
    </div>
</div>
