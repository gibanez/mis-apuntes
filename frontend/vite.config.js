import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
  plugins: [vue()],
  base: '/',
  build: {
    outDir: '../public',
    emptyOutDir: false,
    assetsDir: 'assets',
    rollupOptions: {
      output: {
        manualChunks(id) {
          const path = id.replace(/\\/g, '/')

          if (!path.includes('/node_modules/')) return undefined
          if (path.includes('/element-plus/') || path.includes('/@element-plus/')) {
            return 'element-plus'
          }
          if (
            path.includes('/vue/') ||
            path.includes('/@vue/') ||
            path.includes('/vue-router/') ||
            path.includes('/pinia/')
          ) {
            return 'vue-vendor'
          }
          if (path.includes('/axios/')) return 'http'

          return 'vendor'
        },
      },
    },
  },
})
