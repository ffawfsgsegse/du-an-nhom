import type { Category, CustomerStatus, OrderStatus, ProductStatus } from '../types'

export const statusLabels: Record<OrderStatus | ProductStatus | CustomerStatus | Category['status'], string> = {
  active: 'Đang hoạt động',
  draft: 'Bản nháp',
  archived: 'Đã lưu trữ',
  hidden: 'Đang ẩn',
  inactive: 'Ngừng hoạt động',
  completed: 'Hoàn tất',
  processing: 'Đang xử lý',
  shipped: 'Đã gửi hàng',
  cancelled: 'Đã hủy',
}
