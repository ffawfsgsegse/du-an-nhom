import { Download } from 'lucide-react'
import { useSearchParams } from 'react-router-dom'
import { Button, Empty, Heading, Pagination, SearchField, Select } from '../components/common/ui'
import { OrderDetail } from '../components/orders/OrderDetail'
import { OrderTable } from '../components/orders/OrderTable'
import { useList } from '../hooks/useList'
import { exportCsv } from '../lib/export'
import { matchText } from '../lib/format'
import { statusLabels } from '../lib/status'
import { orderStatuses } from '../lib/metrics'
import { useAdmin, useToasts } from '../store/useAdmin'

export default function Orders() {
  const orders = useAdmin(s => s.orders)
  const notify = useToasts(s => s.show)
  const [params, setParams] = useSearchParams()
  const query = params.get('q') ?? ''
  const status = params.get('status') ?? ''
  const from = params.get('from') ?? ''
  const to = params.get('to') ?? ''
  const invalidDates = from !== '' && to !== '' && from > to
  const orderId = params.get('order')
  const activeOrder = orderId ? orders.find(order => order.id === orderId) : undefined
  const rows = invalidDates ? [] : orders.filter(order => matchText(order.id + ' ' + order.customerName, query.replace(/^#/, '')) &&
    (!status || order.status === status) && (!from || order.date >= from) && (!to || order.date <= to))
  const list = useList(rows, 10)
  const set = (key: string, value: string, reset = true) => {
    const next = new URLSearchParams(params)
    if (value) next.set(key, value)
    else next.delete(key)
    setParams(next, { replace: true })
    if (reset) list.setPage(1)
  }
  const exportOrders = () => {
    exportCsv('3dprinthub-don-hang.csv', [
      ['Mã đơn', 'Khách hàng', 'Ngày', 'Trạng thái', 'Tổng tiền (VND)'],
      ...rows.map(order => [order.id, order.customerName, order.date, statusLabels[order.status], order.total]),
    ])
    notify('Đã xuất danh sách đơn hàng.')
  }
  return <div className="page-stack">
    <Heading title="Đơn hàng" description="Theo dõi đơn mua, giao hàng và lịch sử đặt hàng." actions={
      <Button onClick={exportOrders} disabled={!rows.length}><Download size={16} /> Xuất đơn hàng</Button>} />
    <section className="surface">
      <div className="toolbar">
        <SearchField label="Tìm đơn hàng…" value={query} onChange={value => set('q', value)} />
        <Select label="Lọc theo trạng thái đơn hàng" value={status} onChange={value => set('status', value)}><option value="">Tất cả trạng thái</option>
          {orderStatuses.map(value => <option key={value} value={value}>{statusLabels[value]}</option>)}
        </Select>
        <label className="date-control">Từ ngày<input className="control" type="date" value={from} onChange={e => set('from', e.target.value)} /></label>
        <label className="date-control">Đến ngày<input className="control" type="date" value={to} onChange={e => set('to', e.target.value)} /></label>
        {(query || status || from || to) && <Button className="quiet-button" onClick={() => { setParams({}, { replace: true }); list.setPage(1) }}>Xóa bộ lọc</Button>}
      </div>
      {invalidDates && <p className="form-error toolbar-error" role="alert">Ngày bắt đầu phải trước hoặc trùng ngày kết thúc.</p>}
      {list.count ? <OrderTable rows={list.rows} open={order => set('order', order.id, false)} /> : <Empty title="Không tìm thấy đơn hàng phù hợp" />}
      <Pagination {...list} />
    </section>
    {activeOrder && <OrderDetail key={activeOrder.id} order={activeOrder} close={() => set('order', '', false)} />}
    {orderId && !activeOrder && <p className="form-error" role="alert">Không tìm thấy đơn hàng này.</p>}
  </div>
}
