<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import { useCareerStore } from '../stores/careers'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  group: { type: Object, default: null },
  careers: { type: Array, default: () => [] },
  yearGroups: { type: Array, default: () => [] },
})

const emit = defineEmits(['update:modelValue', 'saved'])
const store = useCareerStore()
const saving = ref(false)

const form = reactive({ careerId: '', name: '', moveSubjectsTo: '' })

const movingOptions = computed(() =>
  props.yearGroups.filter(
    (item) => item.careerId === form.careerId && item.id !== props.group?.id,
  ),
)

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return
    Object.assign(form, {
      careerId: props.group?.careerId || (props.careers.length === 1 ? props.careers[0].id : ''),
      name: props.group?.name || '',
      moveSubjectsTo: '',
    })
  },
)

function close() {
  emit('update:modelValue', false)
}

async function submit() {
  if (!form.careerId) {
    ElMessage.warning('Elegí la carrera del año.')
    return
  }

  const name = form.name.trim()
  if (!name) {
    ElMessage.warning('El nombre del año es obligatorio.')
    return
  }

  saving.value = true
  try {
    if (props.group) {
      await store.updateYearGroup(props.group.careerId, props.group.id, {
        name,
        moveSubjectsTo: form.moveSubjectsTo || null,
      })
      ElMessage.success('Año actualizado.')
    } else {
      await store.createYearGroup(form.careerId, { name })
      ElMessage.success('Año agregado.')
    }
    emit('saved')
    close()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo guardar el año.')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    :model-value="modelValue"
    :title="group ? 'Editar año' : 'Nuevo año'"
    width="min(520px, calc(100vw - 24px))"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <el-form label-position="top" @submit.prevent="submit">
      <el-form-item label="Carrera" required>
        <el-select
          v-model="form.careerId"
          :disabled="!!group"
          placeholder="Elegí una carrera"
          style="width: 100%"
        >
          <el-option
            v-for="career in careers"
            :key="career.id"
            :label="career.name"
            :value="career.id"
          />
        </el-select>
        <span v-if="!group && careers.length === 1" class="section-hint">
          Sólo hay una carrera, ya viene seleccionada.
        </span>
      </el-form-item>

      <el-form-item label="Nombre del año" required>
        <el-input v-model="form.name" maxlength="120" placeholder="Ej. Año 1" />
      </el-form-item>

      <el-form-item v-if="group" label="Mover sus materias a">
        <el-select
          v-model="form.moveSubjectsTo"
          clearable
          placeholder="Sin mover"
          style="width: 100%"
        >
          <el-option
            v-for="item in movingOptions"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
        <span class="section-hint">
          Si elegís un año, las materias de este grupo se mueven ahí al guardar.
        </span>
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="close">Cancelar</el-button>
      <el-button type="primary" :loading="saving" @click="submit">Guardar</el-button>
    </template>
  </el-dialog>
</template>
