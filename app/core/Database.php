<?php
namespace App\Core;

use PDO;
use PDOException;

/**
 * Lớp Database Singleton kết nối cơ sở dữ liệu MySQL qua PDO
 * Đảm bảo: Sử dụng truy vấn tham số hóa (Prepared Statements) chống SQL Injection (NFR-10)
 * Hỗ trợ Transaction toàn vẹn (NFR-26) và mã hóa UTF-8 (NFR-24)
 */
class Database {
    private static ?Database $instance = null;
    private ?PDO $pdo = null;

    private function __construct() {
        $config = require APP_ROOT . '/config/database.php';

        $dsn = sprintf(
            '%s:host=%s;port=%s;dbname=%s;charset=%s',
            $config['driver'],
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            $this->pdo = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $config['options']
            );
        } catch (PDOException $e) {
            // Không lộ thông tin nhạy cảm ra ngoài (NFR-29)
            error_log("[Database Connection Error] " . $e->getMessage());
            die("Không thể kết nối đến cơ sở dữ liệu. Vui lòng kiểm tra cấu hình MySQL.");
        }
    }

    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO {
        return $this->pdo;
    }

    // Ngăn chặn clone và unserialize Singleton
    private function __clone() {}
    public function __wakeup() {
        throw new \Exception("Cannot unserialize singleton");
    }
}
