<?php
/**
 * Cấu hình tổng thể ứng dụng MVC
 * Tuân thủ các yêu cầu NFR về hiệu năng, bảo mật và tích hợp AI
 */

// Thiết lập múi giờ Việt Nam
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Đường dẫn hệ thống
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
// Đọc file .env
$envFile = APP_ROOT . '/.env';

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (str_contains($line, '=')) {
            [$name, $value] = explode('=', $line, 2);

            $name = trim($name);
            $value = trim(trim($value), "\"'");

            if ($name !== '' && getenv($name) === false) {
                putenv("$name=$value");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}
defined('URL_ROOT') || define('URL_ROOT', getenv('APP_URL') ?: 'http://localhost:8000');
defined('SITE_NAME') || define('SITE_NAME', 'SmartStudy - Hệ thống gợi ý phương pháp học tập');

return [
    'app' => [
        'name'          => SITE_NAME,
        'url'           => URL_ROOT,
        'root'          => APP_ROOT,
        'env'           => getenv('APP_ENV') ?: 'development',
        'debug'         => getenv('APP_DEBUG') === 'true' || getenv('APP_ENV') !== 'production',
        'session_time'  => 7200, // 2 giờ không hoạt động (NFR-06)
    ],
    
    // Cấu hình AI Service (NFR-11, NFR-12, NFR-15, FR-S01..S04)
    'ai' => [
        'provider'      => getenv('AI_PROVIDER') ?: 'gemini',
        'api_key'       => getenv('AI_API_KEY') ?: '',
        'model'         => getenv('AI_MODEL') ?: 'gemini-3.5-flash-lite',
        'daily_limit'   => 15, // Giới hạn N lượt/ngày cho mỗi người dùng (NFR-15)
        'timeout'       => 10, // Timeout 10s (NFR-03)
        'max_retries'   => 3,  // Số lần thử lại với exponential backoff khi gặp 429 (NFR-28)
        'retry_delay_ms'=> 1000 // Độ trễ ban đầu 1s
    ],
    
    // Cấu hình lọc bình luận tự động (FR-H21, FR-A10)
    'moderation' => [
        'auto_hide_profanity' => true,
        'case_sensitive'      => false,
    ]
];
