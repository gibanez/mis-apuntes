<script setup>
const sections = [
  {
    title: 'Años de cursada',
    description:
      'Creá los años de cada carrera y mirá cuántas materias agrupa cada uno. Después elegí cuál usar por defecto desde Mi perfil.',
    to: { name: 'config-years' },
    action: 'Configurar años',
  },
  {
    title: 'Carreras',
    description:
      'ABM de carreras: creá, editá y borrá carreras. Desde el detalle administrás sus años, materias y docentes.',
    to: { name: 'careers' },
    action: 'Ir a carreras',
  },
]
</script>

<template>
  <div>
    <div class="page-toolbar">
      <div>
        <h1>Configuración</h1>
        <p>Elegí qué querés configurar.</p>
      </div>
    </div>

    <div class="config-card-grid">
      <el-card
        v-for="section in sections"
        :key="section.title"
        class="config-card workspace-card"
        shadow="never"
      >
        <h2 class="config-card-title">{{ section.title }}</h2>
        <p class="config-card-description">{{ section.description }}</p>
        <template #footer>
          <router-link :to="section.to" class="config-card-link">
            {{ section.action }}
            <el-icon><ArrowRight /></el-icon>
          </router-link>
        </template>
      </el-card>
    </div>
  </div>
</template>

<style scoped>
.config-card-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 12px;
}

.config-card-title {
  margin: 0 0 8px;
  font-size: 18px;
}

.config-card-description {
  margin: 0;
  color: var(--app-muted);
  font-size: 14px;
  line-height: 1.5;
}

.config-card-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--el-color-primary);
  font-weight: 600;
  text-decoration: none;
}

.config-card-link:hover {
  text-decoration: underline;
}

@media (max-width: 600px) {
  .config-card-grid {
    grid-template-columns: 1fr;
  }
}
</style>
