export function markdownLabel(status) {
  if (status === 'pending') return 'Markdown en cola'
  if (status === 'processing') return 'Generando Markdown…'
  if (status === 'done') return 'Markdown listo'
  if (status === 'failed') return 'Markdown con error'

  return ''
}

export function markdownTagType(status) {
  if (status === 'done') return 'success'
  if (status === 'failed') return 'danger'
  if (status === 'processing') return 'primary'

  return 'warning'
}
