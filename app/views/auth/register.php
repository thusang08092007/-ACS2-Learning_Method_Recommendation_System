<div class="container" style="padding: 50px 0 80px; max-width: 520px;">
    <div class="card">
        <div style="text-align: center; margin-bottom: 24px;">
            <div class="brand-icon" style="margin: 0 auto 16px; width: 48px; height: 48px; font-size: 1.4rem;">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <h1 style="font-size: 1.8rem; margin-bottom: 6px;">Đăng ký tài khoản mới</h1>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Khám phá lộ trình học tập cá nhân hóa phù hợp nhất với bản thân</p>
        </div>

        <form action="<?= url('register') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Họ và tên của bạn</label>
                <input type="text" name="ho_ten" class="form-control" placeholder="Nguyễn Văn A" required>
            </div>

            <div class="form-group">
                <label class="form-label">Địa chỉ Email</label>
                <input type="email" name="email" class="form-control" placeholder="nguyenvana@student.edu.vn" required>
            </div>

            <div class="form-group">
                <label class="form-label">Mật khẩu (Tối thiểu 6 ký tự)</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" minlength="6" required>
            </div>

            <div class="form-group">
                <label class="form-label">Xác nhận lại mật khẩu</label>
                <input type="password" name="password_confirm" class="form-control" placeholder="••••••••" minlength="6" required>
            </div>

            <!-- Thông báo thu thập dữ liệu minh bạch (NFR-14, FR-K03) -->
            <div style="background: rgba(99, 102, 241, 0.08); border: 1px solid rgba(99, 102, 241, 0.25); border-radius: var(--radius-md); padding: 14px; margin-bottom: 20px;">
                <div style="font-size: 0.82rem; font-weight: 700; color: #a5b4fc; margin-bottom: 6px;">
                    <i class="fa-solid fa-shield-halved"></i> Thông báo thu thập & Bảo mật dữ liệu (NFR-14)
                </div>
                <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 8px;">
                    Hệ thống chỉ thu thập dữ liệu trả lời khảo sát hành vi học tập, thời lượng phiên học và phản hồi để phục vụ mục đích tính toán điểm số đề xuất và phân tích hiệu suất học tập của riêng bạn. Toàn bộ dữ liệu gửi sang dịch vụ AI ngoài đều được khử định danh (không gửi tên hay email). Bạn có toàn quyền xóa tài khoản và mọi dữ liệu liên quan bất cứ lúc nào.
                </p>
                <label style="display: flex; align-items: flex-start; gap: 8px; font-size: 0.82rem; cursor: pointer; color: #e2e8f0;">
                    <input type="checkbox" name="dong_y_thu_thap" value="1" required style="margin-top: 3px;">
                    <span>Tôi đã đọc, hiểu rõ và đồng ý với điều khoản thu thập dữ liệu phục vụ gợi ý học tập.</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">
                <i class="fa-solid fa-user-check"></i> Hoàn tất đăng ký
            </button>
        </form>

        <div style="text-align: center; margin-top: 20px; padding-top: 18px; border-top: 1px solid var(--border-glass); font-size: 0.9rem; color: var(--text-muted);">
            Đã có tài khoản? <a href="<?= url('login') ?>" style="font-weight: 600;">Đăng nhập ngay</a>
        </div>
    </div>
</div>
