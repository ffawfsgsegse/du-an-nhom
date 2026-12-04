<?php
 defined('APP_BOOTSTRAPPED') || exit;
 $v = approved_vendor();
 $orders = vendor_orders((int)$v['id']);
 $nextMap = ['pending'=>'printing','printing'=>'shipping','shipping'=>'completed'];
 $pending = count(array_filter($orders,static fn(array $o): bool => $o['order_status']==='pending'));
 $production = count(array_filter($orders,static fn(array $o): bool => $o['order_status']==='printing'));
 $shipping = count(array_filter($orders,static fn(array $o): bool => $o['order_status']==='shipping'));
?>
<section class="container section page-top seller-portal"><div class="dash-layout">
 <?php require __DIR__.'/../partials/side_nav.php'; ?>
 <div class="dash-main">
  <div class="eyebrow">ĐƠN HÀNG GIAN HÀNG</div><h1 class="page-title">Quản lý <em>đơn hàng</em></h1><p class="muted">Xác nhận → Sản xuất → Giao hàng → Hoàn tất. Đơn COD chỉ hoàn tất sau khi xác nhận giao hàng và thu tiền.</p>
  <div class="seller-mini-metrics"><div><span>Tổng đơn</span><strong><?=count($orders)?></strong></div><div><span>Chờ xác nhận</span><strong><?=$pending?></strong></div><div><span>Đang sản xuất</span><strong><?=$production?></strong></div><div><span>Đang giao</span><strong><?=$shipping?></strong></div></div>
  <div data-seller-orders>
   <div class="panel seller-panel"><div class="seller-panel-title"><h2>Lọc đơn hàng</h2><span class="seller-result-count" data-orders-count>Hiển thị <?=count($orders)?>/<?=count($orders)?> đơn</span></div>
    <div class="seller-filters seller-order-filters">
     <label class="seller-filter-search">Mã đơn / Khách hàng<input type="search" data-order-search placeholder="Tìm mã đơn hoặc tên khách..."></label>
     <label>Trạng thái<select data-order-status><option value="">Tất cả</option><option value="pending">Chờ xác nhận</option><option value="printing">Đang sản xuất</option><option value="shipping">Đang giao</option><option value="completed">Hoàn tất</option><option value="cancelled">Đã hủy</option></select></label>
     <label>Thanh toán<select data-order-payment><option value="">Tất cả</option><option value="cod">COD</option><option value="banking">Chuyển khoản</option><option value="wallet">Ví điện tử</option></select></label>
     <label>Sắp xếp<select data-order-sort><option value="newest">Mới nhất</option><option value="oldest">Cũ nhất</option><option value="amount_desc">Tiền cao → thấp</option><option value="amount_asc">Tiền thấp → cao</option></select></label>
     <button type="button" class="btn btn-outline btn-sm seller-reset-btn" data-order-reset>Đặt lại lọc</button>
    </div>
   </div>
   <div data-seller-order-list>
   <?php foreach ($orders as $o): ?>
    <article class="panel order-panel seller-order-card" data-seller-order data-search="<?=h($o['order_code'].' '.$o['customer_name'])?>" data-status="<?=h($o['order_status'])?>" data-payment="<?=h($o['payment_method'])?>" data-amount="<?=h($o['total_amount'])?>" data-date="<?=h($o['created_at'])?>" data-id="<?= (int)$o['id'] ?>">
     <div class="order-head"><div><b><?=h($o['order_code'])?></b><small>Khách hàng: <?=h($o['customer_name'])?> · <?=h($o['created_at'])?></small></div><span class="seller-status-pill is-<?=h($o['order_status'])?>"><?=h(order_status_label($o['order_status']))?></span></div>
     <div class="order-items"><?php foreach (order_items((int)$o['id']) as $item): ?><div><?=h($item['product_name']??'In theo yêu cầu')?> × <?= (int)$item['quantity'] ?> <strong><?=money((float)$item['unit_price']*(int)$item['quantity'])?></strong></div><?php endforeach;?></div>
     <div class="order-foot"><strong><?=money($o['total_amount'])?></strong><span><?=h(['cod'=>'COD','banking'=>'Chuyển khoản / QR','wallet'=>'Ví điện tử'][$o['payment_method']]??$o['payment_method'])?></span><small>Người nhận: <?=h($o['receiver_name'])?> · <?=h($o['receiver_phone'])?> · <?=h($o['shipping_address'])?></small>
      <?php if (isset($nextMap[$o['order_status']])):
         $pay = $o['payment_method']==='banking' ? dbone('SELECT status FROM order_payments WHERE order_id=?',[$o['id']]) : null;
         $canMove = $o['payment_method']!=='banking' || ($pay && $pay['status']==='confirmed');
       ?>
<<<<<<< HEAD
      <?php if ($canMove): ?>
        <form method="post" action="<?=h(url('vendor_orders'))?>" class="seller-order-status-form" data-confirm="Cập nhật trạng thái đơn hàng này?">
         <?php csrf_field();?>
         <input type="hidden" name="action" value="vendor_order_status">
         <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
         <label class="seller-visually-hidden" for="status-<?= (int)$o['id'] ?>">Trạng thái đơn <?=h($o['order_code'])?></label>
         <select id="status-<?= (int)$o['id'] ?>" name="next_status" required>
          <option value="">Chọn trạng thái</option>
          <?php if ($o['order_status']==='pending'): ?>
           <option value="printing">Đang sản xuất</option>
           <option value="cancelled">Hủy đơn</option>
          <?php elseif ($o['order_status']==='printing'): ?>
           <option value="shipping">Đang giao hàng</option>
          <?php elseif ($o['order_status']==='shipping'): ?>
           <option value="completed">Hoàn tất</option>
          <?php endif; ?>
         </select>
         <button type="submit" class="btn btn-primary btn-sm">Cập nhật trạng thái</button>
        </form>
=======
       <?php if ($canMove): ?><form method="post" action="<?=h(url('vendor_orders'))?>" class="inline-form sf-vendor-step-form" <?= $nextMap[$o['order_status']]==='completed'?'data-confirm="Xác nhận đã giao hàng và thu COD (nếu có)?"':'' ?>><?php csrf_field();?><input type="hidden" name="action" value="vendor_order_status"><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="next_status" value="<?=h($nextMap[$o['order_status']])?>"><?php if($nextMap[$o['order_status']]==='shipping'):?><input name="tracking_code" maxlength="80" placeholder="Mã vận đơn (tùy chọn)" class="sf-tracking-input"><?php endif;?><button type="submit" class="btn btn-primary btn-sm">Chuyển: <?=h(order_status_label($nextMap[$o['order_status']]))?></button></form>
>>>>>>> origin/Chi-Bao
       <?php else: ?><span class="notice notice-info">Chờ xác nhận thanh toán QR</span><?php endif; ?>
      <?php endif; ?>
     </div>
    </article>
   <?php endforeach; ?>
   </div>
<<<<<<< HEAD
=======
   <div data-order-pager></div>
>>>>>>> origin/Chi-Bao
   <p class="panel empty-state" data-orders-no-results hidden>Không tìm thấy đơn hàng khớp bộ lọc.</p>
   <?php if (!$orders): ?><div class="panel empty-state">Chưa có đơn hàng nào trong gian hàng.</div><?php endif; ?>
  </div>
 </div>
</div></section>
<script src="assets/js/vendor_portal.js" defer></script>
