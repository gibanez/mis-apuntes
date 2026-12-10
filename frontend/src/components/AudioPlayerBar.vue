<script setup>
import { useAudioPlayerStore } from '../stores/audioPlayer'
import { formatClock } from '../utils/audio'

const player = useAudioPlayerStore()

function onSeek(event) {
  player.seek(event.target.value)
}
</script>

<template>
  <div v-if="player.current" class="audio-player">
    <button
      v-if="!player.expanded"
      type="button"
      class="audio-fab"
      :aria-label="`Abrir el reproductor de ${player.title}`"
      :title="player.title"
      @click="player.openPanel()"
    >
      <el-icon><VideoPlay /></el-icon>
      <span v-if="player.playing" class="audio-fab-pulse" aria-hidden="true"></span>
    </button>

    <div v-else class="audio-panel" role="region" aria-label="Reproductor de audio">
      <button
        type="button"
        class="audio-toggle"
        :aria-label="player.playing ? 'Pausar' : 'Reproducir'"
        @click="player.togglePlayback()"
      >
        <el-icon><VideoPause v-if="player.playing" /><VideoPlay v-else /></el-icon>
      </button>

      <div class="audio-info">
        <span class="audio-title" :title="player.title">{{ player.title }}</span>
        <div class="audio-timeline">
          <span class="audio-time">{{ formatClock(player.currentTime) }}</span>
          <input
            class="audio-range"
            type="range"
            min="0"
            :max="player.duration || 0"
            step="0.1"
            :value="player.currentTime"
            aria-label="Posición del audio"
            @input="onSeek"
          />
          <span class="audio-time">{{ formatClock(player.duration) }}</span>
        </div>
        <span v-if="player.error" class="audio-error">{{ player.error }}</span>
      </div>

      <div class="audio-actions">
        <button type="button" class="audio-action" aria-label="Minimizar reproductor" @click="player.minimize()">
          <el-icon><ArrowDown /></el-icon>
        </button>
        <button type="button" class="audio-action" aria-label="Cerrar reproductor" @click="player.close()">
          <el-icon><Close /></el-icon>
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.audio-player {
  position: fixed;
  right: 20px;
  bottom: 20px;
  z-index: 1400;
  max-width: calc(100vw - 24px);
}

.audio-fab {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  margin-left: auto;
  border: 0;
  border-radius: 50%;
  background: var(--el-color-primary);
  color: #fff;
  font-size: 24px;
  cursor: pointer;
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.22);
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.audio-fab:hover {
  transform: translateY(-2px);
  box-shadow: 0 14px 28px rgba(0, 0, 0, 0.26);
}

.audio-fab-pulse {
  position: absolute;
  top: 8px;
  right: 8px;
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: #fff;
  animation: audio-pulse 1.4s ease-in-out infinite;
}

.audio-panel {
  display: flex;
  align-items: center;
  gap: 12px;
  width: min(360px, calc(100vw - 24px));
  padding: 12px;
  border: 1px solid var(--el-border-color);
  border-radius: 14px;
  background: var(--el-bg-color-overlay);
  box-shadow: 0 16px 32px rgba(0, 0, 0, 0.18);
}

.audio-toggle {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border: 0;
  border-radius: 50%;
  background: var(--el-color-primary);
  color: #fff;
  font-size: 20px;
  cursor: pointer;
}

.audio-info {
  display: grid;
  gap: 4px;
  flex: 1;
  min-width: 0;
}

.audio-title {
  overflow: hidden;
  color: var(--el-text-color-primary);
  font-size: 13px;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.audio-timeline {
  display: flex;
  align-items: center;
  gap: 8px;
}

.audio-time {
  flex: 0 0 auto;
  color: var(--el-text-color-secondary);
  font-size: 11px;
  font-variant-numeric: tabular-nums;
}

.audio-range {
  width: 100%;
  min-width: 0;
  accent-color: var(--el-color-primary);
  cursor: pointer;
}

.audio-error {
  color: var(--el-color-danger);
  font-size: 11px;
}

.audio-actions {
  display: flex;
  flex: 0 0 auto;
  align-items: center;
  gap: 2px;
}

.audio-action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: var(--el-text-color-regular);
  font-size: 16px;
  cursor: pointer;
}

.audio-action:hover {
  background: var(--el-fill-color-light);
  color: var(--el-text-color-primary);
}

@keyframes audio-pulse {
  0%,
  100% {
    opacity: 1;
    transform: scale(1);
  }
  50% {
    opacity: 0.35;
    transform: scale(0.7);
  }
}

@media (max-width: 600px) {
  .audio-player {
    right: 12px;
    bottom: 12px;
  }

  .audio-panel {
    gap: 10px;
    padding: 10px;
  }
}
</style>
