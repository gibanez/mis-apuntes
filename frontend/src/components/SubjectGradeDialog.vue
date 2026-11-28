<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import http, { mediaUrl } from '../api/http'
import { useCareerStore } from '../stores/careers'
import { localDateInput } from '../utils/reminders'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  subjectId: { type: String, required: true },
  grade: { type: Object, default: null },
})

const emit = defineEmits(['update:modelValue', 'saved'])
const store = useCareerStore()
const saving = ref(false)
const fileInput = ref(null)
const newImages = ref([])
const selectedExistingIds = ref([])

const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif']
const MAX_SIZE = 10 * 1024 * 1024

const form = reactive({
  grade: '',
  gradedAt: localDateInput(),
  description: '',
})

const subjectImages = computed(() =>
  store.files.filter((file) => String(file.mimeType || '').startsWith('image/')),
)

function revokePreviews() {
  newImages.value.forEach((item) => URL.revokeObjectURL(item.url))
  newImages.value = []
}

watch(
  () => props.modelValue,
  (open) => {
    if (!open) {
      revokePreviews()
      return
    }

    Object.assign(form, {
      grade: props.grade?.grade || '',
      gradedAt: props.grade?.gradedAt || localDateInput(),
      description: props.grade?.description || '',
    })
    selectedExistingIds.value = [...(props.grade?.fileIds || [])]
    revokePreviews()
  },
)

onBeforeUnmount(revokePreviews)

function close() {
  emit('update:modelValue', false)
}

function pickImages(event) {
  const files = Array.from(event.target.files || [])
  event.target.value = ''

  for (const file of files) {
    if (!ALLOWED_MIMES.includes(file.type)) {
      ElMessage.warning(`“${file.name}” no es una imagen JPG, PNG, WebP o GIF.`)
      continue
    }

    if (file.size > MAX_SIZE) {
      ElMessage.warning(`“${file.name}” supera los 10 MB.`)
      continue
    }

    newImages.value.push({ file, url: URL.createObjectURL(file) })
  }
}

function removeNewImage(index) {
  const [item] = newImages.value.splice(index, 1)
  if (item) URL.revokeObjectURL(item.url)
}

async function uploadNewImages() {
  for (const item of newImages.value) {
    const formData = new FormData()
    formData.append('file', item.file)

    const { data } = await http.post(
      `/api/subjects/${encodeURIComponent(props.subjectId)}/files`,
      formData,
    )
    if (!selectedExistingIds.value.includes(data.file.id)) {
      selectedExistingIds.value.push(data.file.id)
    }
    if (!store.files.some((file) => file.id === data.file.id)) {
      store.files.push(data.file)
    }
  }
}

async function submit() {
  if (!form.grade.trim()) {
    ElMessage.warning('La nota es obligatoria.')
    return
  }

  if (!form.gradedAt) {
    ElMessage.warning('Elegí la fecha de la calificación.')
    return
  }

  saving.value = true

  try {
    await uploadNewImages()
    const payload = {
      grade: form.grade.trim(),
      gradedAt: form.gradedAt,
      description: form.description.trim() || null,
      fileIds: [...selectedExistingIds.value],
    }

    if (props.grade) {
      await store.updateGrade(props.subjectId, props.grade.id, payload)
      ElMessage.success('Calificación actualizada.')
    } else {
      await store.createGrade(props.subjectId, payload)
      ElMessage.success('Calificación agregada.')
    }

    emit('saved')
    close()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : 'No se pudo guardar la calificación.')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    :model-value="modelValue"
    :title="grade ? 'Editar calificación' : 'Nueva calificación'"
    width="min(600px, calc(100vw - 24px))"
    top="4vh"
    class="grade-dialog"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <el-form label-position="top" @submit.prevent="submit">
      <el-form-item label="Nota" required>
        <el-input v-model="form.grade" maxlength="32" placeholder="Ej. 8,5 o Aprobado" />
        <span class="section-hint">Texto libre de hasta 32 caracteres.</span>
      </el-form-item>

      <el-form-item label="Fecha" required>
        <el-date-picker
          v-model="form.gradedAt"
          type="date"
          format="DD/MM/YYYY"
          value-format="YYYY-MM-DD"
          placeholder="Elegí una fecha"
          style="width: 100%"
        />
      </el-form-item>

      <el-form-item label="Descripción (opcional)">
        <el-input
          v-model="form.description"
          type="textarea"
          :rows="3"
          placeholder="Ej.: Examen final, temas 1 a 5"
        />
      </el-form-item>

      <el-form-item label="Imágenes (opcional)">
        <div v-if="subjectImages.length || newImages.length" class="grade-image-grid">
          <div v-for="file in subjectImages" :key="file.id" class="grade-image-item">
            <el-checkbox v-model="selectedExistingIds" :value="file.id" size="small">
              {{ file.originalName }}
            </el-checkbox>
            <img :src="mediaUrl(file.url)" :alt="file.originalName" />
          </div>
          <div v-for="(item, index) in newImages" :key="item.url" class="grade-image-item">
            <div class="grade-image-new-label">
              <span>{{ item.file.name }}</span>
              <el-button text type="danger" size="small" @click="removeNewImage(index)">
                Quitar
              </el-button>
            </div>
            <img :src="item.url" :alt="item.file.name" />
          </div>
        </div>

        <input
          ref="fileInput"
          type="file"
          multiple
          accept="image/jpeg,image/png,image/webp,image/gif"
          class="grade-file-input"
          @change="pickImages"
        />
        <el-button size="small" @click="fileInput?.click()">+ Agregar imágenes</el-button>
        <span class="section-hint">JPG, PNG, WebP o GIF · hasta 10 MB cada una.</span>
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
