import { Boxes, ChartNoAxesCombined, LayoutDashboard, MessageSquare, Package, Settings, ShoppingBag, Store, Wallet, CreditCard, UsersRound } from 'lucide-react'

export const navigation = [
  { title: 'Tổng quan', path: '/dashboard', icon: LayoutDashboard, group: 'Không gian làm việc' },
  { title: 'Phân tích', path: '/analytics', icon: ChartNoAxesCombined, group: 'Không gian làm việc' },
  { title: 'Sản phẩm', path: '/products', icon: Package, group: 'Quản lý' },
  { title: 'Danh mục', path: '/categories', icon: Boxes, group: 'Quản lý' },
  { title: 'Đơn hàng', path: '/orders', icon: ShoppingBag, group: 'Quản lý' },
  { title: 'Khách hàng', path: '/customers', icon: UsersRound, group: 'Quản lý' },
  { title: 'Tin nhắn', path: '/messages', icon: MessageSquare, group: 'Hỗ trợ' },
  { title: 'Cài đặt', path: '/settings', icon: Settings, group: 'Hỗ trợ' },
] as const

export const liveNavigation = [
  ...navigation.filter(item => item.path !== '/messages' && item.path !== '/settings' && item.path !== '/customers'),
  { title:'Tài khoản', path:'/customers', icon:UsersRound, group:'Quản lý' },
  { title:'Gian hàng', path:'/vendors', icon:Store, group:'Quản lý' },
  { title:'Chi trả gian hàng', path:'/payouts', icon:Wallet, group:'Tài chính' },
  { title:'Rút ví khách hàng', path:'/wallet-withdrawals', icon:CreditCard, group:'Tài chính' },
  { title:'Cài đặt', path:'/settings', icon:Settings, group:'Hỗ trợ' },
]
