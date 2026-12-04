<?php
 defined('APP_BOOTSTRAPPED') || exit;
 $v = approved_vendor();
 $rows = vendor_products((int)$v['id']);
 $materials = dball('SELECT * FROM materials WHERE vendor_id=? ORDER BY id DESC', [$v['id']]);
 $categoriesForFilter = []; $materialsForFilter = [];
 foreach ($rows as $row) {
     $categoriesForFilter[(int)$row['category_id']] = (string)$row['category_name'];
     $materialsForFilter[(int)$row['material_id']] = (string)$row['material_name'];
 }
 asort($categoriesForFilter); asort($materialsForFilter);
 $activeCount = count(array_filter($rows, static fn(array $r): bool => $r['status']==='active'));
 $pendingCount = count(array_filter($rows, static fn(array $r): bool => $r['status']==='pending'));
 $alertCount = count(array_filter($rows, static fn(array $r): bool => $r['status']==='active' && (int)$r['stock']<=5));
 $statusNames = ['active'=>'Đang bán','pending'=>'Chờ duyệt','hidden'=>'Đã ẩn'];
?>
<section class="container section page-top seller-portal"><div class="dash-layout">
 <?php require __DIR__.'/../partials/side_nav.php'; ?>
 <div class="dash-main">
  <div class="eyebrow">QUẢN LÝ KHO HÀNG</div>
  <div class="seller-heading"><div><h1 class="page-title">Sản phẩm <em>của shop</em></h1><p class="muted">Quản lý hàng in 3D, vật liệu và tồn kho theo gian hàng của bạn.</p></div><a class="btn btn-primary" href="<?=h(url('vendor_product_edit'))?>">+ Đăng sản phẩm mới</a></div>
  <div class="seller-mini-metrics"><div><span>Tổng sản phẩm</span><strong><?=count($rows)?></strong></div><div><span>Đang bán</span><strong><?=$activeCount?></strong></div><div><span>Chờ duyệt</span><strong><?=$pendingCount?></strong></div><div><span>Sắp hết / hết hàng</span><strong><?=$alertCount?></strong></div></div>
  <section class="panel seller-panel" data-seller-products>
   <div class="seller-panel-title"><h2>Danh sách sản phẩm</h2><span class="seller-result-count" data-seller-count>Hiển thị <?=count($rows)?>/<?=count($rows)?> sản phẩm</span></div>
   <div class="seller-filters" aria-label="Tìm kiếm và lọc sản phẩm">
    <label class="seller-filter-search">Tìm theo tên, mã hoặc vật liệu<input type="search" data-product-search placeholder="Nhập tên sản phẩm, #ID, vật liệu..."></label>
    <label>Trạng thái<select data-product-status><option value="">Tất cả</option><option value="active">Đang bán</option><option value="pending">Chờ duyệt</option><option value="hidden">Đã ẩn</option></select></label>
    <label>Danh mục<select data-product-category><option value="">Tất cả danh mục</option><?php foreach ($categoriesForFilter as $id=>$name): ?><option value="<?=$id?>"><?=h($name)?></option><?php endforeach;?></select></label>
    <label>Vật liệu<select data-product-material><option value="">Tất cả vật liệu</option><?php foreach ($materialsForFilter as $id=>$name): ?><option value="<?=$id?>"><?=h($name)?></option><?php endforeach;?></select></label>
    <label>Tồn kho<select data-product-stock><option value="">Tất cả</option><option value="out">Hết hàng (0)</option><option value="low">Sắp hết (1–5)</option><option value="ok">Còn nhiều (&gt;5)</option></select></label>
    <label>Giá tối thiểu (đ)<input type="number" data-product-min min="0" step="1000" placeholder="0"></label>
    <label>Giá tối đa (đ)<input type="number" data-product-max min="0" step="1000" placeholder="Không giới hạn"></label>
    <label>Sắp xếp<select data-product-sort><option value="newest">Mới nhất</option><option value="price_asc">Giá thấp → cao</option><option value="price_desc">Giá cao → thấp</option><option value="stock_asc">Tồn kho thấp → cao</option><option value="name">Tên A → Z</option></select></label>
    <button class="btn btn-outline btn-sm seller-reset-btn" type="button" data-product-reset>Đặt lại lọc</button>
   </div>
   <div class="table-wrap seller-table-wrap"><table class="seller-table"><thead><tr><th>Ảnh</th><th>Sản phẩm / Vật liệu</th><th>Giá</th><th>Tồn kho</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
    <tbody data-seller-product-rows>
    <?php foreach ($rows as $p): $stock=(int)$p['stock'];$id=(int)$p['id']; ?>
    <tr data-seller-product-row data-id="<?=$id?>" data-name="<?=h($p['name'])?>" data-search="<?=h('#'.$id.' '.$p['name'].' '.$p['category_name'].' '.$p['material_name'])?>" data-price="<?=h($p['price'])?>" data-stock="<?=$stock?>" data-status="<?=h($p['status'])?>" data-category="<?= (int)$p['category_id'] ?>" data-material="<?= (int)$p['material_id'] ?>">
     <td><div class="mini-thumb"><?php if (!empty($p['image_path'])): ?><img loading="lazy" src="<?=h($p['image_path'])?>" alt="Ảnh <?=h($p['name'])?>"><?php else: ?>⬡<?php endif; ?></div></td>
     <td class="seller-product-name"><strong><?=h($p['name'])?></strong><small>#<?=$id?> · <?=h($p['category_name'])?></small><small><?=h($p['material_name'])?><?php if (!empty($p['dimensions'])): ?> · <?=h($p['dimensions'])?><?php endif;?></small></td>
     <td><b><?=money($p['price'])?></b></td>
     <td><div class="seller-stock-chip <?=$stock===0?'is-out':($stock<=5?'is-low':'')?>"><?=$stock===0?'Hết hàng':'Còn '.$stock?></div>
      <form class="seller-stock-form" method="post" action="<?=h(url('vendor_products'))?>" title="Cập nhật tồn kho mà không gửi duyệt lại sản phẩm">
       <?php csrf_field(); ?><input type="hidden" name="action" value="vendor_product_stock"><input type="hidden" name="id" value="<?=$id?>"><label class="seller-visually-hidden" for="stock-<?=$id?>">Số lượng tồn kho <?=$id?></label><input id="stock-<?=$id?>" type="number" name="stock" min="0" max="100000" value="<?=$stock?>" required><button class="btn btn-outline btn-sm" type="submit">Lưu kho</button>
      </form>
     </td>
     <td><span class="seller-status-pill is-<?=h($p['status'])?>"><?=h($statusNames[$p['status']]??$p['status'])?></span></td>
