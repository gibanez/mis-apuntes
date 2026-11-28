<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import { useAuthStore } from '../stores/auth'
import { useCareerStore } from '../stores/careers'

const auth = useAuthStore()
const store = useCareerStore()

const selected = ref('')
const saving = ref(false)

const grouped = computed(() => {
  const byCareer = new Map()
  store.yearGroups.forEach((group) => {
    if (!byCareer.has(group.careerId)) {
      byCareer.set(group.careerId, {
        id: group.careerId,
        name: group.careerName || store.careers.find((c) => c.id === group.careerId)?.name || 'Carrera',
        groups: [],
      })
    }
    byCareer.get(group.careerId).groups.push(group)
  })
  return Array.from(byCareer.values())
})

const selectedGroup = computed(() => store.yearGroups.find((group) => group.id === selected.value) || null)

watch(
  () => auth.defaultYearGroupId,
  (value) => {
    selected.value = value
  },
)

onMounted(async () => {
  try {
    await auth.fetchMe()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo cargar el perfil.')
  }
  try {
    await store.loadOverview()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudieron cargar los años.')
  }
  selected.value = auth.defaultYearGroupId
})

async function save() {
  saving.value = true
  try {
    await auth.updateProfile({ defaultYearGroupId: selected.value || null })
    ElMessage.success('Agrupamiento guardado.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo guardar el perfil.')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div>
    <div class="page-toolbar">
      <div>
        <h1>Mi perfil</h1>
        <p>Elegí cómo agrupar las materias en el menú.</p>
      </div>
    </div>

    <el-card v-loading="store.loading || auth.loading" class="profile-card workspace-card">
      <section class="profile-section">
        <h2>Datos de la cuenta</h2>
        <dl class="profile-data">
          <div>
            <dt>Nombre</dt>
            <dd>{{ auth.displayName }}</dd>
          </div>
          <div>
            <dt>Email</dt>
            <dd>{{ auth.user?.email || '—' }}</dd>
          </div>
        </dl>
      </section>

      <section class="profile-section">
        <h2>Agrupamiento por defecto</h2>
        <p class="section-hint">
          Al elegir un año, el menú de materias muestra sólo las de ese año. Las materias sin año
          quedan ocultas del menú, pero siguen disponibles en Mis materias y en cada carrera.
        </p>

        <el-form label-position="top" @submit.prevent="save">
          <el-form-item label="Año cursado">
            <el-select
              v-model="selected"
              placeholder="Sin filtro (todas las materias)"
              clearable
              style="width: 100%"
            >
              <el-option label="Sin filtro (todas las materias)" value="" />
              <el-option-group
                v-for="career in grouped"
                :key="career.id"
                :label="career.name"
              >
                <el-option
                  v-for="group in career.groups"
                  :key="group.id"
                  :label="`${group.name} · ${store.subjectsForGroup(group.id).length} materias`"
                  :value="group.id"
                />
              </el-option-group>
            </el-select>
          </el-form-item>

          <p v-if="!grouped.length" class="empty-hint">
            Todavía no hay años cargados. Crealos desde Configuración, en la card Años de cursada.
          </p>

          <div class="profile-actions">
            <el-button type="primary" :loading="saving" @click="save">Guardar preferencia</el-button>
            <el-button
              v-if="selectedGroup"
              text
              @click="selected = ''"
            >
              Quitar filtro
            </el-button>
          </div>
        </el-form>
      </section>
    </el-card>
  </div>
</template>

<style scoped>
.profile-card {
  max-width: 720px;
}

.profile-section + .profile-section {
  margin-top: 28px;
  padding-top: 24px;
  border-top: 1px solid var(--el-border-color-light);
}

.profile-section h2 {
  margin: 0 0 14px;
  font-size: 16px;
}

.profile-data {
  display: grid;
  gap: 12px;
  margin: 0;
}

.profile-data div {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.profile-data dt {
  min-width: 70px;
  color: var(--el-text-color-secondary);
}

.profile-data dd {
  margin: 0;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.profile-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

@media (max-width: 900px) {
  .profile-card {
    max-width: 100%;
  }
}
</style>
