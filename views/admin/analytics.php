<?php
defined('APP_BOOTSTRAPPED') || exit;
$period = (string)($_GET['period'] ?? 'day');
if (!in_array($period, ['day','week','month','quarter','year'], true)) $period = 'day';
$sort = (string)($_GET['sort'] ?? 'revenue');
if (!in_array($sort, ['revenue','orders','quantity'], true)) $sort = 'revenue';
$date = (string)($_GET['date'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');
$selectedDateObject = new DateTimeImmutable($date);
$previousDate = $selectedDateObject->modify('-1 day')->format('Y-m-d');
$nextDate = $selectedDateObject->modify('+1 day')->format('Y-m-d');

$series = revenue_series($period, $date);
$metrics = admin_analytics_metrics($period, $date);
$customerSeries = admin_customer_series();
$top = rank_shops($sort);
$low = rank_shops($sort, true);
$customers = rank_customers();
?>
<section class="container section page-top admin-analytics-page">
 <div class="dash-layout">
  <?php require __DIR__.'/../partials/side_nav.php'; ?>
  <div class="dash-main">
   <div class="eyebrow">PHÂN TÍCH</div>
   <h1 class="page-title">Phân tích <em>kinh doanh</em></h1>
   <p class="muted">Theo dõi doanh thu và hiệu suất hoạt động của sàn theo thời gian thực.</p>
   <div class="analytics-live-bar"><span class="analytics-live-dot"></span><b>Trực tiếp</b><span>Hôm nay · <?=date('d/m/Y')?></span><small>Cập nhật lúc <?=date('H:i:s')?></small></div>

   <div class="analytics-toolbar">
    <nav class="analytics-period-tabs" aria-label="Khoảng thời gian">
     <?php foreach (['day'=>'Ngày','week'=>'Tuần','month'=>'Tháng','quarter'=>'Quý','year'=>'Năm'] as $key=>$label): ?>
      <a class="<?=$period=== $key?'active':''?>" href="<?=h(url('admin_analytics',['period'=>$key,'sort'=>$sort,'date'=>$date]))?>"><?=h($label)?></a>
     <?php endforeach; ?>
    </nav>
    <form class="analytics-date-tools" method="get" action="<?=h(url('admin_analytics'))?>">
     <input type="hidden" name="page" value="admin_analytics">
     <input type="hidden" name="period" value="<?=h($period)?>">
     <input type="hidden" name="sort" value="<?=h($sort)?>">
     <a class="analytics-date-arrow" href="<?=h(url('admin_analytics',['period'=>$period,'sort'=>$sort,'date'=>$previousDate]))?>" aria-label="Ngày trước">‹</a>
     <input class="analytics-date-input" type="date" name="date" value="<?=h($date)?>" onchange="this.form.submit()">
     <a class="analytics-date-arrow" href="<?=h(url('admin_analytics',['period'=>$period,'sort'=>$sort,'date'=>$nextDate]))?>" aria-label="Ngày sau">›</a>
     <a class="analytics-today" href="<?=h(url('admin_analytics',['period'=>$period,'sort'=>$sort,'date'=>date('Y-m-d')]))?>">Hôm nay</a>
    </form>
   </div>

   <div class="analytics-metric-grid">
    <article class="analytics-metric-card">
     <div class="analytics-metric-icon revenue">▱</div>
     <span>Doanh thu</span>
     <strong><?=money($metrics['revenue'])?></strong>
     <small>Doanh thu đơn hoàn tất</small>
    </article>
    <article class="analytics-metric-card">
     <div class="analytics-metric-icon orders">▤</div>
     <span>Đơn hàng</span>
     <strong><?=$metrics['orders']?></strong>
     <small>Tổng đơn hoàn tất</small>
    </article>
    <article class="analytics-metric-card">
     <div class="analytics-metric-icon products">⬡</div>
     <span>Sản phẩm đã bán</span>
     <strong><?=$metrics['quantity']?></strong>
     <small>Số lượng sản phẩm</small>
    </article>
    <article class="analytics-metric-card">
     <div class="analytics-metric-icon customers">♙</div>
     <span>Khách hàng mới</span>
     <strong><?=$metrics['customers']?></strong>
     <small>Khách hàng đăng ký trong kỳ</small>
    </article>
   </div>

   <div class="analytics-chart-grid">
    <section class="panel analytics-chart-panel">
     <div class="analytics-chart-heading">
      <div><h2>Doanh thu theo <?=h(['day'=>'ngày','week'=>'tuần','month'=>'tháng','quarter'=>'quý','year'=>'năm'][$period])?></h2><p>Doanh thu hoàn tất · không tính đơn đang xử lý</p></div>
      <strong><?=money($metrics['revenue'])?></strong>
     </div>
     <?php if ($series): ?>
      <canvas id="revenueChart" height="310" role="img" aria-label="Biểu đồ doanh thu"></canvas>
      <script type="application/json" id="revenueData"><?=json_encode($series,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE)?></script>
     <?php else: ?>
      <div class="empty-state">Chưa có đơn hàng hoàn tất để vẽ biểu đồ.</div>
     <?php endif; ?>
    </section>
    <section class="panel analytics-chart-panel">
     <div class="analytics-chart-heading">
      <div><h2>Tăng trưởng khách hàng</h2><p>Khách hàng mới trong 14 ngày gần nhất</p></div>
     </div>
     <canvas id="customerChart" height="310" role="img" aria-label="Biểu đồ khách hàng mới"></canvas>
     <script type="application/json" id="customerData"><?=json_encode($customerSeries,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE)?></script>
    </section>
   </div>

   <div class="panel">
    <div class="analytics-head">
     <h2>Thứ hạng gian hàng</h2>
     <div class="filter-tabs">
      <?php foreach (['revenue'=>'Doanh thu','orders'=>'Số đơn','quantity'=>'Số sản phẩm'] as $key=>$label): ?>
       <a class="tab-pill <?=$sort=== $key?'active':''?>" href="<?=h(url('admin_analytics',['period'=>$period,'sort'=>$key,'date'=>$date]))?>"><?=h($label)?></a>
      <?php endforeach; ?>
     </div>
    </div>
    <div class="analytics-grid">
     <div><h3>🏆 Shop bán nhiều nhất</h3><div class="rank-list">
      <?php foreach($top as $i=>$r): ?><div class="rank-item"><span class="rank-number"><?=($i+1)?></span><strong><?=h($r['shop_name'])?></strong><span><?=$sort==='revenue'?money($r['revenue']):($sort==='orders'?$r['orders_count'].' đơn':$r['qty'].' SP')?></span></div><?php endforeach;?>
     </div></div>
     <div><h3>Shop bán ít nhất</h3><p class="muted">Bao gồm cả shop đã duyệt chưa có đơn hoàn tất.</p><div class="rank-list">
      <?php foreach($low as $i=>$r): ?><div class="rank-item"><span class="rank-number"><?=($i+1)?></span><strong><?=h($r['shop_name'])?></strong><span><?=$sort==='revenue'?money($r['revenue']):($sort==='orders'?$r['orders_count'].' đơn':$r['qty'].' SP')?></span></div><?php endforeach;?>
     </div></div>
    </div>
   </div>

   <div class="panel">
    <h2>👑 Khách hàng mua nhiều nhất</h2>
    <div class="table-wrap"><table><thead><tr><th>Khách hàng</th><th>Email</th><th>Đơn đã hoàn tất</th><th>Tổng tiền mua</th></tr></thead><tbody>
     <?php foreach($customers as $r): ?><tr><td><?=h($r['full_name'])?></td><td><?=h($r['email'])?></td><td><?=$r['orders_count']?></td><td><b><?=money($r['revenue'])?></b></td></tr><?php endforeach;?>
    </tbody></table></div>
    <?php if(!$customers): ?><p class="muted">Chưa có khách hàng phát sinh đơn hoàn tất.</p><?php endif;?>
   </div>
  </div>
 </div>
</section>
