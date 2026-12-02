<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function admin_categories_paginated(array $filters = [], int $page = 1, int $perPage = 25): array
{
    $where = ['1=1'];
    $params = [];
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $like = admin_like_escape($q);
        if (ctype_digit($q)) {
            $where[] = "(c.id = ? OR c.name LIKE ? ESCAPE '!' OR c.slug LIKE ? ESCAPE '!' OR COALESCE(c.description, '') LIKE ? ESCAPE '!')";
            array_push($params, (int)$q, $like, $like, $like);
        } else {
            $where[] = "(c.name LIKE ? ESCAPE '!' OR c.slug LIKE ? ESCAPE '!' OR COALESCE(c.description, '') LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like);
        }
    }
    $status = trim((string)($filters['status'] ?? ''));
    if ($status === 'active') {
        $where[] = 'c.status = 1';
    } elseif ($status === 'hidden') {
        $where[] = 'c.status = 0';
    }
    $whereSql = implode(' AND ', $where);
    $countSql = "SELECT COUNT(*) FROM categories c WHERE $whereSql";
    $dataSql = "SELECT c.*,
                COALESCE(SUM(CASE WHEN p.id IS NOT NULL AND p.deleted_at IS NULL THEN 1 ELSE 0 END), 0) AS product_count,
                COALESCE(SUM(CASE WHEN p.id IS NOT NULL AND p.deleted_at IS NULL THEN 1 ELSE 0 END), 0) AS active_products,
                COALESCE(SUM(CASE WHEN p.id IS NOT NULL AND p.deleted_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS deleted_products,
                COUNT(p.id) AS total_products
                FROM categories c
                LEFT JOIN products p ON p.category_id = c.id
                WHERE $whereSql
                GROUP BY c.id
                ORDER BY c.id ASC";
    return admin_paginate($countSql, $dataSql, $params, $page, $perPage);
}

function admin_category_find(int $id): ?array
{
    return dbone(
        'SELECT c.*,
                (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) AS total_products,
                (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.deleted_at IS NULL) AS active_products,
                (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.deleted_at IS NOT NULL) AS deleted_products
         FROM categories c WHERE c.id = ?',
        [$id]
    );
}

function admin_category_products(int $categoryId, int $limit = 50): array
{
    $limit = max(1, min(100, $limit));
    return dball(
        'SELECT p.id, p.name, p.price, p.stock, p.status, p.deleted_at, p.created_at, v.shop_name, m.name AS material_name, pi.image_path
         FROM products p
         JOIN vendors v ON v.id=p.vendor_id
         JOIN materials m ON m.id=p.material_id
         LEFT JOIN product_images pi ON pi.product_id=p.id
         WHERE p.category_id = ?
         ORDER BY p.id DESC LIMIT ' . $limit,
        [$categoryId]
    );
}

function admin_category_detail(int $id): ?array
{
    if ($id < 1) {
        return null;
    }
    $category = dbone(
        'SELECT c.*,
                (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS total_products,
                (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.deleted_at IS NULL) AS active_products,
                (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.deleted_at IS NULL AND p.status = "active") AS live_products,
                (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.deleted_at IS NOT NULL) AS deleted_products
         FROM categories c WHERE c.id = ?',
        [$id]
    );
    if (!$category) {
        return null;
    }
    $category['products'] = admin_category_products($id, 50);
    return $category;
}
