<div>
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 2.2rem; margin-bottom: 6px;">Quản lý danh sách từ ngữ tục</h1>
        <p style="color: var(--text-muted);">
            Cấu hình các từ hoặc cụm từ nhạy cảm để hệ thống tự động nhận diện và ẩn bình luận mà không cần sửa mã nguồn (FR-A10, NFR-32)
        </p>
    </div>

    <div class="grid-3">
        <!-- Form thêm từ ngữ tục mới -->
        <div class="card" style="grid-column: span 1; height: fit-content;">
            <h3 style="font-size: 1.2rem; margin-bottom: 16px;">
                <i class="fa-solid fa-plus-circle" style="color: var(--primary);"></i> Thêm từ ngữ cần lọc
            </h3>

            <form action="<?= url('admin/profanity/save') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label">Từ hoặc cụm từ nhạy cảm</label>
                    <input type="text" name="tu_ngu" class="form-control" placeholder="Ví dụ: từ cấm..." required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fa-solid fa-plus"></i> Thêm vào danh sách lọc
                </button>
            </form>
        </div>

        <!-- Bảng danh sách từ ngữ -->
        <div class="card" style="grid-column: span 2; padding: 0; overflow: hidden;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Từ / Cụm từ cấm</th>
                        <th>Trạng thái</th>
                        <th>Ngày thêm</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($words as $idx => $w): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><strong style="color: #f87171; font-family: monospace; font-size: 1rem;"><?= e($w['tu_ngu']) ?></strong></td>
                            <td>
                                <span class="badge <?= $w['trang_thai'] ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $w['trang_thai'] ? 'Đang kích hoạt' : 'Đã tắt' ?>
                                </span>
                            </td>
                            <td style="color: var(--text-muted); font-size: 0.85rem;">
                                <?= date('d/m/Y', strtotime($w['ngay_tao'])) ?>
                            </td>
                            <td>
                                <form action="<?= url('admin/profanity/delete') ?>" method="POST" style="display:inline;" onsubmit="return confirm('Xóa từ này khỏi danh sách lọc?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $w['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm" style="color: #f87171; border-color: rgba(239,68,68,0.3);">
                                        <i class="fa-solid fa-trash"></i> Xóa
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
