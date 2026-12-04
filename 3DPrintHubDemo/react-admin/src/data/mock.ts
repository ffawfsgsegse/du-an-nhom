import { isoDay, shiftDays } from '../lib/format'
import type { Category, Customer, Order, OrderStatus, Preferences, Product, Thread } from '../types'

export const categories: Category[] = [
  { id: 'home', name: 'Nhà cửa và trang trí', description: 'Vật dụng hằng ngày và đồ trang trí in 3D.', status: 'active' },
  { id: 'accessories', name: 'Phụ kiện bàn làm việc', description: 'Vật dụng giúp góc làm việc gọn gàng hơn.', status: 'active' },
  { id: 'collectibles', name: 'Đồ sưu tầm', description: 'Mô hình có khớp và tượng nhỏ.', status: 'active' },
  { id: 'electronics', name: 'Phụ kiện công nghệ', description: 'Giá đỡ, ngàm gắn và vỏ bảo vệ.', status: 'active' },
  { id: 'tools', name: 'Dụng cụ và đồ gá', description: 'Đồ gá và linh kiện cho người làm mô hình.', status: 'active' },
  { id: 'seasonal', name: 'Sản phẩm theo mùa', description: 'Sản phẩm in 3D phiên bản giới hạn cho dịp lễ.', status: 'hidden' },
]

const productNames = [
  ['Chậu cây hình học', 'home', 1050000, 108, '/product-1.webp'],
  ['Kẹp dây cáp lắp ghép', 'accessories', 700000, 64, '/product-2.webp'],
  ['Mô hình rồng có khớp', 'collectibles', 1600000, 42, '/product-3.webp'],
  ['Giá đỡ điện thoại chỉnh góc', 'electronics', 850000, 85, '/product-4.webp'],
  ['Giá trưng bày lục giác', 'collectibles', 550000, 24],
  ['Đồ gá kẹp chính xác', 'tools', 875000, 18],
  ['Khay để bàn dạng sóng', 'accessories', 975000, 15],
  ['Móc treo tai nghe gắn tường', 'electronics', 600000, 37],
  ['Bình hoa gợn sóng', 'home', 1400000, 12],
  ['Đế đỡ tay cầm chơi game', 'electronics', 1200000, 23],
  ['Khay giữ mũi vít nam châm', 'tools', 450000, 0],
  ['Chặn sách kiểu tham số', 'home', 1150000, 12],
  ['Bộ mô hình Mặt Trăng', 'collectibles', 2200000, 6],
  ['Hộp đựng linh kiện xếp chồng', 'tools', 875000, 28],
  ['Khung trưng bày thẻ', 'accessories', 725000, 0],
  ['Bộ đồ trang trí dịp lễ', 'seasonal', 600000, 16],
  ['Đế để bút và bút cảm ứng', 'accessories', 800000, 45],
  ['Kẹp dẫn dây màn hình', 'electronics', 475000, 38],
] as const
const now = new Date()
const ago = (days: number) => isoDay(shiftDays(now, -days))

export const products: Product[] = productNames.map(([name, categoryId, price, stock, image], i) => ({
  id: `P-${i + 1}`, sku: `3DP-${String(i + 101).padStart(4, '0')}`, name, categoryId, price, stock,
  image, status: i === 15 ? 'archived' : i === 14 ? 'draft' : 'active', createdAt: ago(i * 18 + 2),
}))

const names = ['Olivia Martin', 'Liam Chen', 'Amelia Rodriguez', 'Noah Wilson', 'Sophia Patel', 'Ethan Park',
  'Isabella Thompson', 'Lucas Nguyen', 'Mia Davis', 'Leo Garcia', 'Ava Anderson', 'Oliver Smith',
  'Yuna Kim', 'Jack Taylor', 'Grace Brown', 'Sofia Rossi', 'Aaron Walker', 'Nora Weber',
  'Elijah Wright', 'Chloe Bernard', 'Kai Yamamoto', 'Maya Robinson', 'Lily Evans', 'Zoe Santos',
  'Theo Bui', 'Ella Scott', 'Hannah Lee', 'Daniel Reed', 'Eva Morales', 'Samira Khan',
  'Sienna Clark', 'Owen Hall', 'Luna Baker', 'Milo Adams', 'Aria Kim', 'Anton Silva',
  'Maeve Green', 'Luca Moretti', 'Jules Tran', 'Nina Flores', 'Elena Martin', 'Ada Murray']
