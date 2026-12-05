import { useEffect, useMemo, useState } from 'react'
import { Link } from 'react-router-dom'
import { Package, ShoppingBag, TrendingUp, UsersRound, Wallet } from 'lucide-react'
import { Badge, Button, Empty, Heading } from '../components/common/ui'
import { AnalyticsToolbar, SeriesBreakdownTable, TodaySalesBar } from '../components/dashboard/AnalyticsControls'
import type { TodaySales } from '../components/dashboard/AnalyticsControls'
import { Breakdown, RevenueChart } from '../components/dashboard/Charts'
import { PeriodPicker, StatCard, TopProducts } from '../components/dashboard/OverviewParts'
import { useLiveResource } from '../hooks/useLiveResource'
import { defaultSelection, formatSeriesLabel, resolveRange } from '../lib/analyticsRange'
import type { AnalyticsSelection, SeriesGroup } from '../lib/analyticsRange'
import { liveUrl, dong, liveDate } from '../lib/liveAdmin'
import type { DataRow } from '../lib/liveAdmin'
import { isoDay, number, shiftDays } from '../lib/format'
import { periods } from '../lib/metrics'
import { orderStatusesLive, statusName } from '../lib/liveTables'
import type { Period } from '../types'

type DashboardData = {
  stats: { revenue: number; orders: number; users: number; products: number; pending_shops: number; pending_products: number; pending_payouts: number; pending_withdrawals: number }
  revenue: { revenue: number | string; orders_count: number; units_sold?: number }
  today?: TodaySales
  group?: SeriesGroup
  series: { label: string; revenue: string | number; orders_count?: number }[]
  recent: DataRow[]
  status: { order_status: string; n: number }[]
  sales: { top_products: { id?: number; name: string; units_sold: number | string; product_revenue?: number | string; revenue?: number | string }[] }
  shops: DataRow[]
  customers: DataRow[]
  categories: { name: string; value: number }[]
}
const tasks = [
  ['pending_products','Sản phẩm chờ duyệt','/products?status=pending'],
  ['pending_shops','Gian hàng chờ duyệt','/vendors?status=pending'],
  ['pending_payouts','Chi trả gian hàng','/payouts'],
  ['pending_withdrawals','Yêu cầu rút ví','/wallet-withdrawals'],
] as const

function Ranking({ title, rows, field }: { title: string; rows: DataRow[]; field: string }) {
  return <section className="surface top-products">
    <div className="panel-heading"><h2>{title}</h2></div>
    {rows.length ? <ol>{rows.map((row,i)=><li key={i}><div><strong>{row[field]}</strong><small>{number(Number(row.orders_count ?? 0))} đơn hoàn tất</small></div><b>{dong(row.revenue)}</b></li>)}</ol> : <Empty />}
  </section>
}

