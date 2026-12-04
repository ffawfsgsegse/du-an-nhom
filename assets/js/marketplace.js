// Các xử lý giao diện được giữ trong JS riêng; kiểm tra quyền luôn thực hiện ở PHP.
<<<<<<< HEAD
document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit', e=>{
 if(!window.confirm(form.dataset.confirm))e.preventDefault();
}));
document.querySelectorAll('button[data-confirm]').forEach(btn=>btn.addEventListener('click', e=>{
 if(!window.confirm(btn.dataset.confirm))e.preventDefault();
}));
=======
document.addEventListener('submit', e => {
 const form = e.target instanceof Element ? e.target.closest('form[data-confirm]') : null;
 if (!form || !form.dataset.confirm) return;
 if (!window.confirm(form.dataset.confirm)) e.preventDefault();
});
document.addEventListener('click', e => {
 const trigger = e.target instanceof Element ? e.target.closest('button[data-confirm], a[data-confirm]') : null;
 if (!trigger || !trigger.dataset.confirm) return;
 if (trigger.tagName === 'BUTTON' && trigger.type !== 'button' && trigger.form?.dataset.confirm) return;
 if (!window.confirm(trigger.dataset.confirm)) {
  e.preventDefault();
  e.stopPropagation();
 }
});
>>>>>>> origin/Chi-Bao
const vendorSelect=document.getElementById('vendorSelect');
const materialSelect=document.getElementById('materialSelect');
if(vendorSelect&&materialSelect){
 const selectMaterial=()=>{let first=null;[...materialSelect.options].forEach(o=>{
  if(!o.dataset.vendor)return;
  const allow=o.dataset.vendor===vendorSelect.value;
  o.hidden=!allow;o.disabled=!allow;
  if(allow&&!first)first=o;
 });
 const current=materialSelect.selectedOptions[0];if(!current||current.disabled)materialSelect.value=first?first.value:'';
 };
 vendorSelect.addEventListener('change',selectMaterial);selectMaterial();
}

<<<<<<< HEAD
=======
const categorySelect=document.getElementById('categorySelect');
const newCategoryField=document.getElementById('newCategoryField');
const newCategoryInput=document.getElementById('newCategoryInput');
if(categorySelect&&newCategoryField&&newCategoryInput){
 const toggleNewCategory=()=>{const isNew=categorySelect.value==='new';newCategoryField.hidden=!isNew;newCategoryInput.required=isNew;if(isNew)newCategoryInput.focus();};
 categorySelect.addEventListener('change',toggleNewCategory);toggleNewCategory();
}

// Thanh menu chính: hiệu ứng thu gọn khi cuộn & đóng/mở menu trên di động.
const siteHeader = document.getElementById('siteHeader');
if (siteHeader) {
 const syncScroll = () => siteHeader.classList.toggle('is-scrolled', window.scrollY > 12);
 syncScroll();
 window.addEventListener('scroll', syncScroll, { passive: true });
}
const navToggle = document.getElementById('navToggle');
const mainNav = document.getElementById('mainNav');
if (navToggle && mainNav) {
 const setNav = open => { mainNav.classList.toggle('is-open', open); navToggle.setAttribute('aria-expanded', String(open)); };
 navToggle.addEventListener('click', () => setNav(!mainNav.classList.contains('is-open')));
 document.addEventListener('keydown', e => { if (e.key === 'Escape' && mainNav.classList.contains('is-open')) setNav(false); });
 document.addEventListener('click', e => {
  if (mainNav.classList.contains('is-open') && e.target instanceof Node && !mainNav.contains(e.target) && !navToggle.contains(e.target)) setNav(false);
 });
}

>>>>>>> origin/Chi-Bao
// QR DEMO: chỉ là đồng hồ giao diện; PHP kiểm tra expires_at trong database.
document.querySelectorAll('[data-demo-countdown]').forEach(node=>{
 let sec=Math.max(0,Number(node.dataset.seconds)||0);
 const draw=()=>{node.textContent=String(Math.floor(sec/60)).padStart(2,'0')+':'+String(sec%60).padStart(2,'0');};draw();
 if(sec>0){const timer=setInterval(()=>{sec--;draw();if(sec<=0){clearInterval(timer);location.reload();}},1000);}
});
<<<<<<< HEAD
=======

