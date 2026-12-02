<?php
defined('APP_BOOTSTRAPPED') || exit;
$vendor = approved_vendor();
$policies = dbone('SELECT * FROM vendor_policies WHERE vendor_id=?', [$vendor['id']]) ?? [];
$policyFields = [
    'production_delivery_policy' => [
        'title' => 'Sản xuất và giao hàng',
        'hint' => 'Thời gian sản xuất dự kiến, khu vực giao hàng, phí vận chuyển hoặc cách đóng gói.',
    ],
    'cancellation_refund_policy' => [
        'title' => 'Hủy đơn và hoàn tiền',
        'hint' => 'Điều kiện shop chấp nhận hủy đơn và cách xử lý khoản thanh toán trong phạm vi hệ thống hỗ trợ.',
    ],
    'return_warranty_policy' => [
        'title' => 'Đổi trả và bảo hành',
        'hint' => 'Thời hạn, điều kiện đổi trả hoặc bảo hành sản phẩm của shop.',
    ],
    'other_policy' => [
        'title' => 'Ghi chú chính sách khác',
        'hint' => 'Thông tin cần khách hàng biết trước khi đặt sản phẩm.',
    ],
];
?>
<section class="container section page-top">
    <div class="dash-layout">
        <?php require __DIR__ . '/../partials/side_nav.php'; ?>
        <div class="dash-main">
            <div class="eyebrow">SHOP POLICIES</div>
            <h1 class="page-title">Chính sách <em>gian hàng</em></h1>
            <p class="muted">Các nội dung này chỉ áp dụng cho <?= h($vendor['shop_name']) ?> và sẽ hiển thị trên trang sản phẩm của shop.</p>
            <div class="notice notice-info">Điều khoản chung của 3DPrintHub không thể chỉnh sửa tại đây. Hãy chỉ ghi chính sách mà shop có thể thực hiện.</div>

            <div class="panel">
                <form method="post" action="<?= h(url('vendor_policies')) ?>" class="stack product-editor-form">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="vendor_policy_save">
                    <?php foreach ($policyFields as $field => $details): ?>
                        <label>
                            <?= h($details['title']) ?>
                            <textarea name="<?= h($field) ?>" maxlength="4000" rows="5" placeholder="<?= h($details['hint']) ?>"><?= h($policies[$field] ?? '') ?></textarea>
                            <small class="muted"><?= h($details['hint']) ?></small>
                        </label>
                    <?php endforeach; ?>
                    <div class="dashboard-actions">
                        <button class="btn btn-primary btn-lg">LƯU CHÍNH SÁCH →</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
