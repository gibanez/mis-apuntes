<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useCareerStore } from '../stores/careers'
import { mediaUrl } from '../api/http'
import SubjectFormDialog from '../components/SubjectFormDialog.vue'
import SubjectAvatar from '../components/SubjectAvatar.vue'
import MarkdownView from '../components/MarkdownView.vue'
import SubjectAudioUploader from '../components/SubjectAudioUploader.vue'
import SubjectFileUploader from '../components/SubjectFileUploader.vue'
import SubjectGradeDialog from '../components/SubjectGradeDialog.vue'
import SubjectReminderDialog from '../components/SubjectReminderDialog.vue'
import { weekdayLabel } from '../utils/schedule'
import {
  formatReminderDate,
  gradedReminders,
  isReminderPast,
  nextReminder,
  reminderCountdown,
  reminderTypeLabel,
  reminderTypeTag,
} from '../utils/reminders'
import { subjectColorStyle } from '../utils/subjectColor'

const route = useRoute()
const router = useRouter()
const store = useCareerStore()

const subjectSlug = computed(() => String(route.params.subjectSlug || ''))
const subject = computed(
  () =>
    store.subjects.find(
      (item) => item.slug === subjectSlug.value || item.id === subjectSlug.value,
    ) || null,
)
const subjectId = computed(() => subject.value?.id || subjectSlug.value)
const kindLabel = computed(() => (subject.value?.kind === 'promotional' ? 'Promocional' : 'Regular'))
const kindTagType = computed(() => (subject.value?.kind === 'promotional' ? 'warning' : 'info'))
const subjectAudios = computed(() =>
  store.files.filter(
    (file) => file.isAudio || String(file.mimeType || '').toLowerCase().startsWith('audio/'),
  ),
)
const subjectDocuments = computed(() => store.files.filter(
  (file) => !file.isAudio && !String(file.mimeType || '').toLowerCase().startsWith('audio/'),
))

const loading = ref(false)
const editVisible = ref(false)
const activeTab = ref('sections')
const reminderDialogVisible = ref(false)
const editingReminder = ref(null)
const gradeDialogVisible = ref(false)
const editingGrade = ref(null)
const studyCardIndex = ref(0)
const studyCardRevealed = ref(false)
const studyCardBusy = ref(false)

const sortedReminders = computed(() =>
  [...store.reminders].sort((a, b) => {
    const aPast = isReminderPast(a)
    const bPast = isReminderPast(b)
    if (aPast !== bPast) return aPast ? 1 : -1
    return String(a.dueDate || '').localeCompare(String(b.dueDate || ''))
  }),
)
const reminderGrades = computed(() => gradedReminders(store.reminders))

const now = ref(new Date())
let clockTimer = null
onMounted(() => {
  clockTimer = window.setInterval(() => {
    now.value = new Date()
  }, 60000)
})
onUnmounted(() => {
  if (clockTimer !== null) window.clearInterval(clockTimer)
})
const nextEvent = computed(() => nextReminder(store.reminders, now.value))

const sortedGrades = computed(() =>
  [...store.grades].sort((a, b) =>
    String(b.gradedAt || '').localeCompare(String(a.gradedAt || '')),
  ),
)

const dueCards = computed(() =>
  store.studyCards
    .filter((card) => card.due)
    .sort((a, b) => String(a.nextReviewAt || '').localeCompare(String(b.nextReviewAt || ''))),
)

const currentCard = computed(() => dueCards.value[studyCardIndex.value] || null)

watch(dueCards, (cards) => {
  if (studyCardIndex.value >= cards.length) studyCardIndex.value = 0
})

function formatReviewDate(value) {
  if (!value) return ''
  const parts = String(value).slice(0, 19).replace('T', ' ').split(' ')
  const dateParts = (parts[0] || '').split('-')
  if (dateParts.length !== 3) return String(value)

  const date = new Date(
    Number(dateParts[0]),
    Number(dateParts[1]) - 1,
    Number(dateParts[2]),
    Number((parts[1] || '00:00').split(':')[0]),
    Number((parts[1] || '00:00').split(':')[1]),
  )
  if (Number.isNaN(date.getTime())) return String(value)

  return new Intl.DateTimeFormat('es-AR', {
    day: '2-digit',
    month: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  }).format(date)
}

