<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import { useCareerStore } from '../stores/careers'
import { isEvaluableType, localDateInput, REMINDER_TYPES } from '../utils/reminders'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  subjectId: { type: String, required: true },
  reminder: { type: Object, default: null },
})

const emit = defineEmits(['update:modelValue', 'saved'])
const store = useCareerStore()
const saving = ref(false)

const form = reactive({
  type: 'exam',
  title: '',
  description: '',
  dueDate: localDateInput(),
  dueTime: '',
  grade: '',
})

const showGrade = computed(() => isEvaluableType(form.type))

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return

    Object.assign(form, {
      type: props.reminder?.type || 'exam',
      title: props.reminder?.title || '',
      description: props.reminder?.description || '',
      dueDate: props.reminder?.dueDate || localDateInput(),
      dueTime: props.reminder?.dueTime || '',
      grade: props.reminder?.grade || '',
    })
  },
)

watch(
  () => form.type,
  (type) => {
    if (!isEvaluableType(type)) form.grade = ''
  },
)

function close() {
  emit('update:modelValue', false)
}

async function submit() {
  if (!form.title.trim()) {
    ElMessage.warning('El título del recordatorio es obligatorio.')
    return
  }

  if (!form.dueDate) {
    ElMessage.warning('Elegí la fecha del recordatorio.')
    return
  }

  saving.value = true

  const payload = {
    type: form.type,
    title: form.title.trim(),
    description: form.description.trim() || null,
    dueDate: form.dueDate,
    dueTime: form.dueTime || null,
    grade: showGrade.value ? form.grade.trim() || null : null,
  }

  try {
    if (props.reminder) {
      await store.updateReminder(props.subjectId, props.reminder.id, payload)
      ElMessage.success('Recordatorio actualizado.')
    } else {
      await store.createReminder(props.subjectId, payload)
      ElMessage.success('Recordatorio agregado.')
    }

    emit('saved')
    close()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo guardar el recordatorio.')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    :model-value="modelValue"
    :title="reminder ? 'Editar recordatorio' : 'Nuevo recordatorio'"
    width="min(600px, calc(100vw - 24px))"
    top="4vh"
    class="reminder-dialog"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <el-form label-position="top" @submit.prevent="submit">
      <el-form-item label="Tipo de recordatorio" required>
        <el-select v-model="form.type" style="width: 100%">
          <el-option
            v-for="item in REMINDER_TYPES"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>

      <el-form-item label="Título" required>
        <el-input v-model="form.title" maxlength="190" placeholder="Ej. Parcial 1" />
      </el-form-item>

      <div class="reminder-dialog-dates">
        <el-form-item label="Fecha" required>
          <el-date-picker
            v-model="form.dueDate"
            type="date"
            format="DD/MM/YYYY"
            value-format="YYYY-MM-DD"
            placeholder="Elegí una fecha"
            style="width: 100%"
          />
        </el-form-item>

        <el-form-item label="Hora (opcional)">
          <el-time-picker
            v-model="form.dueTime"
            format="HH:mm"
            value-format="HH:mm"
            placeholder="Elegí una hora"
            style="width: 100%"
          />
        </el-form-item>
      </div>

      <el-form-item v-if="showGrade" label="Nota conseguida (opcional)">
        <el-input v-model="form.grade" maxlength="32" placeholder="Ej. 8, 7,5 o Aprobado" />
        <span class="section-hint">
          Podés cargarla ahora o después, cuando ya tengas el resultado.
        </span>
      </el-form-item>

      <el-form-item label="Detalle (opcional)">
        <el-input v-model="form.description" type="textarea" :rows="2" placeholder="Temas, aula, requisitos…" />
      </el-form-item>
    </el-form>

    <template #footer>
      <div class="dialog-footer">
        <el-button @click="close">Cancelar</el-button>
        <el-button type="primary" :loading="saving" @click="submit">Guardar</el-button>
      </div>
    </template>
  </el-dialog>
</template>
