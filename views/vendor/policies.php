<?php
defined('APP_BOOTSTRAPPED') || exit;
$inVendorPortal = ($page ?? '') === 'vendor_policies';
?>
<section class="container section page-top seller-portal">
 <?php if ($inVendorPortal): ?><div class="dash-layout"><?php require __DIR__.'/../partials/side_nav.php'; ?><?php else: ?><div class="seller-policy-public"><?php endif; ?>
  <div class="dash-main">
   <div class="eyebrow"><?= $inVendorPortal ? 'CẨM NANG NGƯỜI BÁN' : 'THÔNG TIN NỀN TẢNG' ?></div>
   <h1 class="page-title">Điều khoản <em>&amp; chính sách</em></h1>
   <p class="muted">Các nguyên tắc dành cho gian hàng khi đăng bán, tiếp nhận đơn và hỗ trợ khách hàng trên 3DPrintHub.</p>

   <div class="seller-policy-notice" role="note">
    <strong>Lưu ý</strong>
    <p>Vui lòng đọc và thực hiện các hướng dẫn dưới đây trong suốt quá trình kinh doanh. Khi có tình huống chưa được đề cập, hãy liên hệ bộ phận hỗ trợ để được hướng dẫn.</p>
   </div>

   <div class="seller-policy-grid">
    <section class="panel seller-policy-card" id="seller-eligibility">
     <span class="seller-policy-number">01</span>
     <h2>Điều kiện tham gia</h2>
     <ul>
      <li>Cung cấp thông tin đăng ký gian hàng chính xác, đầy đủ và cập nhật khi có thay đổi.</li>
      <li>Chỉ sử dụng tài khoản, phương thức nhận thanh toán và thông tin liên hệ thuộc quyền sử dụng hợp pháp của bạn.</li>
      <li>Tuân thủ quy định pháp luật áp dụng và hướng dẫn vận hành của 3DPrintHub.</li>
     </ul>
    </section>

    <section class="panel seller-policy-card" id="seller-listings">
     <span class="seller-policy-number">02</span>
     <h2>Đăng sản phẩm &amp; nội dung</h2>
     <ul>
      <li>Đăng thông tin, hình ảnh và mô tả trung thực; nêu rõ vật liệu, kích thước, tình trạng và các giới hạn của sản phẩm.</li>
      <li>Chỉ đăng sản phẩm bạn có quyền sản xuất, phân phối hoặc cung cấp; không đăng hàng bị cấm, hàng giả hoặc nội dung vi phạm quyền của bên khác.</li>
      <li>Cập nhật giá và số lượng tồn kho kịp thời. Sản phẩm có thể cần được duyệt trước khi hiển thị hoặc mở bán.</li>
     </ul>
    </section>

    <section class="panel seller-policy-card" id="seller-orders">
     <span class="seller-policy-number">03</span>
     <h2>Tiếp nhận &amp; xử lý đơn hàng</h2>
     <ul>
      <li>Theo dõi đơn thường xuyên và chỉ chuyển trạng thái khi đã thực hiện đúng bước tương ứng: xác nhận, sản xuất, giao hàng và hoàn tất.</li>
      <li>Đóng gói phù hợp để hạn chế hư hỏng; cung cấp mã vận đơn khi có và giao đúng sản phẩm, số lượng, địa chỉ đã xác nhận.</li>
      <li>Với đơn thanh toán trực tuyến, chờ hệ thống xác nhận thanh toán trước khi tiếp tục xử lý. Với đơn COD, chỉ xác nhận hoàn tất sau khi giao hàng và thu tiền.</li>
      <li>Nếu không thể thực hiện đơn, chủ động thông báo cho khách và liên hệ hỗ trợ; không tự ý đánh dấu hoàn tất khi đơn chưa được giao.</li>
     </ul>
    </section>

    <section class="panel seller-policy-card" id="seller-customer-care">
     <span class="seller-policy-number">04</span>
     <h2>Giá bán, thanh toán &amp; hỗ trợ</h2>
     <ul>
      <li>Niêm yết giá rõ ràng, nhất quán với số tiền khách cần thanh toán; không yêu cầu khách thanh toán ngoài các phương thức được nền tảng hỗ trợ.</li>
      <li>Theo dõi doanh thu và yêu cầu rút tiền tại khu vực tài chính của người bán. Việc ghi nhận hoặc đối soát giao dịch không đồng nghĩa nền tảng đã chuyển tiền.</li>
      <li>Giao tiếp lịch sự, phản hồi yêu cầu liên quan đến sản phẩm và đơn hàng; không chia sẻ thông tin cá nhân của khách ngoài mục đích xử lý đơn.</li>
      <li>Phối hợp cung cấp thông tin khi có khiếu nại, tranh chấp hoặc yêu cầu xác minh giao dịch.</li>
     </ul>
    </section>

    <section class="panel seller-policy-card" id="seller-prohibited">
     <span class="seller-policy-number">05</span>
     <h2>Hành vi không được phép</h2>
     <ul>
      <li>Đăng thông tin sai lệch, thao túng đánh giá, tạo đơn hàng giả hoặc gây nhầm lẫn về nguồn gốc sản phẩm.</li>
      <li>Giao dịch ngoài nền tảng nhằm né tránh quy trình, phí hoặc biện pháp bảo vệ của 3DPrintHub.</li>
      <li>Sử dụng dữ liệu khách hàng cho quảng cáo không được đồng ý, tiết lộ dữ liệu trái phép hoặc quấy rối khách hàng.</li>
      <li>Can thiệp trái phép vào hệ thống hoặc tìm cách truy cập dữ liệu, tài khoản không thuộc quyền của mình.</li>
     </ul>
    </section>

    <section class="panel seller-policy-card" id="seller-enforcement">
     <span class="seller-policy-number">06</span>
     <h2>Khiếu nại &amp; xử lý vi phạm</h2>
     <ul>
      <li>Khi phát sinh vấn đề, người bán và khách hàng nên trao đổi qua kênh hỗ trợ phù hợp và cung cấp thông tin liên quan đến đơn hàng.</li>
      <li>3DPrintHub có thể rà soát nội dung hoặc hoạt động của gian hàng; tùy mức độ và quy định áp dụng, biện pháp xử lý có thể gồm yêu cầu bổ sung thông tin, ẩn sản phẩm hoặc hạn chế tài khoản.</li>
      <li>Người bán có thể liên hệ bộ phận hỗ trợ nếu cần giải thích hoặc đề nghị xem xét lại quyết định xử lý.</li>
     </ul>
    </section>
   </div>
   <p class="seller-policy-footnote">Các hướng dẫn này bổ sung cho quy định pháp luật và quy trình của nền tảng; nếu có khác biệt, quy định pháp luật hiện hành được ưu tiên áp dụng.</p>
  </div>
 </div>
</section>
