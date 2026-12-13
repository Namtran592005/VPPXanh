-- =========================================================
--  VPP Xanh – Dữ liệu mẫu
--  Import SAU file schema.sql
--  Tài khoản demo:
--    Quản trị: admin@vppxanh.vn / 123456
--    Khách:    khach@vppxanh.vn     / 123456
-- =========================================================

USE vpp_shop;
SET NAMES utf8mb4;

-- ---------------------------------------------------------
-- Người dùng
-- ---------------------------------------------------------
INSERT INTO users (id, name, email, phone, password, role, address, ward, city, avatar, status, created_at) VALUES
(1, 'Quản trị viên', 'admin@vppxanh.vn', '0909123456', '$2y$12$am3JLu35UdSt6S8bGnsQNeizmJK5X1reCtnFvugL103Q2tMmPobkO', 'admin', '123 Khóm 1', 'Phường Nguyệt Hoá', 'Vĩnh Long', NULL, 1, '2026-01-15 08:00:00'),
(2, 'Nguyễn Văn A', 'khach@vppxanh.vn', '0987654321', '$2y$12$am3JLu35UdSt6S8bGnsQNeizmJK5X1reCtnFvugL103Q2tMmPobkO', 'customer', '45 Lê Lợi', 'Phường Bến Nghé', 'TP. Hồ Chí Minh', NULL, 1, '2026-02-10 09:30:00'),
(3, 'Trần Thị B', 'tranb@vppxanh.vn', '0912345678', '$2y$12$am3JLu35UdSt6S8bGnsQNeizmJK5X1reCtnFvugL103Q2tMmPobkO', 'customer', '12 Nguyễn Trãi', 'Phường 2', 'TP. Hồ Chí Minh', NULL, 1, '2026-03-05 14:00:00'),
(4, 'Lê Minh C', 'minhc@vppxanh.vn', '0977888999', '$2y$12$am3JLu35UdSt6S8bGnsQNeizmJK5X1reCtnFvugL103Q2tMmPobkO', 'customer', '88 Phan Đình Phùng', 'Phường 15', 'TP. Hồ Chí Minh', NULL, 1, '2026-04-20 10:15:00'),
(5, 'Nhân viên bán hàng', 'staff@vppxanh.vn', '0909555666', '$2y$12$am3JLu35UdSt6S8bGnsQNeizmJK5X1reCtnFvugL103Q2tMmPobkO', 'staff', '123 Khóm 1', 'Phường Nguyệt Hoá', 'Vĩnh Long', NULL, 1, '2026-05-01 08:00:00');

-- ---------------------------------------------------------
-- Danh mục
-- ---------------------------------------------------------
INSERT INTO categories (id, name, slug, description, image, status, created_at) VALUES
(1, 'Bút viết', 'but-viet', 'Bút bi, bút gel, bút chì, bút dạ quang và các loại bút văn phòng.', 'assets/img/categories/c1.png', 1, '2026-01-16 08:00:00'),
(2, 'Vở & Giấy', 'vo-giay', 'Vở, sổ tay, giấy in, giấy note phục vụ học tập và công việc.', 'assets/img/categories/c2.png', 1, '2026-01-16 08:05:00'),
(3, 'Dụng cụ văn phòng', 'dung-cu-van-phong', 'Kim bấm, kẹp giấy, hồ sơ, dao rọc và phụ kiện văn phòng.', 'assets/img/categories/c3.png', 1, '2026-01-16 08:10:00'),
(4, 'Thiết bị & Máy tính', 'thiet-bi-may-tinh', 'Máy tính, chuột, bàn phím và thiết bị hỗ trợ làm việc.', 'assets/img/categories/c4.png', 1, '2026-01-16 08:15:00'),
(5, 'Mực in & Máy in', 'muc-in-may-in', 'Mực in chính hãng cho các dòng máy in phổ biến.', 'assets/img/categories/c5.png', 1, '2026-01-16 08:20:00'),
(6, 'Kệ & Tủ', 'ke-tu', 'Kệ tài liệu, hộp lưu trữ và phụ kiện sắp xếp bàn làm việc.', 'assets/img/categories/c6.png', 1, '2026-01-16 08:25:00');

