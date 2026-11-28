<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessageBox } from 'element-plus'
import { useAuthStore } from '../stores/auth'
import { useCareerStore } from '../stores/careers'
import { subjectEmoji } from '../utils/subjectIcons'
import { subjectColorStyle } from '../utils/subjectColor'

defineProps({
  active: { type: String, default: '' },
})

const emit = defineEmits(['create', 'navigate'])

const route = useRoute()
const router = useRouter()
const store = useCareerStore()
const auth = useAuthStore()

// El filtro por año sólo se aplica si el año existe y tiene materias: un año
// vacío, borrado o una preferencia vieja en memoria no debe vaciar el submenú.
const matchingGroup = computed(() =>
  auth.defaultYearGroupId
    ? store.yearGroups.find((group) => group.id === auth.defaultYearGroupId) || null
    : null,
)

const subjectsInGroup = computed(() =>
  auth.defaultYearGroupId
    ? store.subjects.filter((subject) => subject.yearGroupId === auth.defaultYearGroupId)
    : [],
)

const applyGroupFilter = computed(
  () => Boolean(matchingGroup.value) && subjectsInGroup.value.length > 0,
)

const activeGroup = computed(() => (applyGroupFilter.value ? matchingGroup.value : null))

const subjects = computed(() =>
  applyGroupFilter.value ? subjectsInGroup.value : store.subjects,
)

// El submenú muestra el emoji elegido, o 📚 si la materia no tiene uno válido.
function subjectMenuEmoji(subject) {
  return subjectEmoji(subject.icon) || '📚'
}

function handleSelect(index) {
  if (index === 'new-subject') {
    emit('create')
    return
  }

  if (index !== route.path) router.push(index)
  emit('navigate')
}

async function logout() {
  await ElMessageBox.confirm('¿Cerrar sesión?', 'Confirmar', {
    confirmButtonText: 'Cerrar sesión',
    cancelButtonText: 'Cancelar',
    type: 'warning',
  })
  auth.logout()
  router.push({ name: 'login' })
  emit('navigate')
}
</script>

<template>
  <div class="menu-shell">
    <el-menu
      class="app-menu"
      :default-active="active"
      :default-openeds="['subjects-menu']"
      @select="handleSelect"
    >
      <el-menu-item index="/dashboard">
        <el-icon><Odometer /></el-icon>
        <span>Dashboard</span>
      </el-menu-item>

      <el-sub-menu index="subjects-menu">
        <template #title>
          <el-icon><Collection /></el-icon>
          <span>Materias</span>
          <span v-if="activeGroup" class="menu-group-label">{{ activeGroup.name }}</span>
        </template>

        <el-menu-item
          v-for="subject in subjects"
          :key="subject.id"
          :index="`/subjects/${subject.slug || subject.id}`"
          class="subject-color-menu-item"
          :style="subjectColorStyle(subject)"
        >
          <span class="subject-menu-icon" aria-hidden="true">{{ subjectMenuEmoji(subject) }}</span>
          <span class="subject-menu-label">{{ subject.name }}</span>
        </el-menu-item>

        <el-menu-item index="new-subject" class="new-subject-menu-item">
          <el-icon><Plus /></el-icon>
          <span>Agregar una materia nueva</span>
        </el-menu-item>
      </el-sub-menu>

      <el-menu-item index="/config">
        <el-icon><Setting /></el-icon>
        <span>Configuración</span>
      </el-menu-item>

      <el-menu-item index="/profile">
        <el-icon><User /></el-icon>
        <span>Mi perfil</span>
      </el-menu-item>
    </el-menu>

    <div class="menu-footer">
      <el-button class="sidebar-logout" text @click="logout">
        <el-icon><SwitchButton /></el-icon>
        <span>Cerrar sesión</span>
      </el-button>
    </div>
  </div>
</template>

<style scoped>
.menu-shell {
  display: flex;
  flex-direction: column;
  min-height: 100%;
}

.app-menu {
  flex: 1;
  border-right: 0;
}

.menu-footer {
  margin-top: auto;
  padding: 10px 12px;
  border-top: 1px solid var(--el-border-color-lighter);
}

.sidebar-logout {
  width: 100%;
  justify-content: flex-start;
  gap: 8px;
  color: var(--el-text-color-regular);
}

.sidebar-logout:hover {
  color: var(--el-color-danger);
  background: var(--el-color-danger-light-9);
}

/* Same left stripe as the weekly schedule blocks, using the subject colour. */
.subject-color-menu-item {
  border-left: 5px solid var(--subject-color, var(--app-accent)) !important;
  padding-left: 22px !important;
  transition: background-color 0.3s, color 0.3s;
}

.subject-color-menu-item .subject-menu-icon {
  display: inline-flex;
  width: 18px;
  margin-right: 8px;
  font-size: 16px;
  line-height: 1;
}

.subject-menu-label {
  max-width: 128px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.menu-group-label {
  max-width: 88px;
  margin-left: 4px;
  overflow: hidden;
  color: var(--el-text-color-secondary);
  font-size: 11px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.new-subject-menu-item {
  color: var(--el-color-primary) !important;
  font-weight: 700;
  background: var(--el-color-primary-light-9) !important;
}

.new-subject-menu-item :deep(.el-icon) {
  color: var(--el-color-primary);
}
</style>
