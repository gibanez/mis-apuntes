<script setup>
import { nextTick, ref } from 'vue'
import MarkdownView from './MarkdownView.vue'

const props = defineProps({
  modelValue: { type: String, default: '' },
  rows: { type: Number, default: 8 },
  placeholder: { type: String, default: '' },
  maxlength: { type: [Number, String], default: undefined },
})

const emit = defineEmits(['update:modelValue'])

const inputRef = ref(null)
const preview = ref(false)

const tools = [
  { key: 'bold', label: 'B', title: 'Negrita: **texto**', className: 'is-bold' },
  { key: 'italic', label: 'I', title: 'Cursiva: *texto*', className: 'is-italic' },
  { key: 'strike', label: 'S', title: 'Tachado: ~~texto~~', className: 'is-strike' },
  { key: 'code', label: '{ }', title: 'Monoespacio: `texto` o bloque ```texto```' },
  { key: 'link', label: '🔗', title: 'Enlace: [texto](url)' },
  { key: 'bullet', label: '•', title: 'Lista: - texto' },
  { key: 'ordered', label: '1.', title: 'Lista numerada: 1. texto' },
  { key: 'quote', label: '❝', title: 'Cita: > texto' },
]

function textareaElement() {
  if (inputRef.value?.textarea) return inputRef.value.textarea
  return inputRef.value?.$el?.querySelector('textarea') || null
}

// Markdown delimiters must sit right next to the text they format: a closing
// marker preceded by a space is literal text, so keep surrounding whitespace
// outside the markers.
function splitSelection(selected, placeholder) {
  const match = selected.match(/^(\s*)([\s\S]*?)(\s*)$/)
  if (!match) return { leading: '', core: placeholder, trailing: '' }

  return { leading: match[1], core: match[2] || placeholder, trailing: match[3] }
}

function wrap(marker, placeholder, selected, start, end) {
  const { leading, core, trailing } = splitSelection(selected, placeholder)
  const value = leading + marker + core + marker + trailing
  const innerStart = start + leading.length + marker.length

  return { value, start: innerStart, end: innerStart + core.length }
}

function inlineCode(selected, start, end) {
  if (selected.includes('\n')) {
    const { leading, core, trailing } = splitSelection(selected, 'texto')
    const value = leading + '```\n' + core + '\n```' + trailing
    const innerStart = start + leading.length + 4

    return { value, start: innerStart, end: innerStart + core.length }
  }

  return wrap('`', 'texto', selected, start, end)
}

function link(selected, start, end) {
  const { leading, core, trailing } = splitSelection(selected, 'texto')
  const url = 'https://'
  const value = leading + '[' + core + '](' + url + ')' + trailing
  const urlStart = start + leading.length + core.length + 3

  return { value, start: urlStart, end: urlStart + url.length }
}

function linePrefix(kind, start, end, current) {
  const lineStart = current.lastIndexOf('\n', Math.max(0, start - 1)) + 1
  const found = current.indexOf('\n', end)
  const lineEnd = found === -1 ? current.length : found
  const lines = current.slice(lineStart, lineEnd).split('\n')
  const marker = kind === 'bullet' ? '- ' : kind === 'quote' ? '> ' : ''
  const already = lines.every((line) => (
    line.trim() === ''
    || (kind === 'ordered' ? /^\d+\.\s/.test(line) : line.startsWith(marker))
  ))

  const value = lines.map((line, index) => {
    if (already) {
      return kind === 'ordered' ? line.replace(/^\d+\.\s/, '') : line.slice(marker.length)
    }

    const prefix = kind === 'ordered' ? `${index + 1}. ` : marker
    return prefix + line
  }).join('\n')

  return { value, start: lineStart, end: lineStart + value.length }
}

