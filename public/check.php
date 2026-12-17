
<?php

// Nạp cấu hình ứng dụng, đồng thời đọc file .env
require_once dirname(__DIR__) . '/config/config.php';

echo "PHP Version: " . PHP_VERSION . "<br>";

echo "Loaded php.ini: " . php_ini_loaded_file() . "<br>";

echo "cURL: " . (
    extension_loaded('curl') ? 'ENABLED' : 'DISABLED'
) . "<br>";

echo "AI_PROVIDER: " . (getenv('AI_PROVIDER') ?: 'CHƯA ĐỌC ĐƯỢC') . "<br>";

echo "AI_MODEL: " . (getenv('AI_MODEL') ?: 'CHƯA ĐỌC ĐƯỢC') . "<br>";

echo "AI_API_KEY: " . (
    getenv('AI_API_KEY') ? 'ĐÃ ĐỌC ĐƯỢC' : 'RỖNG / CHƯA ĐỌC ĐƯỢC'
) . "<br>";

?>
