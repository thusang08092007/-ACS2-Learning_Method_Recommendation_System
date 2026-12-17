<div class="container" style="padding: 60px 0 80px; max-width: 480px;">
    <div class="card">
        <div style="text-align: center; margin-bottom: 24px;">
            <div class="brand-icon" style="margin: 0 auto 16px; width: 48px; height: 48px; font-size: 1.4rem;">
                <i class="fa-solid fa-key"></i>
            </div>
            <h1 style="font-size: 1.8rem; margin-bottom: 6px;">Đặt lại mật khẩu</h1>
        </div>

        <?php if (!$isValidToken): ?>
            <p class="alert alert-danger">Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.</p>
            <a href="<?= url('forgot-password') ?>" class="btn btn-primary" style="width: 100%; text-align: center;">
                Yêu cầu liên kết mới
            </a>
        <?php else: ?>
            <form action="<?= url('reset-password') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">

                <div class="form-group">
                    <label class="form-label">Mật khẩu mới</label>
                    <input type="password" name="password" class="form-control" minlength="6" required autofocus>
                </div>
                <div class="form-group">
                    <label class="form-label">Xác nhận mật khẩu mới</label>
                    <input type="password" name="password_confirm" class="form-control" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">
                    Lưu mật khẩu mới
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>
