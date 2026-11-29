<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useAiStore } from '../stores/ai'
import MarkdownView from './MarkdownView.vue'

const props = defineProps({
  subjectId: { type: String, default: '' },
  subjectName: { type: String, default: '' },
  sectionId: { type: String, default: '' },
  sectionTitle: { type: String, default: '' },
  savingNote: { type: Boolean, default: false },
})

const emit = defineEmits(['save-note'])

const ai = useAiStore()
const draft = ref('')
const chatEl = ref(null)

const contextName = computed(() => props.sectionTitle || props.subjectName || 'la sección')
const contextLabel = computed(() => {
  if (props.subjectName && props.sectionTitle) {
    return `${props.subjectName} · ${props.sectionTitle}`
  }
  return props.sectionTitle || props.subjectName || 'la sección'
})

const suggestions = computed(() => [
  {
    label: 'Resumir unidad',
    question: `Resumí la unidad "${contextName.value}" usando mis notas y archivos.`,
    title: `Resumen IA: ${contextName.value}`,
  },
  {
    label: 'Generar preguntas de parcial',
    question: `Generá preguntas de parcial sobre "${contextName.value}" con sus respuestas.`,
    title: `Preguntas de parcial: ${contextName.value}`,
  },
  {
    label: 'Mapa conceptual',
    question: `Armá un mapa conceptual de "${contextName.value}" en Markdown.`,
    title: `Mapa conceptual: ${contextName.value}`,
  },
  {
    label: 'Explicar concepto',
    question: `Explicá los conceptos clave de "${contextName.value}" de forma simple.`,
    title: `Conceptos clave: ${contextName.value}`,
  },
  {
    label: 'Crear Flashcards',
    question: `Creá flashcards de "${contextName.value}" en formato pregunta y respuesta.`,
    title: `Flashcards: ${contextName.value}`,
  },
])

async function ask(question, title) {
  if (!question.trim() || ai.loading) return

  draft.value = ''
  try {
    await ai.ask(props.subjectId, question, props.sectionId || null, title)
    await scrollToBottom()
  } catch (error) {
    ElMessage.error(ai.error || 'No se pudo obtener una respuesta.')
  }
}

function useSuggestion(suggestion) {
  void ask(suggestion.question, suggestion.title)
}

async function submit() {
  await ask(draft.value, `Consulta IA: ${contextName.value}`)
}

async function scrollToBottom() {
  await nextTick()
  if (chatEl.value) chatEl.value.scrollTop = chatEl.value.scrollHeight
}

async function saveAsNote(message, index) {
  const content = String(message.content || '').trim()
  if (!content) return

  if (content.length > 20000) {
    ElMessage.warning('La respuesta supera el límite de 20.000 caracteres de una nota.')
    return
  }

  // The first answer is the one the student asked for, so its own question is
  // the most useful default title. Later answers keep the generated label.
  const isFirstAnswer = ai.messages.findIndex((item) => item.role === 'assistant') === index
  const suggested = String(
    (isFirstAnswer ? (message.prompt || message.title) : (message.title || message.prompt)) || 'Respuesta IA',
  ).trim()

  let title
  try {
    const { value } = await ElMessageBox.prompt('Poné un título para identificar la nota.', 'Título de la nota IA', {
      confirmButtonText: 'Guardar',
      cancelButtonText: 'Cancelar',
      inputValue: suggested.slice(0, 190),
      inputPlaceholder: 'Título de la nota',
      customClass: 'note-title-dialog',
      inputValidator: (value) => (String(value || '').trim() ? true : 'El título no puede quedar vacío.'),
    })
    title = String(value || '').trim()
  } catch {
    return
  }

  emit('save-note', {
    index,
    title: title.slice(0, 190) || suggested.slice(0, 190) || 'Respuesta IA',
    content,
  })
}

watch(() => ai.messages.length, scrollToBottom)
watch(
  () => `${props.subjectId}::${props.sectionId}`,
  () => ai.clear(),
  { immediate: true },
)
</script>

<template>
  <section class="ai-panel">
    <header class="ai-panel-header">
      <span class="ai-panel-icon"><el-icon><MagicStick /></el-icon></span>
      <div>
        <h2>Asistente IA de la sección</h2>
        <p>{{ contextLabel }}</p>
      </div>
    </header>

    <div class="ai-panel-suggestions">
      <el-button
        v-for="suggestion in suggestions"
        :key="suggestion.label"
        size="small"
        plain
        :disabled="ai.loading"
        @click="useSuggestion(suggestion)"
      >
        {{ suggestion.label }}
      </el-button>
    </div>

    <div ref="chatEl" class="ai-panel-chat">
      <p class="ai-panel-hint">
        Incluye todas las notas y el Markdown de todos los archivos de la materia.
      </p>

      <div
        v-for="(message, index) in ai.messages"
        :key="index"
        class="ai-panel-message"
        :class="message.role === 'user' ? 'is-user' : 'is-assistant'"
      >
        <template v-if="message.role === 'user'">
          <strong>Vos</strong>
          <p>{{ message.content }}</p>
        </template>
        <template v-else>
          <strong>{{ message.title || 'Respuesta IA' }}</strong>
          <MarkdownView :source="message.content" />
          <div class="ai-panel-answer-actions">
            <el-button
              size="small"
              plain
              :disabled="savingNote || message.saved || !String(message.content || '').trim()"
              @click="saveAsNote(message, index)"
            >
              {{ message.saved ? 'Guardada como nota IA' : 'Guardar como nota IA' }}
            </el-button>
          </div>
        </template>
      </div>

      <div v-if="ai.loading" class="ai-panel-message is-assistant">
        <strong>Asistente</strong>
        <p>Pensando…</p>
      </div>
    </div>

    <div class="ai-panel-composer">
      <el-input
        v-model="draft"
        type="textarea"
        :rows="2"
        placeholder="Escribí tu pregunta…"
        :disabled="ai.loading"
        @keydown.enter.exact.prevent="submit"
      />
      <el-button type="primary" :loading="ai.loading" :disabled="!draft.trim() || ai.loading" @click="submit">
        Enviar
      </el-button>
    </div>

    <p v-if="ai.error" class="ai-panel-error">{{ ai.error }}</p>
  </section>
</template>
