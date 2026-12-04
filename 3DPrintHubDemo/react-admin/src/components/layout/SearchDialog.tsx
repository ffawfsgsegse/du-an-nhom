import { ArrowUpRight, Box, Search, ShoppingBag, UsersRound } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router-dom'
import { customers } from '../../data/mock'
import { matchText } from '../../lib/format'
import { liveAdmin } from '../../lib/phpHost'
import { liveNavigation, navigation } from '../../lib/navigation'
import { useAdmin } from '../../store/useAdmin'
import { Empty, Modal } from '../common/ui'

export function SearchDialog({ close }: { close: () => void }) {
  const [query, setQuery] = useState('')
  const products = useAdmin(s => s.products)
  const orders = useAdmin(s => s.orders)
  const sections = (liveAdmin ? liveNavigation : navigation).filter(item => matchText(item.title, query)).map(item => ({ ...item, subtitle: 'Trang' }))
  const search = query.trim()
  const matches = search && liveAdmin ? [
    { title:'Tìm trong sản phẩm', subtitle:search, path:'/products?q=' + encodeURIComponent(search), icon:Box },
    { title:'Tìm trong đơn hàng', subtitle:search, path:'/orders?q=' + encodeURIComponent(search), icon:ShoppingBag },
    { title:'Tìm trong tài khoản', subtitle:search, path:'/customers?q=' + encodeURIComponent(search), icon:UsersRound },
  ] : search ? [
    ...products.filter(p => matchText(p.name + ' ' + p.sku, search)).slice(0, 4)
      .map(p => ({ title: p.name, subtitle: p.sku, path: '/products?q=' + encodeURIComponent(p.sku), icon: Box })),
    ...customers.filter(c => matchText(c.name + ' ' + c.email, search)).slice(0, 4)
      .map(c => ({ title: c.name, subtitle: c.email, path: '/customers?q=' + encodeURIComponent(c.email), icon: UsersRound })),
    ...orders.filter(o => matchText(o.id + ' ' + o.customerName, search)).slice(0, 4)
      .map(o => ({ title: '#' + o.id, subtitle: o.customerName, path: '/orders?order=' + o.id, icon: ShoppingBag })),
  ] : []
  const results = [...sections, ...matches].slice(0, 12)
  return <Modal title="Tìm trong không gian làm việc" onClose={close}>
    <label className="search-field command-search"><Search size={18} /><input autoFocus type="search" aria-label="Tìm trong không gian làm việc" value={query}
      placeholder="Tìm trang, sản phẩm, đơn hàng, khách hàng…" onChange={e => setQuery(e.target.value)} onKeyDown={e => {
        if (e.key === 'ArrowDown' || e.key === 'Enter') {
          e.preventDefault()
          const link = e.currentTarget.closest('dialog')?.querySelector<HTMLAnchorElement>('.command-results a')
          if (e.key === 'Enter') link?.click()
          else link?.focus()
        }
      }} /></label>
    <div className="command-results">{results.length ? results.map(({ path, title, subtitle, icon: Icon }) =>
      <Link key={path} to={path} onClick={close}><Icon size={18} /><span><strong>{title}</strong><small>{subtitle}</small></span><ArrowUpRight size={15} /></Link>
    ) : <Empty />}</div>
  </Modal>
}
