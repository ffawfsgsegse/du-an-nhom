<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

$u = need_role('client', 'vendor');
$uid = (int)$u['id'];
$shops = public_approved_shops();
$allMaterials = all_vendor_materials();
$preVendor = max(0, (int)($_GET['vendor_id'] ?? 0));
$quotes = user_custom_quotes($uid);
$defAddr = user_default_address($uid);
?>
<section class="container section page-top">
  <div class="eyebrow">GIA CÔNG IN 3D THEO YÊU CẦU</div>
  <h1 class="page-title">Đặt in <em>file 3D (.STL / .OBJ / .3MF)</em></h1>
  <p class="muted">Tải lên mô hình 3D của bạn, chọn xưởng in và vật liệu. Hệ thống ước tính giá tức thì theo thể tích cm³ và gửi xưởng chốt báo giá chính thức.</p>

  <div class="sf-two-col sf-mt">
    <div class="panel">
      <h2>Gửi yêu cầu báo giá mới</h2>
      <?php if (!$shops || !$allMaterials): ?>
        <p class="notice notice-info">Hiện chưa có xưởng in nào cấu hình vật liệu gia công.</p>
      <?php else: ?>
        <form method="post" enctype="multipart/form-data" action="<?= h(url('custom_quote')) ?>" class="stack" data-quote-form>
          <?php csrf_field(); ?>
          <input type="hidden" name="action" value="quote_create">

          <label>Tệp mô hình 3D (.STL, .OBJ, .3MF · tối đa 20MB)
            <input type="file" name="model_file" accept=".stl,.obj,.3mf" required>
          </label>

          <label>Chọn xưởng in
            <select name="vendor_id" required data-quote-vendor>
              <option value="">-- Chọn xưởng in --</option>
              <?php foreach ($shops as $s): ?>
                <option value="<?= (int)$s['id'] ?>" <?= $preVendor === (int)$s['id'] ? 'selected' : '' ?>>
                  <?= h($s['shop_name']) ?><?= !empty($s['printer_capacity']) ? ' · ' . h($s['printer_capacity']) : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>

          <label>Vật liệu in (theo xưởng đã chọn)
            <select name="material_id" required data-quote-material>
              <option value="">-- Chọn vật liệu --</option>
              <?php foreach ($allMaterials as $m): ?>
                <option value="<?= (int)$m['id'] ?>" data-vendor="<?= (int)$m['vendor_id'] ?>" data-price="<?= h((string)$m['price_per_cm3']) ?>">
                  <?= h($m['name']) ?> — <?= h(money($m['price_per_cm3'])) ?>/cm³ (<?= h($m['shop_name']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </label>

          <div class="sf-grid-2">
            <label>Thể tích dự kiến (cm³)
              <input type="number" name="volume_cm3" min="1" max="50000" step="0.5" value="25" required data-quote-volume>
            </label>
            <label>Màu sắc mong muốn
              <input name="color" maxlength="60" placeholder="Đen nhám, Trắng, Xám Resin...">
            </label>
          </div>

          <div class="sf-grid-3">
            <label>Độ đặc Infill (%)
              <select name="infill_percent" data-quote-infill>
                <option value="15">15% (Nhẹ · trưng bày)</option>
                <option value="20" selected>20% (Tiêu chuẩn)</option>
                <option value="40">40% (Chịu lực vừa)</option>
                <option value="60">60% (Cơ khí bền)</option>
                <option value="100">100% (Đặc hoàn toàn)</option>
              </select>
            </label>
            <label>Độ mịn lớp (mm)
              <select name="layer_height" data-quote-layer>
                <option value="0.12">0.12mm (Siêu mịn)</option>
                <option value="0.16">0.16mm (Chi tiết cao)</option>
                <option value="0.20" selected>0.20mm (Tiêu chuẩn)</option>
                <option value="0.28">0.28mm (In nhanh)</option>
              </select>
            </label>
            <label>Số lượng bản in
              <input type="number" name="quantity" min="1" max="100" value="1" required data-quote-qty>
            </label>
          </div>

          <label>Ghi chú kỹ thuật cho xưởng
            <textarea name="notes" maxlength="500" rows="2" placeholder="Yêu cầu độ dung sai, hướng đặt in, xử lý support..."></textarea>
          </label>

          <div class="sf-estimate-box">
            <span>Chi phí ước tính tạm thời</span>
            <strong data-quote-estimate>—</strong>
          </div>

          <button class="btn btn-primary btn-lg">Gửi yêu cầu báo giá →</button>
        </form>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h2>Yêu cầu báo giá của bạn (<?= count($quotes) ?>)</h2>
      <?php if (!$quotes): ?>
        <div class="empty-state">Bạn chưa gửi yêu cầu in 3D nào.</div>
      <?php else: ?>
        <div class="sf-list">
          <?php foreach ($quotes as $q): ?>
            <article class="sf-card <?= $q['status'] === 'approved' ? 'is-highlight' : '' ?>">
              <div class="sf-card-head">
                <strong>#<?= (int)$q['id'] ?> · <?= h($q['original_filename'] ?: basename((string)$q['file_path'])) ?></strong>
                <span class="status-pill"><?= h(quote_status_label((string)$q['status'])) ?></span>
              </div>
              <p class="muted">
                Xưởng: <a href="<?= h(url('shop', ['id' => $q['vendor_id']])) ?>"><?= h($q['shop_name']) ?></a> ·
                <?= h($q['material_name']) ?><?= !empty($q['color']) ? ' (' . h($q['color']) . ')' : '' ?> ·
                <?= h((string)$q['volume_cm3']) ?> cm³ · Infill <?= (int)$q['infill_percent'] ?>% · Lớp <?= h((string)$q['layer_height']) ?>mm · SL <?= (int)$q['quantity'] ?>
              </p>
              <p>Giá báo: <strong class="sf-accent"><?= h(money($q['estimated_price'])) ?></strong></p>
              <?php if (!empty($q['vendor_note'])): ?>
                <p class="notice notice-info">Phản hồi từ xưởng: <?= h($q['vendor_note']) ?></p>
              <?php endif; ?>

              <?php if ($q['status'] === 'approved'): ?>
                <form method="post" action="<?= h(url('custom_quote')) ?>" class="stack sf-mt-sm">
                  <?php csrf_field(); ?>
                  <input type="hidden" name="action" value="quote_order">
                  <input type="hidden" name="quote_id" value="<?= (int)$q['id'] ?>">
                  <div class="sf-grid-2">
                    <label>Người nhận<input name="receiver_name" required maxlength="100" value="<?= h($defAddr['receiver_name'] ?? $u['full_name']) ?>"></label>
                    <label>SĐT<input name="receiver_phone" required maxlength="20" value="<?= h($defAddr['receiver_phone'] ?? ($u['phone'] ?? '')) ?>"></label>
                  </div>
                  <label>Địa chỉ nhận hàng<input name="address" required minlength="10" maxlength="255" value="<?= h($defAddr['address'] ?? '') ?>" placeholder="Số nhà, đường, phường/xã, tỉnh/thành"></label>
                  <div class="sf-actions">
                    <select name="payment_option">
                      <option value="cod">Thanh toán COD</option>
                      <option value="wallet">Thanh toán bằng Ví 3DPrintHub</option>
                    </select>
                    <button class="btn btn-primary btn-sm">Xác nhận đặt đơn · <?= h(money($q['estimated_price'])) ?></button>
                  </div>
                </form>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
