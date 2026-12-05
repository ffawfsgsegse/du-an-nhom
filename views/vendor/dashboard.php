<?php
 defined('APP_BOOTSTRAPPED') || exit;
 $v = vendor_of_user();
 if (!$v):
?>
<section class="container section page-top"><div class="panel empty-state"><h1>Chưa có gian hàng</h1><p>Đăng ký gian hàng để quản lý sản phẩm và đơn hàng in 3D.</p><a href="<?=h(url('apply'))?>" class="btn btn-primary">Đăng ký gian hàng</a></div></section>
<?php else:
 require_once __DIR__.'/../../app/repositories/vendor_insights.php';
 $approved = $v['status'] === 'approved';
 $revenuePeriods = [
  'day' => ['label'=>'Ngày','title'=>'Doanh thu theo ngày','range'=>'7 ngày gần nhất'],
  'week' => ['label'=>'Tuần','title'=>'Doanh thu theo tuần','range'=>'8 tuần gần nhất'],
  'month' => ['label'=>'Tháng','title'=>'Doanh thu theo tháng','range'=>'6 tháng gần nhất'],
  'quarter' => ['label'=>'Quý','title'=>'Doanh thu theo quý','range'=>'4 quý gần nhất'],
  'year' => ['label'=>'Năm','title'=>'Doanh thu theo năm','range'=>'5 năm gần nhất'],
 ];
 $requestedPeriod = is_string($_GET['revenue_period'] ?? null) ? $_GET['revenue_period'] : 'month';
 $revenuePeriod = isset($revenuePeriods[$requestedPeriod]) ? $requestedPeriod : 'month';
 $insights = $approved ? vendor_dashboard_insights((int)$v['id'], $revenuePeriod) : null;
 $pstat = $insights['products'] ?? [];
 $ostat = $insights['orders'] ?? [];
 $revenuePoints = $insights['revenue_chart']['points'] ?? [];
 $revenueTotal = $insights['revenue_chart']['total'] ?? 0;
 $maxRevenue = max([1, ...array_column($revenuePoints, 'total')]);
