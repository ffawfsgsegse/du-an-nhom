-- Dữ liệu bổ sung để duyệt trang Thống kê trên cơ sở dữ liệu demo.
-- Chạy sau 3DPrintHub_DATABASE_ALL_IN_ONE.sql. Các tài khoản mẫu bị khóa.
-- Có thể chạy lại mà không nhân đôi dữ liệu. Ngày tương đối theo lần nạp đầu.
USE `3dprinthub_db`;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

DROP TEMPORARY TABLE IF EXISTS demo_stat_shops, demo_stat_buyers, demo_stat_products, demo_stat_orders;
CREATE TEMPORARY TABLE demo_stat_shops (
    sample_no INT PRIMARY KEY,
    owner_name VARCHAR(100) NOT NULL,
    shop_name VARCHAR(150) NOT NULL,
    city VARCHAR(100) NOT NULL
);
INSERT INTO demo_stat_shops VALUES
    (1, 'Phạm Minh Duy', 'LayerLab Hà Nội', 'Hà Nội'),
    (2, 'Vũ Bảo Linh', 'Form Mộc Studio', 'Hồ Chí Minh'),
    (3, 'Hoàng Gia Bảo', 'Xưởng In 3D Hải Đăng', 'Đà Nẵng'),
    (4, 'Bùi Thùy An', 'In 3D Mê Kông', 'Cần Thơ'),
    (5, 'Đỗ Anh Khoa', 'Pixel Resin', 'Hải Phòng'),
    (6, 'Trần Mai Phương', 'Cao Nguyên 3D', 'Lâm Đồng');

CREATE TEMPORARY TABLE demo_stat_buyers (
    sample_no INT PRIMARY KEY,
    buyer_name VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL
);
INSERT INTO demo_stat_buyers VALUES
    (1, 'Nguyễn Minh Anh', 'Hà Nội'),
    (2, 'Trần Quốc Huy', 'Hồ Chí Minh'),
    (3, 'Lê Thảo Vy', 'Đà Nẵng'),
    (4, 'Phạm Đức Long', 'Hà Nội'),
    (5, 'Võ Ngọc Mai', 'Cần Thơ'),
    (6, 'Đặng Thanh Tùng', 'Hải Phòng'),
    (7, 'Phan Hoài An', 'Hồ Chí Minh'),
    (8, 'Vũ Khánh Linh', 'Huế'),
    (9, 'Bùi Hoàng Nam', 'Lâm Đồng'),
    (10, 'Đỗ Mai Phương', 'Bắc Ninh');

CREATE TEMPORARY TABLE demo_stat_products (
    sample_no INT PRIMARY KEY,
    shop_no INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    price DECIMAL(12,2) NOT NULL
);
INSERT INTO demo_stat_products VALUES
    (1, 1, 'Giá đỡ tai nghe để bàn', 185000),
    (2, 1, 'Bộ linh kiện robot mini', 420000),
    (3, 2, 'Đèn trang trí dạng tổ ong', 325000),
    (4, 2, 'Chậu cây họa tiết hình học', 155000),
    (5, 3, 'Bộ gá kẹp bàn in điều chỉnh', 265000),
    (6, 3, 'Mô hình tàu thám hiểm', 585000),
    (7, 4, 'Khay sắp xếp linh kiện điện tử', 145000),
    (8, 4, 'Vỏ hộp cảm biến chống bụi', 235000),
    (9, 5, 'Mô hình phi hành gia Resin', 690000),
    (10, 5, 'Mô hình kiến trúc nhà phố', 540000),
    (11, 6, 'Giá đỡ máy ảnh hành trình', 275000),
    (12, 6, 'Hộp đựng thẻ nhớ nhiều ngăn', 98000);

START TRANSACTION;

INSERT INTO users (full_name, email, password, role, status)
SELECT s.owner_name, CONCAT('shop', s.sample_no, '@analytics.example.test'), 'demo-disabled', 'vendor', 0
FROM demo_stat_shops s
WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.email = CONCAT('shop', s.sample_no, '@analytics.example.test'));

INSERT INTO users (full_name, email, password, role, status)
SELECT b.buyer_name, CONCAT('buyer', b.sample_no, '@analytics.example.test'), 'demo-disabled', 'client', 0
FROM demo_stat_buyers b
WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.email = CONCAT('buyer', b.sample_no, '@analytics.example.test'));

INSERT INTO vendors (user_id, shop_name, address, printer_capacity, status)
SELECT u.id, s.shop_name, s.city, 'Máy in FDM và Resin', 'approved'
FROM demo_stat_shops s
JOIN users u ON u.email = CONCAT('shop', s.sample_no, '@analytics.example.test')
WHERE NOT EXISTS (SELECT 1 FROM vendors v WHERE v.user_id = u.id AND v.shop_name = s.shop_name);

INSERT INTO categories (name, slug, status)
SELECT 'Sản phẩm in 3D mẫu', 'san-pham-in-3d-demo', 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'san-pham-in-3d-demo');

