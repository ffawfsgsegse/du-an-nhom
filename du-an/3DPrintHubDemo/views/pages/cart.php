<?php defined('APP_BOOTSTRAPPED') || exit;
$cart = $_SESSION['cart'] ?? [];
$items = [];
$total = 0;

$unavailable = [];
foreach ($cart as $key => $quantity) {
    $ids = product_cart_ids($key);
    $product = $ids ? public_product($ids[0]) : null;
    $variants = $product ? active_product_variants($ids[0]) : [];
    $option = $product ? array_column($variants, null, 'id')[$ids[1]] ?? null : null;
    if (!$product || ($ids[1] && !$option) || (!$ids[1] && $variants)) {
        $unavailable[] = $key;
        continue;
    }
    $product['cart_key'] = $key;
    $product['variant_label'] = $option ? product_variant_label($option) : '';
    $product['price'] = $option['price'] ?? $product['price'];
    $product['stock'] = min(100, (int)$product['stock'], (int)($option['stock'] ?? $product['stock']));
    $product['image_path'] = $option['image_path'] ?? $product['image_path'];
    $product['qty'] = (int)$quantity;
    $items[] = $product;
    $total += (float)$product['price'] * $quantity;
}
?>
<section class="container section page-top">
    <div class="eyebrow">CHECKOUT FLOW</div>
    <h1 class="page-title">Giỏ hàng <em>của bạn</em></h1>
    <?php foreach ($unavailable as $key): ?>
        <form method="post" action="<?= h(url('cart')) ?>" class="notice notice-info">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="cart_update">
            <input type="hidden" name="cart_key" value="<?= h($key) ?>">
            <input type="hidden" name="quantity" value="0">
            Sản phẩm hoặc phân loại trong giỏ đã thay đổi.
            <button class="btn btn-ghost btn-sm">Bỏ mục này</button>
        </form>
    <?php endforeach; ?>
    <?php if (!$items): ?>
        <div class="panel empty-state">Giỏ hàng đang trống. <a href="<?= h(url('catalog')) ?>">Khám phá sản phẩm</a></div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="panel">
                <h2>Danh sách sản phẩm</h2>
                <?php foreach ($items as $p): ?>
                    <div class="cart-item">
                        <div class="thumb">
                            <?php if ($p['image_path']): ?><img src="<?= h($p['image_path']) ?>" alt=""><?php else: ?>⬡<?php endif; ?>
                        </div>
                        <div class="cart-item-name">
                            <b><?= h($p['name']) ?></b>
                            <?php if ($p['variant_label']): ?>
                                <small style="color:#7ce7ac">Phân loại: <?= h($p['variant_label']) ?></small>
                            <?php endif; ?>
                            <small><?= h($p['shop_name']) ?></small>
                            <span><?= money($p['price']) ?></span>
                        </div>
                        <form method="post" action="<?= h(url('cart')) ?>" class="cart-qty">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="cart_update">
                            <input type="hidden" name="cart_key" value="<?= h($p['cart_key']) ?>">
                            <input type="number" name="quantity" min="0" max="<?= $p['stock'] ?>" value="<?= $p['qty'] ?>">
                            <button class="btn btn-ghost btn-sm">Lưu</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="panel cart-summary">
                <h2>Tổng thanh toán</h2>
                <div class="summary-total"><span>Thành tiền</span><strong><?= money($total) ?></strong></div>
                <p class="muted">Nếu có sản phẩm từ nhiều shop, hệ thống tách thành đơn riêng cho từng shop.</p>
                <?php if (!$unavailable): ?>
                    <a class="btn btn-primary btn-lg" href="<?= h(url('checkout')) ?>">Tiến hành đặt hàng →</a>
                <?php endif; ?>
                <form method="post" action="<?= h(url('cart')) ?>">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="cart_clear">
                    <button class="btn btn-ghost btn-sm">Xóa giỏ hàng</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</section>