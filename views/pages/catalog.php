<<<<<<< HEAD
<?php defined('APP_BOOTSTRAPPED')||exit;$cat=max(0,(int)($_GET['category']??0));$q=trim((string)($_GET['q']??''));$q=substr($q,0,80);$cats=categories();$rows=public_products($cat,$q,100); ?>
<section class="container section page-top"><div class="eyebrow">3DPRINTHUB MARKETPLACE</div><h1 class="page-title">Khám phá <em>sản phẩm</em></h1><p class="muted">Lọc theo danh mục, tìm kiếm sản phẩm hoặc tên gian hàng. Tất cả sản phẩm đang hiển thị đã được Admin duyệt.</p>
<form method="get" class="market-search"><input type="hidden" name="page" value="catalog"><input name="q" value="<?=h($q)?>" placeholder="Tìm robot, figure, linh kiện in 3D..."><select name="category"><option value="0">Tất cả danh mục</option><?php foreach($cats as $c):?><option value="<?=$c['id']?>" <?=$cat==(int)$c['id']?'selected':''?>><?=h($c['name'])?></option><?php endforeach;?></select><button class="btn btn-primary">Tìm kiếm</button></form>
<div class="catalog-header"><h2><?=count($rows)?> sản phẩm phù hợp</h2><span>Dữ liệu MySQL · Người bán được duyệt</span></div>
<?php if($rows):?><div class="product-grid"><?php foreach($rows as $p)require __DIR__.'/../partials/product_card.php';?></div><?php else:?><div class="panel empty-state">Không có sản phẩm phù hợp. <a href="<?=h(url('catalog'))?>">Xóa bộ lọc</a></div><?php endif;?></section>
=======
<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

$cat = max(0, (int)($_GET['category'] ?? 0));
$q = trim((string)($_GET['q'] ?? ''));
$q = function_exists('mb_substr') ? mb_substr($q, 0, 80, 'UTF-8') : substr($q, 0, 80);
$material = is_string($_GET['material'] ?? null) ? trim($_GET['material']) : '';
$vendor = max(0, (int)($_GET['vendor'] ?? 0));
$minPrice = is_string($_GET['min_price'] ?? null) && trim($_GET['min_price']) !== '' ? max(0, (int)$_GET['min_price']) : null;
$maxPrice = is_string($_GET['max_price'] ?? null) && trim($_GET['max_price']) !== '' ? max(0, (int)$_GET['max_price']) : null;
$sort = is_string($_GET['sort'] ?? null) ? trim($_GET['sort']) : 'newest';
if (!in_array($sort, ['newest', 'price_asc', 'price_desc', 'bestselling'], true)) {
    $sort = 'newest';
}
$pg = max(1, (int)($_GET['p'] ?? 1));

$cats = categories();
$materials = public_materials_distinct();
$shops = public_approved_shops();
$filters = [
    'material' => $material,
    'vendor' => $vendor,
    'min_price' => $minPrice,
    'max_price' => $maxPrice,
    'sort' => $sort,
];
$pager = public_products_paginated($cat, $q, $pg, 12, $filters);
$rows = $pager['rows'];
$pgParams = array_filter([
    'category' => $cat ?: null,
    'q' => $q !== '' ? $q : null,
    'material' => $material !== '' ? $material : null,
    'vendor' => $vendor ?: null,
    'min_price' => $minPrice !== null ? (string)$minPrice : null,
    'max_price' => $maxPrice !== null ? (string)$maxPrice : null,
    'sort' => $sort !== 'newest' ? $sort : null,
], static fn($v): bool => $v !== null);
$hasFilters = !empty($pgParams);
?>
<section class="container section page-top">
  <div class="eyebrow">3DPRINTHUB MARKETPLACE</div>
  <h1 class="page-title">Khám phá <em>sản phẩm</em></h1>
  <p class="muted">Lọc theo danh mục, vật liệu in 3D, xưởng in, khoảng giá và sắp xếp linh hoạt. Tất cả sản phẩm đang hiển thị đã được Admin duyệt.</p>

  <form method="get" class="panel sf-catalog-filter">
    <input type="hidden" name="page" value="catalog">
    <div class="market-search sf-search-top">
      <input name="q" value="<?= h($q) ?>" placeholder="Tìm robot, figure, linh kiện in 3D hoặc tên xưởng...">
      <select name="category" aria-label="Danh mục">
        <option value="0">Tất cả danh mục</option>
        <?php foreach ($cats as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-primary">Tìm kiếm</button>
    </div>

    <div class="sf-filter-row">
      <select name="material" aria-label="Vật liệu in">
        <option value="">Tất cả vật liệu</option>
        <?php foreach ($materials as $m): ?>
          <option value="<?= h($m['name']) ?>" <?= $material === $m['name'] ? 'selected' : '' ?>><?= h($m['name']) ?></option>
        <?php endforeach; ?>
      </select>

      <select name="vendor" aria-label="Xưởng in">
        <option value="0">Tất cả xưởng in</option>
        <?php foreach ($shops as $s): ?>
          <option value="<?= (int)$s['id'] ?>" <?= $vendor === (int)$s['id'] ? 'selected' : '' ?>><?= h($s['shop_name']) ?></option>
        <?php endforeach; ?>
      </select>

      <input type="number" name="min_price" min="0" step="10000" value="<?= $minPrice !== null ? h((string)$minPrice) : '' ?>" placeholder="Giá từ (đ)">
      <input type="number" name="max_price" min="0" step="10000" value="<?= $maxPrice !== null ? h((string)$maxPrice) : '' ?>" placeholder="Giá đến (đ)">

      <select name="sort" aria-label="Sắp xếp">
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp → cao</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao → thấp</option>
        <option value="bestselling" <?= $sort === 'bestselling' ? 'selected' : '' ?>>Bán chạy nhất</option>
      </select>

      <?php if ($hasFilters): ?>
        <a class="btn btn-ghost btn-sm" href="<?= h(url('catalog')) ?>">Xóa lọc</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="catalog-header">
    <h2><?= (int)$pager['total'] ?> sản phẩm phù hợp</h2>
    <span>Dữ liệu MySQL · Người bán được duyệt</span>
  </div>

  <?php if ($rows): ?>
    <div class="product-grid">
      <?php foreach ($rows as $p) require __DIR__ . '/../partials/product_card.php'; ?>
    </div>
    <?= render_pagination('catalog', $pager, $pgParams) ?>
  <?php else: ?>
    <div class="panel empty-state">Không có sản phẩm phù hợp. <a href="<?= h(url('catalog')) ?>">Xóa bộ lọc</a></div>
  <?php endif; ?>
</section>
>>>>>>> origin/Chi-Bao
