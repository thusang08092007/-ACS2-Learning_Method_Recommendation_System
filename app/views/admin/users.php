<div>
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 2.2rem; margin-bottom: 6px;">Quản lý tài khoản người dùng</h1>
        <p style="color: var(--text-muted);">
            Xem danh sách người học, trạng thái hoạt động và quản lý khóa/mở khóa tài khoản (FR-A06)
        </p>
    </div>

    <div class="card" style="padding: 0; overflow: hidden;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Họ và tên</th>
                    <th>Email</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>Lượt khảo sát</th>
                    <th>Phiên học</th>
                    <th>Ngày đăng ký</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><strong><?= e($u['ho_ten']) ?></strong></td>
                        <td style="color: var(--text-muted);"><?= e($u['email']) ?></td>
                        <td>
                            <span class="badge <?= $u['vai_tro'] === 'quan_tri_vien' ? 'badge-warning' : 'badge-primary' ?>">
                                <?= $u['vai_tro'] === 'quan_tri_vien' ? 'Quản trị viên' : 'Người học' ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= $u['trang_thai'] === 'hoat_dong' ? 'badge-success' : 'badge-danger' ?>">
                                <?= $u['trang_thai'] === 'hoat_dong' ? 'Hoạt động' : 'Bị khóa' ?>
                            </span>
                        </td>
                        <td><?= (int)$u['so_lan_danh_gia'] ?></td>
                        <td><?= (int)$u['so_phien_hoc'] ?></td>
                        <td style="color: var(--text-muted); font-size: 0.85rem;">
                            <?= date('d/m/Y', strtotime($u['ngay_tao'])) ?>
                        </td>
                        <td>
                            <?php if ($u['id'] != ($_SESSION['user']['id'] ?? 0)): ?>
                                <form action="<?= url('admin/users/toggle') ?>" method="POST" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <?php if ($u['trang_thai'] === 'hoat_dong'): ?>
                                        <button type="submit" class="btn btn-outline btn-sm" style="color: #f87171; border-color: rgba(239,68,68,0.3);">
                                            <i class="fa-solid fa-lock"></i> Khóa
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-outline btn-sm" style="color: #34d399; border-color: rgba(16,185,129,0.3);">
                                            <i class="fa-solid fa-lock-open"></i> Mở khóa
                                        </button>
                                    <?php endif; ?>
                                </form>
                            <?php else: ?>
                                <small style="color: var(--text-dim);">(Tài khoản hiện tại)</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
