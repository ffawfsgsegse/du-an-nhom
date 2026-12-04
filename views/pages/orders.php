<<<<<<< HEAD
<?php defined('APP_BOOTSTRAPPED')||exit;$rows=customer_orders((int)user()['id']);?>
<section class="container section page-top"><div class="eyebrow">MY ORDERS</div><h1 class="page-title">Lịch sử <em>đơn hàng</em></h1>
<?php if(!$rows):?><div class="panel empty-state">Bạn chưa có đơn nào. <a href="<?=h(url('catalog'))?>">Bắt đầu mua sắm</a></div><?php else:?>
<?php foreach($rows as $o):$pay=null;$demo=null;?>
<div class="panel order-panel"><div class="order-head"><div><b><?=h($o['order_code'])?></b><small>Gian hàng: <?=h($o['shop_name'])?> · <?=h($o['created_at'])?></small></div><span class="status-pill"><?=h(order_status_label($o['order_status']))?></span></div>
<div class="order-items"><?php foreach(order_items((int)$o['id']) as $item):?><div><?=h($item['product_name']??'Đơn in theo yêu cầu')?> · SL <?=$item['quantity']?> <strong><?=money($item['unit_price']*$item['quantity'])?></strong></div><?php endforeach;?></div>
<div class="order-foot"><strong>Tổng: <?=money($o['total_amount'])?></strong><span><?= $o['payment_method']==='cod'?'COD':'MoMo / QR DEMO' ?></span>
<?php if($o['payment_method']==='banking'):
 $pay=dbone('SELECT status FROM order_payments WHERE order_id=?',[$o['id']]);$demo=dbone('SELECT * FROM demo_payments WHERE order_id=?',[$o['id']]);?>
<?php if($pay&&$pay['status']==='confirmed'):?><span class="status-good">✓ Đã thanh toán DEMO</span>
<?php elseif($demo&&strtotime($demo['expires_at'])>=time()&&$o['order_status']!=='cancelled'):?><a class="btn btn-primary btn-sm" href="<?=h(url('demo_payment',['id'=>$o['id']]))?>">Xem mã thanh toán DEMO →</a>
<?php else:?><span class="muted">QR DEMO đã hết hạn hoặc đơn đã hủy</span><?php endif;?>
<?php endif;?>
<?php if($o['order_status']==='pending' && !($o['payment_method']==='banking' && isset($pay) && $pay['status']==='confirmed')):?><form method="post" action="<?=h(url('my_orders'))?>"><?php csrf_field();?><input type="hidden" name="action" value="cancel_order"><input type="hidden" name="order_id" value="<?=$o['id']?>"><button class="btn btn-ghost btn-sm" data-confirm="Hủy đơn và hoàn tồn kho?">Hủy đơn</button></form><?php endif;?>
</div></div>
<?php endforeach;endif;?></section>
=======
<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

