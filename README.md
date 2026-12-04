<<<<<<< HEAD
<<<<<<< HEAD
# 3DPrintHub Marketplace — PHP / MySQL / Laragon

Demo marketplace nhiều gian hàng, gồm Client, Vendor, Admin. Có phân quyền, đăng sản phẩm, duyệt shop, duyệt sản phẩm, giỏ hàng, COD, thanh toán MoMo/QR mô phỏng, quản lý đơn và biểu đồ doanh thu.

**Đọc hướng dẫn:** [`README_HUONG_DAN.md`](README_HUONG_DAN.md)

**Chạy nhanh:** đặt thư mục trong `D:\laragon\www\3DPrintHubDemo`, bật Laragon, import `database/3DPrintHub_DATABASE_ALL_IN_ONE.sql` khi cài mới, truy cập `http://localhost/3DPrintHubDemo/`.

**Cảnh báo:** Chỉ là demo đồ án; không nhận tiền thật.
=======
# du-an-nhom
Dự án bài tập nhóm môn Web
>>>>>>> origin/den
=======
# 3DPrintHub Marketplace — PHP / MySQL / Laragon

Sàn sản phẩm in 3D gồm khách hàng, người bán và quản trị viên. Khu quản trị dùng React tiếng Việt tại `admin.php`.

## Chạy trên Laragon

1. Giải nén thư mục `3DPrintHubDemo` vào thư mục `www` của Laragon và bật PHP/MySQL.
2. Khi cập nhật, dùng thư mục dự án mới để loại bỏ các tệp giao diện cũ. Chép lại cấu hình kết nối MySQL và dữ liệu trong thư mục `uploads/` của máy bạn nếu có.
3. Dùng cơ sở dữ liệu hiện có nếu đã cài dự án. Với cơ sở dữ liệu mới, nhập các tệp trong `database/` theo thứ tự:
   - `3DPrintHub_DATABASE_ALL_IN_ONE.sql`
   - `viettelpost_shipping.sql`
   - `vendor_payouts.sql`
   - `wallet_withdrawals.sql`
4. Truy cập `http://localhost/3DPrintHubDemo/`, đăng nhập bằng tài khoản quản trị và mở `admin.php`.

Chọn **Thử dữ liệu mẫu** để mở bản React mô phỏng. Bảng điều khiển chính đọc MySQL qua `api/admin.php`. Đơn hàng có chi tiết và CSV, trạng thái giao hàng tiếp tục được xử lý từ kênh người bán. Các thao tác đối soát ghi nhận giao dịch đã thực hiện, không tự chuyển tiền.

SePay và Viettel Post đọc khóa tích hợp từ biến môi trường PHP. Dùng `app/chatbot/config.example.php` để tạo cấu hình chatbot cục bộ nếu cần. Hướng dẫn tài khoản, phân quyền và vai trò có trong `README_HUONG_DAN.md`.

## Biên dịch lại giao diện React

Bản dựng đã nằm trong `assets/admin-react/`. Khi sửa giao diện, vào thư mục `react-admin` và chạy:

```sh
npm ci
npm run build:php
```

PHP vẫn xử lý xác thực, dữ liệu và nghiệp vụ bởi các tệp trong `app/`. Các bộ kiểm thử cũ dựa trên HTML admin PHP nên cần điều chỉnh để kiểm thử API và giao diện React.
>>>>>>> origin/Chi-Bao
