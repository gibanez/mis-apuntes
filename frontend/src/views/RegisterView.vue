<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  name: '',
  email: '',
  password: '',
  confirmPassword: '',
})
const error = ref('')

async function submit() {
  error.value = ''

  if (form.password.length < 8) {
    error.value = 'La contraseña debe tener al menos 8 caracteres.'
    ElMessage.error(error.value)
    return
  }

  if (form.password !== form.confirmPassword) {
    error.value = 'Las contraseñas no coinciden.'
    ElMessage.error(error.value)
    return
  }

  try {
    await auth.register(form.name.trim(), form.email.trim().toLowerCase(), form.password)
    router.replace('/dashboard')
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'No se pudo crear la cuenta.'
    ElMessage.error(error.value)
  }
}
</script>

<template>
  <div class="login-page">
    <el-card class="login-card" shadow="always">
      <div class="login-brand">
        <h1>mis<span>apuntes</span></h1>
        <p>Creá tu cuenta para usar el panel</p>
      </div>

      <el-form label-position="top" @submit.prevent="submit">
        <el-form-item label="Nombre">
          <el-input v-model="form.name" autocomplete="name" />
        </el-form-item>
        <el-form-item label="Email">
          <el-input v-model="form.email" type="email" autocomplete="username" />
        </el-form-item>
        <el-form-item label="Contraseña">
          <el-input
            v-model="form.password"
            type="password"
            show-password
            autocomplete="new-password"
          />
        </el-form-item>
        <el-form-item label="Confirmar contraseña">
          <el-input
            v-model="form.confirmPassword"
            type="password"
            show-password
            autocomplete="new-password"
          />
        </el-form-item>

        <el-alert v-if="error" :title="error" type="error" show-icon :closable="false" />

        <el-button type="primary" class="login-button" :loading="auth.loading" @click="submit">
          Crear cuenta
        </el-button>
      </el-form>

      <p class="login-hint">
        ¿Ya tenés cuenta? <router-link to="/login">Ingresá acá</router-link>
      </p>
    </el-card>
  </div>
</template>
