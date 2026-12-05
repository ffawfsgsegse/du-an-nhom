<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

/**
 * Các truy vấn tổng quan chỉ lấy dữ liệu của gian hàng đang đăng nhập.
 * Không dùng số liệu mẫu và không cộng đơn đã hủy/chưa hoàn tất vào doanh thu.
 */
function vendor_dashboard_insights(int $vendorId, string $revenuePeriod = 'month'): array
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
        COALESCE(SUM(CASE WHEN order_status="completed" THEN total_amount ELSE 0 END),0) AS revenue_total,
        COALESCE(SUM(CASE WHEN order_status="completed" AND
            COALESCE(completed_at,created_at)>=DATE_FORMAT(CURRENT_DATE(),"%Y-%m-01")
            THEN total_amount ELSE 0 END),0) AS revenue_month
        FROM orders WHERE vendor_id=?', [$vendorId]) ?: [];

    $lowStock = dball('SELECT id,name,stock,status FROM products
        WHERE vendor_id=? AND deleted_at IS NULL AND status="active" AND stock<=5
        ORDER BY stock ASC,id DESC LIMIT 6', [$vendorId]);
    $recentOrders = dball('SELECT o.id,o.order_code,o.total_amount,o.order_status,o.created_at,
        u.full_name AS customer_name FROM orders o JOIN users u ON u.id=o.user_id
        WHERE o.vendor_id=? ORDER BY o.created_at DESC,o.id DESC LIMIT 6', [$vendorId]);

    return [
        'products' => $products,
        'orders' => $orders,
        'revenue_chart' => vendor_revenue_chart($vendorId, $revenuePeriod),
        'best' => vendor_ranked_products($vendorId, false),
        'slow' => vendor_ranked_products($vendorId, true),
        'low_stock' => $lowStock,
        'recent' => $recentOrders,
    ];
}

/** Return completed-order revenue buckets for a bounded, calendar-aligned period. */
function vendor_revenue_chart(int $vendorId, string $period): array
{
    $today = new DateTimeImmutable('today');
    switch ($period) {
        case 'day':
            $count = 7;
            $start = $today->modify('-6 days');
            $step = 'day';
            $groupBy = "DATE_FORMAT(COALESCE(completed_at,created_at), '%Y-%m-%d')";
            break;
        case 'week':
            $count = 8;
            $start = $today->modify('monday this week')->modify('-7 weeks');
            $step = 'week';
            $groupBy = 'YEARWEEK(COALESCE(completed_at,created_at), 3)';
            break;
        case 'quarter':
            $count = 4;
            $quarterMonth = intdiv((int)$today->format('n') - 1, 3) * 3 + 1;
            $start = $today->setDate((int)$today->format('Y'), $quarterMonth, 1)->modify('-9 months');
            $step = 'quarter';
            $groupBy = "CONCAT(YEAR(COALESCE(completed_at,created_at)), '-Q', QUARTER(COALESCE(completed_at,created_at)))";
            break;
        case 'year':
            $count = 5;
            $start = $today->setDate((int)$today->format('Y') - 4, 1, 1);
            $step = 'year';
            $groupBy = 'YEAR(COALESCE(completed_at,created_at))';
            break;
        case 'month':
        default:
            $period = 'month';
            $count = 6;
            $start = $today->modify('first day of this month')->modify('-5 months');
            $step = 'month';
            $groupBy = "DATE_FORMAT(COALESCE(completed_at,created_at), '%Y-%m')";
            break;
    }

    $points = [];
    for ($i = 0; $i < $count; ++$i) {
        $date = match ($step) {
            'day' => $start->modify('+'.$i.' days'),
            'week' => $start->modify('+'.$i.' weeks'),
            'quarter' => $start->modify('+'.($i * 3).' months'),
            'year' => $start->modify('+'.$i.' years'),
            default => $start->modify('+'.$i.' months'),
        };
        if ($step === 'day') {
            $key = $date->format('Y-m-d');
            $label = $date->format('d/m');
            $range = $date->format('d/m/Y');
        } elseif ($step === 'week') {
            $key = $date->format('oW');
            $label = 'Tuần '.$date->format('W');
            $range = $date->format('d/m').' – '.$date->modify('+6 days')->format('d/m/Y');
        } elseif ($step === 'quarter') {
            $quarter = intdiv((int)$date->format('n') - 1, 3) + 1;
            $key = $date->format('Y').'-Q'.$quarter;
            $label = 'Q'.$quarter;
            $range = 'Quý '.$quarter.'/'.$date->format('Y');
        } elseif ($step === 'year') {
            $key = $date->format('Y');
            $label = $key;
            $range = 'Năm '.$key;
        } else {
            $key = $date->format('Y-m');
            $label = 'T'.$date->format('n');
            $range = 'Tháng '.$date->format('n/Y');
        }
        $points[$key] = ['key' => $key, 'label' => $label, 'range' => $range, 'total' => 0.0];
    }

    $end = match ($step) {
        'day' => $start->modify('+'.$count.' days'),
        'week' => $start->modify('+'.$count.' weeks'),
        'quarter' => $start->modify('+'.($count * 3).' months'),
        'year' => $start->modify('+'.$count.' years'),
        default => $start->modify('+'.$count.' months'),
    };
    $dateExpression = 'COALESCE(completed_at,created_at)';
    $rows = dball('SELECT '.$groupBy.' AS period,COALESCE(SUM(total_amount),0) AS total
        FROM orders
        WHERE vendor_id=? AND order_status="completed"
          AND '.$dateExpression.'>=? AND '.$dateExpression.'<?
        GROUP BY period ORDER BY period ASC', [
            $vendorId,
            $start->format('Y-m-d H:i:s'),
            $end->format('Y-m-d H:i:s'),
        ]);
    foreach ($rows as $row) {
        $key = (string)$row['period'];
        if (isset($points[$key])) {
            $points[$key]['total'] = (float)$row['total'];
        }
    }

    return [
        'points' => array_values($points),
        'total' => array_sum(array_column($points, 'total')),
    ];
}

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
