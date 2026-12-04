<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

$v = approved_vendor();
$quotes = vendor_custom_quotes((int)$v['id']);
$pendingCount = count(array_filter($quotes, static fn(array $q): bool => $q['status'] === 'pending_review'));
?>
<section class="container section page-top seller-portal">
  <div class="dash-layout">
    <?php require __DIR__ . '/../partials/side_nav.php'; ?>
    <div class="dash-main">
      <div class="eyebrow">YÊU CẦU GIA CÔNG IN 3D</div>
      <h1 class="page-title">Báo giá <em>file 3D khách gửi</em></h1>
      <p class="muted">Xem thông số file .STL/.OBJ/.3MF khách tải lên, chốt giá chính thức để khách đặt đơn hoặc từ chối nếu không phù hợp năng lực máy.</p>

      <div class="seller-mini-metrics">
        <div><span>Tổng yêu cầu</span><strong><?= count($quotes) ?></strong></div>
        <div><span>Chờ báo giá</span><strong><?= $pendingCount ?></strong></div>
      </div>

      <?php if (!$quotes): ?>
        <div class="panel empty-state">Chưa có khách hàng nào gửi yêu cầu báo giá in 3D tới xưởng của bạn.</div>
      <?php else: ?>
        <div class="sf-list">
          <?php foreach ($quotes as $q): ?>
            <article class="panel sf-card">
              <div class="order-head">
                <div>
                  <b>#<?= (int)$q['id'] ?> · <?= h($q['original_filename'] ?: basename((string)$q['file_path'])) ?></b>
                  <small>Khách: <?= h($q['customer_name']) ?> (<?= h($q['customer_email']) ?>) · <?= h($q['created_at']) ?></small>
                </div>
                <span class="status-pill"><?= h(quote_status_label((string)$q['status'])) ?></span>
              </div>
              <p class="muted">
                Vật liệu: <strong><?= h($q['material_name']) ?></strong><?= !empty($q['color']) ? ' · Màu: ' . h($q['color']) : '' ?> ·
                Thể tích: <?= h((string)$q['volume_cm3']) ?> cm³ · Infill <?= (int)$q['infill_percent'] ?>% · Lớp <?= h((string)$q['layer_height']) ?>mm · SL <?= (int)$q['quantity'] ?>
              </p>
              <?php if (!empty($q['notes'])): ?>
                <p class="muted">Ghi chú khách: <?= h($q['notes']) ?></p>
              <?php endif; ?>
              <div class="sf-actions">
                <a class="btn btn-outline btn-sm" href="<?= h($q['file_path']) ?>" download="<?= h($q['original_filename'] ?: 'model.stl') ?>">⬇ Tải file 3D</a>
                <a class="btn btn-outline btn-sm" href="<?= h(url('messages', ['vendor_id' => $v['id'], 'buyer_id' => $q['user_id']])) ?>">Nhắn tin khách</a>
              </div>

              <?php if (in_array($q['status'], ['pending_review', 'approved'], true)): ?>
                <form method="post" action="<?= h(url('vendor_quotes')) ?>" class="stack sf-mt-sm">
                  <?php csrf_field(); ?>
                  <input type="hidden" name="action" value="vendor_quote_update">
                  <input type="hidden" name="quote_id" value="<?= (int)$q['id'] ?>">
                  <div class="sf-grid-2">
                    <label>Giá chốt báo khách (VNĐ)
                      <input type="number" name="estimated_price" min="1000" max="1000000000" step="1000" required value="<?= (int)round((float)$q['estimated_price']) ?>">
                    </label>
                    <label>Ghi chú phản hồi cho khách
                      <input name="vendor_note" maxlength="255" value="<?= h($q['vendor_note'] ?? '') ?>" placeholder="Thời gian in dự kiến 2 ngày, đã bao gồm xử lý bề mặt...">
                    </label>
                  </div>
                  <div class="sf-actions">
                    <button type="submit" name="decision" value="approved" class="btn btn-primary btn-sm">Duyệt & gửi báo giá</button>
                    <button type="submit" name="decision" value="rejected" class="btn btn-ghost btn-sm" data-confirm="Từ chối yêu cầu báo giá này?">Từ chối</button>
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
