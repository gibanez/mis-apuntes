<script setup>
import { reactive, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import { useCareerStore } from '../stores/careers'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  career: { type: Object, default: null },
})

const emit = defineEmits(['update:modelValue', 'saved'])
const store = useCareerStore()
const saving = ref(false)

const form = reactive({
  name: '',
  description: '',
  durationSemesters: null,
  status: 'active',
})

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return
    Object.assign(form, {
      name: props.career?.name || '',
      description: props.career?.description || '',
      durationSemesters: props.career?.durationSemesters ?? null,
      status: props.career?.status || 'active',
    })
  },
)

function close() {
  emit('update:modelValue', false)
}

async function submit() {
  saving.value = true
  try {
    const payload = {
      name: form.name.trim(),
      description: form.description.trim() || null,
      durationSemesters: form.durationSemesters,
      status: form.status,
    }
    if (props.career) {
      await store.updateCareer(props.career.id, payload)
      ElMessage.success('Carrera actualizada.')
    } else {
      await store.createCareer(payload)
      ElMessage.success('Carrera creada.')
    }
    emit('saved')
    close()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo guardar.')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    :model-value="modelValue"
    :title="career ? 'Editar carrera' : 'Nueva carrera'"
    width="520px"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <el-form label-position="top" @submit.prevent="submit">
      <el-form-item label="Nombre" required>
        <el-input v-model="form.name" maxlength="190" placeholder="Ej. Ingeniería" />
      </el-form-item>
      <el-form-item label="Descripción">
        <el-input v-model="form.description" type="textarea" :rows="3" />
      </el-form-item>
      <el-form-item label="Duración (semestres)">
        <el-input-number v-model="form.durationSemesters" :min="1" :max="20" controls-position="right" />
      </el-form-item>
      <el-form-item label="Estado">
        <el-select v-model="form.status">
          <el-option label="Activa" value="active" />
          <el-option label="Inactiva" value="inactive" />
        </el-select>
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="close">Cancelar</el-button>
      <el-button type="primary" :loading="saving" @click="submit">Guardar</el-button>
    </template>
  </el-dialog>
</template>
