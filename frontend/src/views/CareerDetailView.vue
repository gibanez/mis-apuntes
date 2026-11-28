<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useAuthStore } from '../stores/auth'
import { useCareerStore } from '../stores/careers'
import SubjectFormDialog from '../components/SubjectFormDialog.vue'
import SubjectFileUploader from '../components/SubjectFileUploader.vue'
import { weekdayLabel } from '../utils/schedule'
import { buildWeeklySchedule } from '../utils/weeklySchedule'
import { subjectColorStyle } from '../utils/subjectColor'

const props = defineProps({ careerSlug: { type: String, required: true } })

const store = useCareerStore()
const auth = useAuthStore()

const careerId = computed(
  () =>
    store.detail?.id ||
    store.careers.find((career) => career.slug === props.careerSlug)?.id ||
    props.careerSlug,
)
const router = useRouter()

const dialogVisible = ref(false)
const editing = ref(null)
const careerForNewSubject = ref('')

const groupDialogVisible = ref(false)
const editingGroup = ref(null)
const groupForm = reactive({ name: '', moveSubjectsTo: '' })

const careersForDialog = computed(() => store.careers)
const uploaderSubjects = computed(() => store.detail?.subjects || [])

const yearGroups = computed(() => store.yearGroupsForCareer(careerId.value))
const movingOptions = computed(() =>
  yearGroups.value.filter((group) => group.id !== editingGroup.value?.id),
)

function yearGroupName(groupId) {
  return store.yearGroupName(groupId) || 'Sin año'
}

function subjectsInGroup(groupId) {
  return (store.detail?.subjects || []).filter((subject) => subject.yearGroupId === groupId).length
}

const weeklySchedule = computed(() => buildWeeklySchedule(store.detail?.subjects || []))

const hasSchedule = computed(() => weeklySchedule.value.some((day) => day.blocks.length > 0))
const scheduledSubjectsCount = computed(
  () => (store.detail?.subjects || []).filter((subject) => (subject.schedules || []).length > 0).length,
)
const teacherCards = computed(() =>
  (store.detail?.subjects || []).filter(
    (subject) => subject.teacherName || subject.teacherPhone || subject.teacherEmail,
  ),
)

function schedulesLabel(subject) {
  if (!subject.schedules?.length) return '—'
  return subject.schedules
    .map((slot) => `${weekdayLabel(slot.weekday)} ${slot.startTime}–${slot.endTime}`)
    .join(' · ')
}

async function load() {
  try {
    if (store.careers.length === 0) {
      await store.fetchCareers()
    }
    await store.fetchCareer(props.careerSlug)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo cargar la carrera.')
    router.push({ name: 'careers' })
  }
}

onMounted(load)
watch(() => props.careerSlug, load)

function openCreate() {
  editing.value = null
  careerForNewSubject.value = careerId.value
  dialogVisible.value = true
}

function openEdit(subject) {
  editing.value = subject
  dialogVisible.value = true
}

async function remove(subject) {
  await ElMessageBox.confirm(`¿Borrar la materia “${subject.name}”?`, 'Confirmar', {
    confirmButtonText: 'Borrar',
    cancelButtonText: 'Cancelar',
    type: 'warning',
  })
  try {
    await store.deleteSubject(careerId.value, subject.id)
    ElMessage.success('Materia borrada.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar.')
  }
}

function openGroupCreate() {
  editingGroup.value = null
  groupForm.name = ''
  groupForm.moveSubjectsTo = ''
  groupDialogVisible.value = true
}

function openGroupEdit(group) {
  editingGroup.value = group
  groupForm.name = group.name
  groupForm.moveSubjectsTo = ''
  groupDialogVisible.value = true
}

async function saveGroup() {
  if (!groupForm.name.trim()) {
    ElMessage.warning('El nombre del año es obligatorio.')
    return
  }

  try {
    if (editingGroup.value) {
      await store.updateYearGroup(careerId.value, editingGroup.value.id, {
        name: groupForm.name.trim(),
        moveSubjectsTo: groupForm.moveSubjectsTo || null,
      })
      ElMessage.success('Año actualizado.')
    } else {
      await store.createYearGroup(careerId.value, { name: groupForm.name.trim() })
      ElMessage.success('Año agregado.')
    }
    groupDialogVisible.value = false
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo guardar el año.')
  }
}

async function removeGroup(group) {
  const count = subjectsInGroup(group.id)
  const detail = count
    ? ` Las ${count} materias de este año quedarán sin agrupar. Si querés moverlas, usá Editar antes de borrar.`
    : ''
  await ElMessageBox.confirm(`¿Borrar el año “${group.name}”?${detail}`, 'Confirmar', {
    confirmButtonText: 'Borrar',
    cancelButtonText: 'Cancelar',
    type: 'warning',
  })

  try {
    await store.deleteYearGroup(careerId.value, group.id)
    if (auth.defaultYearGroupId === group.id) {
      try {
        await auth.updateProfile({ defaultYearGroupId: null })
      } catch (error) {
        // La FK ya limpia la preferencia en el servidor.
      }
    }
    ElMessage.success('Año borrado.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar el año.')
  }
}
</script>

