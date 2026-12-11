<script setup>
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const form = reactive({
  email: 'admin@example.com',
  password: 'admin1234',
})
const error = ref('')

async function submit() {
  error.value = ''
  try {
    await auth.login(form.email.trim(), form.password)
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/dashboard'
    router.replace(redirect)
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'No se pudo iniciar sesión.'
    ElMessage.error(error.value)
  }
}
</script>

<template>
  <div class="login-page">
    <el-card class="login-card" shadow="always">
      <div class="login-brand">
        <h1>mis<span>apuntes</span></h1>
        <p>Ingresá a tus apuntes</p>
      </div>

      <el-form label-position="top" @submit.prevent="submit">
        <el-form-item label="Email">
          <el-input v-model="form.email" type="email" autocomplete="username" />
        </el-form-item>
        <el-form-item label="Contraseña">
          <el-input
            v-model="form.password"
            type="password"
            show-password
            autocomplete="current-password"
          />
        </el-form-item>

        <el-alert v-if="error" :title="error" type="error" show-icon :closable="false" />

        <el-button type="primary" class="login-button" :loading="auth.loading" @click="submit">
          Entrar
        </el-button>
      </el-form>

      <p class="login-hint">
        ¿No tenés cuenta? <router-link to="/register">Registrate acá</router-link>
      </p>
      <p class="login-hint">
        Usuario de desarrollo: <code>admin@example.com</code> / <code>admin1234</code>
      </p>
    </el-card>
  </div>
</template>

<style scoped>
.login-button {
  width: 100%;
  margin-top: 8px;
}
</style>
