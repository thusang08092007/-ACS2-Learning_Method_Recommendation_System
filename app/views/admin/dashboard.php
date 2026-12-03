<div>
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h1 style="font-size: 2.2rem; margin-bottom: 6px;">Bảng điều khiển Quản trị viên</h1>
            <p style="color: var(--text-muted);">Báo cáo thống kê tổng hợp ẩn danh theo NFR-13 & FR-A08 (không chứa dữ liệu cá nhân)</p>
        </div>
        <a href="<?= url('admin/export-report') ?>" class="btn btn-outline btn-sm">
            <i class="fa-solid fa-file-csv"></i> Xuất file báo cáo CSV
        </a>
    </div>

    <!-- Stat Cards Overview -->
    <div class="grid-4" style="margin-bottom: 36px;">
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(99, 102, 241, 0.2); color: #818cf8;">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <div class="stat-val"><?= $overview['total_users'] ?></div>
                <div class="stat-label">Người học đăng ký</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(139, 92, 246, 0.2); color: #a78bfa;">
                <i class="fa-solid fa-clipboard-check"></i>
            </div>
            <div>
                <div class="stat-val"><?= $overview['total_assessments'] ?></div>
                <div class="stat-label">Lượt làm khảo sát</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(16, 185, 129, 0.2); color: #34d399;">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
            <div>
                <div class="stat-val"><?= $overview['total_plans'] ?></div>
                <div class="stat-label">Kế hoạch đã tạo</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(239, 68, 68, 0.2); color: #f87171;">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <div class="stat-val"><?= $overview['hidden_comments'] ?></div>
                <div class="stat-label">Bình luận bị lọc ẩn</div>
            </div>
        </div>
    </div>

    <!-- Biểu đồ phân tích tổng hợp ẩn danh (NFR-41) -->
    <div class="grid-2" style="margin-bottom: 36px;">
        <!-- Biểu đồ 1: Tần suất phương pháp được xếp hạng Top 1 -->
        <div class="card">
            <h3 style="font-size: 1.25rem; margin-bottom: 20px;">
                <i class="fa-solid fa-trophy" style="color: #fbbf24;"></i> Tần suất phương pháp được đề xuất Top 1
            </h3>
            <div style="position: relative; width: 100%; height: 280px;">
                <canvas id="methodFreqChart"></canvas>
            </div>
        </div>

        <!-- Biểu đồ 2: Điểm trung bình hành vi toàn hệ thống -->
        <div class="card">
            <h3 style="font-size: 1.25rem; margin-bottom: 20px;">
                <i class="fa-solid fa-chart-radar" style="color: var(--primary);"></i> Điểm trung bình 6 nhóm hành vi toàn hệ thống
            </h3>
            <div style="position: relative; width: 100%; height: 280px;">
                <canvas id="systemBehaviorChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Biểu đồ tần suất phương pháp Top 1
    const methodCtx = document.getElementById('methodFreqChart');
    if (methodCtx) {
        const mLabels = <?= json_encode(array_column($methodStats, 'ten_phuong_phap'), JSON_UNESCAPED_UNICODE) ?>;
        const mCounts = <?= json_encode(array_map('intval', array_column($methodStats, 'so_lan_de_xuat_top1'))) ?>;

        new Chart(methodCtx, {
            type: 'bar',
            data: {
                labels: mLabels.length ? mLabels : ['Chưa có khảo sát'],
                datasets: [{
                    label: 'Số lần đạt hạng #1',
                    data: mCounts.length ? mCounts : [0],
                    backgroundColor: 'rgba(139, 92, 246, 0.7)',
                    borderColor: '#8b5cf6',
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
                        grid: { color: 'rgba(255,255,255,0.06)' },
                        ticks: { color: '#94a3b8', stepSize: 1 }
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

    // 2. Biểu đồ Radar điểm trung bình hành vi toàn hệ thống (Ẩn danh NFR-41)
    const behavCtx = document.getElementById('systemBehaviorChart');
    if (behavCtx) {
        const bLabels = <?= json_encode(array_column($behaviorAverages, 'ten_nhom'), JSON_UNESCAPED_UNICODE) ?>;
        const bScores = <?= json_encode(array_map('floatval', array_column($behaviorAverages, 'diem_tb_toan_he_thong'))) ?>;

        new Chart(behavCtx, {
            type: 'radar',
            data: {
                labels: bLabels.length ? bLabels : ['Quản lý thời gian', 'Tập trung', 'Ôn tập', 'Tự học', 'Chủ động', 'Kiên trì'],
                datasets: [{
                    label: 'Điểm trung bình toàn hệ thống (1.0 - 5.0)',
                    data: bScores.length ? bScores : [3, 3, 3, 3, 3, 3],
                    backgroundColor: 'rgba(16, 185, 129, 0.2)',
                    borderColor: '#10b981',
                    pointBackgroundColor: '#10b981',
                    pointBorderColor: '#fff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        angleLines: { color: 'rgba(255,255,255,0.1)' },
                        grid: { color: 'rgba(255,255,255,0.08)' },
                        pointLabels: { color: '#cbd5e1', font: { size: 10 } },
                        suggestedMin: 1,
                        suggestedMax: 5,
                        ticks: { stepSize: 1, color: '#94a3b8', backdropColor: 'transparent' }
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