// Thư viện nhiều ảnh sản phẩm
document.querySelectorAll('[data-product-gallery]').forEach(wrap => {
 const mainImg = wrap.querySelector('[data-gallery-main]');
 const thumbs = wrap.querySelectorAll('[data-gallery-thumb]');
 if (!mainImg || !thumbs.length) return;
 thumbs.forEach(btn => {
  btn.addEventListener('click', () => {
   const src = btn.getAttribute('data-gallery-thumb');
   if (!src) return;
   mainImg.setAttribute('src', src);
   thumbs.forEach(b => b.classList.toggle('is-active', b === btn));
  });
 });
});

// Chọn nhanh địa chỉ đã lưu ở trang Checkout
const checkoutForm = document.querySelector('[data-checkout-form]');
if (checkoutForm) {
 document.querySelectorAll('[data-addr-name]').forEach(chip => {
  chip.addEventListener('click', () => {
   const nameEl = checkoutForm.querySelector('[name="receiver_name"]');
   const phoneEl = checkoutForm.querySelector('[name="receiver_phone"]');
   const addrEl = checkoutForm.querySelector('[name="address"]');
   if (nameEl) nameEl.value = chip.getAttribute('data-addr-name') || '';
   if (phoneEl) phoneEl.value = chip.getAttribute('data-addr-phone') || '';
   if (addrEl) addrEl.value = chip.getAttribute('data-addr-text') || '';
  });
 });
}

// Form báo giá in 3D: lọc vật liệu theo xưởng & tính ước tính giá tức thì
const quoteForm = document.querySelector('[data-quote-form]');
if (quoteForm) {
 const vSel = quoteForm.querySelector('[data-quote-vendor]');
 const mSel = quoteForm.querySelector('[data-quote-material]');
 const volEl = quoteForm.querySelector('[data-quote-volume]');
 const infEl = quoteForm.querySelector('[data-quote-infill]');
 const layEl = quoteForm.querySelector('[data-quote-layer]');
 const qtyEl = quoteForm.querySelector('[data-quote-qty]');
 const outEl = quoteForm.querySelector('[data-quote-estimate]');

 const filterMats = () => {
  if (!vSel || !mSel) return;
  let first = null;
  [...mSel.options].forEach(opt => {
   if (!opt.dataset.vendor) return;
   const ok = !vSel.value || opt.dataset.vendor === vSel.value;
   opt.hidden = !ok;
   opt.disabled = !ok;
   if (ok && !first) first = opt;
  });
  const cur = mSel.selectedOptions[0];
  if (!cur || cur.disabled || !cur.value) mSel.value = first ? first.value : '';
 };

 const calcEstimate = () => {
  if (!mSel || !outEl) return;
  const opt = mSel.selectedOptions[0];
  const pricePerCm3 = Number(opt?.dataset.price || 0);
  const vol = Math.max(0, Number(volEl?.value || 0));
  const infill = Math.max(5, Math.min(100, Number(infEl?.value || 20)));
  const layer = Number(layEl?.value || 0.2);
  const qty = Math.max(1, Number(qtyEl?.value || 1));
  if (!pricePerCm3 || !vol) { outEl.textContent = '—'; return; }
  const infillFactor = 0.55 + (infill / 100) * 0.65;
  const layerFactor = layer <= 0.12 ? 1.25 : (layer <= 0.16 ? 1.12 : (layer <= 0.20 ? 1.0 : 0.92));
  const unit = Math.max(15000, Math.round((vol * pricePerCm3 * infillFactor * layerFactor) / 1000) * 1000);
  outEl.textContent = new Intl.NumberFormat('vi-VN').format(unit * qty) + 'đ';
 };

 if (vSel) vSel.addEventListener('change', () => { filterMats(); calcEstimate(); });
 [mSel, volEl, infEl, layEl, qtyEl].forEach(el => el && el.addEventListener('input', calcEstimate));
 [mSel, infEl, layEl].forEach(el => el && el.addEventListener('change', calcEstimate));
 filterMats();
 calcEstimate();
}
>>>>>>> origin/Chi-Bao
