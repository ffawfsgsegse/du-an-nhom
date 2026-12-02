import { Eye } from 'lucide-react'
import { useMemo, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { Badge, Button, Empty, Heading, Pagination, SearchField, Select } from '../components/common/ui'
import { CustomerDetail } from '../components/customers/CustomerDetail'
import { customers } from '../data/mock'
import { useList } from '../hooks/useList'
import { dateLabel, initials, matchText, money } from '../lib/format'
import { useAdmin } from '../store/useAdmin'
import type { Customer } from '../types'

export default function Customers() {
  const orders = useAdmin(s => s.orders)
  const [params, setParams] = useSearchParams()
  const [status, setStatus] = useState('')
  const [selected, setSelected] = useState<Customer | null>(null)
  const query = params.get('q') ?? ''
  const totals = useMemo(() => {
    const results = new Map<string, { orders: number; total: number }>()
    for (const order of orders) if (order.status === 'completed') {
      const value = results.get(order.customerId) ?? { orders: 0, total: 0 }
      value.orders += 1
      value.total += order.total
      results.set(order.customerId, value)
    }
    return results
  }, [orders])
  const list = useList(customers.filter(c => matchText(c.name + ' ' + c.email + ' ' + c.location, query) && (!status || c.status === status)))
  return <div className="page-stack">
    <Heading title="Khách hàng" description="Xem hồ sơ và tổng chi tiêu từ các đơn đã hoàn tất." />
    <section className="surface">
      <div className="toolbar"><SearchField label="Tìm khách hàng…" value={query} onChange={value => { setParams(value ? { q: value } : {}, { replace: true }); list.setPage(1) }} />
        <Select label="Lọc theo trạng thái khách hàng" value={status} onChange={value => { setStatus(value); list.setPage(1) }}><option value="">Tất cả trạng thái</option><option value="active">Đang hoạt động</option><option value="inactive">Ngừng hoạt động</option></Select>
      </div>
      {list.count ? <div className="table-scroll" tabIndex={0} role="region" aria-label="Bảng khách hàng"><table className="data-table">
        <thead><tr><th scope="col">Khách hàng</th><th scope="col">Địa điểm</th><th scope="col">Ngày tham gia</th><th scope="col">Trạng thái</th><th scope="col" className="numeric">Tổng chi tiêu</th><th scope="col"><span className="sr-only">Xem chi tiết</span></th></tr></thead>
        <tbody>{list.rows.map((c, i) => <tr key={c.id}>
          <td><div className="table-person"><span aria-hidden="true" className={`small-avatar avatar-color-${i % 5}`}>{initials(c.name)}</span><span><strong>{c.name}</strong><small>{c.email}</small></span></div></td>
          <td>{c.location}</td><td>{dateLabel(c.joinedAt)}</td><td><Badge status={c.status} /></td><td className="numeric primary-text">{money(totals.get(c.id)?.total ?? 0)}</td>
          <td><div className="table-actions"><Button className="icon-button action-btn action-view" title="Xem chi tiết" aria-label={`Xem ${c.name}`} onClick={() => setSelected(c)}><Eye size={16} /></Button></div></td>
        </tr>)}</tbody>
      </table></div> : <Empty />}
      <Pagination {...list} />
    </section>
    {selected && <CustomerDetail customer={selected} total={totals.get(selected.id)?.total ?? 0} orders={totals.get(selected.id)?.orders ?? 0} close={() => setSelected(null)} />}
  </div>
}