-- ---------------------------------------------------------
-- Thương hiệu
-- ---------------------------------------------------------
INSERT INTO brands (id, name, slug, logo, status, created_at) VALUES
(1, 'Thiên Long', 'thien-long', NULL, 1, '2026-01-16 08:00:00'),
(2, 'Bến Nghé', 'ben-nghe', NULL, 1, '2026-01-16 08:00:00'),
(3, 'Deli', 'deli', NULL, 1, '2026-01-16 08:00:00'),
(4, 'Casio', 'casio', NULL, 1, '2026-01-16 08:00:00'),
(5, 'HP', 'hp', NULL, 1, '2026-01-16 08:00:00'),
(6, 'Logitech', 'logitech', NULL, 1, '2026-01-16 08:00:00'),
(7, 'Double A', 'double-a', NULL, 1, '2026-01-16 08:00:00');

-- ---------------------------------------------------------
-- Sản phẩm
-- ---------------------------------------------------------
INSERT INTO products (id, category_id, brand_id, sku, name, slug, short_description, description, price, sale_price, stock, sold, image, status, is_featured, created_at) VALUES
(1, 1, 1, 'TL-BI-027', 'Bút bi Thiên Long TL-027 (hộp 20 cây)', 'but-bi-thien-long-tl-027', 'Hộp 20 bút bi mực xanh, đầu bi 0,7mm viết trơn.', 'Hộp 20 cây bút bi Thiên Long TL-027 mực xanh, đầu bi 0,7mm viết trơn, mau khô. Phù hợp cho học sinh, sinh viên và nhân viên văn phòng. Thiết kế thân bút trong suốt, có nắp đậy chắc chắn.', 45000, 39000, 120, 45, 'assets/img/products/p1.png', 1, 1, '2026-09-10 08:00:00'),
(2, 1, 1, 'TL-GEL-07', 'Bút gel Thiên Long Gel-07 (đen)', 'but-gel-thien-long-gel-07', 'Bút gel mực đen, nét 0,7mm đều và đậm.', 'Bút gel Thiên Long Gel-07 mực đen, nét 0,7mm cho nét chữ đều và đậm. Thân bút cầm êm, phù hợp ghi chép và ký hồ sơ.', 10000, NULL, 200, 120, 'assets/img/products/p2.png', 1, 0, '2026-09-12 08:00:00'),
(3, 1, 3, 'DL-BC-2B', 'Bút chì 2B Deli (hộp 12 cây)', 'but-chi-2b-deli-hop-12', 'Hộp 12 bút chì 2B ruột mềm, dễ tô, không gãy.', 'Hộp 12 cây bút chì 2B Deli, ruột chì mềm, dễ tô và không gãy khi gọt. Dùng cho vẽ, phác thảo và làm bài thi.', 36000, 32000, 90, 30, 'assets/img/products/p3.png', 1, 0, '2026-09-14 08:00:00'),
(4, 1, 3, 'DL-DQ-6', 'Bút dạ quang Deli 6 màu', 'but-da-quang-deli-6-mau', 'Bộ 6 bút dạ quang nhiều màu, mực sáng không lem.', 'Bộ 6 bút dạ quang Deli nhiều màu, mực tươi sáng và không lem. Giúp đánh dấu tài liệu, sách vở nhanh chóng.', 48000, NULL, 8, 18, 'assets/img/products/p4.png', 1, 0, '2026-09-16 08:00:00'),
(6, 2, 7, 'AA-A4-70', 'Giấy A4 Double A 70gsm (500 tờ)', 'giay-a4-double-a-70gsm', 'Giấy A4 70gsm trắng sáng, 500 tờ, in sắc nét.', 'Giấy A4 Double A 70gsm định lượng 500 tờ, trắng sáng, phù hợp in laser và inkjet. Giấy dai, ít bụi, không bị kẹt máy.', 85000, 79000, 80, 96, 'assets/img/products/p6.png', 1, 1, '2026-09-20 08:00:00'),
(7, 2, 2, 'BN-SO-A5', 'Sổ tay da PU A5', 'so-tay-da-pu-a5', 'Sổ tay A5 bìa da PU 200 trang, có dây đánh dấu.', 'Sổ tay bìa da PU khổ A5, 200 trang giấy kem êm tay. Thiết kế sang trọng, có dây đánh dấu trang và ngăn đựng thẻ.', 65000, 59000, 55, 25, 'assets/img/products/p7.png', 1, 0, '2026-09-22 08:00:00'),
(8, 2, 3, 'DL-NOTE-5', 'Giấy note 5 màu 76x76mm', 'giay-note-5-mau', 'Tập giấy note 5 màu, keo dán nhẹ, tiện ghi chú.', 'Giấy note 5 màu 76x76mm, keo dán nhẹ, bóc dán tiện lợi. Dùng ghi chú nhanh và đánh dấu tài liệu.', 20000, NULL, 150, 60, 'assets/img/products/p8.png', 1, 0, '2026-09-24 08:00:00'),
(9, 3, 3, 'DL-KB-12', 'Kim bấm Deli 12 số', 'kim-bam-deli-12-so', 'Kim bấm cỡ 12, bấm được 20 tờ giấy mỗi lần.', 'Kim bấm Deli cỡ 12 số, bấm được 20 tờ giấy một lần. Thân kim loại chắc chắn, lò xo êm, dùng bấm tài liệu văn phòng.', 35000, NULL, 70, 14, 'assets/img/products/p9.png', 1, 0, '2026-09-26 08:00:00'),
(10, 3, 3, 'DL-KB32', 'Kẹp bướm 32mm (hộp 12 cái)', 'kep-buom-32mm', 'Hộp 12 kẹp bướm thép 32mm bám chắc giấy tờ dày.', 'Hộp 12 kẹp bướm 32mm bằng thép không gỉ, bám chắc giấy tờ dày. Phù hợp kẹp hồ sơ, hợp đồng.', 18000, NULL, 100, 40, 'assets/img/products/p10.png', 1, 0, '2026-09-28 08:00:00'),
(11, 3, 2, 'BN-HS-A4', 'Hồ sơ bìa cứng A4 (10 cái)', 'ho-so-bia-cung-a4', 'Bộ 10 túi hồ sơ bìa cứng A4 nhiều màu có dây buộc.', 'Túi hồ sơ bìa cứng A4, gói 10 cái nhiều màu. Có dây buộc, bảo quản tài liệu gọn gàng.', 45000, 40000, 40, 12, 'assets/img/products/p11.png', 1, 0, '2026-09-30 08:00:00'),
(12, 3, 3, 'DL-DAO', 'Dao rọc giấy mini Deli', 'dao-roc-giay-mini', 'Dao rọc mini lưỡi thép, khóa an toàn, nhỏ gọn.', 'Dao rọc giấy mini Deli lưỡi thép sắc bén, khóa an toàn. Thân nhựa nhỏ gọn, tiện mở thư và cắt giấy.', 15000, NULL, 130, 55, 'assets/img/products/p12.png', 1, 0, '2026-10-02 08:00:00'),
(13, 3, 3, 'DL-GHIM', 'Ghim bấm 26/6 (hộp 1000 cái)', 'ghim-bam-26-6', 'Hộp 1000 ghim bấm 26/6 mạ kẽm sáng bóng.', 'Hộp 1000 ghim bấm 26/6 mạ kẽm, sáng bóng, ít gỉ. Tương thích hầu hết máy bấm văn phòng.', 10000, NULL, 90, 33, 'assets/img/products/p13.png', 1, 0, '2026-10-04 08:00:00'),
(14, 4, 4, 'CS-580', 'Máy tính khoa học Casio FX-580VN X', 'may-tinh-khoa-hoc-casio-fx-580vn-x', 'Máy tính khoa học 521 chức năng, chính hãng Casio.', 'Máy tính khoa học Casio FX-580VN X chính hãng, 521 chức năng, màn hình độ phân giải cao. Hỗ trợ thi tốt nghiệp THPT và đại học.', 690000, 650000, 25, 28, 'assets/img/products/p14.png', 1, 1, '2026-10-06 08:00:00'),
(15, 4, 4, 'CS-MS80', 'Máy tính để bàn Casio MS-80B', 'may-tinh-de-ban-casio-ms-80b', 'Máy tính để bàn 8 chữ số, phím lớn dễ bấm.', 'Máy tính để bàn Casio MS-80B 8 chữ số, phím lớn dễ bấm. Phù hợp cho kế toán và bán hàng.', 350000, NULL, 30, 8, 'assets/img/products/p15.png', 1, 0, '2026-10-08 08:00:00'),
(16, 4, 6, 'LG-M170', 'Chuột không dây Logitech M170', 'chuot-khong-day-logitech-m170', 'Chuột không dây USB 2.4GHz, pin bền tới 12 tháng.', 'Chuột không dây Logitech M170 kết nối USB receiver 2.4GHz, pin bền tới 12 tháng. Thiết kế nhỏ gọn, phù hợp văn phòng.', 290000, 270000, 45, 42, 'assets/img/products/p16.png', 1, 1, '2026-10-10 08:00:00'),
(17, 5, 5, 'HP-85A', 'Mực in HP 85A (CE285A)', 'muc-in-hp-85a', 'Hộp mực laser đen chính hãng HP cho LaserJet P1102.', 'Hộp mực in HP 85A (CE285A) chính hãng cho dòng máy LaserJet P1102, M1212. Cho bản in sắc nét, trang in ổn định.', 1150000, NULL, 15, 6, 'assets/img/products/p17.png', 1, 1, '2026-10-12 08:00:00'),
(18, 5, 5, 'HP-682', 'Mực in màu HP 682', 'muc-in-mau-hp-682', 'Hộp mực màu cho DeskJet Ink Advantage 2135, 3630.', 'Hộp mực in màu HP 682 dành cho DeskJet Ink Advantage 2135, 3630 và các dòng tương thích. Màu sắc tươi, in ảnh đẹp.', 320000, 299000, 6, 11, 'assets/img/products/p18.png', 1, 0, '2026-10-14 08:00:00'),
(19, 6, 3, 'DL-KE3', 'Kệ tài liệu 3 tầng để bàn', 'ke-tai-lieu-3-tang', 'Kệ kim loại 3 tầng sơn tĩnh điện, chịu lực tốt.', 'Kệ tài liệu 3 tầng để bàn bằng kim loại sơn tĩnh điện, chịu lực tốt. Giúp sắp xếp hồ sơ, sách vở ngăn nắp.', 320000, NULL, 18, 4, 'assets/img/products/p19.png', 1, 0, '2026-10-16 08:00:00'),
(20, 6, 2, 'BN-HOP3', 'Hộp đựng tài liệu A4 3 ngăn', 'hop-dung-tai-lieu-a4-3-ngan', 'Hộp nhựa trong 3 ngăn, có tay cầm, khổ A4.', 'Hộp đựng tài liệu A4 3 ngăn bằng nhựa trong, có tay cầm. Bảo quản hợp đồng, chứng từ khô ráo và dễ tìm.', 150000, 130000, 9, 9, 'assets/img/products/p20.png', 1, 0, '2026-12-09 08:00:00');

