export type Theme = 'light' | 'dark' | 'system'
export type Period = '7d' | '30d' | '3m' | '12m'
export type ProductStatus = 'active' | 'draft' | 'archived'
export type OrderStatus = 'completed' | 'processing' | 'shipped' | 'cancelled'
export type CustomerStatus = 'active' | 'inactive'

export interface Category {
  id: string
  name: string
  description: string
  status: 'active' | 'hidden'
}

export interface Product {
  id: string
  name: string
  sku: string
  categoryId: string
  price: number
  stock: number
  status: ProductStatus
  image?: string
  createdAt: string
}

export interface Customer {
  id: string
  name: string
  email: string
  location: string
  joinedAt: string
  status: CustomerStatus
}

export interface OrderItem {
  productId: string
  categoryId: string
  name: string
  price: number
  quantity: number
}

export interface Order {
  id: string
  customerId: string
  customerName: string
  date: string
  status: OrderStatus
  items: OrderItem[]
  total: number
}

export interface Message {
  id: string
  from: string
  body: string
  time: string
  isReply: boolean
}

export interface Thread {
  id: string
  contact: string
  subject: string
  unread: boolean
  messages: Message[]
}

export interface Preferences {
  profile: { name: string; email: string }
  general: { workspace: string; supportEmail: string; timezone: string }
  notifications: { orderAlerts: boolean; messageAlerts: boolean }
  security: { twoFactor: boolean; passwordUpdatedAt: string | null }
  theme: Theme
}

export type ProductInput = Omit<Product, 'id' | 'createdAt'>
export type CategoryInput = Omit<Category, 'id'>
