<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useCareerStore } from '../stores/careers'

defineProps({
  active: { type: String, default: '' },
})

const emit = defineEmits(['create', 'navigate'])

const route = useRoute()
const router = useRouter()
const store = useCareerStore()

const subjects = computed(() => store.subjects)

function handleSelect(index) {
  if (index === 'new-subject') {
    emit('create')
    return
  }

  if (index !== route.path) router.push(index)
  emit('navigate')
}
</script>

<template>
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
      </template>

      <el-menu-item
        v-for="subject in subjects"
        :key="subject.id"
        :index="`/subjects/${subject.id}`"
      >
        <el-icon><Document /></el-icon>
        <span class="subject-menu-label">{{ subject.name }}</span>
      </el-menu-item>

      <el-menu-item index="new-subject" class="new-subject-menu-item">
        <el-icon><Plus /></el-icon>
        <span>Agregar una materia nueva</span>
      </el-menu-item>
    </el-sub-menu>

    <el-menu-item index="/careers">
      <el-icon><Reading /></el-icon>
      <span>Mis carreras</span>
    </el-menu-item>
  </el-menu>
</template>

<style scoped>
.app-menu {
  border-right: 0;
  min-height: 100%;
}

.subject-menu-label {
  max-width: 168px;
  overflow: hidden;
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
