<?php
declare(strict_types=1);

define('APP_BOOTSTRAPPED', true);
require __DIR__ . '/config.php';
require __DIR__ . '/app/helpers.php';
require __DIR__ . '/app/authorization.php';
need_role('admin');

$paths = [
    'dashboard' => '/dashboard', 'react' => '/dashboard', 'analytics' => '/analytics',
    'products' => '/products', 'product_edit' => '/products', 'product_detail' => '/products',
    'categories' => '/categories', 'category_detail' => '/categories',
    'orders' => '/orders', 'order_detail' => '/orders',
    'users' => '/customers', 'user_edit' => '/customers', 'user_detail' => '/customers',
    'vendors' => '/vendors', 'vendor_edit' => '/vendors', 'vendor_detail' => '/vendors',
    'payouts' => '/payouts', 'payout_detail' => '/payouts',
    'settlements' => '/settlements',
    'wallet_withdrawals' => '/wallet-withdrawals', 'wallet_withdraw_detail' => '/wallet-withdrawals',
    'settings' => '/settings',
];
$section = $_GET['section'] ?? 'dashboard';
if (!is_string($section) || !isset($paths[$section])) {
    http_response_code(404);
    exit('Không tìm thấy trang quản trị.');
}
$demo = ($_GET['demo'] ?? '') === '1';
$initialPath = $paths[$section];
$query = array_intersect_key($_GET, array_flip(['q', 'status', 'id']));
$query = array_filter($query, 'is_string');
if ($query) $initialPath .= '?' . http_build_query($query);

require __DIR__ . '/views/admin/react.php';
