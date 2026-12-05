<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

$fieldErrors = is_array($GLOBALS['auth_field_errors'] ?? null) ? $GLOBALS['auth_field_errors'] : [];
$nameVal = (string)($_POST['name'] ?? '');
$emailVal = (string)($_POST['email'] ?? '');
$phoneVal = (string)($_POST['phone'] ?? '');
$termsChecked = !empty($_POST['accept_terms']);
$authHeroTag = 'TẠO TÀI KHOẢN MỚI';
$authHeroTitle = 'Tham gia cộng đồng <em>3DPrintHub.</em>';
$authHeroDesc = 'Đăng ký miễn phí trong 1 phút. Xác thực email giúp bảo vệ ví thanh toán, đơn hàng và toàn bộ lịch sử giao dịch của bạn.';
?>
<section class="auth-wrap">
  <div class="auth-shell">
    <?php require __DIR__ . '/../partials/auth_brand_panel.php'; ?>

    <div class="auth-card">
      <div class="auth-tabs" role="tablist" aria-label="Chuyển đổi đăng nhập và đăng ký">
        <a class="auth-tab" href="<?= h(url('login')) ?>">Đăng nhập</a>
        <a class="auth-tab is-active" href="<?= h(url('register')) ?>" aria-current="page">Đăng ký</a>
      </div>

      <h1>Tạo <em>tài khoản.</em></h1>
      <p class="auth-sub">Sau khi đăng ký, bạn sẽ xác thực email để kích hoạt tài khoản.</p>

      <form method="post" action="<?= h(url('register')) ?>" class="auth-form" data-auth-form novalidate>
        <?php csrf_field(); ?>
        <input type="hidden" name="action" value="register">

        <div class="auth-field">
          <label for="reg_name">Họ và tên</label>
          <input
            id="reg_name"
            name="name"
            type="text"
            required
            minlength="2"
            maxlength="100"
            autocomplete="name"
            placeholder="Nguyễn Văn A"
            value="<?= h($nameVal) ?>"
            <?= isset($fieldErrors['name']) ? 'aria-invalid="true" aria-describedby="err_reg_name"' : '' ?>
          >
          <?php if (isset($fieldErrors['name'])): ?>
            <span id="err_reg_name" class="auth-field-err" role="alert"><?= h($fieldErrors['name']) ?></span>
          <?php endif; ?>
        </div>

        <div class="auth-row-2">
          <div class="auth-field">
            <label for="reg_email">Email</label>
            <input
              id="reg_email"
              name="email"
              type="email"
              required
              maxlength="120"
              autocomplete="email"
              placeholder="you@example.com"
              value="<?= h($emailVal) ?>"
              <?= isset($fieldErrors['email']) ? 'aria-invalid="true" aria-describedby="err_reg_email"' : '' ?>
            >
            <?php if (isset($fieldErrors['email'])): ?>
              <span id="err_reg_email" class="auth-field-err" role="alert"><?= h($fieldErrors['email']) ?></span>
            <?php endif; ?>
          </div>

          <div class="auth-field">
            <label for="reg_phone">Số điện thoại <span class="auth-optional">(tùy chọn)</span></label>
            <input
              id="reg_phone"
              name="phone"
              type="tel"
              inputmode="tel"
              maxlength="20"
              autocomplete="tel"
              placeholder="0912345678"
              value="<?= h($phoneVal) ?>"
              <?= isset($fieldErrors['phone']) ? 'aria-invalid="true" aria-describedby="err_reg_phone"' : '' ?>
            >
            <?php if (isset($fieldErrors['phone'])): ?>
              <span id="err_reg_phone" class="auth-field-err" role="alert"><?= h($fieldErrors['phone']) ?></span>
            <?php endif; ?>
          </div>
        </div>

        <div class="auth-field">
          <label for="reg_password">Mật khẩu</label>
          <div class="auth-pw-box">
            <input
              id="reg_password"
              name="password"
              type="password"
              required
              minlength="8"
              maxlength="128"
              autocomplete="new-password"
              placeholder="Tối thiểu 8 ký tự, gồm hoa, thường và số"
              <?= isset($fieldErrors['password']) ? 'aria-invalid="true" aria-describedby="err_reg_pw"' : '' ?>
            >
            <button type="button" class="auth-pw-toggle" data-toggle-pw="reg_password" aria-label="Hiện mật khẩu" aria-pressed="false">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <?php if (isset($fieldErrors['password'])): ?>
            <span id="err_reg_pw" class="auth-field-err" role="alert"><?= h($fieldErrors['password']) ?></span>
          <?php endif; ?>
          <div class="auth-strength" data-pw-meter="reg_password" data-pw-confirm="reg_confirm" data-level="0" aria-live="polite">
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
          <label for="reg_confirm">Xác nhận mật khẩu</label>
          <div class="auth-pw-box">
            <input
              id="reg_confirm"
              name="confirm_password"
              type="password"
              required
              minlength="8"
              maxlength="128"
              autocomplete="new-password"
              placeholder="Nhập lại mật khẩu"
              <?= isset($fieldErrors['confirm_password']) ? 'aria-invalid="true" aria-describedby="err_reg_cf"' : '' ?>
            >
            <button type="button" class="auth-pw-toggle" data-toggle-pw="reg_confirm" aria-label="Hiện mật khẩu xác nhận" aria-pressed="false">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <span class="auth-field-hint" data-pw-match="reg_confirm" aria-live="polite"></span>
          <?php if (isset($fieldErrors['confirm_password'])): ?>
            <span id="err_reg_cf" class="auth-field-err" role="alert"><?= h($fieldErrors['confirm_password']) ?></span>
          <?php endif; ?>
        </div>

        <div class="auth-field">
          <label class="auth-check">
            <input type="checkbox" name="accept_terms" value="1" required <?= $termsChecked ? 'checked' : '' ?>>
            <span>Tôi đồng ý với Điều khoản sử dụng &amp; Chính sách bảo mật của 3DPrintHub.</span>
          </label>
          <?php if (isset($fieldErrors['accept_terms'])): ?>
            <span class="auth-field-err" role="alert"><?= h($fieldErrors['accept_terms']) ?></span>
          <?php endif; ?>
        </div>

        <button class="btn btn-primary btn-lg auth-submit" type="submit" data-loading-text="Đang tạo tài khoản...">Tạo tài khoản →</button>
      </form>

      <p class="auth-links">Đã có tài khoản? <a href="<?= h(url('login')) ?>">Đăng nhập ngay</a></p>
    </div>
  </div>
</section>
