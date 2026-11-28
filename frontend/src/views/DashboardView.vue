<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { useCareerStore } from '../stores/careers'
import SubjectFileUploader from '../components/SubjectFileUploader.vue'
import { buildWeeklySchedule } from '../utils/weeklySchedule'
import {
  reminderDateBadge,
  reminderTypeLabel,
  reminderTypeTag,
  upcomingReminders,
} from '../utils/reminders'
import { subjectColorStyle } from '../utils/subjectColor'

const store = useCareerStore()
const router = useRouter()

const eventsLoading = ref(false)

const recentSubjects = computed(() => store.subjects.slice(0, 5))
const weeklySchedule = computed(() => buildWeeklySchedule(store.subjects, { mergeBySubject: true }))
const hasSchedule = computed(() => weeklySchedule.value.some((day) => day.blocks.length > 0))
const scheduledSubjectsCount = computed(
  () => store.subjects.filter((subject) => (subject.schedules || []).length > 0).length,
)
const upcomingEvents = computed(() => upcomingReminders(store.allReminders, 5))

onMounted(async () => {
  try {
    await store.loadOverview()
    eventsLoading.value = true
    await store.loadAllReminders()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo cargar el dashboard.')
  } finally {
    eventsLoading.value = false
  }
})

function openSubject(subjectSlug) {
  router.push({ name: 'subject-detail', params: { subjectSlug } })
}
</script>

<template>
  <div>
    <div class="page-toolbar">
      <div>
        <h1>Dashboard</h1>
        <p>Próximos eventos, horario semanal y carga de apuntes.</p>
      </div>
      <el-button type="primary" @click="router.push({ name: 'subjects' })">
        Ir a mis materias
      </el-button>
    </div>

    <el-card class="events-card" v-loading="eventsLoading">
      <template #header>
        <div class="page-toolbar" style="margin-bottom: 0">
          <span>Próximos eventos</span>
          <span class="empty-hint">Próximos 5 días hábiles (lunes a viernes)</span>
        </div>
      </template>

      <div v-if="upcomingEvents.length" class="event-list">
        <article
          v-for="event in upcomingEvents"
          :key="event.id"
          class="event-item subject-color-accent"
          :style="subjectColorStyle(event)"
          role="button"
          tabindex="0"
          @click="openSubject(event.subjectSlug || event.subjectId)"
          @keydown.enter.prevent="openSubject(event.subjectSlug || event.subjectId)"
        >
          <div class="event-date">
            <strong>{{ reminderDateBadge(event).day }}</strong>
            <span>{{ reminderDateBadge(event).month }}</span>
            <small>{{ reminderDateBadge(event).weekday }}</small>
          </div>

          <div class="event-main">
            <div class="event-title-line">
              <span class="subject-color-dot" aria-hidden="true"></span>
              <strong>{{ event.title }}</strong>
            </div>
            <div class="event-meta">
              <el-tag :type="reminderTypeTag(event.type)" size="small">
                {{ reminderTypeLabel(event.type) }}
              </el-tag>
              <span>{{ event.subjectName }}</span>
              <span v-if="event.dueTime">{{ event.dueTime }}</span>
              <span v-if="event.evaluable && event.grade" class="event-grade">
                Nota: {{ event.grade }}
              </span>
            </div>
          </div>
        </article>
      </div>
      <el-empty v-else description="No hay eventos en los próximos 5 días hábiles." />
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
          class="subject-card subject-card-link subject-color-accent"
          :style="subjectColorStyle(subject)"
          role="button"
          tabindex="0"
          @click="openSubject(subject.id)"
          @keydown.enter.prevent="openSubject(subject.id)"
        >
          <header class="subject-card-header">
            <div>
              <div class="subject-title-line">
                <span class="subject-color-dot" aria-hidden="true"></span>
                <h3>{{ subject.name }}</h3>
              </div>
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
