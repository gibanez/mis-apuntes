import { defineStore } from 'pinia'
import http from '../api/http'

const MIN_TERM_LENGTH = 2

export const useSearchStore = defineStore('search', {
  state: () => ({
    term: '',
    sectionId: null,
    results: [],
    loading: false,
    error: '',
    lastRequest: 0,
  }),

  getters: {
    hasResults: (state) => state.results.length > 0,
  },

  actions: {
    clearError() {
      this.error = ''
    },

    fail(error) {
      this.error = error instanceof Error ? error.message : String(error)
      throw error instanceof Error ? error : new Error(this.error)
    },

    async search(value, sectionId = null) {
      const term = String(value || '').trim()
      const request = ++this.lastRequest
      this.term = term
      this.sectionId = sectionId || null
      this.clearError()

      if (term.length < MIN_TERM_LENGTH) {
        this.results = []
        this.loading = false
        return this.results
      }

      this.loading = true

      try {
        const params = { q: term }
        if (this.sectionId) {
          params.sectionId = this.sectionId
        }

        const { data } = await http.get('/api/search', { params })

        // Only the newest typed term may update the shared results (the
        // autocomplete and the mobile dialog can search at the same time).
        if (request === this.lastRequest) {
          this.results = data.results || []
        }

        return this.results
      } catch (error) {
        if (request === this.lastRequest) {
          this.results = []
          this.fail(error)
        }

        return []
      } finally {
        if (request === this.lastRequest) {
          this.loading = false
        }
      }
    },

    clear() {
      this.lastRequest += 1
      this.term = ''
      this.sectionId = null
      this.results = []
      this.loading = false
      this.clearError()
    },
  },
})
