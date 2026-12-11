<script setup>
import { computed, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import http from '../api/http'
import { useCareerStore } from '../stores/careers'
import { useAudioPlayerStore } from '../stores/audioPlayer'
import { formatBytes, isAudioFile } from '../utils/audio'

const props = defineProps({
  subjectId: { type: String, required: true },
})

const MAX_UPLOAD_BYTES = 100 * 1024 * 1024
const ACCEPT = 'audio/mpeg,audio/mp3,audio/mp4,audio/x-m4a,.mp3,.m4a'

const store = useCareerStore()
const player = useAudioPlayerStore()

const fileInput = ref(null)
const dragging = ref(false)
const uploading = ref(false)
const progress = ref({ done: 0, total: 0 })
const deletingId = ref(null)

const audios = computed(() =>
  store.files
    .filter((file) => file.isAudio || String(file.mimeType || '').toLowerCase().startsWith('audio/'))
    .reverse(),
)

const uploadCounter = computed(() => Math.min(progress.value.done + 1, progress.value.total))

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
    await store.fetchFiles(props.subjectId)
    ElMessage.success(uploaded.length === 1
      ? 'Audio guardado en la materia.'
      : `${uploaded.length} audios guardados en la materia.`)
  }

  if (failed.length) {
    const detail = failed.length === 1
      ? `“${failed[0].name}”: ${failed[0].message}`
      : `${failed.length} audios no se pudieron subir (${failed.map((item) => item.name).join(', ')}).`
    ElMessage.error(detail)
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
        <span>MP3 o M4A · máximo 100 MB cada uno</span>
      </template>
    </div>

    <ul v-if="audios.length" class="audio-track-list">
      <li v-for="file in audios" :key="file.id" class="audio-track">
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
          <span class="empty-hint">{{ formatBytes(file.sizeBytes) }}</span>
        </div>

        <el-button
          text
          type="danger"
          size="small"
          :loading="deletingId === file.id"
          @click="removeAudio(file)"
        >
          Borrar
        </el-button>
      </li>
    </ul>

    <el-empty
      v-else-if="!uploading"
      :image-size="70"
      description="Todavía no hay audios en esta materia."
    />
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
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 10px;
  border: 1px solid var(--app-border);
  border-radius: 10px;
  background: var(--app-surface);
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

@media (max-width: 600px) {
  .audio-track {
    align-items: flex-start;
  }
}
</style>
