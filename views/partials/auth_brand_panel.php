<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;
$authHeroTag = $authHeroTag ?? '3DPRINTHUB ACCOUNT';
$authHeroTitle = $authHeroTitle ?? 'Nền tảng in 3D <em>chuẩn sản xuất.</em>';
$authHeroDesc = $authHeroDesc ?? 'Đặt sản phẩm in 3D chất lượng cao, gửi file báo giá trực tiếp tới xưởng in uy tín và quản lý ví thanh toán minh bạch.';
?>
<aside class="auth-aside" aria-label="Giới thiệu 3DPrintHub">
  <div class="auth-aside-top">
    <a class="auth-brand" href="<?= h(url('home')) ?>">
      <span class="auth-brand-mark" aria-hidden="true">⬡</span>
      <span>3D<em>PRINT</em>HUB</span>
    </a>
    <span class="auth-eyebrow"><?= h($authHeroTag) ?></span>
    <h2><?= $authHeroTitle ?></h2>
    <p class="auth-aside-desc"><?= h($authHeroDesc) ?></p>
  </div>

  <ul class="auth-highlights">
    <li>
      <span class="auth-hi-icon" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
      </span>
      <div>
        <strong>Bảo mật nhiều lớp</strong>
        <span>Xác thực email bắt buộc, chống dò mật khẩu và phiên đăng nhập mã hóa.</span>
      </div>
    </li>
    <li>
      <span class="auth-hi-icon" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
      </span>
      <div>
        <strong>Kết nối trực tiếp xưởng in 3D</strong>
        <span>Theo dõi đơn hàng, báo giá in theo yêu cầu và trao đổi ngay với xưởng.</span>
      </div>
    </li>
    <li>
      <span class="auth-hi-icon" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
      </span>
      <div>
        <strong>Ví 3DPrintHub & thanh toán linh hoạt</strong>
        <span>Hỗ trợ COD, ví điện tử, đối soát tự động và bảo vệ người mua.</span>
      </div>
    </li>
  </ul>

  <div class="auth-trust-bar">
    <span>Bcrypt Hash</span>
    <span aria-hidden="true">·</span>
    <span>Xác thực Email</span>
    <span aria-hidden="true">·</span>
    <span>CSRF &amp; Rate Limit</span>
  </div>
</aside>
<script src="assets/js/auth.js?v=1" defer></script>
