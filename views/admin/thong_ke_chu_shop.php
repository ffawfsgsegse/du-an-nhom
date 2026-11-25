<?php
defined('APP_BOOTSTRAPPED') || exit;
$statistics = shop_owner_statistics();
$summary = $statistics['summary'];
$productSummary = $statistics['productSummary'];
$orderSummary = $statistics['orderSummary'];
$shops = $statistics['shops'];
?>
<section class="container section page-top">
    <div class="dash-layout">
        <?php require __DIR__ . '/../partials/side_nav.php'; ?>
        <div class="dash-main">
            <div class="eyebrow">SHOP OWNER ANALYTICS</div>
            <h1 class="page-title">Thống kê <em>chủ shop</em></h1>
            <p class="muted">Tổng hợp tình trạng gian hàng, sản phẩm và hiệu quả đơn hàng theo từng chủ shop.</p>

            <div class="shop-stat-cards">
                <div class="shop-stat-card">
                    <span>Tổng số gian hàng</span>
                    <strong><?= number_format((int)($summary['total_shops'] ?? 0)) ?></strong>
                    <small>Tất cả trạng thái</small>
                </div>
                <div class="shop-stat-card">
                    <span>Gian hàng đã duyệt</span>
                    <strong><?= number_format((int)($summary['approved_shops'] ?? 0)) ?></strong>
                    <small>Được phép kinh doanh</small>
                </div>
                <div class="shop-stat-card">
                    <span>Sản phẩm toàn sàn</span>
                    <strong><?= number_format((int)($productSummary['total_products'] ?? 0)) ?></strong>
                    <small>Không tính sản phẩm đã xóa mềm</small>
                </div>
                <div class="shop-stat-card">
                    <span>Doanh thu hoàn tất</span>
                    <strong><?= money($orderSummary['total_revenue'] ?? 0) ?></strong>
                    <small><?= number_format((int)($orderSummary['completed_orders'] ?? 0)) ?> đơn đã hoàn tất</small>
                </div>
            </div>

            <div class="panel">
                <h2>Tình trạng gian hàng</h2>
                <div class="shop-stat-cards">
                    <div class="shop-stat-card">
                        <span>Đang chờ duyệt</span>
                        <strong><?= number_format((int)($summary['pending_shops'] ?? 0)) ?></strong>
                    </div>
                    <div class="shop-stat-card">
                        <span>Đã từ chối</span>
                        <strong><?= number_format((int)($summary['rejected_shops'] ?? 0)) ?></strong>
                    </div>
                    <div class="shop-stat-card">
                        <span>Tổng đơn hàng</span>
                        <strong><?= number_format((int)($orderSummary['total_orders'] ?? 0)) ?></strong>
                    </div>
                    <div class="shop-stat-card">
                        <span>Doanh thu</span>
                        <strong><?= money($orderSummary['total_revenue'] ?? 0) ?></strong>
                        <small>Chỉ cộng đơn có trạng thái completed</small>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="analytics-head">
                    <div>
                        <h2>Danh sách thống kê theo chủ shop</h2>
                        <p class="muted">Sắp xếp theo doanh thu đơn hàng hoàn tất từ cao xuống thấp.</p>
                    </div>
                    <span class="muted"><?= number_format(count($shops)) ?> gian hàng</span>
                </div>

                <?php if ($shops): ?>
                    <div class="table-wrap">
                        <table class="shop-stat-table">
                            <thead>
                                <tr>
                                    <th>STT</th>
                                    <th>Chủ shop / Gian hàng</th>
                                    <th>Trạng thái</th>
                                    <th>Sản phẩm</th>
                                    <th>Tổng đơn</th>
                                    <th>Đơn hoàn tất</th>
                                    <th>Đơn đã hủy</th>
                                    <th>Doanh thu</th>
                                    <th>Ngày mở shop</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($shops as $index => $shop): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <strong><?= h($shop['shop_name']) ?></strong>
                                        <span class="shop-owner-meta"><?= h($shop['owner_name']) ?></span>
                                        <span class="shop-owner-meta"><?= h($shop['owner_email']) ?></span>
                                        <span class="shop-owner-meta"><?= h($shop['owner_phone'] ?: 'Chưa có số điện thoại') ?></span>
                                    </td>
                                    <td>
                                        <span class="shop-status <?= h($shop['shop_status']) ?>">
                                            <?= ['approved' => 'Đã duyệt', 'pending' => 'Chờ duyệt', 'rejected' => 'Từ chối'][$shop['shop_status']] ?? h($shop['shop_status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= number_format((int)$shop['product_count']) ?>
                                        <span class="shop-owner-meta"><?= number_format((int)$shop['active_products']) ?> đang bán</span>
                                    </td>
                                    <td><?= number_format((int)$shop['order_count']) ?></td>
                                    <td><?= number_format((int)$shop['completed_orders']) ?></td>
                                    <td><?= number_format((int)$shop['cancelled_orders']) ?></td>
                                    <td><strong><?= money($shop['revenue']) ?></strong></td>
                                    <td><?= $shop['shop_created_at'] ? h(date('d/m/Y', strtotime($shop['shop_created_at']))) : '—' ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">Chưa có chủ shop nào đăng ký gian hàng.</div>
                <?php endif; ?>

                <p class="shop-stat-note">
                    Ghi chú: Doanh thu chỉ tính các đơn hàng có trạng thái “Hoàn tất” (completed).
                    Thống kê được truy vấn trực tiếp từ dữ liệu hiện có; không thêm bảng, cột hoặc bản ghi mới.
                </p>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/views/layouts/footer.php'; ?>
