<div class="container" style="padding: 40px 0 80px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 16px;">
        <div>
            <div class="hero-badge"><i class="fa-solid fa-users"></i> Cộng đồng học tập</div>
            <h1 style="font-size: 2.2rem; margin-top: 6px;">Không gian chia sẻ kinh nghiệm thực tế</h1>
            <p style="color: var(--text-muted);">Khám phá bí quyết học tập hiệu quả từ các bạn học sinh, sinh viên trên toàn quốc</p>
        </div>
        <a href="<?= url('community/create') ?>" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-pen-to-square"></i> Đăng bài chia sẻ mới
        </a>
    </div>

    <!-- Thanh tìm kiếm và bộ lọc (FR-H19) -->
    <div class="card" style="padding: 18px 24px; margin-bottom: 30px;">
        <form action="<?= url('community') ?>" method="GET" style="display: flex; gap: 14px; flex-wrap: wrap; align-items: center;">
            <div style="flex-grow: 1; min-width: 220px;">
                <input type="text" name="q" class="form-control" placeholder="Tìm kiếm bài viết theo từ khóa..." value="<?= e($keyword ?? '') ?>">
            </div>

            <div style="min-width: 180px;">
                <select name="method_id" class="form-control">
                    <option value="">-- Tất cả phương pháp --</option>
                    <?php foreach ($methods as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= $selectedMethod === (int)$m['id'] ? 'selected' : '' ?>>
                            <?= e($m['ten_phuong_phap']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="min-width: 180px;">
                <select name="subject_id" class="form-control">
                    <option value="">-- Tất cả môn học --</option>
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= $selectedSubject === (int)$s['id'] ? 'selected' : '' ?>>
                            <?= e($s['ten_mon']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-outline">
                <i class="fa-solid fa-filter"></i> Lọc bài viết
            </button>
            <?php if ($selectedMethod || $selectedSubject || $keyword): ?>
                <a href="<?= url('community') ?>" class="btn btn-sm" style="color: var(--text-dim);">Xóa lọc</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Danh sách bài viết -->
    <?php if (empty($posts)): ?>
        <div class="card" style="text-align: center; padding: 50px 20px;">
            <i class="fa-regular fa-newspaper" style="font-size: 3rem; color: var(--text-dim); margin-bottom: 16px;"></i>
            <h3 style="margin-bottom: 10px;">Chưa có bài viết phù hợp</h3>
            <p style="color: var(--text-muted); margin-bottom: 20px;">Hãy là người đầu tiên chia sẻ kinh nghiệm áp dụng phương pháp học tập này!</p>
            <a href="<?= url('community/create') ?>" class="btn btn-primary">Đăng bài ngay</a>
        </div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($posts as $post): ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; gap: 8px; margin-bottom: 12px; flex-wrap: wrap;">
                            <span class="badge badge-primary">
                                <i class="fa-solid fa-<?= e($post['method_icon'] ?: 'lightbulb') ?>"></i> <?= e($post['ten_phuong_phap']) ?>
                            </span>
                            <?php foreach ($post['mon_hoc'] as $mh): ?>
                                <span class="badge badge-success"><?= e($mh['ten_mon']) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <h3 style="font-size: 1.3rem; margin-bottom: 10px; line-height: 1.35;">
                            <a href="<?= url("community/detail?id={$post['id']}") ?>" style="color: #fff;">
                                <?= e($post['tieu_de']) ?>
                            </a>
                        </h3>

                        <p style="color: var(--text-muted); font-size: 0.92rem; line-height: 1.6; margin-bottom: 20px;">
                            <?= e(mb_substr($post['noi_dung'], 0, 160)) ?>...
                        </p>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-glass); padding-top: 14px; font-size: 0.85rem; color: var(--text-dim);">
                        <div>
                            <i class="fa-solid fa-circle-user" style="color: #a5b4fc;"></i> <?= e($post['tac_gia']) ?>
                            <span style="margin: 0 6px;">•</span>
                            <?= date('d/m/Y', strtotime($post['ngay_tao'])) ?>
                        </div>
                        <div>
                            <span style="margin-right: 12px;"><i class="fa-solid fa-eye"></i> <?= (int)$post['luot_xem'] ?></span>
                            <span><i class="fa-solid fa-comments"></i> <?= (int)$post['so_binh_luan'] ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
