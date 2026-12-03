<?php
namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Model Bài đánh giá hành vi và Kết quả đề xuất (BaiDanhGia, DiemNhomHanhVi, KetQuaDeXuat)
 * Tuân thủ: Giao dịch trọn vẹn Transaction (NFR-26), Chống gửi trùng lặp (NFR-27)
 */
class Assessment extends Model {
    protected string $table = 'bai_danh_gia';

    /**
     * Lấy toàn bộ nhóm hành vi và câu hỏi trắc nghiệm
     */
    public function getQuestionsByGroup(): array {
        $groups = $this->fetchAll("SELECT * FROM nhom_hanh_vi ORDER BY thu_tu ASC");
        $questions = $this->fetchAll("SELECT * FROM cau_hoi WHERE trang_thai = 1 ORDER BY thu_tu ASC");

        $grouped = [];
        foreach ($groups as $g) {
            $gId = (int)$g['id'];
            $grouped[$gId] = $g;
            $grouped[$gId]['cau_hoi'] = [];
        }

        foreach ($questions as $q) {
            $gId = (int)$q['nhom_hanh_vi_id'];
            if (isset($grouped[$gId])) {
                $grouped[$gId]['cau_hoi'][] = $q;
            }
        }

        return array_values($grouped);
    }

    /**
     * Lưu bài đánh giá hoàn chỉnh cùng các bảng chi tiết trong 1 Transaction duy nhất (NFR-26)
     */
    public function saveAssessment(
        int $userId,
        int $monHocId,
        string $mucTieu,
        array $answers,
        array $behaviorScores,
        array $rankedMethods
    ): int {
        $this->beginTransaction();
        try {
            // 1. Tạo bài đánh giá chính
            $avgTotal = 0;
            if (!empty($behaviorScores)) {
                $sum = array_sum(array_column($behaviorScores, 'diem_tb'));
                $avgTotal = round($sum / count($behaviorScores), 2);
            }

            $sqlAssessment = "INSERT INTO `bai_danh_gia` 
                              (`nguoi_dung_id`, `mon_hoc_id`, `muc_tieu_hoc_tap`, `tong_diem`, `thoi_diem_nop`) 
                              VALUES (:uid, :mon_id, :muc_tieu, :tong_diem, NOW())";
            $this->query($sqlAssessment, [
                ':uid'       => $userId,
                ':mon_id'    => $monHocId,
                ':muc_tieu'  => $mucTieu,
                ':tong_diem' => $avgTotal
            ]);
            $baiDanhGiaId = (int)$this->lastInsertId();

            // 2. Lưu chi tiết câu trả lời
            $sqlAnswer = "INSERT INTO `cau_tra_loi` (`bai_danh_gia_id`, `cau_hoi_id`, `diem_so`) VALUES (:bid, :qid, :score)";
            $stmtAnswer = $this->db->prepare($sqlAnswer);
            foreach ($answers as $qId => $score) {
                $stmtAnswer->execute([
                    ':bid'   => $baiDanhGiaId,
                    ':qid'   => (int)$qId,
                    ':score' => (int)$score
                ]);
            }

            // 3. Lưu điểm theo từng nhóm hành vi
            $sqlGroup = "INSERT INTO `diem_nhom_hanh_vi` 
                         (`bai_danh_gia_id`, `nhom_hanh_vi_id`, `diem_trung_binh`, `diem_phan_tram`) 
                         VALUES (:bid, :nhom_id, :diem_tb, :diem_pct)";
            $stmtGroup = $this->db->prepare($sqlGroup);
            foreach ($behaviorScores as $nhomId => $scoreData) {
                $stmtGroup->execute([
                    ':bid'      => $baiDanhGiaId,
                    ':nhom_id'  => (int)$nhomId,
                    ':diem_tb'  => $scoreData['diem_tb'],
                    ':diem_pct' => $scoreData['diem_pct']
                ]);
            }

            // 4. Lưu danh sách kết quả đề xuất phương pháp
            $sqlRec = "INSERT INTO `ket_qua_de_xuat` 
                       (`bai_danh_gia_id`, `phuong_phap_id`, `diem_phu_hop`, `thu_hang`, `ly_do_de_xuat`, `huong_dan_ap_dung`, `nguon_giai_thich`, `thoi_diem_tao`) 
                       VALUES (:bid, :pp_id, :score, :rank, :reason, :guide, :source, NOW())";
            $stmtRec = $this->db->prepare($sqlRec);
            foreach ($rankedMethods as $method) {
                $stmtRec->execute([
                    ':bid'    => $baiDanhGiaId,
                    ':pp_id'  => (int)$method['phuong_phap_id'],
                    ':score'  => $method['diem_phu_hop'],
                    ':rank'   => (int)$method['thu_hang'],
                    ':reason' => $method['ly_do_de_xuat'],
                    ':guide'  => $method['huong_dan_ap_dung'],
                    ':source' => $method['nguon_giai_thich'] ?? 'he_thong_mac_dinh'
                ]);
            }

            $this->commit();
            return $baiDanhGiaId;
        } catch (\Exception $e) {
            $this->rollBack();
            error_log("[Save Assessment Error] " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Lấy chi tiết bài đánh giá kèm điểm hành vi và môn học
     */
    public function getAssessmentDetail(int $id): ?array {
        $sql = "SELECT b.*, m.ten_mon, m.ma_mon, u.ho_ten
                FROM `bai_danh_gia` b
                JOIN `mon_hoc` m ON b.mon_hoc_id = m.id
                JOIN `nguoi_dung` u ON b.nguoi_dung_id = u.id
                WHERE b.id = :id LIMIT 1";
        $assessment = $this->fetch($sql, [':id' => $id]);
        if (!$assessment) return null;

        // Lấy điểm theo nhóm hành vi
        $sqlGroups = "SELECT d.*, n.ma_nhom, n.ten_nhom 
                      FROM `diem_nhom_hanh_vi` d
                      JOIN `nhom_hanh_vi` n ON d.nhom_hanh_vi_id = n.id
                      WHERE d.bai_danh_gia_id = :bid 
                      ORDER BY n.thu_tu ASC";
        $assessment['diem_nhom'] = $this->fetchAll($sqlGroups, [':bid' => $id]);

        // Lấy kết quả đề xuất phương pháp
        $sqlRec = "SELECT k.*, p.ten_phuong_phap, p.ma_phuong_phap, p.mo_ta_ngan, p.icon, p.dac_diem, p.uu_diem, p.han_che
                   FROM `ket_qua_de_xuat` k
                   JOIN `phuong_phap_hoc_tap` p ON k.phuong_phap_id = p.id
                   WHERE k.bai_danh_gia_id = :bid 
                   ORDER BY k.thu_hang ASC";
        $assessment['de_xuat'] = $this->fetchAll($sqlRec, [':bid' => $id]);

        return $assessment;
    }

    /**
     * Lịch sử các lần làm khảo sát của người học (FR-H09)
     */
    public function getUserHistory(int $userId): array {
        $sql = "SELECT b.id, b.thoi_diem_nop, b.tong_diem, b.muc_tieu_hoc_tap, m.ten_mon,
                       (SELECT p.ten_phuong_phap FROM ket_qua_de_xuat k 
                        JOIN phuong_phap_hoc_tap p ON k.phuong_phap_id = p.id 
                        WHERE k.bai_danh_gia_id = b.id ORDER BY k.thu_hang ASC LIMIT 1) as phuong_phap_top1
                FROM `bai_danh_gia` b
                JOIN `mon_hoc` m ON b.mon_hoc_id = m.id
                WHERE b.nguoi_dung_id = :uid
                ORDER BY b.thoi_diem_nop DESC";
        return $this->fetchAll($sql, [':uid' => $userId]);
    }
}
