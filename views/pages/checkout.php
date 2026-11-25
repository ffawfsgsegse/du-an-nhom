<?php defined('APP_BOOTSTRAPPED')||exit;if(empty($_SESSION['cart']))go('cart');$u=need_login();?>
<section class="container section page-top"><div class="eyebrow">CHECKOUT</div><h1 class="page-title">Xác nhận <em>đơn hàng</em></h1><div class="checkout-grid"><div class="panel"><h2>Thông tin nhận hàng</h2>
<form method="post" action="<?=h(url('checkout'))?>" class="stack"><?php csrf_field();?><input type="hidden" name="action" value="place_order"><label>Họ tên người nhận<input name="receiver_name" required maxlength="100" value="<?=h($_POST['receiver_name']??$u['full_name'])?>"></label><label>Số điện thoại<input name="receiver_phone" required maxlength="20" placeholder="0988 123 456"></label><label>Địa chỉ giao hàng<textarea name="address" required minlength="10" maxlength="255" rows="3" placeholder="Số nhà, đường, phường, quận/huyện, tỉnh/thành phố"></textarea></label>
<div class="eyebrow">PHƯƠNG THỨC THANH TOÁN</div><label class="payment-option"><input type="radio" name="payment_option" value="cod" checked> <span>🚚 COD · Thanh toán khi nhận hàng</span></label><label class="payment-option"><input type="radio" name="payment_option" value="demo_bank"> <span>▦ QR ngân hàng DEMO · Chỉ mô phỏng</span></label><label class="payment-option"><input type="radio" name="payment_option" value="demo_momo"> <span>◉ MoMo DEMO · Chỉ mô phỏng</span></label>
<div class="purchase-policy">
 <div class="eyebrow">ĐIỀU KHOẢN MUA HÀNG</div>
 <p>Bằng việc đặt hàng, tôi xác nhận đã đọc và đồng ý với <a href="<?=h(url('policy'))?>" target="_blank" rel="noopener">Điều khoản &amp; Chính sách</a> của 3DPrintHub.</p>
 <ul>
  <li>Thông tin nhận hàng và sản phẩm đã được kiểm tra chính xác.</li>
  <li>Đơn hoàn tất mới được ghi nhận doanh thu cho chủ shop.</li>
  <li>Chỉ hủy được đơn đang chờ xác nhận; COD và QR trong bản demo không phải giao dịch thật.</li>
 </ul>
 <label class="payment-option policy-agreement"><input type="checkbox" name="agree_purchase_terms" value="1" required><span>Tôi đồng ý các điều khoản mua bán trên 3DPrintHub.</span></label>
</div>
<button class="btn btn-primary btn-lg">XÁC NHẬN ĐẶT HÀNG →</button></form></div>
<div class="panel"><h2>Quy trình đơn hàng</h2><div class="flow-tip">① Kiểm tra tồn kho theo dữ liệu MySQL.</div><div class="flow-tip">② Tách đơn theo từng gian hàng.</div><div class="flow-tip">③ Giảm tồn kho và lưu order_items.</div><div class="flow-tip">④ Shop xử lý in và giao hàng.</div><p class="notice notice-info">QR DEMO không thực hiện chuyển tiền. Không sử dụng để thu tiền thật.</p></div></div></section>
