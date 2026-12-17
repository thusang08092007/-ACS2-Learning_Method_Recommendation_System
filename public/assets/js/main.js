/**
 * SmartStudy - Client-side Interactive Logic & Asynchronous AI integration
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Tương tác chọn Likert scale trong bài khảo sát
    const likertButtons = document.querySelectorAll('.likert-btn');
    likertButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const radio = btn.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                // Bỏ chọn các nút anh em cùng nhóm
                const parent = btn.closest('.likert-options');
                if (parent) {
                    parent.querySelectorAll('.likert-btn').forEach(b => b.classList.remove('selected'));
                }
                btn.classList.add('selected');
                updateQuizProgress();
            }
        });
    });

    // 2. Cập nhật thanh tiến độ bài khảo sát
    function updateQuizProgress() {
        const total = document.querySelectorAll('.question-block').length;
        if (total === 0) return;
        const answered = document.querySelectorAll('.likert-btn input[type="radio"]:checked').length;
        const pct = Math.round((answered / total) * 100);

        const fill = document.getElementById('quizProgressFill');
        const text = document.getElementById('quizProgressText');
        if (fill) fill.style.width = pct + '%';
        if (text) text.innerText = `Đã hoàn thành ${answered}/${total} câu (${pct}%)`;
    }

    // 3. Tải giải thích AI bất đồng bộ không chặn giao diện (NFR-03, FR-S01..S04)
    const aiExplainBtns = document.querySelectorAll('.btn-ai-explain');
    aiExplainBtns.forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            const assessmentId = btn.dataset.assessmentId;
            const methodId = btn.dataset.methodId;
            const targetContainer = document.getElementById(`ai-box-${methodId}`);
            const contentEl = document.getElementById(`ai-content-${methodId}`);

            if (!targetContainer || !contentEl) return;

            targetContainer.style.display = 'block';
            contentEl.innerHTML = '<div class="ai-spinner"></div> <span style="margin-left:10px;">Trợ lý AI đang phân tích dữ liệu hành vi của bạn...</span>';
            btn.disabled = true;

            try {
                const formData = new FormData();
                formData.append('assessment_id', assessmentId);
                formData.append('method_id', methodId);

                const res = await fetch('/api/ai/explain', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const data = await res.json();
                if (data.success) {
                    const badge = data.source === 'ai' 
                        ? '<span class="badge badge-primary">AI sinh nội dung</span>' 
                        : (data.source === 'cache' ? '<span class="badge badge-success">Bộ nhớ đệm</span>' : '<span class="badge badge-warning">Quy tắc chuẩn</span>');

                    contentEl.innerHTML = `<div style="margin-bottom:8px;">${badge} <small class="text-muted">${data.message || ''}</small></div>
                                           <p style="white-space: pre-line; line-height: 1.6;">${data.explanation}</p>`;
                } else {
                    const usage = data.usage?.remaining !== undefined
                        ? `<small class="text-muted">Còn ${data.usage.remaining}/${data.usage.limit} lượt hôm nay.</small>`
                        : '';
                    contentEl.innerHTML = `<p class="text-danger">${data.message || 'Không thể tải giải thích lúc này.'}</p>
                                           ${usage}
                                           ${data.explanation ? `<p style="white-space: pre-line; line-height: 1.6;">${data.explanation}</p>` : ''}`;
                }
            } catch (err) {
                contentEl.innerHTML = '<p class="text-warning">Không thể kết nối đến máy chủ AI. Vui lòng xem giải thích dựng sẵn.</p>';
            } finally {
                btn.disabled = false;
            }
        });
    });

    // 4. Đánh dấu hoàn thành nhiệm vụ kế hoạch (AJAX - FR-H12)
    const taskCheckboxes = document.querySelectorAll('.task-checkbox');
    taskCheckboxes.forEach(cb => {
        cb.addEventListener('change', async () => {
            const taskId = cb.dataset.taskId;
            const titleEl = document.getElementById(`task-title-${taskId}`);

            try {
                const formData = new FormData();
                formData.append('task_id', taskId);

                const res = await fetch('/plan/update-task', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                });

                const data = await res.json();
                if (data.success) {
                    if (data.task.trang_thai === 'da_hoan_thanh') {
                        if (titleEl) titleEl.style.textDecoration = 'line-through';
                        if (titleEl) titleEl.style.opacity = '0.6';
                    } else {
                        if (titleEl) titleEl.style.textDecoration = 'none';
                        if (titleEl) titleEl.style.opacity = '1';
                    }
                }
            } catch (err) {
                console.error("Lỗi cập nhật nhiệm vụ", err);
            }
        });
    });

    // 5. Tự động ẩn thông báo Flash sau 5 giây
    const alerts = document.querySelectorAll('.alert');
    if (alerts.length > 0) {
        setTimeout(() => {
            alerts.forEach(a => {
                a.style.transition = 'opacity 0.5s ease';
                a.style.opacity = '0';
                setTimeout(() => a.remove(), 500);
            });
        }, 5000);
    }
});
