<script setup>
import { computed } from 'vue'
import { renderMarkdown } from '../utils/markdown'

const props = defineProps({
  source: { type: String, default: '' },
  emptyText: { type: String, default: '' },
})

const html = computed(() => renderMarkdown(props.source))
</script>

<template>
  <div v-if="html" class="markdown-view" v-html="html" />
  <p v-else-if="emptyText" class="empty-hint">{{ emptyText }}</p>
</template>
