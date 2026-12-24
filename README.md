# VPP Xanh – Website bán hàng văn phòng phẩm

Đồ án website thương mại điện tử bán **văn phòng phẩm**, xây dựng bằng **PHP thuần + MySQL (mysqli)** và chạy trực tiếp trên **XAMPP**. Giao diện tự viết (không phụ thuộc Bootstrap/CDN), có đầy đủ luồng mua hàng, **thanh toán COD**, **xuất hóa đơn in được** và trang quản trị.

---

## Hình ảnh giao diện

| Trang chủ | Danh sách sản phẩm |
|:---:|:---:|
| ![Trang chủ](docs/screenshots/home.png) | ![Danh sách sản phẩm](docs/screenshots/products.png) |

| Chi tiết sản phẩm | Quản trị tổng quan |
|:---:|:---:|
| ![Chi tiết sản phẩm](docs/screenshots/product-detail.png) | ![Quản trị tổng quan](docs/screenshots/admin-dashboard.png) |

| Hóa đơn | Quản lý tồn kho |
|:---:|:---:|
| ![Hóa đơn](docs/screenshots/invoice.png) | ![Quản lý tồn kho](docs/screenshots/admin-inventory.png) |

---

## 1. Công nghệ sử dụng

| Thành phần | Công nghệ |
|---|---|
| Backend | PHP 8+ (thuần, không framework) |
| Cơ sở dữ liệu | MySQL / MariaDB, truy cập qua mysqli |
| Frontend | HTML5, CSS3 (responsive), JavaScript thuần |
| Server | Apache (XAMPP) |
| Bảo mật | Prepared statements (mysqli), `password_hash()`, CSRF token, kiểm tra quyền, validate upload |

> Đã kiểm thử trên XAMPP: PHP 8.5, MariaDB 10.11, Apache trên Windows.

---

## 2. Chức năng

### Khách hàng / người dùng
- Trang chủ: **slider 3 banner ảnh**, danh mục, sản phẩm nổi bật, sản phẩm mới, thương hiệu.
- Danh sách sản phẩm: **tìm kiếm**, lọc theo danh mục, thương hiệu, khoảng giá, sắp xếp, phân trang.
- Chi tiết sản phẩm: thư viện ảnh, giá khuyến mãi, tồn kho, mô tả, **đánh giá sao** (chờ duyệt), sản phẩm liên quan.
- Giỏ hàng: thêm/xóa/cập nhật số lượng, áp dụng **mã giảm giá**, tính phí giao hàng.
- Đặt hàng: **không cần tạo tài khoản**, chỉ cần họ tên, địa chỉ (địa chỉ, xã/phường, tỉnh/thành chọn từ dữ liệu hành chính có tìm kiếm), số điện thoại và ghi chú; thanh toán **COD**, kiểm tra tồn kho.
- Tài khoản: cập nhật thông tin, đổi mật khẩu, xem lịch sử đơn hàng, chi tiết đơn, hủy đơn (khi chờ xử lý).
- **Tra cứu đơn hàng** công khai bằng số điện thoại + khoảng ngày, chỉ hiển thị thông tin đã ẩn một phần.
- **Hóa đơn** in được (A4) cho từng đơn hàng.
- Các trang chính sách mua hàng/đổi trả và bảo mật, nội dung chỉnh sửa được từ quản trị.
- Đăng ký / đăng nhập / đăng xuất, gộp giỏ hàng khách vãng lai khi đăng nhập.
- Liên hệ cửa hàng qua form.