function resetStudyCard() {
  studyCardIndex.value = 0
  studyCardRevealed.value = false
}

async function generateCards() {
  let force = false

  if (store.studyCards.length && dueCards.value.length === 0) {
    try {
      await ElMessageBox.confirm(
        'Ya repasaste todas las tarjetas. Se borrarán y se generarán nuevas desde tus notas, perdiendo el progreso de repaso. ¿Querés volver a generarlas?',
        'Regenerar tarjetas',
        {
          confirmButtonText: 'Volver a generar',
          cancelButtonText: 'Cancelar',
          type: 'warning',
        },
      )
    } catch {
      return
    }
    force = true
  }

  try {
    const generated = await store.generateStudyCards(subjectId.value, force)
    resetStudyCard()
    ElMessage.success(
      force
        ? generated
          ? `Se regeneraron ${generated} tarjetas desde tus notas.`
          : 'No hay nuevas tarjetas para generar desde tus notas.'
        : generated
          ? `Se generaron ${generated} tarjetas desde tus notas.`
          : 'Tus notas ya tenían todas las tarjetas generadas.',
    )
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudieron generar las tarjetas.')
  }
}

async function reviewCard(result) {
  if (!currentCard.value || studyCardBusy.value) return
  studyCardBusy.value = true

  try {
    const updated = await store.reviewStudyCard(subjectId.value, currentCard.value.id, result)
    if (studyCardIndex.value >= dueCards.value.length) resetStudyCard()
    studyCardRevealed.value = false
    ElMessage.success(
      result === 'known' && updated.intervalDays
        ? `Lo próximo en ${updated.intervalDays} ${updated.intervalDays === 1 ? 'día' : 'días'}.`
        : 'Lo volverás a ver en 10 minutos.',
    )
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo guardar el repaso.')
  } finally {
    studyCardBusy.value = false
  }
}

function skipCard() {
  if (studyCardIndex.value < dueCards.value.length - 1) studyCardIndex.value += 1
  studyCardRevealed.value = false
}

function sectionNotes(section) {
  return (section.notes || []).filter(
    (note) => (note.title || '').trim() || (note.content || '').trim(),
  )
}

function sectionFiles(section) {
  return (section.fileIds || [])
    .map((id) => store.files.find((file) => file.id === id))
    .filter(Boolean)
}

async function load() {
  if (!subjectSlug.value) return
  loading.value = true

  try {
    if (!store.subjects.length) await store.loadOverview()
    const id = subject.value?.id || subjectSlug.value
    await Promise.all([
      store.fetchFiles(id),
      store.fetchSections(id),
      store.fetchReminders(id),
      store.fetchGrades(id),
      store.fetchStudyCards(id),
    ])
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo cargar la materia.')
  } finally {
    loading.value = false
  }
}

watch(subjectSlug, load, { immediate: true })

const detailTabs = ['sections', 'files', 'audios', 'reminders', 'grades', 'review']
watch(
  () => route.query.tab,
  (tab) => {
    if (detailTabs.includes(tab)) activeTab.value = tab
  },
  { immediate: true },
)

function openSectionView(section = null, mode = 'view') {
  router.push({
    name: section ? 'section-detail' : 'section-new',
    params: {
      subjectSlug: subject.value?.slug || subjectSlug.value,
      ...(section ? { sectionSlug: section.slug || section.id } : {}),
    },
    query: section && mode === 'edit' ? { edit: '1' } : {},
  })
}

async function onSubjectSaved() {
  await store.loadOverview()
}

function headerStyle(subject) {
  const url = mediaUrl(subject.imageUrl)
  return url ? { '--header-image': `url("${url}")` } : {}
}

