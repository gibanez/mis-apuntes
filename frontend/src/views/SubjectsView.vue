<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { useCareerStore } from '../stores/careers'
import SubjectFormDialog from '../components/SubjectFormDialog.vue'
import SubjectAvatar from '../components/SubjectAvatar.vue'
import { subjectColorStyle } from '../utils/subjectColor'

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
  router.push({ name: 'subject-detail', params: { subjectSlug: subject.slug || subject.id } })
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

    <div v-loading="store.loading">
      <template v-if="store.careers.length === 0">
        <el-card class="subjects-empty">
          <el-empty description="Todavía no hay carreras. Creá una para empezar a cargar materias.">
            <el-button type="primary" @click="router.push({ name: 'careers' })">
              Ir a Carreras
            </el-button>
          </el-empty>
        </el-card>
      </template>

      <div v-else-if="store.subjects.length" class="subject-cards">
        <el-card
          v-for="subject in store.subjects"
          :key="subject.id"
          class="materia-card subject-color-accent subject-card-link"
          :style="subjectColorStyle(subject)"
          shadow="hover"
          role="button"
          tabindex="0"
          @click="openSubject(subject)"
          @keydown.enter.prevent="openSubject(subject)"
        >
          <template #header>
            <div class="materia-header">
              <SubjectAvatar :subject="subject" size="medium" />
              <div class="materia-header-text">
                <h3 class="materia-titulo">{{ subject.name }}</h3>
                <span class="materia-subtitulo">{{ subject.careerName || 'Sin carrera' }}</span>
              </div>
              <el-tag :type="subject.status === 'active' ? 'success' : 'info'" size="small">
                {{ subject.status === 'active' ? 'Activa' : 'Inactiva' }}
              </el-tag>
            </div>
          </template>

          <p class="materia-descripcion">{{ subject.description || 'Sin descripción cargada.' }}</p>

          <template #footer>
            <div class="materia-footer">
              <el-button type="primary" @click.stop="openSubject(subject)">
                Ir a la materia
              </el-button>
            </div>
          </template>
        </el-card>
      </div>

      <el-card v-else class="subjects-empty">
        <el-empty description="Todavía no hay materias. Cargá la primera." />
      </el-card>
    </div>

    <SubjectFormDialog
      v-model="dialogVisible"
      v-model:career-id="selectedCareerId"
      :careers="store.careers"
      :subject="null"
      @saved="onSaved"
    />
  </div>
</template>

<style scoped>
.materia-card {
  width: 100%;
  border-radius: 12px;
}

.materia-header {
  display: flex;
  align-items: center;
  gap: 12px;
}

.materia-header-text {
  flex: 1;
  min-width: 0;
}

.materia-titulo {
  margin: 0;
  color: var(--el-text-color-primary);
  font-size: 16px;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.materia-subtitulo {
  display: block;
  margin-top: 2px;
  color: var(--el-text-color-secondary);
  font-size: 13px;
}

.materia-descripcion {
  display: -webkit-box;
  margin: 0;
  overflow: hidden;
  color: var(--el-text-color-regular);
  font-size: 14px;
  line-height: 1.5;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 3;
}

.materia-footer {
  display: flex;
  justify-content: flex-end;
}

.subjects-empty {
  border-radius: 12px;
}

@media (max-width: 480px) {
  .materia-header {
    gap: 10px;
  }

  .materia-header :deep(.el-tag) {
    flex-shrink: 0;
  }
}
</style>
