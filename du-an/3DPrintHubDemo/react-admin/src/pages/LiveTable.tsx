import { Check, CheckCircle2, Eye, Hand, Pencil, RotateCcw, Trash2, X } from 'lucide-react'
import { useEffect, useState } from 'react'
import type { FormEvent } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { Button, Confirm, Empty, Heading, Modal, Pagination, SearchField, Select } from '../components/common/ui'
import { useLiveResource } from '../hooks/useLiveResource'
import { dong, liveDate, liveError, liveUrl, liveWrite } from '../lib/liveAdmin'
import type { DataRow, ListOptions, ListResponse } from '../lib/liveAdmin'
import { orderStatusesLive, payLabels, statusName, tables } from '../lib/liveTables'
import type { LiveView } from '../lib/liveTables'
import { useToasts } from '../store/useAdmin'

const noOptions: ListOptions = { categories:[], vendors:[], materials:[], eligible:[] }
const slug = (text: string) => text.toLowerCase().replaceAll('đ','d').normalize('NFD').replace(/\p{M}/gu,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'')

type Edit = { row?: DataRow; label: string; action: string; input?: 'bank_reference' | 'reason'; review?: 'approved' | 'rejected' }

function EditModal({ view, edit, close, saved }: { view: LiveView; edit: Edit; close: () => void; saved: () => void }) {
  const form = tables[view].form
  const needsOptions = edit.action === 'admin_product_save' || (edit.action === 'admin_vendor_save' && !edit.row)
  const options = useLiveResource<ListOptions>(needsOptions ? liveUrl({view:'options'}) : '')
  const [vendor, setVendor] = useState(String(edit.row?.vendor_id ?? ''))
  const [category, setCategory] = useState(String(edit.row?.category_id ?? ''))
  const [newCategory, setNewCategory] = useState('')
  const [pendingCategoryName, setPendingCategoryName] = useState('')
  const [creatingCat, setCreatingCat] = useState(false)
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)
  const show = useToasts(s => s.show)
  const fields = (!needsOptions || options.data) && edit.action === form?.action ? form.fields(options.data ?? noOptions, edit.row) : []

  useEffect(() => {
    if (!pendingCategoryName || !options.data) return
    const match = options.data.categories.find(c => String(c.name).toLowerCase() === pendingCategoryName.toLowerCase())
    if (match) {
      setCategory(String(match.id))
      setPendingCategoryName('')
    }
  }, [options.data, pendingCategoryName])

  const createCategory = async () => {
    const trimmed = newCategory.trim()
    if (trimmed.length < 3 || trimmed.length > 120) {
      setError('Tên danh mục mới phải từ 3 đến 120 ký tự.')
      return
    }
    setError(''); setCreatingCat(true)
    try {
      const fd = new FormData()
      fd.set('name', trimmed)
      fd.set('slug', slug(trimmed) || 'danh-muc-' + Date.now().toString(36))
      fd.set('status', '1')
      fd.set('description', '')
      show(await liveWrite('admin_category_save', fd))
      setPendingCategoryName(trimmed)
      setNewCategory('')
      options.reload()
    } catch (failure) {
      setError(liveError(failure))
    } finally { setCreatingCat(false) }
  }

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (saving || creatingCat) return
    const payload = new FormData(event.currentTarget)
    if (edit.row) payload.set('id', String(edit.row.id))
    if (edit.review) payload.set('status', edit.review)
    if (edit.action === 'admin_product_save' && category === '__new__') {
      payload.set('category_id', 'new')
      payload.set('new_category_name', newCategory.trim())
    }
    if (edit.action === 'admin_category_save' && !String(payload.get('slug')).trim()) payload.set('slug', slug(String(payload.get('name'))))
    setError(''); setSaving(true)
    try {
      show(await liveWrite(edit.action, payload))
      saved()
    } catch (failure) {
      setError(liveError(failure))
    } finally { setSaving(false) }
  }

  const wide = fields.length > 4
  return <Modal title={edit.label} className={wide ? 'modal-wide' : ''} onClose={() => { if (!saving) close() }}>
    {needsOptions && options.loading ? <p role="status">Đang tải lựa chọn…</p> : null}
    {needsOptions && options.error ? <p className="form-error" role="alert">{options.error}</p> : null}
    <form className="form-stack" onSubmit={submit}>
      <div className={wide ? 'form-grid' : 'form-stack'}>
      {fields.map(({ key, label, type, options: choices, required, min, max, maxLength }) => {
        const raw = edit.row?.[key]
        const value = key === 'price' && raw != null && raw !== ''
          ? String(Math.round(Number(raw)))
          : String(raw ?? (key === 'status' ? choices?.[0]?.[0] ?? '' : ''))
        const fullWidth = type === 'textarea' || type === 'file' || ['address', 'name'].includes(key) || (key === 'category_id' && category === '__new__')
        return <label key={key} className={fullWidth ? 'form-span-2' : undefined}>{label}
          {type === 'select' && key === 'vendor_id' ?
            <select name={key} className="control" value={vendor} required={required} onChange={event=>setVendor(event.target.value)}><option value="">Chọn {label.toLowerCase()}</option>
              {choices?.map(([id,name])=><option value={id} key={id}>{name}</option>)}
            </select> :
          type === 'select' && key === 'category_id' ? <>
            <select name={key} className="control" value={category} required={required} onChange={event=>setCategory(event.target.value)}>
              <option value="">Chọn {label.toLowerCase()}</option>
              {choices?.map(([id,name])=><option value={id} key={id}>{name}</option>)}
              <option value="__new__">+ Thêm danh mục mới…</option>
            </select>
            {category === '__new__' && <div className="inline-add-row">
              <input className="control" placeholder="Nhập tên danh mục mới (3–120 ký tự)…" minLength={3} maxLength={120}
                value={newCategory} onChange={e => setNewCategory(e.target.value)} required />
              <Button onClick={createCategory} disabled={creatingCat}>{creatingCat ? 'Đang tạo…' : 'Tạo'}</Button>
            </div>}
          </> :
          type === 'select' ?
            <select key={key === 'material_id' ? vendor : key} name={key} className="control" defaultValue={value} required={required}>
              <option value="">Chọn {label.toLowerCase()}</option>
              {choices?.filter(([id])=> key !== 'material_id' || options.data?.materials.some(record=>String(record.id) === id && String(record.vendor_id) === vendor))
                .map(([id,name])=><option value={id} key={id}>{name}</option>)}
            </select> :
          type === 'textarea' ? <textarea name={key} className="control" defaultValue={value} maxLength={maxLength} rows={2} /> :
            <input name={key} className="control" type={type ?? 'text'} defaultValue={type === 'password' || type === 'file' ? undefined : value}
              accept={type === 'file' ? 'image/jpeg,image/png,image/webp' : undefined} autoComplete={type === 'password' ? 'new-password' : undefined}
              required={required} min={min} max={max} maxLength={maxLength} />}
        </label>
      })}
      </div>
      {edit.input && <label>{edit.input === 'reason' ? 'Lý do từ chối' : 'Mã giao dịch ngân hàng'}
        <input className="control" name={edit.input} required maxLength={edit.input === 'reason' ? 255 : 120} />
      </label>}
      {!needsOptions && !fields.length && !edit.input && <p>Xác nhận thực hiện thao tác này.</p>}
      {error && <p className="form-error" role="alert">{error}</p>}
      <div className="modal-actions"><Button disabled={saving} onClick={close}>Hủy</Button><Button type="submit" className="button-primary"
        disabled={saving || (needsOptions && !options.data)}>{saving ? 'Đang lưu…' : 'Xác nhận'}</Button></div>
    </form>
  </Modal>
}

