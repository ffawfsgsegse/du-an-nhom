export const locale = 'vi-VN'
const currencyCode = 'VND'
const decimal = new Intl.NumberFormat(locale)
const currency = new Intl.NumberFormat(locale, { style: 'currency', currency: currencyCode, currencyDisplay: 'narrowSymbol' })
const compactCurrency = new Intl.NumberFormat(locale, {
  style: 'currency', currency: currencyCode, currencyDisplay: 'narrowSymbol',
  notation: 'compact', maximumFractionDigits: 1,
})

const safeNumber = (value: unknown) => {
  const n = Number(value)
  return Number.isFinite(n) ? n : 0
}

export const number = (value: number) => decimal.format(safeNumber(value))
export const money = (value: number) => currency.format(safeNumber(value))
export const compactMoney = (value: number) => compactCurrency.format(safeNumber(value))
export const percent = (value: number, digits: number) => new Intl.NumberFormat(locale, {
  style: 'percent', minimumFractionDigits: digits, maximumFractionDigits: digits,
}).format(value / 100)
export const initials = (name: string) => name.trim().split(/\s+/).slice(0, 2).map(word => word[0]).join('').toUpperCase()
export const dateLabel = (value: string, options?: Intl.DateTimeFormatOptions) =>
  new Intl.DateTimeFormat(locale, options ?? { month: '2-digit', day: '2-digit', year: 'numeric' }).format(new Date(value.length === 10 ? value + 'T12:00:00' : value))
export const isoDay = (date = new Date()) =>
  [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-')
export function shiftDays(date: Date, days: number) {
  const result = new Date(date)
  result.setDate(result.getDate() + days)
  return result
}
const forSearch = (value: string) => value.toLocaleLowerCase(locale).normalize('NFD').replace(/\p{M}/gu, '').replaceAll('đ', 'd')
export const matchText = (value: string, query: string) => forSearch(value).includes(forSearch(query.trim()))
