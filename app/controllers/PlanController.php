<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Plan;
use App\Models\Subject;
use App\Models\StudyMethod;

/**
 * Controller Kế hoạch học tập, Nhiệm vụ và Phản hồi
 * Tuân thủ: FR-H10, FR-H12, FR-H13, NFR-09 (Ownership)
 */
class PlanController extends Controller {
    private Plan $planModel;
    private Subject $subjectModel;
    private StudyMethod $methodModel;

    public function __construct() {
        parent::__construct();
        $this->planModel = new Plan();
        $this->subjectModel = new Subject();
        $this->methodModel = new StudyMethod();
    }

    /**
     * Danh sách kế hoạch học tập của người học (FR-H10)
     */
    public function index(): void {
        $this->requireLogin();
        $plans = $this->planModel->getUserPlans($this->userId());
        $subjects = $this->subjectModel->getActive();
        $methods = $this->methodModel->getActive();

        // Kiểm tra xem có dữ liệu chuyển từ đề xuất sang không
        $presetMethodId = (int)$this->getQuery('method_id');
        $presetSubjectId = (int)$this->getQuery('subject_id');

        $this->view('plan/index', [
            'pageTitle'        => 'Kế hoạch học tập cá nhân hóa',
            'plans'            => $plans,
            'subjects'         => $subjects,
            'methods'          => $methods,
            'presetMethodId'   => $presetMethodId,
            'presetSubjectId'  => $presetSubjectId
        ]);
    }

    /**
     * Tạo kế hoạch học tập mới (FR-H10, FR-H11)
     */
    public function create(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;

        $monHocId = (int)$this->getPost('mon_hoc_id');
        $phuongPhapId = $this->getPost('phuong_phap_id') ? (int)$this->getPost('phuong_phap_id') : null;
        $tieuDe = (string)$this->getPost('tieu_de');
        $loaiKeHoach = (string)$this->getPost('loai_ke_hoach', 'tuan');
        $mucTieu = (string)$this->getPost('muc_tieu');
        $ngayBatDau = (string)$this->getPost('ngay_bat_dau');
        $ngayKetThuc = (string)$this->getPost('ngay_ket_thuc');
        $tasksRaw = $this->getPost('tasks', []);
        $nguonTao = (string)$this->getPost('nguon_tao', 'tu_tao');

        if (empty($tieuDe) || !$monHocId || empty($ngayBatDau) || empty($ngayKetThuc)) {
            $this->setFlash('danger', 'Vui lòng nhập đầy đủ tiêu đề, môn học và khoảng thời gian thực hiện.');
            $this->redirect('/plan');
        }

        // Xử lý danh sách nhiệm vụ
        $tasks = [];
        if (is_array($tasksRaw)) {
            foreach ($tasksRaw as $t) {
                if (is_string($t) && trim($t) !== '') {
                    $tasks[] = ['tieu_de' => trim($t)];
                } elseif (is_array($t) && !empty($t['tieu_de'])) {
                    $tasks[] = $t;
                }
            }
        }

        $planId = $this->planModel->createPlan(
            $this->userId(),
            $monHocId,
            $phuongPhapId,
            $tieuDe,
            $loaiKeHoach,
            $mucTieu,
            $ngayBatDau,
            $ngayKetThuc,
            $tasks,
            $nguonTao
        );

        $this->setFlash('success', 'Đã khởi tạo kế hoạch học tập mới thành công! Hãy nỗ lực hoàn thành từng nhiệm vụ nhé.');
        $this->redirect('/plan');
    }

    /**
     * Đánh dấu hoàn thành / chưa hoàn thành nhiệm vụ (FR-H12)
     */
    public function updateTask(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;

        $taskId = (int)$this->getPost('task_id');

        $result = $this->planModel->toggleTask($taskId, $this->userId());
        if (!$result) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy nhiệm vụ hoặc bạn không có quyền cập nhật.'], 403);
        }

        $this->json(['success' => true, 'task' => $result]);
    }

    /**
     * Gửi phản hồi về mức độ phù hợp của phương pháp (FR-H13)
     */
    public function feedbackMethod(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;

        $methodId = (int)$this->getPost('phuong_phap_id');
        $planId = $this->getPost('ke_hoach_id') ? (int)$this->getPost('ke_hoach_id') : null;
        $rating = (int)$this->getPost('muc_do_hai_long', 5);
        $content = (string)$this->getPost('danh_gia_hieu_qua');

        if (!$methodId || empty($content)) {
            $this->setFlash('danger', 'Vui lòng chọn số sao đánh giá và viết ý kiến nhận xét.');
            $this->redirect('/plan');
        }

        $saved = $this->planModel->saveFeedback($this->userId(), $methodId, $planId, $rating, $content);
        if (!$saved) {
            $this->setFlash('danger', 'Kế hoạch này không thuộc tài khoản của bạn.');
            $this->redirect('/plan');
        }

        $this->setFlash('success', 'Cảm ơn phản hồi quý báu của bạn! Ý kiến này giúp hệ thống ngày càng hoàn thiện gợi ý tốt hơn.');
        $this->redirect('/plan');
    }
}
