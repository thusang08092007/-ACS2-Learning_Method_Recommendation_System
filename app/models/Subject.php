<?php
namespace App\Models;

use App\Core\Model;

/**
 * Model Môn học (MonHoc)
 */
class Subject extends Model {
    protected string $table = 'mon_hoc';

    public function getActive(): array {
        return $this->fetchAll("SELECT * FROM `{$this->table}` WHERE trang_thai = 1 ORDER BY thu_tu ASC, ten_mon ASC");
    }

    public function getAllSubjects(): array {
        return $this->fetchAll("SELECT * FROM `{$this->table}` ORDER BY thu_tu ASC, ten_mon ASC");
    }

    public function saveSubject(array $data, ?int $id = null): bool {
        if ($id) {
            $sql = "UPDATE `{$this->table}` 
                    SET `ma_mon` = :ma, `ten_mon` = :ten, `mo_ta` = :mo_ta, `icon` = :icon, `thu_tu` = :thu_tu, `trang_thai` = :trang_thai 
                    WHERE `id` = :id";
            $data[':id'] = $id;
            return $this->execute($sql, $data);
        } else {
            $sql = "INSERT INTO `{$this->table}` 
                    (`ma_mon`, `ten_mon`, `mo_ta`, `icon`, `thu_tu`, `trang_thai`, `ngay_tao`) 
                    VALUES (:ma, :ten, :mo_ta, :icon, :thu_tu, :trang_thai, NOW())";
            return $this->execute($sql, $data);
        }
    }
}
