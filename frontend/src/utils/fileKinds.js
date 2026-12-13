// Classifies a subject file by MIME/extension so every listing can show the
// same icon + chip instead of a generic document icon.

const KINDS = {
  pdf: { label: 'PDF', icon: 'Document' },
  word: { label: 'Word', icon: 'DocumentCopy' },
  excel: { label: 'Excel', icon: 'Grid' },
  powerpoint: { label: 'PowerPoint', icon: 'DataBoard' },
  image: { label: 'Imagen', icon: 'Picture' },
  audio: { label: 'Audio', icon: 'Headset' },
  video: { label: 'Video', icon: 'VideoCamera' },
  markdown: { label: 'Markdown', icon: 'Memo' },
  text: { label: 'Texto', icon: 'Notebook' },
  zip: { label: 'ZIP', icon: 'Box' },
  other: { label: 'Archivo', icon: 'Files' },
}

const EXTENSIONS = {
  pdf: 'pdf',
  word: ['doc', 'docx', 'odt', 'rtf'],
  excel: ['xls', 'xlsx', 'ods', 'csv'],
  powerpoint: ['ppt', 'pptx', 'odp'],
  image: ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'svg', 'heic'],
  audio: ['mp3', 'm4a', 'wav', 'ogg', 'webm', 'aac'],
  video: ['mp4', 'mov', 'mkv', 'avi'],
  markdown: ['md', 'markdown'],
  text: ['txt', 'log'],
  zip: ['zip', 'rar', '7z', 'tar', 'gz'],
}

function extensionOf(name) {
  const value = String(name || '').toLowerCase()
  const dot = value.lastIndexOf('.')
  return dot === -1 ? '' : value.slice(dot + 1)
}

function kindFromExtension(extension) {
  const found = Object.entries(EXTENSIONS).find(([, list]) => (
    Array.isArray(list) ? list.includes(extension) : list === extension
  ))

  return found ? found[0] : ''
}

export function fileKind(file) {
  const mime = String(file?.mimeType || file?.type || '').toLowerCase()
  const extension = extensionOf(file?.originalName || file?.name)

  if (mime === 'application/pdf') return 'pdf'
  if (mime.includes('wordprocessingml') || mime === 'application/msword') return 'word'
  if (mime.includes('spreadsheetml') || mime === 'application/vnd.ms-excel') return 'excel'
  if (mime.includes('presentationml') || mime === 'application/vnd.ms-powerpoint') return 'powerpoint'
  if (mime.startsWith('image/')) return 'image'
  if (mime.startsWith('audio/')) return 'audio'
  if (mime.startsWith('video/')) return 'video'
  if (mime === 'text/markdown' || mime === 'text/x-markdown') return 'markdown'
  if (mime === 'text/csv') return 'excel'
  if (mime.startsWith('text/')) {
    // Servers detect a .md file as text/plain: the extension is the only hint.
    return extension === 'md' || extension === 'markdown' ? 'markdown' : 'text'
  }
  if (mime === 'application/zip' || mime.includes('compressed') || mime.includes('archive')) return 'zip'

  const byExtension = kindFromExtension(extension)
  if (byExtension) return byExtension

  return 'other'
}

export function fileKindMeta(file) {
  const key = fileKind(file)
  return { key, ...(KINDS[key] || KINDS.other) }
}
