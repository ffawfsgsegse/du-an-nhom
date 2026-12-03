import { CheckCircle2, ChevronLeft, ChevronRight, CircleAlert, Inbox, Search, X } from 'lucide-react'
import { useEffect, useId, useRef } from 'react'
import type { ButtonHTMLAttributes, ReactNode } from 'react'
import { number } from '../../lib/format'
import { statusLabels } from '../../lib/status'
import { useToasts } from '../../store/useAdmin'

export function Button({ className = '', ...props }: ButtonHTMLAttributes<HTMLButtonElement>) {
  return <button type="button" className={`button ${className}`} {...props} />
}
export function Heading({ title, description, actions }: { title: string; description: string; actions?: ReactNode }) {
  return <div className="page-heading"><div><h1>{title}</h1><p>{description}</p></div>{actions && <div className="heading-actions">{actions}</div>}</div>
}
export function Badge({ status }: { status: keyof typeof statusLabels }) {
  return <span className={`badge badge-${status}`}><span />{statusLabels[status]}</span>
}
export function Empty({ title = 'Không tìm thấy kết quả', text = 'Hãy thử đổi từ khóa hoặc bộ lọc.', children }: {
  title?: string; text?: string; children?: ReactNode
}) {
  return <div className="empty"><div className="empty-icon"><Inbox size={21} /></div><strong>{title}</strong><p>{text}</p>{children}</div>
}
export function SearchField({ label, value, onChange }: { label: string; value: string; onChange: (value: string) => void }) {
  return <label className="search-field"><Search size={17} /><input type="search" aria-label={label} placeholder={label} value={value} onChange={e => onChange(e.target.value)} /></label>
}
export function Select({ label, value, onChange, children }: { label: string; value: string; onChange: (value: string) => void; children: ReactNode }) {
  return <select className="control" aria-label={label} value={value} onChange={e => onChange(e.target.value)}>{children}</select>
}
export function Pagination({ page, pages, count, start, pageSize, setPage }: {
  page: number; pages: number; count: number; start: number; pageSize: number; setPage: (page: number) => void
}) {
  if (!count) return null
  const visiblePages: number[] = []
  for (let i = 1; i <= pages; i++) {
    if (i === 1 || i === pages || Math.abs(i - page) <= 2) visiblePages.push(i)
  }
  return <nav className="pagination" aria-label="Phân trang">
    <span>Hiển thị {number(start + 1)}–{number(Math.min(start + pageSize, count))} / {number(count)}</span>
    {pages > 1 && <div className="flex items-center gap-1.5 flex-wrap">
      <Button className="icon-button" disabled={page === 1} aria-label="Trang trước" onClick={() => setPage(page - 1)}><ChevronLeft size={16} /></Button>
      {visiblePages.map((n, index) => <span key={n} className="inline-flex items-center gap-1.5">
        {index > 0 && n > visiblePages[index - 1] + 1 && <span aria-hidden="true">…</span>}
        <Button className={`icon-button${n === page ? ' button-primary' : ''}`} aria-current={n === page ? 'page' : undefined}
          onClick={() => n !== page && setPage(n)}>{number(n)}</Button>
      </span>)}
      <Button className="icon-button" disabled={page === pages} aria-label="Trang sau" onClick={() => setPage(page + 1)}><ChevronRight size={16} /></Button>
    </div>}
  </nav>
}
export function Modal({ title, description, children, onClose, className = '' }: {
  title: string; description?: string; children: ReactNode; onClose: () => void; className?: string
}) {
  const dialog = useRef<HTMLDialogElement>(null)
  const titleId = useId()
  const descId = useId()
  useEffect(() => {
    const element = dialog.current
    if (!element) return
    element.showModal()
    const previous = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    return () => {
      element.close()
      document.body.style.overflow = previous
    }
  }, [])
  return <dialog ref={dialog} className={`modal ${className}`} aria-labelledby={titleId} aria-describedby={description ? descId : undefined}
    onCancel={event => { event.preventDefault(); onClose() }} onClick={event => { if (event.currentTarget === event.target) onClose() }}>
    <div className="modal-content">
      <div className="modal-heading"><div><h2 id={titleId}>{title}</h2>{description && <p id={descId}>{description}</p>}</div>
        <Button className="icon-button quiet-button" aria-label="Đóng hộp thoại" onClick={onClose}><X size={19} /></Button>
      </div>
      {children}
    </div>
  </dialog>
}
export function Confirm({ title, text, onCancel, onConfirm }: { title: string; text: string; onCancel: () => void; onConfirm: () => void }) {
  return <Modal title={title} description={text} onClose={onCancel}>
    <div className="modal-actions"><Button onClick={onCancel} autoFocus>Hủy</Button><Button className="button-danger" onClick={onConfirm}>Xóa</Button></div>
  </Modal>
}
export function Toasts() {
  const items = useToasts(s => s.items)
  const dismiss = useToasts(s => s.dismiss)
  return <div className="toasts" role="status" aria-live="polite">{items.map(item => <div className={`toast toast-${item.kind}`} key={item.id}>
    {item.kind === 'error' ? <CircleAlert size={19} /> : <CheckCircle2 size={19} />}
    <span>{item.text}</span><Button className="icon-button quiet-button" aria-label="Đóng thông báo" onClick={() => dismiss(item.id)}><X size={15} /></Button>
  </div>)}</div>
}
