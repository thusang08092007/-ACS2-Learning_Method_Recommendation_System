<?php
namespace App\Models;

use App\Core\Model;

/**
 * Model Kế hoạch học tập, Nhiệm vụ và Phản hồi phương pháp
 * Tuân thủ: Quyền sở hữu Ownership (NFR-09), FR-H10, FR-H12, FR-H13
 */
class Plan extends Model {
    protected string $table = 'ke_hoach_hoc_tap';

    /**
     * Lấy danh sách kế hoạch của người học
     */
    public function getUserPlans(int $userId): array {
        $sql = "SELECT k.*, m.ten_mon, p.ten_phuong_phap,
                       (SELECT COUNT(*) FROM nhiem_vu WHERE ke_hoach_id = k.id) as tong_nhiem_vu,
                       (SELECT COUNT(*) FROM nhiem_vu WHERE ke_hoach_id = k.id AND trang_thai = 'da_hoan_thanh') as da_hoan_thanh
                FROM `{$this->table}` k
                JOIN `mon_hoc` m ON k.mon_hoc_id = m.id
                LEFT JOIN `phuong_phap_hoc_tap` p ON k.phuong_phap_id = p.id
                WHERE k.nguoi_dung_id = :uid
                ORDER BY k.ngay_tao DESC";
        $plans = $this->fetchAll($sql, [':uid' => $userId]);

        foreach ($plans as &$plan) {
            $plan['nhiem_vu'] = $this->fetchAll(
                "SELECT * FROM nhiem_vu WHERE ke_hoach_id = :kid ORDER BY id ASC", 
                [':kid' => $plan['id']]
            );
        }

        return $plans;
    }

    /**
     * Tạo mới kế hoạch học tập kèm danh sách nhiệm vụ
     */
    public function createPlan(
        int $userId,
        int $monHocId,
        ?int $phuongPhapId,
        string $tieuDe,
        string $loaiKeHoach,
        string $mucTieu,
        string $ngayBatDau,
        string $ngayKetThuc,
        array $tasks = [],
        string $nguonTao = 'tu_tao'
    ): int {
        $this->beginTransaction();
        try {
            $sql = "INSERT INTO `{$this->table}` 
                    (`nguoi_dung_id`, `mon_hoc_id`, `phuong_phap_id`, `tieu_de`, `loai_ke_hoach`, `muc_tieu`, `ngay_bat_dau`, `ngay_ket_thuc`, `nguon_tao`, `ngay_tao`) 
                    VALUES (:uid, :mon_id, :pp_id, :tieu_de, :loai, :muc_tieu, :start, :end, :nguon, NOW())";
            $this->query($sql, [
                ':uid'      => $userId,
                ':mon_id'   => $monHocId,
                ':pp_id'    => $phuongPhapId,
                ':tieu_de'  => $tieuDe,
                ':loai'     => $loaiKeHoach,
                ':muc_tieu' => $mucTieu,
                ':start'    => $ngayBatDau,
                ':end'      => $ngayKetThuc,
                ':nguon'    => $nguonTao
            ]);
            $planId = (int)$this->lastInsertId();

            if (!empty($tasks)) {
                $taskStmt = $this->db->prepare(
                    "INSERT INTO `nhiem_vu` (`ke_hoach_id`, `tieu_de`, `mo_ta`, `han_chot`, `trang_thai`) 
                     VALUES (:kid, :tieu_de, :mo_ta, :han_chot, 'chua_hoan_thanh')"
                );
                foreach ($tasks as $task) {
                    $taskTitle = is_array($task) ? ($task['tieu_de'] ?? '') : (string)$task;
                    $taskDesc = is_array($task) ? ($task['mo_ta'] ?? null) : null;
                    if (trim($taskTitle) !== '') {
                        $taskStmt->execute([
                            ':kid'      => $planId,
                            ':tieu_de'  => trim($taskTitle),
                            ':mo_ta'    => $taskDesc,
                            ':han_chot' => null
                        ]);
                    }
                }
            }

            $this->commit();
            return $planId;
        } catch (\Exception $e) {
            $this->rollBack();
            error_log("[Create Plan Error] " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Chuyển đổi trạng thái nhiệm vụ (kiểm tra quyền sở hữu người dùng - NFR-09)
     */
    public function toggleTask(int $taskId, int $userId): ?array {
        // Kiểm tra xem nhiệm vụ có thuộc về kế hoạch của người dùng hay không
        $sql = "SELECT n.*, k.nguoi_dung_id 
                FROM nhiem_vu n
                JOIN ke_hoach_hoc_tap k ON n.ke_hoach_id = k.id
                WHERE n.id = :tid LIMIT 1";
        $task = $this->fetch($sql, [':tid' => $taskId]);

        if (!$task || (int)$task['nguoi_dung_id'] !== $userId) {
            return null; // Không tìm thấy hoặc không có quyền sở hữu
        }

        $newStatus = ($task['trang_thai'] === 'da_hoan_thanh') ? 'chua_hoan_thanh' : 'da_hoan_thanh';
        $completedAt = ($newStatus === 'da_hoan_thanh') ? date('Y-m-d H:i:s') : null;

        $updateSql = "UPDATE nhiem_vu SET trang_thai = :status, ngay_hoan_thanh = :done_at WHERE id = :tid";
        $this->execute($updateSql, [
            ':status'  => $newStatus,
            ':done_at' => $completedAt,
            ':tid'     => $taskId
        ]);

        return [
            'id'           => $taskId,
            'trang_thai'   => $newStatus,
            'ke_hoach_id'  => $task['ke_hoach_id']
        ];
    }

    /**
     * Gửi phản hồi về mức độ phù hợp của phương pháp (FR-H13)
     */
    public function saveFeedback(int $userId, int $methodId, ?int $planId, int $rating, string $content): bool {
        if ($planId !== null) {
            $ownedPlan = $this->fetch(
                "SELECT id FROM `{$this->table}` WHERE id = :plan_id AND nguoi_dung_id = :uid LIMIT 1",
                [':plan_id' => $planId, ':uid' => $userId]
            );
            if (!$ownedPlan) {
                return false;
            }
        }

        $sql = "INSERT INTO `phan_hoi_phuong_phap` 
                (`nguoi_dung_id`, `phuong_phap_id`, `ke_hoach_id`, `muc_do_hai_long`, `danh_gia_hieu_qua`, `ngay_phan_hoi`) 
                VALUES (:uid, :pp_id, :kid, :rating, :content, NOW())";
        return $this->execute($sql, [
            ':uid'     => $userId,
            ':pp_id'   => $methodId,
            ':kid'     => $planId,
            ':rating'  => max(1, min(5, $rating)),
            ':content' => trim($content)
        ]);
    }
}
