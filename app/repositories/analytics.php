<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED')||exit;
function admin_overview(): array {
 return ['users'=>(int)dbone('SELECT COUNT(*) n FROM users')['n'],'shops'=>(int)dbone('SELECT COUNT(*) n FROM vendors')['n'],'products'=>(int)dbone('SELECT COUNT(*) n FROM products WHERE deleted_at IS NULL')['n'],'orders'=>(int)dbone('SELECT COUNT(*) n FROM orders')['n'],'revenue'=>(float)dbone('SELECT COALESCE(SUM(total_amount),0) n FROM orders WHERE order_status="completed"')['n'],'pending_shops'=>(int)dbone('SELECT COUNT(*) n FROM vendors WHERE status="pending"')['n'],'pending_products'=>(int)dbone('SELECT COUNT(*) n FROM products WHERE status="pending" AND deleted_at IS NULL')['n']];
}
function revenue_series(string $period, string $selectedDate = ''): array
{
    $end = new DateTimeImmutable($selectedDate ?: 'today');
    $series = [];
    $start = null;

    if ($period === 'day') {
        for ($i = 13; $i >= 0; --$i) {
            $date = $end->modify('-'.$i.' days');
            $series[$date->format('Y-m-d')] = ['label'=>$date->format('d/m'),'revenue'=>0,'orders_count'=>0];
        }
        $start = $end->modify('-13 days')->format('Y-m-d').' 00:00:00';
        $rows = dball('SELECT DATE(COALESCE(completed_at,created_at)) label,
            COALESCE(SUM(total_amount),0) revenue, COUNT(*) orders_count
            FROM orders
            WHERE order_status="completed" AND COALESCE(completed_at,created_at)>=? AND COALESCE(completed_at,created_at)<=?
            GROUP BY label ORDER BY label', [$start, $end->format('Y-m-d').' 23:59:59']);
    } elseif ($period === 'week') {
        $monday = $end->modify('-'.($end->format('N') - 1).' days');
        for ($i = 11; $i >= 0; --$i) {
            $date = $monday->modify('-'.$i.' weeks');
            $series[$date->format('Y-m-d')] = ['label'=>'T'.$date->format('W'),'revenue'=>0,'orders_count'=>0];
        }
        $start = $monday->modify('-11 weeks')->format('Y-m-d').' 00:00:00';
        $rows = dball('SELECT DATE_SUB(DATE(COALESCE(completed_at,created_at)),INTERVAL WEEKDAY(COALESCE(completed_at,created_at)) DAY) label,
            COALESCE(SUM(total_amount),0) revenue, COUNT(*) orders_count
            FROM orders
            WHERE order_status="completed" AND COALESCE(completed_at,created_at)>=? AND COALESCE(completed_at,created_at)<=?
            GROUP BY label ORDER BY label', [$start, $end->format('Y-m-d').' 23:59:59']);
    } elseif ($period === 'quarter') {
        $quarterMonth = (int)(floor(((int)$end->format('n') - 1) / 3) * 3 + 1);
        $quarterStart = new DateTimeImmutable($end->format('Y').'-'.str_pad((string)$quarterMonth,2,'0',STR_PAD_LEFT).'-01');
        for ($i = 7; $i >= 0; --$i) {
            $date = $quarterStart->modify('-'.($i*3).' months');
            $quarter = (int)(floor(((int)$date->format('n') - 1) / 3) + 1);
            $series[$date->format('Y').'-Q'.$quarter] = ['label'=>'Q'.$quarter,'revenue'=>0,'orders_count'=>0];
        }
        $startYear = (int)$quarterStart->modify('-21 months')->format('Y');
        $start = $startYear.'-01-01 00:00:00';
        $rows = dball('SELECT CONCAT(YEAR(COALESCE(completed_at,created_at)),"-Q",QUARTER(COALESCE(completed_at,created_at))) label,
            COALESCE(SUM(total_amount),0) revenue, COUNT(*) orders_count
            FROM orders
            WHERE order_status="completed" AND COALESCE(completed_at,created_at)>=? AND COALESCE(completed_at,created_at)<=?
            GROUP BY label ORDER BY MIN(COALESCE(completed_at,created_at))', [$start, $end->format('Y-m-d').' 23:59:59']);
    } elseif ($period === 'year') {
        for ($i = 4; $i >= 0; --$i) {
            $year = (int)$end->format('Y') - $i;
            $series[(string)$year] = ['label'=>(string)$year,'revenue'=>0,'orders_count'=>0];
        }
        $start = ((int)$end->format('Y') - 4).'-01-01 00:00:00';
        $rows = dball('SELECT YEAR(COALESCE(completed_at,created_at)) label,
            COALESCE(SUM(total_amount),0) revenue, COUNT(*) orders_count
            FROM orders
            WHERE order_status="completed" AND COALESCE(completed_at,created_at)>=? AND COALESCE(completed_at,created_at)<=?
            GROUP BY label ORDER BY label', [$start, $end->format('Y-m-d').' 23:59:59']);
    } else {
        $monthStart = new DateTimeImmutable($end->format('Y-m-01'));
        for ($i = 11; $i >= 0; --$i) {
            $date = $monthStart->modify('-'.$i.' months');
            $series[$date->format('Y-m')] = ['label'=>'T'.$date->format('n'),'revenue'=>0,'orders_count'=>0];
        }
        $start = $monthStart->modify('-11 months')->format('Y-m-01').' 00:00:00';
        $rows = dball('SELECT DATE_FORMAT(COALESCE(completed_at,created_at),"%Y-%m") label,
            COALESCE(SUM(total_amount),0) revenue, COUNT(*) orders_count
            FROM orders
            WHERE order_status="completed" AND COALESCE(completed_at,created_at)>=? AND COALESCE(completed_at,created_at)<=?
            GROUP BY label ORDER BY label', [$start, $end->format('Y-m-d').' 23:59:59']);
    }

    foreach ($rows as $row) {
        $key = (string)$row['label'];
        if ($period === 'quarter') {
            if (isset($series[$key])) $series[$key]['revenue']=(float)$row['revenue'];
        } elseif (isset($series[$key])) {
            $series[$key]['revenue']=(float)$row['revenue'];
            $series[$key]['orders_count']=(int)$row['orders_count'];
        }
    }
    return array_values($series);
}

function revenue_period_totals(): array
{
    $rows = dbone('
        SELECT
            COALESCE(SUM(CASE
                WHEN COALESCE(completed_at, created_at) >= CURDATE()
                THEN total_amount ELSE 0 END), 0) AS revenue_day,
            COALESCE(SUM(CASE
                WHEN COALESCE(completed_at, created_at) >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
                THEN total_amount ELSE 0 END), 0) AS revenue_week,
            COALESCE(SUM(CASE
                WHEN COALESCE(completed_at, created_at) >= DATE_FORMAT(CURDATE(), "%Y-%m-01")
                THEN total_amount ELSE 0 END), 0) AS revenue_month,
            COALESCE(SUM(CASE
                WHEN COALESCE(completed_at, created_at) >= DATE_FORMAT(CURDATE(), "%Y-01-01")
                THEN total_amount ELSE 0 END), 0) AS revenue_year
        FROM orders
        WHERE order_status = "completed"
    ');

    return [
        'day' => (float) ($rows['revenue_day'] ?? 0),
        'week' => (float) ($rows['revenue_week'] ?? 0),
        'month' => (float) ($rows['revenue_month'] ?? 0),
        'year' => (float) ($rows['revenue_year'] ?? 0),
    ];
}

function quoted_php_sql_date(string $date): string
{
    return "'" . str_replace("'", "''", $date) . "'";
}

function admin_analytics_metrics(string $period, string $selectedDate = ''): array
{
    $end = new DateTimeImmutable($selectedDate ?: 'today');
    $endSql = $end->format('Y-m-d').' 23:59:59';
    $range = match ($period) {
        'day' => 'COALESCE(o.completed_at,o.created_at)>='.quoted_php_sql_date($end->format('Y-m-d').' 00:00:00').' AND COALESCE(o.completed_at,o.created_at)<='.quoted_php_sql_date($endSql),
        'week' => 'COALESCE(o.completed_at,o.created_at)>='.quoted_php_sql_date($end->modify('-'.($end->format('N') - 1).' days')->format('Y-m-d').' 00:00:00').' AND COALESCE(o.completed_at,o.created_at)<='.quoted_php_sql_date($endSql),
        'quarter' => 'COALESCE(o.completed_at,o.created_at)>='.quoted_php_sql_date($end->format('Y').'-'.str_pad((string)(((int)floor(((int)$end->format('n') - 1) / 3) * 3 + 1)),2,'0',STR_PAD_LEFT).'-01 00:00:00').' AND COALESCE(o.completed_at,o.created_at)<='.quoted_php_sql_date($endSql),
        'year' => 'COALESCE(o.completed_at,o.created_at)>='.quoted_php_sql_date($end->format('Y').'-01-01 00:00:00').' AND COALESCE(o.completed_at,o.created_at)<='.quoted_php_sql_date($endSql),
        default => 'COALESCE(o.completed_at,o.created_at)>='.quoted_php_sql_date($end->format('Y-m-01').' 00:00:00').' AND COALESCE(o.completed_at,o.created_at)<='.quoted_php_sql_date($endSql),
    };
    $customerRange = match ($period) {
        'day' => 'u.created_at>='.quoted_php_sql_date($end->format('Y-m-d').' 00:00:00').' AND u.created_at<='.quoted_php_sql_date($endSql),
        'week' => 'u.created_at>='.quoted_php_sql_date($end->modify('-'.($end->format('N') - 1).' days')->format('Y-m-d').' 00:00:00').' AND u.created_at<='.quoted_php_sql_date($endSql),
        'quarter' => 'u.created_at>='.quoted_php_sql_date($end->format('Y').'-'.str_pad((string)(((int)floor(((int)$end->format('n') - 1) / 3) * 3 + 1)),2,'0',STR_PAD_LEFT).'-01 00:00:00').' AND u.created_at<='.quoted_php_sql_date($endSql),
        'year' => 'u.created_at>='.quoted_php_sql_date($end->format('Y').'-01-01 00:00:00').' AND u.created_at<='.quoted_php_sql_date($endSql),
        default => 'u.created_at>='.quoted_php_sql_date($end->format('Y-m-01').' 00:00:00').' AND u.created_at<='.quoted_php_sql_date($endSql),
    };

    $orderMetrics = dbone('
        SELECT
            COALESCE(SUM(o.total_amount),0) revenue,
            COUNT(DISTINCT o.id) orders_count,
            COALESCE(SUM(oi.quantity),0) quantity
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id=o.id
        WHERE o.order_status="completed" AND '.$range
    ) ?: [];
    $customerCount = (int) dbone('
        SELECT COUNT(*) n
        FROM users u
        WHERE u.role="client" AND '.$customerRange
    )['n'];

    return [
        'revenue' => (float) ($orderMetrics['revenue'] ?? 0),
        'orders' => (int) ($orderMetrics['orders_count'] ?? 0),
        'quantity' => (int) ($orderMetrics['quantity'] ?? 0),
        'customers' => $customerCount,
    ];
}

function admin_customer_series(): array
{
    $now = new DateTimeImmutable('today');
    $series = [];
    for ($i = 13; $i >= 0; --$i) {
        $date = $now->modify('-'.$i.' days');
        $series[$date->format('Y-m-d')] = 0;
    }
    $rows = dball('
        SELECT DATE(created_at) period,COUNT(*) total
        FROM users
        WHERE role="client" AND created_at>=?
        GROUP BY period
        ORDER BY period', [array_key_first($series).' 00:00:00']);
    foreach ($rows as $row) {
        $period = (string) $row['period'];
        if (isset($series[$period])) $series[$period] = (int) $row['total'];
    }
    $result = [];
    foreach ($series as $key=>$value) $result[]=['label'=>date('d/m',strtotime($key)), 'total'=>$value];
    return $result;
}
function rank_shops(string $sort='revenue',bool $lowest=false): array {
 $column=['revenue'=>'revenue','orders'=>'orders_count','quantity'=>'qty'][$sort]??'revenue';$dir=$lowest?'ASC':'DESC';
 return dball('SELECT v.shop_name, COUNT(o.id) orders_count, COALESCE(SUM(o.total_amount),0) revenue, COALESCE(SUM(x.qty),0) qty FROM vendors v LEFT JOIN orders o ON o.vendor_id=v.id AND o.order_status="completed" LEFT JOIN (SELECT order_id,SUM(quantity) qty FROM order_items WHERE product_id IS NOT NULL GROUP BY order_id) x ON x.order_id=o.id WHERE v.status="approved" GROUP BY v.id,v.shop_name ORDER BY '.$column.' '.$dir.',v.shop_name LIMIT 8');
}
function rank_customers(): array {return dball('SELECT u.full_name,u.email,COUNT(o.id) orders_count,COALESCE(SUM(o.total_amount),0) revenue FROM users u JOIN orders o ON o.user_id=u.id AND o.order_status="completed" GROUP BY u.id,u.full_name,u.email ORDER BY revenue DESC,orders_count DESC LIMIT 8');}

function shop_owner_statistics(): array
{
    $summary = dbone('
        SELECT
            COUNT(*) AS total_shops,
            SUM(CASE WHEN status = "approved" THEN 1 ELSE 0 END) AS approved_shops,
            SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) AS pending_shops,
            SUM(CASE WHEN status = "rejected" THEN 1 ELSE 0 END) AS rejected_shops
        FROM vendors
    ') ?: [
        'total_shops' => 0,
        'approved_shops' => 0,
        'pending_shops' => 0,
        'rejected_shops' => 0,
    ];

    $productSummary = dbone('
        SELECT COUNT(*) AS total_products
        FROM products
        WHERE deleted_at IS NULL
    ') ?: ['total_products' => 0];

    $orderSummary = dbone('
        SELECT
            COUNT(*) AS total_orders,
            SUM(CASE WHEN order_status = "completed" THEN 1 ELSE 0 END) AS completed_orders,
            COALESCE(SUM(CASE WHEN order_status = "completed" THEN total_amount ELSE 0 END), 0) AS total_revenue
        FROM orders
    ') ?: ['total_orders' => 0, 'completed_orders' => 0, 'total_revenue' => 0];

    $shops = dball('
        SELECT
            v.id,
            v.shop_name,
            v.status AS shop_status,
            v.created_at AS shop_created_at,
            u.full_name AS owner_name,
            u.email AS owner_email,
            u.phone AS owner_phone,
            COALESCE(p.product_count, 0) AS product_count,
            COALESCE(p.active_products, 0) AS active_products,
            COALESCE(o.order_count, 0) AS order_count,
            COALESCE(o.completed_orders, 0) AS completed_orders,
            COALESCE(o.cancelled_orders, 0) AS cancelled_orders,
            COALESCE(o.revenue, 0) AS revenue
        FROM vendors v
        JOIN users u ON u.id = v.user_id
        LEFT JOIN (
            SELECT
                vendor_id,
                COUNT(*) AS product_count,
                SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) AS active_products
            FROM products
            WHERE deleted_at IS NULL
            GROUP BY vendor_id
        ) p ON p.vendor_id = v.id
        LEFT JOIN (
            SELECT
                vendor_id,
                COUNT(*) AS order_count,
                SUM(CASE WHEN order_status = "completed" THEN 1 ELSE 0 END) AS completed_orders,
                SUM(CASE WHEN order_status = "cancelled" THEN 1 ELSE 0 END) AS cancelled_orders,
                COALESCE(SUM(CASE WHEN order_status = "completed" THEN total_amount ELSE 0 END), 0) AS revenue
            FROM orders
            GROUP BY vendor_id
        ) o ON o.vendor_id = v.id
        ORDER BY revenue DESC, v.shop_name ASC
    ');

    return [
        'summary' => $summary,
        'productSummary' => $productSummary,
        'orderSummary' => $orderSummary,
        'shops' => $shops,
    ];
}
