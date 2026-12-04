<?php defined('APP_BOOTSTRAPPED')||exit;
$editMode=isset($product)&&$product;
<<<<<<< HEAD
$actionName=$adminMode?'admin_product_save':'vendor_product_save';
$pageName=$adminMode?'admin_product_edit':'vendor_product_edit';
$returnPage=$adminMode?'admin_products':'vendor_products';
?>
<form method="post" enctype="multipart/form-data" action="<?=h(url($pageName,$editMode?['id'=>$product['id']]:[]))?>" class="stack product-editor-form"><?php csrf_field();?><input type="hidden" name="action" value="<?=h($actionName)?>"><input type="hidden" name="id" value="<?=$editMode?(int)$product['id']:0?>">
<?php if($adminMode):?><label>Chọn gian hàng (đã duyệt)<select name="vendor_id" id="vendorSelect" required><option value="">-- Chọn shop --</option><?php foreach($vendors as $v):?><option value="<?=$v['id']?>" <?=($editMode&&(int)$product['vendor_id']===(int)$v['id'])?'selected':''?>><?=h($v['shop_name'])?></option><?php endforeach;?></select></label><?php endif;?>
<div class="market-form-row"><label>Tên sản phẩm<input name="name" required maxlength="200" minlength="3" value="<?=h($product['name']??'')?>" placeholder="Ví dụ: Cánh tay Robot 4 bậc"></label><label>Giá bán (VNĐ)<input type="number" name="price" min="1000" max="1000000000" step="1000" value="<?=h($product['price']??'')?>" required></label></div>
<div class="market-form-row"><label>Danh mục<select name="category_id" required><option value="">-- Chọn danh mục --</option><?php foreach($cats as $c):?><option value="<?=$c['id']?>" <?=($editMode&&(int)$product['category_id']===(int)$c['id'])?'selected':''?>><?=h($c['name'])?></option><?php endforeach;?></select></label><label>Vật liệu<select name="material_id" id="materialSelect" required><option value="">-- Chọn vật liệu --</option><?php foreach($materials as $m):?><option data-vendor="<?=$m['vendor_id']?>" value="<?=$m['id']?>" <?=($editMode&&(int)$product['material_id']===(int)$m['id'])?'selected':''?>><?=h($m['name'])?><?= $adminMode?' · '.h($m['shop_name']):'' ?></option><?php endforeach;?></select></label></div>
<div class="market-form-row"><label>Số lượng tồn kho<input type="number" name="stock" min="0" max="100000" required value="<?=h($product['stock']??0)?>"></label><label>Kích thước / Quy cách<input name="dimensions" maxlength="100" value="<?=h($product['dimensions']??'')?>" placeholder="180 × 120 × 210 mm"></label></div>
<label>Ảnh sản phẩm JPG/PNG/WEBP (tối đa 3MB)<input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
<?php if($editMode && !empty($product['image_path'])):?><div class="editor-preview"><img src="<?=h($product['image_path'])?>" alt="Ảnh hiện tại"><span>Ảnh đang sử dụng. Chọn ảnh mới để thay.</span></div><?php endif;?>
<div class="dashboard-actions"><button class="btn btn-primary btn-lg">LƯU SẢN PHẨM →</button><a class="btn btn-outline" href="<?=h(url($returnPage))?>">Hủy</a></div>
=======
$priceValue=$editMode?(string)(int)round((float)$product['price']):'';
$shipLimits=function_exists('admin_shipping_limits')?admin_shipping_limits():['weight_min'=>1,'weight_max'=>100000,'dim_min'=>1,'dim_max'=>300];
?>
<form method="post" enctype="multipart/form-data" action="<?=h(url('vendor_product_edit',$editMode?['id'=>$product['id']]:[]))?>" class="stack product-editor-form"><?php csrf_field();?><input type="hidden" name="action" value="vendor_product_save"><input type="hidden" name="id" value="<?=$editMode?(int)$product['id']:0?>">
<div class="market-form-row"><label>Tên sản phẩm<input name="name" required maxlength="200" minlength="3" value="<?=h($product['name']??'')?>" placeholder="Ví dụ: Cánh tay Robot 4 bậc"></label><label>Giá bán (VNĐ)<input type="number" name="price" min="1000" max="1000000000" step="1000" value="<?=h($priceValue)?>" required></label></div>
<div class="market-form-row"><label>Danh mục<select name="category_id" id="categorySelect" required><option value="">-- Chọn danh mục --</option><?php foreach($cats as $c):?><option value="<?=$c['id']?>" <?=($editMode&&(int)$product['category_id']===(int)$c['id'])?'selected':''?>><?=h($c['name'])?></option><?php endforeach;?><option value="new">+ Thêm danh mục mới…</option></select></label><label>Vật liệu<select name="material_id" id="materialSelect" required><option value="">-- Chọn vật liệu --</option><?php foreach($materials as $m):?><option data-vendor="<?=$m['vendor_id']?>" value="<?=$m['id']?>" <?=($editMode&&(int)$product['material_id']===(int)$m['id'])?'selected':''?>><?=h($m['name'])?></option><?php endforeach;?></select></label></div>
<label id="newCategoryField" hidden>Tên danh mục mới<input name="new_category_name" id="newCategoryInput" minlength="3" maxlength="120" placeholder="Ví dụ: Phụ kiện Cosplay, Đồ chơi STEM..."></label>
<div class="market-form-row"><label>Số lượng tồn kho<input type="number" name="stock" min="0" max="100000" required value="<?=h($product['stock']??0)?>"></label><label>Kích thước / Quy cách<input name="dimensions" maxlength="100" value="<?=h($product['dimensions']??'')?>" placeholder="180 × 120 × 210 mm"></label></div>
<label>Mô tả chi tiết sản phẩm (thông số lớp in, màu sắc, ứng dụng...)<textarea name="description" maxlength="5000" rows="3" placeholder="Mô tả độ chi tiết, loại nhựa sử dụng, thời gian chuẩn bị..."><?=h($product['description']??'')?></textarea></label>
<fieldset class="admin-form-fieldset"><legend>Thông số đóng gói vận chuyển (Viettel Post)</legend>
<div class="market-form-row-4">
<label>Khối lượng (gram)<input type="number" name="shipping_weight_grams" min="<?=$shipLimits['weight_min']?>" max="<?=$shipLimits['weight_max']?>" value="<?=h($product['shipping_weight_grams']??'')?>" placeholder="500"></label>
<label>Dài (cm)<input type="number" name="shipping_length_cm" min="<?=$shipLimits['dim_min']?>" max="<?=$shipLimits['dim_max']?>" value="<?=h($product['shipping_length_cm']??'')?>" placeholder="20"></label>
<label>Rộng (cm)<input type="number" name="shipping_width_cm" min="<?=$shipLimits['dim_min']?>" max="<?=$shipLimits['dim_max']?>" value="<?=h($product['shipping_width_cm']??'')?>" placeholder="15"></label>
<label>Cao (cm)<input type="number" name="shipping_height_cm" min="<?=$shipLimits['dim_min']?>" max="<?=$shipLimits['dim_max']?>" value="<?=h($product['shipping_height_cm']??'')?>" placeholder="10"></label>
</div>
</fieldset>
<label>Ảnh đại diện JPG/PNG/WEBP (tối đa 3MB)<input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
<label>Ảnh phụ thư viện (tùy chọn, tối đa 6 ảnh · 3MB/ảnh)<input type="file" name="gallery_images[]" accept="image/png,image/jpeg,image/webp" multiple></label>
<?php if($editMode && !empty($product['image_path'])):?><div class="editor-preview"><img src="<?=h($product['image_path'])?>" alt="Ảnh hiện tại"><span>Ảnh đang sử dụng. Chọn ảnh mới để thay.</span></div><?php endif;?>
<div class="dashboard-actions"><button class="btn btn-primary btn-lg">Lưu sản phẩm</button><a class="btn btn-outline" href="<?=h(url('vendor_products'))?>">Hủy</a></div>
>>>>>>> origin/Chi-Bao
</form>