-- ---------------------------------------------------------
-- Đánh giá
-- ---------------------------------------------------------
INSERT INTO reviews (product_id, user_id, rating, comment, status, created_at) VALUES
(1, 2, 5, 'Bút viết trơn, mực đều, đóng gói cẩn thận. Sẽ mua lại.', 'approved', '2026-11-22 09:30:00'),
(14, 4, 5, 'Máy tính chính hãng, phím bấm êm, phù hợp cho sinh viên kỹ thuật.', 'approved', '2026-12-03 10:05:00'),
(6, 2, 4, 'Giấy in trắng mịn, không bị kẹt máy. Mong shop giao nhanh hơn.', 'pending', '2026-12-09 16:20:00');

-- ---------------------------------------------------------
-- Mã giảm giá
-- ---------------------------------------------------------
INSERT INTO coupons (id, code, name, type, value, min_order, max_discount, usage_limit, used, starts_at, ends_at, status, created_at) VALUES
(1, 'WELCOME10', 'Ưu đãi đơn hàng đầu tiên', 'percent', 10, 100000, 50000, 100, 1, NULL, NULL, 1, '2026-06-01 08:00:00'),
(2, 'GIAM20K', 'Giảm 20.000đ cho đơn từ 150.000đ', 'fixed', 20000, 150000, NULL, 200, 0, NULL, NULL, 1, '2026-06-01 08:00:00'),
(3, 'FREESHIP', 'Miễn phí vận chuyển', 'fixed', 30000, 200000, NULL, 50, 0, NULL, NULL, 1, '2026-06-01 08:00:00'),
(4, 'SALE15', 'Sale cuối năm 15%', 'percent', 15, 300000, 100000, 30, 0, '2026-12-01 00:00:00', '2026-12-31 23:59:59', 1, '2026-11-25 08:00:00');

