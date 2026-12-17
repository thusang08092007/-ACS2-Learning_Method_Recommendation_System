<?php
//Front Controller chính của hệ thống SmartStudy
// Điểm vào duy nhất cho mọi yêu cầu HTTP


ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_error_handler(static function ($severity, $message, $file, $line) {
    $handledSeverities = E_WARNING | E_USER_WARNING | E_RECOVERABLE_ERROR | E_USER_ERROR;
    if (!(error_reporting() & $severity) || !($severity & $handledSeverities)) {
        return false;
    }

    throw new \ErrorException($message, 0, $severity, $file, $line);
});

$initialBufferLevel = ob_get_level();

try {
    // Hỗ trợ định tuyến tài nguyên tĩnh khi chạy máy chủ tích hợp (php -S)
    if (php_sapi_name() === 'cli-server') {
        $filePath = __DIR__ . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if (is_file($filePath)) {
            return false;
        }
    }

    ob_start();

    define('APP_ROOT', dirname(__DIR__));

    // Tải tệp cấu hình môi trường .env (nếu có)
    $envFile = APP_ROOT . '/.env';
    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) continue;
            if (strpos($line, '=') !== false) {
                [$key, $val] = explode('=', $line, 2);
                $key = trim($key);
                $val = trim($val, " \t\n\r\0\x0B\"'");
                putenv("{$key}={$val}");
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
    }

    // Bộ nạp tự động PSR-4 đơn giản cho không gian tên App
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = APP_ROOT . '/app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// Khởi tạo phiên làm việc an toàn
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax'
    ]);
}

// Nạp các hàm trợ giúp và cấu hình
require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/app/core/View.php';

// Khởi chạy ứng dụng
    new \App\Core\App();

    while (ob_get_level() > $initialBufferLevel) {
        ob_end_flush();
    }
} catch (\Throwable $e) {
    while (ob_get_level() > $initialBufferLevel) {
        ob_end_clean();
    }

    error_log("[Application Error] " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }

    echo "<h1>Đã xảy ra lỗi hệ thống</h1>";
    echo "<p>Vui lòng thử lại sau. Chi tiết lỗi đã được ghi nhật ký.</p>";
}
