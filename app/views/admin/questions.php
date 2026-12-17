<div>
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 2.2rem; margin-bottom: 6px;">Quản lý câu hỏi đánh giá</h1>
        <p style="color: var(--text-muted);">
            Thêm, chỉnh sửa và bật/tắt câu hỏi trong bài đánh giá hành vi học tập.
        </p>
    </div>

    <div class="card" style="margin-bottom: 24px;">
        <h3 style="font-size: 1.2rem; margin-bottom: 16px;">
            <i class="fa-solid fa-plus-circle" style="color: var(--primary);"></i> Thêm câu hỏi
        </h3>
        <form action="<?= url('admin/questions/save') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Nhóm hành vi</label>
                    <select name="nhom_hanh_vi_id" class="form-control" required>
                        <?php foreach ($groups as $group): ?>
                            <option value="<?= (int)$group['id'] ?>"><?= e($group['ten_nhom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Thứ tự hiển thị</label>
                    <input type="number" name="thu_tu" class="form-control" value="0">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Nội dung câu hỏi</label>
                <textarea name="noi_dung_cau_hoi" class="form-control" rows="2" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Thêm câu hỏi
            </button>
        </form>
    </div>

    <div class="card" style="padding: 0; overflow: hidden;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nhóm hành vi</th>
                    <th>Nội dung câu hỏi</th>
                    <th>Thứ tự</th>
                    <th>Trạng thái</th>
                    <th>Lưu thay đổi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($questions as $question): ?>
                    <tr>
                        <td>
                            <form id="question-form-<?= (int)$question['id'] ?>" action="<?= url('admin/questions/save') ?>" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$question['id'] ?>">
                            </form>
                            <select name="nhom_hanh_vi_id" class="form-control" form="question-form-<?= (int)$question['id'] ?>" required>
                                <?php foreach ($groups as $group): ?>
                                    <option value="<?= (int)$group['id'] ?>" <?= (int)$group['id'] === (int)$question['nhom_hanh_vi_id'] ? 'selected' : '' ?>>
                                        <?= e($group['ten_nhom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <textarea name="noi_dung_cau_hoi" class="form-control" rows="2" form="question-form-<?= (int)$question['id'] ?>" required><?= e($question['noi_dung_cau_hoi']) ?></textarea>
                        </td>
                        <td>
                            <input type="number" name="thu_tu" class="form-control" value="<?= (int)$question['thu_tu'] ?>" form="question-form-<?= (int)$question['id'] ?>">
                        </td>
                        <td>
                            <select name="trang_thai" class="form-control" form="question-form-<?= (int)$question['id'] ?>">
                                <option value="1" <?= (int)$question['trang_thai'] === 1 ? 'selected' : '' ?>>Hoạt động</option>
                                <option value="0" <?= (int)$question['trang_thai'] === 0 ? 'selected' : '' ?>>Đã ẩn</option>
                            </select>
                        </td>
                        <td>
                            <button type="submit" form="question-form-<?= (int)$question['id'] ?>" class="btn btn-outline btn-sm">
                                <i class="fa-solid fa-floppy-disk"></i> Lưu
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($questions)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--text-muted);">Chưa có câu hỏi nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
