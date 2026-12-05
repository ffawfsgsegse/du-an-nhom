<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

$u = need_login();
$oid = max(0, (int)($_GET['id'] ?? 0));
$o = customer_order_detail($oid, (int)$u['id']);
if (!$o) {
    http_response_code(404);
}
$items = $o ? order_items((int)$o['id']) : [];
$dispute = $o ? order_dispute((int)$o['id']) : null;
$pay = ($o && $o['payment_method'] === 'banking') ? dbone('SELECT status FROM order_payments WHERE order_id=?', [$o['id']]) : null;
$demo = ($o && $o['payment_method'] === 'banking') ? dbone('SELECT * FROM demo_payments WHERE order_id=?', [$o['id']]) : null;
$steps = ['pending' => 'Chờ xác nhận', 'printing' => 'Đang sản xuất', 'shipping' => 'Đang giao hàng', 'completed' => 'Hoàn tất'];
$stepOrder = array_keys($steps);
$curIdx = $o ? array_search($o['order_status'], $stepOrder, true) : false;
$subtotal = 0;
foreach ($items as $it) {
    $subtotal += (float)$it['unit_price'] * (int)$it['quantity'];
}
$shipFee = (float)($o['shipping_fee'] ?? 0);
?>
<section class="container section page-top">
  <a class="back" href="<?= h(url('my_orders')) ?>">← Quay lại Lịch sử đơn hàng</a>
  <?php if (!$o): ?>
    <div class="panel empty-state sf-mt"><h2>Không tìm thấy đơn hàng thuộc tài khoản của bạn.</h2></div>
  <?php else: ?>
    <div class="panel sf-mt">
      <div class="order-head">
        <div>
          <div class="eyebrow">CHI TIẾT ĐƠN HÀNG</div>
          <h1><?= h($o['order_code']) ?></h1>
          <small>Ngày đặt: <?= h($o['created_at']) ?> · Xưởng: <a href="<?= h(url('shop', ['id' => $o['vendor_id']])) ?>"><?= h($o['shop_name']) ?></a></small>
        </div>
        <span class="status-pill"><?= h(order_status_label((string)$o['order_status'])) ?></span>
      </div>

      <?php if ($o['order_status'] === 'cancelled'): ?>
        <p class="notice notice-error sf-mt">Đơn hàng này đã bị hủy.</p>
      <?php else: ?>
        <ol class="sf-stepper" aria-label="Tiến trình đơn hàng">
          <?php $i = 0; foreach ($steps as $k => $lbl): $done = $curIdx !== false && $i <= $curIdx; ?>
            <li class="<?= $done ? 'is-done' : '' ?>"><span><?= $i + 1 ?></span><b><?= h($lbl) ?></b></li>
          <?php $i++; endforeach; ?>
        </ol>
      <?php endif; ?>

      <div class="sf-two-col sf-mt">
        <div class="sf-card">
          <h3>Thông tin nhận hàng & Vận chuyển</h3>
          <p><strong><?= h($o['receiver_name']) ?></strong> · <?= h($o['receiver_phone']) ?></p>
          <p class="muted"><?= h($o['shipping_address']) ?></p>
          <p class="muted">Dịch vụ: <?= h($o['shipping_service_code'] ?: 'Tiêu chuẩn / Xưởng giao') ?></p>
          <?php if (!empty($o['tracking_code'])): ?>
            <p>Mã vận đơn: <strong class="sf-accent"><?= h($o['tracking_code']) ?></strong></p>
          <?php endif; ?>
        </div>

        <div class="sf-card">
          <h3>Thanh toán</h3>
          <p>Phương thức: <strong><?= h(['cod' => 'COD · Thanh toán khi nhận hàng', 'wallet' => 'Ví 3DPrintHub', 'banking' => 'MoMo / QR DEMO'][$o['payment_method']] ?? $o['payment_method']) ?></strong></p>
          <p>Tiền hàng: <?= h(money($subtotal)) ?></p>
          <p>Phí vận chuyển: <?= h(money($shipFee)) ?></p>
          <p>Tổng cộng: <strong class="sf-accent"><?= h(money($o['total_amount'])) ?></strong></p>
          <?php if ($o['payment_method'] === 'banking'): ?>
            <?php if ($pay && $pay['status'] === 'confirmed'): ?>
              <span class="status-good">✓ Đã thanh toán DEMO</span>
            <?php elseif ($demo && strtotime($demo['expires_at']) >= time() && $o['order_status'] !== 'cancelled'): ?>
              <a class="btn btn-primary btn-sm" href="<?= h(url('demo_payment', ['id' => $o['id']])) ?>">Xem mã QR thanh toán →</a>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="order-items">
        <?php foreach ($items as $item): ?>
          <div>
            <span>
              <?php if (!empty($item['product_id'])): ?>
                <a href="<?= h(url('product', ['id' => $item['product_id']])) ?>"><?= h($item['product_name'] ?? 'Sản phẩm') ?></a>
              <?php else: ?>
                Đơn in 3D theo yêu cầu<?= !empty($item['custom_quote_id']) ? ' (Báo giá #' . (int)$item['custom_quote_id'] . ')' : '' ?>
              <?php endif; ?>
              · SL <?= (int)$item['quantity'] ?>
              <?php if ($o['order_status'] === 'completed' && !empty($item['product_id'])): ?>
                <a class="sf-inline-link" href="<?= h(url('product', ['id' => $item['product_id']])) ?>#reviews">★ Đánh giá</a>
              <?php endif; ?>
            </span>
            <strong><?= h(money((float)$item['unit_price'] * (int)$item['quantity'])) ?></strong>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="sf-actions">
        <?php if ($o['order_status'] === 'shipping'): ?>
          <form method="post" action="<?= h(url('order_detail', ['id' => $o['id']])) ?>" class="inline-form" data-confirm="Xác nhận bạn đã nhận đủ hàng và đúng chất lượng?">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="order_confirm_received">
            <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
            <button class="btn btn-primary">✓ Đã nhận được hàng</button>
          </form>
        <?php endif; ?>

        <?php if ($o['order_status'] === 'pending' && !($o['payment_method'] === 'banking' && $pay && $pay['status'] === 'confirmed')): ?>
          <form method="post" action="<?= h(url('my_orders')) ?>" class="inline-form" data-confirm="Hủy đơn và hoàn tồn kho / hoàn tiền ví (nếu có)?">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="cancel_order">
            <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
            <button class="btn btn-ghost">Hủy đơn</button>
          </form>
        <?php endif; ?>

        <?php if (in_array($u['role'], ['client', 'vendor'], true) && array_filter($items, static fn($i) => !empty($i['product_id']))): ?>
          <form method="post" action="<?= h(url('order_detail', ['id' => $o['id']])) ?>" class="inline-form">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="order_reorder">
            <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
            <button class="btn btn-outline">↻ Mua lại đơn này</button>
          </form>
        <?php endif; ?>

        <?php if ((int)$u['id'] !== (int)$o['vendor_user_id']): ?>
          <a class="btn btn-outline" href="<?= h(url('messages', ['vendor_id' => $o['vendor_id'], 'order_id' => $o['id']])) ?>">Nhắn tin với xưởng</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if (in_array($o['order_status'], ['shipping', 'completed'], true)): ?>
      <div class="panel sf-mt" id="dispute">
        <h2>Khiếu nại / Yêu cầu trả hàng & hoàn tiền</h2>
        <?php if ($dispute): ?>
          <div class="sf-card is-highlight">
            <div class="sf-card-head">
              <strong><?= h($dispute['reason']) ?></strong>
              <span class="status-pill"><?= h(dispute_status_label((string)$dispute['status'])) ?></span>
            </div>
            <p class="muted"><?= nl2br(h($dispute['details'])) ?></p>
            <?php if (!empty($dispute['resolution_note'])): ?>
              <p><strong>Phản hồi xử lý:</strong> <?= h($dispute['resolution_note']) ?></p>
            <?php endif; ?>
            <small class="muted">Gửi lúc <?= h($dispute['created_at']) ?></small>
          </div>
        <?php else: ?>
          <form method="post" action="<?= h(url('order_detail', ['id' => $o['id']])) ?>" class="stack">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="order_dispute_create">
            <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
            <label>Lý do khiếu nại
              <select name="reason" required>
                <option value="">-- Chọn lý do --</option>
                <option value="Sản phẩm bị gãy/hỏng trong quá trình vận chuyển">Sản phẩm bị gãy/hỏng trong quá trình vận chuyển</option>
                <option value="Sai vật liệu, màu sắc hoặc kích thước in 3D">Sai vật liệu, màu sắc hoặc kích thước in 3D</option>
                <option value="Giao thiếu sản phẩm hoặc chưa nhận được hàng">Giao thiếu sản phẩm hoặc chưa nhận được hàng</option>
                <option value="Chất lượng bề mặt lớp in không đạt yêu cầu">Chất lượng bề mặt lớp in không đạt yêu cầu</option>
              </select>
            </label>
            <label>Mô tả chi tiết tình trạng (tối thiểu 10 ký tự)
              <textarea name="details" required minlength="10" maxlength="2000" rows="3" placeholder="Nêu rõ vấn đề bạn gặp phải và phương án mong muốn (in lại / hoàn tiền)..."></textarea>
            </label>
            <button class="btn btn-outline">Gửi yêu cầu hỗ trợ / hoàn tiền</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>
