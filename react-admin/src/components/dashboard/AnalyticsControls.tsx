import { ChevronLeft, ChevronRight, RefreshCw } from 'lucide-react'
import { money, number } from '../../lib/format'
import { defaultSelection, stepSelection } from '../../lib/analyticsRange'
import type { AnalyticsSelection, Granularity } from '../../lib/analyticsRange'
import { Button } from '../common/ui'

export interface TodaySales {
  date: string
  revenue: number
  completed_orders: number
  units_sold: number
  new_orders: number
  pending_revenue: number
  updated_at: string
}

const modes: [Granularity, string][] = [
  ['day', 'Ngày'],
  ['week', 'Tuần'],
  ['month', 'Tháng'],
  ['quarter', 'Quý'],
  ['year', 'Năm'],
]

export function TodaySalesBar({
  today,
  live,
  refreshing,
  onToggleLive,
  onRefresh,
  modeNote,
}: {
  today: TodaySales
  live: boolean
  refreshing?: boolean
  onToggleLive: () => void
  onRefresh: () => void
  modeNote?: string
}) {
  const vnDate = today.date.split('-').reverse().join('/')
  return <section className="surface today-banner" aria-label="Doanh số bán hàng hôm nay theo thời gian thực">
    <div className="today-head">
      <div className="today-title">
        <span className={`live-pill${live ? '' : ' is-paused'}`}><i aria-hidden="true" />{live ? 'Trực tiếp' : 'Tạm dừng'}</span>
        <h2>Hôm nay · {vnDate}</h2>
        {modeNote && <small>{modeNote}</small>}
      </div>
      <div className="today-actions">
        <span className="today-updated" aria-live="polite">Cập nhật lúc {today.updated_at}</span>
        <Button className={live ? 'button-primary' : ''} aria-pressed={live} onClick={onToggleLive}>
          {live ? 'Tự động 10s: Bật' : 'Tự động 10s: Tắt'}
        </Button>
        <Button onClick={onRefresh} disabled={refreshing} aria-label="Làm mới dữ liệu ngay">
          <RefreshCw size={15} className={refreshing ? 'spin-icon' : ''} /> Làm mới
        </Button>
      </div>
    </div>
    <div className="today-grid">
      <div><span>Doanh thu hoàn tất</span><strong>{money(today.revenue)}</strong></div>
      <div><span>Đơn hoàn tất</span><strong>{number(today.completed_orders)} đơn</strong></div>
      <div><span>Sản phẩm đã bán</span><strong>{number(today.units_sold)} sản phẩm</strong></div>
      <div>
        <span>Đơn mới hôm nay</span>
        <strong>{number(today.new_orders)} đơn</strong>
        {today.pending_revenue > 0 && <small>Đang xử lý: {money(today.pending_revenue)}</small>}
      </div>
    </div>
  </section>
}

export function AnalyticsToolbar({
  value,
  onChange,
  rangeLabel,
}: {
  value: AnalyticsSelection
  onChange: (next: AnalyticsSelection) => void
  rangeLabel: string
}) {
  const currentYear = new Date().getFullYear()
  const years = Array.from({ length: 6 }, (_, i) => currentYear - 4 + i).reverse()
  return <section className="surface analytics-bar" aria-label="Bộ lọc thời gian phân tích">
    <div className="segmented" role="group" aria-label="Chọn đơn vị thời gian">
      {modes.map(([key, label]) => (
        <Button key={key} aria-pressed={value.mode === key} onClick={() => onChange({ ...value, mode: key })}>{label}</Button>
      ))}
    </div>
    <div className="analytics-controls">
      <Button className="icon-button" aria-label="Kỳ trước" onClick={() => onChange(stepSelection(value, -1))}><ChevronLeft size={16} /></Button>
      {value.mode === 'day' && (
        <input className="control" type="date" aria-label="Chọn ngày" value={value.day}
          onChange={e => e.target.value && onChange({ ...value, day: e.target.value })} />
      )}
      {value.mode === 'week' && (
        <input className="control" type="week" aria-label="Chọn tuần" value={value.week}
          onChange={e => e.target.value && onChange({ ...value, week: e.target.value })} />
      )}
      {value.mode === 'month' && <>
        <select className="control" aria-label="Chọn tháng" value={value.month}
          onChange={e => onChange({ ...value, month: Number(e.target.value) })}>
          {Array.from({ length: 12 }, (_, i) => <option key={i + 1} value={i + 1}>Tháng {i + 1}</option>)}
        </select>
        <select className="control" aria-label="Chọn năm" value={value.year}
          onChange={e => onChange({ ...value, year: Number(e.target.value) })}>
          {years.map(y => <option key={y} value={y}>Năm {y}</option>)}
        </select>
      </>}
      {value.mode === 'quarter' && <>
        <select className="control" aria-label="Chọn quý" value={value.quarter}
          onChange={e => onChange({ ...value, quarter: Number(e.target.value) })}>
          {[1, 2, 3, 4].map(q => <option key={q} value={q}>Quý {q}</option>)}
        </select>
        <select className="control" aria-label="Chọn năm" value={value.year}
          onChange={e => onChange({ ...value, year: Number(e.target.value) })}>
          {years.map(y => <option key={y} value={y}>Năm {y}</option>)}
        </select>
      </>}
      {value.mode === 'year' && <>
        <select className="control" aria-label="Chọn năm" value={value.year}
          onChange={e => onChange({ ...value, year: Number(e.target.value) })}>
          {years.map(y => <option key={y} value={y}>Năm {y}</option>)}
        </select>
        <select className="control" aria-label="Nhóm biểu đồ năm" value={value.yearGroup}
          onChange={e => onChange({ ...value, yearGroup: e.target.value as 'month' | 'quarter' })}>
          <option value="month">Chi tiết theo tháng</option>
          <option value="quarter">Chi tiết theo quý</option>
        </select>
      </>}
      <Button className="icon-button" aria-label="Kỳ sau" onClick={() => onChange(stepSelection(value, 1))}><ChevronRight size={16} /></Button>
      <Button onClick={() => onChange({ ...defaultSelection(), mode: value.mode, yearGroup: value.yearGroup })}>Hôm nay</Button>
    </div>
    <span className="analytics-range-label">Đang xem: <strong>{rangeLabel}</strong></span>
  </section>
}

export function SeriesBreakdownTable({
  title,
  columnLabel,
  rows,
}: {
  title: string
  columnLabel: string
  rows: { label: string; orders: number; revenue: number }[]
}) {
  if (!rows.length) return null
  const totalOrders = rows.reduce((sum, r) => sum + r.orders, 0)
  const totalRevenue = rows.reduce((sum, r) => sum + r.revenue, 0)
  return <section className="surface">
    <div className="panel-heading"><div><h2>{title}</h2><p>Chi tiết từng mốc trong kỳ đã chọn</p></div></div>
    <div className="table-scroll" role="region" aria-label={title} tabIndex={0}>
      <table className="data-table series-table">
        <thead><tr><th>{columnLabel}</th><th className="numeric">Đơn hoàn tất</th><th className="numeric">Doanh thu (VND)</th></tr></thead>
        <tbody>
          {rows.map(row => <tr key={row.label}>
            <td className="primary-text">{row.label}</td>
            <td className="numeric">{number(row.orders)}</td>
            <td className="numeric primary-text">{money(row.revenue)}</td>
          </tr>)}
        </tbody>
        <tfoot><tr><th>Tổng cộng</th><th className="numeric">{number(totalOrders)}</th><th className="numeric">{money(totalRevenue)}</th></tr></tfoot>
      </table>
    </div>
  </section>
}
