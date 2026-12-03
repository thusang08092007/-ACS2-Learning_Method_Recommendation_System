<div class="container" style="padding: 40px 0 80px; max-width: 900px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h1 style="font-size: 2.2rem; margin-bottom: 6px;">Lịch sử đánh giá hành vi</h1>
            <p style="color: var(--text-muted);">Theo dõi sự thay đổi thói quen và các đề xuất phương pháp đã nhận</p>
        </div>
        <a href="<?= url('assessment') ?>" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Làm bài khảo sát mới
        </a>
    </div>

    <?php if (empty($history)): ?>
        <div class="card" style="text-align: center; padding: 50px 20px;">
            <i class="fa-solid fa-clipboard-list" style="font-size: 3rem; color: var(--text-dim); margin-bottom: 16px;"></i>
            <h3 style="margin-bottom: 10px;">Chưa có lịch sử đánh giá</h3>
            <p style="color: var(--text-muted); margin-bottom: 24px;">Bạn chưa thực hiện bài khảo sát hành vi học tập nào.</p>
            <a href="<?= url('assessment') ?>" class="btn btn-primary">Bắt đầu ngay</a>
        </div>
    <?php else: ?>
        <div class="card" style="padding: 0; overflow: hidden;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Môn học</th>
                        <th>Mục tiêu học tập</th>
                        <th>Phương pháp #1</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td style="color: var(--text-muted);">
                                <?= date('d/m/Y H:i', strtotime($h['thoi_diem_nop'])) ?>
                            </td>
                            <td>
                                <strong><?= e($h['ten_mon']) ?></strong>
                            </td>
                            <td style="color: var(--text-muted); max-width: 250px;">
                                <?= e(mb_substr($h['muc_tieu_hoc_tap'], 0, 60)) ?>...
                            </td>
                            <td>
                                <span class="badge badge-primary"><?= e($h['phuong_phap_top1'] ?? 'Đã đề xuất') ?></span>
                            </td>
                            <td>
                                <a href="<?= url("assessment/result?id={$h['id']}") ?>" class="btn btn-outline btn-sm">
                                    Xem kết quả <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
