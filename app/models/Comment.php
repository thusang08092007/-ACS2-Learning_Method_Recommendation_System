<?php
namespace App\Models;

use App\Core\Model;
use App\Services\ProfanityFilterService;

/**
 * Model Bình luận bài viết và Kiểm duyệt (BinhLuan, TuNguTuc)
 * Tuân thủ: FR-H20, FR-H21, FR-A07, FR-A10
 */
class Comment extends Model {
    protected string $table = 'binh_luan';

    /**
     * Lấy danh sách bình luận được hiển thị của bài viết
     * Nếu người dùng hiện tại có bình luận bị ẩn tự động, họ vẫn nhìn thấy bình luận của mình kèm cảnh báo
     */
    public function getCommentsForPost(int $postId, ?int $currentUserId = null): array {
        $sql = "SELECT c.*, u.ho_ten, u.vai_tro 
                FROM `{$this->table}` c
                JOIN `nguoi_dung` u ON c.nguoi_dung_id = u.id
                WHERE c.bai_viet_id = :bid 
                  AND (c.trang_thai = 'hien_thi' OR (c.trang_thai = 'bi_an_tu_dong' AND c.nguoi_dung_id = :uid))
                ORDER BY c.ngay_tao ASC";
        return $this->fetchAll($sql, [':bid' => $postId, ':uid' => $currentUserId ?: 0]);
    }

    /**
     * Thêm bình luận mới kèm lọc từ ngữ tục tự động (FR-H21, NFR-10)
     * Bình luận chứa từ tục sẽ bị tự động ẩn và thông báo cho người bình luận
     */
    public function addComment(int $postId, int $userId, string $content): array {
        $filterService = new ProfanityFilterService();
        $checkResult = $filterService->check($content);

        $trangThai = 'hien_thi';
        $lyDoAn = null;
        $message = 'Bình luận của bạn đã được đăng thành công.';

        if (!$checkResult['is_clean']) {
            $trangThai = 'bi_an_tu_dong';
            $detectedStr = implode(', ', $checkResult['detected_words']);
            $lyDoAn = "Hệ thống tự động ẩn do chứa từ ngữ không phù hợp: [{$detectedStr}]";
            $message = 'Bình luận của bạn chứa từ ngữ không phù hợp và đã bị tự động ẩn với người dùng khác. Vui lòng chỉnh sửa lại.';
        }

        $sql = "INSERT INTO `{$this->table}` 
                (`bai_viet_id`, `nguoi_dung_id`, `noi_dung`, `trang_thai`, `ly_do_an`, `ngay_tao`) 
                VALUES (:bid, :uid, :noi_dung, :status, :ly_do, NOW())";
        $this->query($sql, [
            ':bid'      => $postId,
            ':uid'      => $userId,
            ':noi_dung' => $content,
            ':status'   => $trangThai,
            ':ly_do'    => $lyDoAn
        ]);

        $commentId = (int)$this->lastInsertId();

        return [
            'id'             => $commentId,
            'trang_thai'     => $trangThai,
            'is_hidden'      => ($trangThai !== 'hien_thi'),
            'message'        => $message,
            'detected_words' => $checkResult['detected_words']
        ];
    }

    /**
     * Quản trị viên: Lấy danh sách bình luận bị ẩn để kiểm duyệt (FR-A07, UC-30)
     */
    public function getPendingModerationComments(): array {
        $sql = "SELECT c.*, u.ho_ten, u.email, b.tieu_de as tieu_de_bai_viet
                FROM `{$this->table}` c
                JOIN `nguoi_dung` u ON c.nguoi_dung_id = u.id
                JOIN `bai_viet` b ON c.bai_viet_id = b.id
                WHERE c.trang_thai IN ('bi_an_tu_dong', 'bi_an_boi_admin')
                ORDER BY c.ngay_tao DESC";
        return $this->fetchAll($sql);
    }

    /**
     * Quản trị viên khôi phục hoặc xóa bình luận
     */
    public function updateModerationStatus(int $commentId, string $action): bool {
        if ($action === 'restore') {
            $sql = "UPDATE `{$this->table}` SET trang_thai = 'hien_thi', ly_do_an = NULL WHERE id = :id";
            return $this->execute($sql, [':id' => $commentId]);
        } elseif ($action === 'delete') {
            return $this->deleteById($commentId);
        } elseif ($action === 'hide') {
            $sql = "UPDATE `{$this->table}` SET trang_thai = 'bi_an_boi_admin', ly_do_an = 'Bị ẩn bởi Quản trị viên' WHERE id = :id";
            return $this->execute($sql, [':id' => $commentId]);
        }
        return false;
    }
}
