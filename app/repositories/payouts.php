<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function admin_pending_settlement_orders(int $limit = 100): array
{
    $limit = max(1, min(500, $limit));
    return dball(
        "SELECT o.id, o.order_code, o.payment_method, o.total_amount, v.shop_name
         FROM orders o JOIN vendors v ON v.id=o.vendor_id
         LEFT JOIN vendor_order_settlements s ON s.order_id=o.id
         LEFT JOIN vendor_earnings e ON e.order_id=o.id
         WHERE o.order_status='completed' AND o.payment_method IN ('cod','wallet')
           AND s.order_id IS NULL AND (e.status IS NULL OR e.status IN ('held','eligible'))
         ORDER BY o.id DESC LIMIT " . $limit
    );
}

function admin_pending_settlement_orders_paginated(int $page = 1, int $perPage = 25): array
{
    $fromSql = "FROM orders o JOIN vendors v ON v.id=o.vendor_id
                LEFT JOIN vendor_order_settlements s ON s.order_id=o.id
                LEFT JOIN vendor_earnings e ON e.order_id=o.id
                WHERE o.order_status='completed' AND o.payment_method IN ('cod','wallet')
                  AND s.order_id IS NULL AND (e.status IS NULL OR e.status IN ('held','eligible'))";
    return admin_paginate(
        "SELECT COUNT(*) $fromSql",
        "SELECT o.id, o.order_code, o.payment_method, o.total_amount, v.shop_name $fromSql ORDER BY o.id DESC",
        [],
        $page,
        $perPage
    );
}

function admin_payouts_paginated(array $filters = [], int $page = 1, int $perPage = 25): array
{
    $where = ['1=1'];
    $params = [];
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $like = admin_like_escape($q);
        if (ctype_digit($q)) {
            $where[] = "(p.id = ? OR v.shop_name LIKE ? ESCAPE '!' OR COALESCE(p.bank_name, '') LIKE ? ESCAPE '!' OR COALESCE(p.bank_account, '') LIKE ? ESCAPE '!' OR COALESCE(p.bank_holder, '') LIKE ? ESCAPE '!' OR COALESCE(p.bank_reference, '') LIKE ? ESCAPE '!')";
            array_push($params, (int)$q, $like, $like, $like, $like, $like);
        } else {
            $where[] = "(v.shop_name LIKE ? ESCAPE '!' OR COALESCE(p.bank_name, '') LIKE ? ESCAPE '!' OR COALESCE(p.bank_account, '') LIKE ? ESCAPE '!' OR COALESCE(p.bank_holder, '') LIKE ? ESCAPE '!' OR COALESCE(p.bank_reference, '') LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like, $like, $like);
        }
    }
    $status = trim((string)($filters['status'] ?? ''));
    if (in_array($status, ['pending', 'processing', 'paid', 'rejected'], true)) {
        $where[] = 'p.status = ?';
        $params[] = $status;
    }
    $whereSql = implode(' AND ', $where);
    $fromSql = 'FROM vendor_payouts p JOIN vendors v ON v.id=p.vendor_id';
    $countSql = "SELECT COUNT(*) $fromSql WHERE $whereSql";
    $dataSql = "SELECT p.*, v.shop_name $fromSql WHERE $whereSql ORDER BY FIELD(p.status,'processing','pending','paid','rejected'), p.id DESC";
    return admin_paginate($countSql, $dataSql, $params, $page, $perPage);
}

function admin_wallet_withdrawals_paginated(array $filters = [], int $page = 1, int $perPage = 25): array
{
    $where = ['1=1'];
    $params = [];
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $like = admin_like_escape($q);
        if (ctype_digit($q)) {
            $where[] = "(w.id = ? OR u.full_name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!' OR COALESCE(w.bank_name, '') LIKE ? ESCAPE '!' OR COALESCE(w.bank_account, '') LIKE ? ESCAPE '!' OR COALESCE(w.bank_holder, '') LIKE ? ESCAPE '!' OR COALESCE(w.bank_reference, '') LIKE ? ESCAPE '!')";
            array_push($params, (int)$q, $like, $like, $like, $like, $like, $like);
        } else {
            $where[] = "(u.full_name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!' OR COALESCE(w.bank_name, '') LIKE ? ESCAPE '!' OR COALESCE(w.bank_account, '') LIKE ? ESCAPE '!' OR COALESCE(w.bank_holder, '') LIKE ? ESCAPE '!' OR COALESCE(w.bank_reference, '') LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
    }
    $status = trim((string)($filters['status'] ?? ''));
    if (in_array($status, ['pending', 'processing', 'paid', 'rejected'], true)) {
        $where[] = 'w.status = ?';
        $params[] = $status;
    }
    $whereSql = implode(' AND ', $where);
    $fromSql = 'FROM wallet_withdrawals w JOIN users u ON u.id=w.user_id';
    $countSql = "SELECT COUNT(*) $fromSql WHERE $whereSql";
    $dataSql = "SELECT w.*, u.full_name, u.email $fromSql WHERE $whereSql ORDER BY FIELD(w.status,'processing','pending','paid','rejected'), w.id DESC";
    return admin_paginate($countSql, $dataSql, $params, $page, $perPage);
}

function admin_payout_find(int $id): ?array
{
    return dbone(
        'SELECT p.*, v.shop_name, h.full_name AS handler_name, h.email AS handler_email
         FROM vendor_payouts p
         JOIN vendors v ON v.id=p.vendor_id
         LEFT JOIN users h ON h.id=p.handled_by
         WHERE p.id = ?',
        [$id]
    );
}

function admin_wallet_withdrawal_find(int $id): ?array
{
    return dbone(
        'SELECT w.*, u.full_name, u.email, h.full_name AS handler_name, h.email AS handler_email
         FROM wallet_withdrawals w
         JOIN users u ON u.id=w.user_id
         LEFT JOIN users h ON h.id=w.handled_by
         WHERE w.id = ?',
        [$id]
    );
}
