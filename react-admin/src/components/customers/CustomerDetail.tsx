import { dateLabel, initials, number } from '../../lib/format'
import type { Customer } from '../../types'
import { Badge, Modal } from '../common/ui'

export function CustomerDetail({ customer, orders, close }: { customer: Customer; orders: number; close: () => void }) {
  return <Modal title={customer.name} description={customer.email} onClose={close}>
    <div className="customer-detail">
      <span className="avatar detail-avatar">{initials(customer.name)}</span><Badge status={customer.status} />
      <dl><div><dt>Địa điểm</dt><dd>{customer.location}</dd></div><div><dt>Ngày tham gia</dt><dd>{dateLabel(customer.joinedAt)}</dd></div>
        <div><dt>Đơn đã hoàn tất</dt><dd>{number(orders)}</dd></div></dl>
    </div>
  </Modal>
}
