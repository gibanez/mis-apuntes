<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import http from '../api/http'
import SubjectFileList from './SubjectFileList.vue'

const props = defineProps({
  subjects: { type: Array, default: () => [] },
  subjectId: { type: String, default: '' },
  sectionId: { type: String, default: '' },
  sectionTitle: { type: String, default: '' },
  showFileList: { type: Boolean, default: true },
})

const emit = defineEmits(['uploaded'])

const MAX_UPLOAD_BYTES = 10 * 1024 * 1024
const MAX_LISTED_FILES = 5
const PAGE_SIZE = 10

const fileInput = ref(null)
const dragging = ref(false)
const dialogVisible = ref(false)
const pendingFiles = ref([])
const selectedSubjectId = ref(props.subjectId)
const uploading = ref(false)
const uploadProgress = ref({ done: 0, total: 0 })
const files = ref([])
const page = ref(1)

const sortedFiles = computed(() => files.value.filter((file) => !isAudio(file)).reverse())
const totalPages = computed(() => Math.max(1, Math.ceil(sortedFiles.value.length / PAGE_SIZE)))
const pagedFiles = computed(() => {
  const start = (page.value - 1) * PAGE_SIZE
  return sortedFiles.value.slice(start, start + PAGE_SIZE)
})
const pendingTotalSize = computed(() => pendingFiles.value.reduce(
  (total, file) => total + (file.size || 0),
  0,
))
const listedFiles = computed(() => pendingFiles.value.slice(0, MAX_LISTED_FILES))
const hiddenFilesCount = computed(() => Math.max(pendingFiles.value.length - MAX_LISTED_FILES, 0))
const uploadCounter = computed(() => Math.min(
  uploadProgress.value.done + 1,
  uploadProgress.value.total,
))
const submitLabel = computed(() => {
  if (uploading.value) return `Subiendo ${uploadCounter.value} de ${uploadProgress.value.total}…`

  return pendingFiles.value.length > 1
    ? `Subir ${pendingFiles.value.length} archivos`
    : 'Subir archivo'
})

