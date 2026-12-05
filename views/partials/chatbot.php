<?php defined('APP_BOOTSTRAPPED') || exit;
$chatProductId = ((string)($_GET['page'] ?? '') === 'product') ? max(0, (int)($_GET['id'] ?? 0)) : 0;
?>
<div class="chatbot-3d" id="chatbot3d" data-csrf="<?=h(csrf_token())?>" data-product-id="<?=$chatProductId?>">
  <button type="button" class="chatbot-3d-trigger" id="chatbot3dToggle" aria-label="Mở hỗ trợ 3DPrintHub" aria-expanded="false" aria-controls="chatbot3dDialog">
    <span class="chatbot-3d-orb" aria-hidden="true">
      <svg class="chatbot-3d-svg chatbot-3d-svg-cube" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M14 3.5L23 8.5V18.5L14 23.5L5 18.5V8.5L14 3.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/>
        <path d="M5 8.5L14 13.5L23 8.5M14 13.5V23.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        <path class="chatbot-3d-spark" d="M22.2 2.4L23 4.4L25 5.2L23 6L22.2 8L21.4 6L19.4 5.2L21.4 4.4L22.2 2.4Z" fill="#fff"/>
      </svg>
      <svg class="chatbot-3d-svg chatbot-3d-svg-close" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M6.5 6.5L17.5 17.5M17.5 6.5L6.5 17.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
      </svg>
      <span class="chatbot-3d-dot"></span>
    </span>
    <span class="chatbot-3d-label">
      <b>Trợ lý 3D AI</b>
      <small>Tư vấn &amp; tra giá</small>
    </span>
  </button>
  <section class="chatbot-3d-dialog" id="chatbot3dDialog" role="dialog" aria-label="Trợ lý tư vấn in 3D" hidden>
    <div class="chatbot-3d-head">
      <div class="chatbot-3d-head-title">
        <span class="chatbot-3d-head-badge" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 3L20 7.5V16.5L12 21L4 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
            <path d="M4 7.5L12 12L20 7.5M12 12V21" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </span>
        <div><strong>Trợ lý 3DPrintHub</strong><small>In 3D • Sản phẩm • Xưởng &amp; Ước tính cm³</small></div>
      </div>
      <button type="button" id="chatbot3dClose" class="chatbot-3d-close" aria-label="Đóng chatbot">×</button>
    </div>
    <div class="chatbot-3d-messages" id="chatbot3dMessages" role="log" aria-live="polite" aria-relevant="additions">
      <p class="chatbot-3d-bubble bot">Xin chào! Mình có thể tìm sản phẩm theo khoảng giá, tra danh mục, xưởng in, bảng giá vật liệu, ước tính chi phí in theo cm³ và tư vấn kỹ thuật in 3D. Bạn cần hỗ trợ gì?</p>
    </div>
    <div class="chatbot-3d-quick">
      <button type="button" data-chat-prompt="Shop có những sản phẩm nào?">Sản phẩm đang bán</button>
      <button type="button" data-chat-prompt="Trên sàn có những danh mục và gian hàng nào?">Danh mục &amp; xưởng</button>
      <button type="button" data-chat-prompt="Ước tính chi phí in 50 cm3 nhựa PLA?">Ước tính 50 cm³</button>
      <button type="button" data-chat-prompt="PLA và PETG khác nhau thế nào?">So sánh PLA/PETG</button>
      <button type="button" data-chat-prompt="In PLA bị kéo tơ nhiều, tôi cần kiểm tra gì trước?">Sửa lỗi kéo tơ</button>
    </div>
    <form id="chatbot3dForm" class="chatbot-3d-form" autocomplete="off">
      <label for="chatbot3dInput" class="chatbot-3d-sr">Nhập câu hỏi về in 3D hoặc sản phẩm</label>
      <input id="chatbot3dInput" name="message" type="text" maxlength="400" placeholder="Hỏi về in 3D hoặc sản phẩm..." required>
      <button id="chatbot3dSend" type="submit" aria-label="Gửi câu hỏi">Gửi</button>
    </form>
  </section>
</div>