async function removeSubject() {
  if (!subject.value) return

  try {
    await ElMessageBox.confirm(`¿Borrar la materia “${subject.value.name}”?`, 'Confirmar', {
      confirmButtonText: 'Borrar',
      cancelButtonText: 'Cancelar',
      type: 'warning',
    })
  } catch {
    return
  }

  try {
    await store.deleteSubject(subject.value.careerId, subject.value.id)
    ElMessage.success('Materia borrada.')
    router.push({ name: 'subjects' })
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar la materia.')
  }
}

function onSubjectCommand(command) {
  if (command === 'edit') editVisible.value = true
  if (command === 'delete') removeSubject()
}

async function removeSection(section) {
  await ElMessageBox.confirm(`¿Borrar la sección “${section.title}”?`, 'Confirmar', {
    confirmButtonText: 'Borrar',
    cancelButtonText: 'Cancelar',
    type: 'warning',
  })

  try {
    await store.deleteSection(subjectId.value, section.id)
    ElMessage.success('Sección borrada.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar la sección.')
  }
}

function onSectionCommand(command, section) {
  if (command === 'edit') {
    openSectionView(section, 'edit')
    return
  }

  if (command === 'delete') removeSection(section)
}

function openReminderDialog(reminder = null) {
  editingReminder.value = reminder
  reminderDialogVisible.value = true
}

function onReminderCommand(command, reminder) {
  if (command === 'edit') openReminderDialog(reminder)
  if (command === 'delete') removeReminder(reminder)
}

async function removeReminder(reminder) {
  await ElMessageBox.confirm(`¿Borrar el recordatorio “${reminder.title}”?`, 'Confirmar', {
    confirmButtonText: 'Borrar',
    cancelButtonText: 'Cancelar',
    type: 'warning',
  })

  try {
    await store.deleteReminder(subjectId.value, reminder.id)
    ElMessage.success('Recordatorio borrado.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar el recordatorio.')
  }
}

function formatGradeDate(value) {
  const parts = String(value || '').split('-')
  if (parts.length !== 3) return String(value || '')

  const date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]))
  if (Number.isNaN(date.getTime())) return String(value)

  return new Intl.DateTimeFormat('es-AR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  }).format(date)
}

function gradeImages(grade) {
  const ids = new Set(grade.fileIds || [])
  return store.files.filter(
    (file) => ids.has(file.id) && String(file.mimeType || '').startsWith('image/'),
  )
}

function openGradeDialog(grade = null) {
  editingGrade.value = grade
  gradeDialogVisible.value = true
}

function onGradeCommand(command, grade) {
  if (command === 'edit') openGradeDialog(grade)
  if (command === 'delete') removeGrade(grade)
}

async function removeGrade(grade) {
  await ElMessageBox.confirm(`¿Borrar la calificación “${grade.grade}”?`, 'Confirmar', {
    confirmButtonText: 'Borrar',
    cancelButtonText: 'Cancelar',
    type: 'warning',
  })

  try {
    await store.deleteGrade(subjectId.value, grade.id)
    ElMessage.success('Calificación borrada.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar la calificación.')
  }
}
</script>

