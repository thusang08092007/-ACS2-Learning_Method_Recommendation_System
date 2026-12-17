<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Assessment;
use App\Models\StudyMethod;
use App\Services\AiService;

/**
 * Controller Đề xuất phương pháp & Tích hợp AI Service
 * Tuân thủ: Tải không chặn giao diện (NFR-03), Không gửi PII (NFR-12, FR-S01), Hạn mức & Cache (FR-S02, NFR-15)
 */
class RecommendationController extends Controller {
    private Assessment $assessmentModel;
    private StudyMethod $methodModel;
    private AiService $aiService;

    public function __construct() {
        parent::__construct();
        $this->assessmentModel = new Assessment();
        $this->methodModel = new StudyMethod();
        $this->aiService = new AiService();
    }

    /**
     * API Bất đồng bộ: Lấy giải thích lý do đề xuất từ AI (FR-H08, FR-S01..S04, NFR-03)
     * Được gọi bằng AJAX sau khi tải trang kết quả để giao diện hiển thị ngay lập tức không bị đơ
     */
    public function aiExplain(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;
        
        $assessmentId = (int)$this->getPost('assessment_id');
        $methodId = (int)$this->getPost('method_id');

        $assessment = $this->assessmentModel->getAssessmentDetail($assessmentId);
        if (!$assessment) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy bài đánh giá.'], 404);
        }

        // Kiểm tra quyền sở hữu (NFR-09)
        if ((int)$assessment['nguoi_dung_id'] !== $this->userId() && !$this->isAdmin()) {
            $this->json(['success' => false, 'message' => 'Không có quyền truy cập.'], 403);
        }

        $method = $this->methodModel->findById($methodId);
        if (!$method) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy phương pháp.'], 404);
        }

        // Tìm nội dung giải thích dựng sẵn theo luật trong kết quả đã lưu
        $defaultReason = '';
        foreach ($assessment['de_xuat'] as $dx) {
            if ((int)$dx['phuong_phap_id'] === $methodId) {
                $defaultReason = $dx['ly_do_de_xuat'];
                break;
            }
        }

        // Gọi AI Service an toàn (chỉ truyền điểm số và tên môn, không gửi PII - NFR-12)
        $res = $this->aiService->generateExplanation(
            $this->userId(),
            $assessment['ten_mon'],
            $method['ten_phuong_phap'],
            $assessment['diem_nhom'],
            $defaultReason
        );

        $statusCode = $this->aiErrorStatus($res);
        $this->json($res, $statusCode);
    }

    /**
     * API Bất đồng bộ: Nhờ AI gợi ý kế hoạch học tập cá nhân hóa (FR-H11)
     */
    public function aiSuggestPlan(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;

        $subjectName = (string)$this->getPost('subject_name');
        $methodName = (string)$this->getPost('method_name');
        $goal = (string)$this->getPost('goal');
        $days = max(1, min(30, (int)($this->getPost('days') ?: 7)));

        if (empty($subjectName) || empty($methodName)) {
            $this->json(['success' => false, 'message' => 'Dữ liệu đầu vào không hợp lệ.'], 400);
        }

        $result = $this->aiService->suggestStudyPlan($this->userId(), $subjectName, $methodName, $goal, $days);
        $statusCode = $this->aiErrorStatus($result);
        $this->json($result, $statusCode);
    }

    private function aiErrorStatus(array $result): int {
        if (($result['success'] ?? false) === true) {
            return 200;
        }

        return ($result['error_code'] ?? '') === 'AI_QUOTA_EXCEEDED' ? 429 : 503;
    }
}
