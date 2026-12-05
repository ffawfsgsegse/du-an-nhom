<?php
declare(strict_types=1);

define('APP_BOOTSTRAPPED', true);
$root = dirname(__DIR__);
require $root . '/config.php';
require $root . '/app/helpers.php';
require $root . '/app/authorization.php';
require $root . '/app/admin_registry.php';
foreach (['analytics','sales_insights','categories','products','orders','users','vendors','payouts','storefront'] as $repository) {
    require $root . '/app/repositories/' . $repository . '.php';
}
require $root . '/app/vendor_payouts.php';
require $root . '/app/wallet_withdrawals.php';

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

function admin_json(array $data, int $code = 200): never {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    exit;
}
function admin_query(string $key): string {
    return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
}
function admin_date_range(): array {
    $range = [];
    foreach (['from','to'] as $key) {
        $value = admin_query($key);
        if ($value === '') continue;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) throw new RuntimeException('Ngày không hợp lệ.');
        $range[$key] = $value;
    }
    if (isset($range['from'], $range['to']) && $range['from'] > $range['to']) {
        throw new RuntimeException('Ngày bắt đầu phải trước hoặc trùng ngày kết thúc.');
    }
    return $range;
}
function admin_mask_financial(array $result, int $adminId): array {
    foreach ($result['rows'] as &$row) {
        $row['assigned'] = $row['status'] === 'processing' && (int)$row['handled_by'] === $adminId;
        if (!$row['assigned'] && $row['status'] !== 'paid') {
            unset($row['bank_account'], $row['bank_holder'], $row['bank_account_holder']);
        }
    }
    unset($row);
    return $result;
}

