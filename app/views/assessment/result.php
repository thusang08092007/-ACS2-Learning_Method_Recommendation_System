<div class="container" style="padding: 40px 0 80px;">
    <!-- Header kết quả -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 20px; margin-bottom: 32px;">
        <div>
            <div class="hero-badge"><i class="fa-solid fa-square-poll-vertical"></i> Kết quả đánh giá cá nhân hóa</div>
            <h1 style="font-size: 2.4rem; margin-top: 6px;">Báo cáo Phân tích Hành vi & Phương pháp phù hợp</h1>
            <p style="color: var(--text-muted); font-size: 1.05rem;">
                Môn học: <strong style="color: #fff;"><?= e($assessment['ten_mon']) ?></strong> | 
                Mục tiêu: <em style="color: #a5b4fc;">"<?= e($assessment['muc_tieu_hoc_tap']) ?>"</em> | 
                Thời điểm: <?= date('d/m/Y H:i', strtotime($assessment['thoi_diem_nop'])) ?>
            </p>
        </div>
        <div>
            <a href="<?= url('assessment') ?>" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-redo"></i> Làm lại khảo sát
            </a>
            <a href="<?= url('assessment/history') ?>" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-history"></i> Lịch sử đánh giá
            </a>
        </div>
    </div>

    <!-- Section 1: Biểu đồ Radar trực quan hóa hành vi (NFR-39) -->
    <div class="grid-2" style="margin-bottom: 40px;">
        <div class="card" style="display: flex; flex-direction: column; align-items: center; justify-content: center;">
            <h3 style="font-size: 1.25rem; margin-bottom: 20px; text-align: center; width: 100%;">
                <i class="fa-solid fa-chart-radar" style="color: var(--primary);"></i> Biểu đồ Radar 6 Nhóm Hành vi
            </h3>
            <div style="position: relative; width: 100%; max-width: 440px; height: 320px;">
                <canvas id="behaviorRadarChart"></canvas>
            </div>
        </div>

        <div class="card">
            <h3 style="font-size: 1.25rem; margin-bottom: 20px;">
                <i class="fa-solid fa-sliders" style="color: var(--secondary);"></i> Chi tiết điểm số đặc trưng
            </h3>
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <?php foreach ($assessment['diem_nhom'] as $dn): ?>
                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.92rem; font-weight: 600; margin-bottom: 6px;">
                            <span><?= e($dn['ten_nhom']) ?></span>
                            <span style="color: #a5b4fc;"><?= (float)$dn['diem_trung_binh'] ?>/5.0 (<?= (float)$dn['diem_phan_tram'] ?>%)</span>
                        </div>
                        <div style="height: 8px; background: rgba(255,255,255,0.06); border-radius: var(--radius-full); overflow: hidden;">
                            <div style="height: 100%; width: <?= (float)$dn['diem_phan_tram'] ?>%; background: linear-gradient(90deg, var(--primary), var(--accent));"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="margin-top: 24px; padding: 14px; background: rgba(255, 255, 255, 0.02); border: 1px dashed var(--border-glass); border-radius: var(--radius-md); font-size: 0.85rem; color: var(--text-muted);">
                <i class="fa-solid fa-lightbulb" style="color: var(--warning);"></i> <strong>Nhận xét:</strong> 
                Các nhóm hành vi có điểm thấp sẽ được hệ thống ưu tiên lựa chọn phương pháp bù đắp và rèn luyện kỹ năng còn yếu.
            </div>
        </div>
    </div>

    <!-- Section 2: Danh sách phương pháp được đề xuất (Xếp hạng từ cao xuống thấp) (FR-H07) -->
    <div style="margin-bottom: 30px;">
        <h2 style="font-size: 2rem; margin-bottom: 8px;">Phương pháp học tập được đề xuất</h2>
        <p style="color: var(--text-muted); font-size: 0.95rem;">
            Được sắp xếp theo thuật toán Weighted Scoring kết hợp luật suy diễn dựa trên điểm hành vi của bạn.
        </p>
    </div>

    <div style="display: flex; flex-direction: column; gap: 24px;">
        <?php foreach ($assessment['de_xuat'] as $idx => $m): ?>
            <?php 
                $isTop1 = ($idx === 0); 
                $borderGlow = $isTop1 ? 'border: 2px solid var(--primary); box-shadow: 0 0 25px rgba(99, 102, 241, 0.25);' : '';
            ?>
            <div class="card" style="<?= $borderGlow ?>">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; margin-bottom: 16px;">
                    <div style="display: flex; align-items: center; gap: 16px;">
                        <div class="method-icon" style="margin-bottom: 0; width: 54px; height: 54px; font-size: 1.5rem; background: <?= $isTop1 ? 'linear-gradient(135deg, var(--primary), var(--secondary))' : 'rgba(99,102,241,0.15)' ?>; color: #fff;">
                            <i class="fa-solid fa-<?= e($m['icon'] ?: 'lightbulb') ?>"></i>
                        </div>
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                <span class="badge <?= $isTop1 ? 'badge-primary' : 'badge-success' ?>">
                                    <?= $isTop1 ? '🏆 ĐỀ XUẤT TỐI ƯU NHẤT #1' : "HẠNG #{$m['thu_hang']}" ?>
                                </span>
                                <span style="font-size: 0.82rem; color: var(--text-dim);">Độ phù hợp: <strong style="color: #34d399; font-size: 1rem;"><?= (float)$m['diem_phu_hop'] ?>%</strong></span>
                            </div>
                            <h3 style="font-size: 1.45rem;"><?= e($m['ten_phuong_phap']) ?></h3>
                        </div>
                    </div>

                    <div style="display: flex; gap: 10px;">
                        <!-- Nút gọi AI giải thích bất đồng bộ không chặn UI (NFR-03, FR-H08) -->
                        <button type="button" class="btn btn-outline btn-sm btn-ai-explain" 
                                data-assessment-id="<?= (int)$assessment['id'] ?>" 
                                data-method-id="<?= (int)$m['phuong_phap_id'] ?>">
                            <i class="fa-solid fa-wand-magic-sparkles" style="color: #a5b4fc;"></i> Nhờ AI giải thích chi tiết
                        </button>
                        <a href="<?= url("plan?method_id={$m['phuong_phap_id']}&subject_id={$assessment['mon_hoc_id']}") ?>" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-calendar-plus"></i> Tạo kế hoạch ngay
                        </a>
                    </div>
                </div>

                <p style="color: var(--text-muted); font-size: 0.95rem; line-height: 1.6; margin-bottom: 16px;">
                    <?= e($m['mo_ta_ngan']) ?>
                </p>

                <!-- Giải thích mặc định từ luật đề xuất -->
                <div style="background: rgba(255, 255, 255, 0.02); border-left: 3px solid var(--primary); padding: 12px 18px; border-radius: 0 var(--radius-sm) var(--radius-sm) 0; margin-bottom: 14px;">
                    <div style="font-weight: 700; font-size: 0.88rem; color: #e2e8f0; margin-bottom: 4px;">
                        <i class="fa-solid fa-circle-check" style="color: var(--primary);"></i> Lý do phù hợp:
                    </div>
                    <div style="color: var(--text-muted); font-size: 0.88rem; line-height: 1.5;">
                        <?= e($m['ly_do_de_xuat']) ?>
                    </div>
                </div>

                <!-- Khung hiển thị nội dung AI giải thích (ban đầu ẩn, mở ra khi click) (NFR-03) -->
                <div id="ai-box-<?= (int)$m['phuong_phap_id'] ?>" class="ai-box" style="display: none;">
                    <div class="ai-header">
                        <i class="fa-solid fa-robot"></i> Trợ lý AI Cố vấn học tập:
                    </div>
                    <div id="ai-content-<?= (int)$m['phuong_phap_id'] ?>" style="color: #e2e8f0; font-size: 0.92rem;">
                        <!-- Nội dung AJAX sẽ đổ vào đây -->
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Script khởi tạo biểu đồ Radar Chart.js (NFR-39) -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('behaviorRadarChart');
    if (!ctx) return;

    const labels = <?= json_encode(array_column($assessment['diem_nhom'], 'ten_nhom'), JSON_UNESCAPED_UNICODE) ?>;
    const scores = <?= json_encode(array_map('floatval', array_column($assessment['diem_nhom'], 'diem_trung_binh'))) ?>;

    new Chart(ctx, {
        type: 'radar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Điểm số của bạn (Thang 1.0 - 5.0)',
                data: scores,
                backgroundColor: 'rgba(99, 102, 241, 0.25)',
                borderColor: '#6366f1',
                pointBackgroundColor: '#8b5cf6',
                pointBorderColor: '#ffffff',
                pointHoverBackgroundColor: '#ffffff',
                pointHoverBorderColor: '#6366f1',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                r: {
                    angleLines: { color: 'rgba(255, 255, 255, 0.1)' },
                    grid: { color: 'rgba(255, 255, 255, 0.08)' },
                    pointLabels: {
                        color: '#cbd5e1',
                        font: { size: 11, family: 'Plus Jakarta Sans' }
                    },
                    suggestedMin: 1,
                    suggestedMax: 5,
                    ticks: {
                        stepSize: 1,
                        color: '#94a3b8',
                        backdropColor: 'transparent'
                    }
                }
            },
            plugins: {
                legend: {
                    labels: { color: '#ffffff' }
                }
            }
        }
    });
});
</script>
