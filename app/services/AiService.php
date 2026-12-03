<?php
namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Service tích hợp Trí tuệ nhân tạo (AI Integration Layer)
 * Đáp ứng đầy đủ các quy chuẩn kỹ thuật:
 * - NFR-11: API Key chỉ lưu ở backend, không đưa ra client
 * - NFR-12 & FR-S01: Chỉ gửi điểm số hành vi và tên môn học, không gửi bất kỳ thông tin định danh cá nhân nào (PII)
 * - NFR-15 & FR-S02: Kiểm soát hạn mức N lượt/ngày cho từng người dùng
 * - FR-S02: Lưu đệm kết quả (cache) cho cùng tổ hợp đầu vào
 * - NFR-28 & FR-S03: Thử lại với thời gian chờ tăng dần (exponential backoff) khi gặp lỗi 429
 * - NFR-28 & FR-S04: Khi AI lỗi hoặc không phản hồi, trả về nội dung dựng sẵn từ luật đề xuất
 * - NFR-34: Ghi log lỗi không chứa dữ liệu cá nhân
 */
class AiService {
    private PDO $db;
    private array $config;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $allConfig = require APP_ROOT . '/config/config.php';
        $this->config = $allConfig['ai'];
    }

    /**
     * Tạo giải thích đề xuất phương pháp học tập cá nhân hóa
     * @param int $userId ID người dùng (chỉ để kiểm tra hạn mức và lưu cache)
     * @param string $subjectName Tên môn học
     * @param string $methodName Tên phương pháp
     * @param array $behaviorScores Điểm số các nhóm hành vi
     * @param string $defaultExplanation Giải thích dựng sẵn dự phòng
     * @return array ['success' => bool, 'explanation' => string, 'source' => 'ai'|'cache'|'fallback', 'message' => string]
     */
    public function generateExplanation(
        int $userId, 
        string $subjectName, 
        string $methodName, 
        array $behaviorScores, 
        string $defaultExplanation
    ): array {
        // 1. Kiểm tra hạn mức theo ngày (NFR-15)
        if (!$this->checkQuota($userId)) {
            return [
                'success'     => true,
                'explanation' => $defaultExplanation . " (Hệ thống chuyển sang nội dung giải thích dựng sẵn do bạn đã sử dụng hết hạn mức {$this->config['daily_limit']} lượt gọi AI trong ngày).",
                'source'      => 'fallback',
                'message'     => 'Đã đạt giới hạn số lượt AI trong ngày'
            ];
        }

        // 2. Tạo khóa băm đầu vào để kiểm tra Cache (FR-S02) - Không chứa PII
        $cachePayload = [
            'type'        => 'giai_thich_de_xuat',
            'subject'     => $subjectName,
            'method'      => $methodName,
            'scores'      => $behaviorScores
        ];
        $cacheHash = hash('sha256', json_encode($cachePayload));

        // Kiểm tra cache trong DB
        $cached = $this->getCache($cacheHash);
        if ($cached) {
            $this->logCall($userId, $cacheHash, 'giai_thich_de_xuat', $cached, 'cache_hit');
            return [
                'success'     => true,
                'explanation' => $cached,
                'source'      => 'cache',
                'message'     => 'Kết quả tải từ bộ nhớ đệm'
            ];
        }

        // 3. Nếu chưa cấu hình API Key, chuyển sang nội dung dựng sẵn (FR-S04)
        if (empty($this->config['api_key'])) {
            return [
                'success'     => true,
                'explanation' => $defaultExplanation,
                'source'      => 'fallback',
                'message'     => 'Dùng giải thích dựng sẵn theo luật đề xuất'
            ];
        }

        // 4. Xây dựng Prompt (TUYỆT ĐỐI KHÔNG CHỨA PII - NFR-12, FR-S01)
        $scoreSummary = [];
        foreach ($behaviorScores as $nhom) {
            $scoreSummary[] = "- {$nhom['ten_nhom']}: {$nhom['diem_tb']}/5.0 ({$nhom['diem_pct']}%)";
        }
        $scoresText = implode("\n", $scoreSummary);

        $prompt = "Bạn là trợ lý AI cố vấn học tập cá nhân hóa cho học sinh, sinh viên.
Hãy giải thích ngắn gọn, súc tích và truyền cảm hứng (khoảng 100 - 150 từ) lý do tại sao phương pháp '{$methodName}' lại đặc biệt phù hợp cho môn học '{$subjectName}', dựa trên kết quả đánh giá hành vi học tập sau:
{$scoresText}

Yêu cầu:
- Nêu rõ điểm hạn chế nào của người học sẽ được phương pháp này bù đắp.
- Đưa ra 2-3 gạch đầu dòng hướng dẫn thực tế để bắt đầu áp dụng ngay hôm nay.
- Ngôn ngữ tiếng Việt tự nhiên, động viên, dễ hiểu.";

        // 5. Gọi API với cơ chế Retry & Exponential Backoff khi gặp 429 (NFR-28, FR-S03)
        $aiResponse = $this->callGeminiWithRetry($prompt);

        if ($aiResponse['success']) {
            $content = $aiResponse['content'];
            // Lưu cache và log
            $this->logCall($userId, $cacheHash, 'giai_thich_de_xuat', $content, 'thanh_cong');
            return [
                'success'     => true,
                'explanation' => $content,
                'source'      => 'ai',
                'message'     => 'Nội dung do AI tạo thành công'
            ];
        }

        // 6. Xử lý khi AI gặp lỗi hoặc timeout: hiển thị nội dung dựng sẵn (NFR-28, FR-S04)
        $this->logCall($userId, $cacheHash, 'giai_thich_de_xuat', null, $aiResponse['status'], $aiResponse['error']);
        return [
            'success'     => true,
            'explanation' => $defaultExplanation,
            'source'      => 'fallback',
            'message'     => 'Không nhận được phản hồi từ AI, hiển thị nội dung dựng sẵn theo luật'
        ];
    }

    /**
     * AI gợi ý kế hoạch học tập cá nhân hóa (FR-H11)
     */
    public function suggestStudyPlan(int $userId, string $subjectName, string $methodName, string $goal, int $durationDays = 7): array {
        if (!$this->checkQuota($userId)) {
            return [
                'success' => false,
                'message' => 'Bạn đã sử dụng hết số lượt yêu cầu AI trong ngày hôm nay.'
            ];
        }

        $cachePayload = ['type' => 'plan', 'sub' => $subjectName, 'meth' => $methodName, 'goal' => $goal, 'days' => $durationDays];
        $cacheHash = hash('sha256', json_encode($cachePayload));

        $cached = $this->getCache($cacheHash);
        if ($cached) {
            return ['success' => true, 'plan' => json_decode($cached, true), 'source' => 'cache'];
        }

        if (empty($this->config['api_key'])) {
            // Trả về kế hoạch mẫu dựng sẵn
            $fallbackPlan = [
                ['tieu_de' => "Ngày 1: Khởi động với {$methodName} - Đọc tài liệu chương 1 môn {$subjectName}", 'thoi_luong' => 45],
                ['tieu_de' => "Ngày 2: Luyện tập 2 phiên {$methodName} giải bài tập cơ bản", 'thoi_luong' => 60],
                ['tieu_de' => "Ngày 3: Tổng hợp các khái niệm khó và tự kiểm tra lại", 'thoi_luong' => 45],
                ['tieu_de' => "Ngày 4: Nghỉ ngơi ngắn hoặc xem lại video bài giảng", 'thoi_luong' => 30],
                ['tieu_de' => "Ngày 5: Thực hành bài tập nâng cao theo tiến độ", 'thoi_luong' => 60],
                ['tieu_de' => "Ngày 6: Đánh giá kết quả tuần và điều chỉnh phương pháp", 'thoi_luong' => 45],
                ['tieu_de' => "Ngày 7: Ôn tập tổng kết và hoàn thành mục tiêu", 'thoi_luong' => 30],
            ];
            return ['success' => true, 'plan' => $fallbackPlan, 'source' => 'fallback'];
        }

        $prompt = "Bạn là trợ lý học tập AI. Hãy lập một lộ trình học tập gồm {$durationDays} ngày cho môn '{$subjectName}' áp dụng phương pháp '{$methodName}', nhằm đạt mục tiêu: '{$goal}'.
Trả về định dạng JSON thuần túy (không kèm codeblock markdown), gồm một mảng các object với các trường:
[{\"tieu_de\": \"Tiêu đề nhiệm vụ ngày...\", \"thoi_luong\": 45, \"mo_ta\": \"Mô tả ngắn cách làm...\"}]";

        $res = $this->callGeminiWithRetry($prompt);
        if ($res['success']) {
            $jsonStr = trim(preg_replace('/^```json|```$/m', '', $res['content']));
            $decoded = json_decode($jsonStr, true);
            if (is_array($decoded)) {
                $this->logCall($userId, $cacheHash, 'goi_y_ke_hoach', json_encode($decoded, JSON_UNESCAPED_UNICODE), 'thanh_cong');
                return ['success' => true, 'plan' => $decoded, 'source' => 'ai'];
            }
        }

        return ['success' => false, 'message' => 'Không thể tạo kế hoạch từ AI lúc này.'];
    }

    /**
     * Gọi Google Gemini API với Exponential Backoff khi gặp lỗi 429
     */
    private function callGeminiWithRetry(string $prompt): array {
        $apiKey = $this->config['api_key'];
        $model = $this->config['model'] ?: 'gemini-1.5-flash';
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature'     => 0.7,
                'maxOutputTokens' => 600,
            ]
        ];

        $maxRetries = (int)$this->config['max_retries'];
        $delayMs = (int)$this->config['retry_delay_ms'];

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => (int)$this->config['timeout'],
                CURLOPT_SSL_VERIFYPEER => false // Cho môi trường localhost Windows
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($httpCode === 200 && $response) {
                $data = json_decode($response, true);
                $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
                if (!empty($text)) {
                    return ['success' => true, 'content' => trim($text), 'status' => 'thanh_cong'];
                }
            }

            // Gặp lỗi 429: Quá tải rate-limit -> Thử lại với exponential backoff (FR-S03, NFR-28)
            if ($httpCode === 429 && $attempt < $maxRetries) {
                usleep($delayMs * 1000);
                $delayMs *= 2; // Tăng thời gian chờ gấp đôi (1s -> 2s -> 4s)
                continue;
            }

            // Lỗi khác hoặc hết lượt thử
            $status = ($httpCode === 429) ? 'loi_429' : 'loi_khac';
            $errorMsg = $curlError ?: "HTTP {$httpCode}: " . substr((string)$response, 0, 200);
            return ['success' => false, 'status' => $status, 'error' => $errorMsg];
        }

        return ['success' => false, 'status' => 'loi_khac', 'error' => 'Vượt quá số lần thử lại tối đa'];
    }

    /**
     * Kiểm tra hạn mức gọi AI trong ngày của người dùng (NFR-15)
     */
    private function checkQuota(int $userId): bool {
        $sql = "SELECT COUNT(*) FROM nhat_ky_goi_ai 
                WHERE nguoi_dung_id = :uid 
                AND DATE(thoi_diem_goi) = CURRENT_DATE 
                AND trang_thai_goi IN ('thanh_cong', 'cache_hit')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        $count = (int)$stmt->fetchColumn();

        return $count < (int)$this->config['daily_limit'];
    }

    /**
     * Lấy kết quả lưu đệm (Cache)
     */
    private function getCache(string $hash): ?string {
        $sql = "SELECT ket_qua_tra_ve FROM nhat_ky_goi_ai 
                WHERE khoa_dau_vao_hash = :hash 
                AND trang_thai_goi = 'thanh_cong' 
                AND ket_qua_tra_ve IS NOT NULL 
                ORDER BY thoi_diem_goi DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':hash' => $hash]);
        $res = $stmt->fetchColumn();
        return $res ?: null;
    }

    /**
     * Ghi nhật ký cuộc gọi AI - Không chứa thông tin định danh (NFR-34)
     */
    private function logCall(
        int $userId, 
        string $hash, 
        string $type, 
        ?string $result, 
        string $status, 
        ?string $error = null
    ): void {
        $sql = "INSERT INTO nhat_ky_goi_ai 
                (nguoi_dung_id, khoa_dau_vao_hash, loai_yeu_cau, ket_qua_tra_ve, trang_thai_goi, thong_tin_loi, thoi_diem_goi) 
                VALUES (:uid, :hash, :type, :result, :status, :error, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':uid'    => $userId,
            ':hash'   => $hash,
            ':type'   => $type,
            ':result' => $result,
            ':status' => $status,
            ':error'  => $error
        ]);
    }
}