INSERT INTO materials (vendor_id, name, price_per_cm3, colors, status)
SELECT v.id, 'PLA / Resin (demo)', 4500, 'Trắng, xám, đen', 1
FROM demo_stat_shops s
JOIN users u ON u.email = CONCAT('shop', s.sample_no, '@analytics.example.test')
JOIN vendors v ON v.user_id = u.id AND v.shop_name = s.shop_name
WHERE NOT EXISTS (SELECT 1 FROM materials m WHERE m.vendor_id = v.id AND m.name = 'PLA / Resin (demo)');

INSERT INTO products (vendor_id, category_id, material_id, name, price, stock, status)
SELECT v.id, c.id, m.id, p.product_name, p.price, 40, 'active'
FROM demo_stat_products p
JOIN demo_stat_shops s ON s.sample_no = p.shop_no
JOIN users u ON u.email = CONCAT('shop', s.sample_no, '@analytics.example.test')
JOIN vendors v ON v.user_id = u.id AND v.shop_name = s.shop_name
JOIN materials m ON m.vendor_id = v.id AND m.name = 'PLA / Resin (demo)'
JOIN categories c ON c.slug = 'san-pham-in-3d-demo'
WHERE NOT EXISTS (SELECT 1 FROM products existing WHERE existing.vendor_id = v.id AND existing.name = p.product_name);

-- Tạo 240 đơn trải trên gần 12 tháng, nhiều đơn hơn trong các tháng gần nhất.
CREATE TEMPORARY TABLE demo_stat_orders AS
WITH RECURSIVE sequence AS (
    SELECT 1 AS n
    UNION ALL
    SELECT n + 1 FROM sequence WHERE n < 240
), schedule AS (
    SELECT n,
        CASE WHEN n <= 108 THEN MOD((n - 1) * 17, 89)
            ELSE 90 + MOD((n - 109) * 19, 269) END AS days_ago,
        CASE WHEN MOD(n, 17) = 0 THEN 'cancelled'
            WHEN MOD(n, 13) = 0 THEN 'shipping'
            WHEN MOD(n, 11) = 0 THEN 'printing'
            ELSE 'completed' END AS order_status
    FROM sequence
)
SELECT CONCAT('3DH-', DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL schedule.days_ago DAY), '%y%m%d'), '-', UPPER(SUBSTRING(SHA2(CONCAT('demo-stat:', schedule.n), 256), 1, 6))) AS order_code,
    buyer.id AS user_id, buyer.full_name AS buyer_name, b.city, v.id AS vendor_id,
    p.id AS product_id, pd.price,
    1 + MOD(schedule.n * 3 + FLOOR(schedule.n / 4), 6) AS quantity,
    TIMESTAMP(DATE_SUB(CURRENT_DATE, INTERVAL schedule.days_ago DAY),
        MAKETIME(8 + MOD(schedule.n, 10), MOD(schedule.n * 13, 60), 0)) AS activity_at,
    schedule.order_status
FROM schedule
JOIN demo_stat_buyers b ON b.sample_no = 1 + MOD(schedule.n * 3 + FLOOR(schedule.n / 7), 10)
JOIN users buyer ON buyer.email = CONCAT('buyer', b.sample_no, '@analytics.example.test')
JOIN demo_stat_products pd ON pd.sample_no = 1 + MOD(schedule.n * 7 + FLOOR(schedule.n / 5), 11)
JOIN demo_stat_shops s ON s.sample_no = pd.shop_no
JOIN users owner ON owner.email = CONCAT('shop', s.sample_no, '@analytics.example.test')
JOIN vendors v ON v.user_id = owner.id AND v.shop_name = s.shop_name
JOIN products p ON p.vendor_id = v.id AND p.name = pd.product_name;

INSERT INTO orders (order_code, user_id, vendor_id, receiver_name, receiver_phone, shipping_address,
    total_amount, payment_method, order_status, created_at, completed_at)
SELECT d.order_code, d.user_id, d.vendor_id, d.buyer_name, '0000000000',
    CONCAT('Địa chỉ giao hàng mẫu, ', d.city), d.quantity * d.price, 'cod', d.order_status,
    CASE WHEN d.order_status = 'completed' THEN DATE_SUB(d.activity_at, INTERVAL 2 DAY) ELSE d.activity_at END,
    CASE WHEN d.order_status = 'completed' THEN d.activity_at ELSE NULL END
FROM demo_stat_orders d
WHERE NOT EXISTS (SELECT 1 FROM orders o WHERE o.order_code = d.order_code);

INSERT INTO order_items (order_id, product_id, quantity, unit_price)
SELECT o.id, d.product_id, d.quantity, d.price
FROM demo_stat_orders d
JOIN orders o ON o.order_code = d.order_code
WHERE NOT EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id = o.id);

COMMIT;
DROP TEMPORARY TABLE demo_stat_orders, demo_stat_products, demo_stat_buyers, demo_stat_shops;
