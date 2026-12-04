import { useState } from 'react'
import { dateLabel, money, number } from '../../lib/format'
import { statusLabels } from '../../lib/status'
import { orderStatuses } from '../../lib/metrics'
import { useAdmin, useToasts } from '../../store/useAdmin'
import type { Order, OrderStatus } from '../../types'
import { Badge, Button, Modal, Select } from '../common/ui'

export function OrderDetail({ order, close }: { order: Order; close: () => void }) {
  const [status, setStatus] = useState<OrderStatus>(order.status)
  const update = useAdmin(s => s.setOrderStatus)
  const show = useToasts(s => s.show)
  return <Modal title={`Đơn hàng #${order.id}`} description={`Đặt ngày ${dateLabel(order.date)}`} onClose={close}>
    <div className="detail-summary"><div><span>Khách hàng</span><strong>{order.customerName}</strong></div><div><span>Trạng thái</span><Badge status={order.status} /></div></div>
    <div className="order-items">{order.items.map((item, i) => <div key={item.productId + i}>
      <div><strong>{item.name}</strong><small>{number(item.quantity)} × {money(item.price)}</small></div><strong>{money(item.quantity * item.price)}</strong>
    </div>)}</div>
    <div className="order-total"><span>Tổng tiền đơn hàng</span><strong>{money(order.total)}</strong></div>
    <div className="modal-actions">
      <Select label="Cập nhật trạng thái đơn hàng" value={status} onChange={value => setStatus(value as OrderStatus)}>
        {orderStatuses.map(value => <option value={value} key={value}>{statusLabels[value]}</option>)}
      </Select>
      <Button className="button-primary" disabled={status === order.status} onClick={() => { update(order.id, status); show('Đã cập nhật trạng thái đơn hàng.'); close() }}>Lưu trạng thái</Button>
    </div>
  </Modal>
}
