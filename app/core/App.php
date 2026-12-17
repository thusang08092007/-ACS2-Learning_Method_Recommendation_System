<?php
namespace App\Core;

/**
 * Lớp App đóng vai trò Bộ điều phối và định tuyến (Router & Dispatcher)
 * Xử lý URL thân thiện, điều hướng đến đúng Controller và Action tương ứng
 */
class App {
    protected string $controller = 'HomeController';
    protected string $action = 'index';
    protected array $params = [];

    // Bản đồ định tuyến tùy chỉnh (Friendly Custom Routes)
    protected array $routes = [
        // Trang công khai & Giới thiệu
        'GET /'                     => ['HomeController', 'index'],
        'GET /methods'              => ['HomeController', 'methods'],
        'GET /methods/detail'       => ['HomeController', 'methodDetail'],

        // Xác thực người dùng
        'GET /login'                => ['AuthController', 'login'],
        'POST /login'               => ['AuthController', 'postLogin'],
        'GET /register'             => ['AuthController', 'register'],
        'POST /register'            => ['AuthController', 'postRegister'],
        'GET /logout'               => ['AuthController', 'logout'],
        'GET /forgot-password'      => ['AuthController', 'forgotPassword'],
        'POST /forgot-password'     => ['AuthController', 'postForgotPassword'],
        'GET /reset-password'      => ['AuthController', 'resetPassword'],
        'POST /reset-password'     => ['AuthController', 'postResetPassword'],
        'GET /profile'              => ['AuthController', 'profile'],
        'POST /profile'             => ['AuthController', 'updateProfile'],
        'POST /profile/change-password' => ['AuthController', 'changePassword'],
        'POST /profile/delete-account'  => ['AuthController', 'deleteAccount'],

        // Khảo sát đánh giá & Gợi ý phương pháp
        'GET /assessment'           => ['AssessmentController', 'start'],
        'GET /assessment/quiz'      => ['AssessmentController', 'quiz'],
        'POST /assessment/submit'   => ['AssessmentController', 'submit'],
        'GET /assessment/result'    => ['AssessmentController', 'result'],
        'GET /assessment/history'   => ['AssessmentController', 'history'],

        // Đề xuất & Tích hợp AI (gọi bất đồng bộ không chặn UI - NFR-03)
        'GET /recommendation'       => ['RecommendationController', 'index'],
        'GET /recommendation/detail'=> ['RecommendationController', 'detail'],
        'POST /api/ai/explain'      => ['RecommendationController', 'aiExplain'],
        'POST /api/ai/suggest-plan' => ['RecommendationController', 'aiSuggestPlan'],

        // Kế hoạch học tập & Tiến độ
        'GET /plan'                 => ['PlanController', 'index'],
        'POST /plan/create'         => ['PlanController', 'create'],
        'POST /plan/update-task'    => ['PlanController', 'updateTask'],
        'POST /plan/feedback'       => ['PlanController', 'feedbackMethod'],

        // Phân tích học tập & Gợi ý thích ứng
        'GET /analytics'            => ['AnalyticsController', 'index'],
        'POST /analytics/log-session' => ['AnalyticsController', 'logSession'],

        // Cộng đồng chia sẻ kinh nghiệm & Kiểm duyệt
        'GET /community'            => ['CommunityController', 'index'],
        'GET /community/detail'     => ['CommunityController', 'detail'],
        'GET /community/create'     => ['CommunityController', 'create'],
        'POST /community/create'    => ['CommunityController', 'store'],
        'POST /community/comment'   => ['CommunityController', 'comment'],
        'POST /community/delete-post' => ['CommunityController', 'deletePost'],

        // Quản trị viên (Admin Area)
        'GET /admin'                => ['AdminController', 'dashboard'],
        'GET /admin/methods'        => ['AdminController', 'methods'],
        'POST /admin/methods/save'  => ['AdminController', 'saveMethod'],
        'POST /admin/methods/delete'=> ['AdminController', 'deleteMethod'],
        'GET /admin/subjects'       => ['AdminController', 'subjects'],
        'POST /admin/subjects/save' => ['AdminController', 'saveSubject'],
        'GET /admin/questions'      => ['AdminController', 'questions'],
        'POST /admin/questions/save'=> ['AdminController', 'saveQuestion'],
        'GET /admin/rules'          => ['AdminController', 'rules'],
        'POST /admin/rules/save'    => ['AdminController', 'saveRule'],
        'GET /admin/users'          => ['AdminController', 'users'],
        'POST /admin/users/toggle'  => ['AdminController', 'toggleUser'],
        'GET /admin/moderation'     => ['AdminController', 'moderation'],
        'POST /admin/moderation/action' => ['AdminController', 'moderationAction'],
        'GET /admin/profanity'      => ['AdminController', 'profanity'],
        'POST /admin/profanity/save'=> ['AdminController', 'saveProfanity'],
        'POST /admin/profanity/delete' => ['AdminController', 'deleteProfanity'],
        'GET /admin/export-report'  => ['AdminController', 'exportReport']
    ];

    public function __construct() {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $this->parseUrl();

        // 1. Kiểm tra Route tùy chỉnh trước
        $routeKey = "{$method} {$uri}";
        if (isset($this->routes[$routeKey])) {
            [$controllerName, $actionName] = $this->routes[$routeKey];
            $this->dispatch($controllerName, $actionName);
            return;
        }

        // 2. Định tuyến mặc định theo quy tắc MVC chuẩn: /controller/action/param1/param2
        $segments = explode('/', trim($uri, '/'));
        if (!empty($segments[0])) {
            $candidate = ucfirst($segments[0]) . 'Controller';
            if (file_exists(APP_ROOT . '/app/controllers/' . $candidate . '.php')) {
                $this->controller = $candidate;
                array_shift($segments);
            }
        }

        if (!empty($segments[0])) {
            $this->action = $segments[0];
            array_shift($segments);
        }

        $this->params = $segments;
        $this->dispatch($this->controller, $this->action);
    }

    /**
     * Tách và làm sạch URI
     */
    protected function parseUrl(): string {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        
        // Loại bỏ tiền tố subfolder nếu chạy trên thư mục con của htdocs
        $scriptName = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        if ($scriptName !== '/' && $scriptName !== '\\' && strpos($path, $scriptName) === 0) {
            $path = substr($path, strlen($scriptName));
        }

        return '/' . trim($path, '/');
    }

    /**
     * Khởi tạo controller và gọi action
     */
    protected function dispatch(string $controllerName, string $actionName): void {
        $fullControllerClass = "\\App\\Controllers\\{$controllerName}";

        if (!class_exists($fullControllerClass)) {
            $file = APP_ROOT . "/app/controllers/{$controllerName}.php";
            if (file_exists($file)) {
                require_once $file;
            } else {
                http_response_code(404);
                echo "404 - Không tìm thấy Controller: {$controllerName}";
                return;
            }
        }

        $controllerInstance = new $fullControllerClass();

        if (!method_exists($controllerInstance, $actionName)) {
            http_response_code(404);
            echo "404 - Không tìm thấy Action: {$actionName} trong Controller: {$controllerName}";
            return;
        }

        call_user_func_array([$controllerInstance, $actionName], $this->params);
    }
}
