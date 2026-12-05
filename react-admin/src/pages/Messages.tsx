import { Mail, MailOpen, Send } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import type { FormEvent } from 'react'
import { useSearchParams } from 'react-router-dom'
import { Button, Empty, Heading, SearchField } from '../components/common/ui'
import { dateLabel, initials, matchText } from '../lib/format'
import { useAdmin, useToasts } from '../store/useAdmin'

export default function Messages() {
  const threads = useAdmin(s => s.threads)
  const setUnread = useAdmin(s => s.setThreadUnread)
  const reply = useAdmin(s => s.reply)
  const timezone = useAdmin(s => s.preferences.general.timezone)
  const notify = useToasts(s => s.show)
  const [params, setParams] = useSearchParams()
  const [query, setQuery] = useState('')
  const [draft, setDraft] = useState('')
  const [error, setError] = useState('')
  const conversation = useRef<HTMLDivElement>(null)
  const unreadOnly = params.get('view') === 'unread'
  const visible = threads.filter(t => (!unreadOnly || t.unread) && matchText(t.contact + ' ' + t.subject, query))
  const requested = params.get('thread')
  const selected = threads.find(t => t.id === requested) ?? visible[0]
  const setView = (view: boolean) => {
    setParams(view ? { view: 'unread' } : {})
    setDraft('')
    setError('')
  }
  const choose = (id: string) => {
    const next = new URLSearchParams(params)
    next.set('thread', id)
    setParams(next, { replace: true })
    setUnread(id, false)
    setDraft('')
    setError('')
  }
  useEffect(() => {
    if (conversation.current) conversation.current.scrollTop = conversation.current.scrollHeight
  }, [selected?.id, selected?.messages.length])
  const send = (event: FormEvent) => {
    event.preventDefault()
    if (!selected) return
    if (!draft.trim()) { setError('Vui lòng nhập nội dung trả lời trước khi gửi.'); return }
    reply(selected.id, draft)
    setDraft('')
    setError('')
    notify('Đã lưu câu trả lời vào cuộc trò chuyện mẫu.')
  }
  return <div className="page-stack">
    <Heading title="Tin nhắn" description="Xem và trả lời tin nhắn khách hàng trong hộp thư mẫu." />
    <section className="surface inbox">
      <div className="inbox-sidebar">
        <div className="inbox-controls">
          <div className="segmented" aria-label="Bộ lọc tin nhắn"><Button aria-pressed={!unreadOnly} onClick={() => setView(false)}>Tất cả</Button><Button aria-pressed={unreadOnly} onClick={() => setView(true)}>Chưa đọc</Button></div>
          <SearchField label="Tìm tin nhắn…" value={query} onChange={setQuery} />
        </div>
        {visible.length ? <ul className="thread-list">{visible.map(t => <li key={t.id}>
          <Button onClick={() => choose(t.id)} aria-pressed={t.id === selected?.id}>
            <span aria-hidden="true" className="small-avatar avatar-color-0">{initials(t.contact)}</span>
            <span><strong>{t.contact}</strong><small>{t.subject}</small></span>{t.unread && <i aria-label="Chưa đọc" />}
          </Button>
        </li>)}</ul> : <Empty title={unreadOnly ? 'Không có tin nhắn chưa đọc' : 'Không tìm thấy tin nhắn phù hợp'} text="Hãy thử đổi bộ lọc hoặc từ khóa." />}
      </div>
      {selected ? <div className="conversation">
        <div className="panel-heading"><div><h2>{selected.subject}</h2><p>{selected.contact}</p></div>
          <Button onClick={() => setUnread(selected.id, !selected.unread)}>{selected.unread ? <MailOpen size={16} /> : <Mail size={16} />}{selected.unread ? 'Đánh dấu đã đọc' : 'Đánh dấu chưa đọc'}</Button>
        </div>
        <div className="message-history" ref={conversation}>{selected.messages.map(message =>
          <article key={message.id} className={`message ${message.isReply ? 'message-reply' : ''}`}>
            <div><strong>{message.from}</strong><small>{dateLabel(message.time, { month: 'short', day: 'numeric', hour: 'numeric', minute: 'numeric', timeZone: timezone })}</small></div>
            <p>{message.body}</p>
          </article>)}</div>
        <form className="message-form" onSubmit={send}>
          <label className="sr-only" htmlFor="message-reply">Nội dung trả lời</label><textarea id="message-reply" className="control" rows={3} maxLength={1200} placeholder="Nhập câu trả lời…" value={draft} onChange={e => { setDraft(e.target.value); setError('') }} />
          {error && <p className="form-error" role="alert">{error}</p>}
          <Button type="submit" className="button-primary"><Send size={16} /> Gửi trả lời</Button>
        </form>
      </div> : <Empty title="Chưa chọn cuộc trò chuyện" text="Chọn một cuộc trò chuyện trong hộp thư." />}
    </section>
  </div>
}
