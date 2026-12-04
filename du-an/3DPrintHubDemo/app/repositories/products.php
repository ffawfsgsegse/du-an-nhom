<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;
function categories(bool $active=true): array { return dball('SELECT * FROM categories'.($active?' WHERE status=1':'').' ORDER BY id ASC'); }
function public_products(int $cat=0,string $keyword='',int $limit=100): array {
 $where='p.status="active" AND p.deleted_at IS NULL AND v.status="approved" AND u.status=1 AND c.status=1';$args=[];
 if($cat>0){$where.=' AND p.category_id=?';$args[]=$cat;}
 if($keyword!==''){$where.=' AND (p.name LIKE ? OR v.shop_name LIKE ?)';$args[]='%'.$keyword.'%';$args[]='%'.$keyword.'%';}
 return dball('SELECT p.*,c.name category_name,v.shop_name,m.name material_name,pi.image_path FROM products p JOIN categories c ON c.id=p.category_id JOIN vendors v ON v.id=p.vendor_id JOIN users u ON u.id=v.user_id JOIN materials m ON m.id=p.material_id LEFT JOIN product_images pi ON pi.product_id=p.id WHERE '.$where.' ORDER BY p.id DESC LIMIT '.$limit,$args);
}
function public_products_paginated(int $cat=0,string $keyword='',int $page=1,int $perPage=12): array {
 $where='p.status="active" AND p.deleted_at IS NULL AND v.status="approved" AND u.status=1 AND c.status=1';$args=[];
 if($cat>0){$where.=' AND p.category_id=?';$args[]=$cat;}
 if($keyword!==''){$where.=' AND (p.name LIKE ? OR v.shop_name LIKE ?)';$args[]='%'.$keyword.'%';$args[]='%'.$keyword.'%';}
 $from='FROM products p JOIN categories c ON c.id=p.category_id JOIN vendors v ON v.id=p.vendor_id JOIN users u ON u.id=v.user_id JOIN materials m ON m.id=p.material_id';
 return admin_paginate(
  'SELECT COUNT(*) '.$from.' WHERE '.$where,
  'SELECT p.*,c.name category_name,v.shop_name,m.name material_name,pi.image_path '.$from.' LEFT JOIN product_images pi ON pi.product_id=p.id WHERE '.$where.' ORDER BY p.id DESC',
  $args, $page, $perPage
 );
}
function public_product(int $id): ?array {
 return dbone('SELECT p.*,c.name category_name,v.shop_name,v.address shop_address,m.name material_name,pi.image_path FROM products p JOIN categories c ON c.id=p.category_id JOIN vendors v ON v.id=p.vendor_id JOIN users u ON u.id=v.user_id JOIN materials m ON m.id=p.material_id LEFT JOIN product_images pi ON pi.product_id=p.id WHERE p.id=? AND p.status="active" AND p.deleted_at IS NULL AND v.status="approved" AND u.status=1',[$id]);
}
function vendor_products(int $vendor): array {return dball('SELECT p.*,c.name category_name,m.name material_name,pi.image_path FROM products p JOIN categories c ON c.id=p.category_id JOIN materials m ON m.id=p.material_id LEFT JOIN product_images pi ON pi.product_id=p.id WHERE p.vendor_id=? AND p.deleted_at IS NULL ORDER BY p.id DESC',[$vendor]);}
function all_products_admin(): array { return admin_products_paginated([], 1, 100)['rows']; }
function all_vendor_materials(): array {return dball('SELECT m.*,v.shop_name FROM materials m JOIN vendors v ON v.id=m.vendor_id WHERE m.status=1 AND v.status="approved" ORDER BY v.id,m.name');}

