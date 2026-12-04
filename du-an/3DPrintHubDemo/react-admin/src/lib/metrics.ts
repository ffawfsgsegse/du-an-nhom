import { customers, demoTraffic } from '../data/mock'
import { formatSeriesLabel } from './analyticsRange'
import type { ResolvedRange } from './analyticsRange'
import { dateLabel, isoDay, shiftDays } from './format'
import { statusLabels } from './status'
import type { Category, Order, Period, Product } from '../types'

export const periods: Record<Period, { label: string; days: number; step: number }> = {
  '7d': { label: '7 ngày qua', days: 7, step: 1 },
  '30d': { label: '30 ngày qua', days: 30, step: 3 },
  '3m': { label: '3 tháng qua', days: 90, step: 9 },
  '12m': { label: '12 tháng qua', days: 365, step: 31 },
}
export const orderStatuses = ['completed', 'processing', 'shipped', 'cancelled'] as const
const revenue = (orders: readonly Order[]) => orders.reduce((sum, order) => sum + (order.status === 'completed' ? order.total : 0), 0)
const between = (date: string, start: string, end: string) => date >= start && date <= end
export const percentChange = (current: number, previous: number) => previous > 0 ? (100 * (current - previous)) / previous : null

export function getSummary(orders: Order[], products: Product[], categories: Category[], period: Period, today = new Date()) {
  const { days, step } = periods[period]
  const first = shiftDays(today, 1 - days)
  const start = isoDay(first)
  const end = isoDay(today)
  const prevStart = isoDay(shiftDays(first, -days))
  const prevEnd = isoDay(shiftDays(first, -1))
  const current = orders.filter(order => between(order.date, start, end))
  const previous = orders.filter(order => between(order.date, prevStart, prevEnd))
  const countCustomers = (from: string, to: string) => customers.filter(c => between(c.joinedAt, from, to)).length
  const countProducts = (from: string, to: string) => products.filter(p => between(p.createdAt, from, to)).length
  const visits = Array.from({ length: days }, (_, i) => demoTraffic(isoDay(shiftDays(first, i)))).reduce((sum, n) => sum + n, 0)
  const completed = current.filter(order => order.status === 'completed')
  const percentage = visits ? completed.length / visits * 100 : 0
  const series = Array.from({ length: Math.ceil(days / step) }, (_, i) => {
    const startOffset = i * step
    const endOffset = Math.min(days - 1, startOffset + step - 1)
    const from = isoDay(shiftDays(first, startOffset))
    const to = isoDay(shiftDays(first, endOffset))
    const compareFrom = isoDay(shiftDays(first, startOffset - days))
    const compareTo = isoDay(shiftDays(first, endOffset - days))
    return {
      name: dateLabel(from, { month: '2-digit', day: '2-digit' }),
      revenue: revenue(current.filter(order => between(order.date, from, to))),
      previous: revenue(previous.filter(order => between(order.date, compareFrom, compareTo))),
      customers: countCustomers(from, to),
    }
  })
  const sales = new Map<string, { id: string; name: string; units: number; total: number }>()
  const categorySales = new Map<string, number>()
  for (const order of completed) for (const item of order.items) {
    const entry = sales.get(item.productId) ?? { id: item.productId, name: item.name, units: 0, total: 0 }
    entry.units += item.quantity
    entry.total += item.quantity * item.price
    sales.set(item.productId, entry)
    categorySales.set(item.categoryId, (categorySales.get(item.categoryId) ?? 0) + item.quantity * item.price)
  }
  const byCategory = Array.from(categorySales, ([id, value]) => ({ name: categories.find(c => c.id === id)?.name ?? 'Danh mục cũ', value }))
  const topProducts = [...sales.values()].sort((a, b) => b.total - a.total)
    .map(item => ({ ...item, image: products.find(product => product.id === item.id)?.image }))
  const statusCounts = orderStatuses.map(status => ({ name: statusLabels[status], value: current.filter(order => order.status === status).length }))
  return {
    start, end, series, percentage, topProducts, statusCounts, byCategory, recent: current.slice(0, 5),
    revenue: revenue(current), previousRevenue: revenue(previous),
    orderCount: current.length, previousOrders: previous.length,
    customers: countCustomers(start, end), previousCustomers: countCustomers(prevStart, prevEnd),
    products: products.length, addedProducts: countProducts(start, end),
  }
}

