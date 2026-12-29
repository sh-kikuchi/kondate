import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vitest/config'

export default defineConfig({
  // 相対パスにすると、ドメインの直下でも /kondate/ の下でも、同じビルドで動く
  base: './',
  plugins: [vue()],
  server: {
    // GhostPHP: php -S 127.0.0.1:8000
    proxy: { '/api': 'http://127.0.0.1:8000' },
  },
  test: {
    environment: 'jsdom',
    unstubGlobals: true,
  },
})
