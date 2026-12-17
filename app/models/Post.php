<?php
namespace App\Models;

use App\Core\Model;
use PDO;

// Model Bài viết và Bình luận cộng đồng (BaiViet, BinhLuan, TuNguTuc)
//Tuân thủ: FR-K06, FR-H18..H21, FR-A07, FR-A10
 
class Post extends Model {
    protected string $table = 'bai_viet';

    //Lấy danh sách bài viết kèm tìm kiếm và bộ lọc phương pháp, môn học (FR-H19)
    
    public function getPosts(?int $methodId = null, ?int $subjectId = null, ?string $keyword = null, int $page = 1, int $perPage = 10): array {
        $where = ["b.trang_thai = 'hien_thi'"];
        $params = [];

        if ($methodId) {
            $where[] = "b.phuong_phap_id = :method_id";
            $params[':method_id'] = $methodId;
        }

        if ($subjectId) {
            $where[] = "EXISTS (SELECT 1 FROM bai_viet_mon_hoc bm WHERE bm.bai_viet_id = b.id AND bm.mon_hoc_id = :subj_id)";
            $params[':subj_id'] = $subjectId;
        }

        if ($keyword && trim($keyword) !== '') {
            $where[] = "(b.tieu_de LIKE :kw_title OR b.noi_dung LIKE :kw_content)";
            $pattern = '%' . trim($keyword) . '%';
            $params[':kw_title'] = $pattern;
            $params[':kw_content'] = $pattern;
        }

        $whereClause = implode(' AND ', $where);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT b.*, u.ho_ten as tac_gia, p.ten_phuong_phap, p.icon as method_icon,
                       (SELECT COUNT(*) FROM binh_luan WHERE bai_viet_id = b.id AND trang_thai = 'hien_thi') as so_binh_luan
                FROM `{$this->table}` b
                JOIN `nguoi_dung` u ON b.nguoi_dung_id = u.id
                JOIN `phuong_phap_hoc_tap` p ON b.phuong_phap_id = p.id
                WHERE {$whereClause}
                ORDER BY b.ngay_tao DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $posts = $stmt->fetchAll();

        // Gắn danh sách môn học liên kết
        foreach ($posts as &$post) {
            $post['mon_hoc'] = $this->fetchAll(
                "SELECT m.ten_mon, m.icon FROM mon_hoc m 
                 JOIN bai_viet_mon_hoc bm ON m.id = bm.mon_hoc_id 
                 WHERE bm.bai_viet_id = :bid", 
                [':bid' => $post['id']]
            );
        }

        return $posts;
    }

    //Lấy chi tiết bài viết kèm tăng lượt xem
    public function getDetail(int $id): ?array {
        $sql = "SELECT b.*, u.ho_ten as tac_gia, p.ten_phuong_phap, p.icon as method_icon 
                FROM `{$this->table}` b
                JOIN `nguoi_dung` u ON b.nguoi_dung_id = u.id
                JOIN `phuong_phap_hoc_tap` p ON b.phuong_phap_id = p.id
                WHERE b.id = :id LIMIT 1";
        $post = $this->fetch($sql, [':id' => $id]);
        if (!$post) return null;

        // Tăng lượt xem
        $this->execute("UPDATE `{$this->table}` SET luot_xem = luot_xem + 1 WHERE id = :id", [':id' => $id]);

        $post['mon_hoc'] = $this->fetchAll(
            "SELECT m.ten_mon, m.id FROM mon_hoc m 
             JOIN bai_viet_mon_hoc bm ON m.id = bm.mon_hoc_id 
             WHERE bm.bai_viet_id = :bid", 
            [':bid' => $id]
        );

        return $post;
    }

    //Tạo bài viết mới
    
    public function createPost(int $userId, int $methodId, string $tieuDe, string $noiDung, array $subjectIds = []): int {
        $this->beginTransaction();
        try {
            $sql = "INSERT INTO `{$this->table}` 
                    (`nguoi_dung_id`, `phuong_phap_id`, `tieu_de`, `noi_dung`, `trang_thai`, `ngay_tao`) 
                    VALUES (:uid, :pp_id, :tieu_de, :noi_dung, 'hien_thi', NOW())";
            $this->query($sql, [
                ':uid'      => $userId,
                ':pp_id'    => $methodId,
                ':tieu_de'  => $tieuDe,
                ':noi_dung' => $noiDung
            ]);
            $postId = (int)$this->lastInsertId();

            if (!empty($subjectIds)) {
                $subStmt = $this->db->prepare("INSERT INTO `bai_viet_mon_hoc` (`bai_viet_id`, `mon_hoc_id`) VALUES (:bid, :mid)");
                foreach ($subjectIds as $mid) {
                    $subStmt->execute([':bid' => $postId, ':mid' => (int)$mid]);
                }
            }

            $this->commit();
            return $postId;
        } catch (\Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    //Xóa bài viết (kiểm tra quyền sở hữu hoặc admin)

    public function deletePost(int $postId, int $userId, bool $isAdmin = false): bool {
        $post = $this->findById($postId);
        if (!$post) return false;

        if ((int)$post['nguoi_dung_id'] !== $userId && !$isAdmin) {
            return false;
        }

        return $this->deleteById($postId);
    }
}
