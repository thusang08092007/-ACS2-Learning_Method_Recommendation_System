<?php
namespace App\Core;

/**
 * Lớp Controller cơ sở (Base Controller)
 * Đảm nhiệm: Kiểm tra Session, CSRF, Phân quyền Role & Quyền sở hữu (Ownership - NFR-08, NFR-09)
 */
abstract class Controller {
    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Kiểm tra hết hạn phiên không hoạt động (NFR-06: 2 giờ)
        $config = require APP_ROOT . '/config/config.php';
        $sessionLifetime = $config['app']['session_time'] ?? 7200;

        if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $sessionLifetime)) {
            session_unset();
            session_destroy();
            session_start();
            $this->setFlash('warning', 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại.');
        }
        $_SESSION['LAST_ACTIVITY'] = time();
    }

    /**
     * Render view
     */
    protected function view(string $viewPath, array $data = [], ?string $layout = 'main'): void {
        View::render($viewPath, $data, $layout);
    }

    /**
     * Trả về phản hồi JSON
     */
    protected function json(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Chuyển hướng trang
     */
    protected function redirect(string $path): void {
        $url = strpos($path, 'http') === 0 ? $path : url($path);
        if (preg_match('~^//|^\\\\\\\\~', $path)) {
            $url = url('/');
        }
        header("Location: {$url}");
        exit;
    }

    /**
     * Lấy dữ liệu POST an toàn
     */
    protected function getPost(?string $key = null, $default = null) {
        if ($key === null) {
            return $_POST;
        }
        return isset($_POST[$key]) ? (is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key]) : $default;
    }

    /**
     * Lấy dữ liệu GET an toàn
     */
    protected function getQuery(?string $key = null, $default = null) {
        if ($key === null) {
            return $_GET;
        }
        return isset($_GET[$key]) ? (is_string($_GET[$key]) ? trim($_GET[$key]) : $_GET[$key]) : $default;
    }

    /**
     * Kiểm tra phương thức HTTP
     */
    protected function isPost(): bool {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    /**
     * Xác thực CSRF Token (NFR-10)
     */
    protected function validateCsrf(): bool {
        $token = $this->getPost('csrf_token') ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'CSRF token không hợp lệ hoặc đã hết hạn.'], 403);
            }
            $this->setFlash('danger', 'Yêu cầu không hợp lệ do lỗi bảo mật CSRF. Vui lòng thử lại.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
            return false;
        }
        return true;
    }

    /**
     * Kiểm tra xem có phải Ajax request
     */
    protected function isAjax(): bool {
        return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);
    }

    /**
     * Thông tin người dùng hiện tại
     */
    protected function auth(): ?array {
        return $_SESSION['user'] ?? null;
    }

    protected function userId(): ?int {
        return $_SESSION['user']['id'] ?? null;
    }

    protected function isLoggedIn(): bool {
        return !empty($_SESSION['user']);
    }

    protected function isAdmin(): bool {
        return $this->isLoggedIn() && ($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri_vien';
    }

    /**
     * Yêu cầu bắt buộc đăng nhập (NFR-06)
     */
    protected function requireLogin(): void {
        if (!$this->isLoggedIn()) {
            $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
            $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';
            $_SESSION['redirect_after_login'] = str_starts_with($path, '/') && !str_starts_with($path, '//')
                ? $path
                : '/';
            $this->setFlash('info', 'Vui lòng đăng nhập để tiếp tục sử dụng chức năng này.');
            $this->redirect('/login');
        }
    }

    /**
     * Yêu cầu quyền quản trị viên (NFR-08)
     */
    protected function requireAdmin(): void {
        $this->requireLogin();
        if (!$this->isAdmin()) {
            $this->setFlash('danger', 'Bạn không có quyền truy cập vào khu vực quản trị.');
            $this->redirect('/');
        }
    }

    /**
     * Kiểm tra quyền sở hữu dữ liệu (Ownership - NFR-09)
     * Đảm bảo Người học chỉ được xem/sửa dữ liệu của chính mình
     */
    protected function checkOwnership(int $resourceOwnerId): void {
        $this->requireLogin();
        // Quản trị viên có thể xem nếu nghiệp vụ cho phép, nhưng người học khác thì bị chặn tuyệt đối
        if ($this->userId() !== $resourceOwnerId && !$this->isAdmin()) {
            http_response_code(403);
            die("Bạn không có quyền truy cập hoặc chỉnh sửa tài nguyên của người dùng khác (Quy tắc NFR-09).");
        }
    }

    /**
     * Quản lý Flash messages
     */
    protected function setFlash(string $type, string $message): void {
        $_SESSION['flash'] = [
            'type'    => $type, // success, danger, warning, info
            'message' => $message
        ];
    }
}
