import { dateLabel, initials, money, number } from '../../lib/format'
import type { Customer } from '../../types'
import { Badge, Modal } from '../common/ui'

export function CustomerDetail({ customer, total, orders, close }: { customer: Customer; total: number; orders: number; close: () => void }) {
  return <Modal title={customer.name} description={customer.email} onClose={close}>
    <div className="customer-detail">
      <span className="avatar detail-avatar">{initials(customer.name)}</span><Badge status={customer.status} />
      <dl><div><dt>Địa điểm</dt><dd>{customer.location}</dd></div><div><dt>Ngày tham gia</dt><dd>{dateLabel(customer.joinedAt)}</dd></div>
        <div><dt>Đơn đã hoàn tất</dt><dd>{number(orders)}</dd></div><div><dt>Tổng chi tiêu</dt><dd>{money(total)}</dd></div></dl>
    </div>
  </Modal>
}
