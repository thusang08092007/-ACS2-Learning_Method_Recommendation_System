<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\AdminModel;
use App\Models\StudyMethod;
use App\Models\Subject;
use App\Models\Comment;
use App\Models\User;

/**
 * Controller Quản trị viên hệ thống (Admin Actor)
 * Tuân thủ: Phân quyền quản trị (NFR-08), Dữ liệu thống kê ẩn danh (NFR-13, NFR-41, FR-A08),
 * Cấu hình không sửa mã nguồn (NFR-32, NFR-35, FR-A02..A10)
 */
class AdminController extends Controller {
    private AdminModel $adminModel;
    private StudyMethod $methodModel;
    private Subject $subjectModel;
    private Comment $commentModel;
    private User $userModel;

    public function __construct() {
        parent::__construct();
        // Kiểm tra quyền Quản trị viên cho toàn bộ controller (NFR-08)
        $this->requireAdmin();

        $this->adminModel = new AdminModel();
        $this->methodModel = new StudyMethod();
        $this->subjectModel = new Subject();
        $this->commentModel = new Comment();
        $this->userModel = new User();
    }

    /**
     * Dashboard Quản trị viên: Thống kê tổng hợp ẩn danh (FR-A08, NFR-13, NFR-41)
     */
    public function dashboard(): void {
        $overviewStats = $this->adminModel->getAnonymousOverviewStats();
        $methodStats = $this->adminModel->getMethodRecommendationStats();
        $behaviorAverages = $this->adminModel->getAnonymousBehaviorAverages();

        $this->view('admin/dashboard', [
            'pageTitle'        => 'Bảng điều khiển Quản trị viên (Thống kê ẩn danh)',
            'overview'         => $overviewStats,
            'methodStats'      => $methodStats,
            'behaviorAverages' => $behaviorAverages
        ], 'admin');
    }

    /**
     * Quản lý phương pháp học tập (FR-A02, NFR-35)
     */
    public function methods(): void {
        $methods = $this->methodModel->getAll();
        $this->view('admin/methods', [
            'pageTitle' => 'Quản lý phương pháp học tập',
            'methods'   => $methods
        ], 'admin');
    }

    public function saveMethod(): void {
        if (!$this->validateCsrf()) return;

        $id = $this->getPost('id') ? (int)$this->getPost('id') : null;
        $data = [
            ':ma'            => strtoupper(trim($this->getPost('ma_phuong_phap'))),
            ':ten'           => trim($this->getPost('ten_phuong_phap')),
            ':mo_ta_ngan'    => trim($this->getPost('mo_ta_ngan')),
            ':mo_ta_chi_tiet'=> trim($this->getPost('mo_ta_chi_tiet')),
            ':dac_diem'      => trim($this->getPost('dac_diem')),
            ':cach_ap_dung'  => trim($this->getPost('cach_ap_dung')),
            ':uu_diem'       => trim($this->getPost('uu_diem')),
            ':han_che'       => trim($this->getPost('han_che')),
            ':icon'          => trim($this->getPost('icon') ?: 'lightbulb'),
            ':trang_thai'    => (int)$this->getPost('trang_thai', 1)
        ];

        $this->methodModel->saveMethod($data, $id);
        $this->setFlash('success', 'Đã lưu thông tin phương pháp học tập thành công.');
        $this->redirect('/admin/methods');
    }

    public function deleteMethod(): void {
        if (!$this->validateCsrf()) return;
        $id = (int)$this->getPost('id');
        $this->methodModel->deleteById($id);
        $this->setFlash('success', 'Đã xóa phương pháp học tập.');
        $this->redirect('/admin/methods');
    }

    /**
     * Quản lý môn học (FR-A03, NFR-35)
     */
    public function subjects(): void {
        $subjects = $this->subjectModel->getAllSubjects();
        $this->view('admin/subjects', [
            'pageTitle' => 'Quản lý danh mục môn học',
            'subjects'  => $subjects
        ], 'admin');
    }

    public function saveSubject(): void {
        if (!$this->validateCsrf()) return;

        $id = $this->getPost('id') ? (int)$this->getPost('id') : null;
        $data = [
            ':ma'         => strtoupper(trim($this->getPost('ma_mon'))),
            ':ten'        => trim($this->getPost('ten_mon')),
            ':mo_ta'      => trim($this->getPost('mo_ta')),
            ':icon'       => trim($this->getPost('icon') ?: 'book'),
            ':thu_tu'     => (int)$this->getPost('thu_tu', 0),
            ':trang_thai' => (int)$this->getPost('trang_thai', 1)
        ];

        $this->subjectModel->saveSubject($data, $id);
        $this->setFlash('success', 'Đã cập nhật môn học thành công.');
        $this->redirect('/admin/subjects');
    }

