<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import http from '../api/http'
import MarkdownEditor from './MarkdownEditor.vue'
import MarkdownView from './MarkdownView.vue'
import { useCareerStore } from '../stores/careers'
import { useAudioPlayerStore } from '../stores/audioPlayer'
import { formatBytes, isAudioFile } from '../utils/audio'
import { markdownLabel, markdownTagType } from '../utils/fileStatus'

const props = defineProps({
  subjectId: { type: String, required: true },
})

const MAX_UPLOAD_BYTES = 100 * 1024 * 1024
const ACCEPT = 'audio/mpeg,audio/mp3,audio/mp4,audio/x-m4a,.mp3,.m4a'
// Transcribing a full class recording with whisper takes minutes, so the panel
// keeps asking the queue for progress instead of waiting in one request.
const POLL_INTERVAL_MS = 15000
const MAX_POLL_TICKS = 40

const store = useCareerStore()
const player = useAudioPlayerStore()

const fileInput = ref(null)
const dragging = ref(false)
const uploading = ref(false)
const progress = ref({ done: 0, total: 0 })
const deletingId = ref(null)
const transcribingId = ref(null)

// Transcript viewer/editor: the same modal reads the transcription and, on
// "Editar", turns into a Markdown editor so badly transcribed words can be fixed.
const transcriptVisible = ref(false)
const activeTranscriptId = ref(null)
const editingTranscript = ref(false)
const transcriptDraft = ref('')
const savingTranscript = ref(false)

let pollTimer = null
let pollInFlight = false
let pollTicks = 0

const audios = computed(() =>
  store.files
    .filter((file) => file.isAudio || String(file.mimeType || '').toLowerCase().startsWith('audio/'))
    .reverse(),
)

const pendingTranscription = computed(() => audios.value.some((file) => (
  file.aiMarkdownStatus === 'pending' || file.aiMarkdownStatus === 'processing'
)))

const uploadCounter = computed(() => Math.min(progress.value.done + 1, progress.value.total))

const activeTranscript = computed(() => (
  store.files.find((file) => file.id === activeTranscriptId.value) || null
))

const transcriptTitle = computed(() => (
  activeTranscript.value ? `Transcripción · ${activeTranscript.value.originalName}` : 'Transcripción'
))

function openFileDialog() {
  if (uploading.value) return
  fileInput.value?.click()
}

function onFileChange(event) {
  const picked = Array.from(event.target.files || [])
  event.target.value = ''
  handlePickedFiles(picked)
}

function onDrop(event) {
  dragging.value = false
  if (uploading.value) return
  handlePickedFiles(Array.from(event.dataTransfer?.files || []))
}

function handlePickedFiles(picked) {
  if (uploading.value) {
    ElMessage.warning('Esperá a que termine la subida en curso.')
    return
  }

  if (!picked.length) return

  const accepted = []
  const rejected = []
  const oversized = []

  picked.forEach((file) => {
    if (!isAudioFile(file)) {
      rejected.push(file.name)
      return
    }

    if (file.size > MAX_UPLOAD_BYTES) {
      oversized.push(file.name)
      return
    }

    const duplicated = accepted.some((item) => (
      item.name === file.name && item.size === file.size && item.lastModified === file.lastModified
    ))

    if (!duplicated) accepted.push(file)
  })

  if (rejected.length === 1) {
    ElMessage.warning(`“${rejected[0]}” no es un audio MP3 o M4A.`)
  } else if (rejected.length > 1) {
    ElMessage.warning(`${rejected.length} archivos no son audios MP3 o M4A y no se subieron.`)
  }

  if (oversized.length === 1) {
    ElMessage.warning(`“${oversized[0]}” supera los 100 MB y no se subió.`)
  } else if (oversized.length > 1) {
    ElMessage.warning(`${oversized.length} audios superan los 100 MB y no se subieron.`)
  }

  if (accepted.length) void uploadFiles(accepted)
}

async function loadAudios() {
  await store.fetchFiles(props.subjectId)
}

async function uploadFiles(queue) {
  const uploaded = []
  const failed = []

  uploading.value = true
  progress.value = { done: 0, total: queue.length }

  try {
    // The API takes one file per request, so the batch goes one by one and a
    // single failure does not stop the rest.
    for (const file of queue) {
      try {
        const body = new FormData()
        body.append('file', file)
        await http.post(`/api/subjects/${encodeURIComponent(props.subjectId)}/files`, body)
        uploaded.push(file.name)
      } catch (error) {
        failed.push({
          name: file.name,
          message: error instanceof Error ? error.message : 'No se pudo subir el audio.',
        })
      }

      progress.value = { ...progress.value, done: progress.value.done + 1 }
    }
  } finally {
    uploading.value = false
  }

  if (uploaded.length) {
    await loadAudios()
    ElMessage.success(uploaded.length === 1
      ? 'Audio guardado. La transcripción se genera en segundo plano.'
      : `${uploaded.length} audios guardados. Las transcripciones se generan en segundo plano.`)
    pollTicks = 0
    void runPendingTasks()
    startPolling()
  }

  if (failed.length) {
    const detail = failed.length === 1
      ? `“${failed[0].name}”: ${failed[0].message}`
      : `${failed.length} audios no se pudieron subir (${failed.map((item) => item.name).join(', ')}).`
    ElMessage.error(detail)
  }
}