<<<<<<< HEAD
     <td class="action-cell"><a class="btn btn-outline btn-sm" href="<?=h(url('vendor_product_edit',['id'=>$id]))?>">Sửa</a>
      <?php if ($p['status']!=='hidden'): ?><form method="post" action="<?=h(url('vendor_products'))?>"><?php csrf_field();?><input type="hidden" name="action" value="vendor_product_hide"><input type="hidden" name="id" value="<?=$id?>"><button class="btn btn-ghost btn-sm" type="submit">Ẩn</button></form><?php endif; ?>
      <form method="post" action="<?=h(url('vendor_products'))?>" data-confirm="Xóa mềm sản phẩm này? Lịch sử đơn hàng sẽ được giữ lại."><?php csrf_field();?><input type="hidden" name="action" value="vendor_product_delete"><input type="hidden" name="id" value="<?=$id?>"><button class="btn btn-ghost btn-sm" type="submit">Xóa</button></form>
=======
     <td class="action-cell"><a class="icon-btn icon-edit" href="<?=h(url('vendor_product_edit',['id'=>$id]))?>" title="Sửa sản phẩm" aria-label="Sửa <?=h($p['name'])?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.85 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg></a>
      <?php if ($p['status']!=='hidden'): ?><form method="post" action="<?=h(url('vendor_products'))?>"><?php csrf_field();?><input type="hidden" name="action" value="vendor_product_hide"><input type="hidden" name="id" value="<?=$id?>"><button class="icon-btn icon-hide" type="submit" title="Ẩn sản phẩm" aria-label="Ẩn <?=h($p['name'])?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg></button></form><?php endif; ?>
      <form method="post" action="<?=h(url('vendor_products'))?>" data-confirm="Xóa mềm sản phẩm này? Lịch sử đơn hàng sẽ được giữ lại."><?php csrf_field();?><input type="hidden" name="action" value="vendor_product_delete"><input type="hidden" name="id" value="<?=$id?>"><button class="icon-btn icon-delete" type="submit" title="Xóa sản phẩm" aria-label="Xóa <?=h($p['name'])?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg></button></form>
>>>>>>> origin/Chi-Bao
     </td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
<<<<<<< HEAD
=======
    <div data-product-pager></div>
>>>>>>> origin/Chi-Bao
    <p class="muted" data-product-no-results hidden>Không có sản phẩm khớp với bộ lọc. Hãy thử thay đổi điều kiện tìm kiếm.</p>
    <?php if (!$rows): ?><p class="muted">Chưa có sản phẩm. Hãy bấm “Đăng sản phẩm mới” để bắt đầu.</p><?php endif; ?>
  </section>
  <section class="panel seller-panel"><h2>Vật liệu của shop</h2>
   <?php if (!$materials): ?><p class="notice notice-info">Bạn cần tạo ít nhất một vật liệu trước khi đăng sản phẩm.</p><?php else: ?><p class="seller-help">Đơn giá vật liệu theo cm³. Bạn có thể thêm vật liệu mới bên dưới.</p><?php endif; ?>
   <div class="materials-tags"><?php foreach ($materials as $m): ?><span class="pill"><?=h($m['name'])?> (<?=money($m['price_per_cm3'])?> / cm³)</span><?php endforeach;?></div>
   <form method="post" action="<?=h(url('vendor_products'))?>" class="market-form-inline"><?php csrf_field();?><input type="hidden" name="action" value="vendor_material_add"><label>Tên vật liệu<input name="name" required maxlength="100" placeholder="PLA+, ABS, Resin..."></label><label>Đơn giá / cm³<input type="number" name="price_per_cm3" min="1000" step="1000" required placeholder="3000"></label><button class="btn btn-primary">+ Thêm vật liệu</button></form>
  </section>
  <?php if ($materials): ?>
   <section class="panel seller-panel"><h2>Ước tính chi phí vật liệu in 3D</h2><p class="seller-help">Công thức: thể tích (cm³) × đơn giá/cm³ × số lượng. Chưa bao gồm điện, nhân công, hao hụt và lợi nhuận.</p>
    <div class="seller-cost-tool" data-seller-cost><label>Vật liệu<select data-cost-material><?php foreach ($materials as $m): if (!(int)$m['status']) continue; ?><option value="<?=h($m['price_per_cm3'])?>"><?=h($m['name'])?> — <?=money($m['price_per_cm3'])?>/cm³</option><?php endforeach;?></select></label><label>Thể tích ước tính (cm³)<input data-cost-volume type="number" min="0.01" step="0.01" value="10"></label><label>Số lượng<input data-cost-qty type="number" min="1" max="10000" step="1" value="1"></label><output data-cost-result aria-live="polite">—</output></div>
   </section>
  <?php endif; ?>
 </div>
</div></section>
<script src="assets/js/vendor_portal.js" defer></script>
