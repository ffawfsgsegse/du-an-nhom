<?php
defined('APP_BOOTSTRAPPED') || exit;
$vendor = approved_vendor();
$vendorId = (int)$vendor['id'];
$available = array_sum(array_column(payout_available_orders($vendorId), 'available'));
$summary = dbone(
    "SELECT COALESCE(SUM(gross_amount),0) gross_total, COALESCE(SUM(platform_fee),0) fee_total
     FROM vendor_earnings WHERE vendor_id=?",
    [$vendorId]
);
$paid = dbone("SELECT COALESCE(SUM(transfer_amount),0) total FROM vendor_payouts WHERE vendor_id=? AND status='paid'", [$vendorId]);
$rows = dball(
    'SELECT e.*,o.order_code,o.created_at AS order_date
     FROM vendor_earnings e JOIN orders o ON o.id=e.order_id AND o.vendor_id=e.vendor_id
     WHERE e.vendor_id=? ORDER BY e.order_id DESC',
    [$vendorId]
);
$statuses = ['held' => 'Chờ đối soát', 'pending' => 'Chờ xử lý', 'eligible' => 'Đã đối soát', 'paid' => 'Đã chi trả'];
?>
<section class="container section page-top">
    <div class="dash-layout">
        <?php require __DIR__ . '/../partials/side_nav.php'; ?>
        <div class="dash-main">
            <h1 class="page-title">Doanh thu <em>&amp; đối soát</em></h1>
            <div class="stat-grid seller-stat">
                <div class="stat-card">Doanh thu gộp <strong><?= money($summary['gross_total']) ?></strong></div>
                <div class="stat-card">Phí sàn bán hàng (5%) <strong><?= money($summary['fee_total']) ?></strong></div>
                <div class="stat-card">Có thể rút <strong><?= money($available) ?></strong></div>
                <div class="stat-card">Thực nhận qua yêu cầu rút <strong><?= money($paid['total']) ?></strong></div>
            </div>
            <div class="panel">
                <h2>Tài khoản nhận tiền</h2>
                <?php if (!empty($vendor['bank_name']) && !empty($vendor['bank_account'])): ?>
                    <p><?= h($vendor['bank_name']) ?> · <?= h($vendor['bank_account']) ?> · <?= h($vendor['bank_account_holder'] ?? '') ?></p>
                <?php else: ?>
                    <p class="muted">Chưa có tài khoản nhận tiền.</p>
                <?php endif; ?>
                <div class="dashboard-actions">
                    <a class="btn btn-primary" href="<?= h(url('vendor_payouts')) ?>">Rút doanh thu và xem lịch sử</a>
                    <a class="btn btn-outline" href="<?= h(url('vendor_profile')) ?>">Cập nhật tài khoản</a>
                </div>
                <p class="muted">Phí mỗi yêu cầu rút <?= money(VENDOR_PAYOUT_FEE) ?></p>
            </div>
            <div class="panel">
                <h2>Chi tiết theo đơn hàng</h2>
                <?php if (!$rows): ?>
                    <p class="muted">Chưa có doanh thu từ đơn hoàn tất.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Giá trị đơn</th><th>Phí sàn</th><th>Sau phí sàn</th><th>Trạng thái</th></tr></thead>
                            <tbody>
                                <?php foreach ($rows as $row): ?>
                                    <tr>
                                        <td><?= h($row['order_code']) ?></td>
                                        <td><?= h(date('d/m/Y H:i', strtotime($row['order_date']))) ?></td>
                                        <td><?= money($row['gross_amount']) ?></td>
                                        <td><?= money($row['platform_fee']) ?></td>
                                        <td><?= money($row['net_amount']) ?></td>
                                        <td><span class="status-pill"><?= h($statuses[$row['status']] ?? $row['status']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
