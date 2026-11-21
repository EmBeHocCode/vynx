-- VYNX-FEATURE: REVIEW_PRODUCTS | Ghi liên kết có chứng từ của bài thuộc bộ dữ liệu đồ án, không tạo đơn hoặc sửa điểm sao.
ALTER TABLE customer_review_examples ADD COLUMN IF NOT EXISTS invoice_id INT NULL;
ALTER TABLE customer_review_examples ADD COLUMN IF NOT EXISTS service_id INT NULL;
ALTER TABLE customer_review_examples ADD COLUMN IF NOT EXISTS product_kind VARCHAR(20) NULL;
ALTER TABLE customer_review_examples ADD COLUMN IF NOT EXISTS product_label VARCHAR(160) NULL;
