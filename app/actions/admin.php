<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED')||exit;
function admin_action(string $action): void {
 global $pdo;
 need_role('admin');
<<<<<<< HEAD
 if($action==='admin_vendor_review'){
  $id=positive_int($_POST['id']??0);$status=(string)($_POST['status']??'');if(!in_array($status,['approved','rejected'],true))throw new RuntimeException('Trạng thái duyệt không hợp lệ.');
  $pdo->beginTransaction();try{
   $v=dbone('SELECT * FROM vendors WHERE id=? FOR UPDATE',[$id]);if(!$v)throw new RuntimeException('Không tìm thấy gian hàng.');
   execsql('UPDATE vendors SET status=? WHERE id=?',[$status,$id]);
   if($status==='approved')execsql('UPDATE users SET role="vendor" WHERE id=? AND role="client"',[$v['user_id']]);
   $pdo->commit();flash('Đã cập nhật trạng thái gian hàng.');go('admin_vendors');
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 }
 if($action==='admin_user_toggle'){
  $id=positive_int($_POST['id']??0);$target=dbone('SELECT id,role,status FROM users WHERE id=?',[$id]);
  if(!$target||$target['role']==='admin'||$id===(int)user()['id'])throw new RuntimeException('Không thể thay đổi tài khoản Admin.');
  execsql('UPDATE users SET status=1-status WHERE id=?',[$id]);flash('Đã cập nhật tài khoản.');go('admin_users');
 }
 if($action==='admin_category_save'){
  $id=(int)($_POST['id']??0);$name=trim((string)($_POST['name']??''));$slug=strtolower(trim((string)($_POST['slug']??'')));$description=trim((string)($_POST['description']??''));
  if(strlen($name)<3||strlen($name)>120||!preg_match('/^[a-z0-9-]{3,150}$/',$slug))throw new RuntimeException('Tên danh mục hoặc slug không hợp lệ (slug: chữ thường, số, gạch nối).');
  if($id>0){execsql('UPDATE categories SET name=?,slug=?,description=? WHERE id=?',[$name,$slug,$description,$id]);}
  else execsql('INSERT INTO categories(name,slug,description,status) VALUES(?,?,?,1)',[$name,$slug,$description]);
  flash('Đã lưu danh mục.');go('admin_categories');
 }
 if($action==='admin_category_toggle'){
  $id=positive_int($_POST['id']??0);execsql('UPDATE categories SET status=1-status WHERE id=?',[$id]);flash('Đã cập nhật hiển thị danh mục.');go('admin_categories');
 }
=======
 if(str_starts_with($action,'admin_wallet_withdraw_')){wallet_withdraw_admin($action,(int)user()['id']);return;}
 if(str_starts_with($action,'admin_payout_')){payout_admin($action,(int)user()['id']);return;}
 $modularHandlers=[
  'admin_category_'=>[__DIR__.'/admin_categories.php','admin_category_action'],
  'admin_vendor_'  =>[__DIR__.'/admin_vendors.php','admin_vendor_action'],
  'admin_user_'    =>[__DIR__.'/admin_users.php','admin_user_action'],
  'admin_order_'   =>[__DIR__.'/admin_orders.php','admin_order_action'],
 ];
 foreach($modularHandlers as $prefix=>[$file,$fn]){
  if(str_starts_with($action,$prefix)&&is_file($file)){
   require_once $file;
   if(function_exists($fn)){$fn($action);return;}
  }
 }
 throw new RuntimeException('Thao tác quản trị không hợp lệ.');
>>>>>>> origin/Chi-Bao
}
