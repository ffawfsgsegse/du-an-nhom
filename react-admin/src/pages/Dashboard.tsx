import { ArrowUpRight, Download, Package, ShoppingBag, UsersRound, Wallet } from 'lucide-react'
import { useMemo, useState } from 'react'
import { Link } from 'react-router-dom'
import { Button, Empty, Heading } from '../components/common/ui'
import { RevenueChart } from '../components/dashboard/Charts'
import { PeriodPicker, StatCard, TopProducts } from '../components/dashboard/OverviewParts'
import { OrderTable } from '../components/orders/OrderTable'
import { exportCsv } from '../lib/export'
import { money, number } from '../lib/format'
import { getSummary, percentChange } from '../lib/metrics'
import { useAdmin, useToasts } from '../store/useAdmin'
import type { Period } from '../types'

export default function Dashboard() {
  const [period, setPeriod] = useState<Period>('30d')
  const orders = useAdmin(s => s.orders)
  const products = useAdmin(s => s.products)
  const categories = useAdmin(s => s.categories)
  const show = useToasts(s => s.show)
  const report = useMemo(() => getSummary(orders, products, categories, period), [orders, products, categories, period])
  const exportReport = () => {
    exportCsv(`3dprinthub-tong-quan-${report.end}.csv`, [
      ['Bắt đầu kỳ', 'Kết thúc kỳ', 'Doanh thu (VND)', 'Đơn hàng', 'Khách hàng mới', 'Sản phẩm trong danh mục'],
      [report.start, report.end, report.revenue, report.orderCount, report.customers, report.products],
      [],
      ['Ngày', 'Doanh thu (VND)', 'Kỳ trước (VND)', 'Khách hàng mới'],
      ...report.series.map(row => [row.name, row.revenue, row.previous, row.customers]),
    ])
    show('Đã xuất báo cáo tổng quan.')
  }
  return <div className="page-stack">
    <Heading title="Tổng quan" description="Theo dõi tình hình kinh doanh của cửa hàng." actions={<>
      <PeriodPicker value={period} onChange={setPeriod} /><Button onClick={exportReport}><Download size={16} /> Xuất báo cáo</Button>
    </>} />
    <div className="stats-grid">
      <StatCard label="Tổng doanh thu" value={money(report.revenue)} details="So với kỳ trước" icon={Wallet} variant="purple" trend={percentChange(report.revenue, report.previousRevenue)} />
      <StatCard label="Tổng đơn hàng" value={number(report.orderCount)} details="So với kỳ trước" icon={ShoppingBag} variant="blue" trend={percentChange(report.orderCount, report.previousOrders)} />
      <StatCard label="Khách hàng mới" value={number(report.customers)} details="So với kỳ trước" icon={UsersRound} variant="green" trend={percentChange(report.customers, report.previousCustomers)} />
      <StatCard label="Tổng sản phẩm" value={number(report.products)} details={`Thêm ${number(report.addedProducts)} sản phẩm trong kỳ`} icon={Package} variant="orange" />
    </div>
    <div className="dashboard-charts">
      <section className="surface revenue-panel" aria-labelledby="revenue-title">
        <div className="panel-heading"><div><h2 id="revenue-title">Tổng quan doanh thu</h2><p>Đơn hàng hoàn tất theo thời gian</p></div>
          <div className="chart-legend"><span><i /> Doanh thu</span><span><i /> Kỳ trước</span></div>
        </div>
        {report.revenue > 0 || report.previousRevenue > 0 ? <RevenueChart series={report.series} /> : <Empty title="Chưa có doanh thu trong kỳ này" text="Đơn hàng hoàn tất sẽ được thống kê tại đây." />}
      </section>
      <TopProducts rows={report.topProducts.slice(0, 4)} />
    </div>
    <section className="surface recent-panel" aria-labelledby="recent-title">
      <div className="panel-heading"><div><h2 id="recent-title">Đơn hàng gần đây</h2><p>Các đơn mới nhất tại cửa hàng</p></div>
        <Link className="button" to="/orders">Xem tất cả đơn hàng <ArrowUpRight size={15} /></Link>
      </div>
      {report.recent.length ? <OrderTable rows={report.recent} /> : <Empty title="Chưa có đơn hàng trong kỳ này" text="Hãy thử chọn khoảng thời gian dài hơn." />}
    </section>
  </div>
}
