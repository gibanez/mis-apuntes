export async function renderMermaid(container) {
  if (!container || typeof container.querySelector !== 'function') return

  const blocks = container.querySelectorAll('.mermaid')
  if (!blocks.length) return

  const mermaid = await import('mermaid')
  mermaid.initialize({ startOnLoad: false })
  mermaid.run({ nodes: Array.from(blocks) })
}
