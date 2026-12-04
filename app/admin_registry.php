<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function admin_status_catalog(): array
{
    return [
        'product' => [
            'pending' => ['label' => 'Chờ duyệt', 'class' => 'status-pending'],
            'active'  => ['label' => 'Đang bán',  'class' => 'status-active'],
            'hidden'  => ['label' => 'Đã ẩn',     'class' => 'status-hidden'],
        ],
        'category' => [
            'active' => ['label' => 'Hiển thị', 'class' => 'status-active'],
            'hidden' => ['label' => 'Đang ẩn',  'class' => 'status-hidden'],
        ],
        'vendor' => [
            'pending'  => ['label' => 'Chờ duyệt', 'class' => 'status-pending'],
            'approved' => ['label' => 'Đã duyệt',  'class' => 'status-approved'],
            'rejected' => ['label' => 'Từ chối',   'class' => 'status-rejected'],
        ],
        'user' => [
            'active' => ['label' => 'Hoạt động', 'class' => 'status-active'],
            'locked' => ['label' => 'Đã khóa',   'class' => 'status-locked'],
        ],
        'order' => [
            'pending'   => ['label' => 'Chờ xác nhận',  'class' => 'status-pending'],
            'printing'  => ['label' => 'Đang sản xuất', 'class' => 'status-printing'],
            'shipping'  => ['label' => 'Đang giao hàng', 'class' => 'status-shipping'],
            'completed' => ['label' => 'Hoàn tất',      'class' => 'status-completed'],
            'cancelled' => ['label' => 'Đã hủy',        'class' => 'status-cancelled'],
        ],
        'payout' => [
            'pending'    => ['label' => 'Chờ xử lý',  'class' => 'status-pending'],
            'processing' => ['label' => 'Đang xử lý', 'class' => 'status-processing'],
            'paid'       => ['label' => 'Đã chi trả', 'class' => 'status-paid'],
            'rejected'   => ['label' => 'Từ chối',    'class' => 'status-rejected'],
        ],
        'role' => [
            'client' => ['label' => 'Khách hàng',    'class' => ''],
            'vendor' => ['label' => 'Người bán',     'class' => ''],
            'admin'  => ['label' => 'Quản trị viên', 'class' => ''],
        ],
        'payment' => [
            'cod'     => ['label' => 'COD',          'class' => ''],
            'banking' => ['label' => 'Chuyển khoản', 'class' => ''],
            'wallet'  => ['label' => 'Ví điện tử',   'class' => ''],
        ],
    ];
}

function admin_status_meta(string $domain, string $status): array
{
    $catalog = admin_status_catalog();
    $key = $status;
    if ($domain === 'user' && ($status === '1' || $status === '0')) {
        $key = $status === '1' ? 'active' : 'locked';
    } elseif ($domain === 'category' && ($status === '1' || $status === '0')) {
        $key = $status === '1' ? 'active' : 'hidden';
    }
    return $catalog[$domain][$key] ?? ['label' => $status, 'class' => ''];
}

function admin_status_options(string $domain): array
{
    $catalog = admin_status_catalog();
    return array_map(static fn(array $meta): string => $meta['label'], $catalog[$domain] ?? []);
}

function admin_shipping_limits(): array
{
    return [
        'weight_min' => 1,
        'weight_max' => 100000,
        'dim_min'    => 1,
        'dim_max'    => 300,
    ];
}

function admin_pagination_limit(): int
{
    return 25;
}
