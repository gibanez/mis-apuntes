import { defineStore } from 'pinia'
import http, { TOKEN_KEY } from '../api/http'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem(TOKEN_KEY) || '',
    user: null,
    defaultYearGroup: null,
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => Boolean(state.token),
    displayName: (state) => state.user?.name || state.user?.email || 'Usuario',
    defaultYearGroupId: (state) => state.user?.defaultYearGroupId || '',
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
        this.defaultYearGroup = data.defaultYearGroup || null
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
        this.defaultYearGroup = data.defaultYearGroup || null
        localStorage.setItem(TOKEN_KEY, data.token)
        return data
      } finally {
        this.loading = false
      }
    },

    async fetchMe() {
      const { data } = await http.get('/api/me')
      this.user = data.user
      this.defaultYearGroup = data.defaultYearGroup || null
      return data
    },

    async updateProfile(payload) {
      const { data } = await http.put('/api/me', payload)
      this.user = data.user
      this.defaultYearGroup = data.defaultYearGroup || null
      return data
    },

    logout() {
      this.token = ''
      this.user = null
      this.defaultYearGroup = null
      localStorage.removeItem(TOKEN_KEY)
    },
  },
})
