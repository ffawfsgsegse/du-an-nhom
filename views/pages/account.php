<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

$u = need_login();
$uid = (int)$u['id'];
$tab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'profile';
if (!in_array($tab, ['profile', 'addresses', 'wallet', 'wishlist', 'notifications'], true)) {
    $tab = 'profile';
}
$pg = max(1, (int)($_GET['p'] ?? 1));
$txType = is_string($_GET['type'] ?? null) ? trim($_GET['type']) : '';
$unreadNotifs = unread_notification_count($uid);
$wishCount = user_wishlist_count($uid);
$walletRow = dbone('SELECT balance FROM wallet_accounts WHERE user_id=?', [$uid]);
$walletBal = (int)($walletRow['balance'] ?? 0);
?>
<section class="container section page-top">
  <div class="eyebrow">TÀI KHOẢN CÁ NHÂN</div>
  <div class="account-head">
    <div>
      <h1 class="page-title">Xin chào, <em><?= h($u['full_name']) ?></em></h1>
      <p class="muted"><?= h($u['email']) ?> · Vai trò: <?= h(['admin' => 'Quản trị viên', 'vendor' => 'Người bán / Xưởng in', 'client' => 'Khách hàng'][$u['role']] ?? $u['role']) ?></p>
    </div>
    <div class="account-quick-links">
      <a class="btn btn-outline btn-sm" href="<?= h(url('my_orders')) ?>">Đơn hàng của tôi</a>
      <a class="btn btn-outline btn-sm" href="<?= h(url('custom_quote')) ?>">Đặt in 3D</a>
      <a class="btn btn-outline btn-sm" href="<?= h(url('messages')) ?>">Tin nhắn</a>
    </div>
  </div>

  <nav class="ui-pills account-tabs" aria-label="Mục tài khoản">
    <a class="<?= $tab === 'profile' ? 'selected' : '' ?>" href="<?= h(url('account', ['tab' => 'profile'])) ?>">Hồ sơ & Bảo mật</a>
    <a class="<?= $tab === 'addresses' ? 'selected' : '' ?>" href="<?= h(url('account', ['tab' => 'addresses'])) ?>">Sổ địa chỉ</a>
    <a class="<?= $tab === 'wallet' ? 'selected' : '' ?>" href="<?= h(url('account', ['tab' => 'wallet'])) ?>">Lịch sử ví (<?= h(money($walletBal)) ?>)</a>
    <a class="<?= $tab === 'wishlist' ? 'selected' : '' ?>" href="<?= h(url('account', ['tab' => 'wishlist'])) ?>">Yêu thích<?= $wishCount > 0 ? ' (' . $wishCount . ')' : '' ?></a>
    <a class="<?= $tab === 'notifications' ? 'selected' : '' ?>" href="<?= h(url('account', ['tab' => 'notifications'])) ?>">Thông báo<?= $unreadNotifs > 0 ? ' (' . $unreadNotifs . ')' : '' ?></a>
  </nav>

  <?php if ($tab === 'profile'): ?>
    <div class="sf-two-col">
      <div class="panel">
        <h2>Thông tin cá nhân</h2>
        <form method="post" action="<?= h(url('account', ['tab' => 'profile'])) ?>" class="stack">
          <?php csrf_field(); ?>
          <input type="hidden" name="action" value="profile_update">
          <label>Họ và tên
            <input name="full_name" required minlength="2" maxlength="100" value="<?= h($u['full_name']) ?>">
          </label>
          <label>Email đăng nhập
            <input type="email" value="<?= h($u['email']) ?>" disabled>
          </label>
          <label>Số điện thoại
            <input type="tel" name="phone" maxlength="20" placeholder="0901234567" value="<?= h($u['phone'] ?? '') ?>">
          </label>
          <button class="btn btn-primary">Lưu thông tin</button>
        </form>
      </div>

      <div class="panel">
        <h2>Đổi mật khẩu</h2>
        <form method="post" action="<?= h(url('account', ['tab' => 'profile'])) ?>" class="stack">
          <?php csrf_field(); ?>
          <input type="hidden" name="action" value="password_change">
          <label>Mật khẩu hiện tại
            <input type="password" name="current_password" required autocomplete="current-password">
          </label>
          <label>Mật khẩu mới (tối thiểu 8 ký tự)
            <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
          </label>
          <label>Xác nhận mật khẩu mới
            <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
          </label>
          <button class="btn btn-outline">Cập nhật mật khẩu</button>
        </form>
      </div>
    </div>

  <?php elseif ($tab === 'addresses'): $addresses = user_addresses($uid); ?>
    <div class="sf-two-col">
      <div class="panel">
        <h2>Địa chỉ đã lưu (<?= count($addresses) ?>/10)</h2>
        <?php if (!$addresses): ?>
          <p class="muted">Bạn chưa lưu địa chỉ giao hàng nào. Lưu sẵn giúp đặt hàng nhanh hơn.</p>
        <?php else: ?>
          <div class="sf-list">
            <?php foreach ($addresses as $addr): ?>
              <div class="sf-card <?= (int)$addr['is_default'] === 1 ? 'is-highlight' : '' ?>">
                <div class="sf-card-head">
                  <strong><?= h($addr['label']) ?></strong>
                  <?php if ((int)$addr['is_default'] === 1): ?><span class="status-pill">Mặc định</span><?php endif; ?>
                </div>
                <p><?= h($addr['receiver_name']) ?> · <?= h($addr['receiver_phone']) ?></p>
                <p class="muted"><?= h($addr['address']) ?></p>
                <div class="sf-actions">
                  <?php if ((int)$addr['is_default'] !== 1): ?>
                    <form method="post" action="<?= h(url('account', ['tab' => 'addresses'])) ?>" class="inline-form">
                      <?php csrf_field(); ?>
                      <input type="hidden" name="action" value="address_default">
                      <input type="hidden" name="address_id" value="<?= (int)$addr['id'] ?>">
                      <button class="btn btn-outline btn-sm">Đặt mặc định</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="<?= h(url('account', ['tab' => 'addresses'])) ?>" class="inline-form" data-confirm="Xóa địa chỉ này?">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="address_delete">
                    <input type="hidden" name="address_id" value="<?= (int)$addr['id'] ?>">
                    <button class="btn btn-ghost btn-sm">Xóa</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="panel">
        <h2>Thêm địa chỉ mới</h2>
        <form method="post" action="<?= h(url('account', ['tab' => 'addresses'])) ?>" class="stack">
          <?php csrf_field(); ?>
          <input type="hidden" name="action" value="address_save">
          <label>Nhãn địa chỉ
            <input name="label" maxlength="60" placeholder="Nhà riêng, Văn phòng, Xưởng..." value="Nhà riêng">
          </label>
          <label>Tên người nhận
            <input name="receiver_name" required maxlength="100" value="<?= h($u['full_name']) ?>">
          </label>
          <label>Số điện thoại
            <input type="tel" name="receiver_phone" required maxlength="20" value="<?= h($u['phone'] ?? '') ?>">
          </label>
          <label>Địa chỉ chi tiết
            <textarea name="address" required minlength="10" maxlength="255" rows="3" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành"></textarea>
          </label>
          <label class="sf-check">
            <input type="checkbox" name="is_default" value="1" checked>
            <span>Đặt làm địa chỉ giao hàng mặc định</span>
          </label>
          <button class="btn btn-primary">Lưu địa chỉ</button>
        </form>
      </div>
    </div>

  <?php elseif ($tab === 'wallet'): $txPager = user_wallet_transactions_paginated($uid, $pg, 12, $txType); ?>
    <div class="panel">
      <div class="sf-card-head">
        <div>
          <h2>Lịch sử biến động ví</h2>
          <p class="muted">Số dư hiện tại: <strong class="sf-accent"><?= h(money($walletBal)) ?></strong></p>
        </div>
        <div class="sf-actions">
          <a class="btn btn-primary btn-sm" href="<?= h(url('topup')) ?>">+ Nạp ví SePay</a>
          <?php if (in_array($u['role'], ['client', 'vendor'], true)): ?>
            <a class="btn btn-outline btn-sm" href="<?= h(url('wallet_withdrawals')) ?>">Rút ví ngân hàng</a>
          <?php endif; ?>
        </div>
      </div>

      <form method="get" class="sf-filter-bar">
        <input type="hidden" name="page" value="account">
        <input type="hidden" name="tab" value="wallet">
        <select name="type">
          <option value="">Tất cả loại giao dịch</option>
          <?php foreach (['topup', 'order_payment', 'order_refund', 'wallet_withdrawal', 'wallet_withdrawal_return', 'demo_credit'] as $t): ?>
            <option value="<?= h($t) ?>" <?= $txType === $t ? 'selected' : '' ?>><?= h(wallet_tx_type_label($t)) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-outline btn-sm">Lọc</button>
      </form>

      <?php if (!$txPager['rows']): ?>
        <div class="empty-state">Chưa có giao dịch ví nào khớp bộ lọc.</div>
      <?php else: ?>
        <div class="sf-table-wrap">
          <table class="sf-table">
            <thead>
              <tr>
                <th>Thời gian</th>
                <th>Loại giao dịch</th>
                <th>Nội dung</th>
                <th class="is-right">Biến động</th>
                <th class="is-right">Số dư sau GD</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($txPager['rows'] as $tx): $isCredit = $tx['direction'] === 'credit'; ?>
                <tr>
                  <td><?= h($tx['created_at']) ?></td>
                  <td><span class="status-pill"><?= h(wallet_tx_type_label((string)$tx['type'])) ?></span></td>
                  <td><?= h($tx['description']) ?></td>
                  <td class="is-right <?= $isCredit ? 'sf-credit' : 'sf-debit' ?>">
                    <?= $isCredit ? '+' : '-' ?><?= h(money($tx['amount'])) ?>
                  </td>
                  <td class="is-right"><?= h(money($tx['balance_after'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?= render_pagination('account', $txPager, array_filter(['tab' => 'wallet', 'type' => $txType ?: null])) ?>
      <?php endif; ?>
    </div>

  <?php elseif ($tab === 'wishlist'): $wishPager = user_wishlists_paginated($uid, $pg, 12); ?>
    <div class="panel">
      <h2>Sản phẩm yêu thích (<?= (int)$wishPager['total'] ?>)</h2>
      <?php if (!$wishPager['rows']): ?>
        <div class="empty-state">Bạn chưa lưu sản phẩm yêu thích nào. <a href="<?= h(url('catalog')) ?>">Khám phá sản phẩm ngay</a></div>
      <?php else: ?>
        <div class="product-grid">
          <?php foreach ($wishPager['rows'] as $p): ?>
            <div class="sf-wish-wrap">
              <?php require __DIR__ . '/../partials/product_card.php'; ?>
              <form method="post" action="<?= h(url('account', ['tab' => 'wishlist'])) ?>" class="sf-wish-remove">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="wishlist_toggle">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <input type="hidden" name="return_to" value="wishlist">
                <button class="btn btn-ghost btn-sm">Bỏ yêu thích</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
        <?= render_pagination('account', $wishPager, ['tab' => 'wishlist']) ?>
      <?php endif; ?>
    </div>

  <?php else: $notifPager = user_notifications_paginated($uid, $pg, 12); ?>
    <div class="panel">
      <div class="sf-card-head">
        <h2>Thông báo (<?= $unreadNotifs ?> chưa đọc)</h2>
        <?php if ($unreadNotifs > 0): ?>
          <form method="post" action="<?= h(url('account', ['tab' => 'notifications'])) ?>" class="inline-form">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="notifications_read_all">
            <button class="btn btn-outline btn-sm">Đánh dấu tất cả đã đọc</button>
          </form>
        <?php endif; ?>
      </div>
      <?php if (!$notifPager['rows']): ?>
        <div class="empty-state">Chưa có thông báo nào.</div>
      <?php else: ?>
        <div class="sf-list">
          <?php foreach ($notifPager['rows'] as $n): $unread = !(int)$n['is_read']; ?>
            <div class="sf-card <?= $unread ? 'is-highlight' : '' ?>">
              <div class="sf-card-head">
                <strong><?= $unread ? '● ' : '' ?><?= h($n['title']) ?></strong>
                <small class="muted"><?= h($n['created_at']) ?></small>
              </div>
              <p class="muted"><?= h($n['body']) ?></p>
              <form method="post" action="<?= h(url('account', ['tab' => 'notifications'])) ?>" class="inline-form">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="notification_read">
                <input type="hidden" name="notification_id" value="<?= (int)$n['id'] ?>">
                <button class="btn btn-outline btn-sm"><?= !empty($n['link']) ? 'Xem chi tiết →' : 'Đánh dấu đã đọc' ?></button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
        <?= render_pagination('account', $notifPager, ['tab' => 'notifications']) ?>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>
