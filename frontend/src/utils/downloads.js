// Shared browser helpers for downloading and sharing files/Markdown.

export function markdownFileName(file) {
  const base = String(file?.originalName || 'apunte').replace(/\.[^.]+$/, '') || 'apunte'
  return `${base}.md`
}

export function downloadBlob(content, filename, type = 'text/markdown;charset=utf-8') {
  const blob = new Blob([content], { type })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  document.body.appendChild(link)
  link.click()
  link.remove()
  window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}

export function downloadLink(url, filename) {
  const link = document.createElement('a')
  link.href = url
  link.download = filename || 'archivo'
  document.body.appendChild(link)
  link.click()
  link.remove()
}

export async function copyText(text) {
  try {
    if (navigator.clipboard?.writeText) {
      await navigator.clipboard.writeText(text)
      return true
    }
  } catch {
    // The browser may block the clipboard API; try the legacy selection below.
  }

  try {
    const helper = document.createElement('textarea')
    helper.value = text
    helper.setAttribute('readonly', '')
    helper.style.position = 'fixed'
    helper.style.opacity = '0'
    document.body.appendChild(helper)
    helper.select()
    const copied = document.execCommand('copy')
    document.body.removeChild(helper)
    return copied
  } catch {
    return false
  }
}
