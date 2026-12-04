import { Bell, Laptop, LockKeyhole, Moon, Settings2, Sun, UserRound } from 'lucide-react'
import { useId, useState } from 'react'
import type { FormEvent } from 'react'
import { useSearchParams } from 'react-router-dom'
import { Button, Heading } from '../components/common/ui'
import { dateLabel, initials } from '../lib/format'
import { useAdmin, useToasts } from '../store/useAdmin'

const tabs = [
  { key: 'general', title: 'Cài đặt chung', icon: Settings2 },
  { key: 'profile', title: 'Hồ sơ', icon: UserRound },
  { key: 'security', title: 'Bảo mật', icon: LockKeyhole },
  { key: 'notifications', title: 'Thông báo', icon: Bell },
  { key: 'appearance', title: 'Giao diện', icon: Laptop },
] as const
type Tab = typeof tabs[number]['key']

const zones = [
  ['Asia/Ho_Chi_Minh', 'TP. Hồ Chí Minh (UTC+7)'], ['America/New_York', 'New York'],
  ['America/Los_Angeles', 'Los Angeles'], ['Europe/London', 'Luân Đôn'], ['UTC', 'UTC'],
]

function SettingsPanel({ tab }: { tab: Tab }) {
  const preferences = useAdmin(s => s.preferences)
  const save = useAdmin(s => s.updatePreferences)
  const notify = useToasts(s => s.show)
  const [error, setError] = useState('')
  const reportSave = (text: string) => { setError(''); notify(text) }
  const submitGeneral = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    const workspace = String(data.get('workspace')).trim()
    if (workspace.length < 2) { setError('Tên không gian làm việc phải có ít nhất 2 ký tự.'); return }
    save({ general: { workspace, supportEmail: String(data.get('email')).trim(), timezone: String(data.get('timezone')) } })
    reportSave('Đã lưu cài đặt không gian làm việc.')
  }
  const submitProfile = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    const name = String(data.get('name')).trim()
    if (name.length < 2) { setError('Họ tên phải có ít nhất 2 ký tự.'); return }
    save({ profile: { name, email: String(data.get('email')).trim() } })
    reportSave('Đã cập nhật hồ sơ.')
  }
  const submitSecurity = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const form = event.currentTarget
    const data = new FormData(form)
    const password = String(data.get('password'))
    if (password.length < 8) { setError('Mật khẩu phải có ít nhất 8 ký tự.'); return }
    if (password !== data.get('confirm')) { setError('Hai mật khẩu không khớp.'); return }
    save({ security: { ...preferences.security, passwordUpdatedAt: new Date().toISOString() } })
    form.reset()
    reportSave('Đã ghi nhận việc đổi mật khẩu mẫu.')
  }
  if (tab === 'general') return <>
    <div className="panel-heading"><div><h2>Cài đặt chung</h2><p>Cập nhật thông tin không gian làm việc và múi giờ hiển thị.</p></div></div>
    <form className="settings-form form-stack" onSubmit={submitGeneral} onChange={() => setError('')}>
      <label>Tên không gian làm việc<input className="control" defaultValue={preferences.general.workspace} name="workspace" maxLength={48} required /></label>
      <label>Email hỗ trợ<input className="control" defaultValue={preferences.general.supportEmail} name="email" type="email" maxLength={100} required /></label>
      <label>Múi giờ<select className="control" name="timezone" defaultValue={preferences.general.timezone}>{zones.map(([key, label]) => <option value={key} key={key}>{label}</option>)}</select></label>
      {error && <p className="form-error" role="alert">{error}</p>}
      <Button type="submit" className="button-primary">Lưu thay đổi</Button>
    </form>
  </>
  if (tab === 'profile') return <>
    <div className="panel-heading"><div><h2>Hồ sơ</h2><p>Quản lý họ tên và email hiển thị.</p></div></div>
    <form className="settings-form form-stack" onSubmit={submitProfile} onChange={() => setError('')}>
      <div className="profile-preview"><span className="avatar detail-avatar">{initials(preferences.profile.name)}</span><div><strong>{preferences.profile.name}</strong><small>Quản trị viên</small></div></div>
      <label>Họ và tên<input className="control" defaultValue={preferences.profile.name} name="name" maxLength={70} required /></label>
      <label>Địa chỉ email<input className="control" type="email" defaultValue={preferences.profile.email} name="email" maxLength={100} required /></label>
      {error && <p className="form-error" role="alert">{error}</p>}
      <Button type="submit" className="button-primary">Lưu hồ sơ</Button>
    </form>
  </>
  if (tab === 'security') return <>
    <div className="panel-heading"><div><h2>Bảo mật</h2><p>Thử cài đặt bảo mật với mật khẩu mẫu.</p></div></div>
    <div className="settings-form">
      <label className="setting-switch"><span><strong>Xác minh hai bước</strong><small>Lưu tùy chọn xác thực cho bản mô phỏng.</small></span>
        <input type="checkbox" role="switch" checked={preferences.security.twoFactor} onChange={e => {
          save({ security: { ...preferences.security, twoFactor: e.target.checked } }); reportSave('Đã lưu tùy chọn bảo mật.')
        }} /></label>
      <form onSubmit={submitSecurity} className="form-stack" onChange={() => setError('')} autoComplete="off">
        <label>Mật khẩu mẫu mới<input className="control" name="password" minLength={8} maxLength={100} type="password" autoComplete="new-password" required /></label>
        <label>Xác nhận mật khẩu mẫu<input className="control" name="confirm" minLength={8} maxLength={100} type="password" autoComplete="new-password" required /></label>
        {error && <p className="form-error" role="alert">{error}</p>}
        {preferences.security.passwordUpdatedAt && <p className="muted-text">Lần đổi mật khẩu mẫu gần nhất: {dateLabel(preferences.security.passwordUpdatedAt)}.</p>}
        <Button type="submit" className="button-primary">Đổi mật khẩu mẫu</Button>
      </form>
    </div>
  </>
  if (tab === 'notifications') return <>
    <div className="panel-heading"><div><h2>Thông báo</h2><p>Chọn thông báo hiển thị ở thanh trên.</p></div></div>
    <div className="settings-form">
      {([
        ['orderAlerts', 'Thông báo đơn hàng', 'Thông báo về đơn hàng mới đang chờ xử lý.'],
        ['messageAlerts', 'Thông báo tin nhắn', 'Thông báo về cuộc trò chuyện chưa đọc.'],
      ] as const).map(([key, title, description]) => <label className="setting-switch" key={key}>
        <span><strong>{title}</strong><small>{description}</small></span><input type="checkbox" role="switch" checked={preferences.notifications[key]}
          onChange={e => { save({ notifications: { ...preferences.notifications, [key]: e.target.checked } }); reportSave('Đã lưu cài đặt thông báo.') }} /></label>)}
    </div>
  </>
  return <>
    <div className="panel-heading"><div><h2>Giao diện</h2><p>Chọn giao diện cho trình duyệt này.</p></div></div>
    <fieldset className="settings-form theme-options"><legend className="sr-only">Chế độ màu</legend>
      {([{ key: 'light', title: 'Sáng', icon: Sun }, { key: 'dark', title: 'Tối', icon: Moon }, { key: 'system', title: 'Theo hệ thống', icon: Laptop }] as const)
        .map(({ key, title, icon: Icon }) => <label key={key} className="theme-option"><Icon size={23} /><span>{title}</span><input type="radio" name="theme" value={key}
          checked={key === preferences.theme} onChange={() => { save({ theme: key }); reportSave('Đã cập nhật giao diện.') }} /></label>)}
    </fieldset>
  </>
}
export default function Settings() {
  const [params, setParams] = useSearchParams()
  const tab = tabs.find(t => t.key === params.get('tab'))?.key ?? 'general'
  const id = useId()
  const choose = (key: Tab) => setParams(key === 'general' ? {} : { tab: key }, { replace: true })
  return <div className="page-stack">
    <Heading title="Cài đặt" description="Tùy chỉnh không gian quản trị 3DPrintHub." />
    <div className="settings-layout">
      <div className="surface settings-tabs" role="tablist" aria-label="Các mục cài đặt">
        {tabs.map(({ key, title, icon: Icon }, index) => <Button key={key} className="quiet-button" role="tab" id={id + key} aria-selected={tab === key}
          aria-controls={id + '-panel'} tabIndex={tab === key ? 0 : -1} onClick={() => choose(key)} onKeyDown={event => {
            const moves = { ArrowRight: (index + 1) % tabs.length, ArrowDown: (index + 1) % tabs.length,
              ArrowLeft: (index - 1 + tabs.length) % tabs.length, ArrowUp: (index - 1 + tabs.length) % tabs.length, Home: 0, End: tabs.length - 1 }
            const next = moves[event.key as keyof typeof moves]
            if (next === undefined) return
            event.preventDefault()
            choose(tabs[next].key)
            document.getElementById(id + tabs[next].key)?.focus()
          }}><Icon size={18} />{title}</Button>)}
      </div>
      <section className="surface settings-panel" role="tabpanel" id={id + '-panel'} aria-labelledby={id + tab}>
        <SettingsPanel tab={tab} key={tab} />
      </section>
    </div>
  </div>
}
