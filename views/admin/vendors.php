<?php
defined('APP_BOOTSTRAPPED') || exit;
$rows = dball(
    'SELECT v.*,u.full_name,u.email,u.status AS user_status,
        COALESCE(p.total_products,0) AS total_products,
        COALESCE(p.active_products,0) AS active_products,
        COALESCE(o.total_orders,0) AS total_orders,
        COALESCE(o.completed_orders,0) AS completed_orders,
        COALESCE(o.completed_revenue,0) AS completed_revenue
     FROM vendors v
     JOIN users u ON u.id=v.user_id
     LEFT JOIN (
        SELECT vendor_id,COUNT(*) AS total_products,
            SUM(CASE WHEN status="active" THEN 1 ELSE 0 END) AS active_products
        FROM products WHERE deleted_at IS NULL GROUP BY vendor_id
     ) p ON p.vendor_id=v.id
     LEFT JOIN (
        SELECT vendor_id,COUNT(*) AS total_orders,
            SUM(CASE WHEN order_status="completed" THEN 1 ELSE 0 END) AS completed_orders,
            SUM(CASE WHEN order_status="completed" THEN total_amount ELSE 0 END) AS completed_revenue
        FROM orders GROUP BY vendor_id
     ) o ON o.vendor_id=v.id
     ORDER BY FIELD(v.status,"pending","approved","rejected"),v.id DESC'
);
$summary = ['shops' => count($rows), 'approved' => 0, 'completed_orders' => 0, 'revenue' => 0];
foreach ($rows as $row) {
    if ($row['status'] === 'approved') ++$summary['approved'];
    $summary['completed_orders'] += (int)$row['completed_orders'];
    $summary['revenue'] += (float)$row['completed_revenue'];
}
?>
<section class="container section page-top"><div class="dash-layout"><?php require __DIR__.'/../partials/side_nav.php';?><div class="dash-main"><div class="eyebrow">SHOP APPROVAL &amp; PERFORMANCE</div><h1 class="page-title">Gian hàng <em>&amp; thống kê</em></h1><p class="muted">Theo dõi hiệu quả từng shop và kiểm tra thông tin trước khi cấp quyền Vendor. Doanh thu chỉ tính các đơn đã hoàn tất.</p>
<div class="stat-grid">
 <div class="stat-card">Tổng gian hàng<strong><?=$summary['shops']?></strong></div>
 <div class="stat-card">Đã duyệt<strong><?=$summary['approved']?></strong></div>
 <div class="stat-card">Đơn hoàn tất<strong><?=$summary['completed_orders']?></strong></div>
 <div class="stat-card">Doanh thu hoàn tất<strong><?=money($summary['revenue'])?></strong></div>
</div>
<div class="panel"><div class="table-wrap"><table><thead><tr><th>Gian hàng &amp; Năng lực in</th><th>Chủ xưởng &amp; Pháp lý</th><th>Tài khoản nhận tiền</th><th>Hiệu quả kinh doanh</th><th>Trạng thái</th><th>Duyệt</th></tr></thead><tbody><?php foreach($rows as $v):?>
<tr>
  <td>
    <strong><?=h($v['shop_name'])?></strong>
    <small class="table-sub">📍 <?=h($v['address'])?><?= !empty($v['contact_phone']) ? ' · 📞 '.h($v['contact_phone']) : '' ?></small>
    <?php if(!empty($v['printer_tech'])||!empty($v['max_build_volume'])):?>
      <small class="table-sub">⚙️ <?=h($v['printer_tech']??'FDM')?><?= !empty($v['max_build_volume']) ? ' · Khổ tối đa: '.h($v['max_build_volume']) : '' ?></small>
    <?php endif;?>
    <small class="table-sub"><?=h($v['printer_capacity']??'')?></small>
  </td>
  <td>
    <?=h($v['full_name'])?>
    <small class="table-sub"><?=h($v['email'])?></small>
    <?php if(!empty($v['tax_or_cccd'])):?><small class="table-sub">CCCD/MST: <b><?=h($v['tax_or_cccd'])?></b></small><?php endif;?>
  </td>
  <td>
    <?php if(!empty($v['bank_name'])):?>
      <b><?=h($v['bank_name'])?></b>
      <small class="table-sub"><?=h($v['bank_account']??'')?></small>
      <small class="table-sub"><?=h($v['bank_account_holder']??'')?></small>
    <?php else:?><span class="muted">Chưa cập nhật</span><?php endif;?>
  </td>
  <td>
    <b><?=money($v['completed_revenue'])?></b>
    <small class="table-sub"><?= (int)$v['completed_orders'] ?> đơn hoàn tất / <?= (int)$v['total_orders'] ?> đơn</small>
    <small class="table-sub"><?= (int)$v['active_products'] ?> sản phẩm đang bán / <?= (int)$v['total_products'] ?> sản phẩm</small>
  </td>
  <td><span class="status-pill"><?=h($v['status'])?></span></td>
  <td>
    <div style="display:flex;gap:6px;align-items:center">
      <form method="post" action="<?=h(url('admin_vendors'))?>" style="margin:0"><?php csrf_field();?><input type="hidden" name="action" value="admin_vendor_review"><input type="hidden" name="id" value="<?=$v['id']?>"><input type="hidden" name="status" value="approved"><button class="btn btn-primary btn-sm">Duyệt</button></form>
      <form method="post" action="<?=h(url('admin_vendors'))?>" style="margin:0"><?php csrf_field();?><input type="hidden" name="action" value="admin_vendor_review"><input type="hidden" name="id" value="<?=$v['id']?>"><input type="hidden" name="status" value="rejected"><button class="btn btn-ghost btn-sm">Từ chối</button></form>
    </div>
  </td>
</tr>
<?php endforeach;?></tbody></table></div><?php if(!$rows):?><p class="muted">Chưa có gian hàng nào.</p><?php endif;?></div></div></div></section>