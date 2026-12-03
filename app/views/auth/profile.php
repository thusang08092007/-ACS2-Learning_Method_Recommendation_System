<div class="container" style="padding: 40px 0 80px; max-width: 860px;">
    <h1 style="font-size: 2.2rem; margin-bottom: 24px;">Hồ sơ cá nhân & Thiết lập</h1>

    <div class="grid-2">
        <!-- Thông tin cá nhân & Mục tiêu học tập -->
        <div class="card">
            <h3 style="font-size: 1.25rem; margin-bottom: 20px;">
                <i class="fa-solid fa-id-card" style="color: var(--primary);"></i> Thông tin học tập
            </h3>

            <form action="<?= url('profile') ?>" method="POST">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label">Họ và tên</label>
                    <input type="text" name="ho_ten" class="form-control" value="<?= e($user['ho_ten']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Email (Không thể thay đổi)</label>
                    <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled style="opacity: 0.6;">
                </div>

                <div class="form-group">
                    <label class="form-label">Môn học quan tâm trọng tâm</label>
                    <input type="text" name="mon_hoc_quan_tam" class="form-control" value="<?= e($user['mon_hoc_quan_tam'] ?? '') ?>" placeholder="Ví dụ: Công nghệ thông tin, Toán cao cấp...">
                </div>

                <div class="form-group">
                    <label class="form-label">Mục tiêu học tập cá nhân</label>
                    <textarea name="muc_tieu_hoc_tap" class="form-control" rows="3" placeholder="Mục tiêu cụ thể của bạn trong kỳ học này..."><?= e($user['muc_tieu_hoc_tap'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fa-solid fa-floppy-disk"></i> Lưu thay đổi hồ sơ
                </button>
            </form>
        </div>

        <!-- Đổi mật khẩu -->
        <div class="card">
            <h3 style="font-size: 1.25rem; margin-bottom: 20px;">
                <i class="fa-solid fa-lock" style="color: var(--secondary);"></i> Đổi mật khẩu
            </h3>

            <form action="<?= url('profile/change-password') ?>" method="POST">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label">Mật khẩu hiện tại</label>
                    <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Mật khẩu mới</label>
                    <input type="password" name="new_password" class="form-control" placeholder="••••••••" minlength="6" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Xác nhận mật khẩu mới</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" minlength="6" required>
                </div>

                <button type="submit" class="btn btn-outline" style="width: 100%;">
                    <i class="fa-solid fa-key"></i> Cập nhật mật khẩu mới
                </button>
            </form>
        </div>
    </div>

    <!-- Danger Zone: Xóa tài khoản vĩnh viễn (FR-H03, NFR-14) -->
    <div class="card" style="margin-top: 30px; border-color: rgba(239, 68, 68, 0.35); background: rgba(239, 68, 68, 0.04);">
        <h3 style="color: #f87171; font-size: 1.25rem; margin-bottom: 10px;">
            <i class="fa-solid fa-triangle-exclamation"></i> Khu vực nhạy cảm: Xóa tài khoản vĩnh viễn
        </h3>
        <p style="color: var(--text-muted); font-size: 0.9rem; line-height: 1.5; margin-bottom: 16px;">
            Hành động này sẽ xóa vĩnh viễn tài khoản của bạn cùng toàn bộ dữ liệu lịch sử khảo sát, kế hoạch học tập, phiên học và phản hồi. Dữ liệu sau khi xóa sẽ không thể khôi phục lại.
        </p>

        <form action="<?= url('profile/delete-account') ?>" method="POST" onsubmit="return confirm('Bạn có chắc chắn 100% muốn xóa vĩnh viễn tài khoản và toàn bộ dữ liệu của mình không?');">
            <?= csrf_field() ?>
            <div style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
                <div style="flex-grow: 1;">
                    <input type="text" name="confirm_delete" class="form-control" placeholder="Nhập chính xác: XOA TAI KHOAN để xác nhận" required>
                </div>
                <button type="submit" class="btn btn-danger">
                    <i class="fa-solid fa-trash-can"></i> Xóa tài khoản & Dữ liệu
                </button>
            </div>
        </form>
    </div>
</div>
