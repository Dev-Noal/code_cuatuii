-- CHẠY TRONG phpMyAdmin: chọn database ViecLamTot > tab SQL.
-- Cần để chức năng "Kiểm duyệt" lưu được trạng thái 'pending' và 'rejected'.

-- 1) Xem cách cột job_status đang bị giới hạn:
SHOW CREATE TABLE cong_viec;

-- 2a) Nếu thấy dòng  job_status enum(...)  thì chạy (giữ đủ các giá trị cũ):
-- ALTER TABLE cong_viec
--   MODIFY job_status ENUM('pending','published','rejected','draft','hidden','closed','expired') NOT NULL DEFAULT 'pending';

-- 2b) Nếu thấy  job_status varchar(20)  kèm  CONSTRAINT CK_CongViec_Status CHECK (...)  thì chạy 2 lệnh:
-- ALTER TABLE cong_viec DROP CHECK CK_CongViec_Status;
-- ALTER TABLE cong_viec ADD CONSTRAINT CK_CongViec_Status
--   CHECK (job_status IN ('pending','published','rejected','draft','hidden','closed','expired'));

-- 3) Cột lưu lý do từ chối (chỉ chạy 1 lần, báo "Duplicate column" nghĩa là đã có):
ALTER TABLE cong_viec ADD COLUMN reject_reason VARCHAR(255) NULL;