function OrderDetail({ id, close }: { id: string; close: () => void }) {
  const detail = useLiveResource<{ row: DataRow; items: DataRow[] }>(liveUrl({view:'order-detail',id}))
  const row = detail.data?.row
  return <Modal title={row ? 'Đơn hàng ' + row.order_code : 'Chi tiết đơn hàng'} onClose={close}>
    {detail.loading && <p role="status">Đang tải đơn hàng…</p>}
    {detail.error && <p className="form-error" role="alert">{detail.error}</p>}
    {row && <><dl className="detail-summary">
      <div><dt>Khách hàng</dt><dd>{row.customer_name}</dd></div>
      <div><dt>Trạng thái</dt><dd>{statusName(orderStatusesLive,row.order_status)}</dd></div>
      <div><dt>Ngày đặt</dt><dd>{liveDate(row.created_at)}</dd></div>
      <div><dt>Thanh toán</dt><dd>{statusName(payLabels,row.payment_method)}</dd></div>
      <div><dt>Người nhận</dt><dd>{row.receiver_name} · {row.receiver_phone}</dd></div>
      <div><dt>Địa chỉ nhận hàng</dt><dd>{row.shipping_address}</dd></div>
    </dl><div className="order-items">
      {detail.data?.items.map(item => <div key={String(item.id)}><span>{item.product_name ?? item.product_name_snapshot ?? 'Sản phẩm in 3D'}</span><strong>{item.quantity} × {dong(item.unit_price)}</strong></div>)}
      </div><div className="order-total"><span>Tổng tiền</span><strong>{dong(row.total_amount)}</strong></div></>}
  </Modal>
}

