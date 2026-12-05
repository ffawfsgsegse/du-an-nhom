<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

$fieldErrors = is_array($GLOBALS['auth_field_errors'] ?? null) ? $GLOBALS['auth_field_errors'] : [];
$identifierVal = (string)($_POST['identifier'] ?? ($_POST['email'] ?? ($_GET['email'] ?? '')));
$nextVal = auth_safe_next(is_string($_POST['next'] ?? null) ? $_POST['next'] : (is_string($_GET['next'] ?? null) ? $_GET['next'] : ''));
$rememberChecked = !empty($_POST['remember']);
$unverifiedEmail = is_string($_SESSION['unverified_email'] ?? null) ? $_SESSION['unverified_email'] : '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    unset($_SESSION['unverified_email']);
}
$authHeroTag = 'ĐĂNG NHẬP HỆ THỐNG';
$authHeroTitle = 'Quay lại không gian <em>in 3D của bạn.</em>';
$authHeroDesc = 'Đăng nhập bằng email hoặc số điện thoại để theo dõi đơn hàng, quản lý ví và trao đổi với xưởng in.';
?>
<section class="auth-wrap">
  <div class="auth-shell">
    <?php require __DIR__ . '/../partials/auth_brand_panel.php'; ?>

    <div class="auth-card">
      <div class="auth-tabs" role="tablist" aria-label="Chuyển đổi đăng nhập và đăng ký">
        <a class="auth-tab is-active" href="<?= h(url('login', $nextVal !== '' ? ['next' => $nextVal] : [])) ?>" aria-current="page">Đăng nhập</a>
        <a class="auth-tab" href="<?= h(url('register')) ?>">Đăng ký</a>
      </div>

      <h1>Chào mừng <em>trở lại.</em></h1>
      <p class="auth-sub">Nhập email hoặc số điện thoại đã xác thực để tiếp tục.</p>

      <?php if ($unverifiedEmail !== ''): ?>
        <div class="auth-alert auth-alert-warn" role="alert">
          Tài khoản <strong><?= h($unverifiedEmail) ?></strong> chưa xác thực email. Bạn cần kích hoạt email trước khi đăng nhập.
          <form method="post" action="<?= h(url('login')) ?>" class="auth-alert-actions">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="resend_verification">
            <input type="hidden" name="email" value="<?= h($unverifiedEmail) ?>">
            <button type="submit" class="btn btn-outline btn-sm">Gửi lại email xác thực</button>
          </form>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= h(url('login')) ?>" class="auth-form" data-auth-form novalidate>
        <?php csrf_field(); ?>
        <input type="hidden" name="action" value="login">
        <?php if ($nextVal !== ''): ?>
          <input type="hidden" name="next" value="<?= h($nextVal) ?>">
        <?php endif; ?>

        <div class="auth-field">
          <label for="login_identifier">Email hoặc số điện thoại</label>
          <input
            id="login_identifier"
            name="identifier"
            type="text"
            required
            maxlength="120"
            autocomplete="username"
            placeholder="you@example.com hoặc 0912345678"
            value="<?= h($identifierVal) ?>"
            <?= isset($fieldErrors['identifier']) ? 'aria-invalid="true" aria-describedby="err_login_id"' : '' ?>
          >
          <?php if (isset($fieldErrors['identifier'])): ?>
            <span id="err_login_id" class="auth-field-err" role="alert"><?= h($fieldErrors['identifier']) ?></span>
          <?php endif; ?>
        </div>

        <div class="auth-field">
          <div class="auth-field-head">
            <label for="login_password">Mật khẩu</label>
            <a class="auth-link" href="<?= h(url('forgot_password')) ?>">Quên mật khẩu?</a>
          </div>
          <div class="auth-pw-box">
            <input
              id="login_password"
              name="password"
              type="password"
              required
              autocomplete="current-password"
              placeholder="Nhập mật khẩu"
              <?= isset($fieldErrors['password']) ? 'aria-invalid="true" aria-describedby="err_login_pw"' : '' ?>
            >
            <button type="button" class="auth-pw-toggle" data-toggle-pw="login_password" aria-label="Hiện mật khẩu" aria-pressed="false">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <?php if (isset($fieldErrors['password'])): ?>
            <span id="err_login_pw" class="auth-field-err" role="alert"><?= h($fieldErrors['password']) ?></span>
          <?php endif; ?>
        </div>

        <div class="auth-meta-row">
          <label class="auth-check">
            <input type="checkbox" name="remember" value="1" <?= $rememberChecked ? 'checked' : '' ?>>
            <span>Ghi nhớ đăng nhập (30 ngày)</span>
          </label>
        </div>

        <button class="btn btn-primary btn-lg auth-submit" type="submit" data-loading-text="Đang xác thực...">Đăng nhập →</button>
      </form>

      <p class="auth-links">
        Chưa có tài khoản? <a href="<?= h(url('register')) ?>">Tạo tài khoản miễn phí</a>
      </p>
    </div>
  </div>
</section>