$u = need_login();
$uid = (int)$u['id'];
$status = is_string($_GET['status'] ?? null) ? trim($_GET['status']) : '';
if (!in_array($status, ['', 'pending', 'printing', 'shipping', 'completed', 'cancelled'], true)) {
    $status = '';
}
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$pg = max(1, (int)($_GET['p'] ?? 1));
$counts = customer_order_status_counts($uid);
$pager = customer_orders_paginated($uid, $pg, 10, ['status' => $status, 'q' => $q]);
$rows = $pager['rows'];
$statusTabs = [
    '' => 'Tất cả (' . $counts['all'] . ')',
    'pending' => 'Chờ xác nhận (' . $counts['pending'] . ')',
    'printing' => 'Đang sản xuất (' . $counts['printing'] . ')',
    'shipping' => 'Đang giao (' . $counts['shipping'] . ')',
    'completed' => 'Hoàn tất (' . $counts['completed'] . ')',
    'cancelled' => 'Đã hủy (' . $counts['cancelled'] . ')',
];
$pgParams = array_filter(['status' => $status ?: null, 'q' => $q !== '' ? $q : null]);
?>
<section class="container section page-top">
  <div class="eyebrow">MY ORDERS</div>
  <h1 class="page-title">Lịch sử <em>đơn hàng</em></h1>

  <nav class="ui-pills" aria-label="Lọc trạng thái đơn hàng">
    <?php foreach ($statusTabs as $key => $label): ?>
      <a class="<?= $status === $key ? 'selected' : '' ?>" href="<?= h(url('my_orders', array_filter(['status' => $key ?: null, 'q' => $q !== '' ? $q : null]))) ?>"><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>

  <form method="get" class="market-search sf-search-compact">
    <input type="hidden" name="page" value="my_orders">
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= h($status) ?>"><?php endif; ?>
    <input name="q" value="<?= h($q) ?>" placeholder="Tìm theo mã đơn hàng hoặc tên xưởng in...">
    <button class="btn btn-primary btn-sm">Tìm đơn</button>
    <?php if ($q !== '' || $status !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= h(url('my_orders')) ?>">Đặt lại</a><?php endif; ?>
  </form>

  <?php if (!$rows): ?>
    <div class="panel empty-state">
      <?= ($q !== '' || $status !== '') ? 'Không có đơn hàng nào khớp bộ lọc.' : 'Bạn chưa có đơn nào.' ?>
      <a href="<?= h(url('catalog')) ?>">Bắt đầu mua sắm</a>
    </div>
  <?php else: ?>
    <?php foreach ($rows as $o):
      $pay = null;
      $demo = null;
      $items = order_items((int)$o['id']);
      $hasCatalogItem = (bool)array_filter($items, static fn($i) => !empty($i['product_id']));
    ?>
      <div class="panel order-panel">
        <div class="order-head">
          <div>
            <b><a href="<?= h(url('order_detail', ['id' => $o['id']])) ?>"><?= h($o['order_code']) ?></a></b>
            <small>
              Gian hàng: <a href="<?= h(url('shop', ['id' => $o['vendor_id']])) ?>"><?= h($o['shop_name']) ?></a>
              · <?= h($o['created_at']) ?>
              <?php if (!empty($o['tracking_code'])): ?> · Vận đơn: <strong><?= h($o['tracking_code']) ?></strong><?php endif; ?>
            </small>
          </div>
          <span class="status-pill"><?= h(order_status_label($o['order_status'])) ?></span>
        </div>

        <div class="order-items">
          <?php foreach ($items as $item): ?>
            <div>
              <?= h($item['product_name'] ?? 'Đơn in theo yêu cầu') ?> · SL <?= (int)$item['quantity'] ?>
              <strong><?= money($item['unit_price'] * $item['quantity']) ?></strong>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="order-foot">
          <strong>Tổng: <?= money($o['total_amount']) ?></strong>
          <span><?= h(['cod' => 'COD', 'wallet' => 'Ví điện tử', 'banking' => 'MoMo / QR DEMO'][$o['payment_method']] ?? $o['payment_method']) ?></span>

          <?php if ($o['payment_method'] === 'banking'):
            $pay = dbone('SELECT status FROM order_payments WHERE order_id=?', [$o['id']]);
            $demo = dbone('SELECT * FROM demo_payments WHERE order_id=?', [$o['id']]);
          ?>
            <?php if ($pay && $pay['status'] === 'confirmed'): ?>
              <span class="status-good">✓ Đã thanh toán DEMO</span>
            <?php elseif ($demo && strtotime($demo['expires_at']) >= time() && $o['order_status'] !== 'cancelled'): ?>
              <a class="btn btn-primary btn-sm" href="<?= h(url('demo_payment', ['id' => $o['id']])) ?>">Xem mã thanh toán DEMO →</a>
            <?php else: ?>
              <span class="muted">QR DEMO đã hết hạn hoặc đơn đã hủy</span>
            <?php endif; ?>
          <?php endif; ?>

          <a class="btn btn-outline btn-sm" href="<?= h(url('order_detail', ['id' => $o['id']])) ?>">Chi tiết đơn</a>

          <?php if ($o['order_status'] === 'shipping'): ?>
            <form method="post" action="<?= h(url('order_detail', ['id' => $o['id']])) ?>" class="inline-form" data-confirm="Xác nhận bạn đã nhận đủ hàng?">
              <?php csrf_field(); ?>
              <input type="hidden" name="action" value="order_confirm_received">
              <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
              <button class="btn btn-primary btn-sm">✓ Đã nhận hàng</button>
            </form>
          <?php endif; ?>

          <?php if ($hasCatalogItem && in_array($u['role'], ['client', 'vendor'], true)): ?>
            <form method="post" action="<?= h(url('my_orders')) ?>" class="inline-form">
              <?php csrf_field(); ?>
              <input type="hidden" name="action" value="order_reorder">
              <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
              <button class="btn btn-outline btn-sm">↻ Mua lại</button>
            </form>
          <?php endif; ?>

          <?php if ($o['order_status'] === 'pending' && !($o['payment_method'] === 'banking' && isset($pay) && $pay['status'] === 'confirmed')): ?>
            <form method="post" action="<?= h(url('my_orders')) ?>" class="inline-form">
              <?php csrf_field(); ?>
              <input type="hidden" name="action" value="cancel_order">
              <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
              <button class="btn btn-ghost btn-sm" data-confirm="Hủy đơn và hoàn tồn kho?">Hủy đơn</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?= render_pagination('my_orders', $pager, $pgParams) ?>
  <?php endif; ?>
</section>
>>>>>>> origin/Chi-Bao
