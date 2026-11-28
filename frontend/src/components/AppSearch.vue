<script setup>
import { computed, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  Calendar,
  Collection,
  Document,
  Files,
  Reading,
  Search,
  Star,
} from '@element-plus/icons-vue'
import { useCareerStore } from '../stores/careers'
import { useSearchStore } from '../stores/search'

const route = useRoute()
const router = useRouter()
const search = useSearchStore()
const careers = useCareerStore()

const query = ref('')
const suggestions = ref([])
const mobileVisible = ref(false)
const scope = ref('all')

let debounceTimer = null
let requestToken = 0
let sectionLoadToken = 0
let lastCallback = null

const withinSection = computed(() => route.name === 'section-detail')
const sectionKey = computed(() =>
  withinSection.value
    ? `${route.params.subjectSlug || ''}/${route.params.sectionSlug || ''}`
    : '',
)
const currentSubject = computed(() => {
  if (!withinSection.value) return null
  const slug = String(route.params.subjectSlug || '')
  return careers.subjects.find((item) => item.slug === slug || item.id === slug) || null
})
const currentSection = computed(() => {
  if (!withinSection.value) return null
  const slug = String(route.params.sectionSlug || '')
  const subject = currentSubject.value

  return (
    careers.sections.find(
      (item) =>
        (item.slug === slug || item.id === slug) &&
        (!subject || item.subjectId === subject.id),
    ) || null
  )
})
const searchPlaceholder = computed(() =>
  withinSection.value && scope.value === 'section'
    ? 'Buscar en esta sección'
    : 'Buscar en mis apuntes',
)

const TYPES = {
  career: { label: 'Carrera', icon: Collection, tag: 'info' },
  subject: { label: 'Materia', icon: Reading, tag: 'primary' },
  section: { label: 'Sección', icon: Files, tag: 'success' },
  note: { label: 'Nota', icon: Document, tag: 'warning' },
  file: { label: 'Archivo', icon: Document, tag: 'info' },
  reminder: { label: 'Recordatorio', icon: Calendar, tag: 'danger' },
  grade: { label: 'Calificación', icon: Star, tag: 'warning' },
}

function typeMeta(type) {
  return TYPES[type] || { label: 'Resultado', icon: Document, tag: 'info' }
}

function toSuggestions(results) {
  return results.map((result) => ({ ...result, value: result.title }))
}

async function ensureCurrentSection() {
  if (!withinSection.value) return null
  if (currentSection.value) return currentSection.value

  const token = ++sectionLoadToken
  if (!careers.subjects.length) {
    try {
      await careers.loadOverview()
    } catch {
      return null
    }
  }

  if (token !== sectionLoadToken || !withinSection.value) return null
  const subject = currentSubject.value
  if (!subject) return null

  try {
    await careers.fetchSections(subject.id)
  } catch {
    return null
  }

  return token === sectionLoadToken ? currentSection.value : null
}

function fetchSuggestions(value, callback) {
  lastCallback = callback
  const token = ++requestToken
  const term = String(value || '').trim()

  if (debounceTimer !== null) {
    clearTimeout(debounceTimer)
    debounceTimer = null
  }

  if (term.length < 2) {
    suggestions.value = []
    callback([])
    return
  }

  debounceTimer = setTimeout(async () => {
    debounceTimer = null

    let sectionId = null
    if (withinSection.value && scope.value === 'section') {
      const section = await ensureCurrentSection()
      if (token !== requestToken) return
      if (!section) {
        suggestions.value = []
        callback([])
        return
      }
      sectionId = section.id
    }

    try {
      const results = await search.search(term, sectionId)
      if (token !== requestToken) return

      suggestions.value = toSuggestions(results)
      callback(suggestions.value)
    } catch (error) {
      if (token !== requestToken) return

      suggestions.value = []
      callback([])
    }
  }, 220)
}