-- ---------------------------------------------------------
-- Đơn hàng mẫu
-- ---------------------------------------------------------
INSERT INTO orders (id, order_code, user_id, customer_name, customer_email, customer_phone, shipping_address, ward, city, note, subtotal, discount, coupon_code, shipping_fee, total, payment_method, payment_status, status, created_at, updated_at) VALUES
(1, 'DH261120-0001', 2, 'Nguyễn Văn A', 'khach@vppxanh.vn', '0987654321', '45 Lê Lợi', 'Phường Bến Nghé', 'TP. Hồ Chí Minh', NULL, 114000, 0, NULL, 30000, 144000, 'cod', 'paid', 'completed', '2026-11-20 10:15:00', '2026-11-22 09:00:00'),
(2, 'DH261201-0002', 3, 'Trần Thị B', 'tranb@vppxanh.vn', '0912345678', '12 Nguyễn Trãi', 'Phường 2', 'TP. Hồ Chí Minh', 'Giao trong giờ hành chính', 808000, 50000, 'WELCOME10', 0, 758000, 'cod', 'paid', 'completed', '2026-12-01 14:30:00', '2026-12-03 11:00:00'),
(3, 'DH261205-0003', 3, 'Trần Thị B', 'tranb@vppxanh.vn', '0912345678', '12 Nguyễn Trãi', 'Phường 2', 'TP. Hồ Chí Minh', NULL, 320000, 0, NULL, 30000, 350000, 'cod', 'unpaid', 'cancelled', '2026-12-05 09:05:00', '2026-12-05 10:00:00'),
(4, 'DH261208-0004', 4, 'Lê Minh C', 'minhc@vppxanh.vn', '0977888999', '88 Phan Đình Phùng', 'Phường 15', 'TP. Hồ Chí Minh', NULL, 290000, 0, NULL, 30000, 320000, 'cod', 'unpaid', 'shipping', '2026-12-08 16:40:00', '2026-12-09 08:30:00'),
(5, 'DH261210-0005', 2, 'Nguyễn Văn A', 'khach@vppxanh.vn', '0987654321', '45 Lê Lợi', 'Phường Bến Nghé', 'TP. Hồ Chí Minh', 'Gọi trước khi giao', 85000, 0, NULL, 30000, 115000, 'cod', 'unpaid', 'pending', '2026-12-10 11:20:00', NULL);

