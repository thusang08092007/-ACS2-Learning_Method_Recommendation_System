<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\StudySession;
use App\Models\Subject;
use App\Models\StudyMethod;

/**
 * Controller Phân tích học tập và Gợi ý thích ứng
 * Tuân thủ: FR-H14, FR-H15, FR-H16, FR-H17, NFR-04, NFR-40
 */
class AnalyticsController extends Controller {
    private StudySession $sessionModel;
    private Subject $subjectModel;
    private StudyMethod $methodModel;

    public function __construct() {
        parent::__construct();
        $this->sessionModel = new StudySession();
        $this->subjectModel = new Subject();
        $this->methodModel = new StudyMethod();
    }

    /**
     * Dashboard Phân tích học tập (FR-H15, FR-H16, FR-H17)
     */
    public function index(): void {
        $this->requireLogin();
        $uid = $this->userId();

        $effectiveTimeSlots = $this->sessionModel->getEffectiveTimeSlots($uid);
        $completionRates = $this->sessionModel->getGoalCompletionRates($uid);
        $adaptiveSuggestions = $this->sessionModel->generateAdaptiveSuggestions($uid);
        $recentSessions = $this->sessionModel->getRecentSessions($uid, 10);
        $subjects = $this->subjectModel->getActive();
        $methods = $this->methodModel->getActive();

        $this->view('analytics/index', [
            'pageTitle'           => 'Dashboard Phân tích học tập & Gợi ý thích ứng',
            'effectiveTimeSlots'  => $effectiveTimeSlots,
            'completionRates'     => $completionRates,
            'adaptiveSuggestions' => $adaptiveSuggestions,
            'recentSessions'      => $recentSessions,
            'subjects'            => $subjects,
            'methods'             => $methods
        ]);
    }

    /**
     * Ghi nhận một phiên học mới (FR-H14)
     */
    public function logSession(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;

        $monHocId = (int)$this->getPost('mon_hoc_id');
        $phuongPhapId = $this->getPost('phuong_phap_id') ? (int)$this->getPost('phuong_phap_id') : null;
        $batDau = (string)$this->getPost('thoi_diem_bat_dau');
        $ketThuc = (string)$this->getPost('thoi_diem_ket_thuc');
        $thoiLuong = (int)$this->getPost('thoi_luong_phut');
        $mucDoTapTrung = (int)$this->getPost('muc_do_tap_trung', 4);
        $ghiChu = (string)$this->getPost('ghi_chu');

        if (!$monHocId || empty($batDau) || empty($ketThuc) || $thoiLuong <= 0) {
            $this->setFlash('danger', 'Vui lòng điền đầy đủ môn học, thời gian và thời lượng phiên học hợp lệ.');
            $this->redirect('/analytics');
        }

        $this->sessionModel->logSession(
            $this->userId(),
            $monHocId,
            $phuongPhapId,
            $batDau,
            $ketThuc,
            $thoiLuong,
            $mucDoTapTrung,
            $ghiChu
        );

        $this->setFlash('success', 'Đã ghi nhận phiên học thành công! Dữ liệu phân tích hiệu suất học tập đã được cập nhật.');
        $this->redirect('/analytics');
    }
}
