<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useCareerStore } from '../stores/careers'
import SubjectFormDialog from '../components/SubjectFormDialog.vue'
import SubjectFileUploader from '../components/SubjectFileUploader.vue'
import { weekdayLabel } from '../utils/schedule'

const route = useRoute()
const router = useRouter()
const store = useCareerStore()

const subjectId = computed(() => String(route.params.id || ''))
const subject = computed(() => store.subjects.find((item) => item.id === subjectId.value) || null)
const kindLabel = computed(() => (subject.value?.kind === 'promotional' ? 'Promocional' : 'Regular'))
const kindTagType = computed(() => (subject.value?.kind === 'promotional' ? 'warning' : 'info'))

const loading = ref(false)
const editVisible = ref(false)
const activeTab = ref('sections')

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
  if (!subjectId.value) return
  loading.value = true

  try {
    if (!store.subjects.length) await store.loadOverview()
    await Promise.all([store.fetchFiles(subjectId.value), store.fetchSections(subjectId.value)])
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo cargar la materia.')
  } finally {
    loading.value = false
  }
}

watch(subjectId, load, { immediate: true })

function openSectionView(section = null, mode = 'view') {
  router.push({
    name: section ? 'section-detail' : 'section-new',
    params: {
      subjectId: subjectId.value,
      ...(section ? { sectionId: section.id } : {}),
    },
    query: section && mode === 'edit' ? { edit: '1' } : {},
  })
}

async function onSubjectSaved() {
  await store.loadOverview()
  ElMessage.success('Materia actualizada.')
}

async function removeSubject() {
  if (!subject.value) return

  await ElMessageBox.confirm(`¿Borrar la materia “${subject.value.name}”?`, 'Confirmar', {
    confirmButtonText: 'Borrar',
    cancelButtonText: 'Cancelar',
    type: 'warning',
  })

  try {
    await store.deleteSubject(subject.value.careerId, subject.value.id)
    ElMessage.success('Materia borrada.')
    router.push({ name: 'subjects' })
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar la materia.')
  }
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
</script>

<template>
  <div v-loading="loading" class="subject-workspace">
    <section v-if="subject" class="workspace-main">
      <el-breadcrumb separator="/" class="workspace-breadcrumb">
        <el-breadcrumb-item :to="{ name: 'dashboard' }">Inicio</el-breadcrumb-item>
        <el-breadcrumb-item :to="{ name: 'subjects' }">Materias</el-breadcrumb-item>
        <el-breadcrumb-item>{{ subject.name }}</el-breadcrumb-item>
      </el-breadcrumb>

      <div class="workspace-title-row">
        <div>
          <div class="workspace-title-line">
            <h1>{{ subject.name }}</h1>
            <el-tag :type="kindTagType" size="small" effect="dark">{{ kindLabel }}</el-tag>
          </div>
          <p>{{ subject.careerName || 'Sin carrera' }} · {{ subject.status === 'active' ? 'Activa' : 'Inactiva' }}</p>
        </div>
        <div class="detail-actions">
          <el-button size="small" @click="editVisible = true">Editar</el-button>
          <el-button size="small" type="danger" plain @click="removeSubject">Borrar</el-button>
        </div>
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
          <div v-if="subject.description">
            <span class="subject-card-label">Descripción</span>
            <p>{{ subject.description }}</p>
          </div>
        </div>
      </details>

      <el-tabs v-model="activeTab" class="detail-tabs workspace-tabs">
        <el-tab-pane name="sections">
          <template #label><span>Secciones de Estudio</span></template>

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
          <template #label><span>Archivos Generales</span></template>
          <SubjectFileUploader
            :subjects="store.subjects"
            :subject-id="subjectId"
            @uploaded="store.fetchFiles(subjectId)"
          />
        </el-tab-pane>
      </el-tabs>

      <SubjectFormDialog
        v-model="editVisible"
        v-model:career-id="subject.careerId"
        :careers="store.careers"
        :subject="subject"
        @saved="onSubjectSaved"
      />
    </section>

    <section v-else class="workspace-main">
      <el-empty description="No se encontró la materia.">
        <el-button type="primary" @click="router.push({ name: 'subjects' })">Volver a Mis materias</el-button>
      </el-empty>
    </section>
  </div>
</template>
