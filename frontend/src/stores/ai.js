import { defineStore } from 'pinia'
import http from '../api/http'

export const useAiStore = defineStore('ai', {
  state: () => ({
    messages: [],
    loading: false,
    error: '',
  }),

  actions: {
    clearError() {
      this.error = ''
    },

    clear() {
      this.messages = []
      this.error = ''
    },

    async ask(subjectId, question, sectionId = null, title = '') {
      this.loading = true
      this.clearError()

      try {
        const { data } = await http.post('/api/ai/chat', {
          subjectId: subjectId || null,
          sectionId: sectionId || null,
          question,
        })

        this.messages.push({ role: 'user', content: question })
        this.messages.push({
          role: 'assistant',
          content: data.reply || '',
          prompt: question,
          title: title || question,
        })
        return data.reply
      } catch (error) {
        this.error = error instanceof Error ? error.message : String(error)
        throw error
      } finally {
        this.loading = false
      }
    },
  },
})
