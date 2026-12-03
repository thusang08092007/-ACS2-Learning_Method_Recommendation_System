<?php
namespace App\Models;

use App\Core\Model;

/**
 * Model Phương pháp học tập (PhuongPhapHocTap)
 */
class StudyMethod extends Model {
    protected string $table = 'phuong_phap_hoc_tap';

    public function getActive(): array {
        return $this->fetchAll("SELECT * FROM `{$this->table}` WHERE trang_thai = 1 ORDER BY id ASC");
    }

    public function getByCode(string $code): ?array {
        return $this->fetch("SELECT * FROM `{$this->table}` WHERE ma_phuong_phap = :code LIMIT 1", [':code' => $code]);
    }

    /**
     * Lấy các môn học phù hợp với phương pháp
     */
    public function getCompatibleSubjects(int $methodId): array {
        $sql = "SELECT m.*, pm.muc_do_phu_hop 
                FROM mon_hoc m
                JOIN phuong_phap_mon_hoc pm ON m.id = pm.mon_hoc_id
                WHERE pm.phuong_phap_id = :id AND m.trang_thai = 1
                ORDER BY pm.muc_do_phu_hop DESC";
        return $this->fetchAll($sql, [':id' => $methodId]);
    }

    /**
     * Thêm hoặc cập nhật phương pháp
     */
    public function saveMethod(array $data, ?int $id = null): bool {
        if ($id) {
            $sql = "UPDATE `{$this->table}` 
                    SET `ma_phuong_phap` = :ma, `ten_phuong_phap` = :ten, `mo_ta_ngan` = :mo_ta_ngan, 
                        `mo_ta_chi_tiet` = :mo_ta_chi_tiet, `dac_diem` = :dac_diem, `cach_ap_dung` = :cach_ap_dung, 
                        `uu_diem` = :uu_diem, `han_che` = :han_che, `icon` = :icon, `trang_thai` = :trang_thai 
                    WHERE `id` = :id";
            $data[':id'] = $id;
            return $this->execute($sql, $data);
        } else {
            $sql = "INSERT INTO `{$this->table}` 
                    (`ma_phuong_phap`, `ten_phuong_phap`, `mo_ta_ngan`, `mo_ta_chi_tiet`, `dac_diem`, 
                     `cach_ap_dung`, `uu_diem`, `han_che`, `icon`, `trang_thai`, `ngay_tao`) 
                    VALUES (:ma, :ten, :mo_ta_ngan, :mo_ta_chi_tiet, :dac_diem, 
                            :cach_ap_dung, :uu_diem, :han_che, :icon, :trang_thai, NOW())";
            return $this->execute($sql, $data);
        }
    }
}
