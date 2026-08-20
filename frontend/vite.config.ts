import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import path from 'path'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
    },
  },
  server: {
    port: 3000,
    proxy: {
      '/api': 'http://localhost:8080',
      '/img': 'http://localhost:8080',
      '/admin': {
        target: 'http://localhost:8080',
        changeOrigin: true,
        bypass: function (req) {
          if (req.url && req.url.match(/\.php/)) return null
          return req.url
        },
      },
      '/confirmar_reserva.php': 'http://localhost:8080',
    },
  },
})
