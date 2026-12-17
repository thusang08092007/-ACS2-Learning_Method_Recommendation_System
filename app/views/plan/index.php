<div class="container" style="padding: 40px 0 80px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 16px;">
        <div>
            <div class="hero-badge"><i class="fa-solid fa-calendar-check"></i> Kế hoạch & Tiến độ</div>
            <h1 style="font-size: 2.2rem; margin-top: 6px;">Kế hoạch học tập cá nhân hóa</h1>
            <p style="color: var(--text-muted);">Theo dõi từng bước thực hiện nhiệm vụ và đánh giá hiệu quả phương pháp đã áp dụng</p>
        </div>
        <a href="#newPlanForm" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Tạo kế hoạch mới
        </a>
    </div>

    <div class="grid-3" style="margin-bottom: 40px;">
        <!-- Cột hiển thị danh sách kế hoạch -->
        <div style="grid-column: span 2; display: flex; flex-direction: column; gap: 24px;">
            <?php if (empty($plans)): ?>
                <div class="card" style="text-align: center; padding: 50px 20px;">
                    <i class="fa-solid fa-calendar-xmark" style="font-size: 3rem; color: var(--text-dim); margin-bottom: 16px;"></i>
                    <h3 style="margin-bottom: 10px;">Chưa có kế hoạch học tập</h3>
                    <p style="color: var(--text-muted); margin-bottom: 20px;">Hãy tạo một kế hoạch học tập theo ngày hoặc theo tuần từ phương pháp đã được đề xuất.</p>
                    <a href="#newPlanForm" class="btn btn-primary">Tạo kế hoạch ngay</a>
                </div>
            <?php else: ?>
                <?php foreach ($plans as $p): ?>
                    <?php 
                        $pct = $p['tong_nhiem_vu'] > 0 ? round(($p['da_hoan_thanh'] / $p['tong_nhiem_vu']) * 100) : 0; 
                    ?>
                    <div class="card">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
                            <div>
                                <div style="display: flex; gap: 8px; margin-bottom: 6px;">
                                    <span class="badge badge-primary"><?= e($p['ten_mon']) ?></span>
                                    <?php if ($p['ten_phuong_phap']): ?>
                                        <span class="badge badge-success"><?= e($p['ten_phuong_phap']) ?></span>
                                    <?php endif; ?>
                                    <span class="badge badge-warning"><?= $p['loai_ke_hoach'] === 'ngay' ? 'Theo ngày' : 'Theo tuần' ?></span>
                                </div>
                                <h3 style="font-size: 1.35rem;"><?= e($p['tieu_de']) ?></h3>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 1.2rem; font-weight: 800; color: #34d399;"><?= $pct ?>%</div>
                                <div style="font-size: 0.78rem; color: var(--text-dim);"><?= $p['da_hoan_thanh'] ?>/<?= $p['tong_nhiem_vu'] ?> nhiệm vụ</div>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <div style="height: 6px; background: rgba(255,255,255,0.08); border-radius: var(--radius-full); margin-bottom: 20px; overflow: hidden;">
                            <div style="height: 100%; width: <?= $pct ?>%; background: linear-gradient(90deg, var(--primary), var(--success));"></div>
                        </div>

                        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 16px;">
                            <strong>Mục tiêu:</strong> <?= e($p['muc_tieu']) ?> | 
                            <strong>Thời gian:</strong> <?= date('d/m', strtotime($p['ngay_bat_dau'])) ?> - <?= date('d/m/Y', strtotime($p['ngay_ket_thuc'])) ?>
                        </p>

                        <!-- Danh sách nhiệm vụ tương tác AJAX (FR-H12) -->
                        <div style="background: rgba(0,0,0,0.2); border-radius: var(--radius-md); padding: 14px; margin-bottom: 18px;">
                            <div style="font-size: 0.85rem; font-weight: 700; color: #a5b4fc; margin-bottom: 10px;">
                                <i class="fa-solid fa-tasks"></i> Danh sách nhiệm vụ cần làm:
                            </div>
                            <?php if (empty($p['nhiem_vu'])): ?>
                                <div style="color: var(--text-dim); font-size: 0.85rem;">Chưa có nhiệm vụ con nào trong kế hoạch này.</div>
                            <?php else: ?>
                                <div style="display: flex; flex-direction: column; gap: 10px;">
                                    <?php foreach ($p['nhiem_vu'] as $task): ?>
                                        <?php $isDone = ($task['trang_thai'] === 'da_hoan_thanh'); ?>
                                        <label style="display: flex; align-items: center; gap: 12px; cursor: pointer; font-size: 0.92rem;">
                                            <input type="checkbox" class="task-checkbox" data-task-id="<?= $task['id'] ?>" <?= $isDone ? 'checked' : '' ?>>
                                            <span id="task-title-<?= $task['id'] ?>" style="<?= $isDone ? 'text-decoration: line-through; opacity: 0.6;' : '' ?>">
                                                <?= e($task['tieu_de']) ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Form gửi phản hồi về tính phù hợp của phương pháp (FR-H13) -->
                        <?php if ($p['phuong_phap_id']): ?>
                            <details style="border-top: 1px solid var(--border-glass); padding-top: 14px;">
                                <summary style="cursor: pointer; color: var(--primary); font-size: 0.88rem; font-weight: 600;">
                                    <i class="fa-solid fa-comment-dots"></i> Gửi phản hồi về mức độ phù hợp của phương pháp này
                                </summary>
                                <form action="<?= url('plan/feedback') ?>" method="POST" style="margin-top: 14px;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="phuong_phap_id" value="<?= $p['phuong_phap_id'] ?>">
                                    <input type="hidden" name="ke_hoach_id" value="<?= $p['id'] ?>">

                                    <div class="form-group" style="margin-bottom: 12px;">
                                        <label class="form-label" style="font-size: 0.82rem;">Mức độ hài lòng (1 - 5 sao)</label>
                                        <select name="muc_do_hai_long" class="form-control" style="padding: 8px 12px;">
                                            <option value="5">⭐⭐⭐⭐⭐ Rất phù hợp & hiệu quả rõ rệt</option>
                                            <option value="4" selected>⭐⭐⭐⭐ Phù hợp, tiến bộ tốt</option>
                                            <option value="3">⭐⭐⭐ Bình thường, cần điều chỉnh</option>
                                            <option value="2">⭐⭐ Khó áp dụng, còn gượng ép</option>
                                            <option value="1">⭐ Không phù hợp với môn này</option>
                                        </select>
                                    </div>

                                    <div class="form-group" style="margin-bottom: 12px;">
                                        <label class="form-label" style="font-size: 0.82rem;">Nhận xét thực tế của bạn:</label>
                                        <textarea name="danh_gia_hieu_qua" class="form-control" rows="2" placeholder="Ví dụ: Giúp mình tập trung hơn 30 phút, nhưng lúc đầu hơi mệt..." required></textarea>
                                    </div>

                                    <button type="submit" class="btn btn-outline btn-sm">Gửi phản hồi</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Cột Form Tạo Kế Hoạch Mới -->
        <div id="newPlanForm">
            <div class="card" style="position: sticky; top: 90px;">
                <h3 style="font-size: 1.25rem; margin-bottom: 20px;">
                    <i class="fa-solid fa-calendar-plus" style="color: var(--primary);"></i> Tạo kế hoạch học tập mới
                </h3>

                <form action="<?= url('plan/create') ?>" method="POST" id="createPlanForm">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label class="form-label">Môn học</label>
                        <select name="mon_hoc_id" id="planSubjectSelect" class="form-control" required>
                            <option value="">-- Chọn môn học --</option>
                            <?php foreach ($subjects as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= $presetSubjectId === (int)$s['id'] ? 'selected' : '' ?>>
                                    <?= e($s['ten_mon']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Phương pháp áp dụng</label>
                        <select name="phuong_phap_id" id="planMethodSelect" class="form-control">
                            <option value="">-- Tự do (không gán phương pháp) --</option>
                            <?php foreach ($methods as $m): ?>
                                <option value="<?= $m['id'] ?>" <?= $presetMethodId === (int)$m['id'] ? 'selected' : '' ?>>
                                    <?= e($m['ten_phuong_phap']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tiêu đề kế hoạch</label>
                        <input type="text" name="tieu_de" id="planTitleInput" class="form-control" placeholder="Ví dụ: Ôn tập 7 ngày thi Giữa kỳ" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Mục tiêu cần đạt</label>
                        <input type="text" name="muc_tieu" id="planGoalInput" class="form-control" placeholder="Ví dụ: Hoàn thành 50 bài tập LeetCode" required>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Ngày bắt đầu</label>
                            <input type="date" name="ngay_bat_dau" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ngày kết thúc</label>
                            <input type="date" name="ngay_ket_thuc" class="form-control" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
                        </div>
                    </div>

                    <!-- AI Gợi ý kế hoạch (FR-H11) -->
                    <div style="margin-bottom: 20px;">
                        <button type="button" id="btnAiSuggestPlan" class="btn btn-outline btn-sm" style="width: 100%; border-color: rgba(99,102,241,0.4); color: #a5b4fc;">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> Nhờ AI gợi ý danh sách nhiệm vụ tự động
                        </button>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Danh sách nhiệm vụ (mỗi dòng một việc):</label>
                        <div id="taskListContainer" style="display: flex; flex-direction: column; gap: 8px;">
                            <input type="text" name="tasks[]" class="form-control" placeholder="Nhiệm vụ 1: Đọc lý thuyết chương 1">
                            <input type="text" name="tasks[]" class="form-control" placeholder="Nhiệm vụ 2: Áp dụng phương pháp giải bài tập cơ bản">
                            <input type="text" name="tasks[]" class="form-control" placeholder="Nhiệm vụ 3: Tự kiểm tra lại và tóm tắt ý chính">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                        <i class="fa-solid fa-check"></i> Lưu kế hoạch học tập
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Xử lý nút AI gợi ý kế hoạch học tập (FR-H11)
document.getElementById('btnAiSuggestPlan')?.addEventListener('click', async () => {
    const subSelect = document.getElementById('planSubjectSelect');
    const methSelect = document.getElementById('planMethodSelect');
    const goalInput = document.getElementById('planGoalInput');
    const container = document.getElementById('taskListContainer');
    const btn = document.getElementById('btnAiSuggestPlan');

    const subText = subSelect.options[subSelect.selectedIndex]?.text || '';
    const methText = methSelect.options[methSelect.selectedIndex]?.text || 'Pomodoro';
    const goal = goalInput.value || 'Hoàn thành chương trình học';

    if (!subSelect.value) {
        alert('Vui lòng chọn môn học trước khi nhờ AI gợi ý kế hoạch.');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<div class="ai-spinner"></div> Đang tạo lộ trình...';

    try {
        const formData = new FormData();
        formData.append('subject_name', subText);
        formData.append('method_name', methText);
        formData.append('goal', goal);
        formData.append('days', 7);

        const res = await fetch('/api/ai/suggest-plan', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
            },
            body: formData
        });

        const data = await res.json();
        if (data.success && data.plan) {
            container.innerHTML = '';
            data.plan.forEach(item => {
                const inp = document.createElement('input');
                inp.type = 'text';
                inp.name = 'tasks[]';
                inp.className = 'form-control';
                inp.value = item.tieu_de || item;
                container.appendChild(inp);
            });
            const remaining = data.usage?.remaining !== undefined
                ? ` Còn ${data.usage.remaining}/${data.usage.limit} lượt trong hôm nay.`
                : '';
            alert((data.message || 'AI đã tạo xong lộ trình 7 ngày gợi ý cho bạn.') + remaining);
        } else if (!data.success && data.plan) {
            container.innerHTML = '';
            data.plan.forEach(item => {
                const inp = document.createElement('input');
                inp.type = 'text';
                inp.name = 'tasks[]';
                inp.className = 'form-control';
                inp.value = item.tieu_de || item;
                container.appendChild(inp);
            });
            const remaining = data.usage?.remaining !== undefined
                ? `\nCòn ${data.usage.remaining}/${data.usage.limit} lượt trong hôm nay.`
                : '';
            alert((data.message || 'Không thể tạo gợi ý kế hoạch từ AI lúc này.') + remaining);
        } else {
            const debug = data.debug;
            const details = debug?.error ? `\n\n${debug.status || 'Lỗi AI'}: ${debug.error}` : '';
            const remaining = data.usage?.remaining !== undefined
                ? `\nCòn ${data.usage.remaining}/${data.usage.limit} lượt trong hôm nay.`
                : '';
            alert((data.message || 'Không thể tạo gợi ý kế hoạch từ AI lúc này.') + remaining + details);
        }
    } catch (err) {
        alert('Lỗi kết nối máy chủ AI.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i> Nhờ AI gợi ý danh sách nhiệm vụ tự động';
    }
});
</script>
