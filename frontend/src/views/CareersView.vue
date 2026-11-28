<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useCareerStore } from '../stores/careers'
import CareerFormDialog from '../components/CareerFormDialog.vue'

const store = useCareerStore()
const router = useRouter()

const dialogVisible = ref(false)
const editing = ref(null)

onMounted(async () => {
  try {
    await store.fetchCareers()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo cargar las carreras.')
  }
})

function openCreate() {
  editing.value = null
  dialogVisible.value = true
}

function openEdit(career) {
  editing.value = career
  dialogVisible.value = true
}

function openDetail(career) {
  router.push({ name: 'career-detail', params: { careerSlug: career.slug || career.id } })
}

async function remove(career) {
  await ElMessageBox.confirm(`¿Borrar la carrera “${career.name}”?`, 'Confirmar', {
    confirmButtonText: 'Borrar',
    cancelButtonText: 'Cancelar',
    type: 'warning',
  })
  try {
    await store.deleteCareer(career.id)
    ElMessage.success('Carrera borrada.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo borrar.')
  }
}
</script>

<template>
  <div>
    <div class="page-toolbar">
      <div>
        <h1>Mis carreras</h1>
        <p>Administrá las carreras y sus materias.</p>
      </div>
      <el-button type="primary" @click="openCreate">Nueva carrera</el-button>
    </div>

    <el-card v-loading="store.loading">
      <el-table
        class="careers-table"
        :data="store.careers"
        empty-text="No hay carreras todavía."
        style="width: 100%"
      >
        <el-table-column prop="name" label="Carrera" min-width="180" />
        <el-table-column prop="description" label="Descripción" min-width="240">
          <template #default="{ row }">{{ row.description || '—' }}</template>
        </el-table-column>
        <el-table-column prop="durationSemesters" label="Semestres" width="110">
          <template #default="{ row }">{{ row.durationSemesters || '—' }}</template>
        </el-table-column>
        <el-table-column label="Estado" width="110">
          <template #default="{ row }">
            <el-tag :type="row.status === 'active' ? 'success' : 'info'" size="small">
              {{ row.status === 'active' ? 'Activa' : 'Inactiva' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="Acciones" width="260">
          <template #default="{ row }">
            <div class="table-actions">
              <el-button size="small" type="primary" plain @click="openDetail(row)">Materias</el-button>
              <el-button size="small" @click="openEdit(row)">Editar</el-button>
              <el-button size="small" type="danger" plain @click="remove(row)">Borrar</el-button>
            </div>
          </template>
        </el-table-column>
      </el-table>

      <div class="career-cards">
        <article v-for="career in store.careers" :key="career.id" class="subject-card">
          <header class="subject-card-header">
            <div>
              <h3>{{ career.name }}</h3>
              <p>{{ career.description || 'Sin descripción' }}</p>
            </div>
            <el-tag :type="career.status === 'active' ? 'success' : 'info'" size="small">
              {{ career.status === 'active' ? 'Activa' : 'Inactiva' }}
            </el-tag>
          </header>
          <div class="subject-card-meta">
            <span v-if="career.durationSemesters">{{ career.durationSemesters }} semestres</span>
          </div>
          <footer class="subject-card-actions">
            <el-button size="small" type="primary" plain @click="openDetail(career)">Materias</el-button>
            <el-button size="small" @click="openEdit(career)">Editar</el-button>
            <el-button size="small" type="danger" plain @click="remove(career)">Borrar</el-button>
          </footer>
        </article>
      </div>
    </el-card>

    <CareerFormDialog v-model="dialogVisible" :career="editing" @saved="store.fetchCareers()" />
  </div>
</template>
