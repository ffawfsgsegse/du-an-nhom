<?php
defined('APP_BOOTSTRAPPED')||exit;
$rows=dball('SELECT v.*,u.full_name,u.email,u.status user_status FROM vendors v JOIN users u ON u.id=v.user_id ORDER BY FIELD(v.status,"pending","approved","rejected"),v.id DESC LIMIT 500');
?>
<div class="admin-page-head"><div><div class="admin-kicker">KIỂM DUYỆT NGƯỜI BÁN</div><h1>Quản lý gian hàng</h1><p>Xem hồ sơ đăng ký, duyệt hoặc từ chối người bán trên sàn.</p></div></div>
<section class="admin-panel"><div class="admin-section-title"><div><h2>Danh sách gian hàng</h2><p>Phê duyệt sẽ chuyển tài khoản khách hàng thành người bán.</p></div><span class="admin-soft-badge"><?=count($rows)?> hồ sơ gần nhất</span></div>
<?php $filterTable='admin-vendors-table';$filterPlaceholder='Tìm tên shop, chủ shop, email, địa chỉ...';$filterFields=[['key'=>'status','label'=>'Trạng thái','options'=>['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối']]];require __DIR__.'/_filters.php';?>
<div class="admin-table-scroll"><table class="admin-table" id="admin-vendors-table"><thead><tr><th>Gian hàng</th><th>Người sở hữu</th><th>Địa chỉ và hồ sơ</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach($rows as $v):?><tr data-admin-row data-status="<?=h($v['status'])?>" data-search="<?=h(implode(' ',[$v['id'],$v['shop_name'],$v['full_name'],$v['email'],$v['address'],$v['printer_capacity']??'', $v['contact_phone']??'', $v['printer_tech']??'']))?>"><td><div class="admin-shop-cell"><span class="admin-list-icon"><?=admin_icon('store')?></span><span><strong><?=h($v['shop_name'])?></strong><small><?=h($v['printer_capacity']??'')?></small></span></div></td><td><strong><?=h($v['full_name'])?></strong><small class="admin-subtext"><?=h($v['email'])?></small></td><td>
  <?=h($v['address'])?>
  <details>
    <summary>Chi tiết hồ sơ</summary>
    <?php foreach ([
        'contact_phone'=>'Điện thoại', 'printer_tech'=>'Công nghệ in', 'max_build_volume'=>'Khổ in tối đa',
        'printer_capacity'=>'Danh sách máy in', 'description'=>'Năng lực gia công', 'tax_or_cccd'=>'CCCD / Mã số thuế',
        'bank_name'=>'Ngân hàng', 'bank_account'=>'Số tài khoản', 'bank_account_holder'=>'Chủ tài khoản',
    ] as $field => $label): ?>
    <?php if (!empty($v[$field])): ?><small class="admin-subtext"><?=h($label)?> · <?=h($v[$field])?></small><?php endif;?>
    <?php endforeach;?>
  </details>
</td><td><span class="admin-badge status-<?=h($v['status'])?>"><?=h(admin_vendor_status($v['status']))?></span></td><td><div class="admin-table-actions">
<?php if($v['status']!=='approved'):?><form method="post" action="<?=h(url('admin_vendors'))?>"><?php csrf_field();?><input type="hidden" name="action" value="admin_vendor_review"><input type="hidden" name="id" value="<?=h($v['id'])?>"><input type="hidden" name="status" value="approved"><button class="admin-table-btn success">Duyệt</button></form><?php endif;?>
<?php if($v['status']!=='rejected'):?><form method="post" action="<?=h(url('admin_vendors'))?>" data-confirm="Từ chối gian hàng này?"><?php csrf_field();?><input type="hidden" name="action" value="admin_vendor_review"><input type="hidden" name="id" value="<?=h($v['id'])?>"><input type="hidden" name="status" value="rejected"><button class="admin-table-btn danger">Từ chối</button></form><?php endif;?></div></td></tr><?php endforeach;?></tbody></table><div class="admin-filter-empty" data-empty-for="admin-vendors-table" hidden>Không có gian hàng phù hợp với bộ lọc.</div><?php if(!$rows):?><div class="admin-empty-text">Chưa có gian hàng nào.</div><?php endif;?></div></section>
