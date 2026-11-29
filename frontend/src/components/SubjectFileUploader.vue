<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import http, { mediaUrl } from '../api/http'
import MarkdownView from './MarkdownView.vue'
import { markdownLabel, markdownTagType } from '../utils/fileStatus'

const props = defineProps({
  subjects: { type: Array, default: () => [] },
  subjectId: { type: String, default: '' },
  sectionId: { type: String, default: '' },
  sectionTitle: { type: String, default: '' },
  showFileList: { type: Boolean, default: true },
})

const emit = defineEmits(['uploaded'])

const POLL_INTERVAL_MS = 6000
const MAX_POLL_TICKS = 20

const fileInput = ref(null)
const dragging = ref(false)
const dialogVisible = ref(false)
const pendingFile = ref(null)
const selectedSubjectId = ref(props.subjectId)
const uploading = ref(false)
const extractingId = ref(null)
const markdownId = ref(null)
const files = ref([])

let pollTimer = null
let pollInFlight = false
let pollTicks = 0

const sortedFiles = computed(() => [...files.value].reverse())
const pendingMarkdown = computed(() => files.value.some((file) => (
  file.aiMarkdownStatus === 'pending' || file.aiMarkdownStatus === 'processing'
)))

function isImage(file) {
  return String(file.mimeType || '').startsWith('image/')
}

function subjectLabel(subject) {
  return subject.careerName ? `${subject.name} · ${subject.careerName}` : subject.name
}

function formatSize(bytes) {
  if (!bytes) return '0 B'
  const units = ['B', 'KB', 'MB']
  const index = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1)
  return `${(bytes / 1024 ** index).toFixed(index === 0 ? 0 : 1)} ${units[index]}`
}

function openFileDialog() {
  if (!props.subjectId && props.subjects.length === 0) {
    ElMessage.warning('Primero cargá una materia para poder asociar el archivo.')
    return
  }

  fileInput.value?.click()
}

function onFileChange(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (file) handlePickedFile(file)
}

function onDrop(event) {
  dragging.value = false
  const file = event.dataTransfer?.files?.[0]
  if (file) handlePickedFile(file)
}

function handlePickedFile(file) {
  pendingFile.value = file

  // Inside a subject (or a section) the destination is already known: upload now.
  if (props.subjectId) {
    void confirmUpload()
    return
  }

  selectedSubjectId.value = props.subjects.length === 1 ? props.subjects[0].id : ''
  dialogVisible.value = true
}

async function loadFiles() {
  // Even when the list is hidden (section detail), the statuses are needed to
  // drive the Markdown polling.
  try {
    const url = props.subjectId
      ? `/api/subjects/${encodeURIComponent(props.subjectId)}/files`
      : '/api/subjects/files'
    const { data } = await http.get(url)
    files.value = data.files || []
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudieron cargar los archivos.')
  }
}

function stopPolling() {
  if (pollTimer !== null) {
    clearInterval(pollTimer)
    pollTimer = null
  }
}

function startPolling() {
  if (pollTimer !== null || !pendingMarkdown.value || pollTicks >= MAX_POLL_TICKS) return
  pollTimer = setInterval(runPendingTasks, POLL_INTERVAL_MS)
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
    await loadFiles()
    if (!pendingMarkdown.value) stopPolling()
  } catch (error) {
    stopPolling()
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo procesar la cola de IA.')
  } finally {
    pollInFlight = false
  }
}

