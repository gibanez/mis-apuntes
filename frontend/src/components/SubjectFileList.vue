<script setup>
import { computed, onUnmounted, ref, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import http, { mediaUrl } from '../api/http'
import MarkdownView from './MarkdownView.vue'
import { formatBytes, isAudioFile } from '../utils/audio'
import { markdownLabel, markdownTagType } from '../utils/fileStatus'
import { fileKindMeta } from '../utils/fileKinds'
import { copyText, downloadBlob, downloadLink, markdownFileName } from '../utils/downloads'

const props = defineProps({
  files: { type: Array, default: () => [] },
  // Inside a section the file belongs to the subject: removing only detaches it.
  deletable: { type: Boolean, default: true },
  removable: { type: Boolean, default: false },
  removeLabel: { type: String, default: 'Quitar de la sección' },
  emptyText: { type: String, default: '' },
})

const emit = defineEmits(['refresh', 'remove'])

const POLL_INTERVAL_MS = 12000
const MAX_POLL_TICKS = 20

const originalVisible = ref(false)
const activeOriginal = ref(null)
const markdownVisible = ref(false)
const activeMarkdown = ref(null)
const busyId = ref('')
const busyAction = ref('')

let pollTimer = null
let pollInFlight = false
let pollTicks = 0

const pendingMarkdown = computed(() => props.files.some((file) => (
  file.aiMarkdownStatus === 'pending' || file.aiMarkdownStatus === 'processing'
)))

const activeOriginalKind = computed(() => {
  const file = activeOriginal.value
  if (!file) return ''
  const mime = String(file.mimeType || '').toLowerCase()
  if (mime.startsWith('image/')) return 'image'
  if (mime.startsWith('audio/')) return 'audio'
  if (mime.startsWith('video/')) return 'video'
  if (mime === 'application/pdf') return 'pdf'
  // A Word (or any converted file) previews through its generated PDF.
  if (file.pdfUrl) return 'pdf'
  return ''
})

const activeOriginalSrc = computed(() => {
  const file = activeOriginal.value
  if (!file) return ''
  if (activeOriginalKind.value === 'pdf' && file.pdfUrl) return mediaUrl(file.pdfUrl)
  return mediaUrl(file.url)
})

function kindOf(file) {
  return fileKindMeta(file)
}

function statusLabel(file) {
  return markdownLabel(file.aiMarkdownStatus, isAudioFile(file))
}

function isPending(file) {
  return file.aiMarkdownStatus === 'pending' || file.aiMarkdownStatus === 'processing'
}

function markdownLinkLabel(file) {
  return isAudioFile(file) ? 'Ver transcripción' : 'Ver Markdown'
}

function markdownDownloadLabel(file) {
  return isAudioFile(file) ? 'Descargar transcripción' : 'Descargar MD'
}

function markdownActionLabel(file) {
  const audio = isAudioFile(file)
  if (file.aiMarkdown) return audio ? 'Repetir transcripción' : 'Regenerar Markdown'
  if (file.aiMarkdownStatus === 'failed') {
    return audio ? 'Reintentar transcripción' : 'Reintentar Markdown'
  }

  return audio ? 'Transcribir' : 'Generar Markdown'
}

function openOriginal(file) {
  activeOriginal.value = file
  originalVisible.value = true
}

function openMarkdown(file) {
  if (!file?.aiMarkdown) return
  activeMarkdown.value = file
  markdownVisible.value = true
}

function openPdf(file) {
  if (!file?.pdfUrl) return
  window.open(mediaUrl(file.pdfUrl), '_blank', 'noopener')
}

function downloadFile(file) {
  downloadLink(mediaUrl(file.url), file.originalName || 'archivo')
}

function downloadMarkdown(file) {
  if (!file?.aiMarkdown) return
  downloadBlob(file.aiMarkdown, markdownFileName(file))
}

async function shareLink(file) {
  if (!file?.url) return

  const url = new URL(mediaUrl(file.url), window.location.href).href
  const title = file.originalName || 'Archivo'

  if (navigator.share) {
    try {
      await navigator.share({ title, url })
      return
    } catch (error) {
      if (error && error.name === 'AbortError') return
    }
  }

  if (await copyText(url)) {
    ElMessage.success('Enlace copiado al portapapeles.')
    return
  }

  try {
    await ElMessageBox.prompt('Copiá el enlace para compartirlo.', 'Compartir archivo', {
      inputValue: url,
      confirmButtonText: 'Listo',
      cancelButtonText: 'Cerrar',
    })
  } catch {
    // El usuario cerró el diálogo de fallback.
  }
}

async function shareMarkdown(file) {
  if (!file?.aiMarkdown) return

  const title = `${file.originalName || 'Archivo'} · Markdown`
  const text = String(file.aiMarkdown)

  if (navigator.share) {
    try {
      await navigator.share({ title, text })
      return
    } catch (error) {
      if (error && error.name === 'AbortError') return
    }
  }

  if (await copyText(text)) {
    ElMessage.success('Markdown copiado al portapapeles.')
    return
  }

  try {
    await ElMessageBox.prompt('Copiá el texto para compartirlo.', 'Compartir Markdown', {
      inputType: 'textarea',
      inputValue: text,
      confirmButtonText: 'Listo',
      cancelButtonText: 'Cerrar',
      customClass: 'note-title-dialog',
    })
  } catch {
    // El usuario cerró el diálogo de fallback.
  }
}

function stopPolling() {
  if (pollTimer !== null) {
    clearInterval(pollTimer)
    pollTimer = null
  }
}

async function runPendingTasks() {
  if (pollInFlight) return
  if (!pendingMarkdown.value || pollTicks >= MAX_POLL_TICKS) {
    stopPolling()
    return
  }

  pollInFlight = true
  pollTicks += 1

  try {
    await http.post('/api/ai/tasks/process', { limit: 3 })
    emit('refresh')
  } catch (error) {
    stopPolling()
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo procesar la cola de IA.')
  } finally {
    pollInFlight = false
  }
}

function startPolling() {
  if (!pendingMarkdown.value || pollTicks >= MAX_POLL_TICKS) return
  if (pollTimer === null) pollTimer = setInterval(runPendingTasks, POLL_INTERVAL_MS)
  void runPendingTasks()
}

async function regenerateMarkdown(file) {
  busyId.value = file.id
  busyAction.value = 'markdown'

  try {
    await http.post(
      `/api/subjects/${encodeURIComponent(file.subjectId)}/files/${encodeURIComponent(file.id)}/markdown`,
    )
    ElMessage.success(isAudioFile(file)
      ? 'Transcripción en cola. Se genera en segundo plano.'
      : 'Markdown en cola. Se genera en segundo plano.')
    emit('refresh')
    pollTicks = 0
    startPolling()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo encolar el Markdown.')
  } finally {
    busyId.value = ''
    busyAction.value = ''
  }
}

async function extractText(file) {
  busyId.value = file.id
  busyAction.value = 'ocr'

  try {
    await http.post(
      `/api/subjects/${encodeURIComponent(file.subjectId)}/files/${encodeURIComponent(file.id)}/ocr`,
    )
    ElMessage.success('Texto extraído del archivo.')
    emit('refresh')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo extraer el texto.')
  } finally {
    busyId.value = ''
    busyAction.value = ''
  }
}

async function removeFile(file) {
  try {
    await ElMessageBox.confirm(`¿Borrar el archivo “${file.originalName}”?`, 'Confirmar', {
      confirmButtonText: 'Borrar',
      cancelButtonText: 'Cancelar',
      type: 'warning',
    })
  } catch {
    return
  }

  busyId.value = file.id
  busyAction.value = 'delete'

  try {
    await http.delete(
      `/api/subjects/${encodeURIComponent(file.subjectId)}/files/${encodeURIComponent(file.id)}`,
    )
    ElMessage.success('Archivo borrado.')
    emit('refresh')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar el archivo.')
  } finally {
    busyId.value = ''
    busyAction.value = ''
  }
}

async function onCommand(command, file) {
  switch (command) {
    case 'pdf':
      openPdf(file)
      break
    case 'download':
      downloadFile(file)
      break
    case 'share':
      await shareLink(file)
      break
    case 'markdown-generate':
      await regenerateMarkdown(file)
      break
    case 'ocr':
      await extractText(file)
      break
    case 'remove':
      emit('remove', file)
      break
    case 'delete':
      await removeFile(file)
      break
    default:
      break
  }
}

watch(pendingMarkdown, (pending) => {
  if (pending) {
    startPolling()
  } else {
    stopPolling()
    pollTicks = 0
  }
}, { immediate: true })

onUnmounted(stopPolling)
</script>

<template>
  <div v-if="files.length" class="file-list-wrap">
    <ul class="file-list">
      <li v-for="file in files" :key="file.id" class="file-item">
        <div class="file-item-head">
          <button
            type="button"
            class="file-item-open"
            :aria-label="`Abrir ${file.originalName}`"
            @click="openOriginal(file)"
          >
            <span class="file-kind" :class="`file-kind--${kindOf(file).key}`">
              <el-icon><component :is="kindOf(file).icon" /></el-icon>
            </span>

            <span class="file-item-main">
              <span class="file-item-name">{{ file.originalName }}</span>
              <span class="file-item-meta">
                <span class="file-kind-chip" :class="`file-kind-chip--${kindOf(file).key}`">
                  {{ kindOf(file).label }}
                </span>
                <span class="file-item-size">{{ formatBytes(file.sizeBytes) }}</span>
                <el-tag
                  v-if="statusLabel(file)"
                  size="small"
                  effect="light"
                  :type="markdownTagType(file.aiMarkdownStatus)"
                >
                  {{ statusLabel(file) }}
                </el-tag>
              </span>
              <span v-if="file.aiMarkdownError" class="file-item-error">
                {{ file.aiMarkdownError }}
              </span>
            </span>
          </button>

          <el-dropdown
            trigger="click"
            placement="bottom-end"
            class="file-item-menu"
            @command="onCommand($event, file)"
          >
            <el-button
              text
              circle
              class="file-item-menu-button"
              :aria-label="`Acciones de ${file.originalName}`"
            >
              <el-icon><MoreFilled /></el-icon>
            </el-button>

            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item v-if="file.pdfUrl" command="pdf">
                  <el-icon><Document /></el-icon>
                  Ver PDF
                </el-dropdown-item>
                <el-dropdown-item command="download">
                  <el-icon><Download /></el-icon>
                  Descargar
                </el-dropdown-item>
                <el-dropdown-item command="share">
                  <el-icon><Share /></el-icon>
                  Compartir
                </el-dropdown-item>
                <el-dropdown-item
                  command="markdown-generate"
                  :divided="true"
                  :disabled="isPending(file) || (busyId === file.id && busyAction === 'markdown')"
                >
                  <el-icon><Refresh /></el-icon>
                  {{ markdownActionLabel(file) }}
                </el-dropdown-item>
                <el-dropdown-item
                  v-if="kindOf(file).key === 'image'"
                  command="ocr"
                  :disabled="busyId === file.id && busyAction === 'ocr'"
                >
                  <el-icon><DocumentChecked /></el-icon>
                  {{ file.ocrText ? 'Repetir OCR' : 'Extraer texto' }}
                </el-dropdown-item>
                <el-dropdown-item
                  v-if="removable"
                  command="remove"
                  :divided="true"
                >
                  <el-icon><Remove /></el-icon>
                  {{ removeLabel }}
                </el-dropdown-item>
                <el-dropdown-item
                  v-if="deletable"
                  command="delete"
                  :divided="!removable"
                  :disabled="busyId === file.id && busyAction === 'delete'"
                >
                  <el-icon><Delete /></el-icon>
                  Borrar archivo
                </el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>

        <div class="file-item-actions">
          <el-button
            class="file-item-action"
            size="small"
            :title="`Ver el original de ${file.originalName}`"
            @click="openOriginal(file)"
          >
            <el-icon><View /></el-icon>
            <span>Ver original</span>
          </el-button>
          <el-button
            class="file-item-action"
            size="small"
            :disabled="!file.aiMarkdown"
            :title="file.aiMarkdown
              ? `${markdownLinkLabel(file)} de ${file.originalName}`
              : (isPending(file)
                ? 'Se está generando: esperá unos segundos.'
                : 'Todavía no hay Markdown generado.')"
            @click="openMarkdown(file)"
          >
            <el-icon><Reading /></el-icon>
            <span>Ver MD</span>
          </el-button>
        </div>
      </li>
    </ul>

    <p v-if="emptyText && !files.length" class="empty-hint">{{ emptyText }}</p>

    <el-dialog
      v-model="originalVisible"
      :title="`Original · ${activeOriginal?.originalName || 'archivo'}`"
      width="90vw"
      top="5vh"
      class="original-file-dialog wide-dialog"
    >
      <div class="original-file-preview">
        <img
          v-if="activeOriginalKind === 'image'"
          :src="activeOriginalSrc"
          :alt="activeOriginal?.originalName"
        />
        <audio
          v-else-if="activeOriginalKind === 'audio'"
          :src="activeOriginalSrc"
          controls
        />
        <video
          v-else-if="activeOriginalKind === 'video'"
          :src="activeOriginalSrc"
          controls
        />
        <iframe
          v-else-if="activeOriginalKind === 'pdf'"
          :src="activeOriginalSrc"
          :title="activeOriginal?.originalName"
        />
        <p v-else class="empty-hint">
          Este tipo de archivo no se puede previsualizar: usá “Descargar” para abrirlo.
        </p>
      </div>
      <template #footer>
        <div class="dialog-footer">
          <el-button @click="originalVisible = false">Cerrar</el-button>
          <el-button @click="shareLink(activeOriginal)">Compartir</el-button>
          <el-button type="primary" @click="downloadFile(activeOriginal)">
            Descargar
          </el-button>
        </div>
      </template>
    </el-dialog>

    <el-dialog
      v-model="markdownVisible"
      :title="`${isAudioFile(activeMarkdown) ? 'Transcripción' : 'Markdown'} · ${activeMarkdown?.originalName || 'archivo'}`"
      width="90vw"
      top="5vh"
      class="markdown-dialog wide-dialog"
    >
      <MarkdownView
        :source="activeMarkdown?.aiMarkdown || ''"
        empty-text="Este archivo todavía no tiene Markdown generado."
      />
      <template #footer>
        <div class="dialog-footer">
          <el-button @click="markdownVisible = false">Cerrar</el-button>
          <el-button @click="shareMarkdown(activeMarkdown)">Compartir</el-button>
          <el-button type="primary" @click="downloadMarkdown(activeMarkdown)">
            {{ markdownDownloadLabel(activeMarkdown) }}
          </el-button>
        </div>
      </template>
    </el-dialog>
  </div>

  <p v-else-if="emptyText" class="empty-hint">{{ emptyText }}</p>
</template>
