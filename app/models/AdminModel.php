<?php
namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Model Quản trị hệ thống (Admin Management & Anonymous Analytics)
 * Tuân thủ: Dữ liệu ẩn danh tuyệt đối trong báo cáo và thống kê (NFR-13, NFR-41, FR-A08, FR-A09)
 * Quản lý luật đề xuất và từ ngữ tục không sửa mã nguồn (NFR-32, NFR-35)
 */
class AdminModel extends Model {

    /**
     * Lấy các chỉ số tổng hợp ẩn danh cho Admin Dashboard (FR-A08, NFR-13, NFR-41)
     */
    public function getAnonymousOverviewStats(): array {
        return [
            'total_users'       => (int)$this->fetchColumn("SELECT COUNT(*) FROM nguoi_dung WHERE vai_tro = 'nguoi_hoc'"),
            'total_assessments' => (int)$this->fetchColumn("SELECT COUNT(*) FROM bai_danh_gia"),
            'total_plans'       => (int)$this->fetchColumn("SELECT COUNT(*) FROM ke_hoach_hoc_tap"),
            'total_sessions'    => (int)$this->fetchColumn("SELECT COUNT(*) FROM phien_hoc"),
            'total_posts'       => (int)$this->fetchColumn("SELECT COUNT(*) FROM bai_viet"),
            'total_comments'    => (int)$this->fetchColumn("SELECT COUNT(*) FROM binh_luan"),
            'hidden_comments'   => (int)$this->fetchColumn("SELECT COUNT(*) FROM binh_luan WHERE trang_thai IN ('bi_an_tu_dong', 'bi_an_boi_admin')"),
            'ai_calls_today'    => (int)$this->fetchColumn("SELECT COUNT(*) FROM nhat_ky_goi_ai WHERE DATE(thoi_diem_goi) = CURRENT_DATE")
        ];
    }

    /**
     * Thống kê tần suất phương pháp học tập được đề xuất Top 1 (Ẩn danh - NFR-13)
     */
    public function getMethodRecommendationStats(): array {
        $sql = "SELECT p.ten_phuong_phap, COUNT(k.id) as so_lan_de_xuat_top1
                FROM ket_qua_de_xuat k
                JOIN phuong_phap_hoc_tap p ON k.phuong_phap_id = p.id
                WHERE k.thu_hang = 1
                GROUP BY p.id, p.ten_phuong_phap
                ORDER BY so_lan_de_xuat_top1 DESC";
        return $this->fetchAll($sql);
    }

    /**
     * Thống kê điểm trung bình các nhóm hành vi của toàn hệ thống (Ẩn danh - NFR-41)
     */
    public function getAnonymousBehaviorAverages(): array {
        $sql = "SELECT n.ten_nhom, n.ma_nhom, 
                       ROUND(AVG(d.diem_trung_binh), 2) as diem_tb_toan_he_thong,
                       ROUND(AVG(d.diem_phan_tram), 1) as diem_pct_toan_he_thong
                FROM diem_nhom_hanh_vi d
                JOIN nhom_hanh_vi n ON d.nhom_hanh_vi_id = n.id
                GROUP BY n.id, n.ten_nhom, n.ma_nhom
                ORDER BY n.thu_tu ASC";
        return $this->fetchAll($sql);
    }

    /**
     * Quản lý từ ngữ tục (FR-A10, NFR-32)
     */
    public function getAllProfanities(): array {
        return $this->fetchAll("SELECT * FROM tu_ngu_tuc ORDER BY id DESC");
    }

    public function addProfanity(string $word): bool {
        $sql = "INSERT INTO tu_ngu_tuc (tu_ngu, trang_thai, ngay_tao) VALUES (:tu, 1, NOW())";
        return $this->execute($sql, [':tu' => mb_strtolower(trim($word), 'UTF-8')]);
    }

    public function deleteProfanity(int $id): bool {
        return $this->execute("DELETE FROM tu_ngu_tuc WHERE id = :id", [':id' => $id]);
    }

    /**
     * Quản lý tập luật đề xuất (FR-A05, NFR-32)
     */
    public function getAllRules(): array {
        $sql = "SELECT l.*, m.ten_mon, n.ten_nhom, p.ten_phuong_phap
                FROM luat_de_xuat l
                LEFT JOIN mon_hoc m ON l.dieu_kien_mon_hoc_id = m.id
                JOIN nhom_hanh_vi n ON l.dieu_kien_nhom_hanh_vi_id = n.id
                JOIN phuong_phap_hoc_tap p ON l.phuong_phap_uu_tien_id = p.id
                ORDER BY l.id ASC";
        return $this->fetchAll($sql);
    }

    public function getBehaviorGroups(): array {
        return $this->fetchAll(
            "SELECT id, ma_nhom, ten_nhom FROM nhom_hanh_vi ORDER BY thu_tu ASC"
        );
    }

    public function getAllQuestions(): array {
        $sql = "SELECT c.*, n.ten_nhom
                FROM cau_hoi c
                JOIN nhom_hanh_vi n ON c.nhom_hanh_vi_id = n.id
                ORDER BY n.thu_tu ASC, c.thu_tu ASC, c.id ASC";
        return $this->fetchAll($sql);
    }

    public function saveQuestion(array $data, ?int $id = null): bool {
        if ($id) {
            $sql = "UPDATE cau_hoi
                    SET nhom_hanh_vi_id = :nhom_id,
                        noi_dung_cau_hoi = :noi_dung,
                        thu_tu = :thu_tu,
                        trang_thai = :trang_thai
                    WHERE id = :id";
            $data[':id'] = $id;
            return $this->execute($sql, $data);
        }

        $sql = "INSERT INTO cau_hoi
                (nhom_hanh_vi_id, noi_dung_cau_hoi, thu_tu, trang_thai, ngay_tao)
                VALUES (:nhom_id, :noi_dung, :thu_tu, :trang_thai, NOW())";
        return $this->execute($sql, $data);
    }

    public function saveRule(array $data, ?int $id = null): bool {
        if ($id) {
            $sql = "UPDATE luat_de_xuat 
                    SET ten_luat = :ten, mo_ta = :mo_ta, dieu_kien_mon_hoc_id = :mon_id,
                        dieu_kien_nhom_hanh_vi_id = :nhom_id, toan_tu = :op, nguong_diem = :nguong,
                        phuong_phap_uu_tien_id = :pp_id, diem_thuong = :diem, giai_thich_mac_dinh = :gt, trang_thai = :st
                    WHERE id = :id";
            $data[':id'] = $id;
            return $this->execute($sql, $data);
        } else {
            $sql = "INSERT INTO luat_de_xuat 
                    (ten_luat, mo_ta, dieu_kien_mon_hoc_id, dieu_kien_nhom_hanh_vi_id, toan_tu, nguong_diem, phuong_phap_uu_tien_id, diem_thuong, giai_thich_mac_dinh, trang_thai, ngay_tao) 
                    VALUES (:ten, :mo_ta, :mon_id, :nhom_id, :op, :nguong, :pp_id, :diem, :gt, :st, NOW())";
            return $this->execute($sql, $data);
        }
    }
}
