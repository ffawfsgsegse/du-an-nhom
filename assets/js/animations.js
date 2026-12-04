<<<<<<< HEAD
// Chỉ sửa hiệu ứng reveal của thẻ sản phẩm / danh mục tại đây.
if ('IntersectionObserver' in window) {
  const observer = new IntersectionObserver(entries => entries.forEach(entry => {
    if (entry.isIntersecting) { entry.target.classList.add('is-visible'); observer.unobserve(entry.target); }
  }), { threshold: .08 });
  document.querySelectorAll('.product-card,.category-tile').forEach((el, i) => {
    el.style.opacity = '0'; el.style.transform = 'translateY(24px)';
    el.style.transition = `opacity .55s ${Math.min(i % 8 * 65, 350)}ms, transform .55s ${Math.min(i % 8 * 65, 350)}ms`;
    observer.observe(el);
  });
  const style = document.createElement('style'); style.textContent = '.is-visible{opacity:1!important;transform:translateY(0)!important}'; document.head.appendChild(style);
}
=======
// Hiệu ứng vào web 3D, reveal chiều sâu khi cuộn và tương tác nghiêng 3D theo chuột.
(() => {
  'use strict';
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = window.matchMedia('(pointer: fine)').matches;

  // 1. Màn hình mở đầu 3D (chạy 1 lần mỗi phiên trên trang chủ, bấm hoặc Esc để bỏ qua).
  const intro = document.getElementById('intro3d');
  const enterSite = () => {
    document.body.classList.remove('intro-lock');
    document.body.classList.add('site-entered');
  };

  if (intro && !reduced && !document.documentElement.classList.contains('intro-skip')) {
    document.body.classList.add('intro-lock');
    let closed = false;
    const finish = () => {
      if (closed) return;
      closed = true;
      try { sessionStorage.setItem('3dph_intro_seen', '1'); } catch (_) {}
      intro.classList.add('is-leaving');
      window.setTimeout(enterSite, 160);
      window.setTimeout(() => intro.remove(), 700);
    };
    const timer = window.setTimeout(finish, 1650);
    const skip = () => { window.clearTimeout(timer); finish(); };
    intro.addEventListener('click', skip);
    document.getElementById('introSkip')?.addEventListener('click', e => { e.stopPropagation(); skip(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !closed) skip(); }, { once: true });
  } else {
    intro?.remove();
    window.requestAnimationFrame(enterSite);
  }

  // 2. Scroll reveal 3D cho thẻ sản phẩm & danh mục.
  const cards = Array.from(document.querySelectorAll('.product-card, .category-tile'));
  if (!reduced && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.08 });
    cards.forEach((el, i) => {
      el.classList.add('reveal-3d');
      el.style.transitionDelay = `${Math.min((i % 8) * 55, 320)}ms`;
      observer.observe(el);
    });
  } else {
    cards.forEach(el => el.classList.add('is-visible'));
  }

  // 3. Hiệu ứng nghiêng 3D tương tác theo chuột trên desktop.
  if (reduced || !finePointer) return;

  const heroArt = document.querySelector('.hero-art');
  if (heroArt) {
    heroArt.addEventListener('mousemove', e => {
      const rect = heroArt.getBoundingClientRect();
      const x = (e.clientX - rect.left) / rect.width - 0.5;
      const y = (e.clientY - rect.top) / rect.height - 0.5;
      heroArt.classList.add('is-tilting');
      heroArt.style.setProperty('--rx', `${(-y * 14).toFixed(2)}deg`);
      heroArt.style.setProperty('--ry', `${(x * 16).toFixed(2)}deg`);
    });
    heroArt.addEventListener('mouseleave', () => {
      heroArt.classList.remove('is-tilting');
      heroArt.style.setProperty('--rx', '0deg');
      heroArt.style.setProperty('--ry', '0deg');
    });
  }

  cards.forEach(card => {
    card.addEventListener('mousemove', e => {
      const rect = card.getBoundingClientRect();
      const x = (e.clientX - rect.left) / rect.width - 0.5;
      const y = (e.clientY - rect.top) / rect.height - 0.5;
      card.style.transitionDelay = '0ms';
      card.classList.add('is-tilting');
      card.style.setProperty('--card-rx', `${(-y * 8).toFixed(2)}deg`);
      card.style.setProperty('--card-ry', `${(x * 9).toFixed(2)}deg`);
      card.style.setProperty('--card-ty', '-8px');
    });
    card.addEventListener('mouseleave', () => {
      card.classList.remove('is-tilting');
      card.style.setProperty('--card-rx', '0deg');
      card.style.setProperty('--card-ry', '0deg');
      card.style.setProperty('--card-ty', '0px');
    });
  });
})();
>>>>>>> origin/Chi-Bao