    public function questions(): void {
        $this->view('admin/questions', [
            'pageTitle' => 'Quản lý câu hỏi đánh giá',
            'questions' => $this->adminModel->getAllQuestions(),
            'groups'    => $this->adminModel->getBehaviorGroups()
        ], 'admin');
    }

    public function saveQuestion(): void {
        if (!$this->validateCsrf()) return;

        $id = $this->getPost('id') ? (int)$this->getPost('id') : null;
        $groupId = (int)$this->getPost('nhom_hanh_vi_id');
        $content = trim((string)$this->getPost('noi_dung_cau_hoi'));
        $groups = array_column($this->adminModel->getBehaviorGroups(), 'id');

        if ($content === '' || !in_array($groupId, array_map('intval', $groups), true)) {
            $this->setFlash('danger', 'Vui lòng nhập nội dung và chọn nhóm hành vi hợp lệ.');
            $this->redirect('/admin/questions');
        }

        $this->adminModel->saveQuestion([
            ':nhom_id'   => $groupId,
            ':noi_dung'  => $content,
            ':thu_tu'    => (int)$this->getPost('thu_tu', 0),
            ':trang_thai'=> (int)$this->getPost('trang_thai', 1) === 1 ? 1 : 0
        ], $id);

        $this->setFlash('success', 'Đã lưu câu hỏi đánh giá.');
        $this->redirect('/admin/questions');
    }

    /**
     * Quản lý tài khoản người dùng (FR-A06)
     */
    public function users(): void {
        $users = $this->userModel->getAllUsersWithStats();
        $this->view('admin/users', [
            'pageTitle' => 'Quản lý tài khoản người dùng',
            'users'     => $users
        ], 'admin');
    }

    public function toggleUser(): void {
        if (!$this->validateCsrf()) return;
        $id = (int)$this->getPost('id');

        if ($id === $this->userId()) {
            $this->setFlash('danger', 'Bạn không thể tự khóa tài khoản quản trị của chính mình.');
            $this->redirect('/admin/users');
        }

        $this->userModel->toggleStatus($id);
        $this->setFlash('success', 'Đã thay đổi trạng thái hoạt động của tài khoản.');
        $this->redirect('/admin/users');
    }

    /**
     * Kiểm duyệt bài viết và bình luận (xem lại bình luận bị ẩn tự động) (FR-A07, UC-30)
     */
    public function moderation(): void {
        $hiddenComments = $this->commentModel->getPendingModerationComments();
        $this->view('admin/moderation', [
            'pageTitle'      => 'Kiểm duyệt nội dung & Bình luận bị tự động ẩn',
            'hiddenComments' => $hiddenComments
        ], 'admin');
    }

    public function moderationAction(): void {
        if (!$this->validateCsrf()) return;
        $commentId = (int)$this->getPost('comment_id');
        $action = (string)$this->getPost('action'); // restore, delete, hide

        $this->commentModel->updateModerationStatus($commentId, $action);
        $this->setFlash('success', 'Đã xử lý bình luận kiểm duyệt thành công.');
        $this->redirect('/admin/moderation');
    }

    /**
     * Quản lý danh sách từ ngữ tục (FR-A10, NFR-32)
     */
    public function profanity(): void {
        $words = $this->adminModel->getAllProfanities();
        $this->view('admin/profanity', [
            'pageTitle' => 'Quản lý danh sách từ ngữ tục lọc tự động',
            'words'     => $words
        ], 'admin');
    }

    public function saveProfanity(): void {
        if (!$this->validateCsrf()) return;
        $word = (string)$this->getPost('tu_ngu');

        if (!empty(trim($word))) {
            $this->adminModel->addProfanity($word);
            $this->setFlash('success', 'Đã thêm từ ngữ vào danh sách lọc tự động.');
        }
        $this->redirect('/admin/profanity');
    }

    public function deleteProfanity(): void {
        if (!$this->validateCsrf()) return;
        $id = (int)$this->getPost('id');
        $this->adminModel->deleteProfanity($id);
        $this->setFlash('success', 'Đã xóa từ ngữ khỏi danh sách lọc.');
        $this->redirect('/admin/profanity');
    }