<template>
  <div v-loading="loading" class="subject-workspace">
    <el-card v-if="subject" class="workspace-main subject-detail-card workspace-card" shadow="never">
      <el-breadcrumb separator="/" class="workspace-breadcrumb">
        <el-breadcrumb-item :to="{ name: 'dashboard' }">Inicio</el-breadcrumb-item>
        <el-breadcrumb-item :to="{ name: 'subjects' }">Materias</el-breadcrumb-item>
        <el-breadcrumb-item>{{ subject.name }}</el-breadcrumb-item>
      </el-breadcrumb>

      <div
        class="workspace-title-row subject-color-accent"
        :class="{ 'has-image': Boolean(subject.imageUrl) }"
        :style="{ ...subjectColorStyle(subject), ...headerStyle(subject) }"
      >
        <div class="detail-title-block">
          <SubjectAvatar :subject="subject" size="large" icon-only />
          <div class="detail-title-copy">
            <div class="workspace-title-line">
              <h1>{{ subject.name }}</h1>
              <el-tag :type="kindTagType" size="small" effect="dark">{{ kindLabel }}</el-tag>
            </div>
            <span class="materia-detalle-subtitulo">
              {{ subject.careerName || 'Sin carrera' }} ·
              {{ subject.status === 'active' ? 'Activa' : 'Inactiva' }}
            </span>
          </div>
        </div>

        <el-dropdown class="subject-actions-dropdown" trigger="click" @command="onSubjectCommand">
          <button
            type="button"
            class="subject-actions-more study-card-more"
            aria-label="Acciones de la materia"
          >
            <el-icon><MoreFilled /></el-icon>
          </button>
          <template #dropdown>
            <el-dropdown-menu>
              <el-dropdown-item command="edit">Editar materia</el-dropdown-item>
              <el-dropdown-item command="delete" divided>Borrar materia</el-dropdown-item>
            </el-dropdown-menu>
          </template>
        </el-dropdown>
      </div>

      <p v-if="subject.description && subject.description.trim()" class="materia-detalle-descripcion">
        {{ subject.description }}
      </p>

      <div
        v-if="nextEvent"
        class="subject-next-event subject-color-accent"
        :style="subjectColorStyle(subject)"
      >
        <div class="subject-next-event-main">
          <span class="subject-next-event-label">Próximo evento</span>
          <div class="subject-next-event-title">
            <el-tag :type="reminderTypeTag(nextEvent.type)" size="small" effect="light">
              {{ reminderTypeLabel(nextEvent.type) }}
            </el-tag>
            <strong>{{ nextEvent.title }}</strong>
          </div>
          <span class="subject-next-event-date">{{ formatReminderDate(nextEvent) }}</span>
        </div>
        <strong class="subject-next-event-countdown">
          {{ reminderCountdown(nextEvent, now) }}
        </strong>
      </div>

      <details class="subject-facts">
        <summary>Detalles de la materia</summary>
        <div class="detail-facts">
          <div>
            <span class="subject-card-label">Profesor/a</span>
            <strong>{{ subject.teacherName || 'Sin docente cargado' }}</strong>
            <a v-if="subject.teacherPhone" :href="`tel:${subject.teacherPhone}`" class="teacher-phone">
              {{ subject.teacherPhone }}
            </a>
            <a v-if="subject.teacherEmail" :href="`mailto:${subject.teacherEmail}`" class="teacher-email">
              {{ subject.teacherEmail }}
            </a>
          </div>
          <div>
            <span class="subject-card-label">Horarios</span>
            <div v-if="subject.schedules?.length" class="chip-list">
              <span v-for="slot in subject.schedules" :key="slot.id" class="chip">
                {{ weekdayLabel(slot.weekday) }} {{ slot.startTime }}–{{ slot.endTime }}
              </span>
            </div>
            <span v-else>Sin horario cargado</span>
          </div>
        </div>
      </details>

      <el-tabs v-model="activeTab" type="border-card" class="detail-tabs workspace-tabs">
        <el-tab-pane name="sections">
          <template #label>
            <el-tooltip content="Secciones de Estudio" placement="top" :show-after="600">
              <span class="tab-label">
                <el-icon aria-hidden="true"><Collection /></el-icon>
                <span class="tab-label-count" aria-hidden="true">{{ store.sections.length }}</span>
                <span class="sr-only">Secciones de Estudio ({{ store.sections.length }})</span>
              </span>
            </el-tooltip>
          </template>

          <div class="workspace-section-toolbar">
            <span>{{ store.sections.length }} {{ store.sections.length === 1 ? 'sección' : 'secciones' }}</span>
            <el-button type="primary" plain size="small" @click="openSectionView()">+ Nueva sección</el-button>
          </div>

          <div v-if="store.sections.length" class="study-cards">
            <el-card
              v-for="section in store.sections"
              :key="section.id"
              class="study-card"
              shadow="never"
            >
              <template #header>
                <div class="study-card-header">
                  <strong>{{ section.title }}</strong>
                  <el-dropdown trigger="click" @command="(command) => onSectionCommand(command, section)">
                    <button type="button" class="study-card-more" aria-label="Acciones de la sección">
                      <el-icon><MoreFilled /></el-icon>
                    </button>
                    <template #dropdown>
                      <el-dropdown-menu>
                        <el-dropdown-item command="edit">Editar sección</el-dropdown-item>
                        <el-dropdown-item command="delete" divided>Borrar sección</el-dropdown-item>
                      </el-dropdown-menu>
                    </template>
                  </el-dropdown>
                </div>
              </template>

              <div class="study-card-stats">
                <div class="study-card-stat">
                  <span class="study-card-stat-value">{{ sectionNotes(section).length }}</span>
                  <span>{{ sectionNotes(section).length === 1 ? 'nota' : 'notas' }}</span>
                </div>
                <div class="study-card-stat">
                  <span class="study-card-stat-value">{{ sectionFiles(section).length }}</span>
                  <span>{{ sectionFiles(section).length === 1 ? 'archivo' : 'archivos' }}</span>
                </div>
              </div>

              <template #footer>
                <el-button class="study-card-view" text type="primary" @click="openSectionView(section)">
                  Ver más →
                </el-button>
              </template>
            </el-card>
          </div>

          <el-empty v-else description="Todavía no hay secciones en esta materia.">
            <el-button type="primary" @click="openSectionView()">Crear la primera</el-button>
          </el-empty>
        </el-tab-pane>

        <el-tab-pane name="files">
          <template #label>
            <el-tooltip content="Archivos Generales" placement="top" :show-after="600">
              <span class="tab-label">
                <el-icon aria-hidden="true"><FolderOpened /></el-icon>
                <span class="tab-label-count" aria-hidden="true">{{ subjectDocuments.length }}</span>
                <span class="sr-only">Archivos Generales ({{ subjectDocuments.length }})</span>
              </span>
            </el-tooltip>
          </template>
          <SubjectFileUploader
            :subjects="store.subjects"
            :subject-id="subjectId"
            @uploaded="store.fetchFiles(subjectId)"
          />
        </el-tab-pane>

        <el-tab-pane name="audios">
          <template #label>
            <el-tooltip content="Audios" placement="top" :show-after="600">
              <span class="tab-label">
                <el-icon aria-hidden="true"><Headset /></el-icon>
                <span class="tab-label-count" aria-hidden="true">{{ subjectAudios.length }}</span>
                <span class="sr-only">Audios ({{ subjectAudios.length }})</span>
              </span>
            </el-tooltip>
          </template>
          <SubjectAudioUploader :subject-id="subjectId" />
        </el-tab-pane>

        <el-tab-pane name="reminders">
          <template #label>
            <el-tooltip content="Recordatorios" placement="top" :show-after="600">
              <span class="tab-label">
                <el-icon aria-hidden="true"><Bell /></el-icon>
                <span class="tab-label-count" aria-hidden="true">{{ store.reminders.length }}</span>
                <span class="sr-only">Recordatorios ({{ store.reminders.length }})</span>
              </span>
            </el-tooltip>
          </template>

          <div class="workspace-section-toolbar">
            <span>
              {{ store.reminders.length }}
              {{ store.reminders.length === 1 ? 'recordatorio' : 'recordatorios' }}
            </span>
            <el-button type="primary" plain size="small" @click="openReminderDialog()">
              + Nuevo recordatorio
            </el-button>
          </div>

          <div v-if="reminderGrades.length" class="reminder-grades">
            <strong>Notas obtenidas</strong>
            <div class="reminder-grade-list">
              <span v-for="reminder in reminderGrades" :key="reminder.id" class="reminder-grade">
                {{ reminderTypeLabel(reminder.type) }} · {{ reminder.title }}:
                <b>{{ reminder.grade }}</b>
              </span>
            </div>
          </div>

          <div v-if="sortedReminders.length" class="reminder-list">
            <el-card
              v-for="reminder in sortedReminders"
              :key="reminder.id"
              class="reminder-card"
              shadow="never"
            >
              <template #header>
                <div class="reminder-card-header">
                  <div class="reminder-card-title">
                    <el-tag :type="reminderTypeTag(reminder.type)" size="small" effect="light">
                      {{ reminderTypeLabel(reminder.type) }}
                    </el-tag>
                    <strong>{{ reminder.title }}</strong>
                  </div>
                  <el-dropdown
                    trigger="click"
                    @command="(command) => onReminderCommand(command, reminder)"
                  >
                    <button type="button" class="study-card-more" aria-label="Acciones del recordatorio">
                      <el-icon><MoreFilled /></el-icon>
                    </button>
                    <template #dropdown>
                      <el-dropdown-menu>
                        <el-dropdown-item command="edit">Editar recordatorio</el-dropdown-item>
                        <el-dropdown-item command="delete" divided>Borrar recordatorio</el-dropdown-item>
                      </el-dropdown-menu>
                    </template>
                  </el-dropdown>
                </div>
              </template>

              <div class="reminder-card-meta">
                <span class="reminder-date">{{ formatReminderDate(reminder) }}</span>
                <el-tag v-if="isReminderPast(reminder)" type="info" size="small" effect="plain">
                  Vencido
                </el-tag>
                <el-tag
                  v-if="reminder.grade"
                  type="success"
                  size="small"
                  effect="dark"
                  class="reminder-grade-tag"
                >
                  Nota: {{ reminder.grade }}
                </el-tag>
              </div>
              <p v-if="reminder.description" class="reminder-description">
                {{ reminder.description }}
              </p>
            </el-card>
          </div>

          <el-empty v-else description="Todavía no hay recordatorios en esta materia.">
            <el-button type="primary" @click="openReminderDialog()">Crear el primero</el-button>
          </el-empty>
        </el-tab-pane>

        <el-tab-pane name="grades">
          <template #label>
            <el-tooltip content="Calificaciones" placement="top" :show-after="600">
              <span class="tab-label">
                <el-icon aria-hidden="true"><Medal /></el-icon>
                <span class="tab-label-count" aria-hidden="true">{{ store.grades.length }}</span>
                <span class="sr-only">Calificaciones ({{ store.grades.length }})</span>
              </span>
            </el-tooltip>
          </template>

          <div class="workspace-section-toolbar">
            <span>
              {{ store.grades.length }}
              {{ store.grades.length === 1 ? 'calificación' : 'calificaciones' }}
            </span>
            <el-button type="primary" plain size="small" @click="openGradeDialog()">
              + Nueva calificación
            </el-button>
          </div>

          <div v-if="sortedGrades.length" class="grade-list">
            <el-card
              v-for="grade in sortedGrades"
              :key="grade.id"
              class="grade-card"
              shadow="never"
            >
              <template #header>
                <div class="grade-card-header">
                  <div class="grade-card-title">
                    <el-tag type="success" size="small" effect="dark">{{ grade.grade }}</el-tag>
                    <strong>{{ formatGradeDate(grade.gradedAt) }}</strong>
                  </div>
                  <el-dropdown trigger="click" @command="(command) => onGradeCommand(command, grade)">
                    <button type="button" class="study-card-more" aria-label="Acciones de la calificación">
                      <el-icon><MoreFilled /></el-icon>
                    </button>
                    <template #dropdown>
                      <el-dropdown-menu>
                        <el-dropdown-item command="edit">Editar calificación</el-dropdown-item>
                        <el-dropdown-item command="delete" divided>Borrar calificación</el-dropdown-item>
                      </el-dropdown-menu>
                    </template>
                  </el-dropdown>
                </div>
              </template>

              <p v-if="grade.description" class="grade-description">{{ grade.description }}</p>
              <p v-else class="empty-hint">Sin descripción.</p>

              <div v-if="gradeImages(grade).length" class="grade-image-thumbnails">
                <a
                  v-for="file in gradeImages(grade)"
                  :key="file.id"
                  :href="mediaUrl(file.url)"
                  target="_blank"
                  rel="noopener"
                  :title="file.originalName"
                >
                  <img :src="mediaUrl(file.url)" :alt="file.originalName" />
                </a>
              </div>
            </el-card>
          </div>

          <el-empty v-else description="Todavía no hay calificaciones en esta materia.">
            <el-button type="primary" @click="openGradeDialog()">Crear la primera</el-button>
          </el-empty>
        </el-tab-pane>

        <el-tab-pane name="review">
          <template #label>
            <el-tooltip content="Repaso" placement="top" :show-after="600">
              <span class="tab-label">
                <el-icon aria-hidden="true"><Reading /></el-icon>
                <span class="tab-label-count" aria-hidden="true">{{ dueCards.length }}</span>
                <span class="sr-only">Repaso ({{ dueCards.length }})</span>
              </span>
            </el-tooltip>
          </template>

          <div class="workspace-section-toolbar">
            <span>
              {{ dueCards.length }}
              {{ dueCards.length === 1 ? 'tarjeta para repasar' : 'tarjetas para repasar' }}
              de {{ store.studyCards.length }} generadas
            </span>
            <el-button type="primary" plain size="small" @click="generateCards">
              Generar de mis notas
            </el-button>
          </div>

          <template v-if="currentCard">
            <div class="review-progress">
              {{ studyCardIndex + 1 }} / {{ dueCards.length }} ·
              {{ currentCard.repetitions }} {{ currentCard.repetitions === 1 ? 'repaso' : 'repasos' }}
            </div>

            <div
              class="review-flashcard"
              :class="{ revealed: studyCardRevealed }"
              role="button"
              tabindex="0"
              :aria-expanded="studyCardRevealed"
              @click="studyCardRevealed = !studyCardRevealed"
              @keydown.enter.prevent="studyCardRevealed = !studyCardRevealed"
              @keydown.space.prevent="studyCardRevealed = !studyCardRevealed"
            >
              <span class="review-flashcard-label">
                {{ studyCardRevealed ? 'Respuesta' : 'Pregunta' }}
              </span>
              <strong class="review-flashcard-front">{{ currentCard.front }}</strong>
              <template v-if="studyCardRevealed">
                <span class="review-flashcard-divider"></span>
                <div class="review-flashcard-back">
                  <MarkdownView :source="currentCard.back" />
                </div>
              </template>
              <span v-else class="review-flashcard-hint">Tocá para ver la respuesta</span>
            </div>

            <div class="review-actions">
              <el-button @click="reviewCard('repeat')" :loading="studyCardBusy">Repetir</el-button>
              <el-button v-if="studyCardRevealed" type="success" @click="reviewCard('known')" :loading="studyCardBusy">
                Lo sé
              </el-button>
              <el-button v-else text type="primary" @click="skipCard">Ver otra</el-button>
            </div>
          </template>

          <el-empty v-else :description="store.studyCards.length ? 'No hay tarjetas pendientes. ¡Bien ahí!' : 'Todavía no hay tarjetas: generálas desde tus notas.'">
            <el-button type="primary" @click="generateCards">Generar de mis notas</el-button>
          </el-empty>
        </el-tab-pane>
      </el-tabs>

      <SubjectFormDialog
        v-model="editVisible"
        v-model:career-id="subject.careerId"
        :careers="store.careers"
        :subject="subject"
        @saved="onSubjectSaved"
      />

      <SubjectReminderDialog
        v-model="reminderDialogVisible"
        :subject-id="subjectId"
        :reminder="editingReminder"
      />

      <SubjectGradeDialog
        v-model="gradeDialogVisible"
        :subject-id="subjectId"
        :grade="editingGrade"
      />
    </el-card>

    <el-card v-else class="workspace-main subject-detail-card workspace-card" shadow="never">
      <el-empty description="No se encontró la materia.">
        <el-button type="primary" @click="router.push({ name: 'subjects' })">Volver a Mis materias</el-button>
      </el-empty>
    </el-card>
  </div>
