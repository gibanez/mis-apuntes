import { defineStore } from 'pinia'
import { mediaUrl } from '../api/http'

// The <audio> element lives outside the reactive state: Vue must not proxy a
// media element. The store keeps the current file and its playback state.
let audioElement = null

export const useAudioPlayerStore = defineStore('audioPlayer', {
  state: () => ({
    current: null,
    playing: false,
    currentTime: 0,
    duration: 0,
    expanded: false,
    error: '',
  }),

  getters: {
    hasTrack: (state) => Boolean(state.current),
    title: (state) => state.current?.originalName || '',
    progress: (state) => {
      if (!state.duration) return 0
      return Math.min(state.currentTime / state.duration, 1)
    },
  },

  actions: {
    element() {
      if (audioElement) return audioElement

      audioElement = new Audio()
      audioElement.preload = 'metadata'

      audioElement.addEventListener('timeupdate', () => {
        if (audioElement && this.current) this.currentTime = audioElement.currentTime
      })

      audioElement.addEventListener('durationchange', () => {
        if (!audioElement || !this.current) return
        this.duration = Number.isFinite(audioElement.duration) ? audioElement.duration : 0
      })

      audioElement.addEventListener('play', () => {
        this.playing = true
        this.error = ''
      })

      audioElement.addEventListener('pause', () => {
        this.playing = false
      })

      audioElement.addEventListener('ended', () => {
        this.playing = false
        if (audioElement) this.currentTime = audioElement.duration || this.currentTime
      })

      audioElement.addEventListener('error', () => {
        if (!this.current) return
        this.playing = false
        this.error = 'No se pudo reproducir el audio.'
      })

      return audioElement
    },

    play(file) {
      if (!file || !file.url) return

      const element = this.element()

      if (this.current?.id !== file.id) {
        this.current = { ...file }
        this.currentTime = 0
        this.duration = 0
        this.error = ''
        element.src = mediaUrl(file.url)
        element.load()
      }

      this.expanded = true
      this.resume()
    },

    /** Reproduce el mismo archivo o lo pausa si ya está sonando. */
    toggle(file) {
      if (!file) return

      if (this.current?.id === file.id) {
        this.expanded = true
        this.togglePlayback()
        return
      }

      this.play(file)
    },

    resume() {
      if (!this.current) return

      const element = this.element()

      if (element.ended) element.currentTime = 0

      const promise = element.play()

      if (promise && typeof promise.catch === 'function') {
        promise.catch(() => {
          this.playing = false
        })
      }
    },

    pause() {
      if (audioElement) audioElement.pause()
      this.playing = false
    },

    togglePlayback() {
      if (this.playing) {
        this.pause()
        return
      }

      this.resume()
    },

    /** Abre el panel; si estaba pausado, arranca la reproducción. */
    openPanel() {
      if (!this.current) return
      this.expanded = true
      if (!this.playing) this.resume()
    },

    minimize() {
      this.expanded = false
    },

    seek(seconds) {
      if (!this.current) return

      const element = this.element()
      const value = Math.max(0, Number(seconds) || 0)

      element.currentTime = value
      this.currentTime = value
    },

    close() {
      this.current = null
      this.playing = false
      this.currentTime = 0
      this.duration = 0
      this.expanded = false
      this.error = ''

      if (audioElement) {
        audioElement.pause()
        audioElement.removeAttribute('src')
        audioElement.load()
      }
    },

    /** Corta la reproducción y libera el elemento (logout / desmontaje). */
    stop() {
      this.close()
      audioElement = null
    },
  },
})