INSERT INTO order_items (order_id, product_id, product_name, price, qty, total) VALUES
(1, 1, 'Bút bi Thiên Long TL-027 (hộp 20 cây)', 39000, 2, 78000),
(1, NULL, 'Vở kẻ ngang Bến Nghé 200 trang', 12000, 3, 36000),
(2, 14, 'Máy tính khoa học Casio FX-580VN X', 650000, 1, 650000),
(2, 6, 'Giấy A4 Double A 70gsm (500 tờ)', 79000, 2, 158000),
(3, 19, 'Kệ tài liệu 3 tầng để bàn', 320000, 1, 320000),
(4, 16, 'Chuột không dây Logitech M170', 270000, 1, 270000),
(4, 8, 'Giấy note 5 màu 76x76mm', 20000, 1, 20000),
(5, 9, 'Kim bấm Deli 12 số', 35000, 2, 70000),
(5, 12, 'Dao rọc giấy mini Deli', 15000, 1, 15000);

-- ---------------------------------------------------------
-- Hóa đơn
-- ---------------------------------------------------------
INSERT INTO invoices (id, order_id, invoice_no, issued_at, note) VALUES
(1, 1, 'HD2026-00001', '2026-11-20 10:20:00', NULL),
(2, 2, 'HD2026-00002', '2026-12-01 14:35:00', NULL),
(3, 3, 'HD2026-00003', '2026-12-05 09:10:00', 'Đơn đã hủy'),
(4, 4, 'HD2026-00004', '2026-12-08 16:45:00', NULL),
(5, 5, 'HD2026-00005', '2026-12-10 11:25:00', NULL);

-- ---------------------------------------------------------
-- Cài đặt cửa hàng
-- ---------------------------------------------------------
INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'Văn Phòng Phẩm Xanh'),
('site_tagline', 'Văn phòng phẩm chất lượng cho mọi nhà'),
('site_phone', '0909 123 456'),
('site_email', 'lienhe@vppxanh.vn'),
('site_address', '123 Khóm 1, Phường Nguyệt Hoá, Vĩnh Long'),
('working_hours', '8:00 – 21:00 (Thứ 2 – Chủ nhật)'),
('shipping_fee', '30000'),
('free_shipping_threshold', '500000'),
('facebook_url', 'https://facebook.com'),
('zalo_url', '0909123456'),
('home_promo_title', 'Nhập mã WELCOME10 – giảm 10% đơn đầu tiên'),
('home_promo_text', 'Giảm tới 50.000đ cho đơn hàng từ 100.000đ. Áp dụng khi thanh toán COD.');