</template>

<style scoped>
.detail-title-block {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  flex-wrap: wrap;
}

.detail-title-copy {
  flex: 1;
  min-width: 0;
}

.workspace-title-row.has-image {
  align-items: flex-start;
  min-height: 180px;
  padding: 14px 14px 14px 16px;
  border-radius: 12px;
  background-image: var(--header-image);
  background-position: center;
  background-size: cover;
  box-shadow: inset 0 0 0 999px rgba(0, 0, 0, 0.45);
}

@media (max-width: 600px) {
  .workspace-title-row.has-image {
    min-height: 140px;
  }
}

.workspace-title-row.has-image h1,
.workspace-title-row.has-image .materia-detalle-subtitulo {
  color: #fff;
}

.materia-detalle-subtitulo {
  display: block;
  margin-top: 4px;
  color: var(--el-text-color-secondary);
  font-size: 13px;
}

.materia-detalle-descripcion {
  margin: 14px 0 0;
  color: var(--el-text-color-regular);
  font-size: 14px;
  line-height: 1.5;
}

.subject-next-event {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: 14px;
  padding: 12px 14px 12px 18px;
  border: 1px solid var(--app-border);
  border-radius: 12px;
  background: var(--app-fill);
}

.subject-next-event-main {
  display: grid;
  gap: 4px;
  min-width: 0;
}

