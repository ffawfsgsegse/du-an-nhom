/* Kênh người bán: tìm kiếm/lọc tại trình duyệt, quyền sửa dữ liệu vẫn kiểm tra ở PHP. */
(() => {
  'use strict';
  const normalize = value => String(value || '').toLocaleLowerCase('vi-VN')
    .normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').trim();
  const number = value => { const v = Number(value); return Number.isFinite(v) ? v : 0; };

  const productsRoot = document.querySelector('[data-seller-products]');
  if (productsRoot) {
    const find = name => productsRoot.querySelector(`[data-product-${name}]`);
    const fields = ['search','status','category','material','stock','min','max','sort'];
    const tbody = productsRoot.querySelector('[data-seller-product-rows]');
    const rows = Array.from(productsRoot.querySelectorAll('[data-seller-product-row]'));
    const counter = productsRoot.querySelector('[data-seller-count]');
    const empty = productsRoot.querySelector('[data-product-no-results]');
    const filter = () => {
      const query = normalize(find('search')?.value);
      const status = find('status')?.value || '';
      const category = find('category')?.value || '';
      const material = find('material')?.value || '';
      const stockFilter = find('stock')?.value || '';
      const minRaw = find('min')?.value || '';
      const maxRaw = find('max')?.value || '';
      let visible = 0;
      for (const row of rows) {
        const stock = number(row.dataset.stock), price = number(row.dataset.price);
        const isMatch = (!query || normalize(row.dataset.search).includes(query))
          && (!status || row.dataset.status === status)
          && (!category || row.dataset.category === category)
          && (!material || row.dataset.material === material)
          && (!stockFilter || (stockFilter === 'out' && stock === 0)
            || (stockFilter === 'low' && stock >= 1 && stock <= 5)
            || (stockFilter === 'ok' && stock > 5))
          && (!minRaw || price >= number(minRaw))
          && (!maxRaw || price <= number(maxRaw));
        row.hidden = !isMatch;
        if (isMatch) visible += 1;
      }
      const sort = find('sort')?.value || 'newest';
      const sorted = [...rows].sort((a,b) => {
        if (sort === 'price_asc') return number(a.dataset.price) - number(b.dataset.price);
        if (sort === 'price_desc') return number(b.dataset.price) - number(a.dataset.price);
        if (sort === 'stock_asc') return number(a.dataset.stock) - number(b.dataset.stock);
        if (sort === 'name') return (a.dataset.name || '').localeCompare(b.dataset.name || '', 'vi');
        return number(b.dataset.id) - number(a.dataset.id);
      });
      sorted.forEach(row => tbody.append(row));
      if (counter) counter.textContent = `Hiển thị ${visible}/${rows.length} sản phẩm`;
      if (empty) empty.hidden = visible !== 0 || rows.length === 0;
    };
    fields.forEach(name => {
      const el = find(name);
      if (el) { el.addEventListener('input', filter); el.addEventListener('change', filter); }
    });
    const reset = productsRoot.querySelector('[data-product-reset]');
    if (reset) reset.addEventListener('click', () => {
      fields.forEach(name => { const el = find(name); if (el) el.value = name === 'sort' ? 'newest' : ''; });
      filter();
    });
    filter();
  }

  const ordersRoot = document.querySelector('[data-seller-orders]');
  if (ordersRoot) {
    const find = name => ordersRoot.querySelector(`[data-order-${name}]`);
    const keys = ['search','status','payment','sort'];
    const list = ordersRoot.querySelector('[data-seller-order-list]');
    const rows = Array.from(ordersRoot.querySelectorAll('[data-seller-order]'));
    const counter = ordersRoot.querySelector('[data-orders-count]');
    const empty = ordersRoot.querySelector('[data-orders-no-results]');
    const filter = () => {
      const query = normalize(find('search')?.value);
      const status = find('status')?.value || '';
      const payment = find('payment')?.value || '';
      let visible = 0;
      for (const row of rows) {
        const matched = (!query || normalize(row.dataset.search).includes(query))
          && (!status || row.dataset.status === status)
          && (!payment || row.dataset.payment === payment);
        row.hidden = !matched;
        if (matched) visible++;
      }
      const sort = find('sort')?.value || 'newest';
      const sorted = [...rows].sort((a,b) => {
        if (sort === 'amount_desc') return number(b.dataset.amount) - number(a.dataset.amount);
        if (sort === 'amount_asc') return number(a.dataset.amount) - number(b.dataset.amount);
        return sort === 'oldest' ? number(a.dataset.id)-number(b.dataset.id) : number(b.dataset.id)-number(a.dataset.id);
      });
      sorted.forEach(row => list.append(row));
      if (counter) counter.textContent = `Hiển thị ${visible}/${rows.length} đơn`;
      if (empty) empty.hidden = visible !== 0 || rows.length === 0;
    };
    keys.forEach(key => { const el = find(key); if (el) { el.addEventListener('input', filter); el.addEventListener('change', filter); } });
    const reset = ordersRoot.querySelector('[data-order-reset]');
    if (reset) reset.addEventListener('click', () => {
      keys.forEach(key => { const el = find(key); if (el) el.value = key === 'sort' ? 'newest' : ''; });
      filter();
    });
    filter();
  }

  document.querySelectorAll('[data-seller-cost]').forEach(box => {
    const material = box.querySelector('[data-cost-material]');
    const volume = box.querySelector('[data-cost-volume]');
    const qty = box.querySelector('[data-cost-qty]');
    const result = box.querySelector('[data-cost-result]');
    const draw = () => {
      const unitPrice = number(material?.value), cm3 = number(volume?.value), count = number(qty?.value);
      if (!unitPrice || cm3 <= 0 || !Number.isInteger(count) || count <= 0) {
        result.textContent = 'Nhập thông số hợp lệ'; return;
      }
      const total = unitPrice * cm3 * count;
      result.textContent = `${new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 }).format(total)}đ`;
    };
    [material,volume,qty].forEach(el => { if (el) { el.addEventListener('input', draw); el.addEventListener('change', draw); } });
    draw();
  });
})();
