import axios from 'axios'

export const TOKEN_KEY = 'cms_token'

const http = axios.create({
  baseURL: '/',
  headers: { 'Content-Type': 'application/json' },
})

http.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY)

  if (token && !config.skipAuth) {
    config.headers.Authorization = `Bearer ${token}`
  }

  // Let the browser set the multipart boundary for uploads.
  if (typeof FormData !== 'undefined' && config.data instanceof FormData) {
    if (typeof config.headers.delete === 'function') {
      config.headers.delete('Content-Type')
    } else {
      delete config.headers['Content-Type']
    }
  }

  return config
})

http.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status
    const message = error.response?.data?.error || error.message || 'Ocurrió un error.'

    if (status === 401 && !error.config?.skipAuthRedirect) {
      localStorage.removeItem(TOKEN_KEY)
      if (!['/login', '/register'].includes(window.location.pathname)) {
        window.location.assign('/login')
      }
    }

    return Promise.reject(new Error(message))
  },
)

export default http
