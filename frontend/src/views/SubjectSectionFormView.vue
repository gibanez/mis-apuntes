<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useAiStore } from '../stores/ai'
import { useCareerStore } from '../stores/careers'
import { mediaUrl } from '../api/http'
import MarkdownEditor from '../components/MarkdownEditor.vue'
import MarkdownView from '../components/MarkdownView.vue'
import SubjectAiPanel from '../components/SubjectAiPanel.vue'
import SubjectFileUploader from '../components/SubjectFileUploader.vue'
import { markdownLabel, markdownTagType } from '../utils/fileStatus'

const props = defineProps({
  subjectSlug: { type: String, required: true },
  sectionSlug: { type: String, default: '' },
})

const route = useRoute()
const router = useRouter()
const store = useCareerStore()
const ai = useAiStore()
const loading = ref(false)
const saving = ref(false)
const activeTab = ref('files')

const createForm = reactive({ title: '' })
const sectionDialogVisible = ref(false)
const sectionDraft = reactive({ title: '' })

const noteDialogVisible = ref(false)
const noteMode = ref('view')
const activeNoteIndex = ref(0)
const noteDraft = reactive({ title: '', content: '' })

const associateDialogVisible = ref(false)
const associateSelection = ref([])
const markdownDialogVisible = ref(false)
const activeMarkdownFile = ref(null)
const originalDialogVisible = ref(false)
const activeOriginalFile = ref(null)

const isDetail = computed(() => Boolean(props.sectionSlug))
const subject = computed(
  () =>
    store.subjects.find(
      (item) => item.slug === props.subjectSlug || item.id === props.subjectSlug,
    ) || null,
)
const subjectId = computed(() => subject.value?.id || props.subjectSlug)
const section = computed(() =>
  props.sectionSlug
    ? store.sections.find(
        (item) => item.slug === props.sectionSlug || item.id === props.sectionSlug,
      ) || null
    : null,
)
const sectionId = computed(() => section.value?.id || props.sectionSlug)
const notes = computed(() => section.value?.notes || [])
const selectedFiles = computed(() =>
  (section.value?.fileIds || [])
    .map((id) => store.files.find((file) => file.id === id))
    .filter(Boolean),
)
const activeNoteTitle = computed(() => {
  if (noteMode.value === 'create') return 'Nueva nota'
  const note = notes.value[activeNoteIndex.value]
  return note ? noteLabel(note, activeNoteIndex.value) : 'Nota'
})
const activeNoteIsAi = computed(
  () => noteMode.value === 'view' && notes.value[activeNoteIndex.value]?.source === 'ai',
)
const originalKind = computed(() => {
  const mime = String(activeOriginalFile.value?.mimeType || '').toLowerCase()
  if (mime.startsWith('image/')) return 'image'
  if (mime === 'application/pdf') return 'pdf'
  return ''
})

