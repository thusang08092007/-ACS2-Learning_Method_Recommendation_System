<div>
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 2.2rem; margin-bottom: 6px;">Kiểm duyệt nội dung cộng đồng</h1>
        <p style="color: var(--text-muted);">
            Danh sách bình luận bị bộ lọc tự động phát hiện từ ngữ thô tục hoặc bị ẩn bởi Quản trị viên (FR-A07, UC-30)
        </p>
    </div>

    <?php if (empty($hiddenComments)): ?>
        <div class="card" style="text-align: center; padding: 50px 20px;">
            <i class="fa-solid fa-circle-check" style="font-size: 3rem; color: var(--success); margin-bottom: 16px;"></i>
            <h3 style="margin-bottom: 8px;">Không có nội dung vi phạm</h3>
            <p style="color: var(--text-muted);">Tất cả các bình luận cộng đồng hiện tại đều hợp lệ và văn minh!</p>
        </div>
    <?php else: ?>
        <div class="card" style="padding: 0; overflow: hidden;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Người bình luận</th>
                        <th>Bài viết liên quan</th>
                        <th>Nội dung bị ẩn</th>
                        <th>Lý do hệ thống ẩn</th>
                        <th>Thao tác kiểm duyệt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($hiddenComments as $hc): ?>
                        <tr>
                            <td style="color: var(--text-muted); font-size: 0.85rem;">
                                <?= date('d/m/Y H:i', strtotime($hc['ngay_tao'])) ?>
                            </td>
                            <td>
                                <strong><?= e($hc['ho_ten']) ?></strong>
                                <div style="font-size: 0.78rem; color: var(--text-dim);"><?= e($hc['email']) ?></div>
                            </td>
                            <td style="max-width: 200px; font-size: 0.88rem;">
                                <?= e($hc['tieu_de_bai_viet']) ?>
                            </td>
                            <td style="color: #fca5a5; max-width: 250px; font-size: 0.9rem;">
                                <?= e($hc['noi_dung']) ?>
                            </td>
                            <td>
                                <span class="badge badge-danger"><?= e($hc['ly_do_an'] ?? 'Chứa từ ngữ tục') ?></span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <!-- Khôi phục nếu bộ lọc lọc nhầm (FR-A07) -->
                                    <form action="<?= url('admin/moderation/action') ?>" method="POST" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="comment_id" value="<?= $hc['id'] ?>">
                                        <input type="hidden" name="action" value="restore">
                                        <button type="submit" class="btn btn-outline btn-sm" title="Khôi phục nếu lọc nhầm" style="color: #34d399; border-color: rgba(16,185,129,0.3);">
                                            <i class="fa-solid fa-rotate-left"></i> Khôi phục
                                        </button>
                                    </form>

                                    <!-- Xóa vĩnh viễn -->
                                    <form action="<?= url('admin/moderation/action') ?>" method="POST" style="display:inline;" onsubmit="return confirm('Bạn có chắc chắn muốn xóa vĩnh viễn bình luận vi phạm này?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="comment_id" value="<?= $hc['id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Xóa vĩnh viễn">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
