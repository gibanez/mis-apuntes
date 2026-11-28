<script setup>
import { computed } from 'vue'
import { mediaUrl } from '../api/http'
import { subjectEmoji } from '../utils/subjectIcons'
import { subjectColorStyle } from '../utils/subjectColor'

// Shared visual for a subject: its cover image, its emoji, or a neutral
// fallback. When both exist the emoji is a badge. iconOnly forces the emoji
// (used where the cover is already the header background).
const props = defineProps({
  subject: { type: Object, default: null },
  size: { type: String, default: 'medium' },
  previewUrl: { type: String, default: '' },
  iconOnly: { type: Boolean, default: false },
})

const imageUrl = computed(() =>
  props.iconOnly ? '' : mediaUrl(props.previewUrl || props.subject?.imageUrl || '')
)
const emoji = computed(() => subjectEmoji(props.subject?.icon))
</script>

<template>
  <span
    class="subject-avatar"
    :class="`subject-avatar-${size}`"
    :style="subjectColorStyle(subject)"
    :aria-label="subject?.name || 'Materia'"
  >
    <img v-if="imageUrl" :src="imageUrl" :alt="subject?.name || 'Imagen de la materia'" />
    <span v-else-if="emoji" class="subject-avatar-icon">{{ emoji }}</span>
    <span v-else class="subject-avatar-fallback" aria-hidden="true">📚</span>
    <span v-if="imageUrl && emoji" class="subject-avatar-badge">{{ emoji }}</span>
  </span>
</template>

<style scoped>
.subject-avatar {
  position: relative;
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  overflow: visible;
  border: 1px solid var(--subject-color, var(--app-accent));
  background: var(--el-fill-color-light);
  line-height: 1;
}

.subject-avatar img {
  display: block;
  width: 100%;
  height: 100%;
  border-radius: inherit;
  object-fit: cover;
}

.subject-avatar-icon,
.subject-avatar-fallback {
  filter: saturate(0.9);
}

.subject-avatar-badge {
  position: absolute;
  right: -5px;
  bottom: -5px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--app-border);
  border-radius: 50%;
  background: var(--app-surface);
  line-height: 1;
}

.subject-avatar-small {
  width: 30px;
  height: 30px;
  border-radius: 9px;
}

.subject-avatar-small .subject-avatar-icon,
.subject-avatar-small .subject-avatar-fallback {
  font-size: 17px;
}

.subject-avatar-small .subject-avatar-badge {
  width: 16px;
  height: 16px;
  font-size: 11px;
}

.subject-avatar-medium {
  width: 52px;
  height: 52px;
  border-radius: 12px;
}

.subject-avatar-medium .subject-avatar-icon,
.subject-avatar-medium .subject-avatar-fallback {
  font-size: 29px;
}

.subject-avatar-medium .subject-avatar-badge {
  width: 22px;
  height: 22px;
  font-size: 14px;
}

.subject-avatar-large {
  width: 88px;
  height: 88px;
  border-radius: 16px;
}

.subject-avatar-large .subject-avatar-icon,
.subject-avatar-large .subject-avatar-fallback {
  font-size: 48px;
}

.subject-avatar-large .subject-avatar-badge {
  width: 30px;
  height: 30px;
  font-size: 19px;
}
</style>
