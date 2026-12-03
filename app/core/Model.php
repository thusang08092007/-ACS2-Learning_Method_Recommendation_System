<?php
namespace App\Core;

use PDO;
use PDOStatement;

/**
 * Lớp Model cơ sở (Base Model)
 * Cung cấp các phương thức thao tác dữ liệu chuẩn bị sẵn (Prepared Statements)
 * Hỗ trợ Transaction để đảm bảo tính trọn vẹn dữ liệu (NFR-26)
 */
abstract class Model {
    protected PDO $db;
    protected string $table = '';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Thực thi truy vấn với tham số an toàn
     */
    protected function query(string $sql, array $params = []): PDOStatement {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Lấy tất cả kết quả
     */
    protected function fetchAll(string $sql, array $params = []): array {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Lấy 1 bản ghi duy nhất
     */
    protected function fetch(string $sql, array $params = []): ?array {
        $result = $this->query($sql, $params)->fetch();
        return $result ?: null;
    }

    /**
     * Lấy giá trị đơn lẻ (COUNT, MAX, ...)
     */
    protected function fetchColumn(string $sql, array $params = []) {
        return $this->query($sql, $params)->fetchColumn();
    }

    /**
     * Thực thi câu lệnh INSERT / UPDATE / DELETE
     */
    protected function execute(string $sql, array $params = []): bool {
        return $this->query($sql, $params)->rowCount() > 0;
    }

    /**
     * Lấy ID vừa chèn
     */
    protected function lastInsertId(): string {
        return $this->db->lastInsertId();
    }

    /**
     * Quản lý Transaction (NFR-26)
     */
    public function beginTransaction(): bool {
        if (!$this->db->inTransaction()) {
            return $this->db->beginTransaction();
        }
        return true;
    }

    public function commit(): bool {
        if ($this->db->inTransaction()) {
            return $this->db->commit();
        }
        return true;
    }

    public function rollBack(): bool {
        if ($this->db->inTransaction()) {
            return $this->db->rollBack();
        }
        return true;
    }

    /**
     * Lấy toàn bộ bản ghi của bảng
     */
    public function getAll(string $orderBy = 'id DESC'): array {
        $sql = "SELECT * FROM `{$this->table}` ORDER BY {$orderBy}";
        return $this->fetchAll($sql);
    }

    /**
     * Tìm theo ID
     */
    public function findById(int $id): ?array {
        $sql = "SELECT * FROM `{$this->table}` WHERE `id` = :id LIMIT 1";
        return $this->fetch($sql, [':id' => $id]);
    }

    /**
     * Xóa theo ID
     */
    public function deleteById(int $id): bool {
        $sql = "DELETE FROM `{$this->table}` WHERE `id` = :id";
        return $this->execute($sql, [':id' => $id]);
    }
}
