import { Layers, Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import type { FormEvent } from 'react'
import { Badge, Button, Confirm, Empty, Heading, Modal, Pagination, SearchField, Select } from '../components/common/ui'
import { useList } from '../hooks/useList'
import { matchText, number } from '../lib/format'
import { useAdmin, useToasts } from '../store/useAdmin'
import type { Category } from '../types'

function CategoryForm({ category, close }: { category?: Category; close: () => void }) {
  const save = useAdmin(s => s.saveCategory)
  const notify = useToasts(s => s.show)
  const [error, setError] = useState('')
  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    const name = String(data.get('name') ?? '').trim()
    if (name.length < 2) { setError('Tên danh mục phải có ít nhất 2 ký tự.'); return }
    const failure = save({ name, description: String(data.get('description') ?? '').trim(), status: data.get('status') === 'hidden' ? 'hidden' : 'active' }, category?.id)
    if (failure) { setError(failure); return }
    notify(category ? 'Đã cập nhật danh mục.' : 'Đã thêm danh mục.')
    close()
  }
  return <Modal title={category ? 'Sửa danh mục' : 'Thêm danh mục'} onClose={close}>
    <form onSubmit={submit} onChange={() => setError('')} className="form-stack">
      <label>Tên danh mục<input name="name" className="control" maxLength={70} defaultValue={category?.name} required autoFocus /></label>
      <label>Mô tả<textarea name="description" className="control" rows={3} maxLength={240} defaultValue={category?.description} /></label>
      <label>Trạng thái<select name="status" className="control" aria-label="Trạng thái" defaultValue={category?.status ?? 'active'}><option value="active">Đang hoạt động</option><option value="hidden">Đang ẩn</option></select></label>
      {error && <p className="form-error" role="alert">{error}</p>}
      <div className="modal-actions"><Button onClick={close}>Hủy</Button><Button className="button-primary" type="submit">{category ? 'Lưu thay đổi' : 'Thêm danh mục'}</Button></div>
    </form>
  </Modal>
}
export default function Categories() {
  const categories = useAdmin(s => s.categories)
  const products = useAdmin(s => s.products)
  const remove = useAdmin(s => s.removeCategory)
  const notify = useToasts(s => s.show)
  const [query, setQuery] = useState('')
  const [status, setStatus] = useState('')
  const [form, setForm] = useState<Category | 'new' | null>(null)
  const [deleting, setDeleting] = useState<Category | null>(null)
  const list = useList(categories.filter(c => matchText(c.name + ' ' + c.description, query) && (!status || status === c.status)))
  return <div className="page-stack">
    <Heading title="Danh mục" description="Sắp xếp sản phẩm theo nhóm để dễ quản lý."
      actions={<Button className="button-primary" onClick={() => setForm('new')}><Plus size={18} /> Thêm danh mục</Button>} />
    <section className="surface">
      <div className="toolbar"><SearchField label="Tìm danh mục…" value={query} onChange={v => { setQuery(v); list.setPage(1) }} />
        <Select label="Lọc theo trạng thái danh mục" value={status} onChange={v => { setStatus(v); list.setPage(1) }}><option value="">Tất cả trạng thái</option><option value="active">Đang hoạt động</option><option value="hidden">Đang ẩn</option></Select></div>
      {list.count ? <div className="table-scroll" tabIndex={0} role="region" aria-label="Bảng danh mục"><table className="data-table">
        <thead><tr><th scope="col">Danh mục</th><th scope="col">Sản phẩm</th><th scope="col">Trạng thái</th><th scope="col" className="numeric">Thao tác</th></tr></thead>
        <tbody>{list.rows.map(category => <tr key={category.id}>
          <td><div className="table-person"><span className="product-thumb category-icon"><Layers size={18} /></span><span><strong>{category.name}</strong><small>{category.description}</small></span></div></td>
          <td>{number(products.filter(p => p.categoryId === category.id).length)}</td><td><Badge status={category.status} /></td>
          <td><div className="table-actions"><Button className="icon-button action-btn action-edit" title="Sửa danh mục" aria-label={`Sửa ${category.name}`} onClick={() => setForm(category)}><Pencil size={16} /></Button>
            <Button className="icon-button action-btn action-delete" title="Xóa danh mục" aria-label={`Xóa ${category.name}`} onClick={() => setDeleting(category)}><Trash2 size={16} /></Button></div></td>
        </tr>)}</tbody></table></div> : <Empty />}
      <Pagination {...list} />
    </section>
    {form && <CategoryForm category={form === 'new' ? undefined : form} close={() => setForm(null)} />}
    {deleting && <Confirm title="Xóa danh mục?" text={`Bạn sắp xóa danh mục “${deleting.name}”. Hãy chuyển sản phẩm sang danh mục khác trước khi xóa.`}
      onCancel={() => setDeleting(null)} onConfirm={() => {
        const error = remove(deleting.id)
        setDeleting(null)
        if (error) notify(error, 'error')
        else notify('Đã xóa danh mục.')
      }} />}
  </div>
}