function titleFromContent(content) {
  const firstLine = String(content || '')
    .split('\n')
    .map((line) => line.trim())
    .find((line) => line.length > 0)

  if (!firstLine) return ''

  const plain = firstLine
    .replace(/^#{1,6}\s+/, '')
    .replace(/^[-*+>]\s+/, '')
    .replace(/\*\*|__|`/g, '')
    .trim()

  return plain.length > 80 ? plain.slice(0, 80).trimEnd() + '…' : plain
}

function noteLabel(note, index) {
  const title =
    (note?.title || '').trim() || titleFromContent(note?.content) || `Nota ${index + 1}`
  return note?.source === 'ai' ? `IA · ${title}` : title
}

function notePayload(note) {
  return {
    id: note.id || undefined,
    title: (note.title || '').trim() || null,
    content: (note.content || '').trim(),
    source: note.source === 'ai' ? 'ai' : 'manual',
  }
}

function sectionPayload(
  title = section.value?.title || '',
  fileIds = section.value?.fileIds || [],
  noteRows = notes.value,
) {
  return {
    title: (title || '').trim(),
    fileIds: [...fileIds],
    notes: noteRows.map(notePayload),
  }
}

function openNoteFromQuery() {
  const noteId = route.query.note
  if (!noteId || !section.value) return

  const index = notes.value.findIndex((note) => note.id === noteId)
  if (index === -1) return

  activeTab.value = 'notes'
  openNote(index)
}

function applyQueryView() {
  const tab = String(route.query.tab || '')
  if (['files', 'notes', 'ai'].includes(tab)) {
    activeTab.value = tab
  }
  openNoteFromQuery()
}

function formatSize(bytes) {
  if (!bytes) return '0 B'
  const units = ['B', 'KB', 'MB']
  const index = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1)
  return `${(bytes / 1024 ** index).toFixed(index === 0 ? 0 : 1)} ${units[index]}`
}

function openAssociateDialog() {
  associateSelection.value = [...(section.value?.fileIds || [])]
  associateDialogVisible.value = true
}

function toggleAllFiles(checked) {
  associateSelection.value = checked ? store.files.map((file) => file.id) : []
}

async function saveAssociations() {
  const payload = sectionPayload(section.value?.title, associateSelection.value)
  if (await persist(payload, 'Archivos asociados actualizados.')) {
    associateDialogVisible.value = false
  }
}

async function removeAssociation(file) {
  const nextFileIds = (section.value?.fileIds || []).filter((id) => id !== file.id)
  await persist(
    sectionPayload(section.value?.title, nextFileIds),
    'Archivo quitado de la sección.',
  )
}

function openMarkdown(file) {
  activeMarkdownFile.value = file
  markdownDialogVisible.value = true
}

function openOriginal(file) {
  activeOriginalFile.value = file
  originalDialogVisible.value = true
}

function openPdf(file) {
  if (!file?.pdfUrl) return
  window.open(mediaUrl(file.pdfUrl), '_blank', 'noopener')
}

async function copyText(text) {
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

async function shareOriginal() {
  const file = activeOriginalFile.value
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

async function load() {
  loading.value = true
  try {
    if (!store.subjects.length) await store.loadOverview()
    await Promise.all([store.fetchFiles(subjectId.value), store.fetchSections(subjectId.value)])

    if (!isDetail.value) {
      createForm.title = ''
    } else if (section.value && route.query.edit === '1') {
      openSectionEditor()
    } else {
      applyQueryView()
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo cargar la sección.')
  } finally {
    loading.value = false
  }
}

watch(() => [props.subjectSlug, props.sectionSlug], load, { immediate: true })
watch(() => [route.query.note, route.query.tab], applyQueryView)

function backToSubject() {
  router.push({
    name: 'subject-detail',
    params: { subjectSlug: subject.value?.slug || props.subjectSlug },
  })
}

async function persist(payload, successMessage) {
  saving.value = true
  try {
    await store.updateSection(subjectId.value, sectionId.value, payload)
    ElMessage.success(successMessage)
    return true
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo guardar la sección.')
    return false
  } finally {
    saving.value = false
  }
}

async function createSection() {
  const title = createForm.title.trim()
  if (!title) {
    ElMessage.warning('Poné un título a la sección.')
    return
  }

  saving.value = true
  try {
    const created = await store.createSection(subjectId.value, { title, fileIds: [], notes: [] })
    ElMessage.success('Sección creada.')
    router.push({
      name: 'section-detail',
      params: {
        subjectSlug: subject.value?.slug || props.subjectSlug,
        sectionSlug: created.slug || created.id,
      },
    })
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo crear la sección.')
  } finally {
    saving.value = false
  }
}

function openSectionEditor() {
  if (!section.value) return
  sectionDraft.title = section.value.title
  sectionDialogVisible.value = true
}

async function saveSectionEditor() {
  const title = sectionDraft.title.trim()
  if (!title) {
    ElMessage.warning('Poné un título a la sección.')
    return
  }

  const payload = sectionPayload(title)
  if (await persist(payload, 'Sección actualizada.')) {
    sectionDialogVisible.value = false
  }
}

async function removeSection() {
  if (!section.value) return

  try {
    await ElMessageBox.confirm(`¿Borrar la sección “${section.value.title}”?`, 'Confirmar', {
      confirmButtonText: 'Borrar',
      cancelButtonText: 'Cancelar',
      type: 'warning',
    })
  } catch {
    return
  }

  try {
    await store.deleteSection(subjectId.value, sectionId.value)
    ElMessage.success('Sección borrada.')
    backToSubject()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar la sección.')
  }
}

function openNote(index) {
  const note = notes.value[index]
  if (!note) return

  activeNoteIndex.value = index
  noteDraft.title = note.title || ''
  noteDraft.content = note.content || ''
  noteMode.value = 'view'
  noteDialogVisible.value = true
}

function openNewNote() {
  activeNoteIndex.value = -1
  noteDraft.title = ''
  noteDraft.content = ''
  noteMode.value = 'create'
  noteDialogVisible.value = true
}

function editCurrentNote() {
  if (noteMode.value !== 'view') return
  noteMode.value = 'edit'
}

function cancelNoteEdit() {
  if (noteMode.value === 'create') {
    noteDialogVisible.value = false
    return
  }

  const note = notes.value[activeNoteIndex.value]
  noteDraft.title = note?.title || ''
  noteDraft.content = note?.content || ''
  noteMode.value = 'view'
}

async function saveNote() {
  const title = (noteDraft.title || '').trim()
  const content = (noteDraft.content || '').trim()
  if (!content) {
    ElMessage.warning('Escribí el contenido de la nota antes de guardar.')
    return
  }

  const nextNotes = notes.value.map(notePayload)
  const edited = { title: title || null, content, source: 'manual' }

  if (noteMode.value === 'create') {
    nextNotes.push(edited)
  } else {
    const current = nextNotes[activeNoteIndex.value]
    if (!current) return
    edited.id = current.id
    edited.source = current.source
    nextNotes.splice(activeNoteIndex.value, 1, edited)
  }

  const message = noteMode.value === 'create' ? 'Nota agregada.' : 'Nota actualizada.'
  if (await persist(sectionPayload(section.value?.title, section.value?.fileIds, nextNotes), message)) {
    noteDialogVisible.value = false
  }
}

async function saveAiAnswerAsNote({ index, title, content }) {
  if (!section.value || !content) return

  const nextNotes = notes.value.map(notePayload)
  nextNotes.push({ title, content, source: 'ai' })

  const saved = await persist(
    sectionPayload(section.value.title, section.value.fileIds, nextNotes),
    'Respuesta guardada como nota IA en la pestaña Notas.',
  )
  if (saved && ai.messages[index]) {
    ai.messages[index].saved = true
  }
}

async function removeNote(index) {
  const note = notes.value[index]
  if (!note) return

  try {
    await ElMessageBox.confirm(
      `¿Borrar la nota “${noteLabel(note, index)}”?`,
      'Confirmar',
      { confirmButtonText: 'Borrar', cancelButtonText: 'Cancelar', type: 'warning' },
    )
  } catch {
    return
  }

  const nextNotes = notes.value.filter((_, current) => current !== index).map(notePayload)
  if (await persist(sectionPayload(section.value?.title, section.value?.fileIds, nextNotes), 'Nota eliminada.')) {
    noteDialogVisible.value = false
  }
}

async function onFileUploaded() {
  try {
    await Promise.all([store.fetchFiles(subjectId.value), store.fetchSections(subjectId.value)])
  } catch {
    // The uploader already reported the result; refreshing the lists is best-effort.
  }
}
</script>

<template>
  <div v-loading="loading">
    <el-card
      v-if="isDetail && !loading && !section"
      class="section-form-card workspace-card"
      shadow="never"
    >
      <el-empty description="No se encontró la sección.">
        <el-button type="primary" @click="backToSubject">Volver a la materia</el-button>
      </el-empty>
    </el-card>

    <el-card
      v-else-if="!loading && isDetail"
      class="section-form-card workspace-card"
      shadow="never"
    >
      <div class="page-toolbar">
        <div>
          <el-button text @click="backToSubject">← Volver a la materia</el-button>
          <h1>{{ section?.title || 'Sección' }}</h1>
          <p>{{ subject?.name || 'Materia' }}</p>
        </div>
        <div v-if="section" class="detail-actions">
          <el-button size="small" @click="openSectionEditor">Editar sección</el-button>
          <el-button size="small" type="danger" plain @click="removeSection">Borrar sección</el-button>
        </div>
      </div>

      <el-tabs v-model="activeTab" type="border-card" class="section-tabs">
        <el-tab-pane :label="`Archivos (${selectedFiles.length})`" name="files">
          <SubjectFileUploader
            :subjects="store.subjects"
            :subject-id="subjectId"
            :section-id="sectionId"
            :section-title="section?.title"
            :show-file-list="false"
            @uploaded="onFileUploaded"
          />

          <div class="section-file-list">
            <div class="section-toolbar-inline">
              <span class="subject-card-label">Archivos de la sección</span>
              <el-button type="primary" plain size="small" @click="openAssociateDialog">
                Asociar archivo a la sección
              </el-button>
            </div>

            <p v-if="!selectedFiles.length" class="empty-hint">
              Esta sección todavía no tiene archivos. Subilos arriba o asociá los ya cargados en la materia.
            </p>
            <article v-for="file in selectedFiles" :key="file.id" class="section-file-item">
              <div class="section-file-row">
                <el-icon><Document /></el-icon>
                <strong class="section-file-name">{{ file.originalName }}</strong>
                <span class="empty-hint">{{ formatSize(file.sizeBytes) }}</span>
                <el-tag
                  v-if="markdownLabel(file.aiMarkdownStatus)"
                  size="small"
                  :type="markdownTagType(file.aiMarkdownStatus)"
                >
                  {{ markdownLabel(file.aiMarkdownStatus) }}
                </el-tag>
              </div>
              <div class="section-file-actions">
                <el-button
                  v-if="file.pdfUrl"
                  text
                  type="primary"
                  size="small"
                  @click="openPdf(file)"
                >
                  Ver PDF
                </el-button>
                <el-button
                  text
                  type="primary"
                  size="small"
                  @click="openOriginal(file)"
                >
                  Ver original
                </el-button>
                <el-button
                  v-if="file.aiMarkdown"
                  text
                  type="primary"
                  size="small"
                  @click="openMarkdown(file)"
                >
                  Ver Markdown
                </el-button>
                <el-button text type="danger" size="small" @click="removeAssociation(file)">
                  Quitar de la sección
                </el-button>
              </div>
            </article>
          </div>
        </el-tab-pane>

        <el-tab-pane :label="`Notas (${notes.length})`" name="notes">
          <div class="notes-reader">
            <div class="section-toolbar-inline">
              <span class="subject-card-label">Notas de la sección</span>
              <el-button type="primary" plain size="small" @click="openNewNote">
                + Nueva nota
              </el-button>
            </div>

            <div v-if="notes.length" class="note-list">
              <div v-for="(note, index) in notes" :key="note.id || index" class="note-list-item">
                <button type="button" class="note-open" @click="openNote(index)">
                  <strong>{{ noteLabel(note, index) }}</strong>
                </button>
                <el-button
                  text
                  type="danger"
                  size="small"
                  :aria-label="`Borrar ${noteLabel(note, index)}`"
                  @click="removeNote(index)"
                >
                  Eliminar
                </el-button>
              </div>
            </div>
            <p v-else class="empty-hint">Esta sección todavía no tiene notas.</p>
          </div>
        </el-tab-pane>

        <el-tab-pane label="Asistente IA" name="ai">
          <SubjectAiPanel
            :subject-id="subjectId"
            :subject-name="subject?.name || ''"
            :section-id="sectionId"
            :section-title="section?.title || ''"
            :saving-note="saving"
            @save-note="saveAiAnswerAsNote"
          />
        </el-tab-pane>
      </el-tabs>
    </el-card>

    <el-card v-else-if="!loading" class="section-form-card workspace-card" shadow="never">
      <div class="page-toolbar">
        <div>
          <el-button text @click="backToSubject">← Volver a la materia</el-button>
          <h1>Nueva sección</h1>
          <p>{{ subject?.name || 'Materia' }}</p>
        </div>
      </div>

      <el-form label-position="top" @submit.prevent="createSection">
        <el-form-item label="Título">
          <el-input
            v-model="createForm.title"
            placeholder="Ej.: Parcial 1, Primer semestre"
            maxlength="190"
          />
        </el-form-item>
        <p class="section-hint">
          Después de crearla vas al detalle de la sección para sumar notas y archivos.
        </p>
        <div class="section-form-actions">
          <el-button @click="backToSubject">Cancelar</el-button>
          <el-button type="primary" native-type="submit" :loading="saving">Crear sección</el-button>
        </div>
      </el-form>
    </el-card>

    <el-dialog
      v-model="sectionDialogVisible"
      title="Editar sección"
      width="min(600px, calc(100vw - 24px))"
    >
      <el-form label-position="top" @submit.prevent="saveSectionEditor">
        <el-form-item label="Título">
          <el-input v-model="sectionDraft.title" maxlength="190" />
        </el-form-item>
        <p class="section-hint">
          Los archivos se gestionan con el botón “Asociar archivo a la sección” del detalle.
        </p>
      </el-form>
      <template #footer>
        <div class="dialog-footer">
          <el-button @click="sectionDialogVisible = false">Cancelar</el-button>
          <el-button type="primary" :loading="saving" @click="saveSectionEditor">Guardar</el-button>
        </div>
      </template>
    </el-dialog>

    <el-dialog
      v-model="noteDialogVisible"
      :title="activeNoteTitle"
      :width="noteMode === 'view' ? '90vw' : 'min(620px, calc(100vw - 24px))'"
      :top="noteMode === 'view' ? '5vh' : undefined"
      :class="noteMode === 'view' ? 'note-dialog wide-dialog' : 'note-dialog'"
    >
      <div v-if="noteMode === 'view'" class="note-modal-content">
        <el-tag v-if="activeNoteIsAi" size="small" type="warning" effect="light" class="note-ai-tag">
          Generada por IA
        </el-tag>
        <MarkdownView :source="noteDraft.content" empty-text="Esta nota no tiene contenido." />
      </div>
      <el-form v-else label-position="top" @submit.prevent="saveNote">
        <el-form-item label="Título (opcional)">
          <el-input v-model="noteDraft.title" placeholder="Ej.: Resumen" maxlength="190" />
        </el-form-item>
        <el-form-item label="Contenido">
          <MarkdownEditor
            v-model="noteDraft.content"
            :rows="8"
            placeholder="Escribí tu nota acá…"
            :maxlength="20000"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <div class="dialog-footer">
          <template v-if="noteMode === 'view'">
            <el-button @click="noteDialogVisible = false">Cerrar</el-button>
            <el-button type="danger" plain @click="removeNote(activeNoteIndex)">Borrar</el-button>
            <el-button type="primary" @click="editCurrentNote">Editar</el-button>
          </template>
          <template v-else>
            <el-button @click="cancelNoteEdit">Cancelar</el-button>
            <el-button type="primary" :loading="saving" @click="saveNote">Guardar</el-button>
          </template>
        </div>
      </template>
    </el-dialog>

    <el-dialog
      v-model="associateDialogVisible"
      title="Asociar archivos a la sección"
      width="min(640px, calc(100vw - 24px))"
      class="associate-dialog"
    >
      <p class="section-hint">
        Elegí uno o varios archivos de esta materia. Los que ya están en la sección vienen seleccionados.
      </p>
      <el-checkbox
        :model-value="store.files.length > 0 && associateSelection.length === store.files.length"
        class="associate-select-all"
        @change="toggleAllFiles"
      >
        Seleccionar todos
      </el-checkbox>

      <div v-if="store.files.length" class="associate-file-list">
        <el-checkbox-group v-model="associateSelection" class="associate-checkbox-group">
          <el-checkbox
            v-for="file in store.files"
            :key="file.id"
            :value="file.id"
            class="associate-file-option"
          >
            <span class="associate-file-label">
              <strong>{{ file.originalName }}</strong>
              <span class="empty-hint">
                {{ formatSize(file.sizeBytes) }}
                <template v-if="markdownLabel(file.aiMarkdownStatus)">
                  · {{ markdownLabel(file.aiMarkdownStatus) }}
                </template>
              </span>
            </span>
          </el-checkbox>
        </el-checkbox-group>
      </div>
      <el-empty v-else description="Esta materia todavía no tiene archivos." />

      <template #footer>
        <div class="dialog-footer">
          <el-button @click="associateDialogVisible = false">Cancelar</el-button>
          <el-button type="primary" :loading="saving" @click="saveAssociations">
            Guardar asociación
          </el-button>
        </div>
      </template>
    </el-dialog>

    <el-dialog
      v-model="markdownDialogVisible"
      :title="`Markdown · ${activeMarkdownFile?.originalName || 'archivo'}`"
      width="90vw"
      top="5vh"
      class="markdown-dialog wide-dialog"
    >
      <MarkdownView :source="activeMarkdownFile?.aiMarkdown || ''" />
      <template #footer>
        <div class="dialog-footer">
          <el-button @click="markdownDialogVisible = false">Cerrar</el-button>
        </div>
      </template>
    </el-dialog>

    <el-dialog
      v-model="originalDialogVisible"
      :title="`Original · ${activeOriginalFile?.originalName || 'archivo'}`"
      width="90vw"
      top="5vh"
      class="original-file-dialog wide-dialog"
    >
      <div class="original-file-preview">
        <img
          v-if="originalKind === 'image'"
          :src="mediaUrl(activeOriginalFile?.url)"
          :alt="activeOriginalFile?.originalName"
        />
        <iframe
          v-else-if="originalKind === 'pdf'"
          :src="mediaUrl(activeOriginalFile?.url)"
          :title="activeOriginalFile?.originalName"
        />
        <p v-else class="empty-hint">Este tipo de archivo no se puede previsualizar.</p>
      </div>
      <template #footer>
        <div class="dialog-footer">
          <el-button @click="originalDialogVisible = false">Cerrar</el-button>
          <el-button @click="shareOriginal">Compartir</el-button>
          <el-button
            tag="a"
            type="primary"
            :href="mediaUrl(activeOriginalFile?.url)"
            :download="activeOriginalFile?.originalName || 'archivo'"
          >
            Descargar
          </el-button>
        </div>
      </template>
    </el-dialog>
  </div>
</template>
