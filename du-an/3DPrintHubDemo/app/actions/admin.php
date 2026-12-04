<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED')||exit;
function admin_action(string $action): void {
 global $pdo;
 need_role('admin');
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
}
