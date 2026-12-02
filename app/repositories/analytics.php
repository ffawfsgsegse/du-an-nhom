<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED')||exit;
function admin_safe_count(string $sql): int {
 try { return (int)(dbone($sql)['n'] ?? 0); }
 catch (PDOException) { return 0; }
}
function admin_pending_counts(): array {
 return [
  'vendors' => admin_safe_count('SELECT COUNT(*) n FROM vendors WHERE status="pending"'),
  'products' => admin_safe_count('SELECT COUNT(*) n FROM products WHERE status="pending" AND deleted_at IS NULL'),
  'payouts' => admin_safe_count('SELECT COUNT(*) n FROM vendor_payouts WHERE status IN ("pending","processing")'),
  'withdrawals' => admin_safe_count('SELECT COUNT(*) n FROM wallet_withdrawals WHERE status IN ("pending","processing")'),
 ];
}
function admin_overview(): array {
 $pending = admin_pending_counts();
 return [
  'users'=>(int)dbone('SELECT COUNT(*) n FROM users')['n'],
  'shops'=>(int)dbone('SELECT COUNT(*) n FROM vendors')['n'],
  'products'=>(int)dbone('SELECT COUNT(*) n FROM products WHERE deleted_at IS NULL')['n'],
  'orders'=>(int)dbone('SELECT COUNT(*) n FROM orders')['n'],
  'revenue'=>(float)dbone('SELECT COALESCE(SUM(total_amount),0) n FROM orders WHERE order_status="completed"')['n'],
  'pending_shops'=>$pending['vendors'],
  'pending_products'=>$pending['products'],
  'pending_payouts'=>$pending['payouts'],
  'pending_withdrawals'=>$pending['withdrawals'],
 ];
}
/** Điều kiện ngày hoàn tất dùng chung cho các truy vấn có bí danh o. */
function admin_completed_date_filter(array $range): array
{
    $date = 'COALESCE(o.completed_at, o.created_at)';
    $conditions = '';
    $params = [];
    if (isset($range['from'])) {
        $conditions .= " AND $date >= ?";
        $params[] = $range['from'] . ' 00:00:00';
    }
    if (isset($range['to'])) {
        $conditions .= " AND $date <= ?";
        $params[] = $range['to'] . ' 23:59:59.999999';
    }
    return [$conditions, $params];
}

