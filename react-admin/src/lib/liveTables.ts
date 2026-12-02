import type { Cell, DataRow, ListOptions } from './liveAdmin'
import { dong, liveDate } from './liveAdmin'

type Option = [string, string]
type Field = { key: string; label: string; type?: 'text' | 'email' | 'tel' | 'password' | 'number' | 'file' | 'textarea' | 'select'; required?: boolean; options?: Option[]; min?: number; max?: number; maxLength?: number }
type Column = [string, string, ((value: Cell | undefined, row: DataRow) => string)?]
export type LiveView = 'products' | 'categories' | 'orders' | 'customers' | 'vendors' | 'payouts' | 'wallet-withdrawals' | 'settlements'
type Form = { action: string; fields: (options: ListOptions, row?: DataRow) => Field[] }
interface Table { title: string; description: string; columns: Column[]; statuses?: Option[]; form?: Form; remove?: string; actionPrefix?: string }

const productStatuses: Option[] = [['pending','Chờ duyệt'],['active','Đang bán'],['hidden','Đã ẩn']]
const userStatuses: Option[] = [['1','Hoạt động'],['0','Đã khóa']]
const categoryStatuses: Option[] = [['active','Hiển thị'],['hidden','Đang ẩn']]
const vendorStatuses: Option[] = [['pending','Chờ duyệt'],['approved','Đã duyệt'],['rejected','Từ chối']]
const financeStatuses: Option[] = [['pending','Chờ xử lý'],['processing','Đang xử lý'],['paid','Đã chi trả'],['rejected','Từ chối']]
export const orderStatusesLive: Option[] = [['pending','Chờ xác nhận'],['printing','Đang sản xuất'],['shipping','Đang giao hàng'],['completed','Hoàn tất'],['cancelled','Đã hủy']]
export const roleLabels: Option[] = [['client','Khách hàng'],['vendor','Người bán'],['admin','Quản trị viên']]
export const payLabels: Option[] = [['cod','COD'],['banking','Chuyển khoản'],['wallet','Ví điện tử']]
export const statusName = (options: Option[], key: Cell | undefined) => options.find(([code]) => code === String(key))?.[1] ?? '—'
const statusColumn = (key: string, options: Option[]): Column => [key, 'Trạng thái', value => statusName(options, value)]
const opts = (rows: DataRow[], key = 'name'): Option[] => rows.map(row => [String(row.id), String(row[key])])
const field = (key: string, label: string, rest: Partial<Field> = {}): Field => ({ key, label, ...rest })
const select = (key: string, label: string, options: Option[]): Field => field(key, label, { type:'select', required:true, options })

