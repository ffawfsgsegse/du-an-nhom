<?php defined('APP_BOOTSTRAPPED') || exit;
$pid = (int)($_GET['id'] ?? 0);
$p = public_product($pid);
$isPreview = false;

if (!$p && $pid > 0 && user()) {
    $raw = dbone(
        'SELECT p.*, c.name AS category_name, m.name AS material_name, v.shop_name, v.address AS shop_address, v.user_id AS vendor_user_id, pi.image_path
         FROM products p
         JOIN categories c ON c.id = p.category_id
         JOIN materials m ON m.id = p.material_id
         JOIN vendors v ON v.id = p.vendor_id
         LEFT JOIN product_images pi ON pi.product_id = p.id
         WHERE p.id = ? AND p.deleted_at IS NULL',
        [$pid]
    );
    $u = user();
    if ($raw && ((int)$raw['vendor_user_id'] === (int)$u['id'] || $u['role'] === 'admin')) {
        $p = $raw;
        $isPreview = true;
        $previewEdit = $u['role'] === 'admin' ? 'admin_product_edit' : 'vendor_product_edit';
        $previewList = $u['role'] === 'admin' ? 'admin_products' : 'vendor_products';
    }
}

if (!$p) {
    http_response_code(404);
} else {
    $variants = active_product_variants((int)$p['id']);
    $reviews = dball('SELECT r.*, u.full_name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.id DESC', [$p['id']]);
    $totalReviews = count($reviews);
    $avgRating = $totalReviews ? round(array_sum(array_column($reviews, 'rating')) / $totalReviews, 1) : 0;

    $materialsList = array_values(array_unique(array_column($variants, 'material_name')));
    $colorsList = array_values(array_unique(array_column($variants, 'color')));
    $sizesList = array_values(array_unique(array_column($variants, 'size_label')));
    $defaultVariant = $variants[0] ?? null;

    // Tạo danh sách Gallery ảnh (Ảnh chính + Ảnh các biến thể)
    $galleryItems = [];
    if (!empty($p['image_path'])) {
        $galleryItems[] = [
            'src' => $p['image_path'],
            'label' => 'Ảnh tổng quan',
            'variant_id' => $defaultVariant ? (int)$defaultVariant['id'] : 0,
        ];
    }
    foreach ($variants as $vr) {
        if (!empty($vr['image_path'])) {
            $galleryItems[] = [
                'src' => $vr['image_path'],
                'label' => $vr['material_name'] . ' · ' . $vr['color'] . ' · ' . $vr['size_label'],
                'variant_id' => (int)$vr['id'],
            ];
        }
    }
    $initialHeroImg = ($defaultVariant && !empty($defaultVariant['image_path']))
        ? $defaultVariant['image_path']
        : ($p['image_path'] ?? '');
}
?>
<style>
    .qty-stepper {
        display: inline-flex;
        align-items: center;
        height: 44px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.14);
        overflow: hidden;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .qty-stepper:focus-within,
    .qty-stepper:hover {
        border-color: rgba(124, 92, 255, 0.65);
        box-shadow: 0 0 0 3px rgba(124, 92, 255, 0.14);
    }
    .qty-stepper-btn {
        width: 42px;
        height: 100%;
        border: none;
        background: transparent;
        color: #e2e8f0;
        font-size: 1.15rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background 0.18s ease, color 0.18s ease;
        user-select: none;
    }
    .qty-stepper-btn:hover:not(:disabled) {
        background: rgba(124, 92, 255, 0.22);
        color: #ffffff;
    }
    .qty-stepper-btn:active:not(:disabled) {
        background: rgba(124, 92, 255, 0.35);
    }
    .qty-stepper-btn:disabled {
        opacity: 0.35;
        cursor: not-allowed;
    }
    .qty-stepper-input {
        width: 54px !important;
        height: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        border-left: 1px solid rgba(255, 255, 255, 0.08) !important;
        border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
        border-radius: 0 !important;
        background: rgba(0, 0, 0, 0.18) !important;
        color: #ffffff !important;
        font-size: 1rem !important;
        font-weight: 700 !important;
        text-align: center !important;
        box-shadow: none !important;
        -moz-appearance: textfield;
    }
    .qty-stepper-input::-webkit-outer-spin-button,
    .qty-stepper-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
