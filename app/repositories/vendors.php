<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function admin_vendors_paginated(array $filters = [], int $page = 1, int $perPage = 25): array
{
    $where = ['1=1'];
    $params = [];
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $like = admin_like_escape($q);
        if (ctype_digit($q)) {
            $where[] = "(v.id = ? OR v.shop_name LIKE ? ESCAPE '!' OR u.full_name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!' OR v.address LIKE ? ESCAPE '!' OR COALESCE(v.printer_capacity, '') LIKE ? ESCAPE '!')";
            array_push($params, (int)$q, $like, $like, $like, $like, $like);
        } else {
            $where[] = "(v.shop_name LIKE ? ESCAPE '!' OR u.full_name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!' OR v.address LIKE ? ESCAPE '!' OR COALESCE(v.printer_capacity, '') LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like, $like, $like);
        }
    }
    $status = trim((string)($filters['status'] ?? ''));
    if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
        $where[] = 'v.status = ?';
        $params[] = $status;
    }
    $whereSql = implode(' AND ', $where);
    $fromSql = 'FROM vendors v JOIN users u ON u.id=v.user_id';
    $countSql = "SELECT COUNT(*) $fromSql WHERE $whereSql";
    $dataSql = "SELECT v.*, u.full_name, u.email, u.role AS user_role, u.status AS user_status,
                (SELECT COUNT(*) FROM products p WHERE p.vendor_id = v.id AND p.deleted_at IS NULL) AS product_count,
                (SELECT COUNT(*) FROM orders o WHERE o.vendor_id = v.id) AS order_count,
                (SELECT COUNT(*) FROM materials m WHERE m.vendor_id = v.id) AS material_count,
                (SELECT COUNT(*) FROM products p2 WHERE p2.vendor_id = v.id) AS total_products,
                (SELECT COUNT(*) FROM custom_quotes cq WHERE cq.vendor_id = v.id) AS quote_count,
                (SELECT COUNT(*) FROM vendor_earnings ve WHERE ve.vendor_id = v.id) AS earning_count,
                (SELECT COUNT(*) FROM vendor_payouts vp WHERE vp.vendor_id = v.id) AS payout_count
                $fromSql WHERE $whereSql
                ORDER BY CASE v.status WHEN 'pending' THEN 1 WHEN 'approved' THEN 2 ELSE 3 END, v.id DESC";
    return admin_paginate($countSql, $dataSql, $params, $page, $perPage);
}

function admin_vendors_approved(): array
{
    return dball("SELECT * FROM vendors WHERE status='approved' ORDER BY shop_name ASC");
}

function admin_vendor_find(int $id): ?array
{
    if ($id < 1) {
        return null;
    }
    return dbone(
        'SELECT v.*, u.full_name, u.email, u.phone, u.role AS user_role, u.status AS user_status
         FROM vendors v JOIN users u ON u.id=v.user_id WHERE v.id = ?',
        [$id]
    );
}

function admin_vendor_eligible_users(): array
{
    return dball(
        "SELECT u.id, u.full_name, u.email, u.role
         FROM users u LEFT JOIN vendors v ON v.user_id=u.id
         WHERE v.id IS NULL AND u.role IN ('client','vendor') AND u.status = 1
         ORDER BY u.full_name ASC, u.id ASC"
    );
}

function admin_pending_vendors_preview(int $limit = 3): array
{
    $limit = max(1, min(20, $limit));
    return dball("SELECT v.id, v.shop_name, u.full_name FROM vendors v JOIN users u ON u.id=v.user_id WHERE v.status='pending' ORDER BY v.id DESC LIMIT " . $limit);
}

