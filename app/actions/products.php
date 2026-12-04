<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED')||exit;
<<<<<<< HEAD
=======
function product_category_slug(string $name): string {
 $map = ['a'=>'àáảãạăằắẳẵặâầấẩẫậ','e'=>'èéẻẽẹêềếểễệ','i'=>'ìíỉĩị','o'=>'òóỏõọôồốổỗộơờớởỡợ','u'=>'ùúủũụưừứửữự','y'=>'ỳýỷỹỵ','d'=>'đ'];
 $s = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
 foreach ($map as $ascii => $chars) {
  $s = preg_replace('/[' . $chars . ']/u', $ascii, $s) ?? $s;
 }
 $s = trim((string)preg_replace('/[^a-z0-9]+/', '-', $s), '-');
 return strlen($s) >= 3 ? substr($s, 0, 140) : 'danh-muc-' . bin2hex(random_bytes(3));
}
>>>>>>> origin/Chi-Bao
function product_action(string $action): void {
 global $pdo;
 $admin=str_starts_with($action,'admin_');
 if($admin)need_role('admin');else $seller=approved_vendor();
<<<<<<< HEAD
 $id=(int)($_POST['id']??0);
 // Sửa nhanh tồn kho của shop, không thay đổi trạng thái duyệt sản phẩm.
 if($action==='vendor_product_stock'){
  $id=positive_int($_POST['id']??0);
  $newStock=filter_var((string)($_POST['stock']??''),FILTER_VALIDATE_INT);
=======
 $rawPostId=$_POST['id']??0;
 $id=(is_string($rawPostId)||is_int($rawPostId))?(int)$rawPostId:0;
 // Sửa nhanh tồn kho của shop, không thay đổi trạng thái duyệt sản phẩm.
 if($action==='vendor_product_stock'){
  $rawId=$_POST['id']??0;
  if(!is_string($rawId)&&!is_int($rawId))throw new RuntimeException('Mã sản phẩm không hợp lệ.');
  $id=positive_int($rawId);
  $rawStock=$_POST['stock']??'';
  $newStock=(is_string($rawStock)||is_int($rawStock))?filter_var((string)$rawStock,FILTER_VALIDATE_INT):false;
>>>>>>> origin/Chi-Bao
  if($newStock===false||$newStock<0||$newStock>100000)throw new RuntimeException('Tồn kho phải nằm trong khoảng 0 đến 100.000.');
  $pdo->beginTransaction();
  try{
   $p=dbone('SELECT id FROM products WHERE id=? AND vendor_id=? AND deleted_at IS NULL FOR UPDATE',[$id,$seller['id']]);
   if(!$p)throw new RuntimeException('Không tìm thấy sản phẩm thuộc gian hàng của bạn.');
   execsql('UPDATE products SET stock=? WHERE id=? AND vendor_id=?',[$newStock,$id,$seller['id']]);
   $pdo->commit();flash('Đã cập nhật tồn kho. Trạng thái duyệt sản phẩm được giữ nguyên.');go('vendor_products');
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 }
 if(in_array($action,['vendor_product_delete','admin_product_delete'],true)){
<<<<<<< HEAD
  $p=dbone('SELECT * FROM products WHERE id=? AND deleted_at IS NULL',[$id]);
  if(!$p||(!$admin && (int)$p['vendor_id']!==(int)$seller['id']))throw new RuntimeException('Không tìm thấy sản phẩm có quyền quản lý.');
  execsql('UPDATE products SET deleted_at=NOW(),status="hidden" WHERE id=?',[$id]);flash('Đã xóa mềm sản phẩm. Dữ liệu đơn hàng được giữ lại.');go($admin?'admin_products':'vendor_products');
 }
 if(in_array($action,['admin_product_approve','admin_product_hide','vendor_product_hide'],true)){
  $p=dbone('SELECT * FROM products WHERE id=? AND deleted_at IS NULL',[$id]);
  if(!$p||(!$admin&&(int)$p['vendor_id']!==(int)$seller['id']))throw new RuntimeException('Không tìm thấy sản phẩm có quyền xử lý.');
  execsql('UPDATE products SET status=? WHERE id=?',[$action==='admin_product_approve'?'active':'hidden',$id]);flash('Đã cập nhật trạng thái sản phẩm.');go($admin?'admin_products':'vendor_products');
 }
 if(in_array($action,['vendor_product_save','admin_product_save'],true)){
  $vendor=$admin?positive_int($_POST['vendor_id']??0): (int)$seller['id'];
  $name=trim((string)($_POST['name']??''));$price=safe_price($_POST['price']??0);$stock=(int)($_POST['stock']??-1);$category=positive_int($_POST['category_id']??0);$material=positive_int($_POST['material_id']??0);$dimensions=trim((string)($_POST['dimensions']??''));
  if(strlen($name)<3||strlen($name)>200||$stock<0||$stock>100000||strlen($dimensions)>100)throw new RuntimeException('Tên, tồn kho hoặc kích thước không hợp lệ.');
  if(!dbone('SELECT id FROM vendors WHERE id=? AND status="approved"',[$vendor]))throw new RuntimeException('Gian hàng chưa được duyệt.');
  if(!dbone('SELECT id FROM categories WHERE id=? AND status=1',[$category]))throw new RuntimeException('Danh mục không hợp lệ.');
  if(!dbone('SELECT id FROM materials WHERE id=? AND vendor_id=? AND status=1',[$material,$vendor]))throw new RuntimeException('Vật liệu không thuộc gian hàng đã chọn.');
  if($id){$old=dbone('SELECT * FROM products WHERE id=? AND deleted_at IS NULL',[$id]);if(!$old||(!$admin&&(int)$old['vendor_id']!==(int)$vendor))throw new RuntimeException('Không được sửa sản phẩm của gian hàng khác.');}
  $image=upload_image();
  $pdo->beginTransaction();
  try{
   if($id){execsql('UPDATE products SET vendor_id=?,category_id=?,material_id=?,name=?,price=?,stock=?,dimensions=?,status=? WHERE id=?',[$vendor,$category,$material,$name,$price,$stock,$dimensions,$admin?'active':'pending',$id]);}
   else{execsql('INSERT INTO products(vendor_id,category_id,material_id,name,price,stock,dimensions,status) VALUES(?,?,?,?,?,?,?,?)',[$vendor,$category,$material,$name,$price,$stock,$dimensions,$admin?'active':'pending']);$id=(int)$pdo->lastInsertId();}
   if($image){execsql('INSERT INTO product_images(product_id,image_path) VALUES(?,?) ON DUPLICATE KEY UPDATE image_path=VALUES(image_path)',[$id,$image]);}
   $pdo->commit();flash($admin?'Đã lưu sản phẩm.':'Đã gửi sản phẩm chờ Admin duyệt.');go($admin?'admin_products':'vendor_products');
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($image && is_file(__DIR__.'/../../'.$image))unlink(__DIR__.'/../../'.$image);throw $e;}
=======
  $rawId=$_POST['id']??0;
  if(!is_string($rawId)&&!is_int($rawId))throw new RuntimeException('Mã sản phẩm không hợp lệ.');
  $id=positive_int($rawId);
  $p=dbone('SELECT * FROM products WHERE id=? AND deleted_at IS NULL',[$id]);
  if(!$p||(!$admin && (int)$p['vendor_id']!==(int)$seller['id']))throw new RuntimeException('Không tìm thấy sản phẩm có quyền quản lý.');
  execsql('UPDATE products SET deleted_at=NOW(),status="hidden" WHERE id=?',[$id]);flash('Đã xóa mềm sản phẩm. Dữ liệu đơn hàng được giữ lại.');
  if($admin&&is_string($_POST['return_to']??null)&&$_POST['return_to']==='detail')go('admin_product_detail',['id'=>$id]);
  go($admin?'admin_products':'vendor_products');
 }
 if($action==='admin_product_restore'){
  if(!$admin)throw new RuntimeException('Không có quyền khôi phục sản phẩm.');
  $rawId=$_POST['id']??0;
  if(!is_string($rawId)&&!is_int($rawId))throw new RuntimeException('Mã sản phẩm không hợp lệ.');
  $id=positive_int($rawId);
  $p=dbone('SELECT id,deleted_at FROM products WHERE id=?',[$id]);
  if(!$p)throw new RuntimeException('Không tìm thấy sản phẩm.');
  if($p['deleted_at']===null)throw new RuntimeException('Sản phẩm này chưa bị xóa mềm.');
  execsql('UPDATE products SET deleted_at=NULL,status="hidden" WHERE id=? AND deleted_at IS NOT NULL',[$id]);
  flash('Đã khôi phục sản phẩm ở trạng thái Đã ẩn.');
  if(is_string($_POST['return_to']??null)&&$_POST['return_to']==='detail')go('admin_product_detail',['id'=>$id]);
  go('admin_products');
 }
 if(in_array($action,['admin_product_approve','admin_product_hide','vendor_product_hide'],true)){
  $rawId=$_POST['id']??0;
  if(!is_string($rawId)&&!is_int($rawId))throw new RuntimeException('Mã sản phẩm không hợp lệ.');
  $id=positive_int($rawId);
  $p=dbone('SELECT * FROM products WHERE id=? AND deleted_at IS NULL',[$id]);
  if(!$p||(!$admin&&(int)$p['vendor_id']!==(int)$seller['id']))throw new RuntimeException('Không tìm thấy sản phẩm có quyền xử lý.');
  execsql('UPDATE products SET status=? WHERE id=?',[$action==='admin_product_approve'?'active':'hidden',$id]);flash('Đã cập nhật trạng thái sản phẩm.');
  if($admin&&is_string($_POST['return_to']??null)&&$_POST['return_to']==='detail')go('admin_product_detail',['id'=>$id]);
  go($admin?'admin_products':'vendor_products');
 }
 if(in_array($action,['vendor_product_save','admin_product_save'],true)){
  $rawId=$_POST['id']??'';
  if(is_int($rawId))$rawId=(string)$rawId;
  if(!is_string($rawId))throw new RuntimeException('Mã sản phẩm không hợp lệ.');
  $rawId=trim($rawId);
  if($rawId===''||$rawId==='0'){$id=0;}
  else{
   $parsedId=filter_var($rawId,FILTER_VALIDATE_INT);
   if($parsedId===false||$parsedId<1)throw new RuntimeException('Mã sản phẩm không hợp lệ.');
   $id=(int)$parsedId;
  }
  if($admin){
   $rawVendor=$_POST['vendor_id']??'';
   if(!is_string($rawVendor)&&!is_int($rawVendor))throw new RuntimeException('Gian hàng không hợp lệ.');
   $vendor=positive_int($rawVendor);
  }else{
   $vendor=(int)$seller['id'];
  }
  $rawName=$_POST['name']??'';
  if(!is_string($rawName))throw new RuntimeException('Tên sản phẩm không hợp lệ.');
  $name=trim($rawName);
  $rawPrice=$_POST['price']??'';
  if(!is_string($rawPrice)&&!is_int($rawPrice))throw new RuntimeException('Giá phải từ 1.000đ đến 1 tỷ đồng.');
  $price=safe_price($rawPrice);
  $stockRaw=$_POST['stock']??'';
  $stock=(is_string($stockRaw)||is_int($stockRaw))?filter_var((string)$stockRaw,FILTER_VALIDATE_INT):false;
  $rawCategory=$_POST['category_id']??'';
  $rawMaterial=$_POST['material_id']??'';
  if((!is_string($rawCategory)&&!is_int($rawCategory))||(!is_string($rawMaterial)&&!is_int($rawMaterial)))throw new RuntimeException('Danh mục hoặc vật liệu không hợp lệ.');
  $createCategory = trim((string)$rawCategory) === 'new';
  $newCategoryName = '';
  if ($createCategory) {
   $rawNewCat = $_POST['new_category_name'] ?? '';
   if (!is_string($rawNewCat)) throw new RuntimeException('Tên danh mục mới không hợp lệ.');
   $newCategoryName = trim($rawNewCat);
   if (utf8_len($newCategoryName) < 3 || utf8_len($newCategoryName) > 120) {
    throw new RuntimeException('Tên danh mục mới phải từ 3 đến 120 ký tự.');
   }
   $category = 0;
  } else {
   $category=positive_int($rawCategory);
  }
  $material=positive_int($rawMaterial);
  $rawDimensions=$_POST['dimensions']??'';
  if(!is_string($rawDimensions))throw new RuntimeException('Tên, tồn kho hoặc kích thước không hợp lệ.');
  $dimensions=trim($rawDimensions);
  $rawDescription=$_POST['description']??null;
  $hasDescription=is_string($rawDescription);
  $description=$hasDescription?trim($rawDescription):null;
  if($hasDescription && utf8_len((string)$description)>5000)throw new RuntimeException('Mô tả sản phẩm tối đa 5.000 ký tự.');
  $limits=function_exists('admin_shipping_limits')?admin_shipping_limits():['weight_min'=>1,'weight_max'=>100000,'dim_min'=>1,'dim_max'=>300];
  $shipFields=['shipping_weight_grams'=>$limits['weight_max'],'shipping_length_cm'=>$limits['dim_max'],'shipping_width_cm'=>$limits['dim_max'],'shipping_height_cm'=>$limits['dim_max']];
  $ship=[];
  foreach($shipFields as $field=>$maxVal){
   $rawVal=$_POST[$field]??'';
   if(is_int($rawVal))$rawVal=(string)$rawVal;
   if(!is_string($rawVal))throw new RuntimeException('Thông số đóng gói vận chuyển không hợp lệ.');
   $raw=trim($rawVal);
   $ship[$field]=$raw===''?null:positive_int($raw,$maxVal);
  }
  if(utf8_len($name)<3||utf8_len($name)>200||$stock===false||$stock<0||$stock>100000||utf8_len($dimensions)>100)throw new RuntimeException('Tên, tồn kho hoặc kích thước không hợp lệ.');
  $stock=(int)$stock;
  if(!dbone('SELECT id FROM vendors WHERE id=? AND status="approved"',[$vendor]))throw new RuntimeException('Gian hàng chưa được duyệt.');
  if(!$createCategory && !dbone('SELECT id FROM categories WHERE id=? AND status=1',[$category]))throw new RuntimeException('Danh mục không hợp lệ.');
  if(!dbone('SELECT id FROM materials WHERE id=? AND vendor_id=? AND status=1',[$material,$vendor]))throw new RuntimeException('Vật liệu không thuộc gian hàng đã chọn.');
  $old=null;
  if($id>0){
   $old=dbone('SELECT * FROM products WHERE id=? AND deleted_at IS NULL',[$id]);
   if(!$old)throw new RuntimeException('Không tìm thấy sản phẩm hoặc sản phẩm đã bị xóa mềm.');
   if(!$admin&&(int)$old['vendor_id']!==(int)$vendor)throw new RuntimeException('Không được sửa sản phẩm của gian hàng khác.');
  }
  if($admin){
   $statusInput=$_POST['status']??'';
   if(!is_string($statusInput))throw new RuntimeException('Trạng thái sản phẩm không hợp lệ.');
   $rawStatus=trim($statusInput);
   $allowedStatuses=function_exists('admin_status_options')?array_keys(admin_status_options('product')):['pending','active','hidden'];
   if($rawStatus===''){$saveStatus=$old?(string)$old['status']:'active';}
   elseif(!in_array($rawStatus,$allowedStatuses,true)){throw new RuntimeException('Trạng thái sản phẩm không hợp lệ.');}
   else{$saveStatus=$rawStatus;}
  }else{
   $saveStatus='pending';
  }
  $image=upload_image();
  $galleryPaths=[];
  if(!empty($_FILES['gallery_images']) && is_array($_FILES['gallery_images']['name'] ?? null)){
   $gFiles=$_FILES['gallery_images'];
   $gCount=min(6, count($gFiles['name']));
   $finfo=new finfo(FILEINFO_MIME_TYPE);
   for($gi=0;$gi<$gCount;$gi++){
    if(($gFiles['error'][$gi] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
    if($gFiles['error'][$gi]!==UPLOAD_ERR_OK || $gFiles['size'][$gi]<1 || $gFiles['size'][$gi]>3*1024*1024) throw new RuntimeException('Mỗi ảnh phụ phải nhỏ hơn 3MB.');
    $gMime=$finfo->file($gFiles['tmp_name'][$gi]);
    $gExt=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$gMime]??null;
    if(!$gExt || !getimagesize($gFiles['tmp_name'][$gi])) throw new RuntimeException('Ảnh phụ phải là JPG/PNG/WEBP hợp lệ.');
    $gRel='uploads/products/'.bin2hex(random_bytes(16)).'.'.$gExt;
    if(!move_uploaded_file($gFiles['tmp_name'][$gi],__DIR__.'/../../'.$gRel)) throw new RuntimeException('Không lưu được ảnh phụ.');
    $galleryPaths[]=$gRel;
   }
  }
  $pdo->beginTransaction();
  try{
   if ($createCategory) {
    $existingCat = dbone('SELECT id FROM categories WHERE LOWER(name)=LOWER(?) AND status=1 LIMIT 1', [$newCategoryName]);
    if ($existingCat) {
     $category = (int)$existingCat['id'];
    } else {
     $baseSlug = product_category_slug($newCategoryName);
     $slug = $baseSlug;
     for ($attempt = 2; dbone('SELECT id FROM categories WHERE slug=?', [$slug]); $attempt++) {
      $slug = substr($baseSlug, 0, 140) . '-' . $attempt;
     }
     execsql('INSERT INTO categories(name,slug,description,status) VALUES(?,?,"",1)', [$newCategoryName, $slug]);
     $category = (int)$pdo->lastInsertId();
    }
   }
   $saveDesc=$hasDescription?($description!==''?$description:null):($old['description']??null);
   if($id){execsql('UPDATE products SET vendor_id=?,category_id=?,material_id=?,name=?,price=?,stock=?,dimensions=?,description=?,shipping_weight_grams=?,shipping_length_cm=?,shipping_width_cm=?,shipping_height_cm=?,status=? WHERE id=?',[$vendor,$category,$material,$name,$price,$stock,$dimensions,$saveDesc,$ship['shipping_weight_grams'],$ship['shipping_length_cm'],$ship['shipping_width_cm'],$ship['shipping_height_cm'],$saveStatus,$id]);}
   else{execsql('INSERT INTO products(vendor_id,category_id,material_id,name,price,stock,dimensions,description,shipping_weight_grams,shipping_length_cm,shipping_width_cm,shipping_height_cm,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',[$vendor,$category,$material,$name,$price,$stock,$dimensions,$saveDesc,$ship['shipping_weight_grams'],$ship['shipping_length_cm'],$ship['shipping_width_cm'],$ship['shipping_height_cm'],$saveStatus]);$id=(int)$pdo->lastInsertId();}
   if($image){execsql('INSERT INTO product_images(product_id,image_path) VALUES(?,?) ON DUPLICATE KEY UPDATE image_path=VALUES(image_path)',[$id,$image]);}
   foreach($galleryPaths as $idx=>$gPath){
    execsql('INSERT INTO product_gallery_images(product_id,image_path,sort_order) VALUES(?,?,?)',[$id,$gPath,$idx]);
   }
   $pdo->commit();flash($admin?'Đã lưu sản phẩm.':'Đã gửi sản phẩm chờ Admin duyệt.');go($admin?'admin_products':'vendor_products');
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($image && is_file(__DIR__.'/../../'.$image))unlink(__DIR__.'/../../'.$image);foreach($galleryPaths as $gPath){if(is_file(__DIR__.'/../../'.$gPath))@unlink(__DIR__.'/../../'.$gPath);}throw $e;}
>>>>>>> origin/Chi-Bao
 }
 throw new RuntimeException('Thao tác sản phẩm không hợp lệ.');
}
