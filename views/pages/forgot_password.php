<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;
$demoResetLink = is_string($_SESSION['demo_reset_link'] ?? null) ? $_SESSION['demo_reset_link'] : '';
unset($_SESSION['demo_reset_link']);
$authHeroTag = 'KHÔI PHỤC TÀI KHOẢN';
$authHeroTitle = 'Lấy lại quyền truy cập <em>an toàn.</em>';
$authHeroDesc = 'Liên kết đặt lại mật khẩu chỉ dùng 1 lần, có hiệu lực 30 phút và tự động thu hồi mọi phiên ghi nhớ đăng nhập cũ.';
?>
<section class="auth-wrap">
  <div class="auth-shell">
    <?php require __DIR__ . '/../partials/auth_brand_panel.php'; ?>

    <div class="auth-card">
      <h1>Quên <em>mật khẩu?</em></h1>
      <p class="auth-sub">Nhập email đã đăng ký để nhận liên kết tạo mật khẩu mới (hiệu lực 30 phút).</p>

      <?php if ($demoResetLink !== ''): ?>
        <div class="auth-alert auth-alert-info">
          <strong>Chế độ phát triển cục bộ (chưa cấu hình SMTP):</strong>
          <div class="auth-alert-actions">
            <a class="btn btn-primary btn-sm" href="<?= h($demoResetLink) ?>">Mở trang đặt lại mật khẩu →</a>
          </div>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= h(url('forgot_password')) ?>" class="auth-form" data-auth-form>
        <?php csrf_field(); ?>
        <input type="hidden" name="action" value="forgot_password">
        <div class="auth-field">
          <label for="fp_email">Email đăng ký</label>
          <input id="fp_email" type="email" name="email" required maxlength="120" placeholder="you@example.com" autocomplete="email" value="<?= h((string)($_POST['email'] ?? '')) ?>">
        </div>
        <button class="btn btn-primary btn-lg auth-submit" type="submit" data-loading-text="Đang tạo liên kết...">Gửi liên kết đặt lại →</button>
      </form>

      <p class="auth-links"><a href="<?= h(url('login')) ?>">← Quay lại đăng nhập</a></p>
    </div>
  </div>
</section>
