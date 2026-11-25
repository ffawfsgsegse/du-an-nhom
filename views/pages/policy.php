<?php defined('APP_BOOTSTRAPPED') || exit; ?>
<section class="container section page-top">
    <div class="dash-main" style="max-width:980px;margin:0 auto">
        <div class="eyebrow">LEGAL &amp; TRUST</div>
        <h1 class="page-title">Điều khoản <em>&amp; chính sách</em></h1>
        <p class="muted">Quy tắc sử dụng nền tảng 3DPrintHub áp dụng cho khách hàng, chủ shop và quản trị viên.</p>

        <div class="panel" style="padding:28px">
            <div class="eyebrow" style="margin:0 0 12px">1. ĐIỀU KHOẢN SỬ DỤNG</div>
            <ul class="policy-list">
                <li>Người dùng cung cấp thông tin chính xác và chịu trách nhiệm bảo mật tài khoản của mình.</li>
                <li>Nghiêm cấm sử dụng nền tảng cho sản phẩm, mẫu thiết kế hoặc hoạt động vi phạm pháp luật.</li>
                <li>Quản trị viên có quyền tạm khóa tài khoản, từ chối gian hàng hoặc gỡ sản phẩm vi phạm.</li>
                <li>Bản demo không đại diện cho hệ thống thương mại hoặc thanh toán thật đang vận hành.</li>
            </ul>

            <div class="eyebrow" style="margin:24px 0 12px">2. QUY ĐỊNH CHỦ SHOP</div>
            <ul class="policy-list">
                <li>Chủ shop chịu trách nhiệm mô tả đúng kích thước, vật liệu, chất lượng, giá và thời gian sản xuất.</li>
                <li>Tài khoản ngân hàng dùng để đối soát phải thuộc chủ gian hàng hoặc đơn vị hợp pháp được uỷ quyền.</li>
                <li>Chủ shop phải bảo vệ file CAD/3D, dữ liệu khách hàng và không lưu trữ hoặc phân phối trái phép.</li>
                <li>Mỗi đơn hoàn tất phải tạo đúng chứng từ đối soát và tuân thủ quy trình chuyển trạng thái trong hệ thống.</li>
            </ul>

            <div class="eyebrow" style="margin:24px 0 12px">3. ĐẶT HÀNG, THANH TOÁN &amp; ĐỐI SOÁT</div>
            <ul class="policy-list">
                <li>COD và QR/MoMo trong 3DPrintHub là mô phỏng; không phát sinh giao dịch tiền thật.</li>
                <li>Doanh thu được ghi nhận chỉ khi đơn hàng ở trạng thái <strong>Hoàn tất (completed)</strong>.</li>
                <li>Phí nền tảng tiêu chuẩn của gian hàng là <strong>5% giá trị đơn hàng</strong>.</li>
                <li>Số tiền thực nhận được tính bằng giá trị đơn hàng trừ phí nền tảng 5%.</li>
                <li>Khách hàng và chủ shop nên đối chiếu mã đơn, giá trị đơn và trạng thái trước khi xác nhận hoàn tất.</li>
            </ul>

            <div class="eyebrow" style="margin:24px 0 12px">4. HỦY ĐƠN &amp; HOÀN TRẢ</div>
            <ul class="policy-list">
                <li>Khách hàng chỉ có thể hủy đơn khi đơn đang ở trạng thái chờ xác nhận và chưa được chủ shop xử lý.</li>
                <li>Số lượng sản phẩm được hoàn kho tương ứng khi hủy đơn thành công.</li>
                <li>Đơn đã chuyển sang in, giao hàng hoặc hoàn tất không được hủy trực tiếp trên giao diện.</li>
            </ul>

            <div class="eyebrow" style="margin:24px 0 12px">5. BẢO MẬT &amp; QUYỀN RIÊNG TƯ</div>
            <ul class="policy-list">
                <li>Mật khẩu được mã hoá bằng cơ chế băm của PHP, không lưu dạng văn bản rõ.</li>
                <li>Dữ liệu chỉ được dùng cho mục đích vận hành marketplace demo và kiểm thử đồ án.</li>
                <li>Không tải lên thông tin thanh toán thật, mật khẩu ngân hàng hoặc dữ liệu nhạy cảm.</li>
            </ul>

            <div class="eyebrow" style="margin:24px 0 12px">6. GIỚI HẠN TRÁCH NHIỆM</div>
            <ul class="policy-list">
                <li>Hệ thống không kết nối ví điện tử, ngân hàng, bưu điện hoặc cổng thanh toán thật.</li>
                <li>Mục tiêu của dự án là minh hoạ quy trình thương mại điện tử nhiều gian hàng trên môi trường học tập.</li>
            </ul>

            <p class="shop-stat-note" style="margin-top:24px">Chính sách có hiệu lực với mọi tài khoản và giao dịch từ thời điểm người dùng đăng ký hoặc tiếp tục sử dụng nền tảng.</p>
        </div>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:18px">
            <a class="btn btn-primary" href="<?= h(url('catalog')) ?>">Khám phá sản phẩm</a>
            <a class="btn btn-outline" href="<?= h(url('register')) ?>">Tạo tài khoản</a>
        </div>
    </div>
</section>