function admin_products_paginated(array $filters = [], int $page = 1, int $perPage = 25): array {
 $status = trim((string)($filters['status'] ?? ''));
 $trash = !empty($filters['trash']) || $status === 'trash';
 $where = [$trash ? 'p.deleted_at IS NOT NULL' : 'p.deleted_at IS NULL'];
 $params = [];
 $q = trim((string)($filters['q'] ?? ''));
 if ($q !== '') {
  $like = admin_like_escape($q);
  if (ctype_digit($q)) {
   $where[] = "(p.id = ? OR p.name LIKE ? ESCAPE '!' OR v.shop_name LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR m.name LIKE ? ESCAPE '!')";
   array_push($params, (int)$q, $like, $like, $like, $like);
  } else {
   $where[] = "(p.name LIKE ? ESCAPE '!' OR v.shop_name LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR m.name LIKE ? ESCAPE '!')";
   array_push($params, $like, $like, $like, $like);
  }
 }
 if (in_array($status, ['pending', 'active', 'hidden'], true)) {
  $where[] = 'p.status = ?';
  $params[] = $status;
 }
 $shop = filter_var($filters['shop'] ?? null, FILTER_VALIDATE_INT);
 if ($shop !== false && $shop > 0) {
  $where[] = 'v.id = ?';
  $params[] = (int)$shop;
 }
 $category = filter_var($filters['category'] ?? null, FILTER_VALIDATE_INT);
 if ($category !== false && $category > 0) {
  $where[] = 'c.id = ?';
  $params[] = (int)$category;
 }
 $whereSql = implode(' AND ', $where);
 $fromSql = 'FROM products p JOIN vendors v ON v.id=p.vendor_id JOIN categories c ON c.id=p.category_id JOIN materials m ON m.id=p.material_id';
 $orderSql = $trash ? 'p.deleted_at DESC, p.id DESC' : 'FIELD(p.status,"pending","active","hidden"), p.id DESC';
 if (!$trash) {
  $orderSql = match ($filters['sort'] ?? '') {
   'newest'=>'p.id DESC', 'name'=>'p.name ASC,p.id DESC', 'price'=>'p.price ASC,p.id DESC',
   'price-desc'=>'p.price DESC,p.id DESC', 'stock'=>'p.stock ASC,p.id DESC', default=>$orderSql
  };
 }
 $countSql = "SELECT COUNT(*) $fromSql WHERE $whereSql";
 $dataSql = "SELECT p.*, v.shop_name, c.name AS category_name, m.name AS material_name, pi.image_path $fromSql LEFT JOIN product_images pi ON pi.product_id=p.id WHERE $whereSql ORDER BY $orderSql";
 return admin_paginate($countSql, $dataSql, $params, $page, $perPage);
}

function admin_product_trash_count(): int {
 return (int)(dbone('SELECT COUNT(*) n FROM products WHERE deleted_at IS NOT NULL')['n'] ?? 0);
}

function admin_product_find(int $id, bool $includeDeleted = false): ?array {
 return dbone('SELECT p.*, v.shop_name, c.name AS category_name, m.name AS material_name, pi.image_path FROM products p JOIN vendors v ON v.id=p.vendor_id JOIN categories c ON c.id=p.category_id JOIN materials m ON m.id=p.material_id LEFT JOIN product_images pi ON pi.product_id=p.id WHERE p.id=?' . ($includeDeleted ? '' : ' AND p.deleted_at IS NULL'), [$id]);
}

function admin_product_filter_shops(): array {
 return dball('SELECT DISTINCT v.id, v.shop_name FROM vendors v JOIN products p ON p.vendor_id=v.id ORDER BY v.shop_name ASC');
}

function admin_product_filter_categories(): array {
 return dball('SELECT DISTINCT c.id, c.name FROM categories c JOIN products p ON p.category_id=c.id ORDER BY c.name ASC');
}

function admin_pending_products_preview(int $limit = 3): array {
 $limit = max(1, min(20, $limit));
 return dball('SELECT p.id, p.name, v.shop_name FROM products p JOIN vendors v ON v.id=p.vendor_id WHERE p.status="pending" AND p.deleted_at IS NULL ORDER BY p.id DESC LIMIT ' . $limit);
}

function admin_product_detail(int $id): ?array {
 if ($id < 1) {
  return null;
 }
 return dbone(
  'SELECT p.*,
          v.shop_name, v.address AS shop_address, v.status AS vendor_status,
          c.name AS category_name, c.slug AS category_slug, c.status AS category_status,
          m.name AS material_name, m.price_per_cm3 AS material_price_per_cm3, m.colors AS material_colors,
          pi.image_path,
          (SELECT COUNT(*) FROM order_items oi WHERE oi.product_id = p.id) AS order_items_count,
          (SELECT COUNT(DISTINCT oi.order_id) FROM order_items oi WHERE oi.product_id = p.id) AS orders_count,
          (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS reviews_count
   FROM products p
   JOIN vendors v ON v.id = p.vendor_id
   JOIN categories c ON c.id = p.category_id
   JOIN materials m ON m.id = p.material_id
   LEFT JOIN product_images pi ON pi.product_id = p.id
   WHERE p.id = ?',
  [$id]
 );
}

function active_product_variants(int $productId): array
{
    return dball('SELECT * FROM product_variants WHERE product_id=? AND active=1 ORDER BY price,id', [$productId]);
}

function product_variant_label(array $variant): string
{
    return $variant['material_name'] . ' · ' . $variant['color'] . ' · ' . $variant['size_label'];
}

/** Giỏ cũ dùng mã sản phẩm, giỏ có phân loại dùng mã sản phẩm_mã phân loại. */
function product_cart_ids(int|string $key): ?array
{
    if (!preg_match('/\A([1-9][0-9]{0,9})(?:_([1-9][0-9]{0,9}))?\z/', (string)$key, $matches)) {
        return null;
    }
    $productId = (int)$matches[1];
    $variantId = (int)($matches[2] ?? 0);
    return max($productId, $variantId) <= 2147483647 ? [$productId, $variantId] : null;
}
