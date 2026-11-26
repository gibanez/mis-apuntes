<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import { useCareerStore } from '../stores/careers'
import {
  TIME_SLOTS,
  WEEKDAYS,
  emptySelection,
  isSelected,
  schedulesToSelection,
  selectionToSchedules,
  slotKey,
  toggleSlot,
} from '../utils/schedule'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  careerId: { type: String, default: '' },
  careers: { type: Array, default: () => [] },
  subject: { type: Object, default: null },
})

const emit = defineEmits(['update:modelValue', 'update:careerId', 'saved'])
const store = useCareerStore()
const saving = ref(false)
const selectedCareerId = ref(props.careerId)

const form = reactive({
  name: '',
  description: '',
  status: 'active',
  kind: 'regular',
  teacherName: '',
  teacherPhone: '',
})

const selection = reactive(emptySelection())

const canSave = computed(() => (props.subject ? true : selectedCareerId.value !== ''))

function careerLabel(id) {
  return props.careers.find((career) => career.id === id)?.name || props.subject?.careerName || ''
}

watch(
  () => props.careerId,
  (value) => {
    selectedCareerId.value = value || ''
  },
)

watch(selectedCareerId, (value) => emit('update:careerId', value))

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return

    Object.assign(form, {
      name: props.subject?.name || '',
      description: props.subject?.description || '',
      status: props.subject?.status || 'active',
      kind: props.subject?.kind || 'regular',
      teacherName: props.subject?.teacherName || '',
      teacherPhone: props.subject?.teacherPhone || '',
    })
    Object.assign(selection, schedulesToSelection(props.subject?.schedules || []))

    if (props.subject) {
      selectedCareerId.value = props.subject.careerId
    } else if (props.careerId) {
      selectedCareerId.value = props.careerId
    } else if (props.careers.length === 1) {
      selectedCareerId.value = props.careers[0].id
    }
  },
)

function isSlotSelected(weekday, slot) {
  return isSelected(selection, weekday, slot)
}

function setSlot(weekday, slot, checked) {
  toggleSlot(selection, weekday, slot, checked)
}

function close() {
  emit('update:modelValue', false)
}

function buildSchedules() {
  return selectionToSchedules(selection)
}

async function submit() {
  saving.value = true

  try {
    if (!form.name.trim()) {
      ElMessage.warning('El nombre de la materia es obligatorio.')
      return
    }

    const careerId = props.subject ? props.subject.careerId : selectedCareerId.value

    if (!careerId) {
      ElMessage.warning('Elegí la carrera antes de guardar.')
      return
    }

    const payload = {
      name: form.name.trim(),
      description: form.description.trim() || null,
      status: form.status,
      kind: form.kind,
      teacherName: form.teacherName.trim() || null,
      teacherPhone: form.teacherPhone.trim() || null,
      schedules: buildSchedules(),
    }

    if (props.subject) {
      await store.updateSubject(careerId, props.subject.id, payload)
      ElMessage.success('Materia actualizada.')
    } else {
      await store.createSubject(careerId, payload)
      ElMessage.success('Materia agregada.')
    }

    emit('saved', careerId)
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
    :title="subject ? 'Editar materia' : 'Nueva materia'"
    width="min(600px, calc(100vw - 24px))"
    top="4vh"
    class="subject-dialog"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <el-form label-position="top" @submit.prevent="submit">
      <section class="form-section">
        <h3>Datos de la materia</h3>

        <el-form-item label="Carrera" required>
          <el-select
            v-if="!subject && careers.length > 1"
            v-model="selectedCareerId"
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
          <el-input
            v-else
            :model-value="careerLabel(subject ? subject.careerId : selectedCareerId)"
            readonly
            placeholder="Primero creá una carrera"
          />
          <span v-if="!subject && careers.length === 1" class="section-hint">
            Seleccionada automáticamente porque es la única carrera cargada.
          </span>
          <span v-if="!subject && careers.length === 0" class="section-hint">
            Cargá una carrera desde el menú Carreras para poder crear materias.
          </span>
        </el-form-item>

        <el-form-item label="Nombre" required>
          <el-input v-model="form.name" maxlength="190" placeholder="Ej. Matemática I" />
        </el-form-item>

        <el-form-item label="Descripción">
          <el-input v-model="form.description" type="textarea" :rows="2" />
        </el-form-item>

        <el-form-item label="Tipo de materia">
          <el-radio-group v-model="form.kind" class="kind-radio-group">
            <el-radio-button value="promotional">Promocional</el-radio-button>
            <el-radio-button value="regular">Regular</el-radio-button>
          </el-radio-group>
        </el-form-item>

        <el-form-item label="Estado">
          <el-select v-model="form.status" style="width: 100%">
            <el-option label="Activa" value="active" />
            <el-option label="Inactiva" value="inactive" />
          </el-select>
        </el-form-item>
      </section>

      <section class="form-section">
        <h3>Horarios semanales</h3>
        <p class="section-hint">
          Marcá los bloques en que se dicta la materia. Son fijos: lunes a viernes y las franjas indicadas.
        </p>

        <div class="schedule-matrix">
          <div class="schedule-matrix-head">
            <span></span>
            <span v-for="day in WEEKDAYS" :key="day.value">{{ day.label }}</span>
          </div>
          <template v-for="slot in TIME_SLOTS" :key="slotKey(slot)">
            <div class="schedule-matrix-time">{{ slot.label }}</div>
            <label
              v-for="day in WEEKDAYS"
              :key="`${day.value}-${slotKey(slot)}`"
              class="schedule-cell"
              :class="{ 'is-selected': isSlotSelected(day.value, slot) }"
            >
              <input
                type="checkbox"
                :checked="isSlotSelected(day.value, slot)"
                :aria-label="`${day.label} ${slot.label}`"
                @change="setSlot(day.value, slot, $event.target.checked)"
              />
            </label>
          </template>
        </div>

        <div class="schedule-day-picker">
          <div v-for="day in WEEKDAYS" :key="day.value" class="schedule-day-picker-card">
            <div class="schedule-day-picker-header">{{ day.label }}</div>
            <div class="schedule-day-picker-slots">
              <label
                v-for="slot in TIME_SLOTS"
                :key="slotKey(slot)"
                class="schedule-slot-toggle"
                :class="{ 'is-selected': isSlotSelected(day.value, slot) }"
              >
                <input
                  type="checkbox"
                  :checked="isSlotSelected(day.value, slot)"
                  :aria-label="`${day.label} ${slot.label}`"
                  @change="setSlot(day.value, slot, $event.target.checked)"
                />
                <span>{{ slot.label }}</span>
              </label>
            </div>
          </div>
        </div>
      </section>

      <section class="form-section">
        <h3>Profesor/a</h3>
        <p class="section-hint">Datos de contacto de quien dicta la materia. Es opcional.</p>

        <el-form-item label="Nombre y apellido">
          <el-input v-model="form.teacherName" maxlength="120" placeholder="Ej. Ana López" />
        </el-form-item>

        <el-form-item label="Teléfono">
          <el-input v-model="form.teacherPhone" maxlength="30" placeholder="Ej. +54 11 1234-5678" />
        </el-form-item>
      </section>
    </el-form>

    <template #footer>
      <div class="dialog-footer">
        <el-button @click="close">Cancelar</el-button>
        <el-button type="primary" :loading="saving" :disabled="!canSave" @click="submit">Guardar</el-button>
      </div>
    </template>
  </el-dialog>
</template>
