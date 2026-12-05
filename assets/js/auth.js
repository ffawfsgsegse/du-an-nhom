(() => {
  const eyeOpen = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
  const eyeOff = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>';

  document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
    const target = document.getElementById(btn.getAttribute('data-toggle-pw') || '');
    if (!target) return;
    btn.addEventListener('click', () => {
      const show = target.type === 'password';
      target.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
      btn.innerHTML = show ? eyeOff : eyeOpen;
    });
  });

  document.querySelectorAll('[data-pw-meter]').forEach((box) => {
    const input = document.getElementById(box.getAttribute('data-pw-meter') || '');
    const label = box.querySelector('[data-pw-label]');
    const confirmId = box.getAttribute('data-pw-confirm') || '';
    const confirmInput = confirmId ? document.getElementById(confirmId) : null;
    const confirmHint = confirmId ? document.querySelector(`[data-pw-match="${confirmId}"]`) : null;
    if (!input) return;

    const rules = {
      len: (v) => v.length >= 8,
      upper: (v) => /[A-Z]/.test(v),
      lower: (v) => /[a-z]/.test(v),
      digit: (v) => /[0-9]/.test(v),
    };
    const labels = ['Chưa nhập', 'Yếu', 'Trung bình', 'Khá mạnh', 'Mạnh'];

    const updateMatch = () => {
      if (!confirmInput || !confirmHint) return;
      if (!confirmInput.value) {
        confirmHint.textContent = '';
        confirmHint.className = 'auth-field-hint';
        return;
      }
      const same = input.value === confirmInput.value;
      confirmHint.textContent = same ? '✓ Mật khẩu xác nhận trùng khớp.' : '× Mật khẩu xác nhận chưa trùng khớp.';
      confirmHint.className = 'auth-field-hint ' + (same ? 'is-ok' : 'is-bad');
    };

    const update = () => {
      const val = input.value;
      let score = 0;
      Object.entries(rules).forEach(([key, fn]) => {
        const pass = fn(val);
        if (pass) score += 1;
        const item = box.querySelector(`[data-rule="${key}"]`);
        if (item) item.classList.toggle('is-pass', pass);
      });
      box.setAttribute('data-level', val ? String(score) : '0');
      if (label) label.textContent = val ? labels[score] : labels[0];
      updateMatch();
    };

    input.addEventListener('input', update);
    if (confirmInput) confirmInput.addEventListener('input', updateMatch);
    update();
  });

  document.querySelectorAll('form[data-auth-form]').forEach((form) => {
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type="submit"][data-loading-text]');
      if (!btn || btn.disabled) return;
      btn.disabled = true;
      btn.textContent = btn.getAttribute('data-loading-text') || 'Đang xử lý...';
    });
  });
})();
