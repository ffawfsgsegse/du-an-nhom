import { access, rm } from 'node:fs/promises'

const assets = new URL('../../assets/admin-react/', import.meta.url)
await access(new URL('.vite/manifest.json', assets))
// PHP là điểm vào của bảng quản trị tích hợp.
await rm(new URL('index.html', assets))
await rm(new URL('_redirects', assets), { force: true })