function isAudio(file) {
  return String(file.mimeType || file.type || '').toLowerCase().startsWith('audio/')
    || /\.(mp3|m4a)$/i.test(String(file.name || ''))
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
  if (uploading.value) return

  if (!props.subjectId && props.subjects.length === 0) {
    ElMessage.warning('Primero cargá una materia para poder asociar el archivo.')
    return
  }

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

function clearPendingFiles() {
  if (!uploading.value) pendingFiles.value = []
}

function handlePickedFiles(picked) {
  if (uploading.value) {
    ElMessage.warning('Esperá a que termine la subida en curso.')
    return
  }

  if (!picked.length) return

  const accepted = []
  const oversized = []
  const audios = []

  picked.forEach((file) => {
    // Audios have their own tab (and their own player): keep both lists clean.
    if (isAudio(file)) {
      audios.push(file.name)
      return
    }

    if (file.size > MAX_UPLOAD_BYTES) {
      oversized.push(file.name)
      return
    }

    // Dropping the same file twice in one go would upload it twice.
    const duplicated = accepted.some((item) => (
      item.name === file.name && item.size === file.size && item.lastModified === file.lastModified
    ))

    if (!duplicated) accepted.push(file)
  })

  if (oversized.length === 1) {
    ElMessage.warning(`“${oversized[0]}” supera los 10 MB y no se subió.`)
  } else if (oversized.length > 1) {
    ElMessage.warning(`${oversized.length} archivos superan los 10 MB y no se subieron.`)
  }

  if (audios.length) {
    ElMessage.warning('Los audios MP3 o M4A se suben desde la pestaña Audios.')
  }

  if (!accepted.length) return

  pendingFiles.value = accepted

  // Inside a subject (or a section) the destination is already known: upload now.
  if (props.subjectId) {
    void confirmUpload()
    return
  }

  selectedSubjectId.value = props.subjects.length === 1 ? props.subjects[0].id : ''
  dialogVisible.value = true
}

async function loadFiles() {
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

async function confirmUpload() {
  const targetSubjectId = props.subjectId || selectedSubjectId.value

  if (!pendingFiles.value.length || !targetSubjectId) {
    ElMessage.warning('Elegí la materia antes de subir los archivos.')
    return
  }

  const queue = [...pendingFiles.value]
  const uploaded = []
  const failed = []
  const failedFiles = []

  uploading.value = true
  uploadProgress.value = { done: 0, total: queue.length }

  try {
    // The API takes one file per request, so the batch goes one by one: a
    // failure on a single file doesn't take the rest of the selection down.
    for (const file of queue) {
      try {
        const formData = new FormData()
        formData.append('file', file)

        if (props.sectionId) {
          formData.append('sectionId', props.sectionId)
        }

        const { data } = await http.post(
          `/api/subjects/${encodeURIComponent(targetSubjectId)}/files`,
          formData,
        )

        uploaded.push(data.file)
        files.value.push(data.file)
      } catch (error) {
        failedFiles.push(file)
        failed.push({
          name: file.name,
          message: error instanceof Error ? error.message : 'No se pudo subir el archivo.',
        })
      }

      uploadProgress.value = { ...uploadProgress.value, done: uploadProgress.value.done + 1 }
    }
  } finally {
    uploading.value = false
    // Keep the failed selection (dashboard dialog) so it can be retried with
    // the subject already picked; inside a subject the user picks files again.
    pendingFiles.value = props.subjectId ? [] : failedFiles
  }

  const subject = props.subjects.find((item) => item.id === targetSubjectId)
  const destination = props.sectionId
    ? `la sección ${props.sectionTitle || 'seleccionada'}`
    : (subject ? subject.name : 'la materia')

  if (uploaded.length) {
    // Newest first: jump to the first page so the fresh upload is visible.
    page.value = 1
    ElMessage.success(uploaded.length === 1
      ? `Archivo guardado en ${destination}.`
      : `${uploaded.length} archivos guardados en ${destination}.`)
    emit('uploaded', uploaded)
    dialogVisible.value = false
  }

  if (failed.length) {
    const detail = failed.length === 1
      ? `“${failed[0].name}”: ${failed[0].message}`
      : `${failed.length} archivos no se pudieron subir (${failed.map((item) => item.name).join(', ')}).`
    ElMessage.error(detail)
  }
}

onMounted(loadFiles)
watch(() => props.subjectId, () => {
  page.value = 1
  loadFiles()
})
watch(() => sortedFiles.value.length, () => {
  if (page.value > totalPages.value) page.value = totalPages.value
})
</script>

<template>
  <el-card class="upload-card">
    <template #header>
      <div class="page-toolbar" style="margin-bottom: 0">
        <div>
          <span>Subir apunte</span>
          <p class="empty-hint" style="margin-top: 2px">
            {{ props.sectionId
              ? `Los archivos se guardan en esta materia y se agregan a la sección ${props.sectionTitle || 'actual'}.`
              : (props.subjectId
                ? 'Los archivos quedan guardados directamente en esta materia.'
                : 'Seleccioná la materia y los archivos quedan guardados ahí.') }}
          </p>
        </div>
        <span v-if="showFileList" class="empty-hint">
          {{ sortedFiles.length }} {{ sortedFiles.length === 1 ? 'archivo' : 'archivos' }}
        </span>
      </div>
    </template>

    <div
      class="drop-zone"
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
      <input ref="fileInput" class="hidden-file-input" type="file" multiple @change="onFileChange" />
      <template v-if="uploading">
        <el-icon class="drop-icon is-spinning"><Loading /></el-icon>
        <strong>Subiendo {{ uploadCounter }} de {{ uploadProgress.total }}…</strong>
        <span>No cierres esta pantalla hasta que termine.</span>
      </template>
      <template v-else>
        <el-icon class="drop-icon"><UploadFilled /></el-icon>
        <strong>Hacé clic o arrastrá uno o varios archivos acá</strong>
        <span>PDF, Word, Excel, PowerPoint, imágenes, texto o ZIP · máximo 10 MB cada uno</span>
      </template>
    </div>

    <SubjectFileList
      v-if="showFileList && pagedFiles.length"
      :files="pagedFiles"
      @refresh="loadFiles"
    />

    <div v-if="showFileList && sortedFiles.length > PAGE_SIZE" class="uploaded-files-pagination">
      <el-pagination
        v-model:current-page="page"
        :page-size="PAGE_SIZE"
        :total="sortedFiles.length"
        :pager-count="5"
        layout="prev, pager, next"
        background
      />
    </div>

    <el-dialog
      v-model="dialogVisible"
      :title="pendingFiles.length === 1 ? '¿A qué materia lo asociás?' : '¿A qué materia los asociás?'"
      width="min(460px, calc(100vw - 24px))"
      class="upload-dialog"
      :close-on-click-modal="!uploading"
      :close-on-press-escape="!uploading"
      :show-close="!uploading"
      @closed="clearPendingFiles"
    >
      <ul v-if="pendingFiles.length" class="upload-dialog-files">
        <li v-for="file in listedFiles" :key="`${file.name}-${file.size}-${file.lastModified}`">
          <el-icon><Document /></el-icon>
          <span>{{ file.name }}</span>
          <span class="empty-hint">{{ formatSize(file.size) }}</span>
        </li>
        <li v-if="hiddenFilesCount" class="empty-hint">
          y {{ hiddenFilesCount }} {{ hiddenFilesCount === 1 ? 'archivo más' : 'archivos más' }}
        </li>
      </ul>
      <p v-if="pendingFiles.length > 1" class="empty-hint" style="margin: -6px 0 12px">
        {{ pendingFiles.length }} archivos · {{ formatSize(pendingTotalSize) }} en total
      </p>

      <el-select
        v-model="selectedSubjectId"
        placeholder="Elegí una materia"
        style="width: 100%"
        filterable
        :disabled="uploading"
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
          <el-button :disabled="uploading" @click="dialogVisible = false">Cancelar</el-button>
          <el-button type="primary" :loading="uploading" @click="confirmUpload">
            {{ submitLabel }}
          </el-button>
        </div>
      </template>
    </el-dialog>

  </el-card>
</template>
