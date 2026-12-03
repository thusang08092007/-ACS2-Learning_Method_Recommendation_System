<?php
namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Service lọc từ ngữ tục và nội dung nhạy cảm trong bình luận cộng đồng
 * Tuân thủ: FR-H21, FR-A10, NFR-01 (không làm chậm thao tác gửi bình luận)
 */
class ProfanityFilterService {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Kiểm tra nội dung bình luận có chứa từ ngữ tục hay không
     * @param string $content Nội dung bình luận người dùng nhập
     * @return array ['is_clean' => bool, 'detected_words' => string[]]
     */
    public function check(string $content): array {
        // Lấy danh sách từ ngữ tục đang kích hoạt (trang_thai = 1)
        $stmt = $this->db->query("SELECT tu_ngu FROM tu_ngu_tuc WHERE trang_thai = 1");
        $words = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($words)) {
            return ['is_clean' => true, 'detected_words' => []];
        }

        $detected = [];
        $normalizedContent = $this->normalizeText($content);

        foreach ($words as $word) {
            $word = trim($word);
            if ($word === '') continue;

            $normalizedWord = $this->normalizeText($word);
            // Tìm kiếm ranh giới từ hoặc cụm từ
            $pattern = '/\b' . preg_quote($normalizedWord, '/') . '\b/iu';

            if (preg_match($pattern, $normalizedContent)) {
                $detected[] = $word;
            }
        }

        return [
            'is_clean'        => empty($detected),
            'detected_words'  => array_unique($detected)
        ];
    }

    /**
     * Chuẩn hóa văn bản: chuyển về chữ thường, giảm khoảng trắng thừa
     */
    private function normalizeText(string $text): string {
        $text = mb_strtolower($text, 'UTF-8');
        // Thay thế ký tự ngắt hoặc ký tự đặc biệt lách luật bằng khoảng trắng
        $text = preg_replace('/[.,_\-*#@!$%^&()+=\/\\\]+/u', ' ', $text);
        return preg_replace('/\s+/u', ' ', trim($text));
    }
}
