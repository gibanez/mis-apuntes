// Helpers shared by the audio tab and the global player.

export const AUDIO_MIME_TYPES = ['audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/mp3']

export function isAudioMime(mimeType) {
  return String(mimeType || '').toLowerCase().startsWith('audio/')
}

export function isAudioFile(file) {
  if (!file) return false
  if (isAudioMime(file.mimeType)) return true
  if (isAudioMime(file.type)) return true

  return /\.(mp3|m4a)$/i.test(String(file.name || ''))
}

export function formatClock(seconds) {
  const total = Number(seconds)
  if (!Number.isFinite(total) || total <= 0) return '0:00'

  const minutes = Math.floor(total / 60)
  const rest = Math.floor(total % 60)

  return `${minutes}:${String(rest).padStart(2, '0')}`
}

export function formatBytes(bytes) {
  if (!bytes) return '0 B'

  const units = ['B', 'KB', 'MB']
  const index = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1)

  return `${(bytes / 1024 ** index).toFixed(index === 0 ? 0 : 1)} ${units[index]}`
}