function clearQuery() {
  requestToken += 1
  if (debounceTimer !== null) {
    clearTimeout(debounceTimer)
    debounceTimer = null
  }
  query.value = ''
  suggestions.value = []
  search.clear()
}

function resetSuggestions(research = false) {
  requestToken += 1
  if (debounceTimer !== null) {
    clearTimeout(debounceTimer)
    debounceTimer = null
  }
  suggestions.value = []
  search.clear()

  if (research && query.value.trim().length >= 2 && lastCallback) {
    fetchSuggestions(query.value, lastCallback)
  }
}

watch(
  sectionKey,
  (key) => {
    scope.value = key ? 'section' : 'all'
    clearQuery()
  },
  { immediate: true },
)

watch(scope, () => {
  resetSuggestions(true)
})

function destination(result) {
  const careerSlug = result.careerSlug || result.id
  const subjectSlug = result.subjectSlug || result.id

  if (result.type === 'career') {
    return { path: `/careers/${encodeURIComponent(careerSlug)}` }
  }

  if (result.type === 'section') {
    return {
      path: `/subjects/${encodeURIComponent(subjectSlug)}/sections/${encodeURIComponent(
        result.sectionSlug || result.id,
      )}`,
    }
  }

  if (result.type === 'note') {
    if (!result.sectionSlug) {
      return { path: `/subjects/${encodeURIComponent(subjectSlug)}`, query: { tab: 'sections' } }
    }

    return {
      path: `/subjects/${encodeURIComponent(subjectSlug)}/sections/${encodeURIComponent(
        result.sectionSlug,
      )}`,
      query: { note: result.id },
    }
  }

  if (result.type === 'file' && result.sectionSlug) {
    return {
      path: `/subjects/${encodeURIComponent(subjectSlug)}/sections/${encodeURIComponent(
        result.sectionSlug,
      )}`,
      query: { tab: 'files' },
    }
  }

  const tabs = { file: 'files', reminder: 'reminders', grade: 'grades' }
  const tab = tabs[result.type]

  return {
    path: `/subjects/${encodeURIComponent(subjectSlug)}`,
    query: tab ? { tab } : {},
  }
}

function selectSuggestion(result) {
  const target = destination(result)
  clearQuery()
  mobileVisible.value = false
  router.push(target)
}

function openMobile() {
  mobileVisible.value = true
}

function onDialogClosed() {
  clearQuery()
}

onUnmounted(() => {
  requestToken += 1
  if (debounceTimer !== null) clearTimeout(debounceTimer)
})
</script>

