<script setup>
import { computed, onMounted, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useCareerStore } from '../stores/careers'
import YearGroupFormDialog from '../components/YearGroupFormDialog.vue'

const store = useCareerStore()
const auth = useAuthStore()
const router = useRouter()

const dialogVisible = ref(false)
const editing = ref(null)

const years = computed(() =>
  store.yearGroups.slice().sort((left, right) => {
    const byCareer = careerName(left).localeCompare(careerName(right))
    return byCareer !== 0 ? byCareer : (left.seq || 0) - (right.seq || 0)
  }),
)

function careerName(group) {
  return (
    group.careerName ||
    store.careers.find((career) => career.id === group.careerId)?.name ||
    'Carrera'
  )
}

function subjectCount(group) {
  return store.subjectsForGroup(group.id).length
}

onMounted(async () => {
  try {
    await store.loadOverview()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudieron cargar los años.')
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
  if (!store.careers.length) {
    ElMessage.warning('Primero creá una carrera para poder cargar años.')
    router.push({ name: 'careers' })
    return
  }

  editing.value = null
  dialogVisible.value = true
}

function openEdit(group) {
  editing.value = group
  dialogVisible.value = true
}

async function remove(group) {
  const count = subjectCount(group)
  const detail = count
    ? ` Las ${count} materias de este año quedarán sin agrupar. Si querés moverlas, usá Editar antes de borrar.`
    : ''
  await ElMessageBox.confirm(`¿Borrar el año “${group.name}”?${detail}`, 'Confirmar', {
    confirmButtonText: 'Borrar',
    cancelButtonText: 'Cancelar',
    type: 'warning',
  })

  try {
    await store.deleteYearGroup(group.careerId, group.id)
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
    <div class="page-toolbar">
      <div>
        <h1>Años de cursada</h1>
        <p>Creá, editá y borrá los años de tus carreras.</p>
      </div>
      <el-button type="primary" @click="openCreate">
        <el-icon><Plus /></el-icon>
        <span>Nuevo año</span>
      </el-button>
    </div>

    <el-card v-loading="store.loading">
      <el-table
        class="careers-table"
        :data="years"
        empty-text="No hay años todavía."
        style="width: 100%"
      >
        <el-table-column label="Carrera" min-width="180">
          <template #default="{ row }">{{ careerName(row) }}</template>
        </el-table-column>
        <el-table-column prop="name" label="Año" min-width="160" />
        <el-table-column label="Materias" width="110">
          <template #default="{ row }">{{ subjectCount(row) }}</template>
        </el-table-column>
        <el-table-column label="Acciones" width="220">
          <template #default="{ row }">
            <div class="table-actions">
              <el-button size="small" @click="openEdit(row)">Editar</el-button>
              <el-button size="small" type="danger" plain @click="remove(row)">Borrar</el-button>
            </div>
          </template>
        </el-table-column>
      </el-table>

      <div class="career-cards">
        <article v-for="group in years" :key="group.id" class="subject-card">
          <header class="subject-card-header">
            <div>
              <h3>{{ group.name }}</h3>
              <p>{{ careerName(group) }}</p>
            </div>
            <el-tag size="small">{{ subjectCount(group) }} materias</el-tag>
          </header>
          <footer class="subject-card-actions">
            <el-button size="small" @click="openEdit(group)">Editar</el-button>
            <el-button size="small" type="danger" plain @click="remove(group)">Borrar</el-button>
          </footer>
        </article>
      </div>
    </el-card>

    <YearGroupFormDialog
      v-model="dialogVisible"
      :group="editing"
      :careers="store.careers"
      :year-groups="store.yearGroups"
      @saved="onSaved"
    />
  </div>
</template>