export function getTodayDemoSales(orders: readonly Order[], now = new Date()) {
  const today = isoDay(now)
  const todays = orders.filter(o => o.date === today)
  const completed = todays.filter(o => o.status === 'completed')
  const active = todays.filter(o => o.status !== 'cancelled')
  const pending = todays.filter(o => o.status === 'processing' || o.status === 'shipped')
  return {
    date: today,
    revenue: completed.reduce((sum, o) => sum + o.total, 0),
    completed_orders: completed.length,
    units_sold: completed.reduce((sum, o) => sum + o.items.reduce((s, i) => s + i.quantity, 0), 0),
    new_orders: active.length,
    pending_revenue: pending.reduce((sum, o) => sum + o.total, 0),
    updated_at: now.toLocaleTimeString('vi-VN', { hour12: false }),
  }
}

export function getAnalyticsRangeSummary(
  orders: readonly Order[],
  products: readonly Product[],
  categories: readonly Category[],
  range: ResolvedRange,
) {
  const current = orders.filter(o => between(o.date, range.from, range.to))
  const previous = orders.filter(o => between(o.date, range.prevFrom, range.prevTo))
  const completed = current.filter(o => o.status === 'completed')

  // Xây dãy mốc chi tiết theo kỳ đã chọn (đơn demo lưu ngày nên chế độ ngày gom theo 1 mốc ngày).
  const bucketKey = (iso: string) => {
    if (range.group === 'month') return iso.slice(0, 7)
    if (range.group === 'quarter') {
      const m = Number(iso.slice(5, 7))
      return `${iso.slice(0, 4)}-Q${Math.floor((m - 1) / 3) + 1}`
    }
    return iso
  }
  const buckets = new Map<string, { orders: number; revenue: number; customers: number }>()
  for (const order of completed) {
    const key = bucketKey(order.date)
    const entry = buckets.get(key) ?? { orders: 0, revenue: 0, customers: 0 }
    entry.orders += 1
    entry.revenue += order.total
    buckets.set(key, entry)
  }
  for (const c of customers) {
    if (!between(c.joinedAt, range.from, range.to)) continue
    const key = bucketKey(c.joinedAt)
    const entry = buckets.get(key) ?? { orders: 0, revenue: 0, customers: 0 }
    entry.customers += 1
    buckets.set(key, entry)
  }
  const orderedKeys = [...buckets.keys()].sort()
  const displayGroup = range.group === 'hour' ? 'day' : range.group
  const breakdown = orderedKeys.map(key => {
    const b = buckets.get(key)!
    return { label: formatSeriesLabel(key, displayGroup), orders: b.orders, revenue: b.revenue, customers: b.customers }
  })
  const series = breakdown.map(b => ({ name: b.label, revenue: b.revenue, previous: 0, customers: b.customers }))

  const sales = new Map<string, { id: string; name: string; units: number; total: number }>()
  const categorySales = new Map<string, number>()
  let unitsSold = 0
  for (const order of completed) for (const item of order.items) {
    unitsSold += item.quantity
    const entry = sales.get(item.productId) ?? { id: item.productId, name: item.name, units: 0, total: 0 }
    entry.units += item.quantity
    entry.total += item.quantity * item.price
    sales.set(item.productId, entry)
    categorySales.set(item.categoryId, (categorySales.get(item.categoryId) ?? 0) + item.quantity * item.price)
  }
  const byCategory = Array.from(categorySales, ([id, value]) => ({ name: categories.find(c => c.id === id)?.name ?? 'Danh mục cũ', value }))
  const topProducts = [...sales.values()].sort((a, b) => b.total - a.total)
    .map(item => ({ ...item, image: products.find(p => p.id === item.id)?.image }))
  const statusCounts = orderStatuses.map(status => ({ name: statusLabels[status], value: current.filter(o => o.status === status).length }))
  const currentCustomers = customers.filter(c => between(c.joinedAt, range.from, range.to)).length
  const prevCustomers = customers.filter(c => between(c.joinedAt, range.prevFrom, range.prevTo)).length
  return {
    revenue: revenue(current),
    previousRevenue: revenue(previous),
    completedCount: completed.length,
    orderCount: current.length,
    previousOrders: previous.length,
    unitsSold,
    customers: currentCustomers,
    previousCustomers: prevCustomers,
    series,
    breakdown,
    byCategory,
    topProducts,
    statusCounts,
  }
}