-- ---------------------------------------------------------
-- Slide banner trang chủ (3 slide cố định)
-- ---------------------------------------------------------
INSERT INTO slides (id, title, image, link_url, sort_order, status, created_at) VALUES
(1, 'Sale cuối năm – Giảm đến 30%', 'assets/img/banners/b1.svg', 'products.php?sort=popular', 1, 1, '2026-01-16 08:00:00'),
(2, 'Bút viết chính hãng – Giá tốt mỗi ngày', 'assets/img/banners/b2.svg', 'products.php?category=but-viet', 2, 1, '2026-01-16 08:00:00'),
(3, 'Miễn phí giao hàng cho đơn từ 500.000đ', 'assets/img/banners/b3.svg', 'products.php', 3, 1, '2026-01-16 08:00:00');

-- ---------------------------------------------------------
-- Trang nội dung
-- ---------------------------------------------------------
INSERT INTO pages (id, slug, title, content, status, created_at) VALUES
(1, 'chinh-sach-mua-hang-doi-tra', 'Chính sách mua hàng & đổi trả', '<h2>1. Mua hàng và thanh toán</h2>
<p>Bạn có thể đặt hàng trực tiếp trên website mà không cần tạo tài khoản. Đơn hàng được xác nhận qua số điện thoại bạn cung cấp.</p>
<p>Hiện cửa hàng chỉ hỗ trợ thanh toán khi nhận hàng (COD). Vui lòng kiểm tra sản phẩm trước khi thanh toán cho nhân viên giao hàng.</p>
<h2>2. Giao hàng</h2>
<ul>
<li>Giao hàng toàn quốc từ 2 đến 4 ngày làm việc.</li>
<li>Miễn phí giao hàng cho đơn từ 500.000đ.</li>
<li>Phí giao hàng mặc định 30.000đ cho đơn dưới mức miễn phí.</li>
</ul>
<h2>3. Đổi trả</h2>
<p>Sản phẩm được hỗ trợ đổi trả trong 7 ngày kể từ khi nhận hàng nếu bị lỗi từ nhà sản xuất, giao sai mẫu hoặc thiếu số lượng.</p>
<ul>
<li>Sản phẩm còn nguyên bao bì, chưa qua sử dụng (trừ trường hợp lỗi).</li>
<li>Có hóa đơn hoặc mã đơn hàng.</li>
<li>Liên hệ hotline 0909 123 456 để được hướng dẫn.</li>
</ul>
<h2>4. Hủy đơn</h2>
<p>Đơn hàng đang chờ xử lý có thể hủy trong mục Đơn hàng của tôi hoặc liên hệ cửa hàng. Sau khi đơn đã được xác nhận và giao đi, vui lòng liên hệ hotline để được hỗ trợ.</p>', 1, NOW()),
(2, 'chinh-sach-bao-mat', 'Chính sách bảo mật', '<h2>1. Thông tin thu thập</h2>
<p>Chúng tôi chỉ thu thập thông tin cần thiết để xử lý đơn hàng: họ tên, số điện thoại, địa chỉ giao hàng, ghi chú đơn hàng và email nếu bạn cung cấp.</p>
<h2>2. Mục đích sử dụng</h2>
<ul>
<li>Xác nhận và giao đơn hàng.</li>
<li>Hỗ trợ đổi trả, bảo hành và tra cứu đơn.</li>
<li>Cải thiện trải nghiệm mua sắm.</li>
</ul>
<h2>3. Bảo mật</h2>
<p>Dữ liệu được lưu trong hệ thống của cửa hàng và chỉ nhân sự có quyền mới truy cập. Trang tra cứu đơn hàng chỉ hiển thị thông tin đã được ẩn một phần.</p>
<h2>4. Chia sẻ thông tin</h2>
<p>Chúng tôi không bán thông tin khách hàng. Thông tin chỉ được chia sẻ cho đơn vị vận chuyển nhằm phục vụ giao hàng.</p>
<h2>5. Quyền của khách hàng</h2>
<p>Bạn có thể yêu cầu xem, chỉnh sửa hoặc xóa thông tin cá nhân bằng cách liên hệ hotline 0909 123 456 hoặc email lienhe@vppxanh.vn.</p>', 1, NOW());
