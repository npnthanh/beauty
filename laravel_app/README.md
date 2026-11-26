# Đưa THABERO lên hosting

Bản chuyển đổi dùng Laravel 12, PHP 8.2 trở lên và MySQL 8/MariaDB 10.4 trở lên. Đã kèm `vendor`, không cần chạy Composer hay npm trên host.

## 1. Vị trí hai thư mục

Giải nén `laravel_app.zip` và `public_html.zip` sao cho hai thư mục nằm ngang hàng:

```text
/home/ten_tai_khoan/
├── laravel_app/
│   ├── .env
│   ├── app/
│   ├── bootstrap/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   └── vendor/
└── public_html/              ← Document Root của tên miền
    ├── .htaccess
    ├── index.php
    ├── robots.txt
    └── assets/
        └── images/
```

Nếu host đã có `public_html`, chép **nội dung** thư mục `public_html` trong gói vào đó; tránh thành `public_html/public_html`. Bật hiển thị file ẩn để chép `.htaccess` và `.env`.

Đặt `laravel_app` ngoài vùng public của tên miền. Không đưa SQL, ZIP hay `.env` vào `public_html`. Nếu host bắt buộc đặt `laravel_app` ở vị trí khác, sửa `$appPath` trong `public_html/index.php` và đường dẫn `usePublicPath(...)` cuối `laravel_app/bootstrap/app.php` tương ứng.

## 2. Tạo và import database

Tạo **database mới, trống**, tạo user và cấp quyền cho user trên database đó. Trong phpMyAdmin, chọn đúng database rồi Import `thabero.sql`, chọn UTF-8. File không tạo tên database cố định, không xóa bảng cũ và không có dữ liệu ảnh nhị phân.

Các bảng được tạo: `pages`, `products`, `collections`, `collection_product`, `product_variants`, `media`.

Nếu có terminal, có thể dùng:

```sh
mysql --default-character-set=utf8mb4 -u DB_USER -p DB_NAME < /duong-dan/thabero.sql
```

Hoặc sau khi cấu hình `.env`, chạy `php artisan catalog:import` trong `laravel_app` để nhập từ `database/seed-data/catalog.json`. **Chỉ chọn một cách nhập.** Lệnh này từ chối chạy khi bảng catalog đã tồn tại. Không cần `migrate` hoặc `db:seed` cho bản này.

## 3. Sửa laravel_app/.env

File `.env` trong gói đã có `APP_KEY` ngẫu nhiên riêng cho bản đóng gói. Giữ nguyên khóa này và sửa:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ten-mien-cua-ban.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=ten_database_tren_host
DB_USERNAME=ten_user_database
DB_PASSWORD="mat_khau_database"
```

Dùng thông số database do host cung cấp; một số host yêu cầu `127.0.0.1` hoặc hostname khác thay cho `localhost`. Mật khẩu có dấu `#` hoặc khoảng trắng phải nằm trong dấu nháy.

Mặc định session/cache dùng file và queue dùng `sync`, không cần Redis, worker hay cron. `SESSION_SECURE_COOKIE=true` dành cho HTTPS; khi thử bằng HTTP nội bộ, đặt `false`.

Nếu có terminal, sau khi sửa `.env`:

```sh
cd /home/ten_tai_khoan/laravel_app
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Gói bàn giao không chứa config/route cache gắn với máy phát triển, nên có thể chạy ngay sau khi sửa `.env` dù host không có terminal.

## 4. Cấu hình PHP và quyền ghi

- Chọn PHP 8.2 trở lên, bật PDO MySQL, mbstring, OpenSSL, ctype, curl, DOM/XML, fileinfo, filter, hash, PCRE, session và tokenizer.
- Apache/LiteSpeed cần bật rewrite và cho phép `.htaccess`. Nginx cần cấu hình `try_files $uri $uri/ /index.php?$query_string;` với Document Root là `public_html`.
- Cho tiến trình PHP quyền ghi vào `laravel_app/storage` và `laravel_app/bootstrap/cache`. Thông thường thư mục dùng 755/775 tùy cơ chế user/group của host; không đặt 777 hàng loạt.
- Không cần `storage:link`: ảnh nằm trực tiếp trong `public_html/assets` và `public_html/assets/images`.

## 5. Cách lưu ảnh và dữ liệu

Ví dụ database lưu `image_path=/assets/images/IMG-6941_720x.png`, còn file thật nằm ở `public_html/assets/images/IMG-6941_720x.png`. Không có BLOB hoặc base64 trong các cột ảnh. CSS đã tách các ảnh nhúng thành file riêng.

`pages.content_html` giữ giao diện HTML đã chuyển đổi; `products` chứa thông tin sản phẩm và đường dẫn ảnh; `product_variants` lưu các biến thể có trong bản nguồn. Khi thay ảnh chỉ cần tải file mới lên và cập nhật đường dẫn hoặc thay đúng file tương ứng.

## 6. Phạm vi dữ liệu và chức năng

Nguồn ban đầu là bản HTML lưu từ Shopify, không phải mã nguồn hay database Shopify. Gói chứa 53 trang lưu sẵn, 377 sản phẩm và 42 danh mục. Chỉ 4 sản phẩm có trang chi tiết đầy đủ; các sản phẩm còn lại có trang hiển thị từ thông tin trên thẻ danh mục. Giá, tồn kho và nội dung là dữ liệu tại thời điểm lưu.

Tìm kiếm dùng database mới và có phân trang. Giao diện các trang lưu sẵn được giữ lại; phân trang, sắp xếp và lọc của danh mục Shopify cũ chỉ có dữ liệu đã lưu, không truy cập kho sản phẩm gốc. Các trang chưa có nguồn sẽ trả HTTP 404.

Thanh toán, giỏ hàng, đăng nhập, đăng ký, tích điểm, newsletter và gửi biểu mẫu Shopify chưa có backend tương ứng. Các nút gửi/đặt hàng được chặn hoặc chuyển sang trang liên hệ để tránh báo thành công giả. Muốn bán hàng trực tiếp cần tích hợp các chức năng đó riêng. Video YouTube và các liên kết ra ngoài vẫn cần internet.

Có một ảnh bài viết gốc trả 404 (`chaturanga-h.jpg`), được thay bằng ảnh báo chưa có; danh sách nằm trong `laravel_app/database/conversion-report.json`.

## 7. Kiểm tra sau khi tải lên

Mở `/`, `/collections/sale`, `/search?q=WHOO`, `/pages/contact-us` và một trang sản phẩm. Nếu lỗi 500, xem `laravel_app/storage/logs/laravel.log`; thường cần kiểm tra `.env`, quyền ghi, phiên bản PHP hoặc việc import SQL. Nếu chỉ trang chủ chạy còn URL khác lỗi 404, kiểm tra rewrite và file `.htaccess`.

Giữ bản sao SQL ngoài thư mục public để phục hồi. Mã nguồn HTML ban đầu trên máy vẫn được giữ nguyên.
