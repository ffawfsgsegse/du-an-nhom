<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function admin_users_paginated(array $filters = [], int $page = 1, int $perPage = 25): array
{
    $where = ['1=1'];
    $params = [];
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $like = admin_like_escape($q);
        if (ctype_digit($q)) {
            $where[] = "(u.id = ? OR u.full_name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!' OR COALESCE(u.phone, '') LIKE ? ESCAPE '!' OR u.role LIKE ? ESCAPE '!')";
            array_push($params, (int)$q, $like, $like, $like, $like);
        } else {
            $where[] = "(u.full_name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!' OR COALESCE(u.phone, '') LIKE ? ESCAPE '!' OR u.role LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like, $like);
        }
    }
    $role = trim((string)($filters['role'] ?? ''));
    if (in_array($role, ['client', 'vendor', 'admin'], true)) {
        $where[] = 'u.role = ?';
        $params[] = $role;
    }
    $status = trim((string)($filters['status'] ?? ''));
    if ($status === 'active') {
        $where[] = 'u.status = 1';
    } elseif ($status === 'locked') {
        $where[] = 'u.status = 0';
    }
    $whereSql = implode(' AND ', $where);
    $countSql = "SELECT COUNT(*) FROM users u WHERE $whereSql";
    $dataSql = "SELECT u.id, u.full_name, u.email, u.phone, u.role, u.status, u.created_at,
                (SELECT COUNT(*) FROM vendors v WHERE v.user_id = u.id) AS vendor_count,
                (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count,
                (SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o WHERE o.user_id = u.id AND o.order_status = 'completed') AS total_spend,
                (
                    (SELECT COUNT(*) FROM vendors v WHERE v.user_id = u.id)
                    + (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id)
                    + (SELECT COUNT(*) FROM custom_quotes cq WHERE cq.user_id = u.id)
                    + (SELECT COUNT(*) FROM reviews r WHERE r.user_id = u.id)
                    + (SELECT COUNT(*) FROM wallet_accounts wa WHERE wa.user_id = u.id)
                    + (SELECT COUNT(*) FROM wallet_transactions wt WHERE wt.user_id = u.id)
                    + (SELECT COUNT(*) FROM wallet_topups wtop WHERE wtop.user_id = u.id)
                    + (SELECT COUNT(*) FROM wallet_withdrawals wwu WHERE wwu.user_id = u.id)
                    + (SELECT COUNT(*) FROM wallet_withdrawals wwh WHERE wwh.handled_by = u.id)
                    + (SELECT COUNT(*) FROM cod_collections cc WHERE cc.collected_by = u.id)
                    + (SELECT COUNT(*) FROM vendor_payouts vp WHERE vp.handled_by = u.id)
                    + (SELECT COUNT(*) FROM vendor_order_settlements vos WHERE vos.admin_id = u.id)
                ) AS ref_count
                FROM users u WHERE $whereSql ORDER BY u.id DESC";
    return admin_paginate($countSql, $dataSql, $params, $page, $perPage);
}

function admin_user_find(int $id): ?array
{
    if ($id < 1) {
        return null;
    }
    return dbone('SELECT id, full_name, email, phone, role, status, created_at FROM users WHERE id = ?', [$id]);
}

function admin_user_reference_counts(int $id): array
{
    if ($id < 1) {
        return [
            'vendors' => 0,
            'orders' => 0,
            'custom_quotes' => 0,
            'reviews' => 0,
            'wallet_accounts' => 0,
            'wallet_transactions' => 0,
            'wallet_topups' => 0,
            'wallet_withdrawals_user' => 0,
            'wallet_withdrawals_handled' => 0,
            'cod_collections' => 0,
            'vendor_payouts_handled' => 0,
            'vendor_order_settlements' => 0,
            'total' => 0,
        ];
    }

    $counts = [
        'vendors' => (int)(dbone('SELECT COUNT(*) AS c FROM vendors WHERE user_id = ?', [$id])['c'] ?? 0),
        'orders' => (int)(dbone('SELECT COUNT(*) AS c FROM orders WHERE user_id = ?', [$id])['c'] ?? 0),
        'custom_quotes' => (int)(dbone('SELECT COUNT(*) AS c FROM custom_quotes WHERE user_id = ?', [$id])['c'] ?? 0),
        'reviews' => (int)(dbone('SELECT COUNT(*) AS c FROM reviews WHERE user_id = ?', [$id])['c'] ?? 0),
        'wallet_accounts' => (int)(dbone('SELECT COUNT(*) AS c FROM wallet_accounts WHERE user_id = ?', [$id])['c'] ?? 0),
        'wallet_transactions' => (int)(dbone('SELECT COUNT(*) AS c FROM wallet_transactions WHERE user_id = ?', [$id])['c'] ?? 0),
        'wallet_topups' => (int)(dbone('SELECT COUNT(*) AS c FROM wallet_topups WHERE user_id = ?', [$id])['c'] ?? 0),
        'wallet_withdrawals_user' => (int)(dbone('SELECT COUNT(*) AS c FROM wallet_withdrawals WHERE user_id = ?', [$id])['c'] ?? 0),
        'wallet_withdrawals_handled' => (int)(dbone('SELECT COUNT(*) AS c FROM wallet_withdrawals WHERE handled_by = ?', [$id])['c'] ?? 0),
        'cod_collections' => (int)(dbone('SELECT COUNT(*) AS c FROM cod_collections WHERE collected_by = ?', [$id])['c'] ?? 0),
        'vendor_payouts_handled' => (int)(dbone('SELECT COUNT(*) AS c FROM vendor_payouts WHERE handled_by = ?', [$id])['c'] ?? 0),
        'vendor_order_settlements' => (int)(dbone('SELECT COUNT(*) AS c FROM vendor_order_settlements WHERE admin_id = ?', [$id])['c'] ?? 0),
    ];
    $counts['total'] = array_sum($counts);
    return $counts;
}

function admin_user_detail(int $id): ?array
{
    if ($id < 1) {
        return null;
    }
    $u = admin_user_find($id);
    if (!$u) {
        return null;
    }

    $u['refs'] = admin_user_reference_counts($id);
    $u['wallet'] = dbone('SELECT user_id, balance, created_at, updated_at FROM wallet_accounts WHERE user_id = ?', [$id]);
    $u['vendors'] = dball(
        'SELECT id, shop_name, address, status, created_at FROM vendors WHERE user_id = ? ORDER BY id DESC',
        [$id]
    );
    $u['recent_orders'] = dball(
        'SELECT o.id, o.order_code, o.total_amount, o.payment_method, o.order_status, o.created_at, v.shop_name
         FROM orders o JOIN vendors v ON v.id = o.vendor_id
         WHERE o.user_id = ?
         ORDER BY o.id DESC
         LIMIT 20',
        [$id]
    );
    $u['recent_withdrawals'] = dball(
        'SELECT id, amount, fee, transfer_amount, bank_name, status, created_at, resolved_at
         FROM wallet_withdrawals
         WHERE user_id = ?
         ORDER BY id DESC
         LIMIT 20',
        [$id]
    );
    $u['recent_transactions'] = dball(
        'SELECT id, direction, amount, balance_after, type, description, created_at
         FROM wallet_transactions
         WHERE user_id = ?
         ORDER BY id DESC
         LIMIT 20',
        [$id]
    );
    return $u;
}
