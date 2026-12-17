<?php
namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Model Người dùng (Kế thừa từ Lớp cha NguoiDung)
 * Tuân thủ: Mật khẩu băm Bcrypt (NFR-07), Xóa tài khoản và dữ liệu toàn vẹn (NFR-14, FR-H03)
 */
class User extends Model {
    protected string $table = 'nguoi_dung';

    /**
     * Tìm người dùng bằng email
     */
    public function findByEmail(string $email): ?array {
        $sql = "SELECT * FROM `{$this->table}` WHERE `email` = :email LIMIT 1";
        return $this->fetch($sql, [':email' => strtolower(trim($email))]);
    }

    /**
     * Đăng ký tài khoản mới với mật khẩu băm Bcrypt (NFR-07)
     */
    public function register(string $hoTen, string $email, string $matKhau, bool $dongYThuThap = true): int {
        $hash = password_hash($matKhau, PASSWORD_BCRYPT);
        $sql = "INSERT INTO `{$this->table}` 
                (`ho_ten`, `email`, `mat_khau`, `vai_tro`, `trang_thai`, `dong_y_thu_thap_du_lieu`, `ngay_tao`) 
                VALUES (:ho_ten, :email, :mat_khau, 'nguoi_hoc', 'hoat_dong', :dong_y, NOW())";
        
        $this->query($sql, [
            ':ho_ten'   => $hoTen,
            ':email'    => strtolower(trim($email)),
            ':mat_khau' => $hash,
            ':dong_y'   => $dongYThuThap ? 1 : 0
        ]);

        return (int)$this->lastInsertId();
    }

    /**
     * Cập nhật thông tin hồ sơ
     */
    public function updateProfile(int $id, string $hoTen, ?string $monHocQuanTam, ?string $mucTieuHocTap): bool {
        $sql = "UPDATE `{$this->table}` 
                SET `ho_ten` = :ho_ten, `mon_hoc_quan_tam` = :mon_hoc, `muc_tieu_hoc_tap` = :muc_tieu 
                WHERE `id` = :id";
        return $this->execute($sql, [
            ':id'       => $id,
            ':ho_ten'   => $hoTen,
            ':mon_hoc'  => $monHocQuanTam,
            ':muc_tieu' => $mucTieuHocTap
        ]);
    }

    /**
     * Đổi mật khẩu
     */
    public function updatePassword(int $id, string $newPassword): bool {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $sql = "UPDATE `{$this->table}` SET `mat_khau` = :mat_khau WHERE `id` = :id";
        return $this->execute($sql, [':id' => $id, ':mat_khau' => $hash]);
    }

    /**
     * Xóa tài khoản và toàn bộ dữ liệu cá nhân liên quan (FR-H03, NFR-14, NFR-26)
     * Sử dụng Transaction để đảm bảo tính trọn vẹn
     */
    public function deleteAccount(int $id): bool {
        $this->beginTransaction();
        try {
            // Nhờ khóa ngoại ON DELETE CASCADE của MySQL, các bảng con sẽ tự động xóa sạch:
            // bai_danh_gia (kèm cau_tra_loi, diem_nhom_hanh_vi, ket_qua_de_xuat),
            // ke_hoach_hoc_tap (kèm nhiem_vu), phien_hoc, muc_tieu_hoc_tap, goi_y_dieu_chinh,
            // bai_viet (kèm binh_luan), phan_hoi_phuong_phap, nhat_ky_goi_ai.
            $deleted = $this->execute("DELETE FROM `{$this->table}` WHERE `id` = :id", [':id' => $id]);
            if (!$deleted) {
                $this->rollBack();
                return false;
            }
            $this->commit();
            return true;
        } catch (\Exception $e) {
            $this->rollBack();
            error_log("[Delete Account Error] " . $e->getMessage());
            return false;
        }
    }

    /**
     * Quản trị viên: Lấy danh sách tất cả tài khoản
     */
    public function getAllUsersWithStats(): array {
        $sql = "SELECT u.id, u.ho_ten, u.email, u.vai_tro, u.trang_thai, u.ngay_tao,
                       (SELECT COUNT(*) FROM bai_danh_gia WHERE nguoi_dung_id = u.id) as so_lan_danh_gia,
                       (SELECT COUNT(*) FROM phien_hoc WHERE nguoi_dung_id = u.id) as so_phien_hoc
                FROM `{$this->table}` u
                ORDER BY u.ngay_tao DESC";
        return $this->fetchAll($sql);
    }

    /**
     * Khóa hoặc mở khóa tài khoản
     */
    public function toggleStatus(int $id): bool {
        $user = $this->findById($id);
        if (!$user) return false;

        $newStatus = ($user['trang_thai'] === 'hoat_dong') ? 'bi_khoa' : 'hoat_dong';
        $sql = "UPDATE `{$this->table}` SET `trang_thai` = :status WHERE `id` = :id";
        return $this->execute($sql, [':id' => $id, ':status' => $newStatus]);
    }
}
