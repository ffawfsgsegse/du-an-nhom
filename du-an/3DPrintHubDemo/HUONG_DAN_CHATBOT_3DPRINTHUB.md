# HƯỚNG DẪN CHATBOT RIÊNG CHO 3DPRINTHUB

## 1. Mục tiêu

Chatbot chỉ hỗ trợ các chủ đề: in 3D, mô hình 3D, máy in, filament PLA/PETG/ABS/TPU, resin, STL/OBJ, slicer, lỗi in và **sản phẩm đang bán thật trong dự án**. Không cần đăng nhập để hỏi. Không tự đặt đơn hay thay đổi dữ liệu.

Hai loại câu hỏi:

- **Sản phẩm tại website:** tra MySQL rồi hiển thị tên, giá, vật liệu, tình trạng còn hàng, tên gian hàng, kích thước và nút bấm xem chi tiết.
- **Kiến thức in 3D:** gọi AI qua API (khi đã cấu hình) hoặc dùng FAQ cơ bản (không cần API key).

Các câu ngoài chủ đề bị chặn tại PHP bằng luật phạm vi, và AI được cấu hình thêm luật giới hạn. Đây là lớp lọc cho bản demo, không phải bộ phân loại ngôn ngữ có độ chính xác tuyệt đối.

## 2. Tệp đã tạo

| File | Vai trò |
| --- | --- |
| `chatbot.php` | Nhận câu hỏi JSON qua POST, kiểm tra CSRF, giới hạn lượt gửi, trả lời JSON |
| `app/chatbot/engine.php` | Phân loại câu hỏi, truy vấn sản phẩm MySQL, kiến thức FAQ và gọi AI |
| `app/chatbot/config.example.php` | File mẫu để cấu hình khóa API |
| `app/chatbot/config.local.php` | **Tự tạo trên máy**, chứa API key; **không được push lên GitHub** |
| `views/partials/chatbot.php` | Hộp thoại chat ở trang khách hàng |
| `assets/css/chatbot.css` | Thiết kế cửa sổ chat phong cách xanh ngọc |
| `assets/js/chatbot.js` | Mở/đóng chat, gửi request, hiển thị tin nhắn và sản phẩm |
| `views/layouts/footer.php` | Đã thêm lệnh hiển thị widget và nạp JavaScript |
| `assets/style.css` | Đã thêm import CSS chatbot |
| `.gitignore` | Bỏ qua file chứa API key của chatbot |

## 3. Cài vào Laragon

1. Backup thư mục hiện tại ở `D:\laragon\www\3DPrintHubDemo` và backup database đang dùng.
2. Giải nén ZIP bản PATCH. Sao chép **nội dung bên trong thư mục `3DPrintHubDemo`** của bản vá vào `D:\laragon\www\3DPrintHubDemo`, chọn **Replace** nếu trùng tên.
3. **Giữ nguyên** `config.php` kết nối MySQL hiện tại; bản PATCH không có file này và không yêu cầu import SQL.
4. Laragon > Start All.
5. Mở `http://localhost/3DPrintHubDemo/index.php` và nhấn nút **Chat tư vấn 3D** ở góc dưới bên phải.

Trang `admin.php` không bị đổi và không có chatbot, vì widget chỉ được nhúng vào layout cửa hàng.

## 4. Thiết lập AI thông minh (chỉ dùng Google Gemini)

Ở chế độ mặc định (chưa có khóa API), chatbot vẫn tra cứu trực tiếp MySQL (sản phẩm theo khoảng giá, danh mục, gian hàng đã duyệt, vật liệu/đơn giá cm³, ước tính chi phí vật liệu theo thể tích) và trả lời FAQ kỹ thuật in 3D. Để bật AI trả lời linh hoạt nhiều lượt (dùng chung nền tảng model Gemini của Antigravity):

1. Tạo `GEMINI_API_KEY` tại **Google AI Studio** (`https://aistudio.google.com/apikey`).
2. Trong `app/chatbot/`, **copy** `config.example.php` thành `config.local.php`.
3. Mở `config.local.php`, điền khóa API của **bạn**:

```php
<?php
return [
    'gemini_api_key' => 'DAN_GEMINI_API_KEY_CUA_BAN_VAO_DAY',
    'gemini_model' => 'gemini-3.8-flash',
];
```

4. Đảm bảo extension `curl` của PHP được bật trên Laragon. Kiểm tra nhanh bằng lệnh `php test_gemini.php`. Nếu API trả lỗi hoặc hết hạn mức, chatbot tự chuyển sang trả lời nội bộ từ MySQL/FAQ để không làm gián đoạn website.

**BẢO MẬT:** `config.local.php` đã được `.gitignore` loại trừ. Đối với môi trường production, ưu tiên biến môi trường `GEMINI_API_KEY` bên ngoài web root. Không lưu khóa API trong JavaScript, HTML, repo Git hoặc ảnh chụp màn hình.

## 5. Cách chatbot tìm thông tin hàng hóa (LOGIC)

Luồng: Người dùng nhập câu hỏi → `assets/js/chatbot.js` POST JSON kèm CSRF → `chatbot.php` kiểm tra → `engine.php` phân loại → nếu cần tra hàng thì SELECT từ MySQL → trả JSON → JS hiển thị sản phẩm.