function stopPolling() {
  if (pollTimer !== null) {
    clearInterval(pollTimer)
    pollTimer = null
  }
}

function startPolling() {
  if (pollTimer !== null || !pendingTranscription.value || pollTicks >= MAX_POLL_TICKS) return
  pollTimer = setInterval(runPendingTasks, POLL_INTERVAL_MS)
}

async function runPendingTasks() {
  if (pollInFlight) return
  if (!pendingTranscription.value || pollTicks >= MAX_POLL_TICKS) {
    stopPolling()
    return
  }

  pollInFlight = true
  pollTicks += 1

  try {
    // One task per tick: whisper on CPU is slow and a single pass can already
    // take minutes.
    await http.post('/api/ai/tasks/process', { limit: 1 })
    await loadAudios()
    if (!pendingTranscription.value) stopPolling()
  } catch (error) {
    stopPolling()
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo procesar la transcripción.')
  } finally {
    pollInFlight = false
  }
}

async function transcribeAudio(file) {
  transcribingId.value = file.id

  try {
    await http.post(
      `/api/subjects/${encodeURIComponent(props.subjectId)}/files/${encodeURIComponent(file.id)}/markdown`,
    )
    await loadAudios()
    pollTicks = 0
    ElMessage.success('Transcripción en cola. Se genera en segundo plano.')
    void runPendingTasks()
    startPolling()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo encolar la transcripción.')
  } finally {
    transcribingId.value = null
  }
}

function toggleAudio(file) {
  player.toggle(file)
}

async function removeAudio(file) {
  try {
    await ElMessageBox.confirm(`¿Borrar el audio “${file.originalName}”?`, 'Confirmar', {
      confirmButtonText: 'Borrar',
      cancelButtonText: 'Cancelar',
      type: 'warning',
    })
  } catch {
    return
  }

  deletingId.value = file.id

  try {
    await store.deleteFile(props.subjectId, file.id)

    if (player.current?.id === file.id) player.close()

    ElMessage.success('Audio borrado.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar el audio.')
  } finally {
    deletingId.value = null
  }
}

function transcriptFileName(file) {
  const base = String(file?.originalName || 'transcripcion').replace(/\.[^.]+$/, '') || 'transcripcion'
  return `${base}.md`
}

function openTranscript(file) {
  activeTranscriptId.value = file.id
  editingTranscript.value = false
  transcriptDraft.value = ''
  transcriptVisible.value = true
}

function resetTranscript() {
  activeTranscriptId.value = null
  editingTranscript.value = false
  transcriptDraft.value = ''
  savingTranscript.value = false
}

function startTranscriptEdit() {
  transcriptDraft.value = activeTranscript.value?.aiMarkdown || ''
  editingTranscript.value = true
}

function cancelTranscriptEdit() {
  editingTranscript.value = false
  transcriptDraft.value = ''
}

async function saveTranscript() {
  const file = activeTranscript.value
  if (!file) return

  if (!transcriptDraft.value.trim()) {
    ElMessage.warning('La transcripción no puede quedar vacía.')
    return
  }

  savingTranscript.value = true

  try {
    await store.updateFileMarkdown(props.subjectId, file.id, transcriptDraft.value)
    editingTranscript.value = false
    transcriptDraft.value = ''
    ElMessage.success('Transcripción guardada.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo guardar la transcripción.')
  } finally {
    savingTranscript.value = false
  }
}