async function applyTool(tool) {
  const element = textareaElement()
  if (!element || preview.value) return

  const current = props.modelValue
  const start = element.selectionStart
  const end = element.selectionEnd
  const selected = current.slice(start, end)

  let result
  if (tool.key === 'bold') result = wrap('**', 'texto', selected, start, end)
  else if (tool.key === 'italic') result = wrap('*', 'texto', selected, start, end)
  else if (tool.key === 'strike') result = wrap('~~', 'texto', selected, start, end)
  else if (tool.key === 'code') result = inlineCode(selected, start, end)
  else if (tool.key === 'link') result = link(selected, start, end)
  else result = linePrefix(tool.key, start, end, current)

  const next = current.slice(0, start) + result.value + current.slice(end)
  const limit = Number(props.maxlength)
  if (Number.isFinite(limit) && limit > 0 && next.length > limit) return

  emit('update:modelValue', next)
  await nextTick()
  element.focus()
  element.setSelectionRange(result.start, result.end)
}

function showPreview() {
  preview.value = true
}

function showEditor() {
  preview.value = false
  nextTick(() => textareaElement()?.focus())
}
</script>

<template>
  <div class="markdown-editor">
    <div class="markdown-editor__bar">
      <template v-if="!preview">
        <button
          v-for="tool in tools"
          :key="tool.key"
          type="button"
          class="markdown-editor__tool"
          :class="tool.className"
          :title="tool.title"
          :aria-label="tool.title"
          @click="applyTool(tool)"
        >{{ tool.label }}</button>
      </template>
      <div class="markdown-editor__mode">
        <button
          type="button"
          class="markdown-editor__tab"
          :class="{ active: !preview }"
          @click="showEditor"
        >Editar</button>
        <button
          type="button"
          class="markdown-editor__tab"
          :class="{ active: preview }"
          @click="showPreview"
        >Vista previa</button>
      </div>
    </div>

    <el-input
      v-show="!preview"
      ref="inputRef"
      :model-value="modelValue"
      type="textarea"
      :rows="rows"
      :placeholder="placeholder"
      :maxlength="maxlength"
      class="markdown-editor__input"
      @update:model-value="emit('update:modelValue', $event)"
    />
    <div v-if="preview" class="markdown-editor__preview">
      <MarkdownView :source="modelValue" empty-text="Todavía no escribiste contenido." />
    </div>
  </div>
</template>

<style scoped>
.markdown-editor {
  border: 1px solid var(--el-border-color);
  border-radius: 6px;
  overflow: hidden;
  background: var(--el-fill-color-blank);
}

.markdown-editor__bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px;
  padding: 6px;
  border-bottom: 1px solid var(--el-border-color-lighter);
  background: var(--el-fill-color-light);
}

.markdown-editor__tool {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 32px;
  height: 32px;
  padding: 0 6px;
  border: 1px solid transparent;
  border-radius: 4px;
  background: transparent;
  color: var(--el-text-color-regular);
  font-size: 14px;
  line-height: 1;
  cursor: pointer;
}

.markdown-editor__tool:hover {
  border-color: var(--el-border-color);
  background: var(--el-fill-color-blank);
  color: var(--el-color-primary);
}

.markdown-editor__tool.is-bold { font-weight: 700; }
.markdown-editor__tool.is-italic { font-style: italic; }
.markdown-editor__tool.is-strike { text-decoration: line-through; }

.markdown-editor__mode {
  display: flex;
  gap: 4px;
  margin-left: auto;
}

.markdown-editor__tab {
  padding: 4px 8px;
  border: 0;
  border-radius: 4px;
  background: transparent;
  color: var(--el-text-color-secondary);
  font-size: 12px;
  cursor: pointer;
}

.markdown-editor__tab.active {
  background: var(--el-fill-color-blank);
  color: var(--el-color-primary);
  box-shadow: 0 0 0 1px var(--el-border-color-lighter);
}

.markdown-editor__input :deep(.el-textarea__inner) {
  border: 0;
  border-radius: 0;
  box-shadow: none !important;
  resize: vertical;
  font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
  font-size: 13px;
  line-height: 1.6;
}

.markdown-editor__preview {
  min-height: 190px;
  padding: 12px;
}
</style>
