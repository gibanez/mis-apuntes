export function markdownLabel(status, isAudio = false) {
  if (status === 'pending') return isAudio ? 'Transcripción en cola' : 'Markdown en cola'
  if (status === 'processing') return isAudio ? 'Transcribiendo…' : 'Generando Markdown…'
  if (status === 'done') return isAudio ? 'Transcripción lista' : 'Markdown listo'
  if (status === 'failed') return isAudio ? 'Transcripción con error' : 'Markdown con error'

  return ''
}

export function markdownTagType(status) {
  if (status === 'done') return 'success'
  if (status === 'failed') return 'danger'
  if (status === 'processing') return 'primary'

  return 'warning'
}