async function confirmUpload() {
  const targetSubjectId = props.subjectId || selectedSubjectId.value

  if (!pendingFile.value || !targetSubjectId) {
    ElMessage.warning('Elegí la materia antes de subir el archivo.')
    return
  }

  uploading.value = true

  try {
    const formData = new FormData()
    formData.append('file', pendingFile.value)

    if (props.sectionId) {
      formData.append('sectionId', props.sectionId)
    }

    const { data } = await http.post(
      `/api/subjects/${encodeURIComponent(targetSubjectId)}/files`,
      formData,
    )

    const subject = props.subjects.find((item) => item.id === targetSubjectId)
    const destination = props.sectionId
      ? `la sección ${props.sectionTitle || 'seleccionada'}`
      : (subject ? subject.name : 'la materia')
    ElMessage.success(`Archivo guardado en ${destination}.`)
    files.value.push(data.file)
    emit('uploaded', data.file)
    dialogVisible.value = false
    pendingFile.value = null

    if (pendingMarkdown.value) {
      pollTicks = 0
      // First pass right away; the interval covers retries and slow AI calls.
      void runPendingTasks()
      startPolling()
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo subir el archivo.')
  } finally {
    uploading.value = false
  }
}

async function removeFile(file) {
  await ElMessageBox.confirm(`¿Borrar el archivo “${file.originalName}”?`, 'Confirmar', {
    confirmButtonText: 'Borrar',
    cancelButtonText: 'Cancelar',
    type: 'warning',
  })

  try {
    await http.delete(
      `/api/subjects/${encodeURIComponent(file.subjectId)}/files/${encodeURIComponent(file.id)}`,
    )
    files.value = files.value.filter((item) => item.id !== file.id)
    ElMessage.success('Archivo borrado.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar el archivo.')
  }
}

async function extractText(file) {
  extractingId.value = file.id

  try {
    const { data } = await http.post(
      `/api/subjects/${encodeURIComponent(file.subjectId)}/files/${encodeURIComponent(file.id)}/ocr`,
    )
    files.value = files.value.map((item) => (item.id === file.id ? data.file : item))
    ElMessage.success('Texto extraído del archivo.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo extraer el texto.')
  } finally {
    extractingId.value = null
  }
}

async function generateMarkdown(file) {
  markdownId.value = file.id

  try {
    await http.post(
      `/api/subjects/${encodeURIComponent(file.subjectId)}/files/${encodeURIComponent(file.id)}/markdown`,
    )
    files.value = files.value.map((item) => (item.id === file.id
      ? { ...item, aiMarkdownStatus: 'pending', aiMarkdownError: null }
      : item))
    pollTicks = 0
    ElMessage.success('Markdown en cola. Se genera en segundo plano.')
    void runPendingTasks()
    startPolling()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo encolar el Markdown.')
  } finally {
    markdownId.value = null
  }
}

onMounted(() => {
  loadFiles().then(() => startPolling())
})
watch(() => props.subjectId, () => {
  loadFiles().then(() => startPolling())
})
onUnmounted(stopPolling)
</script>

<template>
  <el-card class="upload-card">
    <template #header>
      <div class="page-toolbar" style="margin-bottom: 0">
        <div>
          <span>Subir apunte</span>
          <p class="empty-hint" style="margin-top: 2px">
            {{ props.sectionId
              ? `El archivo se guarda en esta materia y se agrega a la sección ${props.sectionTitle || 'actual'}.`
              : (props.subjectId
                ? 'El archivo queda guardado directamente en esta materia.'
                : 'Seleccioná la materia y el archivo queda guardado ahí.') }}
          </p>
        </div>
        <span v-if="showFileList" class="empty-hint">
          {{ files.length }} {{ files.length === 1 ? 'archivo' : 'archivos' }}
        </span>
      </div>
    </template>

    <div
      class="drop-zone"
      :class="{ 'is-dragging': dragging }"
      role="button"
      tabindex="0"
      @click="openFileDialog"
      @keydown.enter.prevent="openFileDialog"
      @dragenter.prevent="dragging = true"
      @dragover.prevent="dragging = true"
      @dragleave.prevent="dragging = false"
      @drop.prevent="onDrop"
    >
      <input ref="fileInput" class="hidden-file-input" type="file" @change="onFileChange" />
      <el-icon class="drop-icon"><UploadFilled /></el-icon>
      <strong>Hacé clic o arrastrá un archivo acá</strong>
      <span>PDF, Word, Excel, PowerPoint, imágenes, texto o ZIP · máximo 10 MB</span>
    </div>

    <ul v-if="showFileList && sortedFiles.length" class="uploaded-files">
      <li v-for="file in sortedFiles" :key="file.id" class="uploaded-file">
        <div class="uploaded-file-main">
          <el-icon><Document /></el-icon>
          <a :href="mediaUrl(file.url)" target="_blank" rel="noopener">{{ file.originalName }}</a>
          <span class="empty-hint">{{ formatSize(file.sizeBytes) }}</span>
          <el-tag v-if="markdownLabel(file.aiMarkdownStatus)" size="small" :type="markdownTagType(file.aiMarkdownStatus)">
            {{ markdownLabel(file.aiMarkdownStatus) }}
          </el-tag>
          <el-button
            v-if="isImage(file)"
            text
            size="small"
            :loading="extractingId === file.id"
            @click="extractText(file)"
          >
            {{ file.ocrText ? 'Repetir OCR' : 'Extraer texto' }}
          </el-button>
          <el-button
            text
            size="small"
            :loading="markdownId === file.id || file.aiMarkdownStatus === 'processing'"
            :disabled="file.aiMarkdownStatus === 'pending'"
            @click="generateMarkdown(file)"
          >
            {{ file.aiMarkdown ? 'Repetir Markdown' : (file.aiMarkdownStatus === 'failed' ? 'Reintentar' : 'Generar Markdown') }}
          </el-button>
          <el-button text type="danger" size="small" @click="removeFile(file)">Borrar</el-button>
        </div>
        <p v-if="file.aiMarkdownError" class="file-markdown-error">
          {{ file.aiMarkdownError }}
        </p>
        <details v-if="file.aiMarkdown" class="file-markdown">
          <summary>Ver Markdown generado (se usa como contexto de la IA)</summary>
          <MarkdownView :source="file.aiMarkdown" />
        </details>
        <div v-if="file.ocrText" class="file-ocr">
          <span class="subject-card-label">Texto extraído (OCR)</span>
          <pre>{{ file.ocrText }}</pre>
        </div>
      </li>
    </ul>

    <el-dialog
      v-model="dialogVisible"
      title="¿A qué materia lo asociás?"
      width="min(460px, calc(100vw - 24px))"
      class="upload-dialog"
    >
      <p v-if="pendingFile" class="upload-dialog-file">
        <el-icon><Document /></el-icon>
        {{ pendingFile.name }} · {{ formatSize(pendingFile.size) }}
      </p>

      <el-select
        v-model="selectedSubjectId"
        placeholder="Elegí una materia"
        style="width: 100%"
        filterable
      >
        <el-option
          v-for="subject in subjects"
          :key="subject.id"
          :label="subjectLabel(subject)"
          :value="subject.id"
        />
      </el-select>

      <p class="section-hint">
        Si sólo tenés una carrera, la materia se predetermina para que no tengas que elegirla cada vez.
      </p>

      <template #footer>
        <div class="dialog-footer">
          <el-button @click="dialogVisible = false">Cancelar</el-button>
          <el-button type="primary" :loading="uploading" @click="confirmUpload">Subir archivo</el-button>
        </div>
      </template>
    </el-dialog>
  </el-card>
</template>
