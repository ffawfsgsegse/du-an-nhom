<?php
 defined('APP_BOOTSTRAPPED') || exit;
 $v = vendor_of_user();
 if (!$v):
?>
<section class="container section page-top"><div class="panel empty-state"><h1>Chưa có gian hàng</h1><p>Đăng ký gian hàng để quản lý sản phẩm và đơn hàng in 3D.</p><a href="<?=h(url('apply'))?>" class="btn btn-primary">Đăng ký gian hàng</a></div></section>
<?php else:
 require_once __DIR__.'/../../app/repositories/vendor_insights.php';
 $approved = $v['status'] === 'approved';
 $insights = $approved ? vendor_dashboard_insights((int)$v['id']) : null;
 $pstat = $insights['products'] ?? [];
 $ostat = $insights['orders'] ?? [];
 $months = $insights['months'] ?? [];
 $maxRevenue = max([1, ...array_column($months, 'total')]);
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
     <section class="panel seller-owner-stats">
      <div class="seller-panel-title">
       <div>
        <div class="eyebrow" style="margin:0 0 6px">THỐNG KÊ CHỦ SHOP</div>
        <h2>Hiệu quả kinh doanh của <?=h($v['shop_name'])?></h2>
       </div>
       <span class="seller-status-pill is-active">Đã duyệt</span>
      </div>
      <div class="seller-owner-info">
       <div><span>Chủ gian hàng</span><strong><?=h(user()['full_name'])?></strong></div>
       <div><span>Ngày mở shop</span><strong><?=date('d/m/Y', strtotime($v['created_at']))?></strong></div>
       <div><span>Đơn đã hủy</span><strong><?= (int)($ostat['cancelled_count']??0) ?></strong></div>
       <div><span>Doanh thu hoàn tất</span><strong><?=money($ostat['revenue_total']??0)?></strong></div>
      </div>
     </section>
   <div class="seller-metric-grid" aria-label="Thống kê gian hàng">
    <div class="seller-metric"><span>Doanh thu tháng này</span><strong><?=money($ostat['revenue_month']??0)?></strong><small>Giá trị đơn hoàn tất, gồm phí giao</small></div>
    <div class="seller-metric"><span>Tổng đơn hàng</span><strong><?= (int)($ostat['total']??0) ?></strong><small><?= (int)($ostat['pending_count']??0) ?> đơn chờ xác nhận</small></div>
    <div class="seller-metric"><span>Sản phẩm đang bán</span><strong><?= (int)($pstat['active_count']??0) ?></strong><small><?= (int)($pstat['pending_count']??0) ?> sản phẩm chờ duyệt</small></div>
    <div class="seller-metric seller-metric-alert"><span>Cảnh báo tồn kho</span><strong><?= (int)($pstat['low_count']??0) + (int)($pstat['out_count']??0) ?></strong><small>Hết hàng hoặc còn ≤ 5 sản phẩm</small></div>
   </div>
   <div class="seller-shortcuts"><a class="btn btn-outline" href="<?=h(url('vendor_products'))?>">Quản lý tồn kho</a><a class="btn btn-outline" href="<?=h(url('vendor_orders'))?>">Xử lý đơn hàng</a><a class="btn btn-outline" href="<?=h(url('vendor_payouts'))?>">Doanh thu &amp; rút tiền</a></div>
   <div class="seller-dashboard-columns">
    <section class="panel seller-panel"><div class="seller-panel-title"><div><h2>Doanh thu 6 tháng</h2><p>Đơn đã hoàn tất · tính theo thời điểm hoàn tất</p></div><b><?=money($ostat['revenue_total']??0)?></b></div>
     <div class="seller-bar-chart" role="img" aria-label="Biểu đồ doanh thu 6 tháng gần nhất">
      <?php foreach ($months as $m): $percent = $maxRevenue > 0 ? (float)$m['total'] / $maxRevenue * 100 : 0; ?>
       <div class="seller-bar-group" title="<?=h($m['key'].': '.money($m['total']))?>"><span class="seller-bar-value"><?=h(money($m['total']))?></span><div class="seller-bar-track"><div class="seller-bar-fill" style="height:<?=max(0,min(100,$percent))?>%"></div></div><span class="seller-bar-label"><?=h($m['label'])?></span></div>
      <?php endforeach; ?>
     </div>
     <p class="seller-help">Dữ liệu các đơn cũ không có ngày hoàn tất sẽ dùng ngày tạo đơn.</p>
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
