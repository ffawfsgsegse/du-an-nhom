import { Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { Badge, Button, Confirm, Empty, Heading, Pagination, SearchField, Select } from '../components/common/ui'
import { ProductForm } from '../components/products/ProductForm'
import { ProductThumb } from '../components/products/ProductThumb'
import { useList } from '../hooks/useList'
import { locale, matchText, money, number } from '../lib/format'
import { useAdmin, useToasts } from '../store/useAdmin'
import type { Product } from '../types'

type Sort = 'newest' | 'name' | 'price-asc' | 'price-desc' | 'stock'
const sorters: Record<Sort, (a: Product, b: Product) => number> = {
  newest: (a, b) => b.createdAt.localeCompare(a.createdAt),
  name: (a, b) => a.name.localeCompare(b.name, locale),
  'price-asc': (a, b) => a.price - b.price,
  'price-desc': (a, b) => b.price - a.price,
  stock: (a, b) => a.stock - b.stock,
}
export default function Products() {
  const products = useAdmin(s => s.products)
  const categories = useAdmin(s => s.categories)
  const remove = useAdmin(s => s.removeProduct)
  const show = useToasts(s => s.show)
  const [params, setParams] = useSearchParams()
  const query = params.get('q') ?? ''
  const [category, setCategory] = useState('')
  const [status, setStatus] = useState('')
  const [sort, setSort] = useState<Sort>('price-desc')
  const [form, setForm] = useState<Product | 'new' | null>(null)
  const [deleting, setDeleting] = useState<Product | null>(null)
  const rows = products.filter(p => matchText(p.name + ' ' + p.sku, query) &&
    (!category || p.categoryId === category) && (!status || p.status === status)).sort(sorters[sort])
  const list = useList(rows)
  return <div className="page-stack">
    <Heading title="Sản phẩm" description="Quản lý danh mục sản phẩm, giá bán và tồn kho." actions={
      <Button className="button-primary" onClick={() => setForm('new')}><Plus size={18} /> Thêm sản phẩm</Button>} />
    <section className="surface">
      <div className="toolbar">
        <SearchField label="Tìm sản phẩm…" value={query} onChange={value => { setParams(value ? { q: value } : {}, { replace: true }); list.setPage(1) }} />
        <Select label="Lọc theo danh mục" value={category} onChange={value => { setCategory(value); list.setPage(1) }}>
          <option value="">Tất cả danh mục</option>{categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
        </Select>
        <Select label="Lọc theo trạng thái sản phẩm" value={status} onChange={value => { setStatus(value); list.setPage(1) }}>
          <option value="">Tất cả trạng thái</option><option value="active">Đang hoạt động</option><option value="draft">Bản nháp</option><option value="archived">Đã lưu trữ</option>
        </Select>
        <Select label="Sắp xếp sản phẩm" value={sort} onChange={value => { setSort(value as Sort); list.setPage(1) }}>
          <option value="price-desc">Giá cao đến thấp</option><option value="price-asc">Giá thấp đến cao</option>
          <option value="newest">Mới nhất</option><option value="name">Tên A–Z</option><option value="stock">Tồn kho thấp nhất</option>
        </Select>
      </div>
      {list.count ? <div className="table-scroll" tabIndex={0} role="region" aria-label="Bảng sản phẩm"><table className="data-table">
        <thead><tr><th scope="col">Sản phẩm</th><th scope="col">Danh mục</th><th scope="col">Giá</th><th scope="col">Tồn kho</th><th scope="col">Trạng thái</th><th scope="col" className="numeric">Thao tác</th></tr></thead>
        <tbody>{list.rows.map(p => <tr key={p.id}>
          <td><div className="table-person"><ProductThumb image={p.image} /><span><strong>{p.name}</strong><small>{p.sku}</small></span></div></td>
          <td>{categories.find(c => c.id === p.categoryId)?.name ?? '—'}</td><td className="primary-text">{money(p.price)}</td>
          <td>{number(p.stock)}</td><td><Badge status={p.status} /></td>
          <td><div className="table-actions"><Button className="icon-button action-btn action-edit" title="Sửa sản phẩm" aria-label={`Sửa ${p.name}`} onClick={() => setForm(p)}><Pencil size={16} /></Button>
            <Button className="icon-button action-btn action-delete" title="Xóa sản phẩm" aria-label={`Xóa ${p.name}`} onClick={() => setDeleting(p)}><Trash2 size={16} /></Button></div></td>
        </tr>)}</tbody>
      </table></div> : <Empty title={products.length ? 'Không tìm thấy sản phẩm phù hợp' : 'Chưa có sản phẩm'} text={products.length ? 'Hãy thử đổi từ khóa hoặc bộ lọc.' : 'Thêm sản phẩm đầu tiên để bắt đầu.'} />}
      <Pagination {...list} />
    </section>
    {form && <ProductForm product={form === 'new' ? undefined : form} close={() => setForm(null)} />}
    {deleting && <Confirm title="Xóa sản phẩm?" text={`“${deleting.name}” sẽ bị xóa khỏi danh mục. Đơn hàng trước đây vẫn giữ thông tin sản phẩm.`} onCancel={() => setDeleting(null)} onConfirm={() => {
      remove(deleting.id); setDeleting(null); show('Đã xóa sản phẩm.')
    }} />}
  </div>
}
