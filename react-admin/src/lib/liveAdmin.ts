import axios from 'axios'
import { api } from './api'
import { phpHost } from './phpHost'

export type Cell = string | number | boolean | null
export type DataRow = Record<string, Cell>
export type ListResponse = { rows: DataRow[]; total: number | null; pages: number; page: number; per_page: number }
export type ListOptions = { categories: DataRow[]; vendors: DataRow[]; materials: DataRow[]; eligible: DataRow[] }

const unit = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' })
export const dong = (value: Cell | undefined) => {
  const amount = Number(value ?? 0)
  return unit.format(Number.isFinite(amount) ? amount : 0)
}
export function liveDate(value: Cell | undefined) {
  const text = String(value ?? '')
  return /^\d{4}-\d{2}-\d{2}/.test(text) ? text.slice(0, 10).split('-').reverse().join('/') : '—'
}

export function liveUrl(params: Record<string, string> = {}) {
  if (!phpHost) throw new Error('Không có kết nối quản trị.')
  const url = new URL(phpHost.apiUrl, location.href)
  for (const [key, value] of Object.entries(params)) if (value) url.searchParams.set(key, value)
  return url.href
}

export async function liveRead<T>(url: string, signal: AbortSignal) {
  return (await api.get<T>(url, { signal })).data
}

export async function liveWrite(action: string, form: FormData = new FormData()) {
  if (!phpHost) throw new Error('Không có kết nối quản trị.')
  form.set('csrf', phpHost.logout.csrf)
  form.set('action', action)
  const response = await api.post<{ message: string }>(liveUrl(), form)
  return response.data.message
}

export function liveError(error: unknown) {
  if (axios.isAxiosError<{ error?: string }>(error)) return error.response?.data?.error ?? 'Không thể kết nối hệ thống. Hãy thử lại.'
  return error instanceof Error ? error.message : 'Không thể xử lý yêu cầu.'
}
