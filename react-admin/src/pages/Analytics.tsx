import { ShoppingBag, TrendingUp, UsersRound, Wallet } from 'lucide-react'
import { useMemo, useState } from 'react'
import { Heading } from '../components/common/ui'
import { Breakdown, CustomerChart, RevenueChart } from '../components/dashboard/Charts'
import { PeriodPicker, StatCard, TopProducts } from '../components/dashboard/OverviewParts'
import { money, number, percent } from '../lib/format'
import { getSummary, percentChange } from '../lib/metrics'
import { useAdmin } from '../store/useAdmin'
import type { Period } from '../types'

export default function Analytics() {
  const [period, setPeriod] = useState<Period>('30d')
  const orders = useAdmin(s => s.orders)
  const products = useAdmin(s => s.products)
  const categories = useAdmin(s => s.categories)
  const report = useMemo(() => getSummary(orders, products, categories, period), [orders, products, categories, period])
  return <div className="page-stack">
    <Heading title="Phân tích" description="Theo dõi doanh thu, tăng trưởng khách hàng và hiệu quả bán hàng." actions={<PeriodPicker value={period} onChange={setPeriod} />} />
    <div className="stats-grid">
      <StatCard label="Doanh thu" value={money(report.revenue)} details="So với kỳ trước" icon={Wallet} variant="purple" trend={percentChange(report.revenue, report.previousRevenue)} />
      <StatCard label="Đơn hàng" value={number(report.orderCount)} details="So với kỳ trước" icon={ShoppingBag} variant="blue" trend={percentChange(report.orderCount, report.previousOrders)} />
      <StatCard label="Khách hàng mới" value={number(report.customers)} details="So với kỳ trước" icon={UsersRound} variant="green" trend={percentChange(report.customers, report.previousCustomers)} />
      <StatCard label="Tỷ lệ chuyển đổi" value={percent(report.percentage, 2)} details="Đơn hoàn tất chia cho lượt truy cập mẫu" icon={TrendingUp} variant="orange" />
    </div>
    <div className="analytics-grid">
      <section className="surface revenue-panel"><div className="panel-heading"><div><h2>Doanh thu</h2><p>Kỳ hiện tại và kỳ trước</p></div></div><RevenueChart series={report.series} /></section>
      <section className="surface revenue-panel"><div className="panel-heading"><div><h2>Tăng trưởng khách hàng</h2><p>Khách hàng mới theo thời gian</p></div></div><CustomerChart series={report.series} /></section>
      <section className="surface"><div className="panel-heading"><div><h2>Doanh thu theo danh mục</h2><p>Doanh thu từ đơn hàng hoàn tất</p></div></div><Breakdown data={report.byCategory} currency label="Doanh thu theo danh mục" /></section>
      <section className="surface"><div className="panel-heading"><div><h2>Trạng thái đơn hàng</h2><p>Phân bố đơn hàng trong kỳ đã chọn</p></div></div><Breakdown data={report.statusCounts} label="Phân bố trạng thái đơn hàng" /></section>
      <TopProducts rows={report.topProducts.slice(0, 6)} />
    </div>
  </div>
}
