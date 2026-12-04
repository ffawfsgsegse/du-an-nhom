import { Eye } from 'lucide-react'
import { Link } from 'react-router-dom'
import { dateLabel, initials, money } from '../../lib/format'
import type { Order } from '../../types'
import { Badge } from '../common/ui'

export function OrderTable({ rows, open }: { rows: Order[]; open?: (order: Order) => void }) {
  return <div className="table-scroll" tabIndex={0} role="region" aria-label="Bảng đơn hàng">
    <table className="data-table orders-table"><thead><tr>
      <th scope="col">Mã đơn</th><th scope="col">Khách hàng</th><th scope="col">Ngày</th><th scope="col">Trạng thái</th><th scope="col" className="numeric">Số tiền</th><th scope="col"><span className="sr-only">Xem chi tiết</span></th>
    </tr></thead><tbody>{rows.map((row, index) => <tr key={row.id}>
      <td className="order-id">#{row.id}<span className="mobile-order-date">{dateLabel(row.date, { month: '2-digit', day: '2-digit' })}</span></td>
      <td><div className="table-person"><span aria-hidden="true" className={`small-avatar avatar-color-${index % 5}`}>{initials(row.customerName)}</span><span>{row.customerName}</span></div></td>
      <td>{dateLabel(row.date)}</td><td><Badge status={row.status} /></td><td className="numeric primary-text">{money(row.total)}</td>
      <td><div className="table-actions">{open ? <button className="button icon-button action-btn action-view" title="Xem chi tiết" aria-label={`Xem đơn hàng ${row.id}`} type="button" onClick={() => open(row)}><Eye size={16} /></button> :
        <Link className="button icon-button action-btn action-view" title="Xem chi tiết" aria-label={`Xem đơn hàng ${row.id}`} to={'/orders?order=' + row.id}><Eye size={16} /></Link>}</div></td>
    </tr>)}</tbody></table>
  </div>
}
