import { useState } from 'react'
import type { FormEvent } from 'react'
import { Button, Modal } from '../common/ui'
import { useAdmin, useToasts } from '../../store/useAdmin'
import type { Product, ProductStatus } from '../../types'

export function ProductForm({ product, close }: { product?: Product; close: () => void }) {
  const categories = useAdmin(s => s.categories)
  const save = useAdmin(s => s.saveProduct)
  const saveCategory = useAdmin(s => s.saveCategory)
  const show = useToasts(s => s.show)
  const [categoryId, setCategoryId] = useState(product?.categoryId ?? '')
  const [newCategory, setNewCategory] = useState('')
  const [error, setError] = useState('')

  const createCategory = (): string | null => {
    const trimmed = newCategory.trim()
    if (trimmed.length < 2 || trimmed.length > 60) {
      setError('Tên danh mục mới phải có từ 2 đến 60 ký tự.')
      return null
    }
    const existing = useAdmin.getState().categories.find(c => c.name.toLowerCase() === trimmed.toLowerCase())
    if (existing) {
      setCategoryId(existing.id)
      setNewCategory('')
      show(`Đã chọn danh mục “${existing.name}”.`)
      return existing.id
    }
    const failure = saveCategory({ name: trimmed, description: 'Danh mục sản phẩm in 3D.', status: 'active' })
    if (failure) { setError(failure); return null }
    const created = useAdmin.getState().categories.find(c => c.name.toLowerCase() === trimmed.toLowerCase())
    if (!created) return null
    setCategoryId(created.id)
    setNewCategory('')
    show(`Đã thêm danh mục “${created.name}”.`)
    return created.id
  }

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    const name = String(data.get('name') ?? '').trim()
    const sku = String(data.get('sku') ?? '').trim()
    const price = Number(data.get('price'))
    const stock = Number(data.get('stock'))
    if (name.length < 2) { setError('Tên sản phẩm phải có ít nhất 2 ký tự.'); return }
    if (!/^[a-z0-9][a-z0-9-]{2,23}$/i.test(sku)) { setError('Mã SKU phải có từ 3 đến 24 ký tự, gồm chữ cái, chữ số hoặc dấu gạch ngang.'); return }
    if (!Number.isInteger(price) || price < 1000 || price > 1000000000 || !Number.isInteger(stock) || stock < 0) {
      setError('Nhập giá nguyên từ 1.000 đến 1.000.000.000 VND và số lượng tồn kho là số nguyên không âm.'); return
    }
    let resolvedCategory = categoryId
    if (resolvedCategory === '__new__') {
      const createdId = createCategory()
      if (!createdId) return
      resolvedCategory = createdId
    }
    const failure = save({
      name, sku: sku.toUpperCase(), price, stock, categoryId: resolvedCategory,
      status: String(data.get('status')) as ProductStatus, image: product?.image,
    }, product?.id)
    if (failure) { setError(failure); return }
    show(product ? 'Đã cập nhật sản phẩm.' : 'Đã thêm sản phẩm.')
    close()
  }
  return <Modal title={product ? 'Sửa sản phẩm' : 'Thêm sản phẩm'} description="Nhập thông tin sản phẩm và số lượng tồn kho." onClose={close}>
    <form onSubmit={submit} className="form-stack" onChange={() => setError('')}>
      <label>Tên sản phẩm<input className="control" name="name" defaultValue={product?.name} maxLength={90} required autoFocus /></label>
      <div className="form-two">
        <label>Mã SKU<input className="control" name="sku" placeholder="3DP-0123" defaultValue={product?.sku} maxLength={24} required /></label>
        <label>Danh mục<select className="control" name="category" aria-label="Danh mục" value={categoryId} onChange={e => setCategoryId(e.target.value)} required>
          <option value="" disabled>Chọn danh mục</option>
          {categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
          <option value="__new__">+ Thêm danh mục mới…</option>
        </select></label>
      </div>
      {categoryId === '__new__' && (
        <label>Tên danh mục mới
          <div className="inline-add-row">
            <input className="control" placeholder="Ví dụ: Phụ kiện Cosplay, Đồ chơi STEM…" maxLength={60} value={newCategory}
              onChange={e => setNewCategory(e.target.value)} required autoFocus />
            <Button onClick={createCategory}>Tạo</Button>
          </div>
        </label>
      )}
      <div className="form-two">
        <label>Giá (VND)<input className="control" type="number" name="price" min="1000" max="1000000000" step="1" defaultValue={product?.price} required /></label>
        <label>Tồn kho<input className="control" type="number" name="stock" min="0" max="1000000" step="1" defaultValue={product?.stock} required /></label>
      </div>
      <label>Trạng thái<select className="control" name="status" aria-label="Trạng thái" defaultValue={product?.status ?? 'active'}>
        <option value="active">Đang hoạt động</option><option value="draft">Bản nháp</option><option value="archived">Đã lưu trữ</option>
      </select></label>
      {error && <p className="form-error" role="alert">{error}</p>}
      <div className="modal-actions"><Button onClick={close}>Hủy</Button><Button type="submit" className="button-primary">{product ? 'Lưu thay đổi' : 'Thêm sản phẩm'}</Button></div>
    </form>
  </Modal>
}
