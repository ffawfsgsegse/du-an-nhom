<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

$u = need_login();
$uid = (int)$u['id'];
$myVendor = vendor_of_user($uid);
$myVendorId = ($myVendor && $myVendor['status'] === 'approved') ? (int)$myVendor['id'] : null;

$threads = shop_message_threads($uid, $myVendorId);
$activeVendorId = max(0, (int)($_GET['vendor_id'] ?? 0));
$activeBuyerId = max(0, (int)($_GET['buyer_id'] ?? 0));
$ctxProductId = max(0, (int)($_GET['product_id'] ?? 0));
$ctxOrderId = max(0, (int)($_GET['order_id'] ?? 0));

if ($activeVendorId === 0 && $threads) {
    $activeVendorId = (int)$threads[0]['vendor_id'];
    $activeBuyerId = (int)$threads[0]['user_id'];
} elseif ($activeVendorId > 0 && $activeBuyerId === 0) {
    $activeBuyerId = $uid;
}

$activeVendor = $activeVendorId > 0 ? dbone("SELECT id, user_id, shop_name FROM vendors WHERE id=? AND status='approved'", [$activeVendorId]) : null;
$activeBuyer = $activeBuyerId > 0 ? dbone('SELECT id, full_name FROM users WHERE id=?', [$activeBuyerId]) : null;
$isAllowedThread = $activeVendor && $activeBuyer && ($activeBuyerId === $uid || ($myVendorId && $activeVendorId === $myVendorId));
$messages = [];

if ($isAllowedThread) {
    $messages = shop_thread_messages($activeVendorId, $activeBuyerId);
    // Đánh dấu đã đọc các tin nhắn đến
    if ($myVendorId && $activeVendorId === $myVendorId && $activeBuyerId !== $uid) {
        execsql("UPDATE shop_messages SET is_read=1 WHERE vendor_id=? AND user_id=? AND sender_role='buyer' AND is_read=0", [$activeVendorId, $activeBuyerId]);
    } else {
        execsql("UPDATE shop_messages SET is_read=1 WHERE vendor_id=? AND user_id=? AND sender_role='vendor' AND is_read=0", [$activeVendorId, $activeBuyerId]);
    }
}
?>
<section class="container section page-top">
  <div class="eyebrow">HỘP THƯ TRỰC TIẾP</div>
  <h1 class="page-title">Tin nhắn <em>Người mua & Xưởng in</em></h1>

  <div class="sf-chat-layout sf-mt">
    <aside class="panel sf-chat-sidebar">
      <h2>Hội thoại (<?= count($threads) ?>)</h2>
      <?php if (!$threads && !$isAllowedThread): ?>
        <p class="muted">Chưa có cuộc trò chuyện nào. Hãy bấm <strong>Nhắn tin với xưởng</strong> trên trang sản phẩm, gian hàng hoặc đơn hàng để bắt đầu.</p>
      <?php else: ?>
        <div class="sf-thread-list">
          <?php foreach ($threads as $t):
            $isAct = ((int)$t['vendor_id'] === $activeVendorId && (int)$t['user_id'] === $activeBuyerId);
            $partner = ($myVendorId && (int)$t['vendor_id'] === $myVendorId && (int)$t['user_id'] !== $uid)
                ? 'Khách: ' . $t['buyer_name']
                : $t['shop_name'];
          ?>
            <a class="sf-thread-item <?= $isAct ? 'is-active' : '' ?>" href="<?= h(url('messages', ['vendor_id' => $t['vendor_id'], 'buyer_id' => $t['user_id']])) ?>">
              <div class="sf-card-head">
                <strong><?= h($partner) ?></strong>
                <?php if ((int)$t['unread_count'] > 0): ?><span class="sf-badge"><?= (int)$t['unread_count'] ?></span><?php endif; ?>
              </div>
              <p class="muted"><?= h(mb_substr((string)$t['last_message'], 0, 56, 'UTF-8')) ?></p>
              <small class="muted"><?= h($t['last_at']) ?></small>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </aside>

    <div class="panel sf-chat-main">
      <?php if (!$isAllowedThread): ?>
        <div class="empty-state">Chọn một hội thoại bên trái hoặc mở trang <a href="<?= h(url('catalog')) ?>">Khám phá sản phẩm</a> để nhắn tin trực tiếp với xưởng in.</div>
      <?php else:
        $amVendor = ($myVendorId && $activeVendorId === $myVendorId && $activeBuyerId !== $uid);
      ?>
        <div class="sf-chat-head">
          <div>
            <h2><?= h($amVendor ? 'Khách hàng: ' . $activeBuyer['full_name'] : $activeVendor['shop_name']) ?></h2>
            <?php if (!$amVendor): ?>
              <a class="sf-inline-link" href="<?= h(url('shop', ['id' => $activeVendorId])) ?>">Xem gian hàng →</a>
            <?php endif; ?>
          </div>
        </div>

        <div class="sf-chat-messages">
          <?php if (!$messages): ?>
            <p class="muted">Hãy gửi tin nhắn đầu tiên để trao đổi về mẫu in, vật liệu hoặc đơn hàng.</p>
          <?php else: ?>
            <?php foreach ($messages as $m):
              $mine = ($amVendor && $m['sender_role'] === 'vendor') || (!$amVendor && $m['sender_role'] === 'buyer');
            ?>
              <div class="sf-bubble <?= $mine ? 'is-mine' : 'is-theirs' ?>">
                <?php if (!empty($m['product_name'])): ?>
                  <small class="sf-bubble-ref">Sản phẩm: <?= h($m['product_name']) ?></small>
                <?php elseif (!empty($m['order_code'])): ?>
                  <small class="sf-bubble-ref">Đơn hàng: <?= h($m['order_code']) ?></small>
                <?php endif; ?>
                <div><?= nl2br(h($m['message'])) ?></div>
                <small><?= h($m['created_at']) ?></small>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <?php if (!$amVendor && (int)$activeVendor['user_id'] === $uid): ?>
          <p class="notice notice-info">Đây là gian hàng của bạn.</p>
        <?php else: ?>
          <form method="post" action="<?= h(url('messages', ['vendor_id' => $activeVendorId, 'buyer_id' => $activeBuyerId])) ?>" class="sf-chat-form">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="shop_message_send">
            <input type="hidden" name="vendor_id" value="<?= $activeVendorId ?>">
            <input type="hidden" name="buyer_id" value="<?= $activeBuyerId ?>">
            <?php if ($ctxProductId > 0): ?><input type="hidden" name="product_id" value="<?= $ctxProductId ?>"><?php endif; ?>
            <?php if ($ctxOrderId > 0): ?><input type="hidden" name="order_id" value="<?= $ctxOrderId ?>"><?php endif; ?>
            <input name="message" required maxlength="1500" placeholder="Nhập tin nhắn trao đổi với <?= h($amVendor ? 'khách hàng' : 'xưởng in') ?>..." autocomplete="off">
            <button class="btn btn-primary">Gửi</button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
