import { useEffect, useRef, useState } from 'react'
import type { ReactNode } from 'react'
import { Area, AreaChart, CartesianGrid, Cell, Pie, PieChart, Tooltip, XAxis, YAxis } from 'recharts'
import { compactMoney, money, number } from '../../lib/format'
import { Empty } from '../common/ui'

const colors = ['#6c55e8', '#9f8df0', '#409f91', '#edab6b', '#655986', '#6baad9']
const axis = { fill: 'var(--text-muted)', fontSize: 11 }
const tooltipStyle = { background: 'var(--surface)', border: '1px solid var(--line)', borderRadius: 11, color: 'var(--text)' }
function ChartFrame({ children, className = '' }: { children: (width: number, height: number) => ReactNode; className?: string }) {
  const ref = useRef<HTMLDivElement>(null)
  const [size, setSize] = useState({ width: 0, height: 0 })
  useEffect(() => {
    const element = ref.current
    if (!element) return
    const observer = new ResizeObserver(([entry]) => {
      setSize({ width: Math.floor(entry.contentRect.width), height: Math.floor(entry.contentRect.height) })
    })
    observer.observe(element)
    return () => observer.disconnect()
  }, [])
  return <div className={`chart-frame ${className}`} ref={ref}>
    {size.width > 0 && size.height > 0 ? children(size.width, size.height) : null}
  </div>
}

interface Point { name: string; revenue: number; previous: number; customers: number }
export function RevenueChart({ series, showPrevious = true }: { series: Point[]; showPrevious?: boolean }) {
  return <ChartFrame>
    {(width, height) => <AreaChart width={width} height={height} data={series} margin={{ top: 10, right: 10, bottom: 0, left: -5 }}
      aria-label={showPrevious ? "Doanh thu của kỳ hiện tại và kỳ trước" : "Doanh thu theo tháng"}>
      <defs><linearGradient id="revenue-fill" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" stopColor="#7b64f0" stopOpacity={0.25} /><stop offset="100%" stopColor="#7b64f0" stopOpacity={0.012} />
      </linearGradient></defs>
      <CartesianGrid vertical={false} stroke="var(--line)" strokeDasharray="4 4" />
      <XAxis dataKey="name" tick={axis} tickLine={false} axisLine={false} tickMargin={12} minTickGap={width < 440 ? 24 : 14} />
      <YAxis tickFormatter={compactMoney} tickLine={false} axisLine={false} tick={axis} tickMargin={8} width={64} />
      <Tooltip contentStyle={tooltipStyle} labelStyle={{ fontWeight: 650 }} itemStyle={{ color: 'var(--text)' }}
        formatter={value => money(Number(value))} cursor={{ stroke: 'var(--chart-previous)', strokeDasharray: '3 3' }} />
      {showPrevious && <Area dataKey="previous" name="Kỳ trước" type="monotone" stroke="var(--chart-previous)" strokeWidth={2}
        strokeDasharray="5 4" fill="none" isAnimationActive={false} />}
      <Area dataKey="revenue" name="Doanh thu" type="monotone" stroke="var(--accent)" strokeWidth={2.7}
        fill="url(#revenue-fill)" dot={series.length === 1 ? { r:4 } : false} activeDot={{ r: 5, stroke: 'var(--surface)', strokeWidth: 2 }} isAnimationActive={false} />
    </AreaChart>}
  </ChartFrame>
}

export function CustomerChart({ series }: { series: Point[] }) {
  return <ChartFrame>
    {(width, height) => <AreaChart width={width} height={height} data={series} margin={{ top: 10, right: 15, bottom: 2, left: 0 }} aria-label="Khách hàng mới theo ngày">
      <CartesianGrid vertical={false} stroke="var(--line)" strokeDasharray="4 4" />
      <XAxis dataKey="name" tick={axis} axisLine={false} tickLine={false} minTickGap={26} />
      <YAxis allowDecimals={false} width={30} tick={axis} axisLine={false} tickLine={false} />
      <Tooltip contentStyle={tooltipStyle} itemStyle={{ color: 'var(--text)' }} formatter={value => number(Number(value))} />
      <Area dataKey="customers" name="Khách hàng mới" type="monotone" stroke="var(--accent)" fill="var(--accent-soft)" strokeWidth={2} isAnimationActive={false} />
    </AreaChart>}
  </ChartFrame>
}

export function Breakdown({ data, currency, label }: { data: { name: string; value: number }[]; currency?: boolean; label: string }) {
  const dataset = data.map((row, index) => ({ ...row, color: colors[index % colors.length] }))
  if (!dataset.some(row => row.value > 0)) return <Empty title="Chưa có dữ liệu trong kỳ này" text="Hãy thử đổi khoảng thời gian." />
  return <div className="breakdown">
    <ChartFrame className="donut-frame">
      {(width, height) => <PieChart width={width} height={height} aria-label={label}>
        <Pie data={dataset} dataKey="value" nameKey="name" innerRadius="57%" outerRadius="86%" paddingAngle={2} stroke="none" isAnimationActive={false}>
          {dataset.map(row => <Cell key={row.name} fill={row.color} />)}
        </Pie>
        <Tooltip contentStyle={tooltipStyle} formatter={value => currency ? money(Number(value)) : number(Number(value))} />
      </PieChart>}
    </ChartFrame>
    <ul className="breakdown-legend">{dataset.map(row => <li key={row.name}><span style={{ backgroundColor: row.color }} /><span>{row.name}</span><strong>{currency ? money(row.value) : number(row.value)}</strong></li>)}</ul>
  </div>
}
