<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED')||exit;
function customer_orders(int $uid): array {return dball('SELECT o.*,v.shop_name FROM orders o JOIN vendors v ON v.id=o.vendor_id WHERE o.user_id=? ORDER BY o.id DESC',[$uid]);}
<<<<<<< HEAD
function vendor_orders(int $vendor): array {return dball('SELECT o.*,u.full_name customer_name FROM orders o JOIN users u ON u.id=o.user_id WHERE o.vendor_id=? ORDER BY o.id DESC',[$vendor]);}
function order_items(int $order): array {return dball('SELECT oi.*,p.name product_name FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=? ORDER BY oi.id',[$order]);}
=======
function customer_orders_paginated(int $uid, int $page = 1, int $perPage = 10, array $filters = []): array {
 $where = 'o.user_id=?';
 $params = [$uid];
 $status = trim((string)($filters['status'] ?? ''));
 if (in_array($status, ['pending', 'printing', 'shipping', 'completed', 'cancelled'], true)) {
  $where .= ' AND o.order_status=?';
  $params[] = $status;
 }
 $q = trim((string)($filters['q'] ?? ''));
 if ($q !== '') {
  $like = admin_like_escape($q);
  $where .= " AND (o.order_code LIKE ? ESCAPE '!' OR v.shop_name LIKE ? ESCAPE '!')";
  $params[] = $like;
  $params[] = $like;
 }
 $from = "FROM orders o JOIN vendors v ON v.id=o.vendor_id WHERE $where";
 return admin_paginate("SELECT COUNT(*) $from", "SELECT o.*,v.shop_name $from ORDER BY o.id DESC", $params, $page, $perPage);
}
function customer_order_status_counts(int $uid): array {
 $counts = ['all' => 0, 'pending' => 0, 'printing' => 0, 'shipping' => 0, 'completed' => 0, 'cancelled' => 0];
 foreach (dball('SELECT order_status, COUNT(*) AS n FROM orders WHERE user_id=? GROUP BY order_status', [$uid]) as $row) {
  $st = (string)$row['order_status'];
  $n = (int)$row['n'];
  if (isset($counts[$st])) $counts[$st] = $n;
  $counts['all'] += $n;
 }
 return $counts;
}
function vendor_orders(int $vendor): array {return dball('SELECT o.*,u.full_name customer_name FROM orders o JOIN users u ON u.id=o.user_id WHERE o.vendor_id=? ORDER BY o.id DESC',[$vendor]);}
function order_items(int $order): array {return dball('SELECT oi.*,p.name product_name FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=? ORDER BY oi.id',[$order]);}

function admin_orders_paginated(array $filters = [], int $page = 1, int $perPage = 25): array {
 $where = ['1=1'];
 $params = [];
 $q = trim((string)($filters['q'] ?? ''));
 if ($q !== '') {
  $like = admin_like_escape($q);
  if (ctype_digit($q)) {
   $where[] = "(o.id = ? OR o.order_code LIKE ? ESCAPE '!' OR u.full_name LIKE ? ESCAPE '!' OR o.receiver_phone LIKE ? ESCAPE '!' OR o.receiver_name LIKE ? ESCAPE '!' OR v.shop_name LIKE ? ESCAPE '!')";
   array_push($params, (int)$q, $like, $like, $like, $like, $like);
  } else {
   $where[] = "(o.order_code LIKE ? ESCAPE '!' OR u.full_name LIKE ? ESCAPE '!' OR o.receiver_phone LIKE ? ESCAPE '!' OR o.receiver_name LIKE ? ESCAPE '!' OR v.shop_name LIKE ? ESCAPE '!')";
   array_push($params, $like, $like, $like, $like, $like);
  }
 }
 $status = trim((string)($filters['status'] ?? ''));
 if (in_array($status, ['pending', 'printing', 'shipping', 'completed', 'cancelled'], true)) {
  $where[] = 'o.order_status = ?';
  $params[] = $status;
 }
 $payment = trim((string)($filters['payment'] ?? ''));
 if (in_array($payment, ['cod', 'banking', 'wallet'], true)) {
  $where[] = 'o.payment_method = ?';
  $params[] = $payment;
 }
 $shop = filter_var($filters['shop'] ?? null, FILTER_VALIDATE_INT);
 if ($shop !== false && $shop > 0) {
  $where[] = 'v.id = ?';
  $params[] = (int)$shop;
 }
 foreach (['from'=>['>=',' 00:00:00'], 'to'=>['<=',' 23:59:59.999999']] as $dateKey=>[$operator,$time]) {
  if (isset($filters[$dateKey])) {
   $where[] = "o.created_at $operator ?";
   $params[] = $filters[$dateKey] . $time;
  }
 }
 $whereSql = implode(' AND ', $where);
 $fromSql = 'FROM orders o JOIN users u ON u.id=o.user_id JOIN vendors v ON v.id=o.vendor_id';
 $countSql = "SELECT COUNT(*) $fromSql WHERE $whereSql";
 $dataSql = "SELECT o.*, u.full_name AS customer_name, v.shop_name $fromSql WHERE $whereSql ORDER BY o.id DESC";
 return admin_paginate($countSql, $dataSql, $params, $page, $perPage);
}

function admin_dashboard_orders(int $page): array {
 return admin_paginate(
  'SELECT COUNT(*) FROM orders',
  'SELECT o.id, o.order_code, o.total_amount, o.order_status, o.created_at,
          u.full_name AS customer_name, v.shop_name
   FROM orders o JOIN users u ON u.id=o.user_id JOIN vendors v ON v.id=o.vendor_id
   ORDER BY o.created_at DESC, o.id DESC',
  [], $page, 5
 );
}

function admin_order_filter_shops(): array {
 return dball('SELECT DISTINCT v.id, v.shop_name FROM vendors v JOIN orders o ON o.vendor_id=v.id ORDER BY v.shop_name ASC');
}

function admin_order_find(int $id): ?array {
 return dbone('SELECT o.*, u.full_name AS customer_name, u.email AS customer_email, v.shop_name, v.user_id AS vendor_user_id FROM orders o JOIN users u ON u.id=o.user_id JOIN vendors v ON v.id=o.vendor_id WHERE o.id = ?', [$id]);
}

function admin_recent_orders(int $limit = 7): array {
 $limit = max(1, min(30, $limit));
 return dball('SELECT o.id, o.order_code, o.total_amount, o.order_status, o.created_at, u.full_name AS customer_name, v.shop_name FROM orders o JOIN users u ON u.id=o.user_id JOIN vendors v ON v.id=o.vendor_id ORDER BY o.id DESC LIMIT ' . $limit);
}

function admin_order_status_counts(): array {
 return dball('SELECT order_status, COUNT(*) n FROM orders GROUP BY order_status');
}
>>>>>>> origin/Chi-Bao
