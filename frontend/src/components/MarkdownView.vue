<script setup>
import { computed, onMounted, ref, watch, nextTick } from 'vue'
import { renderMarkdown } from '../utils/markdown'
import { renderMermaid } from '../utils/mermaid'

const props = defineProps({
  source: { type: String, default: '' },
  emptyText: { type: String, default: '' },
})

const html = computed(() => renderMarkdown(props.source))
const container = ref(null)

onMounted(async () => {
  await nextTick()
  await renderMermaid(container.value)
})

watch(() => html.value, async () => {
  await nextTick()
  await renderMermaid(container.value)
})
</script>

<template>
  <div v-if="html" class="markdown-view" v-html="html" ref="container" />
  <p v-else-if="emptyText" class="empty-hint">{{ emptyText }}</p>
</template>
