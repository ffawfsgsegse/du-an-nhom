<<<<<<< HEAD
<?php defined('APP_BOOTSTRAPPED') || exit;
$adminMode = str_starts_with($page, 'admin_');
$links = $adminMode ? [
    ['admin_dashboard', '◈', 'Tổng quan'],
    ['admin_products', '▣', 'Quản lý sản phẩm'],
    ['admin_categories', '◧', 'Danh mục'],
    ['admin_vendors', '♜', 'Gian hàng'],
    ['admin_users', '♙', 'Người dùng'],
    ['admin_orders', '▤', 'Đơn hàng'],
    ['admin_analytics', '▥', 'Thống kê doanh thu'],
    ['admin_shop_stats', '♛', 'Thống kê chủ shop']
] : [['vendor_dashboard', '◈', 'Tổng quan'], ['vendor_products', '▣', 'Sản phẩm / vật liệu'], ['vendor_orders', '▤', 'Đơn hàng'], ['vendor_earnings', '₫', 'Doanh thu & Đối soát'], ['vendor_policies', '§', 'Chính sách gian hàng'], ['vendor_profile', '⚙', 'Hồ sơ gian hàng']];
?>
<aside class="panel dash-sidebar">
    <div class="dash-side-header">✦ <?= $adminMode ? 'ADMIN CONTROL' : 'KÊNH NGƯỜI BÁN' ?></div>
    <?php foreach ($links as [$key, $icon, $label]): ?><a class="dash-side-link <?= ($page === $key || ($page === $key . '_edit')) ? 'is-active' : '' ?>" href="<?= h(url($key)) ?>"><span><?= h($icon) ?></span><?= h($label) ?></a><?php endforeach; ?>
    <div class="dash-side-foot">3DPrintHub · Quản trị theo vai trò</div>
</aside>
=======
<?php defined('APP_BOOTSTRAPPED')||exit;
$links=[['vendor_dashboard','◈','Tổng quan'],['vendor_products','▣','Sản phẩm / vật liệu'],['vendor_orders','▤','Đơn hàng'],['vendor_quotes','⬡','Báo giá in 3D'],['messages','✉','Tin nhắn khách']];
?>
<aside class="panel dash-sidebar"><div class="dash-side-header">✦ KÊNH NGƯỜI BÁN</div>
<?php foreach($links as [$key,$icon,$label]):$active=$page===$key||$page===$key.'_edit';?><a class="dash-side-link <?=$active?'is-active':''?>" href="<?=h(url($key))?>"><span><?=h($icon)?></span><?=h($label)?></a><?php endforeach;?>
<div class="dash-side-foot">3DPrintHub · Quản trị theo vai trò</div></aside>
>>>>>>> origin/Chi-Bao
