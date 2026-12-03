<div>
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <div>
            <h1 style="font-size: 2.2rem; margin-bottom: 6px;">Quản lý phương pháp học tập</h1>
            <p style="color: var(--text-muted);">Thêm mới hoặc hiệu chỉnh các phương pháp học tập trong hệ thống (FR-A02, NFR-35)</p>
        </div>
    </div>

    <!-- Form thêm / sửa phương pháp -->
    <details class="card" style="margin-bottom: 30px;">
        <summary style="cursor: pointer; font-size: 1.15rem; font-weight: 700; color: #a5b4fc;">
            <i class="fa-solid fa-plus-circle"></i> Thêm phương pháp học tập mới
        </summary>

        <form action="<?= url('admin/methods/save') ?>" method="POST" style="margin-top: 20px;">
            <?= csrf_field() ?>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Mã phương pháp (viết hoa, không dấu)</label>
                    <input type="text" name="ma_phuong_phap" class="form-control" placeholder="Ví dụ: BLURTING" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tên phương pháp</label>
                    <input type="text" name="ten_phuong_phap" class="form-control" placeholder="Ví dụ: Phương pháp Blurting" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Mô tả ngắn gọn</label>
                <input type="text" name="mo_ta_ngan" class="form-control" placeholder="Tóm tắt 1-2 câu về phương pháp..." required>
            </div>

            <div class="form-group">
                <label class="form-label">Mô tả chi tiết nguyên lý</label>
                <textarea name="mo_ta_chi_tiet" class="form-control" rows="3" required></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Đặc điểm cốt lõi</label>
                <input type="text" name="dac_diem" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Hướng dẫn từng bước thực hiện (cách áp dụng)</label>
                <textarea name="cach_ap_dung" class="form-control" rows="4" required></textarea>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Ưu điểm nổi bật</label>
                    <textarea name="uu_diem" class="form-control" rows="2" required></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Mặt hạn chế cần lưu ý</label>
                    <textarea name="han_che" class="form-control" rows="2" required></textarea>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Icon FontAwesome</label>
                    <input type="text" name="icon" class="form-control" value="lightbulb">
                </div>
                <div class="form-group">
                    <label class="form-label">Trạng thái</label>
                    <select name="trang_thai" class="form-control">
                        <option value="1">1: Hoạt động</option>
                        <option value="0">0: Tạm ẩn</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Lưu phương pháp
            </button>
        </form>
    </details>

    <!-- Bảng danh sách phương pháp hiện có -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Icon</th>
                    <th>Mã</th>
                    <th>Tên phương pháp</th>
                    <th>Mô tả ngắn</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($methods as $m): ?>
                    <tr>
                        <td>
                            <i class="fa-solid fa-<?= e($m['icon'] ?: 'lightbulb') ?>" style="font-size: 1.2rem; color: #a5b4fc;"></i>
                        </td>
                        <td><code><?= e($m['ma_phuong_phap']) ?></code></td>
                        <td><strong><?= e($m['ten_phuong_phap']) ?></strong></td>
                        <td style="color: var(--text-muted); font-size: 0.88rem; max-width: 320px;">
                            <?= e($m['mo_ta_ngan']) ?>
                        </td>
                        <td>
                            <span class="badge <?= $m['trang_thai'] ? 'badge-success' : 'badge-danger' ?>">
                                <?= $m['trang_thai'] ? 'Hoạt động' : 'Tạm ẩn' ?>
                            </span>
                        </td>
                        <td>
                            <form action="<?= url('admin/methods/delete') ?>" method="POST" style="display:inline;" onsubmit="return confirm('Bạn có chắc chắn muốn xóa phương pháp này?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm" style="color: #f87171; border-color: rgba(239,68,68,0.3);">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
