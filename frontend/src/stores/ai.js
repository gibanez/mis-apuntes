import { defineStore } from 'pinia'
import http from '../api/http'

const MAX_HISTORY_MESSAGES = 6
const MAX_HISTORY_CHARS = 3000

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
      // The API is stateless: send the visible conversation back so follow-up
      // questions ("and that?") keep their meaning. The notes/Markdown context
      // is rebuilt by the backend on every request and stays out of history.
      const history = this.messages
        .filter((message) =>
          (message.role === 'user' || message.role === 'assistant') &&
          String(message.content || '').trim(),
        )
        .slice(-MAX_HISTORY_MESSAGES)
        .map((message) => ({
          role: message.role,
          content: String(message.content).trim().slice(0, MAX_HISTORY_CHARS),
        }))

      this.loading = true
      this.clearError()
      this.messages.push({ role: 'user', content: question })

      try {
        const { data } = await http.post('/api/ai/chat', {
          subjectId: subjectId || null,
          sectionId: sectionId || null,
          question,
          history,
        })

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