$admin = user();
if (!$admin) admin_json(['error'=>'Phiên đăng nhập đã hết hạn.'], 401);
if ($admin['role'] !== 'admin') admin_json(['error'=>'Không có quyền quản trị.'], 403);
$method = $_SERVER['REQUEST_METHOD'];
try {
    if ($method === 'POST') {
        try { check_csrf(); } catch (RuntimeException $error) { admin_json(['error'=>$error->getMessage()], 403); }
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $products = ['admin_product_save','admin_product_delete','admin_product_restore','admin_product_approve','admin_product_hide'];
        $operations = ['admin_category_save','admin_category_toggle','admin_category_delete','admin_user_save','admin_user_toggle','admin_user_delete',
            'admin_vendor_review','admin_vendor_save','admin_vendor_delete','admin_payout_settle','admin_payout_claim','admin_payout_paid','admin_payout_reject',
            'admin_wallet_withdraw_claim','admin_wallet_withdraw_paid','admin_wallet_withdraw_reject'];
        if (!in_array($action, [...$products, ...$operations], true)) admin_json(['error'=>'Thao tác không hợp lệ.'], 400);
        $GLOBALS['admin_json_redirect'] = static function (): never {
            $flash = $_SESSION['flash'] ?? [];
            unset($_SESSION['flash']);
            if (($flash['type'] ?? '') === 'error') admin_json(['error'=>$flash['message']], 422);
            admin_json(['message'=>$flash['message'] ?? 'Đã lưu thay đổi.']);
        };
        if (in_array($action, $products, true)) {
            require $root . '/app/actions/products.php';
            product_action($action);
        } else {
            require $root . '/app/actions/admin.php';
            admin_action($action);
        }
        admin_json(['message'=>'Đã lưu thay đổi.']);
    }
    if ($method !== 'GET') {
        header('Allow: GET, POST');
        admin_json(['error'=>'Phương thức không hợp lệ.'], 405);
    }

    $view = admin_query('view');
    $page = max(1, (int)admin_query('page'));
    $filter = [];
    foreach (['q','status','shop','category','role','payment','sort'] as $key) $filter[$key] = admin_query($key);

    if ($view === 'alerts') admin_json(admin_pending_counts());

    if ($view === 'dashboard' || $view === 'analytics') {
        $range = admin_date_range();
        $group = admin_query('group');
        if (!in_array($group, ['hour', 'day', 'week', 'month', 'quarter', 'year'], true)) {
            $group = 'month';
        }
        $series = revenue_series($group, $range);
        [$completedFilter, $completedParams] = admin_completed_date_filter($range);
        $categoryRevenue = $view !== 'analytics' ? [] : dball(
            'SELECT c.name,SUM(i.quantity*i.unit_price) AS value FROM order_items i
             JOIN products p ON p.id=i.product_id JOIN categories c ON c.id=p.category_id
             JOIN orders o ON o.id=i.order_id WHERE o.order_status="completed"' . $completedFilter .
             ' GROUP BY c.id,c.name ORDER BY value DESC', $completedParams
        );
        admin_json([
            'stats'=>admin_overview(),
            'series'=>$series,
            'group'=>$group,
            'today'=>admin_today_sales(),
            'categories'=>array_map(static fn(array $row): array => ['name'=>$row['name'], 'value'=>(float)$row['value']], $categoryRevenue),
            'revenue'=>admin_revenue_summary($range),
            'recent'=>admin_dashboard_orders(1)['rows'],
            'status'=>admin_order_status_counts(),
            'sales'=>admin_sales_insights($range),
            'shops'=>$view === 'analytics' ? rank_shops('revenue', false, $range) : [],
            'customers'=>$view === 'analytics' ? rank_customers($range) : [],
        ]);
    }

    if ($view === 'catalog-filters') {
        admin_json(['categories'=>admin_product_filter_categories(),'vendors'=>admin_product_filter_shops(),'orderVendors'=>admin_order_filter_shops()]);
    }

    if ($view === 'options') {
        admin_json([
            'categories'=>dball('SELECT id,name FROM categories WHERE status=1 ORDER BY name'),
            'vendors'=>dball("SELECT id,shop_name AS name FROM vendors WHERE status='approved' ORDER BY shop_name"),
            'materials'=>dball('SELECT id,name,vendor_id FROM materials WHERE status=1 ORDER BY name'),
            'eligible'=>admin_vendor_eligible_users(),
        ]);
    }

    if ($view === 'record') {
        $id = positive_int(admin_query('id'), PHP_INT_MAX);
        $kind = admin_query('resource');
        $row = match ($kind) {
            'products'=>admin_product_detail($id),
            'categories'=>admin_category_find($id),
            'customers'=>dbone('SELECT u.id,u.full_name,u.email,u.phone,u.role,u.status,u.created_at,
                COUNT(o.id) AS order_count,COALESCE(SUM(CASE WHEN o.order_status="completed" THEN o.total_amount ELSE 0 END),0) AS total_spend
                FROM users u LEFT JOIN orders o ON o.user_id=u.id WHERE u.id=? GROUP BY u.id', [$id]),
            'vendors'=>admin_vendor_find($id),
            'payouts'=>admin_payout_find($id),
            'wallet-withdrawals'=>admin_wallet_withdrawal_find($id),
            default=>null,
        };
        if (!$row) admin_json(['error'=>'Không tìm thấy dữ liệu.'], 404);
        if (in_array($kind, ['payouts','wallet-withdrawals'], true)) {
            $row = admin_mask_financial(['rows'=>[$row]], (int)$admin['id'])['rows'][0];
        }
        admin_json(['row'=>$row]);
    }

    if ($view === 'order-detail') {
        $id = positive_int(admin_query('id'), PHP_INT_MAX);
        $row = admin_order_find($id);
        if (!$row) admin_json(['error'=>'Không tìm thấy đơn hàng.'], 404);
        admin_json(['row'=>$row, 'items'=>order_items($id)]);
    }

    if ($view === 'orders') $filter += admin_date_range();
    if ($view === 'orders' && admin_query('export') === '1') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="3dprinthub-don-hang.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Mã đơn','Khách hàng','Gian hàng','Ngày đặt','Trạng thái','Tổng tiền (VND)'], ',', '"', '');
        for ($index = 1; ; $index++) {
            $result = admin_orders_paginated($filter, $index, 100);
            foreach ($result['rows'] as $order) {
                $safe = static fn(string $text): string => preg_match('/^\s*[=+@-]|^[\r\n\t]/u', $text) ? "'" . $text : $text;
                fputcsv($out, [$safe($order['order_code']), $safe($order['customer_name']), $safe($order['shop_name']),
                    $order['created_at'], order_status_label($order['order_status']), $order['total_amount']], ',', '"', '');
            }
            if ($index >= $result['pages']) break;
        }
        fclose($out);
        exit;
    }
    $result = match ($view) {
        'products'=>admin_products_paginated($filter, $page, 10),
        'categories'=>admin_categories_paginated($filter, $page, 10),
        'orders'=>admin_orders_paginated($filter, $page, 10),
        'customers'=>admin_users_paginated($filter, $page, 10),
        'vendors'=>admin_vendors_paginated($filter, $page, 10),
        'payouts'=>admin_mask_financial(admin_payouts_paginated($filter, $page), (int)$admin['id']),
        'wallet-withdrawals'=>admin_mask_financial(admin_wallet_withdrawals_paginated($filter, $page), (int)$admin['id']),
        'settlements'=>admin_pending_settlement_orders_paginated($page),
        default=>null,
    };
    if ($result === null) admin_json(['error'=>'Không tìm thấy dữ liệu.'], 404);
    admin_json($result);
} catch (PDOException $error) {
    error_log('3DPrintHub API: ' . $error->getMessage());
    if ($error->getCode() === '23000') admin_json(['error'=>'Dữ liệu bị trùng hoặc đang được sử dụng.'], 409);
    if (in_array($error->getCode(), ['42S02','42S22'], true)) admin_json(['error'=>'Cấu trúc MySQL còn thiếu. Xem hướng dẫn cập nhật cơ sở dữ liệu trong README.md.'], 503);
    admin_json(['error'=>'Không thể thao tác với cơ sở dữ liệu.'], 500);
} catch (RuntimeException $error) {
    admin_json(['error'=>$error->getMessage()], 422);
} catch (Throwable $error) {
    error_log('3DPrintHub API: ' . $error->getMessage());
    admin_json(['error'=>'Không thể xử lý yêu cầu.'], 500);
}