function admin_vendor_ref_counts(int $id): array
{
    if ($id < 1) {
        return [
            'materials' => 0,
            'products_total' => 0,
            'products_active' => 0,
            'products_deleted' => 0,
            'custom_quotes' => 0,
            'orders' => 0,
            'vendor_earnings' => 0,
            'vendor_payouts' => 0,
            'total_refs' => 0,
        ];
    }

    $matRow = dbone('SELECT COUNT(*) AS c FROM materials WHERE vendor_id = ?', [$id]);
    $prodRow = dbone(
        'SELECT COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END), 0) AS active_count,
                COALESCE(SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS deleted_count
         FROM products WHERE vendor_id = ?',
        [$id]
    );
    $quoteRow = dbone('SELECT COUNT(*) AS c FROM custom_quotes WHERE vendor_id = ?', [$id]);
    $orderRow = dbone('SELECT COUNT(*) AS c FROM orders WHERE vendor_id = ?', [$id]);
    $earnRow = dbone('SELECT COUNT(*) AS c FROM vendor_earnings WHERE vendor_id = ?', [$id]);
    $payoutRow = dbone('SELECT COUNT(*) AS c FROM vendor_payouts WHERE vendor_id = ?', [$id]);

    $materials = (int)($matRow['c'] ?? 0);
    $productsTotal = (int)($prodRow['total'] ?? 0);
    $productsActive = (int)($prodRow['active_count'] ?? 0);
    $productsDeleted = (int)($prodRow['deleted_count'] ?? 0);
    $customQuotes = (int)($quoteRow['c'] ?? 0);
    $orders = (int)($orderRow['c'] ?? 0);
    $vendorEarnings = (int)($earnRow['c'] ?? 0);
    $vendorPayouts = (int)($payoutRow['c'] ?? 0);

    return [
        'materials' => $materials,
        'products_total' => $productsTotal,
        'products_active' => $productsActive,
        'products_deleted' => $productsDeleted,
        'custom_quotes' => $customQuotes,
        'orders' => $orders,
        'vendor_earnings' => $vendorEarnings,
        'vendor_payouts' => $vendorPayouts,
        'total_refs' => $materials + $productsTotal + $customQuotes + $orders + $vendorEarnings + $vendorPayouts,
    ];
}

function admin_vendor_detail(int $id): ?array
{
    if ($id < 1) {
        return null;
    }
    $vendor = dbone(
        'SELECT v.*, u.full_name, u.email, u.phone, u.role AS user_role, u.status AS user_status, u.created_at AS user_created_at
         FROM vendors v JOIN users u ON u.id = v.user_id
         WHERE v.id = ?',
        [$id]
    );
    if (!$vendor) {
        return null;
    }

    $vendor['refs'] = admin_vendor_ref_counts($id);
    $vendor['materials'] = dball(
        'SELECT id, name, price_per_cm3, colors, status FROM materials WHERE vendor_id = ? ORDER BY id DESC',
        [$id]
    );
    $vendor['products'] = dball(
        'SELECT p.id, p.name, p.price, p.stock, p.status, p.deleted_at, p.created_at,
                c.name AS category_name, m.name AS material_name, pi.image_path
         FROM products p
         JOIN categories c ON c.id = p.category_id
         JOIN materials m ON m.id = p.material_id
         LEFT JOIN product_images pi ON pi.product_id = p.id
         WHERE p.vendor_id = ?
         ORDER BY p.id DESC
         LIMIT 50',
        [$id]
    );

    $orderStats = dbone(
        "SELECT COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN order_status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_orders,
                COALESCE(SUM(CASE WHEN order_status = 'completed' THEN total_amount ELSE 0 END), 0) AS completed_revenue
         FROM orders WHERE vendor_id = ?",
        [$id]
    );
    $earnStats = dbone(
        "SELECT COUNT(*) AS total_earnings,
                COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN net_amount ELSE 0 END), 0) AS net_total,
                COALESCE(SUM(CASE WHEN status = 'eligible' THEN net_amount ELSE 0 END), 0) AS eligible_amount,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN net_amount ELSE 0 END), 0) AS paid_amount
         FROM vendor_earnings WHERE vendor_id = ?",
        [$id]
    );
    $payoutStats = dbone(
        "SELECT COUNT(*) AS total_payouts,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) AS paid_payouts_amount
         FROM vendor_payouts WHERE vendor_id = ?",
        [$id]
    );

    $vendor['stats'] = [
        'total_orders' => (int)($orderStats['total_orders'] ?? 0),
        'completed_orders' => (int)($orderStats['completed_orders'] ?? 0),
        'completed_revenue' => (float)($orderStats['completed_revenue'] ?? 0),
        'total_earnings' => (int)($earnStats['total_earnings'] ?? 0),
        'net_total' => (float)($earnStats['net_total'] ?? 0),
        'eligible_amount' => (float)($earnStats['eligible_amount'] ?? 0),
        'paid_amount' => (float)($earnStats['paid_amount'] ?? 0),
        'total_payouts' => (int)($payoutStats['total_payouts'] ?? 0),
        'paid_payouts_amount' => (float)($payoutStats['paid_payouts_amount'] ?? 0),
    ];

    return $vendor;
}
