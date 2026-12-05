<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

$token = is_string($_GET['token'] ?? null) ? trim($_GET['token']) : '';
$verifyState = 'pending'; // pending | verified | invalid
$verifiedUser = null;

if ($token !== '') {
    $verifiedUser = auth_consume_email_verification($token);
    if ($verifiedUser !== null) {
        $verifyState = 'verified';
        unset($_SESSION['pending_verify_email'], $_SESSION['unverified_email'], $_SESSION['demo_verify_link']);
    } else {
        $verifyState = 'invalid';
    }
}

$pendingEmail = is_string($_SESSION['pending_verify_email'] ?? null) ? $_SESSION['pending_verify_email'] : '';
$demoVerifyLink = is_string($_SESSION['demo_verify_link'] ?? null) ? $_SESSION['demo_verify_link'] : '';

$authHeroTag = 'XÁC THỰC EMAIL';
$authHeroTitle = 'Bảo vệ tài khoản <em>từ bước đầu tiên.</em>';
$authHeroDesc = 'Mọi tài khoản mới cần xác thực địa chỉ email hợp lệ (hiệu lực 24 giờ) để đảm bảo an toàn khi đặt hàng và giao dịch ví.';
?>
<section class="auth-wrap">
  <div class="auth-shell">
    <?php require __DIR__ . '/../partials/auth_brand_panel.php'; ?>

    <div class="auth-card">
      <?php if ($verifyState === 'verified' && $verifiedUser !== null): ?>
        <div class="auth-verify-badge is-success" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
        </div>
        <h1>Xác thực <em>thành công!</em></h1>
        <p class="auth-sub">
          Tài khoản <strong><?= h((string)$verifiedUser['full_name']) ?></strong> (<?= h((string)$verifiedUser['email']) ?>) đã được kích hoạt. Bạn có thể đăng nhập ngay bây giờ.
        </p>
        <a class="btn btn-primary btn-lg auth-submit" href="<?= h(url('login', ['email' => (string)$verifiedUser['email']])) ?>">Đăng nhập ngay →</a>

      <?php elseif ($verifyState === 'invalid'): ?>
        <div class="auth-verify-badge is-error" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/></svg>
        </div>
        <h1>Liên kết <em>không hợp lệ.</em></h1>
        <p class="auth-sub">Liên kết xác thực đã hết hạn (quá 24 giờ) hoặc đã được sử dụng trước đó. Bạn có thể yêu cầu gửi lại liên kết mới bên dưới.</p>

        <form method="post" action="<?= h(url('verify_email')) ?>" class="auth-form" data-auth-form>
          <?php csrf_field(); ?>
          <input type="hidden" name="action" value="resend_verification">
          <div class="auth-field">
            <label for="rv_email">Email đã đăng ký</label>
            <input id="rv_email" type="email" name="email" required maxlength="120" autocomplete="email" placeholder="you@example.com" value="<?= h($pendingEmail) ?>">
          </div>
          <button class="btn btn-primary btn-lg auth-submit" type="submit" data-loading-text="Đang gửi lại...">Gửi lại email xác thực →</button>
        </form>

      <?php else: ?>
        <div class="auth-verify-badge" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
        </div>
        <h1>Kiểm tra <em>hộp thư của bạn.</em></h1>
        <p class="auth-sub">
          <?php if ($pendingEmail !== ''): ?>
            Chúng tôi đã tạo liên kết xác thực cho <strong><?= h($pendingEmail) ?></strong> (hiệu lực 24 giờ). Hãy nhấn vào liên kết để kích hoạt tài khoản trước khi đăng nhập.
          <?php else: ?>
            Nhập email bạn vừa đăng ký nếu cần nhận lại liên kết xác thực tài khoản.
          <?php endif; ?>
        </p>

        <?php if ($demoVerifyLink !== ''): ?>
          <div class="auth-alert auth-alert-info">
            <strong>Chế độ phát triển cục bộ (chưa cấu hình SMTP):</strong><br>
            Khi triển khai server thật chỉ cần đặt biến môi trường <code>SMTP_HOST</code>, <code>SMTP_PORT</code>, <code>SMTP_USER</code>, <code>SMTP_PASS</code> để gửi mail thật. Hiện tại bạn có thể bấm trực tiếp nút dưới để xác thực:
            <div class="auth-alert-actions">
              <a class="btn btn-primary btn-sm" href="<?= h($demoVerifyLink) ?>">✓ Xác thực Email ngay</a>
            </div>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= h(url('verify_email')) ?>" class="auth-form" data-auth-form>
          <?php csrf_field(); ?>
          <input type="hidden" name="action" value="resend_verification">
          <div class="auth-field">
            <label for="resend_email">Chưa nhận được email? Gửi lại liên kết</label>
            <input id="resend_email" type="email" name="email" required maxlength="120" autocomplete="email" placeholder="you@example.com" value="<?= h($pendingEmail) ?>">
          </div>
          <button class="btn btn-outline btn-lg auth-submit" type="submit" data-loading-text="Đang gửi lại...">Gửi lại liên kết xác thực</button>
        </form>
      <?php endif; ?>

      <p class="auth-links"><a href="<?= h(url('login')) ?>">← Quay lại trang đăng nhập</a></p>
    </div>
  </div>
</section>
