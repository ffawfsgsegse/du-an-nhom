// Các xử lý giao diện được giữ trong JS riêng; kiểm tra quyền luôn thực hiện ở PHP.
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

// QR DEMO: chỉ là đồng hồ giao diện; PHP kiểm tra expires_at trong database.
document.querySelectorAll('[data-demo-countdown]').forEach(node=>{
 let sec=Math.max(0,Number(node.dataset.seconds)||0);
 const draw=()=>{node.textContent=String(Math.floor(sec/60)).padStart(2,'0')+':'+String(sec%60).padStart(2,'0');};draw();
 if(sec>0){const timer=setInterval(()=>{sec--;draw();if(sec<=0){clearInterval(timer);location.reload();}},1000);}
});
