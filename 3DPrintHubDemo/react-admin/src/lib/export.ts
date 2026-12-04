/** Quote values and neutralize spreadsheet formulas in user-editable fields. */
const csvField = (value: string | number) => {
  const raw = String(value)
  const safe = typeof value === 'string' && /^[\s]*[=+@-]|^[\r\n\t]/.test(raw) ? "'" + raw : raw
  return '"' + safe.replaceAll('"', '""') + '"'
}

export function exportCsv(name: string, rows: (string | number)[][]) {
  const text = '\uFEFF' + rows.map(row => row.map(csvField).join(',')).join('\r\n')
  const url = URL.createObjectURL(new Blob([text], { type: 'text/csv;charset=utf-8' }))
  const link = document.createElement('a')
  link.href = url
  link.download = name
  link.click()
  window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}
