<?php
namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Model Phiên học và Phân tích học tập (PhienHoc, GoiYDieuChinh)
 * Tuân thủ: FR-H14, FR-H15, FR-H16, FR-H17, NFR-40
 */
class StudySession extends Model {
    protected string $table = 'phien_hoc';

    /**
     * Ghi nhận một phiên học mới (FR-H14)
     */
    public function logSession(
        int $userId,
        int $monHocId,
        ?int $phuongPhapId,
        string $batDau,
        string $ketThuc,
        int $thoiLuongPhut,
        int $mucDoTapTrung,
        ?string $ghiChu
    ): int {
        $sql = "INSERT INTO `{$this->table}` 
                (`nguoi_dung_id`, `mon_hoc_id`, `phuong_phap_id`, `thoi_diem_bat_dau`, `thoi_diem_ket_thuc`, 
                 `thoi_luong_phut`, `muc_do_tap_trung`, `ghi_chu`, `ngay_tao`) 
                VALUES (:uid, :mon_id, :pp_id, :start, :end, :duration, :focus, :notes, NOW())";
        
        $this->query($sql, [
            ':uid'      => $userId,
            ':mon_id'   => $monHocId,
            ':pp_id'    => $phuongPhapId,
            ':start'    => $batDau,
            ':end'      => $ketThuc,
            ':duration' => max(1, $thoiLuongPhut),
            ':focus'    => max(1, min(5, $mucDoTapTrung)),
            ':notes'    => $ghiChu
        ]);

        return (int)$this->lastInsertId();
    }

    /**
     * Lấy danh sách các phiên học gần nhất của người dùng
     */
    public function getRecentSessions(int $userId, int $limit = 10): array {
        $sql = "SELECT p.*, m.ten_mon, pp.ten_phuong_phap 
                FROM `{$this->table}` p
                JOIN `mon_hoc` m ON p.mon_hoc_id = m.id
                LEFT JOIN `phuong_phap_hoc_tap` pp ON p.phuong_phap_id = pp.id
                WHERE p.nguoi_dung_id = :uid
                ORDER BY p.thoi_diem_bat_dau DESC LIMIT :lim";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Thống kê khung giờ học hiệu quả nhất dựa trên mức độ tập trung (FR-H15, NFR-40)
     * Chia các khung giờ: Sáng sớm (5-8h), Sáng (8-12h), Chiều (13-17h), Tối (18-22h), Đêm (22-5h)
     */
    public function getEffectiveTimeSlots(int $userId): array {
        $sql = "SELECT 
                    CASE 
                        WHEN HOUR(thoi_diem_bat_dau) BETWEEN 5 AND 8 THEN 'Sáng sớm (05:00 - 08:59)'
                        WHEN HOUR(thoi_diem_bat_dau) BETWEEN 9 AND 12 THEN 'Buổi sáng (09:00 - 12:59)'
                        WHEN HOUR(thoi_diem_bat_dau) BETWEEN 13 AND 17 THEN 'Buổi chiều (13:00 - 17:59)'
                        WHEN HOUR(thoi_diem_bat_dau) BETWEEN 18 AND 22 THEN 'Buổi tối (18:00 - 22:59)'
                        ELSE 'Đêm khuya (23:00 - 04:59)'
                    END AS khung_gio,
                    COUNT(*) as so_phien,
                    ROUND(AVG(muc_do_tap_trung), 2) as diem_tap_trung_tb,
                    SUM(thoi_luong_phut) as tong_phut
                FROM `{$this->table}`
                WHERE nguoi_dung_id = :uid
                GROUP BY khung_gio
                ORDER BY diem_tap_trung_tb DESC";
        return $this->fetchAll($sql, [':uid' => $userId]);
    }

    /**
     * Thống kê tỷ lệ hoàn thành mục tiêu theo tuần và theo tháng (FR-H16, NFR-40)
     */
    public function getGoalCompletionRates(int $userId): array {
        // Tỷ lệ hoàn thành nhiệm vụ theo 4 tuần gần nhất
        $sql = "SELECT 
                    YEARWEEK(k.ngay_bat_dau, 1) as tuan_nam,
                    CONCAT('Tuần ', WEEK(k.ngay_bat_dau, 1)) as ten_tuan,
                    COUNT(n.id) as tong_nhiem_vu,
                    SUM(CASE WHEN n.trang_thai = 'da_hoan_thanh' THEN 1 ELSE 0 END) as nhiem_vu_xong,
                    ROUND(SUM(CASE WHEN n.trang_thai = 'da_hoan_thanh' THEN 1 ELSE 0 END) * 100.0 / GREATEST(COUNT(n.id), 1), 1) as ty_le_hoan_thanh
                FROM ke_hoach_hoc_tap k
                JOIN nhiem_vu n ON k.id = n.ke_hoach_id
                WHERE k.nguoi_dung_id = :uid
                GROUP BY tuan_nam, ten_tuan
                ORDER BY tuan_nam DESC LIMIT 6";
        return array_reverse($this->fetchAll($sql, [':uid' => $userId]));
    }

    /**
     * Tạo gợi ý điều chỉnh lộ trình thích ứng dựa trên kết quả phân tích (FR-H17, UC-20)
     */
    public function generateAdaptiveSuggestions(int $userId): array {
        $slots = $this->getEffectiveTimeSlots($userId);
        $recent = $this->fetchAll(
            "SELECT AVG(thoi_luong_phut) as avg_duration, AVG(muc_do_tap_trung) as avg_focus 
             FROM phien_hoc WHERE nguoi_dung_id = :uid", 
            [':uid' => $userId]
        );

        $suggestions = [];
        $avgFocus = (float)($recent[0]['avg_focus'] ?? 0);
        $avgDuration = (float)($recent[0]['avg_duration'] ?? 0);

        if (!empty($slots)) {
            $bestSlot = $slots[0];
            $suggestions[] = [
                'loai'    => 'khung_gio_hoc',
                'noi_dung'=> "Dữ liệu cho thấy bạn tập trung tốt nhất vào {$bestSlot['khung_gio']} với điểm tập trung trung bình {$bestSlot['diem_tap_trung_tb']}/5.0. Hãy ưu tiên xếp các môn học khó vào khung giờ vàng này!"
            ];
        }

        if ($avgDuration > 60 && $avgFocus < 3.0) {
            $suggestions[] = [
                'loai'    => 'thoi_luong_phien',
                'noi_dung'=> "Thời lượng phiên học hiện tại của bạn khá dài (trung bình {$avgDuration} phút) nhưng mức độ tập trung lại giảm. Hệ thống đề xuất rút ngắn mỗi phiên học xuống 25 - 35 phút (áp dụng Pomodoro) kèm 5 phút nghỉ giải lao để duy trì sự tỉnh táo."
            ];
        } elseif ($avgDuration < 20 && $avgFocus >= 4.0) {
            $suggestions[] = [
                'loai'    => 'thoi_luong_phien',
                'noi_dung'=> "Mức độ tập trung của bạn rất tốt ({$avgFocus}/5.0). Bạn có thể thử kéo dài phiên học lên 45 - 50 phút để đào sâu hơn vào bài học mà không lo bị ngắt mạch tư duy."
            ];
        }

        return $suggestions;
    }
}
