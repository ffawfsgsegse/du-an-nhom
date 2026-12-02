interface PhpHost {
  account: { name: string; email: string }
  assetsBase: string
  demo: boolean
  initialPath: string
  apiUrl: string
  liveUrl: string
  demoUrl: string
  storefrontUrl: string
  logout: { url: string; csrf: string }
  storageScope: string
}

const hostJson = document.getElementById('3dprinthub-admin-host')?.textContent
export const phpHost: PhpHost | null = hostJson ? JSON.parse(hostJson) as PhpHost : null

export const liveAdmin = phpHost !== null && !phpHost.demo

export function demoImageUrl(source: string) {
  return phpHost && /^\/product-\d+\.webp$/.test(source) ? phpHost.assetsBase + source : source
}
