<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import { useCareerStore } from '../stores/careers'
import { mediaUrl } from '../api/http'
import SubjectAvatar from './SubjectAvatar.vue'
import { SUBJECT_EMOJIS } from '../utils/subjectIcons'
import {
  DEFAULT_SUBJECT_COLOR,
  isValidSubjectColor,
  normalizeSubjectColor,
} from '../utils/subjectColor'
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
const activeTab = ref('materia')
const selectedCareerId = ref(props.careerId)
const savedSubject = ref(null)
const imageFile = ref(null)
const imagePreviewUrl = ref('')
const removeImage = ref(false)

const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif']
const MAX_IMAGE_BYTES = 10 * 1024 * 1024

const PRESET_COLORS = ['#409EFF', '#67C23A', '#E6A23C', '#F56C6C', '#909399', '#9B59B6']
const emojiOptions = SUBJECT_EMOJIS

const form = reactive({
  name: '',
  description: '',
  status: 'active',
  kind: 'regular',
  color: DEFAULT_SUBJECT_COLOR,
  icon: '',
  yearGroupId: '',
  teacherName: '',
  teacherPhone: '',
  teacherEmail: '',
})

const selection = reactive(emptySelection())

const canSave = computed(() => (props.subject ? true : selectedCareerId.value !== ''))

function careerLabel(id) {
  return props.careers.find((career) => career.id === id)?.name || props.subject?.careerName || ''
}

const selectedCareerForGroups = computed(() => props.subject?.careerId || selectedCareerId.value)
const yearGroups = computed(() => store.yearGroupsForCareer(selectedCareerForGroups.value))

const currentImageUrl = computed(() =>
  imagePreviewUrl.value || (removeImage.value ? '' : mediaUrl(props.subject?.imageUrl || '')),
)
const avatarSubject = computed(() => ({
  name: form.name || props.subject?.name,
  color: form.color,
  icon: form.icon,
  imageUrl: currentImageUrl.value,
}))

function releasePreview() {
  if (imagePreviewUrl.value) URL.revokeObjectURL(imagePreviewUrl.value)
  imagePreviewUrl.value = ''
}

function onImageChange(event) {
  const file = event.target.files?.[0]
  event.target.value = ''

  if (!file) return

  if (!ALLOWED_IMAGE_TYPES.includes(file.type)) {
    ElMessage.warning('La imagen debe ser JPG, PNG, WebP o GIF.')
    return
  }

  if (file.size > MAX_IMAGE_BYTES) {
    ElMessage.warning('La imagen no puede superar los 10 MB.')
    return
  }

  releasePreview()
  imageFile.value = file
  removeImage.value = false
  imagePreviewUrl.value = URL.createObjectURL(file)
}

function clearImage() {
  releasePreview()
  imageFile.value = null
  if (props.subject) removeImage.value = true
}

watch(
  () => props.careerId,
  (value) => {
    selectedCareerId.value = value || ''
  },
)

watch(selectedCareerId, (value) => {
  emit('update:careerId', value)

  if (!props.subject && value) {
    const groups = store.yearGroupsForCareer(value)
    if (groups.length && !groups.some((group) => group.id === form.yearGroupId)) {
      form.yearGroupId = ''
    }
  }
})

