<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\StudyMethod;
use App\Models\Subject;
use App\Models\Post;

/**
 * Controller Trang chủ và Khách truy cập (Guest Actor)
 * Đáp ứng: FR-K01, FR-K02, FR-K06, UC-01, UC-02, UC-03
 */
class HomeController extends Controller {
    private StudyMethod $methodModel;
    private Subject $subjectModel;
    private Post $postModel;

    public function __construct() {
        parent::__construct();
        $this->methodModel = new StudyMethod();
        $this->subjectModel = new Subject();
        $this->postModel = new Post();
    }

    /**
     * Trang chủ giới thiệu hệ thống (FR-K01)
     */
    public function index(): void {
        $methods = $this->methodModel->getActive();
        $subjects = $this->subjectModel->getActive();
        $recentPosts = $this->postModel->getPosts(null, null, null, 1, 3);

        $this->view('home/index', [
            'pageTitle'   => 'Trang chủ - Hệ thống gợi ý phương pháp học tập cá nhân hóa',
            'methods'     => $methods,
            'subjects'    => $subjects,
            'recentPosts' => $recentPosts
        ]);
    }

    /**
     * Danh mục các phương pháp học tập (FR-K02)
     */
    public function methods(): void {
        $methods = $this->methodModel->getActive();
        $this->view('home/methods', [
            'pageTitle' => 'Danh mục phương pháp học tập khoa học',
            'methods'   => $methods
        ]);
    }

    /**
     * Chi tiết một phương pháp học tập (FR-K02)
     */
    public function methodDetail(): void {
        $code = $this->getQuery('code');
        $id = (int)$this->getQuery('id');

        $method = null;
        if ($code) {
            $method = $this->methodModel->getByCode($code);
        } elseif ($id) {
            $method = $this->methodModel->findById($id);
        }

        if (!$method) {
            $this->setFlash('danger', 'Không tìm thấy phương pháp học tập yêu cầu.');
            $this->redirect('/methods');
        }

        $compatibleSubjects = $this->methodModel->getCompatibleSubjects((int)$method['id']);

        $this->view('home/detail', [
            'pageTitle'          => $method['ten_phuong_phap'] . ' - Hướng dẫn chi tiết',
            'method'             => $method,
            'compatibleSubjects' => $compatibleSubjects
        ]);
    }
}
