<?php defined('APP_BOOTSTRAPPED')||exit;
$links=[['vendor_dashboard','◈','Tổng quan'],['vendor_products','▣','Sản phẩm / vật liệu'],['vendor_orders','▤','Đơn hàng'],['vendor_quotes','⬡','Báo giá in 3D'],['messages','✉','Tin nhắn khách'],['vendor_policies','▤','Điều khoản & chính sách']];
?>
<aside class="panel dash-sidebar"><div class="dash-side-header">✦ KÊNH NGƯỜI BÁN</div>
<?php foreach($links as [$key,$icon,$label]):$active=$page===$key||$page===$key.'_edit';?><a class="dash-side-link <?=$active?'is-active':''?>" href="<?=h(url($key))?>"><span><?=h($icon)?></span><?=h($label)?></a><?php endforeach;?>
<div class="dash-side-foot">3DPrintHub · Quản trị theo vai trò</div></aside>
