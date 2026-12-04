import { useEffect, useState } from 'react'
import { liveError, liveRead } from '../lib/liveAdmin'

interface Result<T> { url: string; revision: number; data?: T; error?: string }

export function useLiveResource<T>(url: string) {
  const [revision, setRevision] = useState(0)
  const [result, setResult] = useState<Result<T>>()
  useEffect(() => {
    if (!url) return
    const controller = new AbortController()
    liveRead<T>(url, controller.signal).then(
      data => { if (!controller.signal.aborted) setResult({ url, revision, data }) },
      error => { if (!controller.signal.aborted) setResult({ url, revision, error: liveError(error) }) },
    )
    return () => controller.abort()
  }, [url, revision])
  // Giữ dữ liệu hiện có khi làm mới nền trên cùng URL để tránh nhấp nháy lúc cập nhật thời gian thực.
  const sameUrl = result?.url === url ? result : undefined
  const settled = sameUrl && sameUrl.revision === revision
  return {
    data: sameUrl?.data,
    error: sameUrl?.error,
    loading: Boolean(url) && !sameUrl,
    refreshing: Boolean(url) && Boolean(sameUrl) && !settled,
    reload: () => setRevision(n => n + 1),
  }
}
