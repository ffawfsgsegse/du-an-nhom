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
  const current = result?.url === url && result.revision === revision ? result : undefined
  return { data: current?.data, error: current?.error, loading: Boolean(url) && !current, reload: () => setRevision(n => n + 1) }
}
