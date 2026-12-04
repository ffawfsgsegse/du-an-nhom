import { Bell, Box, ChevronDown, ChevronRight, Command, Database, FlaskConical, LogOut, Menu, Moon, PanelLeftClose, PanelLeftOpen, Search, Settings, Store, Sun } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { Link, NavLink, Outlet, useLocation } from 'react-router-dom'
import { initials, number } from '../../lib/format'
import { clearValidation, localizeValidation } from '../../lib/validation'
import { liveNavigation, navigation } from '../../lib/navigation'
import { liveUrl } from '../../lib/liveAdmin'
import { useLiveResource } from '../../hooks/useLiveResource'
import { liveAdmin, phpHost } from '../../lib/phpHost'
import { useAdmin } from '../../store/useAdmin'
import { Button, Modal, Toasts } from '../common/ui'
import { SearchDialog } from './SearchDialog'

function Sidebar({ close, collapsed = false }: { close?: () => void; collapsed?: boolean }) {
  const unread = useAdmin(s => s.threads.filter(thread => thread.unread).length)
  const workspace = useAdmin(s => s.preferences.general.workspace)
  return <>
    <Link to="/dashboard" className="brand" onClick={close} title={workspace}><span className="brand-icon"><Box size={22} strokeWidth={2.1} /></span><span className="brand-text"><strong>{workspace}</strong><small>KHU VỰC QUẢN TRỊ</small></span></Link>
    <nav className="sidebar-nav" aria-label="Điều hướng chính">
      {['Không gian làm việc', 'Quản lý', ...(liveAdmin ? ['Tài chính'] : []), 'Hỗ trợ'].map(group => <div className="nav-group" key={group}>
        <div className="nav-label">{group}</div>
        {(liveAdmin ? liveNavigation : navigation).filter(item => item.group === group).map(({ title, path, icon: Icon }) =>
          <NavLink to={path} key={path} onClick={close} end title={collapsed ? title : undefined}>
            <Icon size={18} strokeWidth={1.85} /><span>{title}</span>
            {!liveAdmin && path === '/messages' && unread > 0 && <small className="nav-count">{number(unread)}</small>}
          </NavLink>,
        )}
      </div>)}
      {phpHost && <div className="nav-group">
        <a href={liveAdmin ? phpHost.demoUrl : phpHost.liveUrl} title={liveAdmin ? 'Thử dữ liệu mẫu' : 'Về dữ liệu MySQL'} onClick={close}>
          {liveAdmin ? <FlaskConical size={18} /> : <Database size={18} />}<span>{liveAdmin ? 'Thử dữ liệu mẫu' : 'Về dữ liệu MySQL'}</span>
        </a>
        {liveAdmin && <a href={phpHost.storefrontUrl} title="Trang bán hàng"><Store size={18} /><span>Trang bán hàng</span></a>}
      </div>}
    </nav>
    {!close && <div className="sidebar-bottom"><SidebarToggle collapsed={collapsed} /></div>}
  </>
}
function SidebarToggle({ collapsed }: { collapsed: boolean }) {
  const toggle = useAdmin(s => s.toggleSidebar)
  const Icon = collapsed ? PanelLeftOpen : PanelLeftClose
  return <Button className="sidebar-toggle quiet-button" onClick={toggle} aria-label={collapsed ? 'Mở rộng thanh bên' : 'Thu gọn thanh bên'}><Icon size={18} /><span>Thu gọn thanh bên</span></Button>
}
function Header({ openDrawer, openSearch, dark }: { openDrawer: () => void; openSearch: () => void; dark: boolean }) {
  const location = useLocation()
  const demoProfile = useAdmin(s => s.preferences.profile)
  const profile = phpHost?.account ?? demoProfile
  const notifications = useAdmin(s => s.preferences.notifications)
  const update = useAdmin(s => s.updatePreferences)
  const [popover, setPopover] = useState<'bell' | 'profile' | null>(null)
  const actionsRef = useRef<HTMLDivElement>(null)
  const unread = useAdmin(s => s.threads.filter(t => t.unread).length)
  const processing = useAdmin(s => s.orders.slice(0, 12).filter(o => o.status === 'processing').length)
  const hasAlerts = (notifications.orderAlerts && processing > 0) || (notifications.messageAlerts && unread > 0)
  const title = (liveAdmin ? liveNavigation : navigation).find(item => item.path === location.pathname)?.title ?? 'Trang'
  useEffect(() => {
    const listener = (event: PointerEvent) => {
      if (!actionsRef.current?.contains(event.target as Node)) setPopover(null)
    }
    const escape = (event: KeyboardEvent) => { if (event.key === 'Escape') setPopover(null) }
    document.addEventListener('pointerdown', listener)
    document.addEventListener('keydown', escape)
    return () => {
      document.removeEventListener('pointerdown', listener)
      document.removeEventListener('keydown', escape)
    }
  }, [])
  return <header className="topbar">
    <div className="breadcrumb">
      <Button className="icon-button quiet-button drawer-trigger" aria-label="Mở menu điều hướng" onClick={openDrawer}><Menu size={21} /></Button>
      <span>Không gian làm việc</span><ChevronRight size={14} /><strong>{title}</strong>
    </div>
    <div className="header-actions" ref={actionsRef}>
      <Button className="global-search" onClick={openSearch} aria-label="Tìm trong không gian làm việc"><Search size={17} /><span>Tìm kiếm…</span><kbd><Command size={12} /> K</kbd></Button>
      <Button className="icon-button quiet-button" aria-label={dark ? 'Chuyển sang chế độ sáng' : 'Chuyển sang chế độ tối'} onClick={() => update({ theme: dark ? 'light' : 'dark' })}>{dark ? <Sun size={19} /> : <Moon size={19} />}</Button>
      <div className="header-dropdown">
        <Button className="icon-button quiet-button bell-button" aria-label="Thông báo" aria-expanded={popover === 'bell'} onClick={() => setPopover(popover === 'bell' ? null : 'bell')}><Bell size={19} />{!liveAdmin && hasAlerts && <span className="notification-dot" />}</Button>
        {popover === 'bell' && <section className="dropdown" aria-label="Thông báo"><h2>Thông báo</h2>
          {liveAdmin ? <LiveAlerts close={() => setPopover(null)} /> : <>
            {notifications.messageAlerts && unread > 0 && <Link to="/messages?view=unread" onClick={() => setPopover(null)}>{number(unread)} tin nhắn chưa đọc</Link>}
            {notifications.orderAlerts && processing > 0 && <Link to="/orders?status=processing" onClick={() => setPopover(null)}>{number(processing)} đơn hàng gần đây chờ xử lý</Link>}
            {!hasAlerts && <p>Bạn đã xem hết thông báo.</p>}
          </>}
        </section>}
      </div>
      <div className="header-dropdown profile-wrap">
        <Button className="profile quiet-button" aria-label="Menu tài khoản" aria-expanded={popover === 'profile'} onClick={() => setPopover(popover === 'profile' ? null : 'profile')}>
          <span className="avatar">{initials(profile.name)}</span><span className="profile-copy"><strong>{profile.name}</strong><small>Quản trị viên</small></span><ChevronDown size={14} className="profile-chevron" />
        </Button>
        {popover === 'profile' && <section className="dropdown" aria-label="Tài khoản">
          <h2>{profile.name}</h2><p>{profile.email}</p>
          <Link to="/settings?tab=profile" onClick={() => setPopover(null)}>
            <Settings size={16} /> {liveAdmin ? 'Cài đặt giao diện' : phpHost ? 'Hồ sơ dùng thử' : 'Cài đặt hồ sơ'}
          </Link>
          {phpHost && <form method="post" action={phpHost.logout.url}>
            <input type="hidden" name="csrf" value={phpHost.logout.csrf} />
            <input type="hidden" name="action" value="logout" />
            <Button type="submit" className="quiet-button php-logout"><LogOut size={16} /> Đăng xuất</Button>
          </form>}
        </section>}
      </div>
    </div>
  </header>
}
function LiveAlerts({ close }: { close: () => void }) {
  const { data, error, loading } = useLiveResource<Record<string,number>>(liveUrl({view:'alerts'}))
  if (loading) return <p role="status">Đang tải thông báo…</p>
  if (error) return <p>{error}</p>
  const alerts = [
    ['vendors','Gian hàng chờ duyệt','/vendors?status=pending'],
    ['products','Sản phẩm chờ duyệt','/products?status=pending'],
    ['payouts','Yêu cầu chi trả gian hàng','/payouts?status=pending'],
    ['withdrawals','Yêu cầu rút ví','/wallet-withdrawals?status=pending'],
  ]
  return data && Object.values(data).some(value=>value > 0)
    ? <>{alerts.filter(([key])=>data[key] > 0).map(([key,label,path])=><Link to={path} key={key} onClick={close}>{number(data[key])} · {label}</Link>)}</>
    : <p>Không có yêu cầu chờ xử lý.</p>
}
export default function AdminLayout() {
  const [drawer, setDrawer] = useState(false)
  const [search, setSearch] = useState(false)
  const [systemDark, setSystemDark] = useState(() => window.matchMedia('(prefers-color-scheme: dark)').matches)
  const theme = useAdmin(s => s.preferences.theme)
  const collapsed = useAdmin(s => s.collapsed)
  const dark = theme === 'dark' || (theme === 'system' && systemDark)
  useEffect(() => {
    const media = window.matchMedia('(prefers-color-scheme: dark)')
    const handler = (e: MediaQueryListEvent) => setSystemDark(e.matches)
    media.addEventListener('change', handler)
    return () => media.removeEventListener('change', handler)
  }, [])
  useEffect(() => {
    document.documentElement.dataset.theme = dark ? 'dark' : 'light'
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#10121b' : '#f7f8fc')
  }, [dark])
  useEffect(() => {
    const handler = (event: KeyboardEvent) => {
      if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault()
        setDrawer(false)
        setSearch(value => !value)
      }
    }
    const desktop = window.matchMedia('(min-width: 901px)')
    const closeOnDesktop = (event: MediaQueryListEvent) => { if (event.matches) setDrawer(false) }
    window.addEventListener('keydown', handler)
    desktop.addEventListener('change', closeOnDesktop)
    return () => {
      window.removeEventListener('keydown', handler)
      desktop.removeEventListener('change', closeOnDesktop)
    }
  }, [])
  return <div className={`app-shell${collapsed ? ' sidebar-collapsed' : ''}`}
    onInvalidCapture={localizeValidation} onInputCapture={clearValidation} onChangeCapture={clearValidation}>
    <a className="skip-link" href="#main" onClick={event => {
      if (phpHost) {
        event.preventDefault()
        document.getElementById('main')?.focus()
      }
    }}>Chuyển đến nội dung chính</a>
    <aside className="sidebar"><Sidebar collapsed={collapsed} /></aside>
    <div className="workspace">
      <Header openDrawer={() => setDrawer(true)} openSearch={() => setSearch(true)} dark={dark} />
      <main id="main" className="main" tabIndex={-1}>
        {phpHost?.demo && <div className="php-demo-notice" role="note">
          <span><strong>Dữ liệu mẫu.</strong> Thay đổi ở đây được lưu trong trình duyệt.</span>
          <a href={phpHost.liveUrl}>Mở trang quản trị MySQL</a>
        </div>}
        <Outlet />
      </main>
    </div>
    {drawer && <Modal title="Điều hướng" className="mobile-drawer" onClose={() => setDrawer(false)}><Sidebar close={() => setDrawer(false)} /></Modal>}
    {search && <SearchDialog close={() => setSearch(false)} />}
    <Toasts />
  </div>
}
