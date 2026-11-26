<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { useCareerStore } from '../stores/careers'
import SubjectFormDialog from '../components/SubjectFormDialog.vue'

const store = useCareerStore()
const router = useRouter()

const dialogVisible = ref(false)
const selectedCareerId = ref('')

onMounted(async () => {
  try {
    await store.loadOverview()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudieron cargar las materias.')
  }
})

async function onSaved() {
  try {
    await store.loadOverview()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo actualizar el resumen.')
  }
}

function openCreate() {
  if (store.careers.length === 0) {
    router.push({ name: 'careers' })
    return
  }

  selectedCareerId.value = store.careers.length === 1 ? store.careers[0].id : ''
  dialogVisible.value = true
}

function openSubject(subject) {
  router.push({ name: 'subject-detail', params: { id: subject.id } })
}
</script>

<template>
  <div>
    <div class="page-toolbar">
      <div>
        <h1>Mis materias</h1>
        <p>
          {{ store.subjectsCount }}
          {{ store.subjectsCount === 1 ? 'materia cargada' : 'materias cargadas' }}.
          Tocá una materia para ver su detalle, archivos y secciones.
        </p>
      </div>
      <el-button type="primary" @click="openCreate">Nueva materia</el-button>
    </div>

    <el-card v-loading="store.loading">
      <template v-if="store.careers.length === 0">
        <el-empty description="Todavía no hay carreras. Creá una para empezar a cargar materias.">
          <el-button type="primary" @click="router.push({ name: 'careers' })">
            Ir a Carreras
          </el-button>
        </el-empty>
      </template>

      <div v-else-if="store.subjects.length" class="subject-cards only-cards">
        <article
          v-for="subject in store.subjects"
          :key="subject.id"
          class="subject-card subject-card-link"
          role="button"
          tabindex="0"
          @click="openSubject(subject)"
          @keydown.enter.prevent="openSubject(subject)"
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

          <div class="subject-card-section">
            <span class="subject-card-label">Profesor/a</span>
            <div>{{ subject.teacherName || 'Sin docente cargado' }}</div>
          </div>

          <span class="subject-card-open">Ver detalle →</span>
        </article>
      </div>

      <el-empty v-else description="Todavía no hay materias. Cargá la primera." />
    </el-card>

    <SubjectFormDialog
      v-model="dialogVisible"
      v-model:career-id="selectedCareerId"
      :careers="store.careers"
      :subject="null"
      @saved="onSaved"
    />
  </div>
</template>
