<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;
$token = is_string($_GET['token'] ?? null) ? trim($_GET['token']) : (is_string($_POST['token'] ?? null) ? trim($_POST['token']) : '');
$validToken = false;
if ($token !== '' && ctype_xdigit($token) && strlen($token) >= 32) {
    $validToken = dbone('SELECT id FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at >= NOW()', [hash('sha256', $token)]) !== null;
}
$authHeroTag = 'ĐẶT LẠI MẬT KHẨU';
$authHeroTitle = 'Thiết lập mật khẩu <em>mạnh hơn.</em>';
$authHeroDesc = 'Sau khi đổi mật khẩu thành công, toàn bộ phiên ghi nhớ đăng nhập trên các thiết bị cũ sẽ bị đăng xuất để bảo vệ bạn.';
?>
<section class="auth-wrap">
  <div class="auth-shell">
    <?php require __DIR__ . '/../partials/auth_brand_panel.php'; ?>

    <div class="auth-card">
      <h1>Tạo <em>mật khẩu mới.</em></h1>
      <?php if (!$validToken): ?>
        <div class="auth-alert auth-alert-error" role="alert">
          Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.
        </div>
        <a class="btn btn-primary btn-lg auth-submit" href="<?= h(url('forgot_password')) ?>">Yêu cầu liên kết mới →</a>
      <?php else: ?>
        <p class="auth-sub">Mật khẩu mới cần tối thiểu 8 ký tự, gồm chữ hoa, chữ thường và chữ số.</p>
        <form method="post" action="<?= h(url('reset_password')) ?>" class="auth-form" data-auth-form>
          <?php csrf_field(); ?>
          <input type="hidden" name="action" value="reset_password">
          <input type="hidden" name="token" value="<?= h($token) ?>">

          <div class="auth-field">
            <label for="rp_pw">Mật khẩu mới</label>
            <div class="auth-pw-box">
              <input id="rp_pw" type="password" name="password" required minlength="8" maxlength="128" autocomplete="new-password" placeholder="Nhập mật khẩu mới">
              <button type="button" class="auth-pw-toggle" data-toggle-pw="rp_pw" aria-label="Hiện mật khẩu" aria-pressed="false">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <div class="auth-strength" data-pw-meter="rp_pw" data-pw-confirm="rp_pw2" data-level="0" aria-live="polite">
              <div class="auth-strength-top">
                <span>Độ mạnh mật khẩu</span>
                <span class="auth-strength-label" data-pw-label>Chưa nhập</span>
              </div>
              <div class="auth-strength-bars" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
              <ul class="auth-rules">
                <li data-rule="len">Từ 8 ký tự trở lên</li>
                <li data-rule="upper">Có chữ in hoa (A–Z)</li>
                <li data-rule="lower">Có chữ thường (a–z)</li>
                <li data-rule="digit">Có chữ số (0–9)</li>
              </ul>
            </div>
          </div>

          <div class="auth-field">
            <label for="rp_pw2">Xác nhận mật khẩu mới</label>
            <div class="auth-pw-box">
              <input id="rp_pw2" type="password" name="confirm_password" required minlength="8" maxlength="128" autocomplete="new-password" placeholder="Nhập lại mật khẩu mới">
              <button type="button" class="auth-pw-toggle" data-toggle-pw="rp_pw2" aria-label="Hiện mật khẩu xác nhận" aria-pressed="false">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <span class="auth-field-hint" data-pw-match="rp_pw2" aria-live="polite"></span>
          </div>

          <button class="btn btn-primary btn-lg auth-submit" type="submit" data-loading-text="Đang cập nhật...">Xác nhận đổi mật khẩu →</button>
        </form>
      <?php endif; ?>
      <p class="auth-links"><a href="<?= h(url('login')) ?>">← Quay lại đăng nhập</a></p>
    </div>
  </div>
</section>