.subject-next-event-label {
  color: var(--app-muted);
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.subject-next-event-title {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  min-width: 0;
}

.subject-next-event-title strong {
  font-size: 14px;
  overflow-wrap: anywhere;
}

.subject-next-event-date {
  color: var(--app-muted);
  font-size: 12px;
}

.subject-next-event-countdown {
  flex: 0 0 auto;
  color: var(--subject-color, var(--app-accent));
  font-size: 14px;
  white-space: nowrap;
}

.subject-actions-more {
  align-self: flex-start;
}

.workspace-title-row.has-image .subject-actions-more {
  color: #fff;
}

.workspace-title-row.has-image .subject-actions-more:hover {
  background: rgba(255, 255, 255, 0.16);
  color: #fff;
}

@media (max-width: 600px) {
  .subject-actions-dropdown {
    position: absolute;
    top: 14px;
    right: 10px;
  }

  .detail-title-block {
    padding-right: 44px;
  }

  .subject-next-event {
    align-items: flex-start;
    flex-direction: column;
    gap: 8px;
    padding: 12px;
  }

  .subject-next-event-countdown {
    white-space: normal;
  }

  .review-flashcard {
    min-height: 200px;
    padding: 16px;
  }
}

.review-progress {
  margin-bottom: 8px;
  color: var(--app-muted);
  font-size: 12px;
  font-weight: 600;
}

.review-flashcard {
  display: flex;
  flex-direction: column;
  gap: 10px;
  width: 100%;
  min-height: 240px;
  padding: 22px;
  border: 1px solid var(--app-border);
  border-radius: 14px;
  background: var(--app-fill);
  color: var(--el-text-color-primary);
  text-align: left;
  cursor: pointer;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.review-flashcard:hover {
  border-color: var(--subject-color, var(--app-accent));
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
}

.review-flashcard.revealed {
  background: var(--el-bg-color-overlay);
}

.review-flashcard-label {
  color: var(--subject-color, var(--app-accent));
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.review-flashcard-front {
  font-size: 20px;
  line-height: 1.35;
  overflow-wrap: anywhere;
  white-space: pre-wrap;
}

.review-flashcard-divider {
  width: 40px;
  height: 2px;
  border-radius: 2px;
  background: var(--subject-color, var(--app-accent));
}

.review-flashcard-back {
  max-height: 260px;
  overflow-y: auto;
  color: var(--el-text-color-regular);
  font-size: 14px;
  line-height: 1.6;
  overflow-wrap: anywhere;
}

.review-flashcard-hint {
  margin-top: auto;
  color: var(--app-muted);
  font-size: 12px;
}

.review-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 12px;
}

.review-actions .el-button {
  flex: 1 1 140px;
  margin-left: 0;
}
</style>
