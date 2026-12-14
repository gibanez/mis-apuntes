// Turns Markdown source into readable plain text, dropping the formatting
// syntax. Used to copy a note without markers and to read it aloud.

const MERMAID_LANGUAGE = /^(?:mermaid|mmd)\b/i

/**
 * @param {string} source Markdown text.
 * @param {{ keepCode?: boolean }} [options] `keepCode` keeps the body of
 * non-mermaid code blocks as plain text (default true); mermaid diagrams are
 * always dropped because their DSL is not readable text.
 */
export function markdownToPlainText(source, options = {}) {
  const { keepCode = true } = options
  if (!source || !String(source).trim()) return ''

  const lines = String(source).replace(/\r\n?/g, '\n').split('\n')
  const output = []
  let fenceMarker = ''
  let fenceIsCode = true

  for (const line of lines) {
    const fence = line.match(/^\s{0,3}(`{3,}|~{3,})\s*([^\s`]*)/)

    if (fence) {
      if (!fenceMarker) {
        fenceMarker = fence[1][0]
        fenceIsCode = !MERMAID_LANGUAGE.test(fence[2] || '')
      } else if (fence[1][0] === fenceMarker) {
        fenceMarker = ''
        fenceIsCode = true
      }
      continue
    }

    if (fenceMarker) {
      if (fenceIsCode && keepCode) output.push(line.trimEnd())
      continue
    }

    output.push(stripLine(line))
  }

  return tidy(output)
}

function stripLine(line) {
  let out = String(line).trimEnd()
  if (!out.trim()) return ''

  // Horizontal rules.
  if (/^\s{0,3}([-*_])(?:\s*\1){2,}\s*$/.test(out)) return ''

  // Table alignment row: | --- | :---: |
  if (/^\s*\|?(?:\s*:?-{2,}:?\s*\|)+\s*:?-{2,}:?\s*\|?\s*$/.test(out)) return ''

  // Table row: join the cells with a comma so it reads as a sentence.
  if (out.trim().startsWith('|') && out.includes('|')) {
    const cells = out
      .split('|')
      .map((cell) => cell.trim())
      .filter((cell) => cell.length > 0)
    if (cells.length) out = cells.join(', ')
  }

  // Headings.
  out = out.replace(/^\s{0,3}#{1,6}\s+/, '')

  // Blockquote markers, including nested ones.
  out = out.replace(/^(\s*>\s?)+/, '')

  // List bullets, ordered list numbers and task checkboxes.
  out = out.replace(/^\s*(?:[-*+]|\d+[.)])\s+(?:\[[ xX]\]\s+)?/, '')

  // Images before links: ![alt](url) -> alt.
  out = out.replace(/!\[([^\]]*)\]\([^)]*\)/g, '$1')

  // Links: [text](url) -> text and [text][ref] -> text.
  out = out.replace(/\[([^\]]*)\]\([^)]*\)/g, '$1')
  out = out.replace(/\[([^\]]*)\]\[[^\]]*\]/g, '$1')

  // Footnote references.
  out = out.replace(/\[\^[^\]]*\]/g, '')

  // Inline code and strikethrough.
  out = out.replace(/`([^`]*)`/g, '$1')
  out = out.replace(/~~([^~]+)~~/g, '$1')

  // Bold and italic markers, repeated to unwrap nested emphasis.
  for (let i = 0; i < 2; i += 1) {
    out = out.replace(/(\*\*|__)(.*?)\1/g, '$2')
    out = out.replace(/(^|[^\w*])\*(?!\s)([^*\n]+?)\*(?=$|[^\w*])/g, '$1$2')
    out = out.replace(/(^|[^\w_])_(?!\s)([^_\n]+?)_(?=$|[^\w_])/g, '$1$2')
  }

  // Inline HTML tags and bare URLs written with angle brackets.
  out = out.replace(/<[^>]+>/g, '')
  out = decodeEntities(out)

  // Escaped punctuation: \* -> *.
  out = out.replace(/\\([\\`*_{}[\]()#+\-.!>~|])/g, '$1')

  return out.replace(/[ \t]{2,}/g, ' ').trim()
}

function tidy(lines) {
  const cleaned = lines.map((line) => line.replace(/\s+$/, ''))
  const output = []
  for (const line of cleaned) {
    if (!line.trim()) {
      if (!output.length || !output[output.length - 1]) continue
      output.push('')
      continue
    }
    output.push(line)
  }
  while (output.length && !output[output.length - 1]) output.pop()
  return output.join('\n')
}

function decodeEntities(text) {
  return text
    .replace(/&nbsp;/gi, ' ')
    .replace(/&amp;/gi, '&')
    .replace(/&lt;/gi, '<')
    .replace(/&gt;/gi, '>')
    .replace(/&quot;/gi, '"')
    .replace(/&#39;|&apos;/gi, "'")
}
