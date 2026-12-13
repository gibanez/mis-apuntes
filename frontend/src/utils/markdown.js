import DOMPurify from 'dompurify'
import { marked } from 'marked'

marked.setOptions({ gfm: true, breaks: true })

export function renderMarkdown(source) {
  if (!source || !String(source).trim()) return ''

  let html = String(marked.parse(String(source)))

  // A ```mermaid fence becomes a <div class="mermaid"> so mermaid.run()
  // can render it as SVG instead of showing the raw code block.
  html = html.replace(
    /<pre><code class="language-mermaid">([\s\S]*?)<\/code><\/pre>/g,
    '<div class="mermaid">$1</div>'
  )

  return DOMPurify.sanitize(html, { USE_PROFILES: { html: true } })
}
