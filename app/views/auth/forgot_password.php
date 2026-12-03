<div class="container" style="padding: 60px 0 80px; max-width: 480px;">
    <div class="card">
        <div style="text-align: center; margin-bottom: 24px;">
            <div class="brand-icon" style="margin: 0 auto 16px; width: 48px; height: 48px; font-size: 1.4rem;">
                <i class="fa-solid fa-key"></i>
            </div>
            <h1 style="font-size: 1.8rem; margin-bottom: 6px;">Khôi phục mật khẩu</h1>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Nhập email đăng ký tài khoản của bạn để nhận liên kết đặt lại mật khẩu</p>
        </div>

        <form action="<?= url('forgot-password') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Địa chỉ Email của bạn</label>
                <input type="email" name="email" class="form-control" placeholder="vidu@student.edu.vn" required autofocus>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">
                <i class="fa-solid fa-paper-plane"></i> Gửi liên kết khôi phục
            </button>
        </form>

        <div style="text-align: center; margin-top: 24px; padding-top: 18px; border-top: 1px solid var(--border-glass); font-size: 0.9rem;">
            <a href="<?= url('login') ?>" style="color: var(--text-muted);"><i class="fa-solid fa-arrow-left"></i> Quay lại trang Đăng nhập</a>
        </div>
    </div>
</div>
