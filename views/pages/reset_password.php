<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;
$token = is_string($_GET['token'] ?? null) ? trim($_GET['token']) : (is_string($_POST['token'] ?? null) ? trim($_POST['token']) : '');
$validToken = false;
if ($token !== '' && ctype_xdigit($token) && strlen($token) >= 32) {
    $validToken = dbone('SELECT id FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at >= NOW()', [hash('sha256', $token)]) !== null;
}
?>
<section class="auth-wrap">
  <div class="auth-card">
    <div class="eyebrow">ĐẶT LẠI MẬT KHẨU</div>
    <h1>Tạo <em>mật khẩu mới.</em></h1>
    <?php if (!$validToken): ?>
      <p class="notice notice-error">Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.</p>
      <p class="muted auth-links"><a href="<?= h(url('forgot_password')) ?>">Yêu cầu liên kết mới →</a></p>
    <?php else: ?>
      <form method="post" action="<?= h(url('reset_password')) ?>" class="stack">
        <?php csrf_field(); ?>
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="token" value="<?= h($token) ?>">
        <label for="rp_pw">Mật khẩu mới (tối thiểu 8 ký tự)
          <input id="rp_pw" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="••••••••">
        </label>
        <label for="rp_pw2">Xác nhận mật khẩu mới
          <input id="rp_pw2" type="password" name="confirm_password" required minlength="8" autocomplete="new-password" placeholder="••••••••">
        </label>
        <button class="btn btn-primary btn-lg" type="submit">Xác nhận đổi mật khẩu →</button>
      </form>
    <?php endif; ?>
    <p class="muted auth-links"><a href="<?= h(url('login')) ?>">← Quay lại đăng nhập</a></p>
  </div>
</section>
