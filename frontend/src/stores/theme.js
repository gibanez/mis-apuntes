import { defineStore } from 'pinia'

const STORAGE_KEY = 'cms_theme'

export const useThemeStore = defineStore('theme', {
  state: () => ({
    mode: 'light',
  }),

  actions: {
    init() {
      const saved = localStorage.getItem(STORAGE_KEY)

      if (saved === 'dark' || saved === 'light') {
        this.mode = saved
      } else if (window.matchMedia?.('(prefers-color-scheme: dark)').matches) {
        this.mode = 'dark'
      }

      this.apply()
    },

    toggle() {
      this.mode = this.mode === 'dark' ? 'light' : 'dark'
      localStorage.setItem(STORAGE_KEY, this.mode)
      this.apply()
    },

    apply() {
      document.documentElement.classList.toggle('dark', this.mode === 'dark')
      document.documentElement.style.colorScheme = this.mode
    },
  },
})
