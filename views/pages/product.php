<<<<<<< HEAD
<?php defined('APP_BOOTSTRAPPED') || exit;
$p = public_product((int)($_GET['id'] ?? 0));
if (!$p) {
    http_response_code(404);
} else {
    $reviews = dball('SELECT r.*, u.full_name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.id DESC', [$p['id']]);
    $totalReviews = count($reviews);
    $avgRating = $totalReviews ? round(array_sum(array_column($reviews, 'rating')) / $totalReviews, 1) : 0;
}
?>
<section class="container section page-top">
    <?php if (!$p): ?>
        <h2>Không tìm thấy sản phẩm đang bán.</h2>
        <a class="btn btn-outline" href="<?= h(url('catalog')) ?>">Trở về Khám phá</a>
    <?php else: ?>
        <a class="back" href="<?= h(url('catalog')) ?>">← Quay lại tất cả sản phẩm</a>
        <div class="detail">
            <div class="detail-visual">
                <?php if ($p['image_path']): ?><img src="<?= h($p['image_path']) ?>" alt="<?= h($p['name']) ?>"><?php else: ?><span class="shape">⬡</span><?php endif; ?>
            </div>
            <div class="detail-info">
                <div class="eyebrow"><?= h($p['category_name']) ?> · <?= h($p['shop_name']) ?></div>
                <h1><?= h($p['name']) ?></h1>
                <p class="muted">Sản phẩm được cung cấp bởi <?= h($p['shop_name']) ?> · <?= h($p['shop_address']) ?></p>
                <div class="big-price"><?= money($p['price']) ?></div>
                <div class="static-tags">
                    <span>Vật liệu: <?= h($p['material_name']) ?></span>
                    <span><?= h($p['dimensions'] ?: 'Kích thước liên hệ shop') ?></span>
                    <span>Còn <?= h($p['stock']) ?> sản phẩm</span>
                    <?php if ($totalReviews): ?><span>★ <?= $avgRating ?>/5 (<?= $totalReviews ?> đánh giá)</span><?php endif; ?>
                </div>
                <?php if ((int)$p['stock'] > 0): ?>
                    <form method="post" action="<?= h(url('product', ['id' => $p['id']])) ?>" class="stack buy-form">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="action" value="cart_add">
                        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                        <label>Số lượng<input type="number" name="quantity" min="1" max="<?= $p['stock'] ?>" value="1" required></label>
                        <button class="btn btn-primary btn-lg">🛒 Thêm vào giỏ hàng</button>
                    </form>
                <?php else: ?>
                    <p class="notice notice-info">Sản phẩm đã hết hàng.</p>
                <?php endif; ?>
                <p class="muted">Thanh toán khi nhận hàng (COD) hoặc QR ngân hàng DEMO. Không có giao dịch tiền thật.</p>
            </div>
        </div>

        <?php
        $shopPolicies = [
            'Sản xuất và giao hàng' => $p['production_delivery_policy'],
            'Hủy đơn và hoàn tiền' => $p['cancellation_refund_policy'],
            'Đổi trả và bảo hành' => $p['return_warranty_policy'],
            'Ghi chú chính sách khác' => $p['other_policy'],
        ];
        $hasShopPolicies = count(array_filter($shopPolicies, static fn($policy) => trim((string)$policy) !== '')) > 0;
        ?>
        <?php if ($hasShopPolicies): ?>
            <section class="section">
                <div class="panel">
                    <div class="eyebrow">CHÍNH SÁCH SHOP</div>
                    <h2>Thông tin từ <?= h($p['shop_name']) ?></h2>
                    <?php foreach ($shopPolicies as $title => $policy): ?>
                        <?php if (trim((string)$policy) !== ''): ?>
                            <div>
                                <h3><?= h($title) ?></h3>
                                <p><?= nl2br(h($policy)) ?></p>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <div class="section">
            <div class="section-head">
                <div>
                    <div class="eyebrow">CUSTOMER REVIEWS</div>
                    <h2>Đánh giá <em>sản phẩm</em> (<?= $totalReviews ?>)</h2>
                </div>
                <?php if ($totalReviews): ?>
                    <span class="status-pill">★ <?= $avgRating ?> / 5.0</span>
                <?php endif; ?>
            </div>

            <div class="checkout-grid">
                <div class="panel">
                    <h2>Viết đánh giá của bạn</h2>
                    <?php if (user()): ?>
                        <form method="post" action="<?= h(url('product', ['id' => $p['id']])) ?>" class="stack">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="review_add">
                            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                            <label>Số sao đánh giá
                                <select name="rating">
                                    <option value="5" selected>★★★★★ (5/5 - Tuyệt vời)</option>
                                    <option value="4">★★★★☆ (4/5 - Hài lòng)</option>
                                    <option value="3">★★★☆☆ (3/5 - Bình thường)</option>
                                    <option value="2">★★☆☆☆ (2/5 - Không hài lòng)</option>
                                    <option value="1">★☆☆☆☆ (1/5 - Tệ)</option>
                                </select>
                            </label>
                            <label>Nhận xét chi tiết
                                <textarea name="comment" required minlength="5" maxlength="1000" rows="3" placeholder="Chia sẻ cảm nhận về độ mịn lớp in, vật liệu, đóng gói..."></textarea>
                            </label>
                            <button class="btn btn-primary">Gửi đánh giá →</button>
                        </form>
                    <?php else: ?>
                        <p class="muted">Vui lòng đăng nhập để gửi nhận xét cho sản phẩm này.</p>
                        <a class="btn btn-primary" href="<?= h(url('login', ['redirect' => 'product', 'id' => $p['id']])) ?>">Đăng nhập ngay</a>
                    <?php endif; ?>
                </div>

                <div>
                    <?php if (!$reviews): ?>
                        <div class="panel empty-state">Chưa có đánh giá nào cho sản phẩm này.</div>
                    <?php else: ?>
                        <?php foreach ($reviews as $r): ?>
                            <div class="panel order-panel" style="margin-top:0">
                                <div class="order-head">
                                    <div>
                                        <b><?= h($r['full_name']) ?></b>
                                        <small><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></small>
                                    </div>
                                    <span class="status-pill" style="color:#ffd166"><?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?></span>
                                </div>
                                <p style="margin:14px 0 0;color:#d6def0;line-height:1.6"><?= nl2br(h($r['comment'])) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>