### Quản trị viên
- **Tổng quan**: doanh thu tháng, đơn chờ xử lý, khách hàng, tồn kho thấp, biểu đồ doanh thu 6 tháng, đơn hàng mới, sản phẩm bán chạy.
- **Sản phẩm**: thêm/sửa/xóa, ẩn-hiện, upload ảnh chính + thư viện ảnh, giá khuyến mãi, tồn kho, danh mục, thương hiệu, nổi bật.
- **Tồn kho**: xem nhanh tồn kho, lọc sắp hết/hết hàng, chỉnh số lượng hàng loạt với bước tăng/giảm.
- **Danh mục / thương hiệu**: CRUD, chặn xóa khi còn sản phẩm.
- **Đơn hàng**: lọc theo trạng thái, tìm kiếm, cập nhật trạng thái theo luồng hợp lệ, xác nhận thanh toán, hủy đơn (tự hoàn tồn kho), **sửa địa chỉ giao hàng trước khi xác nhận** (admin và nhân viên).
- **Hóa đơn**: danh sách hóa đơn, in hóa đơn.
- **Khách hàng**: danh sách, thống kê đơn hàng/chi tiêu, khóa/mở khóa tài khoản.
- **Nhân viên**: quản lý tài khoản nhân viên, khóa/mở khóa và đặt lại mật khẩu (chỉ quản trị viên).
- **Mã giảm giá**: CRUD, giới hạn lượt dùng, thời gian hiệu lực, giảm % hoặc số tiền.
- **Đánh giá**: duyệt / ẩn / xóa.
- **Báo cáo**: lọc theo khoảng ngày, doanh thu, sản phẩm bán chạy, trạng thái đơn/thanh toán, **xuất CSV**.
- **Cài đặt**: thông tin cửa hàng, phí giao hàng, ngưỡng miễn phí giao hàng.
- **Slide trang chủ**: quản lý 3 banner cố định, chỉnh nội dung banner khuyến mãi trang chủ.
- **Trang nội dung**: chỉnh sửa tiêu đề, nội dung HTML cơ bản và trạng thái hiển thị của các trang chính sách.

> **Phân quyền**: nhân viên đăng nhập chung khu vực quản trị nhưng chỉ thấy Tổng quan, Đơn hàng, Hóa đơn, Sản phẩm, Tồn kho, Đánh giá. Các mục nhân viên, khách hàng, mã giảm giá, danh mục, thương hiệu, slide, báo cáo và cài đặt chỉ dành cho quản trị viên.

---

## 3. Cấu trúc thư mục

```
vpp-shop/
├── index.php                 Trang chủ
├── products.php              Danh sách / tìm kiếm / lọc sản phẩm
├── product.php               Chi tiết sản phẩm + đánh giá
├── cart.php                  Giỏ hàng
├── cart-action.php           Xử lý thêm/sửa/xóa giỏ hàng, mã giảm giá
├── checkout.php              Đặt hàng COD (khách vãng lai hoặc thành viên)
├── order-success.php         Đặt hàng thành công
├── orders.php                Lịch sử đơn hàng của tôi
├── order-detail.php          Chi tiết đơn hàng (khách)
├── order-lookup.php          Tra cứu đơn hàng bằng SĐT + khoảng ngày
├── invoice.php               Hóa đơn in được
├── account.php               Thông tin tài khoản & đổi mật khẩu
├── login.php / register.php / logout.php
├── contact.php               Liên hệ
├── page.php                  Trang nội dung động (chính sách…)
├── api/
│   └── address.php           API tỉnh/thành phố, xã/phường
├── includes/
│   ├── config.php            Cấu hình DB, BASE_URL, session
│   ├── db.php                Kết nối mysqli + các hàm truy vấn dùng chung
│   ├── init.php              Nạp các thành phần dùng chung
│   ├── functions.php         Hàm tiện ích, CSRF, upload, đơn hàng
│   ├── auth.php              Đăng nhập / phân quyền
│   ├── cart.php              Giỏ hàng, mã giảm giá, tổng tiền
│   ├── icons.php             Bộ icon SVG
│   ├── header.php / footer.php
│   ├── product-card.php      Partial thẻ sản phẩm
│   └── account-sidebar.php
├── admin/
│   ├── index.php             Dashboard
│   ├── products.php / product-form.php / product-delete.php
│   ├── inventory.php         Quản lý nhanh tồn kho
│   ├── categories.php  brands.php  orders.php  order-detail.php
│   ├── customers.php  coupons.php  reviews.php
│   ├── employees.php         Quản lý tài khoản nhân viên
│   ├── invoices.php  reports.php  settings.php  slides.php
│   ├── pages.php  page-form.php   Quản lý trang nội dung
│   └── includes/             Header, footer, kiểm tra quyền admin
├── assets/
│   ├── css/style.css  css/admin.css
│   ├── js/main.js  js/admin.js
│   └── img/                  Logo, banner, ảnh minh họa sản phẩm/danh mục
├── uploads/products/         Ảnh sản phẩm do admin tải lên
└── database/
    ├── schema.sql            Tạo database + 15 bảng
    ├── seed.sql              Dữ liệu mẫu
    └── hanhchinhvietnam/     Dữ liệu hành chính Việt Nam (provinces, wards)
```

