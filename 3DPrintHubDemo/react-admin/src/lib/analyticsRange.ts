import { isoDay, shiftDays } from './format'

export type Granularity = 'day' | 'week' | 'month' | 'quarter' | 'year'
export type SeriesGroup = 'hour' | 'day' | 'week' | 'month' | 'quarter' | 'year'

export interface AnalyticsSelection {
  mode: Granularity
  day: string       // YYYY-MM-DD
  week: string      // YYYY-Www (ISO week)
  month: number     // 1..12
  quarter: number   // 1..4
  year: number
  yearGroup: 'month' | 'quarter'
}

export interface ResolvedRange {
  from: string
  to: string
  prevFrom: string
  prevTo: string
  group: SeriesGroup
  label: string
  chartTitle: string
  columnLabel: string
}

const pad2 = (n: number) => String(n).padStart(2, '0')
const parseIso = (iso: string) => {
  const [y, m, d] = iso.split('-').map(Number)
  return new Date(y, (m || 1) - 1, d || 1, 12)
}
const vnDate = (iso: string) => iso.split('-').reverse().join('/')
const lastDayOfMonth = (year: number, month: number) => new Date(year, month, 0).getDate()

export function isoWeekString(date: Date): string {
  const d = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()))
  const dayNum = d.getUTCDay() || 7
  d.setUTCDate(d.getUTCDate() + 4 - dayNum)
  const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1))
  const weekNo = Math.ceil((((d.getTime() - yearStart.getTime()) / 86400000) + 1) / 7)
  return `${d.getUTCFullYear()}-W${pad2(weekNo)}`
}

function isoWeekMonday(weekStr: string): Date {
  const match = /^(\d{4})-W(\d{2})$/.exec(weekStr)
  const year = match ? Number(match[1]) : new Date().getFullYear()
  const week = match ? Number(match[2]) : 1
  const jan4 = new Date(Date.UTC(year, 0, 4))
  const jan4Day = jan4.getUTCDay() || 7
  const monday = new Date(jan4)
  monday.setUTCDate(jan4.getUTCDate() - jan4Day + 1 + (week - 1) * 7)
  return new Date(monday.getUTCFullYear(), monday.getUTCMonth(), monday.getUTCDate(), 12)
}

export function defaultSelection(now = new Date()): AnalyticsSelection {
  return {
    mode: 'day',
    day: isoDay(now),
    week: isoWeekString(now),
    month: now.getMonth() + 1,
    quarter: Math.floor(now.getMonth() / 3) + 1,
    year: now.getFullYear(),
    yearGroup: 'month',
  }
}

export function stepSelection(sel: AnalyticsSelection, delta: -1 | 1): AnalyticsSelection {
  if (sel.mode === 'day') {
    return { ...sel, day: isoDay(shiftDays(parseIso(sel.day), delta)) }
  }
  if (sel.mode === 'week') {
    return { ...sel, week: isoWeekString(shiftDays(isoWeekMonday(sel.week), delta * 7)) }
  }
  if (sel.mode === 'month') {
    const total = sel.year * 12 + (sel.month - 1) + delta
    return { ...sel, year: Math.floor(total / 12), month: ((total % 12) + 12) % 12 + 1 }
  }
  if (sel.mode === 'quarter') {
    const total = sel.year * 4 + (sel.quarter - 1) + delta
    return { ...sel, year: Math.floor(total / 4), quarter: ((total % 4) + 4) % 4 + 1 }
  }
  return { ...sel, year: sel.year + delta }
}