<template>
  <div>
    <div class="breadcrumb-bar">
      <el-breadcrumb separator="/">
        <el-breadcrumb-item :to="{ name: 'careers' }">Mis carreras</el-breadcrumb-item>
        <el-breadcrumb-item>{{ store.detail?.name || 'Carrera' }}</el-breadcrumb-item>
      </el-breadcrumb>
    </div>

    <div v-loading="store.loading">
      <template v-if="store.detail">
        <div class="page-toolbar">
          <div>
            <h1>{{ store.detail.name }}</h1>
            <p>
              {{ store.detail.description || 'Sin descripción' }}
              <span v-if="store.detail.durationSemesters">
                · {{ store.detail.durationSemesters }} semestres
              </span>
            </p>
          </div>
          <el-button type="primary" @click="openCreate">Nueva materia</el-button>
        </div>

        <el-card class="year-groups-card">
          <template #header>
            <div class="page-toolbar" style="margin-bottom: 0">
              <span>Años de la carrera</span>
              <el-button size="small" type="primary" plain @click="openGroupCreate">Nuevo año</el-button>
            </div>
          </template>

          <div v-if="yearGroups.length" class="year-group-list">
            <article v-for="group in yearGroups" :key="group.id" class="year-group-row">
              <div class="year-group-info">
                <strong>{{ group.name }}</strong>
                <span>{{ subjectsInGroup(group.id) }} materias</span>
              </div>
              <div class="year-group-actions">
                <el-button size="small" @click="openGroupEdit(group)">Editar</el-button>
                <el-button size="small" type="danger" plain @click="removeGroup(group)">Borrar</el-button>
              </div>
            </article>
          </div>
          <p v-else class="empty-hint">
            Todavía no hay años. Creá “Año 1”, “Año 2”, etc. para agrupar materias.
          </p>
        </el-card>

        <el-card class="schedule-card">
          <template #header>
            <div class="page-toolbar" style="margin-bottom: 0">
              <span>Horario semanal</span>
              <span class="empty-hint">{{ scheduledSubjectsCount }} materias con horario</span>
            </div>
          </template>

          <div v-if="hasSchedule" class="schedule-grid">
            <div
              v-for="day in weeklySchedule"
              :key="day.value"
              class="schedule-day"
              :class="{ 'is-empty': day.blocks.length === 0 }"
            >
              <div class="schedule-day-header">{{ day.label }}</div>
              <div v-if="day.blocks.length === 0" class="schedule-empty">—</div>
              <div
                v-for="block in day.blocks"
                :key="block.id"
                class="schedule-block subject-color-accent"
                :style="subjectColorStyle(block)"
              >
                <strong>{{ block.subjectName }}</strong>
                <span>{{ block.startTime }} – {{ block.endTime }}</span>
              </div>
            </div>
          </div>
          <p v-else class="empty-hint">
            Todavía no hay horarios. Editá una materia y marcá los bloques en que se dicta.
          </p>
        </el-card>

        <el-card v-if="teacherCards.length" class="teacher-card">
          <template #header>
            <div class="page-toolbar" style="margin-bottom: 0">
              <span>Profesores/as</span>
              <span class="empty-hint">{{ teacherCards.length }} con datos de contacto</span>
            </div>
          </template>

          <div class="teacher-list">
            <div v-for="subject in teacherCards" :key="subject.id" class="teacher-row">
              <div class="teacher-who">
                <strong>{{ subject.name }}</strong>
                <span v-if="subject.teacherName">{{ subject.teacherName }}</span>
              </div>
              <div class="teacher-contacts">
                <a v-if="subject.teacherPhone" :href="`tel:${subject.teacherPhone}`" class="teacher-phone">
                  {{ subject.teacherPhone }}
                </a>
                <a v-if="subject.teacherEmail" :href="`mailto:${subject.teacherEmail}`" class="teacher-email">
                  {{ subject.teacherEmail }}
                </a>
              </div>
            </div>
          </div>
        </el-card>

        <el-card>
          <template #header>
            <div class="page-toolbar" style="margin-bottom: 0">
              <span>Materias</span>
              <span class="empty-hint">{{ store.detail.subjects.length }} en total</span>
            </div>
          </template>

          <el-table
            class="subjects-table"
            :data="store.detail.subjects"
            empty-text="Esta carrera todavía no tiene materias."
          >
            <el-table-column prop="name" label="Materia" min-width="160" />
            <el-table-column label="Año" width="120">
              <template #default="{ row }">
                <el-tag v-if="row.yearGroupId" size="small" type="info">
                  {{ yearGroupName(row.yearGroupId) }}
                </el-tag>
                <span v-else>—</span>
              </template>
            </el-table-column>
            <el-table-column label="Horarios" min-width="220">
              <template #default="{ row }">{{ schedulesLabel(row) }}</template>
            </el-table-column>
            <el-table-column label="Profesor/a" min-width="150">
              <template #default="{ row }">
                <span v-if="row.teacherName">{{ row.teacherName }}</span>
                <span v-else>—</span>
              </template>
            </el-table-column>
            <el-table-column prop="description" label="Descripción" min-width="200">
              <template #default="{ row }">{{ row.description || '—' }}</template>
            </el-table-column>
            <el-table-column label="Estado" width="110">
              <template #default="{ row }">
                <el-tag :type="row.status === 'active' ? 'success' : 'info'" size="small">
                  {{ row.status === 'active' ? 'Activa' : 'Inactiva' }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column label="Acciones" width="170">
              <template #default="{ row }">
                <div class="table-actions">
                  <el-button size="small" @click="openEdit(row)">Editar</el-button>
                  <el-button size="small" type="danger" plain @click="remove(row)">Borrar</el-button>
                </div>
              </template>
            </el-table-column>
          </el-table>

          <div class="subject-cards">
            <article
              v-for="subject in store.detail.subjects"
              :key="subject.id"
              class="subject-card subject-color-accent"
              :style="subjectColorStyle(subject)"
            >
              <header class="subject-card-header">
                <div>
                  <div class="subject-title-line">
                    <span class="subject-color-dot" aria-hidden="true"></span>
                    <h3>{{ subject.name }}</h3>
                    <el-tag v-if="subject.yearGroupId" size="small" type="info" effect="plain">
                      {{ yearGroupName(subject.yearGroupId) }}
                    </el-tag>
                  </div>
                  <p>{{ subject.description || 'Sin descripción' }}</p>
                </div>
                <el-tag :type="subject.status === 'active' ? 'success' : 'info'" size="small">
                  {{ subject.status === 'active' ? 'Activa' : 'Inactiva' }}
                </el-tag>
              </header>

              <div v-if="subject.schedules?.length" class="subject-card-section">
                <span class="subject-card-label">Horarios</span>
                <div class="chip-list">
                  <span v-for="slot in subject.schedules" :key="slot.id" class="chip">
                    {{ weekdayLabel(slot.weekday) }} {{ slot.startTime }}–{{ slot.endTime }}
                  </span>
                </div>
              </div>

              <div v-if="subject.teacherName || subject.teacherPhone || subject.teacherEmail" class="subject-card-section">
                <span class="subject-card-label">Profesor/a</span>
                <div>{{ subject.teacherName || 'Sin nombre' }}</div>
                <a v-if="subject.teacherPhone" :href="`tel:${subject.teacherPhone}`" class="teacher-phone">
                  {{ subject.teacherPhone }}
                </a>
                <a v-if="subject.teacherEmail" :href="`mailto:${subject.teacherEmail}`" class="teacher-email">
                  {{ subject.teacherEmail }}
                </a>
              </div>

              <footer class="subject-card-actions">
                <el-button size="small" @click="openEdit(subject)">Editar</el-button>
                <el-button size="small" type="danger" plain @click="remove(subject)">Borrar</el-button>
              </footer>
            </article>
          </div>
        </el-card>

        <SubjectFileUploader :subjects="uploaderSubjects" :subject-id="id" />
      </template>
    </div>

    <SubjectFormDialog
      v-model="dialogVisible"
      v-model:career-id="careerForNewSubject"
      :careers="careersForDialog"
      :subject="editing"
      @saved="load"
    />

    <el-dialog
      v-model="groupDialogVisible"
      :title="editingGroup ? 'Editar año' : 'Nuevo año'"
      width="min(460px, calc(100vw - 24px))"
    >
      <el-form label-position="top" @submit.prevent="saveGroup">
        <el-form-item label="Nombre" required>
          <el-input v-model="groupForm.name" maxlength="120" placeholder="Ej. Año 1" />
        </el-form-item>
        <el-form-item v-if="editingGroup" label="Mover sus materias a">
          <el-select
            v-model="groupForm.moveSubjectsTo"
            clearable
            placeholder="Sin mover"
            style="width: 100%"
          >
            <el-option
              v-for="group in movingOptions"
              :key="group.id"
              :label="group.name"
              :value="group.id"
            />
          </el-select>
          <span class="section-hint">
            Si elegís un año, las materias de este grupo se mueven ahí al guardar.
          </span>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="groupDialogVisible = false">Cancelar</el-button>
        <el-button type="primary" @click="saveGroup">Guardar</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.year-group-list {
  display: grid;
  gap: 8px;
}

.year-group-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 10px 12px;
  border: 1px solid var(--el-border-color-light);
  border-radius: 8px;
}

.year-group-info {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 12px;
  min-width: 0;
}

.year-group-info span {
  color: var(--el-text-color-secondary);
  font-size: 13px;
}

.year-group-actions {
  display: flex;
  flex-shrink: 0;
  gap: 6px;
}

@media (max-width: 600px) {
  .year-group-row {
    flex-direction: column;
    align-items: stretch;
  }

  .year-group-actions {
    justify-content: flex-end;
  }
}
</style>