---

## 4. Cài đặt trên XAMPP

**Bước 1.** Chép thư mục `vpp-shop` vào `E:\xampp\htdocs\` (hoặc `C:\xampp\htdocs\`).

**Bước 2.** Mở XAMPP Control Panel, bật **Apache** và **MySQL**.

**Bước 3.** Import cơ sở dữ liệu:
- Cách 1 (phpMyAdmin): mở `http://localhost/phpmyadmin` → tab **Import** → chọn `database/schema.sql` → Import; sau đó import tiếp `database/seed.sql`; cuối cùng chọn database `vpp_shop` và import lần lượt 2 file trong `database/hanhchinhvietnam/`.
- Cách 2 (dòng lệnh):
  ```bat
  E:\xampp\mysql\bin\mysql.exe -u root < E:\xampp\htdocs\vpp-shop\database\schema.sql
  E:\xampp\mysql\bin\mysql.exe -u root < E:\xampp\htdocs\vpp-shop\database\seed.sql
  E:\xampp\mysql\bin\mysql.exe -u root vpp_shop < E:\xampp\htdocs\vpp-shop\database\hanhchinhvietnam\mysql_CreateTables_vn_units.sql
  E:\xampp\mysql\bin\mysql.exe -u root vpp_shop < E:\xampp\htdocs\vpp-shop\database\hanhchinhvietnam\mysql_ImportData_vn_units.sql
  ```

> `schema.sql` tự tạo database `vpp_shop`. `seed.sql` chỉ import **một lần** sau khi tạo bảng. Bộ dữ liệu hành chính cung cấp danh sách tỉnh/thành phố và xã/phường cho ô nhập địa chỉ có tìm kiếm.

**Bước 4.** Kiểm tra cấu hình `includes/config.php` (mặc định XAMPP):
```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'vpp_shop');
define('DB_USER', 'root');
define('DB_PASS', '');
```
`BASE_URL` được tự động nhận diện theo thư mục dự án nên có thể đổi tên thư mục tùy ý.

**Bước 5.** Truy cập: **http://localhost/vpp-shop/**

---

## 5. Tài khoản demo

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị viên | `admin@vppxanh.vn` | `123456` |
| Nhân viên | `staff@vppxanh.vn` | `123456` |
| Khách hàng | `khach@vppxanh.vn` | `123456` |
| Khách hàng | `tranb@vppxanh.vn` | `123456` |
| Khách hàng | `minhc@vppxanh.vn` | `123456` |

Mã giảm giá mẫu: `WELCOME10`, `GIAM20K`, `FREESHIP`, `SALE15`.

---

## 6. Cơ sở dữ liệu (15 bảng)

| Bảng | Mô tả |
|---|---|
| `users` | Người dùng, phân quyền `customer` / `staff` / `admin`, thông tin địa chỉ, trạng thái khóa |
| `categories` | Danh mục sản phẩm |
| `brands` | Thương hiệu |
| `products` | Sản phẩm: SKU, giá, giá sale, tồn kho, đã bán, ảnh, trạng thái, nổi bật |
| `product_images` | Thư viện ảnh phụ của sản phẩm |
| `reviews` | Đánh giá sao, trạng thái duyệt |
| `carts` | Giỏ hàng theo tài khoản hoặc session khách |
| `cart_items` | Sản phẩm trong giỏ, ràng buộc duy nhất (cart, product) |
| `coupons` | Mã giảm giá: %, số tiền, đơn tối thiểu, lượt dùng, thời hạn |
| `orders` | Đơn hàng: người nhận, địa chỉ, tạm tính, giảm giá, phí ship, tổng, thanh toán COD, trạng thái |
| `order_items` | Chi tiết đơn: lưu tên và giá tại thời điểm mua |
| `invoices` | Hóa đơn (1-1 với đơn hàng), số hóa đơn duy nhất |
| `settings` | Cấu hình cửa hàng dạng key-value |
| `slides` | 3 slide banner trang chủ: ảnh, tiêu đề, liên kết, thứ tự, trạng thái |
| `pages` | Trang nội dung động (chính sách mua hàng/đổi trả, bảo mật…), HTML cơ bản, trạng thái |

