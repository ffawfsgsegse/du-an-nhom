# Quản trị 3DPrintHub

Bảng quản trị độc lập cho sàn in 3D. Giao diện và dữ liệu mẫu dùng tiếng Việt, với định dạng ngày giờ và số tiền theo chuẩn Việt Nam. Đơn vị tiền tệ là VND. Dự án dùng React, Vite, TypeScript strict, Tailwind CSS, React Router DOM, Lucide, Recharts, Zustand và Axios.

## Chạy trên máy

Yêu cầu Node.js 20.19+ hoặc 22.12+.

```sh
npm ci
npm run dev
```

Mở địa chỉ Vite in ra. Tuyến đường dẫn gốc chuyển đến `/dashboard`.

```sh
npm run typecheck
npm run build
npm run preview
```

Bản biên dịch nằm trong `dist/`. Khi triển khai, cấu hình máy chủ để các route SPA chưa khớp tệp tĩnh trả về `index.html`. `public/_redirects` cung cấp quy tắc phục vụ trang chính cho máy chủ hỗ trợ cú pháp này.

## Dữ liệu và hành vi

- `src/data/mock.ts` tạo dữ liệu mẫu, bao gồm lịch sử đơn và lượt truy cập mô phỏng. Doanh thu và tổng chi tiêu tính từ đơn hoàn tất. Tỷ lệ chuyển đổi là số đơn hoàn tất chia cho lượt truy cập mẫu trong kỳ.
- `src/store/useAdmin.ts` lưu thay đổi sản phẩm, danh mục, đơn hàng, tin nhắn và cài đặt vào localStorage trên trình duyệt. Khi cập nhật từ bản tiếng Anh, các giá trị mẫu gốc được chuyển sang tiếng Việt. Xóa khóa `3dprinthub-admin-v1` để khôi phục dữ liệu mẫu.
- Xóa sản phẩm giữ nguyên chi tiết trong đơn hàng lịch sử. Danh mục đang có sản phẩm cần được dọn trước khi xóa. Tệp CSV đơn hàng chứa mọi đơn khớp bộ lọc đang dùng.
- Tin nhắn và tùy chọn bảo mật là mô phỏng cục bộ. Biểu mẫu mật khẩu chỉ lưu thời điểm đổi mẫu.
- `src/lib/api.ts` cung cấp máy khách Axios. Dùng `VITE_API_BASE_URL` trong `.env` khi tích hợp API và thay các hành động của store bằng lời gọi REST. Dữ liệu mẫu tiếp tục hoạt động khi chạy project hiện tại.

## Cấu trúc

`src/components/` gồm bố cục và các thành phần tái sử dụng. `src/pages/` chứa tám tuyến đường dẫn. `src/lib/` chứa tính chỉ số, định dạng, xuất CSV và máy khách Axios. `src/hooks/` chứa logic phân trang. `src/types/` định nghĩa kiểu dữ liệu. Ảnh minh họa sản phẩm được tạo riêng cho dữ liệu mẫu.
