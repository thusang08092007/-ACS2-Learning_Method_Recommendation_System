-- ==============================================================================
-- ĐỒ ÁN CƠ SỞ 2: HỆ THỐNG GỢI Ý PHƯƠNG PHÁP HỌC TẬP CÁ NHÂN HÓA
-- (Personalized Study Method Recommendation System)
-- Thiết kế Cơ sở dữ liệu MySQL ánh xạ từ Biểu đồ Lớp (Class Diagram)
-- Phiên bản: 1.0 (Chuẩn hóa UTF-8, InnoDB, Transaction-safe, Full Sample Data)
-- ==============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. TẠO CƠ SỞ DỮ LIỆU
CREATE DATABASE IF NOT EXISTS `dacs2_study_recommendation` 
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `dacs2_study_recommendation`;

-- ------------------------------------------------------------------------------
-- 2. BẢNG NGƯỜI DÙNG (Kế thừa NguoiDung -> NguoiHoc, QuanTriVien)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `nguoi_dung`;
CREATE TABLE `nguoi_dung` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ho_ten` VARCHAR(100) NOT NULL COMMENT 'Họ và tên người dùng',
    `email` VARCHAR(150) NOT NULL UNIQUE COMMENT 'Email đăng nhập',
    `mat_khau` VARCHAR(255) NOT NULL COMMENT 'Mật khẩu băm Bcrypt an toàn',
    `vai_tro` ENUM('khach', 'nguoi_hoc', 'quan_tri_vien') NOT NULL DEFAULT 'nguoi_hoc' COMMENT 'Phân quyền tác nhân',
    `trang_thai` ENUM('hoat_dong', 'bi_khoa') NOT NULL DEFAULT 'hoat_dong' COMMENT 'Trạng thái tài khoản',
    `mon_hoc_quan_tam` VARCHAR(255) NULL COMMENT 'Môn học quan tâm mặc định của người học',
    `muc_tieu_hoc_tap` TEXT NULL COMMENT 'Mục tiêu học tập cá nhân',
    `dong_y_thu_thap_du_lieu` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Xác nhận thông báo thu thập dữ liệu (NFR-14)',
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `ngay_cap_nhat` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_email` (`email`),
    INDEX `idx_vai_tro` (`vai_tro`),
    INDEX `idx_trang_thai` (`trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bảng người dùng hệ thống';

-- ------------------------------------------------------------------------------
-- 3. BẢNG MÔN HỌC (MonHoc)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `mon_hoc`;
CREATE TABLE `mon_hoc` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_mon` VARCHAR(50) NOT NULL UNIQUE COMMENT 'Mã định danh môn học',
    `ten_mon` VARCHAR(150) NOT NULL COMMENT 'Tên môn học',
    `mo_ta` TEXT NULL COMMENT 'Mô tả đặc điểm môn học',
    `icon` VARCHAR(100) DEFAULT 'book' COMMENT 'Biểu tượng hiển thị giao diện',
    `thu_tu` INT DEFAULT 0 COMMENT 'Thứ tự ưu tiên hiển thị',
    `trang_thai` TINYINT(1) DEFAULT 1 COMMENT '1: Hoạt động, 0: Ẩn',
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Danh mục môn học';

-- ------------------------------------------------------------------------------
-- 4. BẢNG PHƯƠNG PHÁP HỌC TẬP (PhuongPhapHocTap)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `phuong_phap_hoc_tap`;
CREATE TABLE `phuong_phap_hoc_tap` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_phuong_phap` VARCHAR(50) NOT NULL UNIQUE COMMENT 'Mã định danh phương pháp',
    `ten_phuong_phap` VARCHAR(150) NOT NULL COMMENT 'Tên phương pháp học tập',
    `mo_ta_ngan` VARCHAR(500) NOT NULL COMMENT 'Tóm tắt ngắn gọn',
    `mo_ta_chi_tiet` LONGTEXT NOT NULL COMMENT 'Mô tả chi tiết nguyên lý',
    `dac_diem` TEXT NOT NULL COMMENT 'Đặc điểm cốt lõi của phương pháp',
    `cach_ap_dung` LONGTEXT NOT NULL COMMENT 'Hướng dẫn từng bước thực hiện',
    `uu_diem` TEXT NOT NULL COMMENT 'Các ưu điểm nổi bật',
    `han_che` TEXT NOT NULL COMMENT 'Các mặt hạn chế cần lưu ý',
    `icon` VARCHAR(100) DEFAULT 'lightbulb' COMMENT 'Icon phương pháp',
    `hinh_anh` VARCHAR(255) NULL COMMENT 'Ảnh minh họa nếu có',
    `trang_thai` TINYINT(1) DEFAULT 1 COMMENT '1: Hoạt động, 0: Tạm ẩn',
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `ngay_cap_nhat` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_ma_pp` (`ma_phuong_phap`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Danh mục các phương pháp học tập';

-- ------------------------------------------------------------------------------
-- 5. BẢNG QUAN HỆ PHƯƠNG PHÁP - MÔN HỌC (PhuongPhap - MonHoc: N - N)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `phuong_phap_mon_hoc`;
CREATE TABLE `phuong_phap_mon_hoc` (
    `phuong_phap_id` INT NOT NULL,
    `mon_hoc_id` INT NOT NULL,
    `muc_do_phu_hop` INT DEFAULT 100 COMMENT 'Hệ số tương thích cơ bản (0 - 100%)',
    PRIMARY KEY (`phuong_phap_id`, `mon_hoc_id`),
    CONSTRAINT `fk_ppmh_pp` FOREIGN KEY (`phuong_phap_id`) REFERENCES `phuong_phap_hoc_tap`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ppmh_mh` FOREIGN KEY (`mon_hoc_id`) REFERENCES `mon_hoc`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bảng liên kết N-N Phương pháp và Môn học phù hợp';

-- ------------------------------------------------------------------------------
-- 6. BẢNG NHÓM HÀNH VI (NhomHanhVi)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `nhom_hanh_vi`;
CREATE TABLE `nhom_hanh_vi` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_nhom` VARCHAR(50) NOT NULL UNIQUE COMMENT 'Mã nhóm: TIME, FOCUS, REVIEW, AUTONOMY, PROACTIVE, PERSIST',
    `ten_nhom` VARCHAR(150) NOT NULL COMMENT 'Tên nhóm hành vi học tập',
    `mo_ta` TEXT NULL COMMENT 'Mô tả ý nghĩa nhóm hành vi',
    `thu_tu` INT DEFAULT 0 COMMENT 'Thứ tự hiển thị',
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Danh mục 6 nhóm hành vi học tập';

-- ------------------------------------------------------------------------------
-- 7. BẢNG CÂU HỎI ĐÁNH GIÁ (CauHoi)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `cau_hoi`;
CREATE TABLE `cau_hoi` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nhom_hanh_vi_id` INT NOT NULL COMMENT 'Khóa ngoại đến nhóm hành vi',
    `noi_dung_cau_hoi` TEXT NOT NULL COMMENT 'Nội dung câu trắc nghiệm hành vi',
    `thu_tu` INT DEFAULT 0 COMMENT 'Thứ tự xuất hiện trong bài khảo sát',
    `trang_thai` TINYINT(1) DEFAULT 1 COMMENT '1: Hoạt động, 0: Vô hiệu hóa',
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_cauhoi_nhom` FOREIGN KEY (`nhom_hanh_vi_id`) REFERENCES `nhom_hanh_vi`(`id`) ON DELETE CASCADE,
    INDEX `idx_cauhoi_nhom` (`nhom_hanh_vi_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Ngân hàng câu hỏi trắc nghiệm đánh giá hành vi';

-- ------------------------------------------------------------------------------
-- 8. BẢNG BÀI ĐÁNH GIÁ (BaiDanhGia)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `bai_danh_gia`;
CREATE TABLE `bai_danh_gia` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nguoi_dung_id` INT NOT NULL COMMENT 'Người học thực hiện đánh giá',
    `mon_hoc_id` INT NOT NULL COMMENT 'Môn học lựa chọn trước khi làm khảo sát',
    `muc_tieu_hoc_tap` VARCHAR(255) NOT NULL COMMENT 'Mục tiêu học tập cụ thể',
    `tong_diem` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Tổng điểm toàn bài',
    `ghi_chu` TEXT NULL COMMENT 'Ghi chú tự đánh giá của người học',
    `thoi_diem_nop` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm nộp bài đánh giá',
    CONSTRAINT `fk_baidanhgia_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_baidanhgia_mon` FOREIGN KEY (`mon_hoc_id`) REFERENCES `mon_hoc`(`id`) ON DELETE CASCADE,
    INDEX `idx_bdg_user` (`nguoi_dung_id`),
    INDEX `idx_bdg_thoidiem` (`thoi_diem_nop`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lịch sử các lần làm khảo sát đánh giá hành vi';

-- ------------------------------------------------------------------------------
-- 9. BẢNG CÂU TRẢ LỜI CHI TIẾT (CauTraLoi)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `cau_tra_loi`;
CREATE TABLE `cau_tra_loi` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `bai_danh_gia_id` INT NOT NULL,
    `cau_hoi_id` INT NOT NULL,
    `diem_so` TINYINT NOT NULL COMMENT 'Thang đo Likert từ 1 (Rất không đồng ý) đến 5 (Rất đồng ý)',
    CONSTRAINT `fk_ctl_bai` FOREIGN KEY (`bai_danh_gia_id`) REFERENCES `bai_danh_gia`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ctl_cauhoi` FOREIGN KEY (`cau_hoi_id`) REFERENCES `cau_hoi`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_bai_cauhoi` (`bai_danh_gia_id`, `cau_hoi_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Chi tiết điểm số từng câu trả lời của bài đánh giá';

-- ------------------------------------------------------------------------------
-- 10. BẢNG ĐIỂM NHÓM HÀNH VI (DiemNhomHanhVi)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `diem_nhom_hanh_vi`;
CREATE TABLE `diem_nhom_hanh_vi` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `bai_danh_gia_id` INT NOT NULL,
    `nhom_hanh_vi_id` INT NOT NULL,
    `diem_trung_binh` DECIMAL(4,2) NOT NULL COMMENT 'Điểm TB thang 1.0 - 5.0',
    `diem_phan_tram` DECIMAL(5,2) NOT NULL COMMENT 'Quy đổi phần trăm 0 - 100% để vẽ biểu đồ radar',
    CONSTRAINT `fk_dnhv_bai` FOREIGN KEY (`bai_danh_gia_id`) REFERENCES `bai_danh_gia`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_dnhv_nhom` FOREIGN KEY (`nhom_hanh_vi_id`) REFERENCES `nhom_hanh_vi`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_bai_nhom` (`bai_danh_gia_id`, `nhom_hanh_vi_id`),
    INDEX `idx_dnhv_bai` (`bai_danh_gia_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tổng hợp điểm số theo từng nhóm hành vi';

-- ------------------------------------------------------------------------------
-- 11. BẢNG TRỌNG SỐ CHẤM ĐIỂM (TrongSoChamDiem)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `trong_so_cham_diem`;
CREATE TABLE `trong_so_cham_diem` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `phuong_phap_id` INT NOT NULL,
    `nhom_hanh_vi_id` INT NOT NULL,
    `trong_so` DECIMAL(4,2) NOT NULL DEFAULT 1.00 COMMENT 'Hệ số tương quan (0.0 đến 3.0)',
    CONSTRAINT `fk_tscd_pp` FOREIGN KEY (`phuong_phap_id`) REFERENCES `phuong_phap_hoc_tap`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_tscd_nhom` FOREIGN KEY (`nhom_hanh_vi_id`) REFERENCES `nhom_hanh_vi`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_pp_nhom` (`phuong_phap_id`, `nhom_hanh_vi_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Ma trận trọng số phục vụ thuật toán Weighted Scoring';

-- ------------------------------------------------------------------------------
-- 12. BẢNG LUẬT ĐỀ XUẤT (LuatDeXuat)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `luat_de_xuat`;
CREATE TABLE `luat_de_xuat` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ten_luat` VARCHAR(150) NOT NULL COMMENT 'Tên quy tắc đề xuất',
    `mo_ta` TEXT NULL COMMENT 'Mô tả mục đích áp dụng luật',
    `dieu_kien_mon_hoc_id` INT NULL COMMENT 'Môn học áp dụng (NULL = áp dụng cho mọi môn)',
    `dieu_kien_nhom_hanh_vi_id` INT NOT NULL COMMENT 'Nhóm hành vi cần kiểm tra ngưỡng',
    `toan_tu` ENUM('<', '<=', '>', '>=', '==') NOT NULL COMMENT 'Toán tử so sánh',
    `nguong_diem` DECIMAL(4,2) NOT NULL COMMENT 'Ngưỡng điểm TB (thang 1.0 - 5.0)',
    `phuong_phap_uu_tien_id` INT NOT NULL COMMENT 'Phương pháp được ưu tiên kích hoạt',
    `diem_thuong` DECIMAL(5,2) DEFAULT 10.00 COMMENT 'Điểm thưởng cộng thêm vào kết quả xếp hạng',
    `giai_thich_mac_dinh` TEXT NOT NULL COMMENT 'Nội dung giải thích dựng sẵn dự phòng khi AI không khả dụng (FR-S04)',
    `trang_thai` TINYINT(1) DEFAULT 1 COMMENT '1: Kích hoạt, 0: Tạm dừng',
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_luat_mon` FOREIGN KEY (`dieu_kien_mon_hoc_id`) REFERENCES `mon_hoc`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_luat_nhom` FOREIGN KEY (`dieu_kien_nhom_hanh_vi_id`) REFERENCES `nhom_hanh_vi`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_luat_pp` FOREIGN KEY (`phuong_phap_uu_tien_id`) REFERENCES `phuong_phap_hoc_tap`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tập luật đề xuất kết hợp (Rule-based recommendation)';

-- ------------------------------------------------------------------------------
-- 13. BẢNG KẾT QUẢ ĐỀ XUẤT (KetQuaDeXuat)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `ket_qua_de_xuat`;
CREATE TABLE `ket_qua_de_xuat` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `bai_danh_gia_id` INT NOT NULL,
    `phuong_phap_id` INT NOT NULL,
    `diem_phu_hop` DECIMAL(5,2) NOT NULL COMMENT 'Điểm số độ phù hợp tính toán (0 - 100%)',
    `thu_hang` INT NOT NULL COMMENT 'Vị trí xếp hạng ưu tiên (1, 2, 3...)',
    `ly_do_de_xuat` LONGTEXT NOT NULL COMMENT 'Giải thích lý do phù hợp',
    `huong_dan_ap_dung` LONGTEXT NOT NULL COMMENT 'Hướng dẫn áp dụng phương pháp',
    `nguon_giai_thich` ENUM('ai', 'he_thong_mac_dinh') DEFAULT 'he_thong_mac_dinh' COMMENT 'Nguồn gốc nội dung giải thích',
    `thoi_diem_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_kqdx_bai` FOREIGN KEY (`bai_danh_gia_id`) REFERENCES `bai_danh_gia`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_kqdx_pp` FOREIGN KEY (`phuong_phap_id`) REFERENCES `phuong_phap_hoc_tap`(`id`) ON DELETE CASCADE,
    INDEX `idx_kqdx_bai` (`bai_danh_gia_id`),
    INDEX `idx_kqdx_hang` (`thu_hang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Kết quả đề xuất phương pháp học tập cho từng bài khảo sát';

-- ------------------------------------------------------------------------------
-- 14. BẢNG KẾ HOẠCH HỌC TẬP (KeHoachHocTap)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `ke_hoach_hoc_tap`;
CREATE TABLE `ke_hoach_hoc_tap` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nguoi_dung_id` INT NOT NULL COMMENT 'Người sở hữu kế hoạch',
    `phuong_phap_id` INT NULL COMMENT 'Phương pháp áp dụng (NULL nếu tự lên lịch)',
    `mon_hoc_id` INT NOT NULL COMMENT 'Môn học cần cải thiện',
    `tieu_de` VARCHAR(200) NOT NULL COMMENT 'Tiêu đề kế hoạch học tập',
    `loai_ke_hoach` ENUM('ngay', 'tuan') DEFAULT 'tuan' COMMENT 'Lập theo ngày hoặc theo tuần',
    `muc_tieu` TEXT NOT NULL COMMENT 'Mục tiêu cụ thể cần đạt',
    `ngay_bat_dau` DATE NOT NULL,
    `ngay_ket_thuc` DATE NOT NULL,
    `trang_thai` ENUM('dang_thuc_hien', 'hoan_thanh', 'tam_dung', 'huy') DEFAULT 'dang_thuc_hien',
    `nguon_tao` ENUM('tu_tao', 'ai_goi_y') DEFAULT 'tu_tao' COMMENT 'Phân loại nguồn tạo kế hoạch',
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_kh_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_kh_pp` FOREIGN KEY (`phuong_phap_id`) REFERENCES `phuong_phap_hoc_tap`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_kh_mon` FOREIGN KEY (`mon_hoc_id`) REFERENCES `mon_hoc`(`id`) ON DELETE CASCADE,
    INDEX `idx_kh_user` (`nguoi_dung_id`),
    INDEX `idx_kh_trangthai` (`trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Kế hoạch học tập cá nhân hóa của người học';

-- ------------------------------------------------------------------------------
-- 15. BẢNG NHIỆM VỤ TRONG KẾ HOẠCH (NhiemVu)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `nhiem_vu`;
CREATE TABLE `nhiem_vu` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ke_hoach_id` INT NOT NULL,
    `tieu_de` VARCHAR(255) NOT NULL COMMENT 'Nội dung nhiệm vụ học tập',
    `mo_ta` TEXT NULL COMMENT 'Mô tả chi tiết nhiệm vụ',
    `han_chot` DATETIME NULL COMMENT 'Hạn chót hoàn thành',
    `trang_thai` ENUM('chua_hoan_thanh', 'da_hoan_thanh') DEFAULT 'chua_hoan_thanh',
    `ngay_hoan_thanh` DATETIME NULL,
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_nv_kh` FOREIGN KEY (`ke_hoach_id`) REFERENCES `ke_hoach_hoc_tap`(`id`) ON DELETE CASCADE,
    INDEX `idx_nv_kh` (`ke_hoach_id`),
    INDEX `idx_nv_status` (`trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Danh sách nhiệm vụ cụ thể thuộc kế hoạch học tập';

-- ------------------------------------------------------------------------------
-- 16. BẢNG PHẢN HỒI PHƯƠNG PHÁP (PhanHoiPhuongPhap)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `phan_hoi_phuong_phap`;
CREATE TABLE `phan_hoi_phuong_phap` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nguoi_dung_id` INT NOT NULL,
    `phuong_phap_id` INT NOT NULL,
    `ke_hoach_id` INT NULL COMMENT 'Gắn với kế hoạch nếu có',
    `muc_do_hai_long` TINYINT NOT NULL COMMENT 'Đánh giá 1 - 5 sao',
    `danh_gia_hieu_qua` TEXT NOT NULL COMMENT 'Ý kiến nhận xét thực tế về tính phù hợp',
    `ngay_phan_hoi` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ph_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ph_pp` FOREIGN KEY (`phuong_phap_id`) REFERENCES `phuong_phap_hoc_tap`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ph_kh` FOREIGN KEY (`ke_hoach_id`) REFERENCES `ke_hoach_hoc_tap`(`id`) ON DELETE SET NULL,
    INDEX `idx_ph_pp` (`phuong_phap_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Phản hồi của người học về tính hiệu quả của phương pháp';

-- ------------------------------------------------------------------------------
-- 17. BẢNG PHIÊN HỌC (PhienHoc - Phân tích học tập)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `phien_hoc`;
CREATE TABLE `phien_hoc` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nguoi_dung_id` INT NOT NULL,
    `mon_hoc_id` INT NOT NULL,
    `phuong_phap_id` INT NULL,
    `thoi_diem_bat_dau` DATETIME NOT NULL COMMENT 'Thời điểm bắt đầu phiên học',
    `thoi_diem_ket_thuc` DATETIME NOT NULL COMMENT 'Thời điểm kết thúc',
    `thoi_luong_phut` INT NOT NULL COMMENT 'Thời lượng học thực tế (phút)',
    `muc_do_tap_trung` TINYINT NOT NULL COMMENT 'Tự đánh giá mức độ tập trung (1 - 5 sao)',
    `ghi_chu` TEXT NULL COMMENT 'Nhật ký nội dung đã học trong phiên',
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_phien_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_phien_mon` FOREIGN KEY (`mon_hoc_id`) REFERENCES `mon_hoc`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_phien_pp` FOREIGN KEY (`phuong_phap_id`) REFERENCES `phuong_phap_hoc_tap`(`id`) ON DELETE SET NULL,
    INDEX `idx_phien_user_date` (`nguoi_dung_id`, `thoi_diem_bat_dau`),
    INDEX `idx_phien_tap_trung` (`muc_do_tap_trung`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Ghi nhận các phiên học phục vụ phân tích thói quen và khung giờ học tối ưu';

-- ------------------------------------------------------------------------------
-- 18. BẢNG MỤC TIÊU HỌC TẬP (MucTieuHocTap)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `muc_tieu_hoc_tap`;
CREATE TABLE `muc_tieu_hoc_tap` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nguoi_dung_id` INT NOT NULL,
    `tieu_de` VARCHAR(255) NOT NULL COMMENT 'Tên mục tiêu',
    `ky_hoc` ENUM('tuan', 'thang') DEFAULT 'tuan' COMMENT 'Kỳ hạn đánh giá',
    `ty_le_hoan_thanh` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Tỷ lệ % hoàn thành mục tiêu',
    `trang_thai` ENUM('dang_thuc_hien', 'dat_duoc', 'chua_dat') DEFAULT 'dang_thuc_hien',
    `ngay_bat_dau` DATE NOT NULL,
    `ngay_ket_thuc` DATE NOT NULL,
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_mtht_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung`(`id`) ON DELETE CASCADE,
    INDEX `idx_mtht_user` (`nguoi_dung_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Theo dõi tỷ lệ hoàn thành mục tiêu học tập theo tuần/tháng';

-- ------------------------------------------------------------------------------
-- 19. BẢNG GỢI Ý ĐIỀU CHỈNH LỘ TRÌNH (GoiYDieuChinh)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `goi_y_dieu_chinh`;
CREATE TABLE `goi_y_dieu_chinh` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nguoi_dung_id` INT NOT NULL,
    `loai_goi_y` ENUM('thoi_luong_phien', 'khung_gio_hoc', 'xep_hang_lai_phuong_phap') NOT NULL,
    `noi_dung_goi_y` TEXT NOT NULL COMMENT 'Nội dung phân tích và đề xuất điều chỉnh',
    `trang_thai` ENUM('moi', 'da_xem', 'da_ap_dung') DEFAULT 'moi',
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_gydc_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung`(`id`) ON DELETE CASCADE,
    INDEX `idx_gydc_user` (`nguoi_dung_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Gợi ý thích ứng dựa trên kết quả phân tích học tập thực tế';

-- ------------------------------------------------------------------------------
-- 20. BẢNG BÀI VIẾT CỘNG ĐỒNG (BaiViet)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `bai_viet`;
CREATE TABLE `bai_viet` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nguoi_dung_id` INT NOT NULL COMMENT 'Tác giả bài viết',
    `phuong_phap_id` INT NOT NULL COMMENT 'Phương pháp học tập trọng tâm',
    `tieu_de` VARCHAR(255) NOT NULL COMMENT 'Tiêu đề bài chia sẻ',
    `noi_dung` LONGTEXT NOT NULL COMMENT 'Nội dung kinh nghiệm học tập',
    `hinh_anh` VARCHAR(255) NULL COMMENT 'Ảnh đính kèm nếu có',
    `luot_xem` INT DEFAULT 0 COMMENT 'Số lượt xem bài viết',
    `trang_thai` ENUM('hien_thi', 'bi_an') DEFAULT 'hien_thi' COMMENT 'Trạng thái kiểm duyệt của quản trị viên',
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `ngay_cap_nhat` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_bv_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bv_pp` FOREIGN KEY (`phuong_phap_id`) REFERENCES `phuong_phap_hoc_tap`(`id`) ON DELETE CASCADE,
    INDEX `idx_bv_user` (`nguoi_dung_id`),
    INDEX `idx_bv_pp` (`phuong_phap_id`),
    INDEX `idx_bv_status` (`trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Không gian bài viết chia sẻ kinh nghiệm cộng đồng';

-- ------------------------------------------------------------------------------
-- 21. BẢNG THẺ MÔN HỌC BÀI VIẾT (BaiViet_MonHoc: N - N)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `bai_viet_mon_hoc`;
CREATE TABLE `bai_viet_mon_hoc` (
    `bai_viet_id` INT NOT NULL,
    `mon_hoc_id` INT NOT NULL,
    PRIMARY KEY (`bai_viet_id`, `mon_hoc_id`),
    CONSTRAINT `fk_bvmh_bv` FOREIGN KEY (`bai_viet_id`) REFERENCES `bai_viet`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bvmh_mh` FOREIGN KEY (`mon_hoc_id`) REFERENCES `mon_hoc`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Thẻ môn học liên kết với bài viết cộng đồng';

-- ------------------------------------------------------------------------------
-- 22. BẢNG BÌNH LUẬN CỘNG ĐỒNG (BinhLuan)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `binh_luan`;
CREATE TABLE `binh_luan` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `bai_viet_id` INT NOT NULL,
    `nguoi_dung_id` INT NOT NULL,
    `noi_dung` TEXT NOT NULL COMMENT 'Nội dung bình luận',
    `trang_thai` ENUM('hien_thi', 'bi_an_tu_dong', 'bi_an_boi_admin') DEFAULT 'hien_thi' COMMENT 'Trạng thái hiển thị (tự động ẩn nếu chứa từ tục)',
    `ly_do_an` VARCHAR(255) NULL COMMENT 'Lý do bị ẩn (chứa từ ngữ tục hoặc vi phạm)',
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_bl_bv` FOREIGN KEY (`bai_viet_id`) REFERENCES `bai_viet`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bl_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung`(`id`) ON DELETE CASCADE,
    INDEX `idx_bl_bv` (`bai_viet_id`),
    INDEX `idx_bl_status` (`trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bình luận bài viết có cơ chế lọc từ tục tự động';

-- ------------------------------------------------------------------------------
-- 23. BẢNG DANH SÁCH TỪ NGỮ TỤC (TuNguTuc)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tu_ngu_tuc`;
CREATE TABLE `tu_ngu_tuc` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tu_ngu` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Từ hoặc cụm từ tục/nhạy cảm cần lọc',
    `trang_thai` TINYINT(1) DEFAULT 1 COMMENT '1: Đang kích hoạt, 0: Tắt',
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_tu_ngu` (`tu_ngu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Danh sách từ ngữ tục được quản trị viên quản lý phục vụ bộ lọc tự động';

-- ------------------------------------------------------------------------------
-- 24. BẢNG NHẬT KÝ & BỘ NHỚ ĐỆM GỌI AI (NhatKyGoiAI)
-- Không lưu thông tin định danh cá nhân (PII), hỗ trợ rate-limit & cache
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `nhat_ky_goi_ai`;
CREATE TABLE `nhat_ky_goi_ai` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nguoi_dung_id` INT NOT NULL COMMENT 'Người dùng yêu cầu (dùng để kiểm tra quota N lượt/ngày)',
    `khoa_dau_vao_hash` VARCHAR(64) NOT NULL COMMENT 'Hash SHA-256 của tổ hợp [điểm nhóm hành vi + môn học + loại yêu cầu]',
    `loai_yeu_cau` ENUM('giai_thich_de_xuat', 'goi_y_ke_hoach') NOT NULL,
    `ket_qua_tra_ve` LONGTEXT NULL COMMENT 'Kết quả lưu đệm (cache) khi gọi thành công',
    `trang_thai_goi` ENUM('thanh_cong', 'loi_429', 'loi_khac', 'cache_hit') NOT NULL,
    `thong_tin_loi` TEXT NULL COMMENT 'Log lỗi kỹ thuật (không chứa thông tin cá nhân)',
    `thoi_diem_goi` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ai_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung`(`id`) ON DELETE CASCADE,
    INDEX `idx_ai_user_time` (`nguoi_dung_id`, `thoi_diem_goi`),
    INDEX `idx_ai_cache` (`khoa_dau_vao_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhật ký gọi AI, kiểm soát rate limit và bộ nhớ đệm cache';

-- ------------------------------------------------------------------------------
-- 25. BẢNG KHÔI PHỤC MẬT KHẨU (PasswordResets)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(150) NOT NULL,
    `token` VARCHAR(100) NOT NULL,
    `het_han` DATETIME NOT NULL,
    `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_reset_email` (`email`),
    INDEX `idx_reset_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Quản lý mã token khôi phục mật khẩu';

SET FOREIGN_KEY_CHECKS = 1;

-- ==============================================================================
-- DỮ LIỆU KHỞI TẠO MẪU (SEED DATA CHUẨN ĐỒ ÁN)
-- ==============================================================================

-- 1. DỮ LIỆU TÀI KHOẢN MẪU
-- Mật khẩu Admin: Admin@123456
-- Mật khẩu Student: Student@123456
INSERT INTO `nguoi_dung` (`id`, `ho_ten`, `email`, `mat_khau`, `vai_tro`, `trang_thai`, `mon_hoc_quan_tam`, `muc_tieu_hoc_tap`) VALUES
(1, 'Quản Trị Viên Hệ Thống', 'admin@system.edu.vn', '$2y$10$ZxLUKZWmIlETDbYjtGNVPuH73n66qXDjpGv0nl8NJ9WHBs9uxSFz2', 'quan_tri_vien', 'hoat_dong', 'Tất cả môn học', 'Quản trị và duy trì chất lượng hệ thống đề xuất'),
(2, 'Nguyễn Văn An (Người học mẫu)', 'nguoihoc@student.edu.vn', '$2y$10$roQlwE4ErMWySRviNex//u6wXqx4WBjKOjIenDxZil70uxQQPAV.e', 'nguoi_hoc', 'hoat_dong', 'Công nghệ thông tin & Lập trình', 'Nâng cao khả năng tập trung và đạt điểm giỏi môn Cấu trúc dữ liệu & Giải thuật'),
(3, 'Trần Thị Thu Sương', 'thusang@student.edu.vn', '$2y$10$roQlwE4ErMWySRviNex//u6wXqx4WBjKOjIenDxZil70uxQQPAV.e', 'nguoi_hoc', 'hoat_dong', 'Toán cao cấp', 'Rèn luyện thói quen ôn tập hàng tuần và quản lý thời gian thi học kỳ');

-- 2. DỮ LIỆU MÔN HỌC
INSERT INTO `mon_hoc` (`id`, `ma_mon`, `ten_mon`, `mo_ta`, `icon`, `thu_tu`) VALUES
(1, 'CNTT', 'Công nghệ thông tin & Lập trình', 'Các môn lập trình web, cấu trúc dữ liệu, giải thuật, cơ sở dữ liệu, mạng máy tính', 'code', 1),
(2, 'TOAN', 'Toán học & Giải tích', 'Toán cao cấp, đại số tuyến tính, xác suất thống kê, toán rời rạc', 'calculator', 2),
(3, 'NN_ANH', 'Ngoại ngữ - Tiếng Anh', 'Tiếng Anh giao tiếp, TOEIC, IELTS, ngữ pháp và từ vựng chuyên ngành', 'globe', 3),
(4, 'TRIET', 'Triết học & Lý luận chính trị', 'Triết học Mác - Lênin, Kinh tế chính trị, Tư tưởng Hồ Chí Minh, Pháp luật đại cương', 'landmark', 4),
(5, 'VAT_LY', 'Vật lý & Khoa học tự nhiên', 'Vật lý đại cương, cơ học, điện từ học, hóa học đại cương', 'atom', 5),
(6, 'KY_NANG', 'Kỹ năng mềm & Quản trị', 'Kỹ năng thuyết trình, làm việc nhóm, quản trị dự án, tư duy phản biện', 'users', 6);

-- 3. DỮ LIỆU PHƯƠNG PHÁP HỌC TẬP (8 Phương pháp tiêu biểu)
INSERT INTO `phuong_phap_hoc_tap` (`id`, `ma_phuong_phap`, `ten_phuong_phap`, `mo_ta_ngan`, `mo_ta_chi_tiet`, `dac_diem`, `cach_ap_dung`, `uu_diem`, `han_che`, `icon`) VALUES
(1, 'POMODORO', 'Phương pháp Pomodoro (Quả cà chua)', 
 'Chia thời gian học thành các phiên 25 phút tập trung cao độ xen kẽ với 5 phút nghỉ ngắn.', 
 'Phương pháp Pomodoro do Francesco Cirillo phát triển vào cuối những năm 1980. Phương pháp này huấn luyện não bộ tập trung trong các khoảng thời gian ngắn, ngăn ngừa sự trì hoãn và giảm mệt mỏi tinh thần.', 
 'Tính kỷ luật cao, phân đoạn thời gian rõ ràng, hạn chế đa nhiệm (multitasking).', 
 'Bước 1: Chọn một nhiệm vụ cần học.\nBước 2: Đặt đồng hồ hẹn giờ 25 phút (1 Pomodoro).\nBước 3: Tập trung làm việc liên tục đến khi chuông reo.\nBước 4: Nghỉ ngắn 5 phút (vận động nhẹ, uống nước).\nBước 5: Sau 4 chu kỳ Pomodoro, nghỉ dài từ 15-30 phút.', 
 'Tăng cường sự tập trung tức thì, khắc phục tính trì hoãn, đo lường được khối lượng công việc theo chu kỳ.', 
 'Khó áp dụng nếu công việc liên tục bị gián đoạn từ bên ngoài, hoặc khi đang vào trạng thái dòng chảy (flow state) sâu.', 
 'timer'),

(2, 'FEYNMAN', 'Kỹ thuật Feynman (Học bằng cách giải thích)', 
 'Hiểu sâu bản chất bằng cách giải thích lại khái niệm phức tạp bằng ngôn từ đơn giản nhất như đang dạy cho một đứa trẻ.', 
 'Được đặt theo tên nhà vật lý đoạt giải Nobel Richard Feynman. Kỹ thuật này dựa trên nguyên lý: nếu bạn không thể giải thích điều gì đó một cách đơn giản, nghĩa là bạn chưa thực sự hiểu rõ nó.', 
 'Chuyển hóa từ học thụ động sang chủ động, phát hiện ngay lập tức các lỗ hổng kiến thức.', 
 'Bước 1: Chọn chủ đề hoặc khái niệm cần nắm vững.\nBước 2: Viết hoặc nói giải thích khái niệm đó cho một người chưa biết gì (hoặc một đứa trẻ 10 tuổi) hiểu.\nBước 3: Xác định những đoạn bạn bị khựng lại, dùng thuật ngữ rườm rà hoặc chưa rõ ràng.\nBước 4: Xem lại tài liệu gốc để làm sáng tỏ lỗ hổng, đơn giản hóa và dùng ví dụ liên hệ thực tế.', 
 'Tạo sự hiểu biết sâu sắc và bền vững, không học vẹt, tăng khả năng tư duy phản biện và truyền đạt.', 
 'Tốn nhiều thời gian và năng lượng tinh thần, đòi hỏi sự kiên nhẫn khi phải tự thú nhận lỗ hổng kiến thức.', 
 'chalkboard-teacher'),

(3, 'SPACED_REPETITION', 'Lặp lại ngắt quãng (Spaced Repetition)', 
 'Ôn tập kiến thức theo các khoảng thời gian tăng dần để chống lại đường cong quên lãng của não bộ.', 
 'Dựa trên nghiên cứu về đường cong quên lãng của Hermann Ebbinghaus. Bộ não sẽ củng cố liên kết thần kinh mạnh mẽ nhất khi kiến thức được gợi nhớ lại ngay trước thời điểm sắp bị lãng quên hoàn toàn.', 
 'Tập trung vào trí nhớ dài hạn, tối ưu hóa thời gian ôn tập thay vì học nhồi nhét trước kỳ thi.', 
 'Bước 1: Học và tóm tắt kiến thức mới.\nBước 2: Lần ôn 1: Ngay sau 24 giờ.\nBước 3: Lần ôn 2: Sau 3 ngày.\nBước 4: Lần ôn 3: Sau 7 ngày.\nBước 5: Lần ôn 4: Sau 16 ngày hoặc 30 ngày (sử dụng flashcard hoặc hệ thống nhắc lịch).', 
 'Ghi nhớ kiến thức bền vững trong nhiều tháng hoặc nhiều năm, tiết kiệm 50% tổng thời gian học so với học nhồi.', 
 'Cần tính kỷ luật và kiên trì trong thời gian dài, phải có công cụ theo dõi lịch ôn bài chặt chẽ.', 
 'history'),

(4, 'MIND_MAPPING', 'Sơ đồ tư duy (Mind Mapping)', 
 'Trực quan hóa cấu trúc kiến thức và mối quan hệ giữa các khái niệm thông qua mạng lưới từ khóa, màu sắc và hình ảnh.', 
 'Phát triển bởi Tony Buzan, sơ đồ tư duy kích thích đồng thời cả hai bán cầu não (bán cầu trái xử lý từ ngữ, logic; bán cầu phải xử lý không gian, hình ảnh, màu sắc).', 
 'Tính trực quan, tính phi tuyến tính, dễ dàng nhìn thấy bức tranh tổng thể và mối liên kết logic.', 
 'Bước 1: Đặt chủ đề chính ở trung tâm trang giấy hoặc phần mềm mindmap.\nBước 2: Vẽ các nhánh chính tỏa ra đại diện cho các nội dung lớn.\nBước 3: Từ mỗi nhánh chính, triển khai các nhánh phụ chi tiết hơn.\nBước 4: Dùng màu sắc riêng biệt cho từng nhánh, bổ sung biểu tượng hoặc icon minh họa.', 
 'Kích thích khả năng sáng tạo, dễ ôn tập tổng hợp toàn bộ chương trình học chỉ trong một trang trực quan.', 
 'Có thể gây rối mắt nếu chứa quá nhiều chi tiết; không phù hợp với những người quen học tuyến tính.', 
 'project-diagram'),

(5, 'ACTIVE_RECALL', 'Chủ động gợi nhớ (Active Recall)', 
 'Tự kiểm tra và ép não bộ tự nhớ lại thông tin từ bộ nhớ mà không nhìn vào sách vở hay tài liệu.', 
 'Nghiên cứu khoa học thần kinh chỉ ra rằng việc kéo thông tin ra khỏi não (retrieval) kích hoạt liên kết synap mạnh hơn gấp nhiều lần so với việc đọc đi đọc lại thụ động (reviewing).', 
 'Tính chủ động tuyệt đối, biến bài học thành các bài kiểm tra thực hành liên tục.', 
 'Bước 1: Sau khi đọc một đoạn tài liệu, gấp sách lại ngay.\nBước 2: Tự hỏi: "Ý chính của đoạn vừa đọc là gì?" và tự viết ra giấy hoặc nói thành lời.\nBước 3: Mở sách ra đối chiếu để xem mình nhớ đúng và đủ hay chưa.\nBước 4: Sử dụng bộ câu hỏi cuối bài hoặc flashcard tự vấn đáp.', 
 'Tăng hiệu suất ghi nhớ vượt trội trong các kỳ thi, phản ánh chính xác 100% năng lực tiếp thu thực tế.', 
 'Dễ gây cảm giác mệt mỏi và nản chí ban đầu vì não bộ phải hoạt động với cường độ cao.', 
 'brain'),

(6, 'SQ3R', 'Phương pháp SQ3R (Survey - Question - Read - Recite - Review)', 
 'Quy trình đọc hiểu và tiếp thu tài liệu học thuật chuyên sâu qua 5 bước khoa học.', 
 'Được sáng tạo bởi Francis P. Robinson cho sinh viên đại học. Phương pháp này biến việc đọc giáo trình từ một hành động lướt trang buồn ngủ thành một cuộc điều tra thông tin có chủ đích.', 
 'Tính hệ thống cao, phù hợp với các giáo trình dày, nhiều lý thuyết và văn bản học thuật chuyên khảo.', 
 'Bước 1 (Survey - Khảo sát): Lướt nhanh mục lục, tiêu đề lớn nhỏ, sơ đồ, tóm tắt chương.\nBước 2 (Question - Đặt câu hỏi): Chuyển các tiêu đề thành câu hỏi "Tại sao?", "Thế nào?".\nBước 3 (Read - Đọc): Đọc kỹ văn bản để tìm lời giải cho các câu hỏi đã đặt ra.\nBước 4 (Recite - Thuật lại): Gấp sách lại và diễn đạt lại câu trả lời bằng lời của mình.\nBước 5 (Review - Duyệt lại): Rà soát lại toàn bộ chương để đảm bảo tính liên kết.', 
 'Nắm bắt cực kỳ vững các khối lượng văn bản lý thuyết đồ sộ, rèn luyện kỹ năng đọc hiểu chuyên nghiệp.', 
 'Tốc độ học ban đầu khá chậm, không thích hợp cho những người cần ôn thi cấp tốc chỉ trong vài ngày.', 
 'book-reader'),

(7, 'LEITNER_SYSTEM', 'Hệ thống thẻ ghi nhớ Leitner (Leitner Box)', 
 'Phương pháp học thẻ flashcard phân loại theo các hộp với tần suất ôn tập dựa trên độ chính xác của câu trả lời.', 
 'Phát triển bởi nhà báo khoa học Sebastian Leitner vào năm 1972. Các thẻ nhớ sai sẽ được lặp lại thường xuyên, trong khi các thẻ nhớ đúng sẽ được giãn cách thời gian ôn tập thưa dần.', 
 'Phân loại thông minh mức độ quen thuộc của từng mẩu kiến thức, học đúng vào phần mình chưa thuộc.', 
 'Bước 1: Tạo các thẻ ghi nhớ (mặt trước là câu hỏi/từ vựng, mặt sau là câu trả lời/nghĩa).\nBước 2: Chuẩn bị 3 đến 5 hộp (Hộp 1: ôn hàng ngày, Hộp 2: ôn cách 3 ngày, Hộp 3: ôn mỗi tuần...).\nBước 3: Nếu trả lời đúng thẻ ở Hộp 1, chuyển thẻ đó sang Hộp 2. Nếu trả lời sai, giữ nguyên hoặc hạ về Hộp 1.', 
 'Cực kỳ hiệu quả cho việc học từ vựng ngoại ngữ, công thức toán lý hóa, định nghĩa thuật ngữ.', 
 'Phải mất công chuẩn bị bộ thẻ ban đầu; khó dùng cho việc học các bài giải tư duy phân tích dài.', 
 'layer-group'),

(8, 'TIME_BLOCKING', 'Kỹ thuật khối thời gian (Time Blocking)', 
 'Phân chia lịch trình trong ngày thành các khối thời gian cố định dành riêng cho từng môn học hoặc nhiệm vụ cụ thể.', 
 'Được nhiều chuyên gia như Cal Newport và Elon Musk áp dụng. Bạn không lập danh sách việc cần làm (To-Do List) chung chung mà gán cho mỗi việc một khoảng giờ cụ thể trên lịch.', 
 'Tính kỷ luật, bảo vệ thời gian học sâu (Deep Work), loại bỏ cảm giác mơ hồ "bây giờ nên làm gì".', 
 'Bước 1: Xác định các môn học và nhiệm vụ ưu tiên trong tuần.\nBước 2: Chia thời gian biểu mỗi ngày thành các khối 60 - 90 phút cố định.\nBước 3: Gán cụ thể môn học vào từng khối thời gian.\nBước 4: Trong khối thời gian đó, chỉ tập trung tuyệt đối vào môn học được giao, không chuyển việc.', 
 'Kiểm soát thời gian biểu hoàn hảo, cân bằng đồng đều giữa các môn học, tránh việc bỏ quên môn phụ.', 
 'Dễ bị phá vỡ lịch nếu phát sinh các sự cố khẩn cấp hoặc không dự tính đúng thời lượng cần thiết.', 
 'calendar-alt');

-- 4. LIÊN KẾT PHƯƠNG PHÁP VÀ MÔN HỌC (phuong_phap_mon_hoc)
INSERT INTO `phuong_phap_mon_hoc` (`phuong_phap_id`, `mon_hoc_id`, `muc_do_phu_hop`) VALUES
-- Pomodoro phù hợp mọi môn khi cần sự tập trung cao
(1, 1, 95), (1, 2, 90), (1, 3, 90), (1, 4, 85), (1, 5, 90), (1, 6, 80),
-- Feynman cực kỳ phù hợp Toán, CNTT, Vật lý, Lý luận
(2, 1, 100), (2, 2, 95), (2, 4, 90), (2, 5, 95), (2, 6, 85),
-- Spaced Repetition cực mạnh cho Ngoại ngữ, Triết học, Công thức
(3, 3, 100), (3, 4, 95), (3, 1, 85), (3, 2, 85), (3, 5, 90),
-- Mind Mapping cực tốt cho Triết học, Kỹ năng mềm, Tổng quan CNTT
(4, 4, 100), (4, 6, 95), (4, 1, 85), (4, 5, 85),
-- Active Recall tối ưu cho Lập trình, Toán, Ngoại ngữ
(5, 1, 100), (5, 2, 100), (5, 3, 95), (5, 5, 95),
-- SQ3R chuẩn mực cho Triết học, Tài liệu học thuật CNTT
(6, 4, 100), (6, 1, 85), (6, 5, 85),
-- Leitner System đỉnh cao cho Ngoại ngữ, Công thức
(7, 3, 100), (7, 2, 85), (7, 5, 85),
-- Time Blocking cho kỳ thi tổng hợp các môn
(8, 1, 90), (8, 2, 90), (8, 3, 90), (8, 4, 90), (8, 5, 90), (8, 6, 90);

-- 5. DỮ LIỆU 6 NHÓM HÀNH VI HỌC TẬP
INSERT INTO `nhom_hanh_vi` (`id`, `ma_nhom`, `ten_nhom`, `mo_ta`, `thu_tu`) VALUES
(1, 'NHV_TIME', 'Quản lý thời gian', 'Khả năng lập thời gian biểu, sắp xếp mức độ ưu tiên công việc và tuân thủ hạn chót.', 1),
(2, 'NHV_FOCUS', 'Mức độ tập trung', 'Khả năng duy trì sự chú ý, tránh xao nhãng bởi mạng xã hội và môi trường xung quanh khi học.', 2),
(3, 'NHV_REVIEW', 'Ôn tập và ghi nhớ', 'Thói quen ôn lại bài định kỳ, chiến lược hệ thống hóa kiến thức để không bị quên sau kỳ thi.', 3),
(4, 'NHV_AUTONOMY', 'Khả năng tự học', 'Khả năng tự tìm tài liệu, nghiên cứu vấn đề mới, phát hiện bản chất và tự giải quyết bài tập khó.', 4),
(5, 'NHV_PROACTIVE', 'Tính chủ động', 'Sự chuẩn bị bài trước giờ lên lớp, chủ động đặt câu hỏi và tìm kiếm giải pháp cải thiện kết quả.', 5),
(6, 'NHV_PERSIST', 'Sự kiên trì trong học tập', 'Khả năng duy trì động lực, vượt qua sự nhàm chán hoặc khó khăn khi gặp bài học phức tạp.', 6);

-- 6. BỘ CÂU HỎI TRẮC NGHIỆM ĐÁNH GIÁ HÀNH VI (18 Câu hỏi, thang Likert 1-5)
INSERT INTO `cau_hoi` (`id`, `nhom_hanh_vi_id`, `noi_dung_cau_hoi`, `thu_tu`) VALUES
-- Nhóm 1: Quản lý thời gian (NHV_TIME)
(1, 1, 'Tôi thường lập kế hoạch hoặc danh sách nhiệm vụ cụ thể trước khi bắt đầu một buổi học.', 1),
(2, 1, 'Tôi luôn phân bổ thời gian hợp lý và hiếm khi để bài tập đến sát hạn chót (deadline) mới làm vội vã.', 2),
(3, 1, 'Tôi ước lượng chính xác khoảng thời gian cần thiết để hoàn thành một nhiệm vụ hoặc chương học.', 3),

-- Nhóm 2: Mức độ tập trung (NHV_FOCUS)
(4, 2, 'Khi ngồi vào bàn học, tôi có thể duy trì sự chú ý liên tục trong ít nhất 30-45 phút mà không lướt điện thoại hay mạng xã hội.', 4),
(5, 2, 'Tôi dễ dàng quay trở lại việc học ngay cả khi bị gián đoạn bởi các yếu tố bên ngoài.', 5),
(6, 2, 'Tôi luôn có không gian học tập ngăn nắp và hạn chế tối đa các thông báo tin nhắn trong lúc học.', 6),

-- Nhóm 3: Ôn tập và ghi nhớ (NHV_REVIEW)
(7, 3, 'Tôi có thói quen ôn lại kiến thức đã học trong vòng 24 - 48 giờ thay vì dồn bài lại trước kỳ thi.', 7),
(8, 3, 'Tôi sử dụng các công cụ như sơ đồ, bảng tóm tắt hoặc thẻ ghi nhớ (flashcard) để hệ thống hóa kiến thức.', 8),
(9, 3, 'Sau vài tuần học một chủ đề, tôi vẫn có thể nhớ lại và trình bày được các ý chính của chủ đề đó.', 9),

-- Nhóm 4: Khả năng tự học (NHV_AUTONOMY)
(10, 4, 'Khi gặp một khái niệm mới hoặc bài tập khó, tôi tự tìm kiếm tài liệu, sách báo hoặc video để hiểu sâu trước khi hỏi người khác.', 10),
(11, 4, 'Tôi có khả năng tự giải thích lại một bài toán hoặc khái niệm phức tạp bằng từ ngữ của riêng mình.', 11),
(12, 4, 'Tôi thường tự đặt các câu hỏi phản biện như "Tại sao lại như vậy?", "Áp dụng vào thực tế ra sao?" khi đọc tài liệu.', 12),

-- Nhóm 5: Tính chủ động (NHV_PROACTIVE)
(13, 5, 'Tôi thường xem trước giáo trình hoặc tài liệu bài giảng trước khi đến lớp học.', 13),
(14, 5, 'Tôi chủ động ghi chép lại những điểm thắc mắc và tìm cách trao đổi với giảng viên hoặc bạn bè.', 14),
(15, 5, 'Tôi tự giác đặt ra các mục tiêu học tập cao hơn yêu cầu tối thiểu của môn học.', 15),

-- Nhóm 6: Sự kiên trì (NHV_PERSIST)
(16, 6, 'Tôi vẫn giữ được động lực và quyết tâm học tập ngay cả khi gặp môn học khô khan hoặc bị điểm kém ban đầu.', 16),
(17, 6, 'Khi gặp bài tập lập trình hoặc bài toán chưa giải được, tôi kiên nhẫn thử nhiều cách khác nhau chứ không bỏ cuộc.', 17),
(18, 6, 'Tôi duy trì thói quen học tập đều đặn mỗi ngày như một thời khóa biểu không thể thiếu.', 18);

-- 7. MA TRẬN TRỌNG SỐ CHẤM ĐIỂM (trong_so_cham_diem: 8 phương pháp x 6 nhóm hành vi)
-- Điểm trọng số từ 0.5 đến 2.5 phản ánh mức độ phương pháp giải quyết hạn chế hoặc phát huy thế mạnh của hành vi đó
INSERT INTO `trong_so_cham_diem` (`phuong_phap_id`, `nhom_hanh_vi_id`, `trong_so`) VALUES
-- Pomodoro: Tác động cực mạnh đến Quản lý thời gian (2.5) và Tập trung (2.5)
(1, 1, 2.50), (1, 2, 2.50), (1, 3, 1.00), (1, 4, 1.20), (1, 5, 1.40), (1, 6, 2.00),

-- Feynman: Tác động cực mạnh đến Tự học (2.5) và Tính chủ động (2.2)
(2, 1, 1.00), (2, 2, 1.50), (2, 3, 1.80), (2, 4, 2.50), (2, 5, 2.20), (2, 6, 1.60),

-- Spaced Repetition: Tác động cực mạnh đến Ôn tập và ghi nhớ (2.5) và Kiên trì (2.2)
(3, 1, 1.80), (3, 2, 1.20), (3, 3, 2.50), (3, 4, 1.50), (3, 5, 1.40), (3, 6, 2.20),

-- Mind Mapping: Tác động mạnh đến Ghi nhớ (2.2) và Tự học (2.0)
(4, 1, 1.20), (4, 2, 1.60), (4, 3, 2.20), (4, 4, 2.00), (4, 5, 1.80), (4, 6, 1.20),

-- Active Recall: Tác động mạnh đến Tự học (2.4), Ôn tập (2.4), Tính chủ động (2.0)
(5, 1, 1.20), (5, 2, 1.80), (5, 3, 2.40), (5, 4, 2.40), (5, 5, 2.00), (5, 6, 1.80),

-- SQ3R: Tác động mạnh đến Tự học (2.5), Kiên trì (2.0), Ôn tập (2.0)
(6, 1, 1.40), (6, 2, 1.80), (6, 3, 2.00), (6, 4, 2.50), (6, 5, 1.80), (6, 6, 2.00),

-- Leitner System: Tác động mạnh đến Ôn tập ghi nhớ (2.5), Quản lý thời gian (1.8)
(7, 1, 1.80), (7, 2, 1.50), (7, 3, 2.50), (7, 4, 1.50), (7, 5, 1.50), (7, 6, 2.00),

-- Time Blocking: Tác động mạnh đến Quản lý thời gian (2.5), Kiên trì (2.2), Tập trung (2.0)
(8, 1, 2.50), (8, 2, 2.00), (8, 3, 1.20), (8, 4, 1.50), (8, 5, 1.80), (8, 6, 2.20);

-- 8. TẬP LUẬT ĐỀ XUẤT MẪU (luat_de_xuat - Rule-based engine)
-- Kết hợp với giải thích dựng sẵn phục vụ NFR-28, FR-S04
INSERT INTO `luat_de_xuat` (`id`, `ten_luat`, `mo_ta`, `dieu_kien_mon_hoc_id`, `dieu_kien_nhom_hanh_vi_id`, `toan_tu`, `nguong_diem`, `phuong_phap_uu_tien_id`, `diem_thuong`, `giai_thich_mac_dinh`, `trang_thai`) VALUES
(1, 'Luật khắc phục mất tập trung', 
 'Nếu điểm tập trung < 2.5, ưu tiên phương pháp Pomodoro để rèn luyện sự chú ý từng đoạn ngắn.', 
 NULL, 2, '<', 2.50, 1, 20.00, 
 'Bạn có điểm số về khả năng duy trì tập trung tương đối thấp. Phương pháp Pomodoro với chu kỳ 25 phút học - 5 phút nghỉ là giải pháp chuẩn y khoa giúp não bộ không bị quá tải và giảm triệt để tình trạng lướt điện thoại khi học.', 1),

(2, 'Luật khắc phục quên nhanh', 
 'Nếu điểm ôn tập ghi nhớ < 2.8, ưu tiên Spaced Repetition kết hợp thẻ Leitner.', 
 NULL, 3, '<', 2.80, 3, 18.00, 
 'Điểm đánh giá thói quen ôn tập của bạn cho thấy kiến thức dễ bị mai một sau bài giảng. Phương pháp Lặp lại ngắt quãng (Spaced Repetition) sẽ hỗ trợ lên lịch nhắc nhở đúng các điểm vàng của đường cong quên lãng, giúp bạn lưu giữ bài học vào trí nhớ dài hạn.', 1),

(3, 'Luật phát triển tự học chuyên sâu', 
 'Nếu điểm tự học < 3.0 và môn học là CNTT hoặc Toán, ưu tiên Kỹ thuật Feynman.', 
 1, 4, '<', 3.00, 2, 18.00, 
 'Đối với môn Công nghệ thông tin đòi hỏi hiểu bản chất thuật toán và kiến trúc hệ thống, Kỹ thuật Feynman sẽ buộc bạn phải tự giải thích code và logic bằng ngôn từ đơn giản, nhanh chóng tìm ra các lỗ hổng kiến thức để lấp đầy.', 1),

(4, 'Luật tăng cường kiểm tra chủ động môn Toán', 
 'Nếu môn học là Toán và điểm ôn tập >= 3.0, ưu tiên Active Recall.', 
 2, 3, '>=', 3.00, 5, 15.00, 
 'Môn Toán học yêu cầu kỹ năng giải quyết vấn đề trực tiếp. Kỹ thuật Chủ động gợi nhớ (Active Recall) kết hợp giải đề thực hành không nhìn đáp án sẽ rèn luyện tốc độ phản xạ và sự tự tin cao nhất trong phòng thi.', 1),

(5, 'Luật hỗ trợ đọc tài liệu dày môn Triết học', 
 'Nếu môn học là Triết học, ưu tiên Phương pháp SQ3R và Sơ đồ tư duy.', 
 4, 4, '>=', 2.50, 6, 16.00, 
 'Môn Triết học có khối lượng lý thuyết trừu tượng đồ sộ. Phương pháp SQ3R giúp bạn khảo sát, đặt câu hỏi và phân tích có hệ thống từng luận điểm thay vì đọc thuộc lòng thụ động.', 1),

(6, 'Luật củng cố quản lý thời gian kém', 
 'Nếu điểm quản lý thời gian < 2.5, ưu tiên Time Blocking để khóa cứng lịch học.', 
 NULL, 1, '<', 2.50, 8, 18.00, 
 'Bạn đang gặp khó khăn trong việc tổ chức thời gian và chống lại sự trì hoãn. Phương pháp Khối thời gian (Time Blocking) sẽ cố định các khung giờ cụ thể trong ngày dành riêng cho môn học này, giúp tạo dựng thói quen vững chắc.', 1);

-- 9. DANH SÁCH TỪ NGỮ TỤC MẪU (TuNguTuc phục vụ lọc bình luận tự động)
INSERT INTO `tu_ngu_tuc` (`id`, `tu_ngu`, `trang_thai`) VALUES
(1, 'đm', 1),
(2, 'đmm', 1),
(3, 'vcl', 1),
(4, 'vãi lồn', 1),
(5, 'đéo', 1),
(6, 'đĩ', 1),
(7, 'chó chết', 1),
(8, 'ngu ngốc', 1),
(9, 'đụ', 1),
(10, 'cc', 1);

-- 10. DỮ LIỆU BÀI VIẾT CỘNG ĐỒNG VÀ BÌNH LUẬN MẪU
INSERT INTO `bai_viet` (`id`, `nguoi_dung_id`, `phuong_phap_id`, `tieu_de`, `noi_dung`, `luot_xem`, `trang_thai`) VALUES
(1, 2, 1, 'Kinh nghiệm áp dụng Pomodoro khi ôn thi Cấu trúc dữ liệu & Giải thuật', 
 'Chào các bạn, trước đây mình rất hay bị xao nhãng bởi Facebook và Youtube khi ngồi code. Từ khi áp dụng thử nghiệm Pomodoro 25 phút tắt sạch thông báo, kết hợp nghỉ 5 phút vận động, năng suất giải bài LeetCode của mình tăng gấp đôi! Khuyên các bạn nên thử ngay nhé.', 
 45, 'hien_thi'),
(2, 3, 2, 'Kỹ thuật Feynman đã cứu mình qua môn Toán cao cấp 2 như thế nào?', 
 'Mình từng học vẹt công thức ma trận và tích phân nhưng hễ gặp bài toán biến đổi là đứng hình. Sau đó mình áp dụng Feynman: tự cầm bút viết lên bảng trắng giải thích cho đứa bạn cùng phòng chưa học toán. Chỗ nào mình ngắc ngứ chứng tỏ mình chưa hiểu bản chất. Phương pháp này thực sự tuyệt vời!', 
 78, 'hien_thi');

-- Thẻ môn học cho bài viết
INSERT INTO `bai_viet_mon_hoc` (`bai_viet_id`, `mon_hoc_id`) VALUES
(1, 1),
(2, 2);

-- Bình luận mẫu (hợp lệ)
INSERT INTO `binh_luan` (`id`, `bai_viet_id`, `nguoi_dung_id`, `noi_dung`, `trang_thai`) VALUES
(1, 1, 3, 'Bài viết rất hữu ích ạ, cho mình hỏi bạn dùng app nào để hẹn giờ Pomodoro vậy?', 'hien_thi'),
(2, 2, 2, 'Cảm ơn chia sẻ của bạn, mình cũng đang áp dụng cách này cho môn Cơ sở dữ liệu và thấy rất vào.', 'hien_thi');

-- ==============================================================================
-- HOÀN TẤT KHỞI TẠO CƠ SỞ DỮ LIỆU
-- ==============================================================================