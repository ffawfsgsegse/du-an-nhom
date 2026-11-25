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
        COALESCE(SUM(CASE WHEN order_status="cancelled" THEN 1 ELSE 0 END),0) AS cancelled_count,
        COALESCE(SUM(CASE WHEN order_status="completed" THEN total_amount ELSE 0 END),0) AS revenue_total,
        COALESCE(SUM(CASE WHEN order_status="completed" AND
            COALESCE(completed_at,created_at)>=DATE_FORMAT(CURRENT_DATE(),"%Y-%m-01")
            THEN total_amount ELSE 0 END),0) AS revenue_month
        FROM orders WHERE vendor_id=?', [$vendorId]) ?: [];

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

    $lowStock = dball('SELECT id,name,stock,status FROM products
        WHERE vendor_id=? AND deleted_at IS NULL AND status="active" AND stock<=5
        ORDER BY stock ASC,id DESC LIMIT 6', [$vendorId]);
    $recentOrders = dball('SELECT o.id,o.order_code,o.total_amount,o.order_status,o.created_at,
        u.full_name AS customer_name FROM orders o JOIN users u ON u.id=o.user_id
        WHERE o.vendor_id=? ORDER BY o.created_at DESC,o.id DESC LIMIT 6', [$vendorId]);

    return [
        'products' => $products,
        'orders' => $orders,
        'months' => array_values($months),
        'best' => vendor_ranked_products($vendorId, false),
        'slow' => vendor_ranked_products($vendorId, true),
        'low_stock' => $lowStock,
        'recent' => $recentOrders,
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
