<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;
$demoResetLink = is_string($_SESSION['demo_reset_link'] ?? null) ? $_SESSION['demo_reset_link'] : '';
unset($_SESSION['demo_reset_link']);
?>
<section class="auth-wrap">
  <div class="auth-card">
    <div class="eyebrow">KHÔI PHỤC TÀI KHOẢN</div>
    <h1>Quên <em>mật khẩu?</em></h1>
    <p class="muted">Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu mới (hiệu lực 30 phút).</p>
    <?php if ($demoResetLink !== ''): ?>
      <div class="notice notice-info">
        <strong>Môi trường localhost:</strong> Hệ thống chưa gắn SMTP ngoài nên hiển thị trực tiếp liên kết đặt lại tại đây:<br>
        <a href="<?= h($demoResetLink) ?>"><strong>Mở trang đặt lại mật khẩu →</strong></a>
      </div>
    <?php endif; ?>
    <form method="post" action="<?= h(url('forgot_password')) ?>" class="stack">
      <?php csrf_field(); ?>
      <input type="hidden" name="action" value="forgot_password">
      <label for="fp_email">Email đăng ký
        <input id="fp_email" type="email" name="email" required maxlength="120" placeholder="you@example.com" autocomplete="email">
      </label>
      <button class="btn btn-primary btn-lg" type="submit">Tạo liên kết đặt lại →</button>
    </form>
    <p class="muted auth-links"><a href="<?= h(url('login')) ?>">← Quay lại đăng nhập</a></p>
  </div>
</section>
