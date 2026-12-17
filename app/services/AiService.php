<?php
namespace App\Services;

use App\Core\Database;
use PDO;

//Service tích hợp Trí tuệ nhân tạo (AI Integration Layer)
//Đáp ứng đầy đủ các quy chuẩn kỹ thuật:
//NFR-11: API Key chỉ lưu ở backend, không đưa ra client
//NFR-12 & FR-S01: Chỉ gửi điểm số hành vi và tên môn học, không gửi bất kỳ thông tin định danh cá nhân nào (PII)
//NFR-15 & FR-S02: Kiểm soát hạn mức N lượt/ngày cho từng người dùng
// FR-S02: Lưu đệm kết quả (cache) cho cùng tổ hợp đầu vào
//NFR-28 & FR-S03: Thử lại với thời gian chờ tăng dần (exponential backoff) khi gặp lỗi 429
//NFR-28 & FR-S04: Khi AI lỗi hoặc không phản hồi, trả về nội dung dựng sẵn từ luật đề xuất
// NFR-34: Ghi log lỗi không chứa dữ liệu cá nhân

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
        $usage = $this->getUsage($userId);

        // 1. Tạo khóa băm đầu vào để kiểm tra Cache (FR-S02) - Không chứa PII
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
                'message'     => 'Kết quả tải từ bộ nhớ đệm',
                'usage'       => $usage
            ];
        }

        // 2. Kiểm tra hạn mức theo ngày (NFR-15)
        if (!$this->checkQuota($userId)) {
            return [
                'success'     => false,
                'explanation' => $defaultExplanation,
                'source'      => 'fallback',
                'message'     => "Bạn đã hết lượt gọi AI trong ngày (0/{$this->config['daily_limit']} lượt).",
                'error_code'  => 'AI_QUOTA_EXCEEDED',
                'usage'       => $usage
            ];
        }

        // 3. Nếu chưa cấu hình API Key, chuyển sang nội dung dựng sẵn (FR-S04)
        if (empty($this->config['api_key'])) {
            return [
                'success'     => false,
                'explanation' => $defaultExplanation,
                'source'      => 'fallback',
                'message'     => 'AI hiện không khả dụng do chưa được cấu hình. Đang dùng nội dung dựng sẵn.',
                'error_code'  => 'AI_NOT_CONFIGURED',
                'usage'       => $usage
            ];
        }

        // 4. Xây dựng Prompt (TUYỆT ĐỐI KHÔNG CHỨA PII - NFR-12, FR-S01)
        $scoreSummary = [];
        foreach ($behaviorScores as $nhom) {
            $scoreSummary[] = "- {$nhom['ten_nhom']}: {$nhom['diem_trung_binh']}/5.0 ({$nhom['diem_phan_tram']}%)";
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
            $usage = $this->getUsage($userId);
            return [
                'success'     => true,
                'explanation' => $content,
                'source'      => 'ai',
                'message'     => "Gọi AI thành công. Còn {$usage['remaining']} lượt trong hôm nay.",
                'usage'       => $usage
            ];
        }

        // 6. Xử lý khi AI gặp lỗi hoặc timeout: hiển thị nội dung dựng sẵn (NFR-28, FR-S04)
        $this->logCall($userId, $cacheHash, 'giai_thich_de_xuat', null, $aiResponse['status'], $aiResponse['error']);
        return [
            'success'     => false,
            'explanation' => $defaultExplanation,
            'source'      => 'fallback',
            'message'     => 'AI không khả dụng lúc này. Đang dùng nội dung dựng sẵn theo luật.',
            'error_code'  => $aiResponse['status'] === 'loi_429' ? 'AI_RATE_LIMIT' : 'AI_REQUEST_FAILED',
            'usage'       => $usage
        ];
    }

    // AI gợi ý kế hoạch học tập cá nhân hóa (FR-H11)
    
    public function suggestStudyPlan(int $userId, string $subjectName, string $methodName, string $goal, int $durationDays = 7): array {
        $usage = $this->getUsage($userId);
        $cachePayload = ['type' => 'plan', 'sub' => $subjectName, 'meth' => $methodName, 'goal' => $goal, 'days' => $durationDays];
        $cacheHash = hash('sha256', json_encode($cachePayload));

        $cached = $this->getCache($cacheHash);
        if ($cached) {
            $cachedPlan = json_decode($cached, true);
            if (is_array($cachedPlan)) {
                $this->logCall($userId, $cacheHash, 'goi_y_ke_hoach', $cached, 'cache_hit');
                return ['success' => true, 'plan' => $cachedPlan, 'source' => 'cache', 'message' => 'Kết quả được tải từ bộ nhớ đệm.', 'usage' => $usage];
            }
        }

        if (!$this->checkQuota($userId)) {
            return [
                'success' => false,
                'message' => "Bạn đã hết lượt gọi AI trong ngày (0/{$this->config['daily_limit']} lượt).",
                'error_code' => 'AI_QUOTA_EXCEEDED',
                'usage' => $usage
            ];
        }

        if (empty($this->config['api_key'])) {
            // Trả về kế hoạch mẫu dựng sẵn
            $fallbackPlan = [];
            for ($day = 1; $day <= $durationDays; $day++) {
                $fallbackPlan[] = [
                    'tieu_de' => "Ngày {$day}: {$methodName} - học môn {$subjectName}",
                    'thoi_luong' => $day % 3 === 0 ? 30 : 45,
                    'mo_ta' => 'Luyện tập theo mục tiêu đã đặt ra và ghi lại kết quả cuối buổi.'
                ];
            }
            return [
                'success' => false,
                'plan' => $fallbackPlan,
                'source' => 'fallback',
                'message' => 'AI không khả dụng do chưa được cấu hình. Đang dùng kế hoạch mẫu.',
                'error_code' => 'AI_NOT_CONFIGURED',
                'usage' => $usage
            ];
        }

        $prompt = "Bạn là trợ lý học tập AI. Hãy lập một lộ trình học tập gồm {$durationDays} ngày cho môn '{$subjectName}' áp dụng phương pháp '{$methodName}', nhằm đạt mục tiêu: '{$goal}'.
Trả về định dạng JSON thuần túy (không kèm codeblock markdown), gồm một mảng các object với các trường:
[{\"tieu_de\": \"Tiêu đề nhiệm vụ ngày...\", \"thoi_luong\": 45, \"mo_ta\": \"Mô tả ngắn cách làm...\"}]";

        $res = $this->callGeminiWithRetry($prompt, 2048, 'application/json');
        if ($res['success']) {
            $jsonStr = trim(preg_replace('/^```json|```$/m', '', $res['content']));
            $decoded = json_decode($jsonStr, true);
            if (is_array($decoded)) {
                $this->logCall($userId, $cacheHash, 'goi_y_ke_hoach', json_encode($decoded, JSON_UNESCAPED_UNICODE), 'thanh_cong');
                $usage = $this->getUsage($userId);
                return [
                    'success' => true,
                    'plan' => $decoded,
                    'source' => 'ai',
                    'message' => "Gọi AI thành công. Còn {$usage['remaining']} lượt trong hôm nay.",
                    'usage' => $usage
                ];
            }
        }
        if (!$res['success']) {
            error_log('[StudyPlan] Gemini failed: ' . ($res['error'] ?? 'Unknown error'));
        } else {
            error_log('[StudyPlan] JSON decode failed: ' . json_last_error_msg());
        }

        return [
            'success' => false,
            'message' => 'AI không khả dụng lúc này. Không thể tạo kế hoạch từ AI.',
            'error_code' => $res['status'] === 'loi_429' ? 'AI_RATE_LIMIT' : 'AI_REQUEST_FAILED',
            'usage' => $usage
        ];
    }

    //Gọi Google Gemini API với Exponential Backoff khi gặp lỗi 429
    
    private function callGeminiWithRetry(
        string $prompt,
        int $maxOutputTokens = 600,
        ?string $responseMimeType = null
    ): array {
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
                'maxOutputTokens' => $maxOutputTokens,
            ]
        ];
        if ($responseMimeType !== null) {
            $payload['generationConfig']['responseMimeType'] = $responseMimeType;
        }

        $maxRetries = (int)$this->config['max_retries'];
        $delayMs = (int)$this->config['retry_delay_ms'];

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            $ch = curl_init($url);
            $curlOptions = [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => (int)$this->config['timeout'],
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2
            ];

            if (defined('CURLSSLOPT_NATIVE_CA')) {
                $curlOptions[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
            }

            curl_setopt_array($ch, $curlOptions);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            if ($response === false) {
                error_log('[Gemini] cURL error: ' . $curlError);
            }

            if ($httpCode !== 200) {
                $errorData = json_decode((string)$response, true);

                $apiError = $errorData['error']['message'] ?? 'Unknown API error';

                error_log('[Gemini] HTTP Status: ' . $httpCode);
                error_log('[Gemini] API Error: ' . $apiError);
            }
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

    //Kiểm tra hạn mức gọi AI trong ngày của người dùng (NFR-15)
    
    private function checkQuota(int $userId): bool {
        $sql = "SELECT COUNT(*) FROM nhat_ky_goi_ai 
                WHERE nguoi_dung_id = :uid 
                AND DATE(thoi_diem_goi) = CURRENT_DATE 
                AND trang_thai_goi = 'thanh_cong'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        $count = (int)$stmt->fetchColumn();

        return $count < (int)$this->config['daily_limit'];
    }

    private function getUsage(int $userId): array {
        $limit = max(0, (int)$this->config['daily_limit']);
        $sql = "SELECT COUNT(*) FROM nhat_ky_goi_ai
                WHERE nguoi_dung_id = :uid
                AND DATE(thoi_diem_goi) = CURRENT_DATE
                AND trang_thai_goi = 'thanh_cong'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        $used = (int)$stmt->fetchColumn();

        return [
            'used' => min($used, $limit),
            'remaining' => max(0, $limit - $used),
            'limit' => $limit
        ];
    }

    //Lấy kết quả lưu đệm (Cache)
    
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

    //Ghi nhật ký cuộc gọi AI - Không chứa thông tin định danh (NFR-34)
    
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
