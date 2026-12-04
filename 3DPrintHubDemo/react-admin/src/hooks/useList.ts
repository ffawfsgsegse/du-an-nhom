import { useState } from 'react'

export function useList<T>(rows: readonly T[], pageSize = 10) {
  const [requestedPage, setPage] = useState(1)
  const pages = Math.max(1, Math.ceil(rows.length / pageSize))
  const page = Math.min(requestedPage, pages)
  const start = (page - 1) * pageSize
  return { page, pages, start, count: rows.length, pageSize, setPage, rows: rows.slice(start, start + pageSize) }
}
