<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Assessment;
use App\Models\Subject;
use App\Services\WeightedScoringService;

/**
 * Controller Đánh giá hành vi học tập và Đề xuất phương pháp
 * Tuân thủ: FR-H04, FR-H05, FR-H06, FR-H07, FR-H09, NFR-02, NFR-17, NFR-26, NFR-39
 */
class AssessmentController extends Controller {
    private Assessment $assessmentModel;
    private Subject $subjectModel;
    private WeightedScoringService $scoringService;

    public function __construct() {
        parent::__construct();
        $this->assessmentModel = new Assessment();
        $this->subjectModel = new Subject();
        $this->scoringService = new WeightedScoringService();
    }

    /**
     * Bước 1: Chọn môn học và mục tiêu học tập trước khi làm khảo sát (FR-H04, UC-10)
     */
    public function start(): void {
        $this->requireLogin();
        $subjects = $this->subjectModel->getActive();
        $user = $this->auth();

        $this->view('assessment/start', [
            'pageTitle' => 'Khởi đầu đánh giá hành vi học tập cá nhân hóa',
            'subjects'  => $subjects,
            'user'      => $user
        ]);
    }

    /**
     * Bước 2: Làm bài đánh giá trắc nghiệm hành vi (FR-H05, NFR-17)
     */
    public function quiz(): void {
        $this->requireLogin();

        $monHocId = (int)$this->getQuery('mon_hoc_id');
        $mucTieu = $this->getQuery('muc_tieu');

        if (!$monHocId || empty($mucTieu)) {
            $this->setFlash('warning', 'Vui lòng chọn môn học và xác định mục tiêu học tập trước khi bắt đầu làm bài trắc nghiệm.');
            $this->redirect('/assessment');
        }

        $subject = $this->subjectModel->findById($monHocId);
        if (!$subject) {
            $this->setFlash('danger', 'Môn học không tồn tại.');
            $this->redirect('/assessment');
        }

        $groupedQuestions = $this->assessmentModel->getQuestionsByGroup();

        $this->view('assessment/quiz', [
            'pageTitle'        => 'Bài trắc nghiệm đánh giá hành vi học tập',
            'subject'          => $subject,
            'mucTieu'          => $mucTieu,
            'groupedQuestions' => $groupedQuestions
        ]);
    }

    /**
     * Bước 3: Xử lý nộp bài, tính điểm trọng số và đề xuất phương pháp (FR-H06, FR-H07, NFR-02, NFR-26)
     */
    public function submit(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;

        $monHocId = (int)$this->getPost('mon_hoc_id');
        $mucTieu = (string)$this->getPost('muc_tieu');
        $answers = $this->getPost('answers', []);

        if (!$monHocId || empty($answers)) {
            $this->setFlash('danger', 'Vui lòng trả lời đầy đủ tất cả các câu hỏi trắc nghiệm.');
            $this->redirect('/assessment');
        }

        // 1. Tính điểm trung bình và % của 6 nhóm hành vi (NFR-02: Hoàn tất < 3 giây)
        $behaviorScores = $this->scoringService->calculateBehaviorScores($answers);

        // 2. Thuật toán Weighted Scoring + Rule-based engine
        $rankedMethods = $this->scoringService->rankMethods($behaviorScores, $monHocId);

        // 3. Lưu trọn vẹn trong một giao dịch MySQL (Transaction - NFR-26)
        $baiDanhGiaId = $this->assessmentModel->saveAssessment(
            $this->userId(),
            $monHocId,
            $mucTieu,
            $answers,
            $behaviorScores,
            $rankedMethods
        );

        $this->setFlash('success', 'Đã tính toán xong kết quả đánh giá hành vi và tìm ra phương pháp học tập tối ưu!');
        $this->redirect("/assessment/result?id={$baiDanhGiaId}");
    }

    /**
     * Bước 4: Xem kết quả đánh giá và danh sách phương pháp đề xuất (FR-H06, FR-H07, NFR-39)
     */
    public function result(): void {
        $this->requireLogin();
        $id = (int)$this->getQuery('id');

        $assessment = $this->assessmentModel->getAssessmentDetail($id);
        if (!$assessment) {
            $this->setFlash('danger', 'Không tìm thấy bài đánh giá yêu cầu.');
            $this->redirect('/assessment');
        }

        // Kiểm tra quyền sở hữu (NFR-09)
        $this->checkOwnership((int)$assessment['nguoi_dung_id']);

        $this->view('assessment/result', [
            'pageTitle'  => 'Kết quả đánh giá hành vi & Phương pháp đề xuất',
            'assessment' => $assessment
        ]);
    }

    /**
     * Lịch sử các lần đánh giá (FR-H09)
     */
    public function history(): void {
        $this->requireLogin();
        $history = $this->assessmentModel->getUserHistory($this->userId());

        $this->view('assessment/history', [
            'pageTitle' => 'Lịch sử đánh giá hành vi học tập',
            'history'   => $history
        ]);
    }
}
