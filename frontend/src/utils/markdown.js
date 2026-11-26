import DOMPurify from 'dompurify'
import { marked } from 'marked'

marked.setOptions({ gfm: true, breaks: true })

export function renderMarkdown(source) {
  if (!source || !String(source).trim()) return ''

  const html = marked.parse(String(source))

  return DOMPurify.sanitize(String(html), { USE_PROFILES: { html: true } })
}
