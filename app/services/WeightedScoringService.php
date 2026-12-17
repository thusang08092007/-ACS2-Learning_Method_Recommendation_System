<?php
namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Service tính điểm hành vi và Đề xuất phương pháp học tập
 * Kết hợp thuật toán Weighted Scoring (Chấm điểm trọng số) và Rule-based (Hệ thống luật đề xuất)
 * Tuân thủ yêu cầu: NFR-02 (xử lý dưới 3 giây), FR-H06, FR-H07
 */
class WeightedScoringService {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Tính điểm trung bình và phần trăm của 6 nhóm hành vi từ câu trả lời
     * @param array $answers [cau_hoi_id => diem_so (1-5)]
     * @return array [nhom_hanh_vi_id => ['diem_tb' => float, 'diem_pct' => float, 'ma_nhom' => string, 'ten_nhom' => string]]
     */
    public function calculateBehaviorScores(array $answers): array {
        // Lấy danh sách câu hỏi kèm nhóm hành vi
        $sql = "SELECT c.id, c.nhom_hanh_vi_id, n.ma_nhom, n.ten_nhom 
                FROM cau_hoi c
                JOIN nhom_hanh_vi n ON c.nhom_hanh_vi_id = n.id
                WHERE c.trang_thai = 1";
        $stmt = $this->db->query($sql);
        $questions = $stmt->fetchAll();

        $groupPoints = [];
        $groupCounts = [];
        $groupMeta = [];

        foreach ($questions as $q) {
            $nhomId = (int)$q['nhom_hanh_vi_id'];
            $groupMeta[$nhomId] = [
                'ma_nhom'  => $q['ma_nhom'],
                'ten_nhom' => $q['ten_nhom']
            ];

            if (!isset($groupPoints[$nhomId])) {
                $groupPoints[$nhomId] = 0;
                $groupCounts[$nhomId] = 0;
            }

            $score = isset($answers[$q['id']]) ? (int)$answers[$q['id']] : 3; // Mặc định 3 nếu thiếu
            $score = max(1, min(5, $score)); // Giới hạn 1 - 5

            $groupPoints[$nhomId] += $score;
            $groupCounts[$nhomId]++;
        }

        $result = [];
        foreach ($groupPoints as $nhomId => $total) {
            $count = $groupCounts[$nhomId] ?: 1;
            $avg = round($total / $count, 2);
            // Thang đo 1-5 quy đổi sang phần trăm: (avg - 1) / 4 * 100%
            $pct = round((($avg - 1) / 4) * 100, 1);

            $result[$nhomId] = [
                'nhom_id'   => $nhomId,
                'ma_nhom'   => $groupMeta[$nhomId]['ma_nhom'],
                'ten_nhom'  => $groupMeta[$nhomId]['ten_nhom'],
                'diem_tb'   => $avg,
                'diem_pct'  => $pct
            ];
        }

        return $result;
    }