> Ngoài 15 bảng nghiệp vụ, bộ dữ liệu hành chính Việt Nam (`provinces`, `wards`, `administrative_units`…) được import riêng từ `database/hanhchinhvietnam/`.

Quan hệ chính:
`users 1–n orders`, `orders 1–n order_items`, `orders 1–1 invoices`,
`categories 1–n products`, `brands 1–n products`, `products 1–n product_images / reviews`,
`users 1–n carts`, `carts 1–n cart_items`.

---

## 7. Luồng đặt hàng & hóa đơn

1. Khách thêm sản phẩm vào giỏ → áp mã giảm giá (nếu có).
2. Điền thông tin giao hàng (không cần đăng nhập) → thanh toán COD → đặt hàng.
3. Khi đặt hàng, hệ thống dùng **transaction**:
   - khóa sản phẩm (`SELECT ... FOR UPDATE`) và kiểm tra tồn kho;
   - tính lại giá, giảm giá, phí ship ở server (không tin dữ liệu client);
   - tạo đơn + chi tiết đơn + hóa đơn;
   - trừ tồn kho, tăng số đã bán, tăng lượt dùng mã giảm giá;
   - xóa giỏ hàng.
4. Mã đơn: `DH + yymmdd + số thứ tự`; số hóa đơn: `HD + năm + số thứ tự`.
5. Khách in hóa đơn tại `invoice.php?id=<id>`; admin xem/ in từ trang quản lý.

Trạng thái đơn: `pending → confirmed → shipping → completed` (có thể `cancelled`). Khi hủy đơn, tồn kho được hoàn lại tự động.

Thanh toán: **COD** (trả tiền khi nhận hàng). Hóa đơn hiển thị số tiền còn lại và đóng dấu “Đã thanh toán” khi phù hợp. Khách chưa đăng nhập chỉ xem được thông tin tóm tắt (mã đơn, trạng thái, số sản phẩm, tổng tiền) của đơn vừa đặt trong phiên đặt hàng; không có chức năng in hóa đơn hay hủy đơn trực tuyến, cần hỗ trợ thì liên hệ cửa hàng.

---

## 8. Ghi chú kỹ thuật

- Ảnh sản phẩm/danh mục hiện dùng ảnh mẫu PNG trong `assets/img/`; ảnh dự phòng là `placeholder.svg`, admin có thể tải ảnh thật vào `uploads/products/`.
- Upload chỉ chấp nhận JPG, PNG, WEBP, GIF (tối đa 3MB), tên file được sinh ngẫu nhiên.
- Thư mục `includes/`, `database/` được chặn truy cập trực tiếp bằng `.htaccess`; thư mục `uploads/` chặn thực thi file lạ.
- Mọi form thay đổi dữ liệu đều có CSRF token; mật khẩu được hash bằng `password_hash()`.
- Dự án không gửi email thật (không cấu hình SMTP) – phù hợp demo đồ án.
- Hiển thị lỗi PHP đang bật trong `includes/config.php` để dễ debug; khi triển khai thật nên tắt `display_errors`.

---

## 9. Hướng phát triển

- Tích hợp thanh toán online (VNPay, MoMo, ZaloPay).
- Gửi email xác nhận đơn hàng / quên mật khẩu.
- Quản lý nhập kho và nhà cung cấp.
- Báo cáo nâng cao, xuất PDF hóa đơn.
- REST API và ứng dụng di động.

---

## 10. Giấy phép

Dự án được phát hành theo **GNU General Public License v3.0**. Xem file [LICENSE](LICENSE) để biết đầy đủ điều khoản.

---

*Đồ án được xây dựng phục vụ mục đích học tập. Chúc bạn bảo vệ đồ án thành công!*
