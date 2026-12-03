<div class="container" style="padding: 50px 0 80px;">
    <div style="text-align: center; margin-bottom: 50px;">
        <div class="hero-badge"><i class="fa-solid fa-book-bookmark"></i> Kho tàng phương pháp học tập</div>
        <h1 style="font-size: 2.8rem; margin-bottom: 16px;">8 Phương pháp học tập khoa học đỉnh cao</h1>
        <p style="color: var(--text-muted); max-width: 700px; margin: 0 auto;">
            Mỗi phương pháp được thiết kế tối ưu cho từng loại hình tư duy, dạng kiến thức và nhóm thói quen hành vi khác nhau.
        </p>
    </div>

    <div class="grid-3">
        <?php foreach ($methods as $m): ?>
            <div class="method-card">
                <div>
                    <div class="method-icon">
                        <i class="fa-solid fa-<?= e($m['icon'] ?: 'lightbulb') ?>"></i>
                    </div>
                    <h3 class="method-title"><?= e($m['ten_phuong_phap']) ?></h3>
                    <p class="method-desc"><?= e($m['mo_ta_ngan']) ?></p>

                    <div style="margin-bottom: 15px;">
                        <div style="font-size: 0.82rem; font-weight: 700; color: #a5b4fc; text-transform: uppercase; margin-bottom: 4px;">Đặc điểm nổi bật:</div>
                        <p style="font-size: 0.88rem; color: var(--text-muted);"><?= e(mb_substr($m['dac_diem'], 0, 110)) ?>...</p>
                    </div>
                </div>

                <div>
                    <a href="<?= url("methods/detail?code={$m['ma_phuong_phap']}") ?>" class="btn btn-outline" style="width: 100%;">
                        Khám phá chi tiết <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
