import { Laptop, Moon, Sun } from 'lucide-react'
import { Heading } from '../components/common/ui'
import { useAdmin, useToasts } from '../store/useAdmin'

export default function LiveSettings() {
  const current = useAdmin(s=>s.preferences.theme)
  const update = useAdmin(s=>s.updatePreferences)
  const show = useToasts(s=>s.show)
  return <div className="page-stack">
    <Heading title="Cài đặt giao diện" description="Chọn chế độ màu cho khu quản trị trên trình duyệt này." />
    <section className="surface settings-panel">
      <div className="panel-heading"><h2>Chế độ màu</h2></div>
      <fieldset className="settings-form theme-options">
        <legend className="sr-only">Chế độ màu</legend>
        {([{ key:'light', label:'Sáng', icon:Sun }, { key:'dark', label:'Tối', icon:Moon }, { key:'system', label:'Theo hệ thống', icon:Laptop }] as const)
          .map(({key,label,icon:Icon})=><label className="theme-option" key={key}><Icon size={23} /><span>{label}</span>
            <input name="theme" type="radio" checked={current === key} onChange={()=>{update({theme:key});show('Đã cập nhật giao diện.')}} />
          </label>)}
      </fieldset>
    </section>
  </div>
}
