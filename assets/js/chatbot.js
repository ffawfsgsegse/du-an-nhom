(() => {
  'use strict';
  const root = document.getElementById('chatbot3d');
  if (!root) return;
  const toggle = document.getElementById('chatbot3dToggle');
  const close = document.getElementById('chatbot3dClose');
  const dialog = document.getElementById('chatbot3dDialog');
  const messages = document.getElementById('chatbot3dMessages');
  const form = document.getElementById('chatbot3dForm');
  const input = document.getElementById('chatbot3dInput');
  const sendButton = document.getElementById('chatbot3dSend');
  let busy = false;

  function show(open) {
    dialog.hidden = !open;
    toggle.setAttribute('aria-expanded', String(open));
    if (open) input.focus();
    else toggle.focus();
  }
  toggle.addEventListener('click', () => show(dialog.hidden));
  close.addEventListener('click', () => show(false));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !dialog.hidden) show(false); });

  function bubble(text, owner) {
    const p = document.createElement('p');
    p.className = 'chatbot-3d-bubble ' + owner;
    p.textContent = text; // Không cho server/AI chèn HTML vào website.
    messages.appendChild(p);
    messages.scrollTop = messages.scrollHeight;
    return p;
  }

  function productCards(items) {
    if (!Array.isArray(items) || !items.length) return;
    const list = document.createElement('div');
    list.className = 'chatbot-3d-products';
    items.forEach(item => {
      if (!Number.isSafeInteger(item.id) || item.id < 1) return;
      const a = document.createElement('a');
      // Dựng URL từ id numeric do backend xác nhận, không tin URL từ chat.
      a.href = 'index.php?page=product&id=' + item.id;
      a.className = 'chatbot-3d-product';
      const name = document.createElement('b'); name.textContent = String(item.name || 'Sản phẩm');
      const sub = document.createElement('small');
      sub.textContent = [item.material, item.shop, item.stock > 0 ? 'Còn ' + item.stock : 'Hết hàng'].filter(Boolean).join(' · ');
      const price = document.createElement('strong'); price.textContent = String(item.price_label || 'Liên hệ shop');
      a.append(name, sub, price);
      list.appendChild(a);
    });
    messages.appendChild(list);
    messages.scrollTop = messages.scrollHeight;
  }

  async function send(message) {
    if (busy || !message.trim()) return;
    busy = true;
    sendButton.disabled = true;
    input.disabled = true;
    bubble(message, 'you');
    const pending = bubble('Đang tìm câu trả lời…', 'bot');
    try {
      const response = await fetch('chatbot.php', {
        method: 'POST', credentials: 'same-origin',
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: JSON.stringify({
          csrf: root.dataset.csrf,
          message: message.trim(),
          product_id: Number(root.dataset.productId || 0)
        })
      });
      const body = await response.text();
      let data;
      try { data = JSON.parse(body); }
      catch (_) { throw new Error('Máy chủ chatbot đang trả về dữ liệu lỗi (không phải JSON). Hãy kiểm tra PHP error log.'); }
      if (!response.ok) throw new Error(data.error || 'Không kết nối được chatbot.');
      pending.textContent = data.reply || 'Chưa có câu trả lời.';
      productCards(data.products);
    } catch (error) {
      pending.textContent = error.message || 'Chatbot tạm thời không hoạt động.';
    } finally {
      busy = false;
      sendButton.disabled = false;
      input.disabled = false;
      input.focus();
    }
  }
  form.addEventListener('submit', e => { e.preventDefault(); const m = input.value.trim(); input.value=''; send(m); });
  root.querySelectorAll('[data-chat-prompt]').forEach(btn => {
    btn.addEventListener('click', () => { if (!dialog.hidden) send(btn.dataset.chatPrompt); });
  });
})();