</style>
<section class="container section page-top">
    <?php if (!$p): ?>
        <h2>Không tìm thấy sản phẩm đang bán.</h2>
        <a class="btn btn-outline" href="<?= h(url('catalog')) ?>">Trở về Khám phá</a>
    <?php else: ?>
        <?php if ($isPreview): ?>
            <div class="notice notice-info" style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
                <span>👁️ <b>Chế độ xem trước (Preview):</b> Sản phẩm đang ở trạng thái <b><?= h($p['status']) ?></b> — khách hàng chưa nhìn thấy cho đến khi được duyệt.</span>
                <div style="display:flex;gap:8px">
                    <a class="btn btn-outline btn-sm" href="<?= h(url($previewEdit, ['id' => $p['id']])) ?>">✎ Tiếp tục chỉnh sửa</a>
                    <a class="btn btn-ghost btn-sm" href="<?= h(url($previewList)) ?>">Danh sách sản phẩm</a>
                </div>
            </div>
        <?php endif; ?>

        <a class="back" href="<?= h(url($isPreview ? $previewList : 'catalog')) ?>">← <?= $isPreview ? 'Quay lại quản lý sản phẩm' : 'Quay lại tất cả sản phẩm' ?></a>
        <div class="detail">
            <div>
                <div class="detail-visual" id="productMainVisual">
                    <?php if ($initialHeroImg): ?>
                        <img id="mainProductImg" src="<?= h($initialHeroImg) ?>" alt="<?= h($p['name']) ?>">
                    <?php else: ?>
                        <span class="shape">⬡</span>
                    <?php endif; ?>
                </div>

                <?php if (count($galleryItems) > 1): ?>
                    <div id="productGalleryThumbs" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px">
                        <?php foreach ($galleryItems as $gIdx => $gItem): ?>
                            <button type="button"
                                class="gallery-thumb-btn"
                                data-src="<?= h($gItem['src']) ?>"
                                data-variant-id="<?= (int)$gItem['variant_id'] ?>"
                                title="<?= h($gItem['label']) ?>"
                                style="padding:3px;border-radius:10px;border:2px solid <?= $gItem['src'] === $initialHeroImg ? '#6ee7ff' : 'rgba(255,255,255,.12)' ?>;background:rgba(255,255,255,.03);cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:4px;max-width:82px">
                                <img src="<?= h($gItem['src']) ?>" alt="<?= h($gItem['label']) ?>" style="width:68px;height:68px;object-fit:cover;border-radius:7px;display:block">
                                <span style="font-size:0.7rem;color:#cbd5e1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:72px"><?= h($gItem['label']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="detail-info">
                <div class="eyebrow"><?= h($p['category_name']) ?> · <?= h($p['shop_name']) ?></div>
                <h1><?= h($p['name']) ?></h1>
                <p class="muted">Sản phẩm được cung cấp bởi <?= h($p['shop_name']) ?> · <?= h($p['shop_address']) ?></p>

                <div class="big-price" id="variantPriceDisplay"><?= money($defaultVariant ? $defaultVariant['price'] : $p['price']) ?></div>

                <div class="static-tags">
                    <span>Vật liệu gốc: <?= h($p['material_name']) ?></span>
                    <span><?= h($p['dimensions'] ?: 'Kích thước tiêu chuẩn') ?></span>
                    <?php if (min((int)$p['shipping_weight_grams'], (int)$p['shipping_length_cm'],
                        (int)$p['shipping_width_cm'], (int)$p['shipping_height_cm']) > 0): ?>
                        <span>Đóng gói <?= (int)$p['shipping_weight_grams'] ?> g · <?= (int)$p['shipping_length_cm'] ?> × <?= (int)$p['shipping_width_cm'] ?> × <?= (int)$p['shipping_height_cm'] ?> cm</span>
                    <?php endif; ?>
                    <span id="variantStockBadge">Còn <?= h((string)($defaultVariant ? $defaultVariant['stock'] : $p['stock'])) ?> sản phẩm</span>
                    <?php if ($totalReviews): ?><span>★ <?= $avgRating ?>/5 (<?= $totalReviews ?> đánh giá)</span><?php endif; ?>
                </div>

                <?php if ($variants): ?>
                    <div class="stack" style="margin:18px 0;padding:16px;border-radius:14px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08)">
                        <div>
                            <small class="muted" style="display:block;margin-bottom:6px;font-weight:600">1. Chọn vật liệu in:</small>
                            <div style="display:flex;flex-wrap:wrap;gap:8px" id="attrMaterialGroup">
                                <?php foreach ($materialsList as $mName): ?>
                                    <button type="button" class="btn btn-sm attr-pill <?= $mName === $defaultVariant['material_name'] ? 'btn-primary' : 'btn-outline' ?>" data-attr="material_name" data-val="<?= h($mName) ?>">
                                        <?= h($mName) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div>
                            <small class="muted" style="display:block;margin-bottom:6px;font-weight:600">2. Chọn màu sắc:</small>
                            <div style="display:flex;flex-wrap:wrap;gap:8px" id="attrColorGroup">
                                <?php foreach ($colorsList as $cName): ?>
                                    <button type="button" class="btn btn-sm attr-pill <?= $cName === $defaultVariant['color'] ? 'btn-primary' : 'btn-outline' ?>" data-attr="color" data-val="<?= h($cName) ?>">
                                        <?= h($cName) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div>
                            <small class="muted" style="display:block;margin-bottom:6px;font-weight:600">3. Chọn kích thước / độ phân giải:</small>
                            <div style="display:flex;flex-wrap:wrap;gap:8px" id="attrSizeGroup">
                                <?php foreach ($sizesList as $sName): ?>
                                    <button type="button" class="btn btn-sm attr-pill <?= $sName === $defaultVariant['size_label'] ? 'btn-primary' : 'btn-outline' ?>" data-attr="size_label" data-val="<?= h($sName) ?>">
                                        <?= h($sName) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div id="variantSelectionNote" class="muted" style="font-size:0.9rem">
                            Đang chọn: <b><?= h($defaultVariant['material_name'] . ' · ' . $defaultVariant['color'] . ' · ' . $defaultVariant['size_label']) ?></b>
                        </div>
                    </div>
                <?php endif; ?>

                <?php $initMaxStock = max(1, min(100, (int)($defaultVariant ? $defaultVariant['stock'] : $p['stock']))); ?>
                <?php if ($isPreview): ?>
                    <div class="stack buy-form">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap">
                            <span class="muted" style="font-size:0.95rem;font-weight:600">Số lượng mua</span>
                            <div class="qty-stepper" style="opacity:0.6">
                                <button type="button" class="qty-stepper-btn" disabled>−</button>
                                <input type="number" id="buyQtyInput" class="qty-stepper-input" min="1" max="<?= $initMaxStock ?>" value="1" disabled>
                                <button type="button" class="qty-stepper-btn" disabled>+</button>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline btn-lg" id="addToCartBtn" disabled>Chế độ xem trước (Chưa mở bán)</button>
                    </div>
                <?php else: ?>
                    <form method="post" action="<?= h(url('product', ['id' => $p['id']])) ?>" class="stack buy-form" id="addToCartForm">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="action" value="cart_add">
                        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                        <input type="hidden" name="variant_id" id="selectedVariantId" value="<?= $defaultVariant ? (int)$defaultVariant['id'] : 0 ?>">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap">
                            <span class="muted" style="font-size:0.95rem;font-weight:600">Số lượng mua</span>
                            <div class="qty-stepper">
                                <button type="button" id="qtyMinusBtn" class="qty-stepper-btn" aria-label="Giảm số lượng">−</button>
                                <input type="number" name="quantity" id="buyQtyInput" class="qty-stepper-input" min="1" max="<?= $initMaxStock ?>" value="1" required>
                                <button type="button" id="qtyPlusBtn" class="qty-stepper-btn" aria-label="Tăng số lượng">+</button>
                            </div>
                        </div>
                        <button class="btn btn-primary btn-lg" id="addToCartBtn" <?= ((int)($defaultVariant ? $defaultVariant['stock'] : $p['stock']) < 1) ? 'disabled' : '' ?>>
                            <?= ((int)($defaultVariant ? $defaultVariant['stock'] : $p['stock']) < 1) ? 'Phân loại này đã hết hàng' : '🛒 Thêm vào giỏ hàng' ?>
                        </button>
                    </form>
                <?php endif; ?>
                <p class="muted">Thanh toán khi nhận hàng (COD) hoặc thanh toán bằng Ví 3DPrintHub.</p>
            </div>
        </div>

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

<?php if ($p): ?>
    <script>
        (function() {
            const isPreview = <?= $isPreview ? 'true' : 'false' ?>;
            const qtyInput = document.getElementById('buyQtyInput');
            const minusBtn = document.getElementById('qtyMinusBtn');
            const plusBtn = document.getElementById('qtyPlusBtn');

            function syncQtyBounds() {
                if (!qtyInput || isPreview) return;
                const maxVal = Math.max(1, Number(qtyInput.max) || 1);
                let cur = parseInt(qtyInput.value, 10);
                if (isNaN(cur) || cur < 1) cur = 1;
                if (cur > maxVal) cur = maxVal;
                qtyInput.value = cur;
                if (minusBtn) minusBtn.disabled = (cur <= 1);
                if (plusBtn) plusBtn.disabled = (cur >= maxVal);
            }

            if (!isPreview && qtyInput) {
                minusBtn?.addEventListener('click', () => {
                    qtyInput.value = Math.max(1, (parseInt(qtyInput.value, 10) || 1) - 1);
                    syncQtyBounds();
                });
                plusBtn?.addEventListener('click', () => {
                    const maxVal = Math.max(1, Number(qtyInput.max) || 1);
                    qtyInput.value = Math.min(maxVal, (parseInt(qtyInput.value, 10) || 1) + 1);
                    syncQtyBounds();
                });
                qtyInput.addEventListener('change', syncQtyBounds);
                qtyInput.addEventListener('input', syncQtyBounds);
                syncQtyBounds();
            }

            <?php if (!empty($variants)): ?>
            const defaultProductImg = <?= json_encode($p['image_path'] ?? '', JSON_UNESCAPED_UNICODE) ?>;
            const variants = <?= json_encode($variants, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            const state = {
                material_name: variants[0].material_name,
                color: variants[0].color,
                size_label: variants[0].size_label
            };

            const priceEl = document.getElementById('variantPriceDisplay');
            const stockBadge = document.getElementById('variantStockBadge');
            const noteEl = document.getElementById('variantSelectionNote');
            const variantInput = document.getElementById('selectedVariantId');
            const submitBtn = document.getElementById('addToCartBtn');
            const visualBox = document.getElementById('productMainVisual');

            function formatVND(num) {
                return Number(num).toLocaleString('vi-VN') + 'đ';
            }

            function setHeroImage(src) {
                if (!visualBox || !src) return;
                let img = document.getElementById('mainProductImg');
                if (!img) {
                    img = document.createElement('img');
                    img.id = 'mainProductImg';
                    img.alt = '';
                    visualBox.replaceChildren(img);
                }
                img.src = src;
                document.querySelectorAll('.gallery-thumb-btn').forEach(btn => {
                    btn.style.borderColor = (btn.dataset.src === src) ? '#6ee7ff' : 'rgba(255,255,255,.12)';
                });
            }

            function updateUI(overrideImgSrc) {
                document.querySelectorAll('.attr-pill').forEach(btn => {
                    const attr = btn.dataset.attr;
                    const val = btn.dataset.val;
                    if (state[attr] === val) {
                        btn.classList.remove('btn-outline');
                        btn.classList.add('btn-primary');
                    } else {
                        btn.classList.remove('btn-primary');
                        btn.classList.add('btn-outline');
                    }
                });

                const matched = variants.find(v =>
                    v.material_name === state.material_name &&
                    v.color === state.color &&
                    v.size_label === state.size_label
                );

                if (!matched) {
                    priceEl.textContent = 'Không có sẵn tổ hợp này';
                    stockBadge.textContent = 'Hết hàng';
                    noteEl.textContent = `Tổ hợp ${state.material_name} · ${state.color} · ${state.size_label} hiện không có sẵn.`;
                    if (variantInput) variantInput.value = '0';
                    if (!isPreview && submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Không khả dụng';
                    }
                    if (overrideImgSrc) setHeroImage(overrideImgSrc);
                    return;
                }

                priceEl.textContent = formatVND(matched.price);
                stockBadge.textContent = `Còn ${matched.stock} sản phẩm`;
                noteEl.textContent = `Đang chọn ${matched.material_name} · ${matched.color} · ${matched.size_label}`;
                if (variantInput) variantInput.value = matched.id;

                const targetImg = overrideImgSrc || matched.image_path || defaultProductImg;
                if (targetImg) setHeroImage(targetImg);

                if (!isPreview && submitBtn) {
                    if (Number(matched.stock) > 0) {
                        qtyInput.max = Math.min(100, Number(matched.stock));
                        syncQtyBounds();
                        submitBtn.disabled = false;
                        submitBtn.textContent = '🛒 Thêm vào giỏ hàng';
                    } else {
                        qtyInput.max = 1;
                        qtyInput.value = 1;
                        if (minusBtn) minusBtn.disabled = true;
                        if (plusBtn) plusBtn.disabled = true;
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Phân loại này đã hết hàng';
                    }
                }
            }

            // Chiều 1: Bấm chọn nút thuộc tính -> tự nhảy sang ảnh biến thể tương ứng
            document.querySelectorAll('.attr-pill').forEach(btn => {
                btn.addEventListener('click', () => {
                    const attr = btn.dataset.attr;
                    state[attr] = btn.dataset.val;

                    const exact = variants.find(v => v.material_name === state.material_name && v.color === state.color && v.size_label === state.size_label);
                    if (!exact) {
                        const fallback = variants.find(v => v[attr] === state[attr]);
                        if (fallback) {
                            state.material_name = fallback.material_name;
                            state.color = fallback.color;
                            state.size_label = fallback.size_label;
                        }
                    }
                    updateUI();
                });
            });

            // Chiều 2: Bấm vào hình ảnh thu nhỏ -> tự động chuyển sang biến thể & thuộc tính của ảnh đó
            document.querySelectorAll('.gallery-thumb-btn').forEach(thumb => {
                thumb.addEventListener('click', () => {
                    const vid = Number(thumb.dataset.variantId || 0);
                    const src = thumb.dataset.src || '';
                    const targetVar = variants.find(v => Number(v.id) === vid);
                    if (targetVar) {
                        state.material_name = targetVar.material_name;
                        state.color = targetVar.color;
                        state.size_label = targetVar.size_label;
                    }
                    updateUI(src);
                });
            });
            <?php endif; ?>
        })();
    </script>
<?php endif; ?>