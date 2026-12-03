<?php
namespace App\Core {

/**
 * Lớp View quản lý hiển thị giao diện
 * Tích hợp Layout kế thừa, chống XSS (NFR-10) và xử lý CSRF Token
 */
class View {
    /**
     * Render giao diện kèm layout
     */
    public static function render(string $viewPath, array $data = [], ?string $layout = 'main'): void {
        // Trích xuất biến để view sử dụng
        extract($data);

        // Khởi động output buffering để lấy nội dung view con
        ob_start();
        $fullViewFile = APP_ROOT . '/app/views/' . trim($viewPath, '/') . '.php';

        if (!file_exists($fullViewFile)) {
            die("Không tìm thấy tệp giao diện: {$viewPath}");
        }

        require $fullViewFile;
        $content = ob_get_clean();

        // Nếu không dùng layout (ví dụ trả partial hoặc view độc lập)
        if ($layout === null) {
            echo $content;
            return;
        }

        // Tải layout chính
        $layoutFile = APP_ROOT . '/app/views/layouts/' . $layout . '.php';
        if (file_exists($layoutFile)) {
            require $layoutFile;
        } else {
            echo $content;
        }
    }

    /**
     * Escape chuỗi chống XSS (NFR-10)
     */
    public static function escape(?string $str): string {
        return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
    }
}
} // end namespace App\Core

// Hàm trợ giúp toàn cục trong view
namespace {
if (!function_exists('e')) {
    function e(?string $str): string {
        return \App\Core\View::escape($str);
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string {
        $baseUrl = rtrim(URL_ROOT, '/');
        $path = ltrim($path, '/');
        return $baseUrl . ($path ? '/' . $path : '');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
    }
}
}// end global namespace
