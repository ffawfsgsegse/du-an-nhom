import { lazy, Suspense } from 'react'
import { Link, Navigate, Route, Routes } from 'react-router-dom'
import AdminLayout from './components/layout/AdminLayout'
import { Empty } from './components/common/ui'
import Dashboard from './pages/Dashboard'
import { liveAdmin, phpHost } from './lib/phpHost'
import type { LiveView } from './lib/liveTables'

const LiveDashboard = lazy(() => import('./pages/LiveDashboard'))
const LiveTable = lazy(() => import('./pages/LiveTable'))
const LiveSettings = lazy(() => import('./pages/LiveSettings'))
const liveTables: LiveView[] = ['products','categories','orders','customers','vendors','payouts','wallet-withdrawals','settlements']

const Products = lazy(() => import('./pages/Products'))
const Categories = lazy(() => import('./pages/Categories'))
const Orders = lazy(() => import('./pages/Orders'))
const Customers = lazy(() => import('./pages/Customers'))
const Analytics = lazy(() => import('./pages/Analytics'))
const Messages = lazy(() => import('./pages/Messages'))
const Settings = lazy(() => import('./pages/Settings'))

export default function App() {
  return <Suspense fallback={<div className="initial-loading" role="status">Đang tải không gian làm việc…</div>}>
    <Routes><Route element={<AdminLayout />}>
      <Route index element={<Navigate to={phpHost?.initialPath ?? "/dashboard"} replace />} />
      {liveAdmin ? <>
        <Route path="/dashboard" element={<LiveDashboard />} />
        <Route path="/analytics" element={<LiveDashboard analytics />} />
        {liveTables.map(view=><Route key={view} path={'/' + view} element={<LiveTable key={view} view={view} />} />)}
        <Route path="/settings" element={<LiveSettings />} />
      </> : <>
      <Route path="/dashboard" element={<Dashboard />} />
      <Route path="/products" element={<Products />} />
      <Route path="/categories" element={<Categories />} />
      <Route path="/orders" element={<Orders />} />
      <Route path="/customers" element={<Customers />} />
      <Route path="/analytics" element={<Analytics />} />
      <Route path="/messages" element={<Messages />} />
      <Route path="/settings" element={<Settings />} />
      </>}
      <Route path="*" element={<Empty title="Không tìm thấy trang" text="Kiểm tra địa chỉ hoặc quay về trang tổng quan."><Link className="button button-primary" to="/dashboard">Về trang tổng quan</Link></Empty>} />
    </Route></Routes>
  </Suspense>
}