watch(
  () => props.modelValue,
  async (open) => {
    releasePreview()
    imageFile.value = null
    removeImage.value = false
    savedSubject.value = null
    activeTab.value = 'materia'

    if (!open) return

    Object.assign(form, {
      name: props.subject?.name || '',
      description: props.subject?.description || '',
      status: props.subject?.status || 'active',
      kind: props.subject?.kind || 'regular',
      color: normalizeSubjectColor(props.subject?.color),
      icon: props.subject?.icon || '',
      yearGroupId: props.subject?.yearGroupId || '',
      teacherName: props.subject?.teacherName || '',
      teacherPhone: props.subject?.teacherPhone || '',
      teacherEmail: props.subject?.teacherEmail || '',
    })
    Object.assign(selection, schedulesToSelection(props.subject?.schedules || []))

    if (props.subject) {
      selectedCareerId.value = props.subject.careerId
    } else if (props.careerId) {
      selectedCareerId.value = props.careerId
    } else if (props.careers.length === 1) {
      selectedCareerId.value = props.careers[0].id
    }

    const careerId = props.subject ? props.subject.careerId : selectedCareerId.value
    if (careerId && store.yearGroupsForCareer(careerId).length === 0) {
      try {
        await store.fetchYearGroups(careerId)
      } catch (error) {
        // El formulario sigue siendo usable sin años cargados.
      }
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
      activeTab.value = 'materia'
      ElMessage.warning('El nombre de la materia es obligatorio.')
      return
    }

    const color = String(form.color || '').trim()
    if (color && !isValidSubjectColor(color)) {
      activeTab.value = 'configuracion'
      ElMessage.warning('El color debe ser hexadecimal (#RGB o #RRGGBB).')
      return
    }

    const careerId =
      props.subject?.careerId || savedSubject.value?.careerId || selectedCareerId.value

    if (!careerId) {
      activeTab.value = 'materia'
      ElMessage.warning('Elegí la carrera antes de guardar.')
      return
    }

    const payload = {
      name: form.name.trim(),
      description: form.description.trim() || null,
      status: form.status,
      kind: form.kind,
      color: normalizeSubjectColor(color),
      icon: form.icon.trim(),
      yearGroupId: form.yearGroupId || null,
      teacherName: form.teacherName.trim() || null,
      teacherPhone: form.teacherPhone.trim() || null,
      teacherEmail: form.teacherEmail.trim() || null,
      schedules: buildSchedules(),
    }

    let subjectSaved = false
    let subject

    try {
      if (props.subject || savedSubject.value) {
        const subjectId = savedSubject.value?.id || props.subject.id
        subject = await store.updateSubject(careerId, subjectId, payload)
      } else {
        subject = await store.createSubject(careerId, payload)
      }

      subjectSaved = true
      savedSubject.value = subject

      if (imageFile.value) {
        subject = await store.uploadSubjectImage(subject.id, imageFile.value)
        savedSubject.value = subject
      } else if (removeImage.value && (props.subject?.imageUrl || savedSubject.value?.imageUrl)) {
        subject = await store.deleteSubjectImage(subject.id)
        savedSubject.value = subject
      }
    } catch (error) {
      const message = error instanceof Error ? error.message : 'No se pudo completar la subida.'
      if (subjectSaved) {
        ElMessage.error(`La materia se guardó, pero no se pudo actualizar la imagen: ${message}`)
      } else {
        ElMessage.error(message)
      }
      return
    }

    releasePreview()
    imageFile.value = null
    removeImage.value = false
    savedSubject.value = null

    ElMessage.success(props.subject ? 'Materia actualizada.' : 'Materia agregada.')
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
      <el-tabs v-model="activeTab" type="border-card" class="subject-form-tabs">
        <el-tab-pane label="Materia" name="materia">
          <section class="form-section">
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

            <el-form-item label="Año cursado">
              <el-select
                v-model="form.yearGroupId"
                clearable
                :disabled="!yearGroups.length"
                placeholder="Sin año (opcional)"
                style="width: 100%"
              >
                <el-option
                  v-for="group in yearGroups"
                  :key="group.id"
                  :label="group.name"
                  :value="group.id"
                />
              </el-select>
              <span v-if="yearGroups.length" class="section-hint">
                Define qué materias aparecen en el menú cuando elegís este año en tu perfil.
              </span>
              <span v-else class="section-hint">
                Podés crear los años desde el detalle de la carrera.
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
        </el-tab-pane>

        <el-tab-pane label="Profesor/a" name="teacher">
          <section class="form-section">
            <p class="section-hint">Datos de contacto de quien dicta la materia. Es opcional.</p>

            <div class="teacher-fields">
              <el-form-item class="teacher-name-field" label="Nombre y apellido">
                <el-input v-model="form.teacherName" maxlength="120" placeholder="Ej. Ana López" />
              </el-form-item>

              <el-form-item label="Teléfono">
                <el-input v-model="form.teacherPhone" maxlength="30" placeholder="Ej. +54 11 1234-5678" />
              </el-form-item>

              <el-form-item label="Email">
                <el-input v-model="form.teacherEmail" type="email" maxlength="190" placeholder="Ej. ana.lopez@example.com" />
              </el-form-item>
            </div>
          </section>
        </el-tab-pane>

        <el-tab-pane label="Configuración" name="configuracion">
          <section class="form-section identity-section">
            <p class="section-hint">
              El emoji y la imagen se muestran juntos en las cards, el menú y el detalle de la materia.
            </p>

            <div class="identity-preview">
              <SubjectAvatar :subject="avatarSubject" size="medium" />
              <div class="identity-fields">
                <el-form-item label="Emoji de la materia">
                  <div class="emoji-picker">
                    <div class="emoji-picker-current">
                      <span class="emoji-picker-value">{{ form.icon || '📚' }}</span>
                      <span class="section-hint">
                        Elegí un emoji de la grilla. Dejalo vacío para usar 📚.
                      </span>
                      <el-button v-if="form.icon" link type="primary" @click="form.icon = ''">
                        Quitar
                      </el-button>
                    </div>
                    <div class="emoji-grid" role="listbox" aria-label="Emojis para la materia">
                      <button
                        v-for="emoji in emojiOptions"
                        :key="emoji.value"
                        type="button"
                        class="emoji-option"
                        :class="{ 'is-selected': form.icon === emoji.value }"
                        :title="emoji.label"
                        :aria-label="emoji.label"
                        :aria-selected="form.icon === emoji.value"
                        role="option"
                        @click="form.icon = emoji.value"
                      >
                        {{ emoji.value }}
                      </button>
                    </div>
                  </div>
                </el-form-item>

                <el-form-item label="Imagen de la materia">
                  <div class="image-field">
                    <label class="image-upload-button">
                      <input
                        type="file"
                        accept="image/jpeg,image/png,image/webp,image/gif"
                        @change="onImageChange"
                      />
                      {{ imageFile ? 'Cambiar imagen' : 'Elegir imagen' }}
                    </label>
                    <el-button
                      v-if="currentImageUrl"
                      type="danger"
                      plain
                      size="small"
                      @click="clearImage"
                    >
                      Quitar imagen
                    </el-button>
                  </div>
                  <span class="section-hint">JPG, PNG, WebP o GIF. Hasta 10 MB. Una sola imagen por materia.</span>
                </el-form-item>
              </div>
            </div>

            <el-form-item label="Color de la materia">
              <div class="color-field">
                <el-color-picker v-model="form.color" :predefine="PRESET_COLORS" />
                <el-input
                  v-model="form.color"
                  maxlength="7"
                  placeholder="#409EFF"
                  @blur="form.color = normalizeSubjectColor(form.color)"
                />
              </div>
              <span class="section-hint">
                Se usa para resaltar la materia en las cards, el detalle y los eventos.
              </span>
            </el-form-item>
          </section>
        </el-tab-pane>
      </el-tabs>
    </el-form>

    <template #footer>
      <div class="dialog-footer">
        <el-button @click="close">Cancelar</el-button>
        <el-button type="primary" :loading="saving" :disabled="!canSave" @click="submit">Guardar</el-button>
      </div>
    </template>
  </el-dialog>
</template>

<style scoped>
.subject-form-tabs .form-section {
  padding: 0;
  border-bottom: 0;
}

.color-field {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
}

.color-field .el-input {
  flex: 1;
}

.identity-preview {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  flex-wrap: wrap;
  width: 100%;
}

.identity-fields {
  flex: 1;
  min-width: 0;
}

.emoji-picker {
  width: 100%;
}

.emoji-picker-current {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 8px;
}

.emoji-picker-current .section-hint {
  flex: 1;
  min-width: 140px;
}

.emoji-picker-value {
  font-size: 24px;
  line-height: 1;
}

.emoji-grid {
  display: grid;
  grid-template-columns: repeat(10, minmax(0, 1fr));
  gap: 4px;
  max-height: 180px;
  overflow-y: auto;
  padding: 4px;
  border: 1px solid var(--el-border-color);
  border-radius: 6px;
  background: var(--el-fill-color-blank);
}

.emoji-option {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 30px;
  padding: 0;
  border: 1px solid transparent;
  border-radius: 6px;
  background: transparent;
  color: inherit;
  cursor: pointer;
  font-size: 18px;
  line-height: 1;
}

.emoji-option:hover {
  background: var(--el-fill-color-light);
}

.emoji-option.is-selected {
  border-color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
}

.image-field {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  width: 100%;
}

.image-upload-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 32px;
  padding: 6px 14px;
  border: 1px solid var(--el-border-color);
  border-radius: 6px;
  background: var(--el-button-bg-color, var(--app-surface));
  color: var(--el-text-color-regular);
  font-size: 13px;
  cursor: pointer;
}

.image-upload-button:hover {
  border-color: var(--el-color-primary);
  color: var(--el-color-primary);
}

.image-upload-button input {
  display: none;
}

.teacher-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  column-gap: 12px;
}

.teacher-name-field {
  grid-column: 1 / -1;
}

@media (max-width: 700px) {
  .identity-preview {
    flex-direction: column;
  }

  .emoji-grid {
    gap: 2px;
  }

  .emoji-option {
    height: 28px;
    font-size: 16px;
  }

  .teacher-fields {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