function downloadTranscript() {
  const file = activeTranscript.value
  if (!file?.aiMarkdown) return

  const blob = new Blob([file.aiMarkdown], { type: 'text/markdown;charset=utf-8' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = transcriptFileName(file)
  document.body.appendChild(link)
  link.click()
  link.remove()
  window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}

onMounted(() => {
  loadAudios().then(() => startPolling())
})
watch(() => props.subjectId, () => {
  pollTicks = 0
  loadAudios().then(() => startPolling())
})
onUnmounted(stopPolling)
</script>

<template>
  <div class="audio-uploader">
    <div class="workspace-section-toolbar">
      <span>
        {{ audios.length }} {{ audios.length === 1 ? 'audio' : 'audios' }}
      </span>
      <span class="empty-hint">MP3 o M4A · máximo 100 MB cada uno</span>
    </div>

    <div
      class="drop-zone audio-drop-zone"
      :class="{ 'is-dragging': dragging, 'is-uploading': uploading }"
      role="button"
      tabindex="0"
      @click="openFileDialog"
      @keydown.enter.prevent="openFileDialog"
      @dragenter.prevent="dragging = true"
      @dragover.prevent="dragging = true"
      @dragleave.prevent="dragging = false"
      @drop.prevent="onDrop"
    >
      <input
        ref="fileInput"
        class="hidden-file-input"
        type="file"
        :accept="ACCEPT"
        multiple
        @change="onFileChange"
      />
      <template v-if="uploading">
        <el-icon class="drop-icon is-spinning"><Loading /></el-icon>
        <strong>Subiendo {{ uploadCounter }} de {{ progress.total }}…</strong>
        <span>No cierres esta pantalla hasta que termine.</span>
      </template>
      <template v-else>
        <el-icon class="drop-icon"><Headset /></el-icon>
        <strong>Hacé clic o arrastrá uno o varios audios acá</strong>
        <span>MP3 o M4A · máximo 100 MB cada uno · se transcriben solos</span>
      </template>
    </div>

    <ul v-if="audios.length" class="audio-track-list">
      <li v-for="file in audios" :key="file.id" class="audio-track">
        <div class="audio-track-row">
          <button
            type="button"
            class="audio-track-play"
            :aria-label="`${player.current?.id === file.id && player.playing ? 'Pausar' : 'Reproducir'} ${file.originalName}`"
            @click="toggleAudio(file)"
          >
            <el-icon>
              <VideoPause v-if="player.current?.id === file.id && player.playing" />
              <VideoPlay v-else />
            </el-icon>
          </button>

          <div class="audio-track-main">
            <strong class="audio-track-name" :title="file.originalName">{{ file.originalName }}</strong>
            <span class="audio-track-meta">
              <span class="empty-hint">{{ formatBytes(file.sizeBytes) }}</span>
              <el-tag
                v-if="markdownLabel(file.aiMarkdownStatus, true)"
                size="small"
                :type="markdownTagType(file.aiMarkdownStatus)"
              >
                {{ markdownLabel(file.aiMarkdownStatus, true) }}
              </el-tag>
            </span>
          </div>

          <div class="audio-track-actions">
            <el-button
              v-if="file.aiMarkdown"
              text
              type="primary"
              size="small"
              @click="openTranscript(file)"
            >
              Ver transcripción
            </el-button>
            <el-button
              text
              size="small"
              :loading="transcribingId === file.id || file.aiMarkdownStatus === 'processing'"
              :disabled="file.aiMarkdownStatus === 'pending'"
              @click="transcribeAudio(file)"
            >
              {{ file.aiMarkdown ? 'Repetir transcripción' : (file.aiMarkdownStatus === 'failed' ? 'Reintentar transcripción' : 'Transcribir') }}
            </el-button>
            <el-button
              text
              type="danger"
              size="small"
              :loading="deletingId === file.id"
              @click="removeAudio(file)"
            >
              Borrar
            </el-button>
          </div>
        </div>

        <p v-if="file.aiMarkdownError" class="file-markdown-error">
          {{ file.aiMarkdownError }}
        </p>
      </li>
    </ul>

    <el-empty
      v-else-if="!uploading"
      :image-size="70"
      description="Todavía no hay audios en esta materia."
    />

    <el-dialog
      v-model="transcriptVisible"
      :title="transcriptTitle"
      width="90vw"
      top="5vh"
      class="transcript-dialog wide-dialog"
      @closed="resetTranscript"
    >
      <div v-if="editingTranscript" class="transcript-editor">
        <MarkdownEditor
          v-model="transcriptDraft"
          :rows="18"
          placeholder="Corregí las palabras mal transcritas…"
        />
      </div>
      <MarkdownView
        v-else
        :source="activeTranscript?.aiMarkdown || ''"
        empty-text="Esta transcripción todavía no tiene texto."
      />

      <template #footer>
        <div class="dialog-footer">
          <template v-if="editingTranscript">
            <el-button :disabled="savingTranscript" @click="cancelTranscriptEdit">Cancelar</el-button>
            <el-button
              type="primary"
              :loading="savingTranscript"
              :disabled="!transcriptDraft.trim()"
              @click="saveTranscript"
            >
              Guardar
            </el-button>
          </template>
          <template v-else>
            <el-button @click="transcriptVisible = false">Cerrar</el-button>
            <el-button @click="downloadTranscript">Descargar MD</el-button>
            <el-button type="primary" @click="startTranscriptEdit">Editar</el-button>
          </template>
        </div>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.audio-drop-zone {
  min-height: 120px;
}

.audio-track-list {
  display: grid;
  gap: 8px;
  margin: 14px 0 0;
  padding: 0;
  list-style: none;
}

.audio-track {
  display: grid;
  gap: 6px;
  padding: 8px 10px;
  border: 1px solid var(--app-border);
  border-radius: 10px;
  background: var(--app-surface);
}

.audio-track-row {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}

.audio-track-play {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  border: 0;
  border-radius: 50%;
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
  font-size: 18px;
  cursor: pointer;
}

.audio-track-play:hover {
  background: var(--el-color-primary-light-8);
}

.audio-track-main {
  display: grid;
  gap: 2px;
  flex: 1;
  min-width: 0;
}

.audio-track-name {
  overflow: hidden;
  font-size: 14px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.audio-track-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
}

.audio-track-actions {
  display: flex;
  flex: 0 0 auto;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 2px;
}

@media (max-width: 600px) {
  .audio-track-row {
    align-items: flex-start;
    flex-wrap: wrap;
  }

  .audio-track-actions {
    width: 100%;
    justify-content: flex-start;
  }
}
</style>