<template>
  <div class="app-search">
    <div class="search-desktop-wrap">
      <el-radio-group
        v-if="withinSection"
        v-model="scope"
        size="small"
        class="search-scope-toggle"
        aria-label="Alcance de la búsqueda"
      >
        <el-radio-button value="section">Sección</el-radio-button>
        <el-radio-button value="all">Todo</el-radio-button>
      </el-radio-group>
      <el-autocomplete
        v-model="query"
        :fetch-suggestions="fetchSuggestions"
        :trigger-on-focus="false"
        clearable
        :placeholder="searchPlaceholder"
        @select="selectSuggestion"
        @clear="clearQuery"
      >
        <template #default="{ item }">
          <div class="search-suggestion">
            <el-icon class="search-suggestion-icon">
              <component :is="typeMeta(item.type).icon" />
            </el-icon>
            <div class="search-suggestion-body">
              <div class="search-suggestion-head">
                <strong class="search-suggestion-title">{{ item.title }}</strong>
                <el-tag size="small" :type="typeMeta(item.type).tag" effect="light">
                  {{ typeMeta(item.type).label }}
                </el-tag>
              </div>
              <p v-if="item.snippet" class="search-suggestion-snippet">{{ item.snippet }}</p>
            </div>
          </div>
        </template>
      </el-autocomplete>
    </div>

    <el-button
      class="search-mobile-trigger"
      text
      aria-label="Buscar en mis apuntes"
      @click="openMobile"
    >
      <el-icon><Search /></el-icon>
    </el-button>

    <el-dialog
      v-model="mobileVisible"
      class="search-dialog"
      title="Buscar en mis apuntes"
      width="min(560px, calc(100vw - 24px))"
      :top="'5vh'"
      @closed="onDialogClosed"
    >
      <div v-if="withinSection" class="search-scope-mobile">
        <span>Buscar en:</span>
        <el-radio-group v-model="scope" size="small" aria-label="Alcance de la búsqueda">
          <el-radio-button value="section">Esta sección</el-radio-button>
          <el-radio-button value="all">Todo</el-radio-button>
        </el-radio-group>
      </div>

      <el-autocomplete
        v-model="query"
        :fetch-suggestions="fetchSuggestions"
        :trigger-on-focus="false"
        clearable
        :placeholder="searchPlaceholder"
        @select="selectSuggestion"
        @clear="clearQuery"
      >
        <template #default="{ item }">
          <div class="search-suggestion">
            <el-icon class="search-suggestion-icon">
              <component :is="typeMeta(item.type).icon" />
            </el-icon>
            <div class="search-suggestion-body">
              <div class="search-suggestion-head">
                <strong class="search-suggestion-title">{{ item.title }}</strong>
                <el-tag size="small" :type="typeMeta(item.type).tag" effect="light">
                  {{ typeMeta(item.type).label }}
                </el-tag>
              </div>
              <p v-if="item.snippet" class="search-suggestion-snippet">{{ item.snippet }}</p>
            </div>
          </div>
        </template>
      </el-autocomplete>

      <p
        v-if="query.trim().length >= 2 && !search.loading && suggestions.length === 0"
        class="search-empty"
      >
        Sin coincidencias.
      </p>
      <p v-else class="search-hint">
        {{
          withinSection && scope === 'section'
            ? 'Escribí al menos 2 caracteres. Busca notas y archivos de esta sección.'
            : 'Escribí al menos 2 caracteres. Busca materias, notas y más.'
        }}
      </p>
    </el-dialog>
  </div>
</template>

<style scoped>
.app-search {
  display: flex;
  align-items: center;
  min-width: 0;
}

.search-desktop-wrap {
  display: flex;
  align-items: center;
  gap: 8px;
  width: clamp(260px, 30vw, 440px);
  min-width: 0;
}

.search-desktop-wrap :deep(.el-autocomplete) {
  flex: 1;
  width: 100%;
  min-width: 0;
}

.search-scope-toggle {
  flex: none;
}

.search-scope-mobile {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 10px;
  color: var(--app-muted);
  font-size: 12px;
}

.search-mobile-trigger {
  display: none;
  color: #e5e7eb;
  font-size: 19px;
}

.search-mobile-trigger:hover {
  color: #fff;
  background: rgba(255, 255, 255, 0.12);
}

.search-dialog :deep(.el-dialog__body) {
  padding-top: 4px;
}

.search-dialog :deep(.el-autocomplete) {
  width: 100%;
}

.search-suggestion {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  min-width: 0;
  padding: 6px 0;
}

.search-suggestion-icon {
  flex: none;
  margin-top: 4px;
  color: var(--app-accent);
  font-size: 16px;
}

.search-suggestion-body {
  flex: 1;
  min-width: 0;
}

.search-suggestion-head {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
}

.search-suggestion-title {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.search-suggestion-snippet {
  margin: 2px 0 0;
  color: var(--app-muted);
  font-size: 12px;
  line-height: 1.35;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.search-hint,
.search-empty {
  margin: 10px 0 0;
  color: var(--app-muted);
  font-size: 12px;
}

:deep(.el-autocomplete-suggestion) {
  max-width: min(520px, calc(100vw - 24px));
}

@media (max-width: 900px) {
  .search-desktop-wrap {
    display: none;
  }

  .search-mobile-trigger {
    display: inline-flex;
  }
}
</style>