?>
<section class="container section page-top seller-portal">
 <div class="dash-layout">
  <?php require __DIR__.'/../partials/side_nav.php'; ?>
  <div class="dash-main">
   <div class="eyebrow">TRUNG TÂM NGƯỜI BÁN</div>
   <div class="seller-heading"><div><h1 class="page-title">Tổng quan <em>gian hàng</em></h1><p class="muted"><?=h($v['shop_name'])?> · <?=h($v['address'])?></p></div>
    <?php if ($approved): ?><a class="btn btn-primary" href="<?=h(url('vendor_product_edit'))?>">+ Đăng sản phẩm</a><?php endif; ?>
   </div>
   <?php if (!$approved): ?>
    <div class="notice notice-info">Gian hàng đang chờ duyệt hoặc chưa được phê duyệt. Các chức năng bán hàng sẽ mở sau khi Admin xác nhận.</div>
   <?php else: ?>
   <div class="seller-metric-grid" aria-label="Thống kê gian hàng">
    <div class="seller-metric"><span>Doanh thu tháng này</span><strong><?=money($ostat['revenue_month']??0)?></strong><small>Giá trị đơn hoàn tất, gồm phí giao</small></div>
    <div class="seller-metric"><span>Tổng đơn hàng</span><strong><?= (int)($ostat['total']??0) ?></strong><small><?= (int)($ostat['pending_count']??0) ?> đơn chờ xác nhận</small></div>
    <div class="seller-metric"><span>Sản phẩm đang bán</span><strong><?= (int)($pstat['active_count']??0) ?></strong><small><?= (int)($pstat['pending_count']??0) ?> sản phẩm chờ duyệt</small></div>
    <div class="seller-metric seller-metric-alert"><span>Cảnh báo tồn kho</span><strong><?= (int)($pstat['low_count']??0) + (int)($pstat['out_count']??0) ?></strong><small>Hết hàng hoặc còn ≤ 5 sản phẩm</small></div>
   </div>
   <div class="seller-shortcuts"><a class="btn btn-outline" href="<?=h(url('vendor_products'))?>">Quản lý tồn kho</a><a class="btn btn-outline" href="<?=h(url('vendor_orders'))?>">Xử lý đơn hàng</a><a class="btn btn-outline" href="<?=h(url('vendor_payouts'))?>">Doanh thu &amp; rút tiền</a></div>
   <div class="seller-dashboard-columns">
    <section class="panel seller-panel"><div class="seller-panel-title"><div><h2><?=h($revenuePeriods[$revenuePeriod]['title'])?></h2><p><?=h($revenuePeriods[$revenuePeriod]['range'])?> · đơn đã hoàn tất</p></div><b><?=money($revenueTotal)?></b></div>
     <nav class="seller-period-switch" aria-label="Chọn kỳ thống kê doanh thu">
      <?php foreach ($revenuePeriods as $key=>$option): ?><a href="<?=h(url('vendor_dashboard',['revenue_period'=>$key]))?>" class="<?=$revenuePeriod===$key?'is-active':''?>" <?=$revenuePeriod===$key?'aria-current="true"':''?>><?=h($option['label'])?></a><?php endforeach; ?>
     </nav>
     <div class="seller-bar-chart" role="img" aria-label="<?=h($revenuePeriods[$revenuePeriod]['title'].' - '.$revenuePeriods[$revenuePeriod]['range'])?>">
      <?php foreach ($revenuePoints as $point): $percent = $maxRevenue > 0 ? (float)$point['total'] / $maxRevenue * 100 : 0; ?>
       <div class="seller-bar-group" title="<?=h($point['range'].': '.money($point['total']))?>"><span class="seller-bar-value"><?=h(money($point['total']))?></span><div class="seller-bar-track"><div class="seller-bar-fill" style="height:<?=max(0,min(100,$percent))?>%"></div></div><span class="seller-bar-label"><?=h($point['label'])?></span></div>
      <?php endforeach; ?>
     </div>
     <p class="seller-help">Doanh thu tính theo thời điểm hoàn tất đơn; đơn cũ chưa có thời điểm hoàn tất dùng ngày tạo đơn.</p>
    </section>
    <section class="panel seller-panel"><h2>Tiến độ đơn hàng</h2>
     <div class="seller-status-list">
      <?php foreach (['pending'=>'Chờ xác nhận','printing'=>'Đang sản xuất','shipping'=>'Đang giao hàng','completed'=>'Hoàn tất'] as $key=>$label): ?>
       <div><span><?=h($label)?></span><strong><?= (int)($ostat[$key.'_count']??0) ?></strong></div>
      <?php endforeach; ?>
     </div>
     <a class="seller-text-link" href="<?=h(url('vendor_orders'))?>">Xem và xử lý đơn hàng →</a>
    </section>
   </div>
   <div class="seller-dashboard-columns">
    <section class="panel seller-panel"><h2>Top sản phẩm bán nhiều nhất</h2><p class="seller-help">Số lượng từ đơn hoàn tất của gian hàng</p>
     <?php if (empty($insights['best'])): ?><p class="muted">Chưa có sản phẩm đang bán.</p><?php else: ?>
      <div class="seller-rank-list"><?php foreach ($insights['best'] as $i=>$item): ?><div><span class="seller-rank-number"><?=$i+1?></span><a href="<?=h(url('vendor_product_edit',['id'=>$item['id']]))?>"><?=h($item['name'])?></a><b><?= (int)$item['quantity_sold'] ?> đã bán</b></div><?php endforeach; ?></div>
     <?php endif; ?>
    </section>
    <section class="panel seller-panel"><h2>Top sản phẩm bán ít nhất</h2><p class="seller-help">Bao gồm sản phẩm chưa có đơn hoàn tất</p>
     <?php if (empty($insights['slow'])): ?><p class="muted">Chưa có sản phẩm đang bán.</p><?php else: ?>
      <div class="seller-rank-list"><?php foreach ($insights['slow'] as $i=>$item): ?><div><span class="seller-rank-number"><?=$i+1?></span><a href="<?=h(url('vendor_product_edit',['id'=>$item['id']]))?>"><?=h($item['name'])?></a><b><?= (int)$item['quantity_sold'] ?> đã bán</b></div><?php endforeach; ?></div>
     <?php endif; ?>
    </section>
   </div>
   <div class="seller-dashboard-columns">
    <section class="panel seller-panel"><div class="seller-panel-title"><h2>Sản phẩm cần nhập thêm</h2><a class="seller-text-link" href="<?=h(url('vendor_products'))?>">Quản lý kho →</a></div>
     <?php if (!$insights['low_stock']): ?><p class="muted">Không có sản phẩm đang bán nào sắp hết hàng.</p><?php else: ?>
      <div class="seller-stock-list"><?php foreach ($insights['low_stock'] as $item): ?><div><a href="<?=h(url('vendor_product_edit',['id'=>$item['id']]))?>"><?=h($item['name'])?></a><span class="seller-stock-chip <?=$item['stock']==0?'is-out':''?>"><?=$item['stock']==0?'Hết hàng':'Còn '.(int)$item['stock']?></span></div><?php endforeach;?></div>
     <?php endif; ?>
    </section>
    <section class="panel seller-panel"><div class="seller-panel-title"><h2>Đơn hàng gần đây</h2><a class="seller-text-link" href="<?=h(url('vendor_orders'))?>">Xem tất cả →</a></div>
     <?php if (!$insights['recent']): ?><p class="muted">Chưa có đơn hàng.</p><?php else: ?>
      <div class="seller-recent-list"><?php foreach ($insights['recent'] as $item): ?><div><span><b><?=h($item['order_code'])?></b><small><?=h($item['customer_name'])?></small></span><span><b><?=money($item['total_amount'])?></b><small><?=h(order_status_label($item['order_status']))?></small></span></div><?php endforeach; ?></div>
     <?php endif; ?>
    </section>
   </div>
   <?php endif; ?>
  </div>
 </div>
</section>
<?php endif; ?>