Truy vấn sử dụng `products` kết hợp `categories`, `materials`, `vendors`, `users`. Chỉ lấy những sản phẩm:

```sql
p.status = 'active'
AND p.deleted_at IS NULL
AND v.status = 'approved'
AND u.status = 1
AND c.status = 1
```

MySQL dùng PDO `prepare` và tham số `?` để tránh SQL injection. Chức năng hỗ trợ tìm theo tên sản phẩm, danh mục, vật liệu và tên gian hàng; lọc khoảng giá tối đa khi người dùng hỏi như “dưới 200k”; sắp giá tăng/giảm khi hỏi rẻ/đắt nhất.

Các dữ liệu **không có trong database** (ví dụ: thời gian giao hàng chính xác, khuyến mãi chưa công bố) sẽ không được tự bịa ra. Hiện bảng `products` trong dự án không có cột `description`, nên chatbot chỉ giải thích được các trường có sẵn như tên, vật liệu, kích thước, giá và kho. Nếu muốn mô tả chi tiết, bạn cần nâng cấp bảng và form sản phẩm sau.

## 6. Cách AI trả lời kỹ thuật

Với câu hỏi về PLA, PETG, Resin, slicer, STL, chất lượng in..., phần `chat_ai_answer()` gửi câu hỏi đến Responses API qua cURL. `instructions` giới hạn kiến thức trong lĩnh vực 3D. Dữ liệu `store:false` được gửi khi gọi API.

Nếu chưa có API hoặc API không hoạt động, hàm `chat_faq_reply()` sẽ trả câu trả lời có sẵn theo từ khóa. Các chủ đề ngoài phạm vi sẽ nhận lời nhắc hỏi về in 3D.

Không cho AI tự tạo giá/sản phẩm: với yêu cầu mua hàng, **PHP đọc dữ liệu trực tiếp từ MySQL** và định dạng câu trả lời, không dựa vào trí nhớ AI.

## 7. Thử nghiệm trên website

| Câu hỏi | Mong đợi |
| --- | --- |
| `PLA và PETG khác nhau thế nào?` | Giải thích về vật liệu |
| `File STL dùng để làm gì?` | Hướng dẫn định dạng STL |
| `Shop có những sản phẩm nào?` | Hiển thị tối đa 5 sản phẩm đang mở bán |
| `Có mô hình robot nào dưới 200.000đ không?` | Tra MySQL và lọc giá nếu có hàng phù hợp |
| `Sản phẩm rẻ nhất là gì?` | Gợi ý sản phẩm có giá thấp nhất trong catalog |
| `Hôm nay thời tiết ra sao?` | Từ chối vì ngoài lĩnh vực |
| Vào trang chi tiết, hỏi `Sản phẩm này còn hàng không?` | Đọc `stock` của sản phẩm đang xem |

Nếu kết quả tìm hàng không đúng như kỳ vọng, kiểm tra tên thực tế trong DB. Nếu dùng Laragon có schema khác bản ZIP, kiểm tra các tên cột tại `engine.php` và điều chỉnh phù hợp.

## 8. Chỉnh sửa dễ dàng

- Màu sắc/góc/kích thước hộp chat: `assets/css/chatbot.css`.
- Nút gợi ý nhanh: `views/partials/chatbot.php`.
- FAQ kiến thức: hàm `chat_faq_reply()` trong `app/chatbot/engine.php`.
- Lọc danh sách sản phẩm: hàm `chat_search_products()`.
- Luật phạm vi và kết nối AI: `chat_is_3d_topic()`, `chat_ai_answer()`.
- Giới hạn 12 tin/phút/session: `chatbot.php` (đổi sau khi cân nhắc phòng chống lạm dụng).

## 9. GitHub — tránh đưa khóa API vào commit

Trong Terminal VS Code, đứng tại thư mục repo Git nhóm đang ở nhánh `Chi-Bao`:

```powershell
git status
git check-ignore 3DPrintHubDemo/app/chatbot/config.local.php
git add 3DPrintHubDemo
# Kiểm tra lại các file được staging, không để lộ config.php / config.local.php:
git diff --cached --name-only
git commit -m "Them chatbot tu van in 3D va san pham"
git push origin Chi-Bao
```

Nếu `config.php` đã được Git theo dõi, cần đảm bảo **không stage thay đổi bí mật**. `git check-ignore` chỉ kiểm tra file tồn tại trong repo tương ứng.

## 10. Giới hạn của bản demo

- Phân loại bằng quy tắc/từ khóa không thể hiểu mọi cách diễn đạt; nên kiểm thử kỹ với nhiều câu hỏi thật.
- Giới hạn spam hiện dựa vào **PHP session**, phù hợp demo. Production cần rate limit theo IP/user, captcha tùy tình huống, giám sát chi phí API và log lỗi không chứa thông tin nhạy cảm.
- Chưa hỗ trợ upload STL, báo giá theo thể tích, kiểm tra đơn hàng cá nhân hoặc thao tác đặt hàng. Các tính năng này cần thiết kế API quyền truy cập riêng.
- Chưa kiểm thử trực tiếp với MySQL/Laragon trên máy của bạn; đã kiểm tra cú pháp PHP/JS và logic phân loại bằng test cục bộ.
