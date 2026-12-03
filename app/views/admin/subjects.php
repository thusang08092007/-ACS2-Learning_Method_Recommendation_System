<div>
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 2.2rem; margin-bottom: 6px;">Quản lý danh mục môn học</h1>
        <p style="color: var(--text-muted);">
            Thêm mới và cập nhật các môn học trong hệ thống đề xuất (FR-A03, NFR-35)
        </p>
    </div>

    <div class="grid-3">
        <!-- Form thêm môn học -->
        <div class="card" style="grid-column: span 1; height: fit-content;">
            <h3 style="font-size: 1.2rem; margin-bottom: 16px;">
                <i class="fa-solid fa-plus-circle" style="color: var(--primary);"></i> Thêm môn học mới
            </h3>

            <form action="<?= url('admin/subjects/save') ?>" method="POST">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label">Mã môn học</label>
                    <input type="text" name="ma_mon" class="form-control" placeholder="Ví dụ: TRIET_HOC" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Tên môn học</label>
                    <input type="text" name="ten_mon" class="form-control" placeholder="Ví dụ: Triết học Mác - Lênin" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Mô tả đặc điểm</label>
                    <textarea name="mo_ta" class="form-control" rows="2" placeholder="Đặc thù kiến thức..."></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Icon FontAwesome</label>
                        <input type="text" name="icon" class="form-control" value="book">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Thứ tự ưu tiên</label>
                        <input type="number" name="thu_tu" class="form-control" value="0">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fa-solid fa-floppy-disk"></i> Lưu môn học
                </button>
            </form>
        </div>

        <!-- Bảng danh sách môn học -->
        <div class="card" style="grid-column: span 2; padding: 0; overflow: hidden;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Icon</th>
                        <th>Mã môn</th>
                        <th>Tên môn học</th>
                        <th>Mô tả</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subjects as $s): ?>
                        <tr>
                            <td>
                                <i class="fa-solid fa-<?= e($s['icon'] ?: 'book') ?>" style="font-size: 1.2rem; color: #38bdf8;"></i>
                            </td>
                            <td><code><?= e($s['ma_mon']) ?></code></td>
                            <td><strong><?= e($s['ten_mon']) ?></strong></td>
                            <td style="color: var(--text-muted); font-size: 0.88rem; max-width: 250px;">
                                <?= e($s['mo_ta']) ?>
                            </td>
                            <td>
                                <span class="badge <?= $s['trang_thai'] ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $s['trang_thai'] ? 'Hiển thị' : 'Ẩn' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