function RecordDetail({ view, id, close }: { view: LiveView; id: string; close: () => void }) {
  const detail = useLiveResource<{ row: DataRow }>(liveUrl({ view:'record', resource:view, id }))
  const row = detail.data?.row
  return <Modal title={tables[view].title + ' #' + id} onClose={close}>
    {detail.loading && <p role="status">Đang tải dữ liệu…</p>}
    {detail.error && <p className="form-error" role="alert">{detail.error}</p>}
    {row && <dl className="detail-summary">
      {tables[view].columns.map(([key,label,format]) => <div key={key}><dt>{label}</dt>
        <dd>{format ? format(row[key],row) : String(row[key] ?? '—')}</dd></div>)}
      {row.description != null && <div><dt>Mô tả</dt><dd>{row.description}</dd></div>}
      {row.bank_reference && <div><dt>Mã giao dịch</dt><dd>{row.bank_reference}</dd></div>}
      {row.rejection_reason && <div><dt>Lý do từ chối</dt><dd>{row.rejection_reason}</dd></div>}
    </dl>}
  </Modal>
}

export default function LiveTable({ view }: { view: LiveView }) {
  const [params, setParams] = useSearchParams()
  const query = params.get('q') ?? ''
  const status = params.get('status') ?? ''
  const filters = Object.fromEntries(params)
  const resource = useLiveResource<ListResponse>(liveUrl({ ...filters, view }))
  const config = tables[view]
  const selectorData = useLiveResource<{ categories:DataRow[]; vendors:DataRow[]; orderVendors:DataRow[] }>(
    ['products','orders'].includes(view) ? liveUrl({view:'catalog-filters'}) : '',
  ).data
  const show = useToasts(s=>s.show)
  const [edit,setEdit] = useState<Edit>()
  const [remove,setRemove] = useState<DataRow>()
  const [removing,setRemoving] = useState(false)
  const recordId = params.get('id') ?? ''
  const set = (key: string,value: string) => {
    const next = new URLSearchParams(params)
    if (value) next.set(key,value); else next.delete(key)
    if (!['page','id'].includes(key)) next.delete('page')
    setParams(next,{replace:true})
  }
  const action = (row: DataRow, label: string, key: string, input?: Edit['input'], review?: Edit['review']) =>
    setEdit({ row, label, action: key, input, review })
  const list = resource.data
  return <div className="page-stack">
    <Heading title={config.title} description={config.description} actions={<>
      {view === 'orders' && <a className="button" href={liveUrl({...filters,view,export:'1'})}>Xuất đơn hàng</a>}
      {view === 'payouts' && <Link className="button" to="/settlements">Đối soát đơn hàng</Link>}
      {config.form && <Button className="button-primary" onClick={()=>setEdit({label:'Thêm mới',action:config.form!.action})}>Thêm mới</Button>}
    </>} />
    <section className="surface">
      {view !== 'settlements' && <div className="toolbar">
        <SearchField label="Tìm kiếm…" value={query} onChange={value=>set('q',value)} />
        {config.statuses && <Select label="Lọc theo trạng thái" value={status} onChange={value=>set('status',value)}>
          <option value="">Tất cả trạng thái</option>{config.statuses.map(([key,label])=><option value={key} key={key}>{label}</option>)}
        </Select>}
        {view === 'customers' && <Select label="Vai trò" value={params.get('role') ?? ''} onChange={value=>set('role',value)}>
          <option value="">Tất cả vai trò</option><option value="client">Khách hàng</option><option value="vendor">Người bán</option><option value="admin">Quản trị viên</option>
        </Select>}
        {view === 'products' && <Select label="Sắp xếp sản phẩm" value={params.get('sort') ?? ''} onChange={value=>set('sort',value)}>
          <option value="">Ưu tiên chờ duyệt</option><option value="newest">Mới nhất</option><option value="name">Tên A–Z</option>
          <option value="price">Giá tăng dần</option><option value="price-desc">Giá giảm dần</option><option value="stock">Tồn kho thấp nhất</option>
        </Select>}
        {selectorData && <Select label="Gian hàng" value={params.get('shop') ?? ''} onChange={value=>set('shop',value)}>
          <option value="">Tất cả gian hàng</option>
          {(view === 'orders' ? selectorData.orderVendors : selectorData.vendors).map(row=><option value={String(row.id)} key={String(row.id)}>{row.shop_name}</option>)}
        </Select>}
        {selectorData && view === 'products' && <Select label="Danh mục" value={params.get('category') ?? ''} onChange={value=>set('category',value)}>
          <option value="">Tất cả danh mục</option>
          {selectorData.categories.map(row=><option value={String(row.id)} key={String(row.id)}>{row.name}</option>)}
        </Select>}
        {view === 'orders' && <Select label="Thanh toán" value={params.get('payment') ?? ''} onChange={value=>set('payment',value)}>
          <option value="">Tất cả thanh toán</option>{payLabels.map(([key,label])=><option value={key} key={key}>{label}</option>)}
        </Select>}
        {view === 'orders' && ['from','to'].map((key,i)=><label key={key} className="date-control">{i ? 'Đến ngày' : 'Từ ngày'}
          <input className="control" type="date" value={params.get(key) ?? ''} onChange={e=>set(key,e.target.value)} />
        </label>)}
      </div>}
      {resource.loading && <div className="empty" role="status">Đang tải dữ liệu…</div>}
      {resource.error && <Empty title="Không thể tải dữ liệu" text={resource.error}><Button onClick={resource.reload}>Thử lại</Button></Empty>}
      {list && (list.rows.length ? <div className="table-scroll" tabIndex={0} role="region" aria-label={config.title}>
        <table className="data-table"><thead><tr>{config.columns.map(([key,label])=><th scope="col" key={key}>{label}</th>)}<th scope="col" className="numeric">Thao tác</th></tr></thead>
          <tbody>{list.rows.map(row=><tr key={String(row.id)}>
            {config.columns.map(([key,,format])=><td key={key}>{key === 'status' && view === 'products' && status !== 'trash' && row.status === 'pending' ? <span style={{display:"inline-flex",alignItems:"center",gap:"8px"}}>{format ? format(row[key],row) : String(row[key] ?? '—')}<Button className="icon-button action-btn action-approve" title="Duyệt sản phẩm" aria-label="Duyệt sản phẩm" onClick={()=>action(row,'Duyệt sản phẩm','admin_product_approve')}><Check size={16} /></Button></span> : (format ? format(row[key],row) : String(row[key] ?? '—'))}</td>)}
            <td><div className="table-actions">
              {view !== 'settlements' && <Button className="icon-button action-btn action-view" title="Xem chi tiết" aria-label="Xem chi tiết" onClick={()=>set('id',String(row.id))}><Eye size={16} /></Button>}
              {config.form && status !== 'trash' && <Button className="icon-button action-btn action-edit" title="Chỉnh sửa" aria-label="Chỉnh sửa" onClick={()=>action(row,'Chỉnh sửa',config.form!.action)}><Pencil size={16} /></Button>}
              {config.remove && status !== 'trash' && <Button className="icon-button action-btn action-delete" title="Xóa" aria-label="Xóa" onClick={()=>setRemove(row)}><Trash2 size={16} /></Button>}
              {view === 'products' && status === 'trash' && <Button className="icon-button action-btn action-approve" title="Khôi phục sản phẩm" aria-label="Khôi phục sản phẩm" onClick={()=>action(row,'Khôi phục sản phẩm','admin_product_restore')}><RotateCcw size={16} /></Button>}
              
              {view === 'vendors' && row.status === 'pending' && <>
                <Button className="icon-button action-btn action-approve" title="Duyệt gian hàng" aria-label="Duyệt gian hàng" onClick={()=>action(row,'Duyệt gian hàng','admin_vendor_review',undefined,'approved')}><Check size={16} /></Button>
                <Button className="icon-button action-btn action-delete" title="Từ chối gian hàng" aria-label="Từ chối gian hàng" onClick={()=>action(row,'Từ chối gian hàng','admin_vendor_review',undefined,'rejected')}><X size={16} /></Button></>}
              {view === 'settlements' && <Button className="icon-button action-btn action-approve" title="Xác nhận đối soát" aria-label="Xác nhận đối soát" onClick={()=>action(row,'Xác nhận đối soát','admin_payout_settle','bank_reference')}><CheckCircle2 size={16} /></Button>}
              {config.actionPrefix && <>
                {row.status === 'pending' && <Button className="icon-button action-btn action-edit" title="Nhận xử lý" aria-label="Nhận xử lý" onClick={()=>action(row,'Nhận xử lý',config.actionPrefix + '_claim')}><Hand size={16} /></Button>}
                {row.assigned && <Button className="icon-button action-btn action-approve" title="Xác nhận đã chuyển tiền" aria-label="Xác nhận đã chuyển tiền" onClick={()=>action(row,'Xác nhận đã chuyển tiền',config.actionPrefix + '_paid','bank_reference')}><CheckCircle2 size={16} /></Button>}
                {(row.assigned || row.status === 'pending') && <Button className="icon-button action-btn action-delete" title="Từ chối yêu cầu" aria-label="Từ chối yêu cầu" onClick={()=>action(row,'Từ chối yêu cầu',config.actionPrefix + '_reject','reason')}><X size={16} /></Button>}
                {!row.assigned && row.status === 'processing' && <span>Quản trị viên khác đang xử lý</span>}
                {row.bank_reference && <span>Mã: {row.bank_reference}</span>}
                {row.rejection_reason && <span>{row.rejection_reason}</span>}
              </>}
            </div></td>
          </tr>)}</tbody>
        </table>
      </div> : <Empty />)}
      {list && list.total !== null && <Pagination page={list.page} pages={list.pages} count={list.total} start={(list.page-1)*list.per_page} pageSize={list.per_page}
        setPage={page=>set('page',String(page))} />}
    </section>
    {recordId && (view === 'orders' ? <OrderDetail id={recordId} close={()=>set('id','')} /> :
      view !== 'settlements' && <RecordDetail view={view} id={recordId} close={()=>set('id','')} />)}
    {edit && <EditModal view={view} edit={edit} close={()=>setEdit(undefined)} saved={()=>{setEdit(undefined);resource.reload()}} />}
    {remove && <Confirm title="Xác nhận xóa" text={view === 'products' ? 'Sản phẩm sẽ được chuyển vào thùng rác.' : 'Thao tác sẽ xóa bản ghi nếu dữ liệu đủ điều kiện.'}
      onCancel={()=>{if(!removing)setRemove(undefined)}} onConfirm={()=>{
        if (removing) return
        setRemoving(true)
        const body = new FormData(); body.set('id',String(remove.id))
        liveWrite(config.remove!,body).then(
          message=>{show(message);setRemove(undefined);resource.reload()},
          error=>{show(liveError(error),'error');setRemove(undefined)},
        ).finally(()=>setRemoving(false))
      }} />}
  </div>
}
