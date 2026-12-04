<<<<<<< HEAD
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
=======
<?php
declare(strict_types=1);

defined('APP_BOOTSTRAPPED') || exit;

$user = need_login();
$savedAddresses = function_exists('user_addresses') ? user_addresses((int)$user['id']) : [];
$defaultAddr = $savedAddresses[0] ?? null;
$quote = $_SESSION['checkout_quote'] ?? null;
if (!$quote || $quote['user_id'] !== (int)$user['id'] || time() - $quote['created_at'] > 600) {
    $quote = null;
}
$receiverName = is_string($_POST['receiver_name'] ?? null) ? trim($_POST['receiver_name']) : ($quote['name'] ?? ($defaultAddr['receiver_name'] ?? $user['full_name']));
$receiverPhone = is_string($_POST['receiver_phone'] ?? null) ? trim($_POST['receiver_phone']) : ($quote['phone'] ?? ($defaultAddr['receiver_phone'] ?? ($user['phone'] ?? '')));
$address = is_string($_POST['address'] ?? null) ? trim($_POST['address']) : ($quote['address'] ?? ($defaultAddr['address'] ?? ''));
$method = ($_POST['payment_option'] ?? ($quote['method'] ?? 'cod')) === 'wallet' ? 'wallet' : 'cod';
if ($quote && ($address !== $quote['address'] || $method !== $quote['method'])) {
    $quote = null;
}
?>

<section class="container section page-top">
    <h1 class="page-title">Thanh toán</h1>
    <?php if (empty($_SESSION['cart'])): ?>
        <p class="notice notice-info">Giỏ hàng đang trống.</p>
        <a class="btn btn-primary" href="<?= h(url('catalog')) ?>">Xem sản phẩm</a>
    <?php else: ?>
        <div class="checkout-grid">
            <div class="panel">
                <h2>Thông tin giao hàng</h2>
                <?php if ($savedAddresses): ?>
                    <div class="sf-saved-addrs" aria-label="Chọn nhanh địa chỉ đã lưu">
                        <?php foreach ($savedAddresses as $sa): ?>
                            <button type="button" class="sf-addr-chip"
                                data-addr-name="<?= h($sa['receiver_name']) ?>"
                                data-addr-phone="<?= h($sa['receiver_phone']) ?>"
                                data-addr-text="<?= h($sa['address']) ?>">
                                <strong><?= h($sa['label']) ?></strong> · <?= h($sa['receiver_name']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <form method="post" action="<?= h(url('checkout')) ?>" class="stack" data-checkout-form>
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="place_order">
                    <label>
                        Người nhận
                        <input name="receiver_name" autocomplete="name" required maxlength="100" value="<?= h($receiverName) ?>">
                    </label>
                    <label>
                        Số điện thoại
                        <input type="tel" name="receiver_phone" autocomplete="tel" required maxlength="20" value="<?= h($receiverPhone) ?>">
                    </label>
                    <label>
                        Địa chỉ nhận hàng
                        <textarea name="address" autocomplete="street-address" required minlength="10" maxlength="255" rows="3" placeholder="Số nhà, đường, phường/xã, tỉnh/thành"><?= h($address) ?></textarea>
                    </label>
                    <label class="sf-check">
                        <input type="checkbox" name="save_address" value="1">
                        <span>Lưu địa chỉ này vào sổ địa chỉ tài khoản</span>
                    </label>

                    <fieldset>
                        <legend>Phương thức thanh toán</legend>
                        <label class="payment-option">
                            <input type="radio" name="payment_option" value="cod" <?= $method === 'cod' ? 'checked' : '' ?>>
                            <span>COD · Thanh toán khi nhận hàng</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_option" value="wallet" <?= $method === 'wallet' ? 'checked' : '' ?>>
                            <span>Ví 3DPrintHub</span>
                        </label>
                        <a href="<?= h(url('topup')) ?>">Nạp tiền vào ví</a>
                    </fieldset>

                    <button type="submit" name="checkout_step" value="quote" class="btn <?= $quote ? 'btn-outline' : 'btn-primary' ?>">
                        <?= $quote ? 'Tính lại phí giao hàng' : 'Tính phí giao hàng' ?>
                    </button>
                    <?php if ($quote): ?>
                        <input type="hidden" name="quote_id" value="<?= h($quote['id']) ?>">
                        <button type="submit" name="checkout_step" value="confirm" class="btn btn-primary btn-lg">
                            Xác nhận đặt hàng · <?= h(money($quote['total'])) ?>
                        </button>
                    <?php endif; ?>
                </form>
            </div>

            <div class="panel">
                <h2>Chi tiết đơn hàng</h2>
                <?php if (!$quote): ?>
                    <p>Nhập địa chỉ và chọn phương thức thanh toán để xem cước Viettel Post.</p>
                    <a href="<?= h(url('cart')) ?>">Về giỏ hàng</a>
                <?php else: ?>
                    <div class="stack">
                        <?php foreach ($quote['groups'] as $vendor => $group): $rate = $quote['rates'][$vendor]; ?>
                            <div>
                                <h3><?= h($group['shop_name']) ?></h3>
                                <ul>
                                    <?php foreach ($group['items'] as $item): ?>
                                        <li><?= h($item['name']) ?> × <?= h($item['quantity']) ?>
                                            · <?= h(money($item['price'] * $item['quantity'])) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <p>Tiền hàng <strong><?= h(money($group['subtotal'])) ?></strong></p>
                                <p>Phí Viettel Post <strong><?= h(money($rate['fee'])) ?></strong>
                                    · <?= h($rate['service_name']) ?></p>
                            </div>
                        <?php endforeach; ?>
                        <p><strong><?= $method === 'cod' ? 'Tổng thu khi giao' : 'Tổng trừ ví' ?></strong>
                            <strong><?= h(money($quote['total'])) ?></strong></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
>>>>>>> origin/Chi-Bao
