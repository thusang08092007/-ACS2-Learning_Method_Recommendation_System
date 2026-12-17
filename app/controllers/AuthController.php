<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\PasswordReset;
use App\Models\User;

/**
 * Controller Xác thực và Quản lý tài khoản người dùng
 * Tuân thủ: Mật khẩu băm Bcrypt (NFR-07), Bảo vệ CSRF (NFR-10), Quyền xóa tài khoản (NFR-14, FR-H03)
 */
class AuthController extends Controller {
    private User $userModel;
    private PasswordReset $passwordResetModel;

    public function __construct() {
        parent::__construct();
        $this->userModel = new User();
        $this->passwordResetModel = new PasswordReset();
    }

    /**
     * Giao diện đăng nhập (FR-K04, UC-05)
     */
    public function login(): void {
        if ($this->isLoggedIn()) {
            $this->redirect($this->isAdmin() ? '/admin' : '/assessment');
        }
        $this->view('auth/login', ['pageTitle' => 'Đăng nhập tài khoản']);
    }

    /**
     * Xử lý đăng nhập
     */
    public function postLogin(): void {
        if (!$this->validateCsrf()) return;

        $email = $this->getPost('email');
        $password = $this->getPost('password');

        if (empty($email) || empty($password)) {
            $this->setFlash('danger', 'Vui lòng nhập đầy đủ email và mật khẩu.');
            $this->redirect('/login');
        }

        $user = $this->userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['mat_khau'])) {
            $this->setFlash('danger', 'Email hoặc mật khẩu không chính xác.');
            $this->redirect('/login');
        }

        if ($user['trang_thai'] === 'bi_khoa') {
            $this->setFlash('danger', 'Tài khoản của bạn hiện đang bị tạm khóa. Vui lòng liên hệ quản trị viên.');
            $this->redirect('/login');
        }

        if (!session_regenerate_id(true)) {
            error_log('[Authentication] Failed to regenerate the session ID after login.');
            $this->setFlash('danger', 'Không thể tạo phiên đăng nhập an toàn. Vui lòng thử lại.');
            $this->redirect('/login');
        }

        // Lưu thông tin phiên làm việc an toàn
        unset($user['mat_khau']);
        $_SESSION['user'] = $user;
        $_SESSION['LAST_ACTIVITY'] = time();

        $this->setFlash('success', "Chào mừng bạn trở lại, {$user['ho_ten']}!");

        // Điều hướng sau đăng nhập
        $redirectUrl = $_SESSION['redirect_after_login'] ?? ($user['vai_tro'] === 'quan_tri_vien' ? '/admin' : '/assessment');
        unset($_SESSION['redirect_after_login']);
        if (
            !is_string($redirectUrl)
            || !preg_match('#\A/[a-zA-Z0-9/?=&%_.~-]*\z#', $redirectUrl)
            || str_starts_with($redirectUrl, '//')
        ) {
            $redirectUrl = $user['vai_tro'] === 'quan_tri_vien' ? '/admin' : '/assessment';
        }
        $this->redirect($redirectUrl);
    }

    /**
     * Giao diện đăng ký (FR-K03, UC-04, NFR-14: Thông báo thu thập dữ liệu)
     */
    public function register(): void {
        if ($this->isLoggedIn()) {
            $this->redirect('/');
        }
        $this->view('auth/register', ['pageTitle' => 'Đăng ký tài khoản học tập']);
    }

    /**
     * Xử lý đăng ký tài khoản
     */
    public function postRegister(): void {
        if (!$this->validateCsrf()) return;

        $hoTen = $this->getPost('ho_ten');
        $email = $this->getPost('email');
        $password = $this->getPost('password');
        $passwordConfirm = $this->getPost('password_confirm');
        $dongY = $this->getPost('dong_y_thu_thap');

        if (empty($hoTen) || empty($email) || empty($password)) {
            $this->setFlash('danger', 'Vui lòng điền đầy đủ các thông tin bắt buộc.');
            $this->redirect('/register');
        }

        if (!$dongY) {
            $this->setFlash('warning', 'Bạn cần đọc và đồng ý với Điều khoản thu thập dữ liệu phục vụ nghiên cứu & gợi ý học tập để tiếp tục (NFR-14).');
            $this->redirect('/register');
        }

        if ($password !== $passwordConfirm) {
            $this->setFlash('danger', 'Xác nhận mật khẩu không trùng khớp.');
            $this->redirect('/register');
        }

        if (strlen($password) < 6) {
            $this->setFlash('danger', 'Mật khẩu phải có độ dài tối thiểu từ 6 ký tự.');
            $this->redirect('/register');
        }

        if ($this->userModel->findByEmail($email)) {
            $this->setFlash('danger', 'Email này đã được đăng ký trên hệ thống.');
            $this->redirect('/register');
        }

        $userId = $this->userModel->register($hoTen, $email, $password, true);

        if ($userId) {
            if (!session_regenerate_id(true)) {
                error_log('[Authentication] Failed to regenerate the session ID after registration.');
                $this->setFlash('danger', 'Tài khoản đã được tạo nhưng không thể tạo phiên đăng nhập an toàn. Vui lòng đăng nhập.');
                $this->redirect('/login');
            }

            $newUser = $this->userModel->findById($userId);
            unset($newUser['mat_khau']);
            $_SESSION['user'] = $newUser;
            $_SESSION['LAST_ACTIVITY'] = time();

            $this->setFlash('success', 'Đăng ký tài khoản thành công! Hãy bắt đầu làm bài khảo sát để khám phá phương pháp học tập tối ưu cho bạn.');
            $this->redirect('/assessment');
        } else {
            $this->setFlash('danger', 'Không thể tạo tài khoản. Vui lòng thử lại sau.');
            $this->redirect('/register');
        }
    }

    /**
     * Đăng xuất
     */
    public function logout(): void {
        unset($_SESSION['user']);
        session_destroy();
        session_start();
        $this->setFlash('info', 'Bạn đã đăng xuất an toàn khỏi hệ thống.');
        $this->redirect('/login');
    }

    /**
     * Xem hồ sơ cá nhân (FR-H01)
     */
    public function profile(): void {
        $this->requireLogin();
        $user = $this->userModel->findById($this->userId());
        $this->view('auth/profile', [
            'pageTitle' => 'Hồ sơ người dùng & Thiết lập',
            'user'      => $user
        ]);
    }

    /**
     * Cập nhật hồ sơ (môn học quan tâm, mục tiêu) (FR-H01)
     */
    public function updateProfile(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;

        $hoTen = $this->getPost('ho_ten');
        $monHoc = $this->getPost('mon_hoc_quan_tam');
        $mucTieu = $this->getPost('muc_tieu_hoc_tap');

        $this->userModel->updateProfile($this->userId(), $hoTen, $monHoc, $mucTieu);

        // Cập nhật lại session
        $_SESSION['user']['ho_ten'] = $hoTen;
        $_SESSION['user']['mon_hoc_quan_tam'] = $monHoc;
        $_SESSION['user']['muc_tieu_hoc_tap'] = $mucTieu;

        $this->setFlash('success', 'Hồ sơ cá nhân đã được cập nhật thành công.');
        $this->redirect('/profile');
    }

    /**
     * Đổi mật khẩu (FR-H02)
     */
    public function changePassword(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;

        $currentPw = $this->getPost('current_password');
        $newPw = $this->getPost('new_password');
        $confirmPw = $this->getPost('confirm_password');

        $user = $this->userModel->findById($this->userId());

        if (!password_verify($currentPw, $user['mat_khau'])) {
            $this->setFlash('danger', 'Mật khẩu hiện tại không đúng.');
            $this->redirect('/profile');
        }

        if ($newPw !== $confirmPw) {
            $this->setFlash('danger', 'Mật khẩu mới và xác nhận mật khẩu không trùng khớp.');
            $this->redirect('/profile');
        }

        if (strlen($newPw) < 6) {
            $this->setFlash('danger', 'Mật khẩu mới phải có tối thiểu 6 ký tự.');
            $this->redirect('/profile');
        }

        $this->userModel->updatePassword($this->userId(), $newPw);
        $this->setFlash('success', 'Đổi mật khẩu thành công!');
        $this->redirect('/profile');
    }

    /**
     * Xóa tài khoản và toàn bộ dữ liệu cá nhân (FR-H03, NFR-14)
     */
    public function deleteAccount(): void {
        $this->requireLogin();
        if (!$this->validateCsrf()) return;

        $confirmText = $this->getPost('confirm_delete');
        if ($confirmText !== 'XOA TAI KHOAN') {
            $this->setFlash('danger', 'Bạn cần nhập chính xác cụm từ xác nhận để thực hiện xóa tài khoản.');
            $this->redirect('/profile');
        }

        $uid = $this->userId();
        $deleted = $this->userModel->deleteAccount($uid);

        if ($deleted) {
            unset($_SESSION['user']);
            session_destroy();
            session_start();
            $this->setFlash('info', 'Tài khoản và toàn bộ dữ liệu liên quan của bạn đã được xóa vĩnh viễn khỏi hệ thống theo yêu cầu.');
            $this->redirect('/');
        } else {
            $this->setFlash('danger', 'Đã xảy ra lỗi khi xóa tài khoản. Vui lòng thử lại sau.');
            $this->redirect('/profile');
        }
    }

    /**
     * Khôi phục mật khẩu (FR-K05)
     */
    public function forgotPassword(): void {
        $this->view('auth/forgot_password', ['pageTitle' => 'Khôi phục mật khẩu']);
    }

    public function postForgotPassword(): void {
        if (!$this->validateCsrf()) return;

        $email = $this->getPost('email');
        if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $user = $this->userModel->findByEmail($email);
            if ($user) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $this->passwordResetModel->createResetToken($user['email'], $tokenHash);

                if (!$this->sendPasswordResetEmail($user['email'], $token)) {
                    $this->passwordResetModel->removeResetToken($tokenHash);
                    error_log('[Password Reset] PHP mail() could not accept the reset email.');
                }
            }
        }

        // Keep the response identical whether or not the submitted email exists.
        $this->setFlash('info', 'Nếu email khớp với tài khoản, bạn sẽ nhận được hướng dẫn đặt lại mật khẩu. Vui lòng kiểm tra hộp thư.');
        $this->redirect('/forgot-password');
    }

    public function resetPassword(): void {
        $token = $this->getQuery('token');
        $isValidToken = is_string($token)
            && preg_match('/\A[a-f0-9]{64}\z/i', $token) === 1
            && $this->passwordResetModel->hasValidToken(hash('sha256', $token));

        $this->view('auth/reset_password', [
            'pageTitle'    => 'Đặt lại mật khẩu',
            'token'        => $isValidToken ? $token : '',
            'isValidToken' => $isValidToken
        ]);
    }

    public function postResetPassword(): void {
        if (!$this->validateCsrf()) return;

        $token = $this->getPost('token');
        $password = $this->getPost('password');
        $passwordConfirm = $this->getPost('password_confirm');

        if (
            !is_string($token)
            || preg_match('/\A[a-f0-9]{64}\z/i', $token) !== 1
            || !is_string($password)
            || !is_string($passwordConfirm)
            || strlen($password) < 6
            || $password !== $passwordConfirm
        ) {
            $this->setFlash('danger', 'Liên kết không hợp lệ hoặc mật khẩu chưa đáp ứng yêu cầu.');
            $this->redirect('/reset-password');
        }

        if (!$this->passwordResetModel->resetPassword(hash('sha256', $token), $password)) {
            $this->setFlash('danger', 'Liên kết đặt lại mật khẩu đã hết hạn hoặc không hợp lệ. Vui lòng yêu cầu liên kết mới.');
            $this->redirect('/forgot-password');
        }

        $this->setFlash('success', 'Mật khẩu đã được đặt lại. Vui lòng đăng nhập bằng mật khẩu mới.');
        $this->redirect('/login');
    }

    private function sendPasswordResetEmail(string $email, string $token): bool {
        if (!function_exists('mail')) {
            error_log('[Password Reset] PHP mail() is unavailable.');
            return false;
        }

        $from = getenv('MAIL_FROM') ?: '';
        if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
            error_log('[Password Reset] MAIL_FROM is missing or invalid.');
            return false;
        }

        $resetUrl = url('reset-password?token=' . rawurlencode($token));
        $subject = '=?UTF-8?B?' . base64_encode('Đặt lại mật khẩu SmartStudy') . '?=';
        $body = "Xin chào,\n\n"
            . "Bạn vừa yêu cầu đặt lại mật khẩu SmartStudy. Mở liên kết sau trong vòng 1 giờ:\n"
            . $resetUrl
            . "\n\nNếu bạn không yêu cầu thao tác này, hãy bỏ qua email.\n";
        $headers = [
            'From: SmartStudy <' . $from . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit'
        ];

        $mailWarning = null;
        set_error_handler(function ($severity, $message) use (&$mailWarning) {
            $mailWarning = $message;
            return true;
        }, E_WARNING);

        try {
            $sent = mail($email, $subject, $body, implode("\r\n", $headers));
        } finally {
            restore_error_handler();
        }

        if (!$sent || $mailWarning !== null) {
            error_log('[Password Reset] PHP mail() failed: ' . ($mailWarning ?: 'mail() returned false.'));
            return false;
        }

        return true;
    }
}
