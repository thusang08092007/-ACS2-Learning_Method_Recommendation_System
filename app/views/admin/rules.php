<div>
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 2.2rem; margin-bottom: 6px;">Cấu hình Luật đề xuất & Trọng số chấm điểm</h1>
        <p style="color: var(--text-muted);">
            Tùy biến các quy tắc suy diễn (Rule-based recommendation) và nội dung giải thích dự phòng mà không cần can thiệp mã nguồn (FR-A05, NFR-32)
        </p>
    </div>

    <!-- Form thêm luật mới -->
    <details class="card" style="margin-bottom: 30px;">
        <summary style="cursor: pointer; font-size: 1.15rem; font-weight: 700; color: #a5b4fc;">
            <i class="fa-solid fa-plus-circle"></i> Thêm quy tắc luật đề xuất mới
        </summary>

        <form action="<?= url('admin/rules/save') ?>" method="POST" style="margin-top: 20px;">
            <?= csrf_field() ?>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Tên quy tắc luật</label>
                    <input type="text" name="ten_luat" class="form-control" placeholder="Ví dụ: Luật khắc phục tập trung kém" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Môn học áp dụng</label>
                    <select name="mon_hoc_id" class="form-control">
                        <option value="">-- Mọi môn học (Không giới hạn) --</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= e($s['ten_mon']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid-4">
                <div class="form-group">
                    <label class="form-label">Nhóm hành vi kiểm tra</label>
                    <select name="nhom_hanh_vi_id" class="form-control" required>
                        <option value="1">1. Quản lý thời gian</option>
                        <option value="2">2. Mức độ tập trung</option>
                        <option value="3">3. Ôn tập và ghi nhớ</option>
                        <option value="4">4. Khả năng tự học</option>
                        <option value="5">5. Tính chủ động</option>
                        <option value="6">6. Sự kiên trì</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Toán tử so sánh</label>
                    <select name="toan_tu" class="form-control" required>
                        <option value="<">&lt; (Nhỏ hơn)</option>
                        <option value="<=">&lt;= (Nhỏ hơn hoặc bằng)</option>
                        <option value=">">&gt; (Lớn hơn)</option>
                        <option value=">=">&gt;= (Lớn hơn hoặc bằng)</option>
                        <option value="==">== (Bằng)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Ngưỡng điểm (1.0 - 5.0)</label>
                    <input type="number" step="0.1" min="1.0" max="5.0" name="nguong_diem" class="form-control" value="2.5" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Phương pháp ưu tiên</label>
                    <select name="phuong_phap_id" class="form-control" required>
                        <?php foreach ($methods as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= e($m['ten_phuong_phap']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Nội dung giải thích dựng sẵn (Dự phòng khi AI không khả dụng - FR-S04, NFR-28)</label>
                <textarea name="giai_thich_mac_dinh" class="form-control" rows="2" placeholder="Giải thích lý do phương pháp này tối ưu khi điều kiện trên thỏa mãn..." required></textarea>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Điểm thưởng cộng thêm (%)</label>
                    <input type="number" step="1" name="diem_thuong" class="form-control" value="15" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Mô tả ngắn gọn</label>
                    <input type="text" name="mo_ta" class="form-control" placeholder="Mục đích của luật...">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Lưu luật đề xuất
            </button>
        </form>
    </details>

    <!-- Bảng danh sách các luật hiện hành -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tên luật</th>
                    <th>Điều kiện kích hoạt</th>
                    <th>Phương pháp ưu tiên</th>
                    <th>Điểm cộng</th>
                    <th>Giải thích dựng sẵn (Fallback AI)</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rules as $r): ?>
                    <tr>
                        <td><strong><?= e($r['ten_luat']) ?></strong></td>
                        <td style="font-size: 0.88rem;">
                            <?= e($r['ten_nhom']) ?> <code><?= $r['toan_tu'] ?> <?= (float)$r['nguong_diem'] ?></code>
                            <?php if ($r['ten_mon']): ?>
                                <br><small style="color: #a5b4fc;">(Môn: <?= e($r['ten_mon']) ?>)</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-primary"><?= e($r['ten_phuong_phap']) ?></span>
                        </td>
                        <td>
                            <strong style="color: #34d399;">+<?= (float)$r['diem_thuong'] ?>%</strong>
                        </td>
                        <td style="color: var(--text-muted); font-size: 0.82rem; max-width: 280px;">
                            <?= e($r['giai_thich_mac_dinh']) ?>
                        </td>
                        <td>
                            <span class="badge <?= $r['trang_thai'] ? 'badge-success' : 'badge-danger' ?>">
                                <?= $r['trang_thai'] ? 'Kích hoạt' : 'Tắt' ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