function admin_revenue_summary(array $range): array
{
    [$filter, $params] = admin_completed_date_filter($range);
    $row = dbone('SELECT COUNT(*) AS orders_count, COALESCE(SUM(o.total_amount), 0) AS revenue
        FROM orders o WHERE o.order_status = "completed"' . $filter, $params);
    $units = dbone('SELECT COALESCE(SUM(i.quantity), 0) AS units_sold
        FROM order_items i JOIN orders o ON o.id = i.order_id
        WHERE o.order_status = "completed"' . $filter, $params);
    return [
        'orders_count' => (int)($row['orders_count'] ?? 0),
        'revenue' => (float)($row['revenue'] ?? 0),
        'units_sold' => (int)($units['units_sold'] ?? 0),
    ];
}

function admin_today_sales(): array
{
    $date = 'COALESCE(o.completed_at, o.created_at)';
    $completed = dbone(
        "SELECT COUNT(*) AS completed_orders, COALESCE(SUM(o.total_amount), 0) AS revenue
         FROM orders o
         WHERE o.order_status = 'completed' AND DATE($date) = CURDATE()"
    );
    $units = dbone(
        "SELECT COALESCE(SUM(i.quantity), 0) AS units_sold
         FROM order_items i JOIN orders o ON o.id = i.order_id
         WHERE o.order_status = 'completed' AND DATE($date) = CURDATE()"
    );
    $created = dbone(
        "SELECT COUNT(*) AS new_orders,
                COALESCE(SUM(CASE WHEN o.order_status IN ('pending','printing','shipping') THEN o.total_amount ELSE 0 END), 0) AS pending_revenue
         FROM orders o
         WHERE o.order_status <> 'cancelled' AND DATE(o.created_at) = CURDATE()"
    );
    return [
        'date' => date('Y-m-d'),
        'revenue' => (float)($completed['revenue'] ?? 0),
        'completed_orders' => (int)($completed['completed_orders'] ?? 0),
        'units_sold' => (int)($units['units_sold'] ?? 0),
        'new_orders' => (int)($created['new_orders'] ?? 0),
        'pending_revenue' => (float)($created['pending_revenue'] ?? 0),
        'updated_at' => date('H:i:s'),
    ];
}

function revenue_series(string $period, array $range = []): array
{
    $date = 'COALESCE(o.completed_at, o.created_at)';
    $periods = [
        'hour' => ["DATE_FORMAT($date,'%H:00')", 24],
        'day' => ["DATE($date)", 31],
        'week' => ["YEARWEEK($date,3)", 53],
        'month' => ["DATE_FORMAT($date,'%Y-%m')", 24],
        'quarter' => ["CONCAT(YEAR($date),'-Q',QUARTER($date))", 16],
        'year' => ["YEAR($date)", 10],
    ];
    [$group, $limit] = $periods[$period] ?? $periods['month'];
    [$filter, $params] = admin_completed_date_filter($range);
    return array_reverse(dball('SELECT ' . $group . ' AS label,
            COALESCE(SUM(o.total_amount), 0) AS revenue, COUNT(*) AS orders_count
        FROM orders o WHERE o.order_status = "completed"' . $filter . '
        GROUP BY ' . $group . ' ORDER BY MIN(' . $date . ') DESC LIMIT ' . $limit, $params));
}

function rank_shops(string $sort = 'revenue', bool $lowest = false, array $range = []): array
{
    $column = ['revenue' => 'revenue', 'orders' => 'orders_count', 'quantity' => 'qty'][$sort] ?? 'revenue';
    $direction = $lowest ? 'ASC' : 'DESC';
    [$filter, $params] = admin_completed_date_filter($range);
    return dball('SELECT v.shop_name, COUNT(o.id) AS orders_count, COALESCE(SUM(o.total_amount), 0) AS revenue,
            COALESCE(SUM(x.qty), 0) AS qty
        FROM vendors v
        LEFT JOIN orders o ON o.vendor_id = v.id AND o.order_status = "completed"' . $filter . '
        LEFT JOIN (
            SELECT order_id, SUM(quantity) AS qty FROM order_items WHERE product_id IS NOT NULL GROUP BY order_id
        ) x ON x.order_id = o.id
        WHERE v.status = "approved"
        GROUP BY v.id, v.shop_name
        ORDER BY ' . $column . ' ' . $direction . ', v.shop_name, v.id LIMIT 8', $params);
}

function rank_customers(array $range = []): array
{
    [$filter, $params] = admin_completed_date_filter($range);
    return dball('SELECT u.full_name, u.email, COUNT(o.id) AS orders_count,
            COALESCE(SUM(o.total_amount), 0) AS revenue
        FROM users u JOIN orders o ON o.user_id = u.id AND o.order_status = "completed"' . $filter . '
        GROUP BY u.id, u.full_name, u.email
        ORDER BY revenue DESC, orders_count DESC, u.id LIMIT 8', $params);
}


/** Doanh thu theo tháng, gồm cả những tháng chưa có đơn hoàn tất. */
function admin_dashboard_revenue(DateTimeImmutable $now, int $months): array
{
    $month = $now->modify('first day of this month')->setTime(0, 0);
    $start = $month->modify('-' . ($months - 1) . ' months');
    $rows = array_column(revenue_series('month', [
        'from' => $start->format('Y-m-d'),
        'to' => $now->format('Y-m-d'),
    ]), null, 'label');

    $series = [];
    for ($index = 0; $index < $months; $index++) {
        $date = $start->modify("+$index months");
        $row = $rows[$date->format('Y-m')] ?? [];
        $series[] = [
            'label' => 'T' . $date->format('n'),
            'month' => $date->format('m/Y'),
            'revenue' => (float)($row['revenue'] ?? 0),
            'orders_count' => (int)($row['orders_count'] ?? 0),
        ];
    }
    return $series;
}