export default function LiveDashboard({ analytics = false }: { analytics?: boolean }) {
  const [period, setPeriod] = useState<Period>('12m')
  const [selection, setSelection] = useState<AnalyticsSelection>(() => defaultSelection())
  const [live, setLive] = useState(true)
  const range = useMemo(() => resolveRange(selection), [selection])

  const requestUrl = useMemo(() => {
    if (analytics) {
      return liveUrl({ view: 'analytics', from: range.from, to: range.to, group: range.group })
    }
    const now = new Date()
    return liveUrl({ view: 'dashboard', from: isoDay(shiftDays(now, 1 - periods[period].days)), to: isoDay(now), group: 'month' })
  }, [analytics, period, range.from, range.to, range.group])

  const response = useLiveResource<DashboardData>(requestUrl)
  const { reload } = response

  useEffect(() => {
    if (!analytics || !live) return
    const timer = window.setInterval(() => {
      if (!document.hidden) reload()
    }, 10000)
    const onVisible = () => { if (!document.hidden) reload() }
    document.addEventListener('visibilitychange', onVisible)
    return () => {
      window.clearInterval(timer)
      document.removeEventListener('visibilitychange', onVisible)
    }
  }, [analytics, live, reload])

  const data = response.data
  const activeGroup: SeriesGroup = analytics ? range.group : 'month'
  const chart = data?.series.map(row => ({
    name: formatSeriesLabel(row.label, activeGroup),
    revenue: Number(row.revenue),
    orders: Number(row.orders_count ?? 0),
    previous: 0,
    customers: 0,
  })) ?? []
  const completedCount = Number(data?.revenue.orders_count ?? 0)
  const periodRevenue = Number(data?.revenue.revenue ?? 0)
  const avgOrder = completedCount > 0 ? Math.round(periodRevenue / completedCount) : 0

  return <div className="page-stack">
    <Heading
      title={analytics ? 'Phân tích' : 'Tổng quan'}
      description={analytics ? 'Theo dõi doanh số hôm nay theo thời gian thực và chi tiết theo ngày, tuần, tháng, quý, năm.' : 'Số liệu từ cơ sở dữ liệu 3DPrintHub.'}
      actions={analytics ? undefined : <PeriodPicker value={period} onChange={setPeriod} />}
    />
    {analytics && data?.today && (
      <TodaySalesBar
        today={data.today}
        live={live}
        refreshing={response.refreshing}
        onToggleLive={() => setLive(v => !v)}
        onRefresh={reload}
        modeNote="Dữ liệu MySQL"
      />
    )}
    {analytics && <AnalyticsToolbar value={selection} onChange={setSelection} rangeLabel={range.label} />}
    {response.loading && <div role="status" className="surface empty">Đang tải dữ liệu…</div>}
    {response.error && <section className="surface"><Empty title="Không thể tải báo cáo" text={response.error}><Button onClick={reload}>Thử lại</Button></Empty></section>}
    {data && <>
      <div className="stats-grid">
        <StatCard label="Doanh thu" value={dong(periodRevenue)} details={analytics ? range.label : 'Đơn hàng hoàn tất trong kỳ'} icon={Wallet} variant="purple" />
        <StatCard label="Đơn hoàn tất" value={number(completedCount)} details={analytics ? range.label : 'Số đơn trong kỳ đã chọn'} icon={ShoppingBag} variant="blue" />
        {analytics ? <>
          <StatCard label="Sản phẩm đã bán" value={number(Number(data.revenue.units_sold ?? 0))} details="Tổng số lượng từ đơn hoàn tất" icon={Package} variant="green" />
          <StatCard label="Giá trị TB / đơn" value={dong(avgOrder)} details="Doanh thu chia cho đơn hoàn tất" icon={TrendingUp} variant="orange" />
        </> : <>
          <StatCard label="Tài khoản" value={number(data.stats.users)} details="Tất cả tài khoản đã đăng ký" icon={UsersRound} variant="green" />
          <StatCard label="Sản phẩm" value={number(data.stats.products)} details="Danh mục hiện tại" icon={Package} variant="orange" />
        </>}
      </div>
      <div className="dashboard-charts">
        <section className="surface revenue-panel"><div className="panel-heading"><div><h2>{analytics ? range.chartTitle : 'Doanh thu theo tháng'}</h2><p>Tổng giá trị đơn hàng hoàn tất · VND</p></div></div>
          {chart.length ? <RevenueChart series={chart} showPrevious={false} /> : <Empty title="Chưa có doanh thu" text="Chưa có đơn hàng hoàn tất trong mốc thời gian này." />}
        </section>
        <TopProducts rows={data.sales.top_products.filter(row=>Number(row.units_sold ?? 0) > 0).map((row,i)=>({ id:String(row.id ?? i),name:row.name,units:Number(row.units_sold ?? 0),total:Number(row.product_revenue ?? row.revenue ?? 0) }))} />
      </div>
      {analytics && (
        <SeriesBreakdownTable
          title={`Bảng chi tiết · ${range.label}`}
          columnLabel={range.columnLabel}
          rows={chart.map(row => ({ label: row.name, orders: row.orders, revenue: row.revenue }))}
        />
      )}
      {analytics ? <div className="analytics-grid">
        <section className="surface"><div className="panel-heading"><h2>Doanh thu sản phẩm theo danh mục</h2></div>
          <Breakdown data={data.categories} label="Doanh thu theo danh mục" currency /></section>
        <section className="surface"><div className="panel-heading"><h2>Trạng thái đơn hàng</h2></div>
          <Breakdown data={data.status.map(row=>({name:statusName(orderStatusesLive,row.order_status),value:Number(row.n)}))} label="Trạng thái đơn hàng" /></section>
        <Ranking title="Gian hàng theo doanh thu" rows={data.shops} field="shop_name" />
        <Ranking title="Khách hàng theo chi tiêu" rows={data.customers} field="full_name" />
      </div> : <>
        <section className="surface recent-panel">
          <div className="panel-heading"><div><h2>Đơn hàng gần đây</h2><p>Đơn hàng mới nhất trên sàn</p></div><Link className="button" to="/orders">Xem tất cả</Link></div>
          {data.recent.length ? <div className="table-scroll" role="region" aria-label="Đơn hàng gần đây" tabIndex={0}>
            <table className="data-table orders-table"><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Trạng thái</th><th>Tổng tiền</th></tr></thead>
              <tbody>{data.recent.map(row=><tr key={String(row.id)}>
                <td><Link className="primary-text" to={'/orders?id=' + row.id}>{row.order_code}</Link></td><td>{row.customer_name}</td><td>{liveDate(row.created_at)}</td>
                <td>{row.order_status === 'completed' ? <Badge status="completed" /> : statusName(orderStatusesLive,row.order_status)}</td><td>{dong(row.total_amount)}</td>
              </tr>)}</tbody>
            </table>
          </div> : <Empty title="Chưa có đơn hàng" />}
        </section>
        <section className="surface top-products"><div className="panel-heading"><h2>Việc cần xử lý</h2></div>
          <ol>{tasks.map(([key,label,path])=><li key={key}><div><Link className="text-link" to={path}>{label}</Link></div><b>{number(data.stats[key])}</b></li>)}</ol>
        </section>
      </>}
    </>}
  </div>
}
