<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

/**
 * Các truy vấn tổng quan chỉ lấy dữ liệu của gian hàng đang đăng nhập.
 * Không dùng số liệu mẫu và không cộng đơn đã hủy/chưa hoàn tất vào doanh thu.
 */
function vendor_dashboard_insights(int $vendorId): array
{
    $products = dbone('SELECT COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN status="active" THEN 1 ELSE 0 END),0) AS active_count,
        COALESCE(SUM(CASE WHEN status="pending" THEN 1 ELSE 0 END),0) AS pending_count,
        COALESCE(SUM(CASE WHEN status="active" AND stock=0 THEN 1 ELSE 0 END),0) AS out_count,
        COALESCE(SUM(CASE WHEN status="active" AND stock BETWEEN 1 AND 5 THEN 1 ELSE 0 END),0) AS low_count
        FROM products WHERE vendor_id=? AND deleted_at IS NULL', [$vendorId]) ?: [];

    $orders = dbone('SELECT COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN order_status="pending" THEN 1 ELSE 0 END),0) AS pending_count,
        COALESCE(SUM(CASE WHEN order_status="printing" THEN 1 ELSE 0 END),0) AS printing_count,
        COALESCE(SUM(CASE WHEN order_status="shipping" THEN 1 ELSE 0 END),0) AS shipping_count,
        COALESCE(SUM(CASE WHEN order_status="completed" THEN 1 ELSE 0 END),0) AS completed_count,
<<<<<<< HEAD
        COALESCE(SUM(CASE WHEN order_status="cancelled" THEN 1 ELSE 0 END),0) AS cancelled_count,
=======
>>>>>>> origin/Chi-Bao
        COALESCE(SUM(CASE WHEN order_status="completed" THEN total_amount ELSE 0 END),0) AS revenue_total,
        COALESCE(SUM(CASE WHEN order_status="completed" AND
            COALESCE(completed_at,created_at)>=DATE_FORMAT(CURRENT_DATE(),"%Y-%m-01")
            THEN total_amount ELSE 0 END),0) AS revenue_month
        FROM orders WHERE vendor_id=?', [$vendorId]) ?: [];

<<<<<<< HEAD
=======
    // Điền tháng không có doanh thu bằng 0, để biểu đồ luôn đủ 6 tháng.
    $firstMonth = new DateTimeImmutable('first day of this month');
    $months = [];
    for ($i = 5; $i >= 0; --$i) {
        $date = $firstMonth->modify('-'.$i.' months');
        $months[$date->format('Y-m')] = [
            'key' => $date->format('Y-m'), 'label' => 'T'.$date->format('n'), 'total' => 0,
        ];
    }
    $rawMonths = dball('SELECT DATE_FORMAT(COALESCE(completed_at,created_at),"%Y-%m") AS period,
        COALESCE(SUM(total_amount),0) AS total FROM orders
        WHERE vendor_id=? AND order_status="completed"
          AND COALESCE(completed_at,created_at)>=?
        GROUP BY period ORDER BY period ASC', [$vendorId, array_key_first($months).'-01']);
    foreach ($rawMonths as $row) {
        $period = (string) $row['period'];
        if (isset($months[$period])) $months[$period]['total'] = (float) $row['total'];
    }

>>>>>>> origin/Chi-Bao
    $lowStock = dball('SELECT id,name,stock,status FROM products
        WHERE vendor_id=? AND deleted_at IS NULL AND status="active" AND stock<=5
        ORDER BY stock ASC,id DESC LIMIT 6', [$vendorId]);
    $recentOrders = dball('SELECT o.id,o.order_code,o.total_amount,o.order_status,o.created_at,
        u.full_name AS customer_name FROM orders o JOIN users u ON u.id=o.user_id
        WHERE o.vendor_id=? ORDER BY o.created_at DESC,o.id DESC LIMIT 6', [$vendorId]);

    return [
        'products' => $products,
        'orders' => $orders,
<<<<<<< HEAD
=======
        'months' => array_values($months),
>>>>>>> origin/Chi-Bao
        'best' => vendor_ranked_products($vendorId, false),
        'slow' => vendor_ranked_products($vendorId, true),
        'low_stock' => $lowStock,
        'recent' => $recentOrders,
    ];
}

<<<<<<< HEAD
function vendor_revenue_period_totals(int $vendorId, int $categoryId = 0): array
{
    $categoryFilter = $categoryId > 0
        ? ' AND EXISTS (SELECT 1 FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=o.id AND p.category_id='.$categoryId.')'
        : '';
    $categoryRevenue = $categoryId > 0
        ? '(SELECT COALESCE(SUM(oi.unit_price*oi.quantity),0) FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=o.id AND p.category_id='.$categoryId.')'
        : 'o.total_amount';

    $rows = dbone('
        SELECT
            COALESCE(SUM(CASE WHEN COALESCE(o.completed_at,o.created_at)>=CURDATE() THEN '.$categoryRevenue.' ELSE 0 END),0) AS revenue_day,
            COALESCE(SUM(CASE WHEN COALESCE(o.completed_at,o.created_at)>=DATE_SUB(CURDATE(),INTERVAL WEEKDAY(CURDATE()) DAY) THEN '.$categoryRevenue.' ELSE 0 END),0) AS revenue_week,
            COALESCE(SUM(CASE WHEN COALESCE(o.completed_at,o.created_at)>=DATE_FORMAT(CURDATE(),"%Y-%m-01") THEN '.$categoryRevenue.' ELSE 0 END),0) AS revenue_month,
            COALESCE(SUM(CASE WHEN COALESCE(o.completed_at,o.created_at)>=MAKEDATE(YEAR(CURDATE()),1)+INTERVAL (QUARTER(CURDATE())-1)*3 MONTH THEN '.$categoryRevenue.' ELSE 0 END),0) AS revenue_quarter,
            COALESCE(SUM(CASE WHEN COALESCE(o.completed_at,o.created_at)>=DATE_FORMAT(CURDATE(),"%Y-01-01") THEN '.$categoryRevenue.' ELSE 0 END),0) AS revenue_year
        FROM orders o
        WHERE o.vendor_id=? AND o.order_status="completed"'.$categoryFilter.'
    ', [$vendorId]) ?: [];

    return [
        'day' => (float) ($rows['revenue_day'] ?? 0),
        'week' => (float) ($rows['revenue_week'] ?? 0),
        'month' => (float) ($rows['revenue_month'] ?? 0),
        'quarter' => (float) ($rows['revenue_quarter'] ?? 0),
        'year' => (float) ($rows['revenue_year'] ?? 0),
    ];
}

function vendor_revenue_series(int $vendorId, string $period, int $categoryId = 0, string $selectedDate = ''): array
{
    $now = new DateTimeImmutable($selectedDate ?: 'today');
    $series = [];
    $categoryJoin = '';
    $categoryWhere = '';
    $revenueExpression = 'COALESCE(SUM(o.total_amount),0)';
    if ($categoryId > 0) {
        $categoryJoin = ' JOIN order_items oi ON oi.order_id=o.id JOIN products p ON p.id=oi.product_id';
        $categoryWhere = ' AND p.category_id=?';
        $revenueExpression = 'COALESCE(SUM(oi.unit_price*oi.quantity),0)';
    }

    if ($period === 'day') {
        for ($i = 13; $i >= 0; --$i) {
            $date = $now->modify('-'.$i.' days');
            $series[$date->format('Y-m-d')] = ['key' => $date->format('Y-m-d'), 'label' => $date->format('d/m'), 'total' => 0];
        }
        $raw = dball('SELECT DATE(COALESCE(o.completed_at,o.created_at)) AS period,'.$revenueExpression.' AS total
            FROM orders o'.$categoryJoin.'
            WHERE o.vendor_id=? AND o.order_status="completed" AND COALESCE(o.completed_at,o.created_at)>=?'.$categoryWhere.'
            GROUP BY period ORDER BY period', $categoryId > 0
                ? [$vendorId, array_key_first($series), $categoryId]
                : [$vendorId, array_key_first($series)]);
    } elseif ($period === 'week') {
        $monday = $now->modify('-'.($now->format('N') - 1).' days');
        for ($i = 11; $i >= 0; --$i) {
            $date = $monday->modify('-'.$i.' weeks');
            $series[$date->format('Y-m-d')] = ['key' => $date->format('Y-m-d'), 'label' => 'T'.$date->format('W'), 'total' => 0];
        }
        $raw = dball('SELECT DATE_SUB(DATE(COALESCE(o.completed_at,o.created_at)),INTERVAL WEEKDAY(COALESCE(o.completed_at,o.created_at)) DAY) AS period,'.$revenueExpression.' AS total
            FROM orders o'.$categoryJoin.'
            WHERE o.vendor_id=? AND o.order_status="completed" AND COALESCE(o.completed_at,o.created_at)>=?'.$categoryWhere.'
            GROUP BY period ORDER BY period', $categoryId > 0
                ? [$vendorId, $monday->modify('-11 weeks')->format('Y-m-d').' 00:00:00', $categoryId]
                : [$vendorId, $monday->modify('-11 weeks')->format('Y-m-d').' 00:00:00']);
    } elseif ($period === 'quarter') {
        $quarterMonth = (int)(floor(((int)$now->format('n') - 1) / 3) * 3 + 1);
        $quarterStart = new DateTimeImmutable($now->format('Y').'-'.str_pad((string)$quarterMonth,2,'0',STR_PAD_LEFT).'-01');
        for ($i = 7; $i >= 0; --$i) {
            $date = $quarterStart->modify('-'.($i*3).' months');
            $quarter = (int)(floor(((int)$date->format('n') - 1) / 3) + 1);
            $series[$date->format('Y').'-Q'.$quarter] = ['key'=>$date->format('Y').'-Q'.$quarter,'label'=>'Q'.$quarter,'total'=>0];
        }
        $start = $quarterStart->modify('-21 months')->format('Y-m-d').' 00:00:00';
        $raw = dball('SELECT CONCAT(YEAR(COALESCE(o.completed_at,o.created_at)),"-Q",QUARTER(COALESCE(o.completed_at,o.created_at))) AS period,'.$revenueExpression.' AS total
            FROM orders o'.$categoryJoin.'
            WHERE o.vendor_id=? AND o.order_status="completed" AND COALESCE(o.completed_at,o.created_at)>=?'.$categoryWhere.'
            GROUP BY period ORDER BY period', $categoryId > 0
                ? [$vendorId, $start, $categoryId]
                : [$vendorId, $start]);
    } elseif ($period === 'year') {
        for ($i = 4; $i >= 0; --$i) {
            $year = (int) $now->format('Y') - $i;
            $series[(string)$year] = ['key' => (string)$year, 'label' => (string)$year, 'total' => 0];
        }
        $raw = dball('SELECT YEAR(COALESCE(o.completed_at,o.created_at)) AS period,'.$revenueExpression.' AS total
            FROM orders o'.$categoryJoin.'
            WHERE o.vendor_id=? AND o.order_status="completed" AND COALESCE(o.completed_at,o.created_at)>=?'.$categoryWhere.'
            GROUP BY period ORDER BY period', $categoryId > 0
                ? [$vendorId, ((int)$now->format('Y') - 4).'-01-01 00:00:00', $categoryId]
                : [$vendorId, ((int)$now->format('Y') - 4).'-01-01 00:00:00']);
    } else {
        $monthStart = new DateTimeImmutable($now->format('Y-m-01'));
        for ($i = 11; $i >= 0; --$i) {
            $date = $monthStart->modify('-'.$i.' months');
            $series[$date->format('Y-m')] = ['key' => $date->format('Y-m'), 'label' => 'T'.$date->format('n'), 'total' => 0];
        }
        $raw = dball('SELECT DATE_FORMAT(COALESCE(o.completed_at,o.created_at),"%Y-%m") AS period,'.$revenueExpression.' AS total
            FROM orders o'.$categoryJoin.'
            WHERE o.vendor_id=? AND o.order_status="completed" AND COALESCE(o.completed_at,o.created_at)>=?'.$categoryWhere.'
            GROUP BY period ORDER BY period', $categoryId > 0
                ? [$vendorId, array_key_first($series).'-01 00:00:00', $categoryId]
                : [$vendorId, array_key_first($series).'-01 00:00:00']);
    }

    foreach ($raw as $row) {
        $periodKey = (string) $row['period'];
        if (isset($series[$periodKey])) $series[$periodKey]['total'] = (float) $row['total'];
    }
    return array_values($series);
}

function vendor_revenue_categories(int $vendorId): array
{
    return dball('
        SELECT c.id,c.name
        FROM categories c
        WHERE c.status=1
        ORDER BY c.name ASC
    ');
}

=======
>>>>>>> origin/Chi-Bao
/** Chỉ xếp hạng sản phẩm đang bán, theo số lượng ở các đơn hoàn tất. */
function vendor_ranked_products(int $vendorId, bool $ascending = false): array
{
    $direction = $ascending ? 'ASC' : 'DESC';
    return dball('SELECT p.id,p.name,p.price,p.stock,COALESCE(s.quantity_sold,0) AS quantity_sold
        FROM products p
        LEFT JOIN (
            SELECT oi.product_id,SUM(oi.quantity) AS quantity_sold
            FROM order_items oi
            JOIN orders o ON o.id=oi.order_id
            WHERE o.vendor_id=? AND o.order_status="completed" AND oi.product_id IS NOT NULL
            GROUP BY oi.product_id
        ) s ON s.product_id=p.id
        WHERE p.vendor_id=? AND p.deleted_at IS NULL AND p.status="active"
        ORDER BY quantity_sold '.$direction.',p.id DESC LIMIT 5', [$vendorId, $vendorId]);
}
