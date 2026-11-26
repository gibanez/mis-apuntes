<script setup>
import { computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { useAuthStore } from '../stores/auth'
import { useCareerStore } from '../stores/careers'
import SubjectFileUploader from '../components/SubjectFileUploader.vue'
import { buildWeeklySchedule } from '../utils/weeklySchedule'

const auth = useAuthStore()
const store = useCareerStore()
const router = useRouter()

const recentSubjects = computed(() => store.subjects.slice(0, 5))
const activeSubjectsCount = computed(
  () => store.subjects.filter((subject) => subject.status === 'active').length,
)
const weeklySchedule = computed(() => buildWeeklySchedule(store.subjects))
const hasSchedule = computed(() => weeklySchedule.value.some((day) => day.blocks.length > 0))
const scheduledSubjectsCount = computed(
  () => store.subjects.filter((subject) => (subject.schedules || []).length > 0).length,
)

onMounted(async () => {
  try {
    await store.loadOverview()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo cargar el resumen.')
  }
})
</script>

<template>
  <div>
    <div class="page-toolbar">
      <div>
        <h1>Hola, {{ auth.displayName }}</h1>
        <p>Cargá apuntes y seguí tus materias desde acá.</p>
      </div>
      <el-button type="primary" @click="router.push({ name: 'subjects' })">Ir a mis materias</el-button>
    </div>

    <div class="dashboard-grid" v-loading="store.loading">
      <el-card class="stat-card">
        <div class="stat-value">{{ store.subjectsCount }}</div>
        <div class="stat-label">Materias</div>
      </el-card>
      <el-card class="stat-card">
        <div class="stat-value">{{ activeSubjectsCount }}</div>
        <div class="stat-label">Materias activas</div>
      </el-card>
      <el-card class="stat-card">
        <div class="stat-value">{{ store.careers.length }}</div>
        <div class="stat-label">Carreras</div>
      </el-card>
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

    <SubjectFileUploader :subjects="store.subjects" class="dashboard-uploader" />

    <el-card class="recent-card">
      <template #header>
        <div class="page-toolbar" style="margin-bottom: 0">
          <span>Materias recientes</span>
          <el-button text type="primary" size="small" @click="router.push({ name: 'subjects' })">
            Ver todas
          </el-button>
        </div>
      </template>

      <div v-if="recentSubjects.length" class="subject-cards">
        <article
          v-for="subject in recentSubjects"
          :key="subject.id"
          class="subject-card subject-card-link"
          role="button"
          tabindex="0"
          @click="router.push({ name: 'subject-detail', params: { id: subject.id } })"
          @keydown.enter.prevent="router.push({ name: 'subject-detail', params: { id: subject.id } })"
        >
          <header class="subject-card-header">
            <div>
              <h3>{{ subject.name }}</h3>
              <p>{{ subject.careerName || 'Sin carrera' }}</p>
            </div>
            <el-tag :type="subject.status === 'active' ? 'success' : 'info'" size="small">
              {{ subject.status === 'active' ? 'Activa' : 'Inactiva' }}
            </el-tag>
          </header>
          <span class="subject-card-open">Ver detalle →</span>
        </article>
      </div>
      <el-empty v-else description="Todavía no hay materias." />
    </el-card>
  </div>
</template>