const locations = ['New York, Hoa Kỳ', 'San Francisco, Hoa Kỳ', 'Luân Đôn, Vương quốc Anh', 'Toronto, Canada', 'Paris, Pháp', 'Singapore']
export const customers: Customer[] = names.map((name, index) => ({
  id: `C-${index + 1}`, name, email: name.toLowerCase().replace(' ', '.') + '@example.com',
  location: locations[index % locations.length],
  joinedAt: ago(index < 11 ? 730 + (11 - index) * 17 : Math.round(680 * ((names.length - 1 - index) / (names.length - 12)) ** 2.45)),
  status: index % 8 === 6 ? 'inactive' : 'active',
}))

export const demoTraffic = (day: string) => {
  const date = Number(day.replaceAll('-', ''))
  return 13 + (date * 11 % 41)
}

const starterStatuses: OrderStatus[] = ['completed', 'processing', 'shipped', 'completed', 'cancelled']
const historicalStatuses: OrderStatus[] = ['completed', 'completed', 'completed', 'completed', 'completed', 'shipped', 'completed', 'cancelled', 'completed', 'processing']
function orderFor(day: number, index: number, status: OrderStatus, pinned = false): Omit<Order, 'id'> {
  const date = ago(day)
  const eligible = customers.filter(customer => customer.joinedAt <= date)
  const customer = eligible[pinned ? index : (day * 7 + index * 11) % eligible.length]
  const product = products[pinned ? index : (day % 11 < 7 ? (day + index) % 4 : (day * 3 + index * 4) % 14)]
  const quantity = pinned ? [2, 3, 1, 4, 2][index] : 1 + (day * 7 + index * 3) % 6
  return {
    customerId: customer.id, customerName: customer.name, date, status,
    items: [{ productId: product.id, categoryId: product.categoryId, name: product.name, price: product.price, quantity }],
    total: product.price * quantity,
  }
}

export const orders: Order[] = [
  ...starterStatuses.map((status, i) => orderFor(Math.floor(i / 2), i, status, true)),
  ...Array.from({ length: 720 }, (_, day) => {
    const daysBack = day + 3
    const count = daysBack < 33
      ? [8, 3, 5, 1, 7, 6, 5, 2, 4, 8][Math.floor((32 - daysBack) / 3) % 10]
      : 1 + (daysBack * 5 + Math.floor(daysBack / 26)) % 3
    return Array.from({ length: count }, (_, i) => orderFor(daysBack, i, historicalStatuses[(daysBack * 3 + i) % historicalStatuses.length]))
  }).flat(),
].map((order, index) => ({ ...order, id: `ORD-${String(3048 - index).padStart(4, '0')}` }))

export const threads: Thread[] = [
  { id: 'T-1', contact: 'Olivia Martin', subject: 'Đặt chậu cây theo màu riêng', unread: true, messages: [
    { id: 'M-1', from: 'Olivia Martin', body: 'Chào bạn! Mình đã nhận chậu cây và rất thích bề mặt của chậu. Mình có thể đặt thêm một chiếc màu xanh xô thơm được không?', time: ago(0) + 'T09:21:00', isReply: false },
  ] },
  { id: 'T-2', contact: 'Liam Chen', subject: 'Hỏi về đơn hàng', unread: true, messages: [
    { id: 'M-2', from: 'Liam Chen', body: 'Chào bạn, bạn có thể xác nhận ngày dự kiến gửi kẹp dây cáp của mình không?', time: ago(1) + 'T14:05:00', isReply: false },
  ] },
  { id: 'T-3', contact: 'Sophia Patel', subject: 'Hỏi về đơn đặt số lượng lớn', unread: false, messages: [
    { id: 'M-3', from: 'Sophia Patel', body: 'Mình muốn đặt 25 giá đỡ điện thoại cho một sự kiện chế tạo sắp tới. Cửa hàng có nhận đơn này không?', time: ago(2) + 'T11:00:00', isReply: false },
    { id: 'M-4', from: 'Alex Morgan', body: 'Được ạ. Bạn cho bên mình biết ngày tổ chức sự kiện và màu bạn muốn để bên mình lên lịch in nhé.', time: ago(2) + 'T12:30:00', isReply: true },
  ] },
]

export const preferences: Preferences = {
  profile: { name: 'Alex Morgan', email: 'alex@example.com' },
  general: { workspace: '3DPrintHub', supportEmail: 'support@3dprinthub.example', timezone: 'Asia/Ho_Chi_Minh' },
  notifications: { orderAlerts: true, messageAlerts: true },
  security: { twoFactor: false, passwordUpdatedAt: null },
  theme: 'light',
}

