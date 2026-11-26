import { defineStore } from 'pinia'
import http, { TOKEN_KEY } from '../api/http'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem(TOKEN_KEY) || '',
    user: null,
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => Boolean(state.token),
    displayName: (state) => state.user?.name || state.user?.email || 'Usuario',
  },

  actions: {
    async login(email, password) {
      this.loading = true
      try {
        const { data } = await http.post(
          '/api/auth/login',
          { email, password },
          { skipAuth: true, skipAuthRedirect: true },
        )
        this.token = data.token
        this.user = data.user
        localStorage.setItem(TOKEN_KEY, data.token)
        return data
      } finally {
        this.loading = false
      }
    },

    async register(name, email, password) {
      this.loading = true
      try {
        const { data } = await http.post(
          '/api/auth/register',
          { name, email, password },
          { skipAuth: true, skipAuthRedirect: true },
        )
        this.token = data.token
        this.user = data.user
        localStorage.setItem(TOKEN_KEY, data.token)
        return data
      } finally {
        this.loading = false
      }
    },

    logout() {
      this.token = ''
      this.user = null
      localStorage.removeItem(TOKEN_KEY)
    },
  },
})
