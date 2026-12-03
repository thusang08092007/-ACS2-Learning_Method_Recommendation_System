<div class="container quiz-container">
    <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div>
            <a href="<?= url('assessment') ?>" style="color: var(--text-muted); font-size: 0.9rem;">
                <i class="fa-solid fa-arrow-left"></i> Quay lại chọn môn
            </a>
            <h1 style="font-size: 2rem; margin-top: 6px;">Bài trắc nghiệm đánh giá hành vi học tập</h1>
            <div style="color: #a5b4fc; font-size: 0.95rem; margin-top: 4px;">
                Môn học: <strong><?= e($subject['ten_mon']) ?></strong> | Mục tiêu: <em>"<?= e($mucTieu) ?>"</em>
            </div>
        </div>
        <div id="quizProgressText" style="font-weight: 700; color: var(--primary); font-size: 0.95rem;">
            Đã hoàn thành 0/18 câu (0%)
        </div>
    </div>

    <!-- Thanh tiến độ bài làm (NFR-17) -->
    <div class="progress-bar-container">
        <div id="quizProgressFill" class="progress-bar-fill" style="width: 0%;"></div>
    </div>

    <form action="<?= url('assessment/submit') ?>" method="POST" id="quizForm">
        <?= csrf_field() ?>
        <input type="hidden" name="mon_hoc_id" value="<?= (int)$subject['id'] ?>">
        <input type="hidden" name="muc_tieu" value="<?= e($mucTieu) ?>">

        <?php $questionCounter = 1; ?>
        <?php foreach ($groupedQuestions as $group): ?>
            <div style="margin-bottom: 30px;">
                <div style="background: rgba(99, 102, 241, 0.1); border-left: 4px solid var(--primary); padding: 12px 18px; border-radius: 0 var(--radius-md) var(--radius-md) 0; margin-bottom: 20px;">
                    <h3 style="font-size: 1.15rem; color: #ffffff; margin-bottom: 4px;">
                        Nhóm: <?= e($group['ten_nhom']) ?>
                    </h3>
                    <p style="color: var(--text-dim); font-size: 0.85rem; margin: 0;"><?= e($group['mo_ta']) ?></p>
                </div>

                <?php foreach ($group['cau_hoi'] as $q): ?>
                    <div class="question-block">
                        <div class="question-title">
                            <span class="question-num">Câu <?= $questionCounter ?>:</span>
                            <span><?= e($q['noi_dung_cau_hoi']) ?></span>
                        </div>

                        <div class="likert-options">
                            <?php 
                            $likertLabels = [
                                1 => 'Rất không đồng ý',
                                2 => 'Không đồng ý',
                                3 => 'Bình thường',
                                4 => 'Đồng ý',
                                5 => 'Rất đồng ý'
                            ];
                            ?>
                            <?php foreach ($likertLabels as $val => $label): ?>
                                <label class="likert-btn">
                                    <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $val ?>" required>
                                    <div style="font-weight: 700; font-size: 1.1rem; margin-bottom: 2px;"><?= $val ?></div>
                                    <div style="font-size: 0.72rem; line-height: 1.2;"><?= $label ?></div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php $questionCounter++; ?>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 40px; padding: 24px 0; border-top: 1px solid var(--border-glass);">
            <a href="<?= url('assessment') ?>" class="btn btn-outline">
                <i class="fa-solid fa-arrow-left"></i> Chọn lại môn học
            </a>
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fa-solid fa-check"></i> Hoàn thành & Nhận đề xuất phương pháp
            </button>
        </div>
    </form>
</div>
