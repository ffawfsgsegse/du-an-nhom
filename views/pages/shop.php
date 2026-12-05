<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

$vendorId = max(0, (int)($_GET['id'] ?? 0));
$shop = public_shop($vendorId);
if (!$shop) {
    http_response_code(404);
}
$pg = max(1, (int)($_GET['p'] ?? 1));
$sort = is_string($_GET['sort'] ?? null) ? trim($_GET['sort']) : 'newest';
$stats = $shop ? public_shop_stats($vendorId) : [];
$mats = $shop ? public_shop_materials($vendorId) : [];
$pager = $shop ? public_products_paginated(0, '', $pg, 12, ['vendor' => $vendorId, 'sort' => $sort]) : ['rows' => [], 'total' => 0];
$u = user();
?>
<section class="container section page-top">
  <?php if (!$shop): ?>
    <div class="panel empty-state">
      <h2>Không tìm thấy gian hàng này.</h2>
      <a class="btn btn-outline" href="<?= h(url('catalog')) ?>">Quay lại Khám phá</a>
    </div>
  <?php else: ?>
    <a class="back" href="<?= h(url('catalog')) ?>">← Quay lại Khám phá</a>
    <div class="panel shop-hero">
      <div class="shop-hero-info">
        <div class="eyebrow">XƯỞNG IN ĐƯỢC XÁC THỰC</div>
        <h1><?= h($shop['shop_name']) ?></h1>
        <p class="muted">Địa chỉ: <?= h($shop['address']) ?></p>
        <?php if (!empty($shop['printer_capacity'])): ?>
          <p class="muted">Năng lực máy in: <?= h($shop['printer_capacity']) ?></p>
        <?php endif; ?>
        <div class="static-tags">
          <span>★ <?= $stats['reviews'] > 0 ? h((string)$stats['avg_rating']) . ' (' . $stats['reviews'] . ' đánh giá)' : 'Chưa có đánh giá' ?></span>
          <span><?= (int)$stats['products'] ?> sản phẩm đang bán</span>
          <span><?= (int)$stats['completed_orders'] ?> đơn hoàn tất</span>
        </div>
      </div>
      <div class="shop-hero-actions">
        <a class="btn btn-primary" href="<?= h(url('custom_quote', ['vendor_id' => $vendorId])) ?>">Đặt in 3D tại xưởng</a>
        <?php if (!$u || (int)$u['id'] !== (int)$shop['user_id']): ?>
          <a class="btn btn-outline" href="<?= h(url('messages', ['vendor_id' => $vendorId])) ?>">Nhắn tin với xưởng</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($mats): ?>
      <div class="panel sf-mt">
        <h2>Bảng vật liệu & Đơn giá gia công in 3D</h2>
        <div class="sf-material-grid">
          <?php foreach ($mats as $m): ?>
            <div class="sf-card">
              <strong><?= h($m['name']) ?></strong>
              <p class="sf-accent"><?= h(money($m['price_per_cm3'])) ?> / cm³</p>
              <?php if (!empty($m['colors'])): ?><small class="muted">Màu: <?= h($m['colors']) ?></small><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="catalog-header sf-mt">
      <h2>Sản phẩm của xưởng (<?= (int)$pager['total'] ?>)</h2>
      <form method="get" class="inline-form">
        <input type="hidden" name="page" value="shop">
        <input type="hidden" name="id" value="<?= $vendorId ?>">
        <select name="sort" onchange="this.form.submit()" aria-label="Sắp xếp sản phẩm">
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
          <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp → cao</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao → thấp</option>
          <option value="bestselling" <?= $sort === 'bestselling' ? 'selected' : '' ?>>Bán chạy nhất</option>
        </select>
      </form>
    </div>

    <?php if ($pager['rows']): ?>
      <div class="product-grid">
        <?php foreach ($pager['rows'] as $p) require __DIR__ . '/../partials/product_card.php'; ?>
      </div>
      <?= render_pagination('shop', $pager, ['id' => $vendorId, 'sort' => $sort]) ?>
    <?php else: ?>
      <div class="panel empty-state">Xưởng chưa có sản phẩm mẫu nào đang mở bán.</div>
    <?php endif; ?>
  <?php endif; ?>
</section>
