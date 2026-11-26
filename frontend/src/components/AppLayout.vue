<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useAuthStore } from '../stores/auth'
import { useCareerStore } from '../stores/careers'
import { useThemeStore } from '../stores/theme'
import AppMenu from './AppMenu.vue'
import SubjectFormDialog from './SubjectFormDialog.vue'

const auth = useAuthStore()
const theme = useThemeStore()
const store = useCareerStore()
const route = useRoute()
const router = useRouter()

const mobileMenuVisible = ref(false)
const createVisible = ref(false)
const createCareerId = ref('')

const activeMenu = computed(() => {
  if (route.path.startsWith('/subjects/')) return route.path
  if (route.path.startsWith('/subjects')) return 'subjects-menu'
  if (route.path.startsWith('/careers')) return '/careers'
  return route.path
})

onMounted(async () => {
  try {
    await store.loadOverview()
  } catch (error) {
    // El menú se completa igual cuando se carga otra pantalla.
  }
})

function openCreate() {
  mobileMenuVisible.value = false

  if (store.careers.length === 0) {
    router.push({ name: 'careers' })
    return
  }

  createCareerId.value = store.careers.length === 1 ? store.careers[0].id : ''
  createVisible.value = true
}

function closeMobileMenu() {
  mobileMenuVisible.value = false
}

async function onSaved() {
  try {
    await store.loadOverview()
    ElMessage.success('Materia creada.')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo actualizar el resumen.')
  }
}

async function logout() {
  await ElMessageBox.confirm('¿Cerrar sesión?', 'Confirmar', {
    confirmButtonText: 'Cerrar sesión',
    cancelButtonText: 'Cancelar',
    type: 'warning',
  })
  auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <el-container class="app-shell">
    <el-header class="app-header">
      <div class="app-brand">
        <el-button
          class="mobile-menu-button"
          text
          aria-label="Abrir menú"
          @click="mobileMenuVisible = true"
        >
          <el-icon><Fold /></el-icon>
        </el-button>
        mis<span>apuntes</span>
      </div>
      <div class="app-user">
        <a class="site-link" href="/site">Sitio público</a>
        <span class="user-name">{{ auth.displayName }}</span>

        <el-tooltip
          :content="theme.mode === 'dark' ? 'Usar modo claro' : 'Usar modo oscuro'"
          placement="bottom"
        >
          <el-button class="header-icon-button" text :aria-label="theme.mode === 'dark' ? 'Modo claro' : 'Modo oscuro'" @click="theme.toggle()">
            <el-icon><Sunny v-if="theme.mode === 'dark'" /><Moon v-else /></el-icon>
          </el-button>
        </el-tooltip>

        <el-button size="small" type="danger" plain @click="logout">
          <el-icon class="logout-icon"><SwitchButton /></el-icon>
          <span class="logout-label">Cerrar sesión</span>
        </el-button>
      </div>
    </el-header>

    <el-container>
      <el-aside width="240px" class="app-sidebar">
        <AppMenu :active="activeMenu" @create="openCreate" @navigate="closeMobileMenu" />
      </el-aside>

      <el-main class="app-content">
        <router-view />
      </el-main>
    </el-container>

    <el-drawer
      v-model="mobileMenuVisible"
      direction="ltr"
      size="min(280px, 85vw)"
      :with-header="false"
      class="sidebar-drawer"
    >
      <AppMenu :active="activeMenu" @create="openCreate" @navigate="closeMobileMenu" />
    </el-drawer>

    <SubjectFormDialog
      v-model="createVisible"
      v-model:career-id="createCareerId"
      :careers="store.careers"
      :subject="null"
      @saved="onSaved"
    />
  </el-container>
</template>

<style scoped>
.mobile-menu-button {
  display: none;
  color: #e5e7eb;
  font-size: 20px;
  margin-right: 2px;
}

.app-user span,
.app-user .site-link {
  font-size: 14px;
  color: #e5e7eb;
  text-decoration: none;
}

.app-user .site-link:hover {
  color: #93c5fd;
}

.header-icon-button {
  color: #e5e7eb;
  font-size: 18px;
}

.header-icon-button:hover {
  color: #fff;
  background: rgba(255, 255, 255, 0.12);
}

.sidebar-drawer :deep(.el-drawer__body) {
  padding: 0;
}

@media (max-width: 900px) {
  .mobile-menu-button {
    display: inline-flex;
  }
}
</style>
