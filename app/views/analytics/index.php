<div class="container" style="padding: 40px 0 80px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 16px;">
        <div>
            <div class="hero-badge"><i class="fa-solid fa-chart-line"></i> Phân tích học tập & Thích ứng</div>
            <h1 style="font-size: 2.2rem; margin-top: 6px;">Bảng điều khiển Phân tích thói quen học tập</h1>
            <p style="color: var(--text-muted);">Trực quan hóa khung giờ học vàng, tỷ lệ hoàn thành mục tiêu và gợi ý điều chỉnh lộ trình thích ứng</p>
        </div>
        <a href="#logSessionModal" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-stopwatch"></i> Ghi nhận phiên học vừa xong
        </a>
    </div>

    <!-- Hàng gợi ý thích ứng lộ trình (FR-H17, UC-20) -->
    <?php if (!empty($adaptiveSuggestions)): ?>
        <div style="margin-bottom: 32px;">
            <div style="font-size: 1.15rem; font-weight: 700; color: #ffffff; margin-bottom: 14px;">
                <i class="fa-solid fa-wand-magic-sparkles" style="color: var(--accent);"></i> Gợi ý điều chỉnh lộ trình thích ứng (Adaptive Roadmap)
            </div>
            <div class="grid-2">
                <?php foreach ($adaptiveSuggestions as $sug): ?>
                    <div style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.1), rgba(99, 102, 241, 0.08)); border: 1px solid rgba(6, 182, 212, 0.3); border-radius: var(--radius-md); padding: 18px; display: flex; gap: 14px; align-items: flex-start;">
                        <div style="color: var(--accent); font-size: 1.4rem; margin-top: 2px;">
                            <i class="fa-solid <?= $sug['loai'] === 'khung_gio_hoc' ? 'fa-clock' : 'fa-hourglass-half' ?>"></i>
                        </div>
                        <div>
                            <div style="font-weight: 700; color: #a5b4fc; font-size: 0.95rem; margin-bottom: 4px;">
                                <?= $sug['loai'] === 'khung_gio_hoc' ? 'Tối ưu khung giờ học vàng' : 'Điều chỉnh thời lượng phiên học' ?>
                            </div>
                            <p style="color: #e2e8f0; font-size: 0.88rem; line-height: 1.5; margin: 0;">
                                <?= e($sug['noi_dung']) ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Biểu đồ phân tích (NFR-40, FR-H15, FR-H16) -->
    <div class="grid-2" style="margin-bottom: 40px;">
        <!-- Biểu đồ 1: Khung giờ học hiệu quả nhất (FR-H15) -->
        <div class="card">
            <h3 style="font-size: 1.25rem; margin-bottom: 20px;">
                <i class="fa-solid fa-clock" style="color: var(--primary);"></i> Khung giờ học hiệu quả nhất (Mức tập trung TB)
            </h3>
            <div style="position: relative; width: 100%; height: 280px;">
                <canvas id="timeSlotChart"></canvas>
            </div>
        </div>

        <!-- Biểu đồ 2: Tỷ lệ hoàn thành mục tiêu theo tuần (FR-H16) -->
        <div class="card">
            <h3 style="font-size: 1.25rem; margin-bottom: 20px;">
                <i class="fa-solid fa-chart-simple" style="color: var(--success);"></i> Tỷ lệ hoàn thành mục tiêu học tập theo tuần
            </h3>
            <div style="position: relative; width: 100%; height: 280px;">
                <canvas id="completionRateChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Form Ghi nhận phiên học (FR-H14) & Lịch sử phiên học -->
    <div class="grid-3" id="logSessionModal">
        <div class="card" style="grid-column: span 1;">
            <h3 style="font-size: 1.25rem; margin-bottom: 20px;">
                <i class="fa-solid fa-stopwatch" style="color: var(--primary);"></i> Ghi nhận phiên học mới
            </h3>

            <form action="<?= url('analytics/log-session') ?>" method="POST">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label">Môn học</label>
                    <select name="mon_hoc_id" class="form-control" required>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= e($s['ten_mon']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Phương pháp đã áp dụng</label>
                    <select name="phuong_phap_id" class="form-control">
                        <option value="">-- Không áp dụng phương pháp cụ thể --</option>
                        <?php foreach ($methods as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= e($m['ten_phuong_phap']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Giờ bắt đầu</label>
                        <input type="datetime-local" name="thoi_diem_bat_dau" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime('-45 minutes')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Giờ kết thúc</label>
                        <input type="datetime-local" name="thoi_diem_ket_thuc" class="form-control" value="<?= date('Y-m-d\TH:i') ?>" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Thời lượng (phút)</label>
                        <input type="number" name="thoi_luong_phut" class="form-control" value="45" min="5" max="360" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tập trung (1 - 5 sao)</label>
                        <select name="muc_do_tap_trung" class="form-control">
                            <option value="5">⭐⭐⭐⭐⭐ Cực kỳ tập trung</option>
                            <option value="4" selected>⭐⭐⭐⭐ Tập trung tốt</option>
                            <option value="3">⭐⭐⭐ Bình thường</option>
                            <option value="2">⭐⭐ Hay xao nhãng</option>
                            <option value="1">⭐ Mất tập trung hoàn toàn</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Ghi chú nội dung đã học</label>
                    <input type="text" name="ghi_chu" class="form-control" placeholder="Ví dụ: Ôn tập 20 từ vựng Unit 4, giải 3 bài LeetCode...">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fa-solid fa-floppy-disk"></i> Lưu phiên học
                </button>
            </form>
        </div>

        <!-- Bảng danh sách các phiên học gần nhất -->
        <div class="card" style="grid-column: span 2;">
            <h3 style="font-size: 1.25rem; margin-bottom: 20px;">
                <i class="fa-solid fa-list-ul" style="color: var(--secondary);"></i> Các phiên học gần đây
            </h3>

            <?php if (empty($recentSessions)): ?>
                <div style="text-align: center; padding: 40px 0; color: var(--text-dim);">
                    <i class="fa-regular fa-clock" style="font-size: 2.5rem; margin-bottom: 10px;"></i>
                    <p>Chưa có phiên học nào được ghi nhận. Hãy bấm "Ghi nhận phiên học mới" để bắt đầu theo dõi!</p>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Thời gian</th>
                            <th>Môn học</th>
                            <th>Phương pháp</th>
                            <th>Thời lượng</th>
                            <th>Tập trung</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentSessions as $s): ?>
                            <tr>
                                <td style="color: var(--text-muted);">
                                    <?= date('d/m H:i', strtotime($s['thoi_diem_bat_dau'])) ?>
                                </td>
                                <td><strong><?= e($s['ten_mon']) ?></strong></td>
                                <td>
                                    <?php if ($s['ten_phuong_phap']): ?>
                                        <span class="badge badge-primary"><?= e($s['ten_phuong_phap']) ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--text-dim);">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int)$s['thoi_luong_phut'] ?> phút</td>
                                <td>
                                    <span style="color: #fbbf24;">
                                        <?= str_repeat('★', (int)$s['muc_do_tap_trung']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Biểu đồ khung giờ học hiệu quả (NFR-40, FR-H15)
    const slotCtx = document.getElementById('timeSlotChart');
    if (slotCtx) {
        const slotLabels = <?= json_encode(array_column($effectiveTimeSlots, 'khung_gio'), JSON_UNESCAPED_UNICODE) ?>;
        const slotScores = <?= json_encode(array_map('floatval', array_column($effectiveTimeSlots, 'diem_tap_trung_tb'))) ?>;

        new Chart(slotCtx, {
            type: 'bar',
            data: {
                labels: slotLabels.length ? slotLabels : ['Chưa có dữ liệu'],
                datasets: [{
                    label: 'Mức tập trung trung bình (1.0 - 5.0)',
                    data: slotScores.length ? slotScores : [0],
                    backgroundColor: 'rgba(99, 102, 241, 0.7)',
                    borderColor: '#6366f1',
                    borderWidth: 1,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 5,
                        grid: { color: 'rgba(255,255,255,0.06)' },
                        ticks: { color: '#94a3b8' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#94a3b8' }
                    }
                },
                plugins: {
                    legend: { labels: { color: '#fff' } }
                }
            }
        });
    }

    // 2. Biểu đồ tỷ lệ hoàn thành mục tiêu theo tuần (NFR-40, FR-H16)
    const rateCtx = document.getElementById('completionRateChart');
    if (rateCtx) {
        const weekLabels = <?= json_encode(array_column($completionRates, 'ten_tuan'), JSON_UNESCAPED_UNICODE) ?>;
        const weekRates = <?= json_encode(array_map('floatval', array_column($completionRates, 'ty_le_hoan_thanh'))) ?>;

        new Chart(rateCtx, {
            type: 'line',
            data: {
                labels: weekLabels.length ? weekLabels : ['Tuần này'],
                datasets: [{
                    label: 'Tỷ lệ hoàn thành mục tiêu (%)',
                    data: weekRates.length ? weekRates : [0],
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.15)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 2,
                    pointBackgroundColor: '#10b981'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: 'rgba(255,255,255,0.06)' },
                        ticks: { color: '#94a3b8' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#94a3b8' }
                    }
                },
                plugins: {
                    legend: { labels: { color: '#fff' } }
                }
            }
        });
    }
});
</script>
