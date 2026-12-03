<?php $currentUser = $_SESSION['user'] ?? null; ?>
<div class="container" style="padding: 40px 0 80px; max-width: 900px;">
    <div style="margin-bottom: 24px;">
        <a href="<?= url('community') ?>" style="color: var(--text-muted); font-size: 0.9rem;">
            <i class="fa-solid fa-arrow-left"></i> Quay lại danh sách bài viết
        </a>
    </div>

    <!-- Bài viết chi tiết -->
    <article class="card" style="margin-bottom: 36px;">
        <div style="display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap;">
            <span class="badge badge-primary">
                <i class="fa-solid fa-<?= e($post['method_icon'] ?: 'lightbulb') ?>"></i> <?= e($post['ten_phuong_phap']) ?>
            </span>
            <?php foreach ($post['mon_hoc'] as $mh): ?>
                <span class="badge badge-success"><?= e($mh['ten_mon']) ?></span>
            <?php endforeach; ?>
        </div>

        <h1 style="font-size: 2.2rem; margin-bottom: 16px; line-height: 1.3;"><?= e($post['tieu_de']) ?></h1>

        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-glass); padding-bottom: 16px; margin-bottom: 24px; font-size: 0.88rem; color: var(--text-dim); flex-wrap: wrap; gap: 10px;">
            <div>
                <i class="fa-solid fa-circle-user" style="color: #a5b4fc;"></i> Đăng bởi: <strong style="color: #fff;"><?= e($post['tac_gia']) ?></strong>
                <span style="margin: 0 8px;">•</span>
                <?= date('d/m/Y H:i', strtotime($post['ngay_tao'])) ?>
            </div>
            <div>
                <span style="margin-right: 12px;"><i class="fa-solid fa-eye"></i> <?= (int)$post['luot_xem'] ?> lượt xem</span>
                <?php if ($currentUser && ($currentUser['id'] == $post['nguoi_dung_id'] || $currentUser['vai_tro'] === 'quan_tri_vien')): ?>
                    <form action="<?= url('community/delete-post') ?>" method="POST" style="display: inline;" onsubmit="return confirm('Bạn có chắc chắn muốn xóa bài viết này không?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                        <button type="submit" style="background: none; border: none; color: #f87171; cursor: pointer; font-size: 0.88rem;">
                            <i class="fa-solid fa-trash-can"></i> Xóa bài
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div style="color: #e2e8f0; font-size: 1.05rem; line-height: 1.8; white-space: pre-line;">
<?= e($post['noi_dung']) ?>
        </div>
    </article>

    <!-- Khu vực Bình luận & Bộ lọc tự động (FR-H20, FR-H21) -->
    <section class="card">
        <h3 style="font-size: 1.35rem; margin-bottom: 20px;">
            <i class="fa-solid fa-comments" style="color: var(--primary);"></i> Thảo luận & Bình luận
        </h3>

        <!-- Form gửi bình luận -->
        <?php if ($currentUser): ?>
            <form action="<?= url('community/comment') ?>" method="POST" style="margin-bottom: 30px;">
                <?= csrf_field() ?>
                <input type="hidden" name="bai_viet_id" value="<?= (int)$post['id'] ?>">

                <div class="form-group">
                    <textarea name="noi_dung" class="form-control" rows="3" placeholder="Chia sẻ cảm nghĩ hoặc đặt câu hỏi về phương pháp này... (Hệ thống có bộ lọc từ ngữ văn minh)" required></textarea>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <small style="color: var(--text-dim); font-size: 0.8rem;">
                        <i class="fa-solid fa-shield-halved"></i> Hệ thống tự động kiểm duyệt và ẩn bình luận chứa từ ngữ thô tục (FR-H21).
                    </small>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-paper-plane"></i> Gửi bình luận
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div style="background: rgba(255,255,255,0.03); border: 1px dashed var(--border-glass); border-radius: var(--radius-md); padding: 18px; text-align: center; margin-bottom: 24px;">
                <p style="color: var(--text-muted); margin-bottom: 10px;">Bạn cần đăng nhập để tham gia bình luận thảo luận.</p>
                <a href="<?= url('login') ?>" class="btn btn-outline btn-sm">Đăng nhập tài khoản</a>
            </div>
        <?php endif; ?>

        <!-- Danh sách bình luận -->
        <?php if (empty($comments)): ?>
            <div style="text-align: center; padding: 24px 0; color: var(--text-dim);">
                Chưa có bình luận nào. Hãy là người đầu tiên để lại ý kiến!
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <?php foreach ($comments as $c): ?>
                    <?php 
                        $isHiddenAuto = ($c['trang_thai'] === 'bi_an_tu_dong');
                    ?>
                    <div style="background: <?= $isHiddenAuto ? 'rgba(239, 68, 68, 0.08)' : 'rgba(255, 255, 255, 0.02)' ?>; border: 1px solid <?= $isHiddenAuto ? 'rgba(239, 68, 68, 0.3)' : 'var(--border-glass)' ?>; border-radius: var(--radius-md); padding: 16px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <strong style="color: #fff;"><?= e($c['ho_ten']) ?></strong>
                                <?php if ($c['vai_tro'] === 'quan_tri_vien'): ?>
                                    <span class="badge badge-warning" style="font-size: 0.7rem;">Quản trị</span>
                                <?php endif; ?>
                                <span style="font-size: 0.78rem; color: var(--text-dim);"><?= date('d/m/Y H:i', strtotime($c['ngay_tao'])) ?></span>
                            </div>

                            <?php if ($isHiddenAuto): ?>
                                <span class="badge badge-danger">Đang bị ẩn tự động</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($isHiddenAuto): ?>
                            <!-- Cảnh báo cho người bình luận bị lọc từ tục (FR-H21) -->
                            <div style="background: rgba(239, 68, 68, 0.15); border-radius: var(--radius-sm); padding: 8px 12px; margin-bottom: 8px; font-size: 0.82rem; color: #f87171;">
                                <i class="fa-solid fa-triangle-exclamation"></i> <?= e($c['ly_do_an'] ?? 'Bình luận bị tự động ẩn do vi phạm quy định từ ngữ.') ?>
                            </div>
                        <?php endif; ?>

                        <div style="color: #e2e8f0; font-size: 0.95rem; line-height: 1.5; white-space: pre-line;">
                            <?= e($c['noi_dung']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