=======
<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

$p = public_product((int)($_GET['id'] ?? 0));
if (!$p) {
    http_response_code(404);
}
$u = user();
$uid = $u ? (int)$u['id'] : 0;
$gallery = [];
$reviews = [];
$rating = ['count' => 0, 'avg' => 0];
$canReview = false;
$myReview = null;
$wishlisted = false;
$related = [];

if ($p) {
    if (!empty($p['image_path'])) {
        $gallery[] = (string)$p['image_path'];
    }
    foreach (product_gallery_images((int)$p['id']) as $img) {
        if (!in_array($img['image_path'], $gallery, true)) {
            $gallery[] = (string)$img['image_path'];
        }
    }
    $reviews = product_reviews((int)$p['id']);
    $rating = product_rating_summary((int)$p['id']);
    $related = related_products((int)$p['id'], (int)$p['category_id'], 4);
    if ($uid > 0) {
        $canReview = user_can_review_product($uid, (int)$p['id']);
        $myReview = user_product_review($uid, (int)$p['id']);
        $wishlisted = is_wishlisted($uid, (int)$p['id']);
    }
}
?>
<section class="container section page-top">
  <?php if (!$p): ?>
    <h2>Không tìm thấy sản phẩm đang bán.</h2>
    <a class="btn btn-outline" href="<?= h(url('catalog')) ?>">Trở về Khám phá</a>
  <?php else: ?>
    <a class="back" href="<?= h(url('catalog')) ?>">← Quay lại tất cả sản phẩm</a>
    <div class="detail">
      <div class="detail-gallery" data-product-gallery>
        <div class="detail-visual">
          <?php if ($gallery): ?>
            <img src="<?= h($gallery[0]) ?>" alt="<?= h($p['name']) ?>" data-gallery-main>
          <?php else: ?>
            <span class="shape">⬡</span>
          <?php endif; ?>
        </div>
        <?php if (count($gallery) > 1): ?>
          <div class="detail-thumbs" role="list">
            <?php foreach ($gallery as $idx => $imgPath): ?>
              <button type="button" class="detail-thumb <?= $idx === 0 ? 'is-active' : '' ?>" data-gallery-thumb="<?= h($imgPath) ?>" aria-label="Xem ảnh <?= $idx + 1 ?>">
                <img src="<?= h($imgPath) ?>" alt="<?= h($p['name']) ?> ảnh <?= $idx + 1 ?>">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="detail-info">
        <div class="eyebrow">
          <?= h($p['category_name']) ?> ·
          <a href="<?= h(url('shop', ['id' => $p['vendor_id']])) ?>"><?= h($p['shop_name']) ?></a>
        </div>
        <h1><?= h($p['name']) ?></h1>
        <p class="muted">
          Cung cấp bởi <a href="<?= h(url('shop', ['id' => $p['vendor_id']])) ?>"><strong><?= h($p['shop_name']) ?></strong></a>
          · <?= h($p['shop_address']) ?>
          <?php if ($rating['count'] > 0): ?>
            · <strong class="sf-star">★ <?= h((string)$rating['avg']) ?></strong> (<?= (int)$rating['count'] ?> đánh giá)
          <?php endif; ?>
        </p>

        <div class="big-price"><?= money($p['price']) ?></div>

        <div class="static-tags">
          <span>Vật liệu: <?= h($p['material_name']) ?></span>
          <span><?= h($p['dimensions'] ?: 'Kích thước liên hệ shop') ?></span>
          <span>Còn <?= h($p['stock']) ?> sản phẩm</span>
          <?php if (!empty($p['shop_capacity'])): ?><span>Máy in: <?= h($p['shop_capacity']) ?></span><?php endif; ?>
        </div>

        <?php if ((int)$p['stock'] > 0): ?>
          <form method="post" action="<?= h(url('product', ['id' => $p['id']])) ?>" class="stack buy-form">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="cart_add">
            <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
            <label>Số lượng
              <input type="number" name="quantity" min="1" max="<?= (int)$p['stock'] ?>" value="1" required>
            </label>
            <button class="btn btn-primary btn-lg">🛒 Thêm vào giỏ hàng</button>
          </form>
        <?php else: ?>
          <p class="notice notice-info">Sản phẩm đã hết hàng.</p>
        <?php endif; ?>

        <div class="sf-actions sf-mt-sm">
          <?php if ($u): ?>
            <form method="post" action="<?= h(url('product', ['id' => $p['id']])) ?>" class="inline-form">
              <?php csrf_field(); ?>
              <input type="hidden" name="action" value="wishlist_toggle">
              <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
              <button class="btn btn-outline btn-sm"><?= $wishlisted ? '♥ Đã yêu thích' : '♡ Lưu yêu thích' ?></button>
            </form>
          <?php else: ?>
            <a class="btn btn-outline btn-sm" href="<?= h(url('login')) ?>">♡ Đăng nhập để yêu thích</a>
          <?php endif; ?>
          <a class="btn btn-outline btn-sm" href="<?= h(url('shop', ['id' => $p['vendor_id']])) ?>">Xem gian hàng</a>
          <a class="btn btn-outline btn-sm" href="<?= h(url('messages', ['vendor_id' => $p['vendor_id'], 'product_id' => $p['id']])) ?>">Nhắn tin xưởng</a>
        </div>

        <p class="muted sf-mt-sm">Hỗ trợ thanh toán COD khi nhận hàng, Ví 3DPrintHub (nạp SePay / VietQR) và giao vận Viettel Post.</p>
      </div>
    </div>

    <div class="panel sf-mt">
      <h2>Mô tả & Thông số chi tiết</h2>
      <?php if (!empty($p['description'])): ?>
        <div class="sf-prose"><?= nl2br(h($p['description'])) ?></div>
      <?php else: ?>
        <p class="muted">
          Sản phẩm được gia công in 3D từ vật liệu <strong><?= h($p['material_name']) ?></strong> tại xưởng
          <strong><?= h($p['shop_name']) ?></strong> (<?= h($p['dimensions'] ?: 'kích thước theo chuẩn mẫu') ?>).
          Liên hệ trực tiếp xưởng nếu bạn muốn điều chỉnh tỷ lệ hoặc màu sắc riêng.
        </p>
      <?php endif; ?>
    </div>

    <div class="panel sf-mt" id="reviews">
      <div class="sf-card-head">
        <h2>Đánh giá sản phẩm (<?= (int)$rating['count'] ?>)</h2>
        <?php if ($rating['count'] > 0): ?>
          <span class="status-pill">★ <?= h((string)$rating['avg']) ?> / 5.0</span>
        <?php endif; ?>
      </div>

      <?php if ($u && $canReview): ?>
        <form method="post" action="<?= h(url('product', ['id' => $p['id']])) ?>" class="stack sf-card sf-mb">
          <?php csrf_field(); ?>
          <input type="hidden" name="action" value="review_save">
          <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <strong><?= $myReview ? 'Cập nhật đánh giá của bạn' : 'Viết đánh giá của bạn' ?></strong>
          <label>Chấm điểm sao
            <select name="rating" required>
              <?php for ($s = 5; $s >= 1; $s--): ?>
                <option value="<?= $s ?>" <?= ($myReview && (int)$myReview['rating'] === $s) ? 'selected' : '' ?>>
                  <?= str_repeat('★', $s) ?> (<?= $s ?>/5)
                </option>
              <?php endfor; ?>
            </select>
          </label>
          <label>Nhận xét chi tiết (chất lượng lớp in, đóng gói, giao hàng...)
            <textarea name="comment" required minlength="3" maxlength="1000" rows="3" placeholder="Chia sẻ trải nghiệm thực tế của bạn về sản phẩm..."><?= h($myReview['comment'] ?? '') ?></textarea>
          </label>
          <button class="btn btn-primary btn-sm"><?= $myReview ? 'Cập nhật đánh giá' : 'Gửi đánh giá' ?></button>
        </form>
      <?php elseif ($u): ?>
        <p class="notice notice-info sf-mb">Chỉ khách hàng đã mua và hoàn tất đơn chứa sản phẩm này mới có thể gửi đánh giá.</p>
      <?php else: ?>
        <p class="notice notice-info sf-mb"><a href="<?= h(url('login')) ?>">Đăng nhập</a> để viết đánh giá sau khi mua hàng.</p>
      <?php endif; ?>

      <?php if (!$reviews): ?>
        <p class="muted">Chưa có đánh giá nào cho sản phẩm này.</p>
      <?php else: ?>
        <div class="sf-list">
          <?php foreach ($reviews as $r): ?>
            <article class="sf-card">
              <div class="sf-card-head">
                <strong><?= h($r['full_name']) ?></strong>
                <span class="sf-star"><?= str_repeat('★', max(1, min(5, (int)$r['rating']))) ?></span>
              </div>
              <p><?= nl2br(h($r['comment'] ?? '')) ?></p>
              <small class="muted"><?= h($r['created_at']) ?></small>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($related): ?>
      <div class="sf-mt">
        <div class="catalog-header">
          <h2>Sản phẩm liên quan</h2>
          <a href="<?= h(url('catalog', ['category' => $p['category_id']])) ?>">Xem thêm cùng danh mục →</a>
        </div>
        <div class="product-grid">
          <?php foreach ($related as $p) require __DIR__ . '/../partials/product_card.php'; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>
>>>>>>> origin/Chi-Bao
