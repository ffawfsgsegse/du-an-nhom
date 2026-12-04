import { ArrowDownRight, ArrowUpRight, CalendarDays, ChevronDown, Minus } from 'lucide-react'
import type { LucideIcon } from 'lucide-react'
import { Link } from 'react-router-dom'
import { money, number, percent } from '../../lib/format'
import { periods } from '../../lib/metrics'
import type { Period } from '../../types'
import { Empty } from '../common/ui'
import { ProductThumb } from '../products/ProductThumb'

export function PeriodPicker({ value, onChange }: { value: Period; onChange: (period: Period) => void }) {
  return <label className="period-picker"><CalendarDays size={17} />
    <select aria-label="Khoảng thời gian" value={value} onChange={e => onChange(e.target.value as Period)}>
      {Object.entries(periods).map(([key, option]) => <option key={key} value={key}>{option.label}</option>)}
    </select><ChevronDown size={15} />
  </label>
}
export function StatCard({ label, value, details, icon: Icon, variant, trend }: {
  label: string; value: string; details: string; icon: LucideIcon; variant: string; trend?: number | null
}) {
  const TrendIcon = trend === 0 ? Minus : trend !== undefined && trend !== null && trend < 0 ? ArrowDownRight : ArrowUpRight
  return <article className="surface stat-card">
    <div className="stat-top"><span className={`stat-icon stat-${variant}`}><Icon size={19} strokeWidth={1.9} /></span>
      {trend !== undefined && trend !== null && <span className={`trend ${trend < 0 ? 'trend-down' : trend === 0 ? 'trend-flat' : ''}`}><TrendIcon size={13} />{percent(Math.abs(trend), 1)}</span>}
    </div>
    <h2>{label}</h2><strong>{value}</strong><p>{details}</p>
  </article>
}
export function TopProducts({ rows, includeLink = true }: {
  rows: { id: string; name: string; image?: string; units: number; total: number }[]; includeLink?: boolean
}) {
  return <section className="surface top-products" aria-labelledby="top-products-title">
    <div className="panel-heading"><div><h2 id="top-products-title">Sản phẩm bán chạy</h2><p>Theo doanh thu từ đơn hoàn tất</p></div></div>
    {rows.length ? <ol>{rows.map(row => <li key={row.id}>
      <ProductThumb image={row.image} size={39} />
      <div><strong>{row.name}</strong><small>Đã bán {number(row.units)}</small></div><b>{money(row.total)}</b>
    </li>)}</ol> : <Empty title="Chưa có doanh số sản phẩm" text="Đơn bán hoàn tất sẽ được thống kê tại đây." />}
    {includeLink && <div className="top-products-footer"><Link className="text-link" to="/products">Xem tất cả sản phẩm <ArrowUpRight size={14} /></Link></div>}
  </section>
}
