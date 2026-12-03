<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Post;
use App\Models\Comment;
use App\Models\StudyMethod;
use App\Models\Subject;

/**
 * Controller Không gian Cộng đồng chia sẻ kinh nghiệm học tập
 * Tuân thủ: FR-K06, FR-H18, FR-H19, FR-H20, FR-H21, NFR-01
 */
class CommunityController extends Controller {
    private Post $postModel;
    private Comment $commentModel;
    private StudyMethod $methodModel;
    private Subject $subjectModel;

    public function __construct() {
        parent::__construct();
        $this->postModel = new Post();
        $this->commentModel = new Comment();
        $this->methodModel = new StudyMethod();
        $this->subjectModel = new Subject();
    }

    /**
     * Danh sách bài viết cộng đồng (FR-H19, FR-K06: Khách xem công khai chỉ đọc)
     */
    public function index(): void {
        $methodId = $this->getQuery('method_id') ? (int)$this->getQuery('method_id') : null;
        $subjectId = $this->getQuery('subject_id') ? (int)$this->getQuery('subject_id') : null;
        $keyword = $this->getQuery('q');
        $page = max(1, (int)$this->getQuery('page', 1));

        $posts = $this->postModel->getPosts($methodId, $subjectId, $keyword, $page, 10);
        $methods = $this->methodModel->getActive();
        $subjects = $this->subjectModel->getActive();

        $this->view('community/index', [
            'pageTitle'        => 'Cộng đồng chia sẻ kinh nghiệm áp dụng phương pháp học tập',
            'posts'            => $posts,
            'methods'          => $methods,
            'subjects'         => $subjects,
            'selectedMethod'   => $methodId,
            'selectedSubject'  => $subjectId,
            'keyword'          => $keyword,
            'page'             => $page
        ]);
    }

    /**
     * Chi tiết bài viết và bình luận (FR-H20, FR-H21)
     */
    public function detail(): void {
        $id = (int)$this->getQuery('id');
        $post = $this->postModel->getDetail($id);

        if (!$post) {
            $this->setFlash('danger', 'Không tìm thấy bài viết cộng đồng.');
            $this->redirect('/community');
        }

        $comments = $this->commentModel->getCommentsForPost($id, $this->userId());

        $this->view('community/detail', [
            'pageTitle' => $post['tieu_de'],
            'post'      => $post,
            'comments'  => $comments
        ]);
    }

    /**
     * Giao diện đăng bài chia sẻ mới (FR-H18)
     */
    public function create(): void {
        $this->requireLogin();
        $methods = $this->methodModel->getActive();
        $subjects = $this->subjectModel->getActive();

        $this->view('community/create', [
            'pageTitle' => 'Đăng bài chia sẻ kinh nghiệm học tập',
            'methods'   => $methods,
            'subjects'  => $subjects
        ]);
    }

    /**
     * Xử lý lưu bài viết mới (FR-H18)
     */
    public function store(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;

        $methodId = (int)$this->getPost('phuong_phap_id');
        $tieuDe = (string)$this->getPost('tieu_de');
        $noiDung = (string)$this->getPost('noi_dung');
        $subjectIds = $this->getPost('mon_hoc_ids', []);

        if (!$methodId || empty($tieuDe) || empty($noiDung)) {
            $this->setFlash('danger', 'Vui lòng điền đầy đủ tiêu đề, phương pháp và nội dung bài viết.');
            $this->redirect('/community/create');
        }

        $postId = $this->postModel->createPost($this->userId(), $methodId, $tieuDe, $noiDung, (array)$subjectIds);

        $this->setFlash('success', 'Bài viết chia sẻ kinh nghiệm của bạn đã được đăng thành công lên cộng đồng!');
        $this->redirect("/community/detail?id={$postId}");
    }

    /**
     * Gửi bình luận và lọc từ ngữ tục tự động (FR-H20, FR-H21)
     */
    public function comment(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;

        $postId = (int)$this->getPost('bai_viet_id');
        $content = (string)$this->getPost('noi_dung');

        if (!$postId || empty(trim($content))) {
            $this->setFlash('danger', 'Vui lòng nhập nội dung bình luận.');
            $this->redirect("/community/detail?id={$postId}");
        }

        // Gọi model Comment có tích hợp tự động lọc từ ngữ tục (FR-H21)
        $res = $this->commentModel->addComment($postId, $this->userId(), $content);

        if ($res['is_hidden']) {
            $this->setFlash('warning', $res['message']);
        } else {
            $this->setFlash('success', $res['message']);
        }

        $this->redirect("/community/detail?id={$postId}");
    }

    /**
     * Xóa bài viết
     */
    public function deletePost(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;

        $postId = (int)$this->getPost('post_id');
        $deleted = $this->postModel->deletePost($postId, $this->userId(), $this->isAdmin());

        if ($deleted) {
            $this->setFlash('success', 'Đã xóa bài viết thành công.');
        } else {
            $this->setFlash('danger', 'Bạn không có quyền xóa bài viết này.');
        }

        $this->redirect('/community');
    }
}
