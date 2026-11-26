<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useCareerStore } from '../stores/careers'
import SubjectFormDialog from '../components/SubjectFormDialog.vue'
import SubjectFileUploader from '../components/SubjectFileUploader.vue'
import { weekdayLabel } from '../utils/schedule'
import { buildWeeklySchedule } from '../utils/weeklySchedule'

const props = defineProps({ id: { type: String, required: true } })

const store = useCareerStore()
const router = useRouter()

const dialogVisible = ref(false)
const editing = ref(null)
const careerForNewSubject = ref('')

const careersForDialog = computed(() => store.careers)
const uploaderSubjects = computed(() => store.detail?.subjects || [])

const weeklySchedule = computed(() => buildWeeklySchedule(store.detail?.subjects || []))

const hasSchedule = computed(() => weeklySchedule.value.some((day) => day.blocks.length > 0))
const scheduledSubjectsCount = computed(
  () => (store.detail?.subjects || []).filter((subject) => (subject.schedules || []).length > 0).length,
)
const teacherCards = computed(() =>
  (store.detail?.subjects || []).filter((subject) => subject.teacherName || subject.teacherPhone),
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
    await store.fetchCareer(props.id)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo cargar la carrera.')
    router.push({ name: 'careers' })
  }
}

onMounted(load)
watch(() => props.id, load)

function openCreate() {
  editing.value = null
  careerForNewSubject.value = id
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
    await store.deleteSubject(props.id, subject.id)
    ElMessage.success('Materia borrada.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar.')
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
              <div v-for="block in day.blocks" :key="block.id" class="schedule-block">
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
              <a v-if="subject.teacherPhone" :href="`tel:${subject.teacherPhone}`" class="teacher-phone">
                {{ subject.teacherPhone }}
              </a>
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
            <article v-for="subject in store.detail.subjects" :key="subject.id" class="subject-card">
              <header class="subject-card-header">
                <div>
                  <h3>{{ subject.name }}</h3>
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

              <div v-if="subject.teacherName || subject.teacherPhone" class="subject-card-section">
                <span class="subject-card-label">Profesor/a</span>
                <div>{{ subject.teacherName || 'Sin nombre' }}</div>
                <a v-if="subject.teacherPhone" :href="`tel:${subject.teacherPhone}`" class="teacher-phone">
                  {{ subject.teacherPhone }}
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
  </div>
</template>
