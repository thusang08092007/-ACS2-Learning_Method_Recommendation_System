<div class="container" style="padding: 60px 0 80px; max-width: 480px;">
    <div class="card">
        <div style="text-align: center; margin-bottom: 28px;">
            <div class="brand-icon" style="margin: 0 auto 16px; width: 48px; height: 48px; font-size: 1.4rem;">
                <i class="fa-solid fa-right-to-bracket"></i>
            </div>
            <h1 style="font-size: 1.8rem; margin-bottom: 6px;">Đăng nhập tài khoản</h1>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Tiếp tục hành trình tối ưu hóa phương pháp học tập của bạn</p>
        </div>

        <form action="<?= url('login') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Địa chỉ Email</label>
                <input type="email" name="email" class="form-control" placeholder="vidu@student.edu.vn" required autofocus>
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <label class="form-label" style="margin-bottom: 0;">Mật khẩu</label>
                    <a href="<?= url('forgot-password') ?>" style="font-size: 0.82rem;">Quên mật khẩu?</a>
                </div>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; margin-top: 10px;">
                <i class="fa-solid fa-arrow-right-to-bracket"></i> Đăng nhập ngay
            </button>
        </form>

        <div style="text-align: center; margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border-glass); font-size: 0.9rem; color: var(--text-muted);">
            Chưa có tài khoản? <a href="<?= url('register') ?>" style="font-weight: 600;">Đăng ký miễn phí</a>
        </div>

        <!-- Tài khoản mẫu để kiểm thử nhanh -->
        <div style="margin-top: 20px; background: rgba(255, 255, 255, 0.02); border: 1px dashed var(--border-glass); border-radius: var(--radius-md); padding: 12px; font-size: 0.82rem; color: var(--text-dim);">
            <div style="font-weight: 700; color: #a5b4fc; margin-bottom: 4px;"><i class="fa-solid fa-key"></i> Tài khoản mẫu kiểm thử:</div>
            <div>• Người học: <code>nguoihoc@student.edu.vn</code> | Pass: <code>Student@123456</code></div>
            <div>• Quản trị: <code>admin@system.edu.vn</code> | Pass: <code>Admin@123456</code></div>
        </div>
    </div>
</div>