export function resolveRange(sel: AnalyticsSelection): ResolvedRange {
  if (sel.mode === 'day') {
    const prev = isoDay(shiftDays(parseIso(sel.day), -1))
    return {
      from: sel.day, to: sel.day, prevFrom: prev, prevTo: prev, group: 'hour',
      label: `Ngày ${vnDate(sel.day)}`,
      chartTitle: `Doanh thu theo giờ · ${vnDate(sel.day)}`,
      columnLabel: 'Khung giờ',
    }
  }
  if (sel.mode === 'week') {
    const mon = isoWeekMonday(sel.week)
    const sun = shiftDays(mon, 6)
    const from = isoDay(mon)
    const to = isoDay(sun)
    const [, ww = '01'] = sel.week.split('-W')
    return {
      from, to, prevFrom: isoDay(shiftDays(mon, -7)), prevTo: isoDay(shiftDays(mon, -1)), group: 'day',
      label: `Tuần ${Number(ww)} (${vnDate(from)} – ${vnDate(to)})`,
      chartTitle: `Doanh thu từng ngày · Tuần ${Number(ww)}`,
      columnLabel: 'Ngày',
    }
  }
  if (sel.mode === 'month') {
    const from = `${sel.year}-${pad2(sel.month)}-01`
    const to = `${sel.year}-${pad2(sel.month)}-${pad2(lastDayOfMonth(sel.year, sel.month))}`
    const prevTotal = sel.year * 12 + (sel.month - 1) - 1
    const py = Math.floor(prevTotal / 12)
    const pm = ((prevTotal % 12) + 12) % 12 + 1
    return {
      from, to,
      prevFrom: `${py}-${pad2(pm)}-01`,
      prevTo: `${py}-${pad2(pm)}-${pad2(lastDayOfMonth(py, pm))}`,
      group: 'day',
      label: `Tháng ${pad2(sel.month)}/${sel.year}`,
      chartTitle: `Doanh thu theo ngày · Tháng ${pad2(sel.month)}/${sel.year}`,
      columnLabel: 'Ngày',
    }
  }
  if (sel.mode === 'quarter') {
    const startMonth = (sel.quarter - 1) * 3 + 1
    const endMonth = startMonth + 2
    const from = `${sel.year}-${pad2(startMonth)}-01`
    const to = `${sel.year}-${pad2(endMonth)}-${pad2(lastDayOfMonth(sel.year, endMonth))}`
    const prevTotal = sel.year * 4 + (sel.quarter - 1) - 1
    const py = Math.floor(prevTotal / 4)
    const pq = ((prevTotal % 4) + 4) % 4 + 1
    const psm = (pq - 1) * 3 + 1
    const pem = psm + 2
    return {
      from, to,
      prevFrom: `${py}-${pad2(psm)}-01`,
      prevTo: `${py}-${pad2(pem)}-${pad2(lastDayOfMonth(py, pem))}`,
      group: 'month',
      label: `Quý ${sel.quarter}/${sel.year}`,
      chartTitle: `Doanh thu theo tháng · Quý ${sel.quarter}/${sel.year}`,
      columnLabel: 'Tháng',
    }
  }
  const byQuarter = sel.yearGroup === 'quarter'
  return {
    from: `${sel.year}-01-01`, to: `${sel.year}-12-31`,
    prevFrom: `${sel.year - 1}-01-01`, prevTo: `${sel.year - 1}-12-31`,
    group: byQuarter ? 'quarter' : 'month',
    label: `Năm ${sel.year}`,
    chartTitle: `Doanh thu theo ${byQuarter ? 'quý' : 'tháng'} · Năm ${sel.year}`,
    columnLabel: byQuarter ? 'Quý' : 'Tháng',
  }
}

export function formatSeriesLabel(raw: string, group: SeriesGroup): string {
  const value = String(raw)
  if (group === 'hour') return value
  if (group === 'day' && /^\d{4}-\d{2}-\d{2}$/.test(value)) {
    const [, m, d] = value.split('-')
    return `${d}/${m}`
  }
  if (group === 'month' && /^\d{4}-\d{2}$/.test(value)) {
    const [y, m] = value.split('-')
    return `T${Number(m)}/${y}`
  }
  if (group === 'quarter' && /^\d{4}-Q[1-4]$/.test(value)) {
    const [y, q] = value.split('-')
    return `${q}/${y}`
  }
  if (group === 'week' && /^\d{6}$/.test(value)) {
    return `Tuần ${Number(value.slice(4))}/${value.slice(0, 4)}`
  }
  return value
}