    /**
     * Thuật toán Weighted Scoring kết hợp Luật đề xuất để xếp hạng phương pháp
     * @param array $behaviorScores Kết quả tính từ calculateBehaviorScores
     * @param int $monHocId ID môn học người học lựa chọn
     * @return array Danh sách phương pháp đã được xếp hạng kèm điểm phù hợp và giải thích dựng sẵn
     */
    public function rankMethods(array $behaviorScores, int $monHocId): array {
        // 1. Lấy tất cả phương pháp học tập đang hoạt động
        $methods = $this->db->query("SELECT * FROM phuong_phap_hoc_tap WHERE trang_thai = 1")->fetchAll();

        // 2. Lấy ma trận trọng số
        $weightsStmt = $this->db->query("SELECT * FROM trong_so_cham_diem");
        $allWeights = $weightsStmt->fetchAll();
        $weightMap = [];
        foreach ($allWeights as $w) {
            $weightMap[(int)$w['phuong_phap_id']][(int)$w['nhom_hanh_vi_id']] = (float)$w['trong_so'];
        }

        // 3. Lấy độ tương thích môn học
        $subjCompStmt = $this->db->prepare("SELECT phuong_phap_id, muc_do_phu_hop FROM phuong_phap_mon_hoc WHERE mon_hoc_id = :mon_id");
        $subjCompStmt->execute([':mon_id' => $monHocId]);
        $compList = $subjCompStmt->fetchAll();
        $subjCompMap = [];
        foreach ($compList as $c) {
            $subjCompMap[(int)$c['phuong_phap_id']] = (int)$c['muc_do_phu_hop'];
        }

        // 4. Lấy các luật đề xuất đang kích hoạt
        $rulesStmt = $this->db->query("SELECT * FROM luat_de_xuat WHERE trang_thai = 1");
        $rules = $rulesStmt->fetchAll();

        // Kiểm tra luật nào thỏa mãn điều kiện
        $triggeredRules = [];
        foreach ($rules as $rule) {
            // Kiểm tra điều kiện môn học (nếu có)
            if ($rule['dieu_kien_mon_hoc_id'] !== null && (int)$rule['dieu_kien_mon_hoc_id'] !== $monHocId) {
                continue;
            }

            $nhomId = (int)$rule['dieu_kien_nhom_hanh_vi_id'];
            if (!isset($behaviorScores[$nhomId])) {
                continue;
            }

            $userScore = $behaviorScores[$nhomId]['diem_tb'];
            $threshold = (float)$rule['nguong_diem'];
            $operator = $rule['toan_tu'];

            $isMatch = false;
            switch ($operator) {
                case '<':  $isMatch = ($userScore < $threshold); break;
                case '<=': $isMatch = ($userScore <= $threshold); break;
                case '>':  $isMatch = ($userScore > $threshold); break;
                case '>=': $isMatch = ($userScore >= $threshold); break;
                case '==': $isMatch = (abs($userScore - $threshold) < 0.05); break;
            }

            if ($isMatch) {
                $ppId = (int)$rule['phuong_phap_uu_tien_id'];
                $triggeredRules[$ppId][] = $rule;
            }
        }

        // 5. Tính toán điểm số Weighted Scoring cho từng phương pháp
        $ranked = [];

        foreach ($methods as $m) {
            $ppId = (int)$m['id'];
            $weightedSum = 0;
            $totalWeight = 0;

            // Tính tổng điểm trọng số
            foreach ($behaviorScores as $nhomId => $scoreData) {
                $w = $weightMap[$ppId][$nhomId] ?? 1.0;
                // Điểm trọng số cao thể hiện phương pháp phù hợp để khắc phục nhóm hành vi yếu.
                $improvementNeed = 100 - $scoreData['diem_pct'];
                $weightedSum += ($improvementNeed * $w);
                $totalWeight += $w;
            }

            $baseScore = $totalWeight > 0 ? ($weightedSum / $totalWeight) : 50;

            // Nhân hệ số tương thích môn học (70% điểm hành vi + 30% điểm tương thích môn học)
            $subjectCompatibility = $subjCompMap[$ppId] ?? 80;
            $finalScore = ($baseScore * 0.7) + ($subjectCompatibility * 0.3);

            // Áp dụng điểm thưởng từ luật đề xuất (Rule-based boost)
            $ruleExplanations = [];
            if (!empty($triggeredRules[$ppId])) {
                foreach ($triggeredRules[$ppId] as $tr) {
                    $finalScore += (float)$tr['diem_thuong'];
                    $ruleExplanations[] = $tr['giai_thich_mac_dinh'];
                }
            }

            // Giới hạn trong khoảng 0 - 100%
            $finalScore = min(99.5, max(30.0, round($finalScore, 1)));

            // Xây dựng giải thích mặc định nếu không có AI (FR-S04)
            $defaultReason = !empty($ruleExplanations) 
                ? implode(' ', $ruleExplanations)
                : "Phương pháp {$m['ten_phuong_phap']} đạt độ tương thích {$finalScore}% dựa trên các chỉ số quản lý thời gian, mức độ tập trung và đặc thù của môn học bạn đã chọn.";

            $ranked[] = [
                'phuong_phap_id'     => $ppId,
                'ma_phuong_phap'     => $m['ma_phuong_phap'],
                'ten_phuong_phap'    => $m['ten_phuong_phap'],
                'mo_ta_ngan'         => $m['mo_ta_ngan'],
                'dac_diem'           => $m['dac_diem'],
                'cach_ap_dung'       => $m['cach_ap_dung'],
                'uu_diem'            => $m['uu_diem'],
                'han_che'            => $m['han_che'],
                'icon'               => $m['icon'],
                'diem_phu_hop'       => $finalScore,
                'ly_do_de_xuat'      => $defaultReason,
                'huong_dan_ap_dung'  => $m['cach_ap_dung'],
                'nguon_giai_thich'   => 'he_thong_mac_dinh'
            ];
        }

        // 6. Sắp xếp giảm dần theo điểm phù hợp (thu_hang 1, 2, 3...)
        usort($ranked, fn($a, $b) => $b['diem_phu_hop'] <=> $a['diem_phu_hop']);

        // Gán thứ hạng
        $rank = 1;
        foreach ($ranked as &$item) {
            $item['thu_hang'] = $rank++;
        }

        return $ranked;
    }
}