    /**
     * Quản lý luật đề xuất và trọng số (FR-A05, NFR-32)
     */
    public function rules(): void {
        $rules = $this->adminModel->getAllRules();
        $subjects = $this->subjectModel->getActive();
        $methods = $this->methodModel->getActive();

        $this->view('admin/rules', [
            'pageTitle' => 'Cấu hình luật đề xuất & Trọng số chấm điểm',
            'rules'     => $rules,
            'subjects'  => $subjects,
            'methods'   => $methods
        ], 'admin');
    }

    public function saveRule(): void {
        if (!$this->validateCsrf()) return;

        $id = $this->getPost('id') ? (int)$this->getPost('id') : null;
        $name = trim((string)$this->getPost('ten_luat'));
        $groupId = (int)$this->getPost('nhom_hanh_vi_id');
        $methodId = (int)$this->getPost('phuong_phap_id');
        $operator = (string)$this->getPost('toan_tu');
        $threshold = $this->getPost('nguong_diem');
        $explanation = trim((string)$this->getPost('giai_thich_mac_dinh'));

        if (
            $name === ''
            || $groupId < 1
            || $methodId < 1
            || !in_array($operator, ['<', '<=', '>', '>=', '=='], true)
            || !is_numeric($threshold)
            || $explanation === ''
        ) {
            $this->setFlash('danger', 'Vui lòng điền đầy đủ thông tin luật đề xuất hợp lệ.');
            $this->redirect('/admin/rules');
        }

        $subjectId = $this->getPost('mon_hoc_id');
        $this->adminModel->saveRule([
            ':ten'     => $name,
            ':mo_ta'   => trim((string)$this->getPost('mo_ta')),
            ':mon_id'  => $subjectId !== null && $subjectId !== '' ? (int)$subjectId : null,
            ':nhom_id' => $groupId,
            ':op'      => $operator,
            ':nguong'  => (float)$threshold,
            ':pp_id'   => $methodId,
            ':diem'    => (float)$this->getPost('diem_thuong', 0),
            ':gt'      => $explanation,
            ':st'      => (int)$this->getPost('trang_thai', 1) === 1 ? 1 : 0
        ], $id);

        $this->setFlash('success', 'Đã lưu luật đề xuất.');
        $this->redirect('/admin/rules');
    }

    /**
     * Xuất báo cáo dữ liệu tổng hợp ẩn danh (FR-A09, NFR-13)
     */
    public function exportReport(): void {
        $overviewStats = $this->adminModel->getAnonymousOverviewStats();
        $methodStats = $this->adminModel->getMethodRecommendationStats();
        $behaviorAverages = $this->adminModel->getAnonymousBehaviorAverages();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=BaoCao_TongHop_AnDanh_' . date('Ymd_His') . '.csv');

        $output = fopen('php://output', 'w');
        // Thêm BOM UTF-8 để mở tiếng Việt không lỗi font trong Excel
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        fputcsv($output, ['BÁO CÁO THỐNG KÊ TỔNG HỢP ẨN DANH - HỆ THỐNG GỢI Ý PHƯƠNG PHÁP HỌC TẬP']);
        fputcsv($output, ['Thời điểm xuất:', date('d/m/Y H:i:s')]);
        fputcsv($output, []);

        fputcsv($output, ['--- TỔNG QUAN CHỈ SỐ ---']);
        foreach ($overviewStats as $key => $val) {
            fputcsv($output, [$key, $val]);
        }
        fputcsv($output, []);

        fputcsv($output, ['--- THỐNG KÊ ĐỀ XUẤT PHƯƠNG PHÁP TOP 1 ---']);
        fputcsv($output, ['Phương pháp', 'Số lượt đề xuất Top 1']);
        foreach ($methodStats as $ms) {
            fputcsv($output, [$ms['ten_phuong_phap'], $ms['so_lan_de_xuat_top1']]);
        }
        fputcsv($output, []);

        fputcsv($output, ['--- ĐIỂM TRUNG BÌNH CÁC NHÓM HÀNH VI TOÀN HỆ THỐNG ---']);
        fputcsv($output, ['Nhóm hành vi', 'Mã nhóm', 'Điểm trung bình (thang 5)', 'Điểm phần trăm']);
        foreach ($behaviorAverages as $ba) {
            fputcsv($output, [$ba['ten_nhom'], $ba['ma_nhom'], $ba['diem_tb_toan_he_thong'], $ba['diem_pct_toan_he_thong'] . '%']);
        }

        fclose($output);
        exit;
    }
}
