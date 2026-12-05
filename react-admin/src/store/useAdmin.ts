import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import * as mock from '../data/mock'
import { migrateVietnamese } from '../data/migrateVietnamese'
import { isoDay } from '../lib/format'
import { phpHost } from '../lib/phpHost'
import type { Category, CategoryInput, Order, OrderStatus, Preferences, Product, ProductInput, Thread } from '../types'

interface AdminState {
  products: Product[]
  categories: Category[]
  orders: Order[]
  threads: Thread[]
  preferences: Preferences
  collapsed: boolean
  toggleSidebar: () => void
  saveProduct: (input: ProductInput, id?: string) => string | undefined
  removeProduct: (id: string) => void
  saveCategory: (input: CategoryInput, id?: string) => string | undefined
  removeCategory: (id: string) => string | undefined
  setOrderStatus: (id: string, status: OrderStatus) => void
  setThreadUnread: (id: string, unread: boolean) => void
  reply: (id: string, body: string) => void
  updatePreferences: (value: Partial<Preferences>) => void
}

type SavedState = Pick<AdminState, 'products' | 'categories' | 'orders' | 'threads' | 'preferences' | 'collapsed'>

export const useAdmin = create<AdminState>()(persist((set, get) => ({
  products: mock.products,
  categories: mock.categories,
  orders: mock.orders,
  threads: mock.threads,
  preferences: mock.preferences,
  collapsed: false,
  toggleSidebar: () => set(state => ({ collapsed: !state.collapsed })),
  saveProduct: (input, id) => {
    const { products, categories } = get()
    if (!categories.some(category => category.id === input.categoryId)) return 'Vui lòng chọn một danh mục có sẵn.'
    if (products.some(p => p.id !== id && p.sku.toUpperCase() === input.sku.toUpperCase())) return 'Mã SKU này đã được sử dụng.'
    if (id) set({ products: products.map(p => p.id === id ? { ...p, ...input } : p) })
    else set({ products: [{ ...input, id: crypto.randomUUID(), createdAt: isoDay() }, ...products] })
  },
  removeProduct: id => set(state => ({ products: state.products.filter(product => product.id !== id) })),
  saveCategory: (input, id) => {
    const { categories } = get()
    if (categories.some(c => c.id !== id && c.name.toLowerCase() === input.name.toLowerCase())) return 'Tên danh mục này đã tồn tại.'
    if (id) set({ categories: categories.map(c => c.id === id ? { ...c, ...input } : c) })
    else set({ categories: [{ ...input, id: crypto.randomUUID() }, ...categories] })
  },
  removeCategory: id => {
    if (get().products.some(p => p.categoryId === id)) return 'Hãy chuyển hoặc xóa sản phẩm trong danh mục này trước.'
    set(state => ({ categories: state.categories.filter(category => category.id !== id) }))
  },
  setOrderStatus: (id, status) => set(state => ({ orders: state.orders.map(order => order.id === id ? { ...order, status } : order) })),
  setThreadUnread: (id, unread) => set(state => ({ threads: state.threads.map(thread => thread.id === id ? { ...thread, unread } : thread) })),
  reply: (id, body) => set(state => ({
    threads: state.threads.map(thread => thread.id === id ? {
      ...thread, unread: false, messages: [...thread.messages, {
        id: crypto.randomUUID(), from: state.preferences.profile.name, body: body.trim(), time: new Date().toISOString(), isReply: true,
      }],
    } : thread),
  })),
  updatePreferences: value => set(state => ({ preferences: { ...state.preferences, ...value } })),
}), {
  name: phpHost ? '3dprinthub-admin-v1:' + phpHost.storageScope : '3dprinthub-admin-v1',
  version: 2,
  migrate: (stored, previousVersion): SavedState => {
    const previous = stored as Partial<SavedState> | null
    const usdToVnd = (amount: number) => Math.round(amount * 25000)
    // Convert persisted demo USD amounts only when migrating pre-v2 browser storage.
    const products = previous?.products
      ? (previousVersion < 2 ? previous.products.map(p => ({ ...p, price: usdToVnd(p.price) })) : previous.products)
      : mock.products
    const orders = previous?.orders
      ? (previousVersion < 2 ? previous.orders.map(order => {
          const items = order.items.map(item => ({ ...item, price: usdToVnd(item.price) }))
          return { ...order, items, total: items.reduce((sum, item) => sum + item.price * item.quantity, 0) }
        }) : previous.orders)
      : mock.orders
    const data = {
      products,
      categories: previous?.categories ?? mock.categories,
      orders,
      threads: previous?.threads ?? mock.threads,
    }
    return {
      ...(previousVersion === 0 ? migrateVietnamese(data) : data),
      preferences: previous?.preferences ?? mock.preferences,
      collapsed: previous?.collapsed ?? false,
    }
  },
  partialize: ({ products, categories, orders, threads, preferences, collapsed }) =>
    ({ products, categories, orders, threads, preferences, collapsed }),
}))

interface Toast { id: string; text: string; kind: 'success' | 'error' }
interface ToastState { items: Toast[]; show: (text: string, kind?: Toast['kind']) => void; dismiss: (id: string) => void }
export const useToasts = create<ToastState>((set, get) => ({
  items: [],
  show: (text, kind = 'success') => {
    const id = crypto.randomUUID()
    set(state => ({ items: [...state.items, { id, text, kind }] }))
    window.setTimeout(() => get().dismiss(id), 4400)
  },
  dismiss: id => set(state => ({ items: state.items.filter(item => item.id !== id) })),
}))