export const tables: Record<LiveView, Table> = {
  products: {
    title:'Sản phẩm', description:'Quản lý danh mục, giá bán, tồn kho và duyệt sản phẩm.',
    columns:[['name','Tên sản phẩm'],['shop_name','Gian hàng'],['category_name','Danh mục'],['price','Giá', dong],['stock','Tồn kho'],statusColumn('status',productStatuses)],
    statuses:[...productStatuses,['trash','Thùng rác']], remove:'admin_product_delete',
    form:{ action:'admin_product_save', fields: options => [
      field('name','Tên sản phẩm',{required:true,maxLength:200}),
      select('vendor_id','Gian hàng',opts(options.vendors)),
      select('category_id','Danh mục',opts(options.categories)),
      select('material_id','Vật liệu',opts(options.materials)),
      field('price','Giá (VND)',{type:'number',required:true,min:1000,max:1000000000}),
      field('stock','Tồn kho',{type:'number',required:true,min:0,max:100000}),
      select('status','Trạng thái',productStatuses),
      field('dimensions','Kích thước',{maxLength:100}),
      field('shipping_weight_grams','Khối lượng gói hàng (g)',{type:'number',min:1,max:100000}),
      ...['length','width','height'].map((part,i) => field('shipping_'+part+'_cm',['Dài gói (cm)','Rộng gói (cm)','Cao gói (cm)'][i],{type:'number',min:1,max:300})),
      field('image','Ảnh sản phẩm',{type:'file'}),
    ]},
  },
  categories: {
    title:'Danh mục', description:'Tổ chức sản phẩm theo nhóm và kiểm soát hiển thị.',
    columns:[['name','Tên danh mục'],['slug','Đường dẫn'],['product_count','Sản phẩm'],['status','Trạng thái', value => Number(value) ? 'Hiển thị' : 'Đang ẩn']],
    statuses:categoryStatuses, remove:'admin_category_delete',
    form:{ action:'admin_category_save', fields: () => [
      field('name','Tên danh mục',{required:true,maxLength:120}), field('slug','Đường dẫn',{maxLength:150}),
      select('status','Trạng thái',[['1','Hiển thị'],['0','Đang ẩn']]), field('description','Mô tả',{type:'textarea',maxLength:2000}),
    ]},
  },
  orders: {
    title:'Đơn hàng', description:'Tra cứu đơn, thông tin giao hàng và xuất danh sách CSV.',
    columns:[['order_code','Mã đơn'],['customer_name','Khách hàng'],['shop_name','Gian hàng'],
      ['created_at','Ngày đặt',liveDate],statusColumn('order_status',orderStatusesLive),['total_amount','Tổng tiền',dong]],
    statuses:orderStatusesLive,
  },
  customers: {
    title:'Tài khoản', description:'Quản lý khách hàng, người bán và tài khoản quản trị.',
    columns:[['full_name','Họ và tên'],['email','Email'],['role','Vai trò',v=>statusName(roleLabels,v)],['order_count','Đơn hàng'],['total_spend','Tổng chi tiêu',dong],statusColumn('status',userStatuses)],
    statuses:[['active','Hoạt động'],['locked','Đã khóa']], remove:'admin_user_delete',
    form:{ action:'admin_user_save', fields: (_options,row) => [
      field('full_name','Họ và tên',{required:true,maxLength:100}),
      field('email','Email',{type:'email',required:true,maxLength:120}),
      field('phone','Số điện thoại',{type:'tel',maxLength:30}),
      select('role','Vai trò',row?.role === 'admin' ? roleLabels : roleLabels.slice(0,2)), select('status','Trạng thái',userStatuses),
      field('password',row ? 'Mật khẩu mới (nếu cần)' : 'Mật khẩu',{type:'password',required:!row,maxLength:128}),
    ]},
  },
  vendors: {
    title:'Gian hàng', description:'Duyệt và cập nhật hồ sơ các gian hàng in 3D.',
    columns:[['shop_name','Tên gian hàng'],['full_name','Chủ gian hàng'],['address','Địa chỉ'],['product_count','Sản phẩm'],statusColumn('status',vendorStatuses)],
    statuses:vendorStatuses, remove:'admin_vendor_delete',
    form:{ action:'admin_vendor_save', fields: (options,row) => [
      ...(!row ? [select('user_id','Chủ gian hàng',opts(options.eligible,'full_name'))] : []),
      field('shop_name','Tên gian hàng',{required:true,maxLength:120}),
      field('address','Địa chỉ',{required:true,maxLength:255}),
      field('printer_capacity','Công suất in',{type:'textarea',maxLength:1000}),
      field('bank_name','Ngân hàng',{maxLength:100}), field('bank_account','Số tài khoản',{maxLength:30}),
      field('bank_account_holder','Chủ tài khoản',{maxLength:120}), select('status','Trạng thái',vendorStatuses),
    ]},
  },
  payouts: {
    title:'Chi trả gian hàng', description:'Tiếp nhận yêu cầu rút doanh thu của các gian hàng.',
    columns:[['shop_name','Gian hàng'],['amount','Số tiền',dong],['transfer_amount','Thực nhận',dong],statusColumn('status',financeStatuses),
      ['bank_account','Tài khoản nhận',(v,row)=>v ? [row.bank_name,v,row.bank_holder].filter(Boolean).join(' · ') : 'Hiển thị sau khi nhận xử lý']],
    statuses:financeStatuses, actionPrefix:'admin_payout',
  },
  'wallet-withdrawals': {
    title:'Rút ví khách hàng', description:'Xử lý yêu cầu rút tiền từ ví khách hàng.',
    columns:[['full_name','Khách hàng'],['amount','Số tiền',dong],['transfer_amount','Thực nhận',dong],statusColumn('status',financeStatuses),
      ['bank_account','Tài khoản nhận',(v,row)=>v ? [row.bank_name,v,row.bank_holder].filter(Boolean).join(' · ') : 'Hiển thị sau khi nhận xử lý']],
    statuses:financeStatuses, actionPrefix:'admin_wallet_withdraw',
  },
  settlements: {
    title:'Đối soát đơn hàng', description:'Ghi nhận mã đối soát cho đơn COD và đơn thanh toán ví đã hoàn tất.',
    columns:[['order_code','Mã đơn'],['shop_name','Gian hàng'],['payment_method','Thanh toán', v=>statusName(payLabels,v)],['total_amount','Số tiền',dong]],
  },
}
