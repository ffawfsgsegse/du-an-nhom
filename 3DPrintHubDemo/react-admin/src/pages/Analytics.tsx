import { Package, ShoppingBag, UsersRound, Wallet } from 'lucide-react'
import { useEffect, useMemo, useState } from 'react'
import { Empty, Heading } from '../components/common/ui'
import { AnalyticsToolbar, SeriesBreakdownTable, TodaySalesBar } from '../components/dashboard/AnalyticsControls'
import { Breakdown, CustomerChart, RevenueChart } from '../components/dashboard/Charts'
import { StatCard, TopProducts } from '../components/dashboard/OverviewParts'
import { defaultSelection, resolveRange } from '../lib/analyticsRange'
import type { AnalyticsSelection } from '../lib/analyticsRange'
import { money, number } from '../lib/format'
import { getAnalyticsRangeSummary, getTodayDemoSales, percentChange } from '../lib/metrics'
import { useAdmin } from '../store/useAdmin'

export default function Analytics() {
  const [selection, setSelection] = useState<AnalyticsSelection>(() => defaultSelection())
  const [live, setLive] = useState(true)
  const [clock, setClock] = useState(() => new Date())
  const orders = useAdmin(s => s.orders)
  const products = useAdmin(s => s.products)
  const categories = useAdmin(s => s.categories)

  useEffect(() => {
    if (!live) return
    const timer = window.setInterval(() => {
      if (!document.hidden) setClock(new Date())
    }, 10000)
    return () => window.clearInterval(timer)
  }, [live])

  const range = useMemo(() => resolveRange(selection), [selection])
  const today = useMemo(() => getTodayDemoSales(orders, clock), [orders, clock])
  const report = useMemo(() => getAnalyticsRangeSummary(orders, products, categories, range), [orders, products, categories, range])

  return <div className="page-stack">
    <Heading title="Phân tích" description="Theo dõi doanh số hôm nay theo thời gian thực và chi tiết theo ngày, tuần, tháng, quý, năm." />
    <TodaySalesBar
      today={today}
      live={live}
      onToggleLive={() => setLive(v => !v)}
      onRefresh={() => setClock(new Date())}
      modeNote="Dữ liệu mẫu"
    />
    <AnalyticsToolbar value={selection} onChange={setSelection} rangeLabel={range.label} />
    <div className="stats-grid">
      <StatCard label="Doanh thu" value={money(report.revenue)} details={`So với kỳ trước · ${range.label}`} icon={Wallet} variant="purple" trend={percentChange(report.revenue, report.previousRevenue)} />
      <StatCard label="Đơn hàng" value={number(report.orderCount)} details={`${number(report.completedCount)} đơn hoàn tất`} icon={ShoppingBag} variant="blue" trend={percentChange(report.orderCount, report.previousOrders)} />
      <StatCard label="Sản phẩm đã bán" value={number(report.unitsSold)} details="Tổng số lượng từ đơn hoàn tất" icon={Package} variant="green" />
      <StatCard label="Khách hàng mới" value={number(report.customers)} details="So với kỳ trước" icon={UsersRound} variant="orange" trend={percentChange(report.customers, report.previousCustomers)} />
    </div>
    <div className="analytics-grid">
      <section className="surface revenue-panel">
        <div className="panel-heading"><div><h2>{range.chartTitle}</h2><p>Đơn hàng hoàn tất · VND</p></div></div>
        {report.series.length ? <RevenueChart series={report.series} showPrevious={false} /> : <Empty title="Chưa có doanh thu" text="Chưa có đơn hoàn tất trong mốc thời gian này." />}
      </section>
      <section className="surface revenue-panel">
        <div className="panel-heading"><div><h2>Tăng trưởng khách hàng</h2><p>Khách hàng mới trong {range.label}</p></div></div>
        {report.series.length ? <CustomerChart series={report.series} /> : <Empty title="Chưa có khách hàng mới" text="Hãy thử chọn khoảng thời gian khác." />}
      </section>
    </div>
    <SeriesBreakdownTable
      title={`Bảng chi tiết · ${range.label}`}
      columnLabel={selection.mode === 'day' ? 'Ngày' : range.columnLabel}
      rows={report.breakdown}
    />
    <div className="analytics-grid">
      <section className="surface"><div className="panel-heading"><div><h2>Doanh thu theo danh mục</h2><p>Doanh thu từ đơn hàng hoàn tất</p></div></div><Breakdown data={report.byCategory} currency label="Doanh thu theo danh mục" /></section>
      <section className="surface"><div className="panel-heading"><div><h2>Trạng thái đơn hàng</h2><p>Phân bố đơn hàng trong {range.label}</p></div></div><Breakdown data={report.statusCounts} label="Phân bố trạng thái đơn hàng" /></section>
      <TopProducts rows={report.topProducts.slice(0, 6)} />
    </div>
  </div>
}
