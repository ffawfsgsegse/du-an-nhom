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
    return dbone('SELECT COUNT(*) AS orders_count, COALESCE(SUM(o.total_amount), 0) AS revenue
        FROM orders o WHERE o.order_status = "completed"' . $filter, $params);
}

function revenue_series(string $period, array $range = []): array
{
    $date = 'COALESCE(o.completed_at, o.created_at)';
    $periods = [
        'day' => ["DATE($date)", 14],
        'week' => ["YEARWEEK($date,3)", 12],
        'month' => ["DATE_FORMAT($date,'%Y-%m')", 12],
        'quarter' => ["CONCAT(YEAR($date),'-Q',QUARTER($date))", 8],
        'year' => ["YEAR($date)", 5],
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
