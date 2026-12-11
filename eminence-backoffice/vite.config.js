import process from 'node:process'
import { defineConfig, loadEnv } from 'vite'
import react from '@vitejs/plugin-react'

// VITE_BASE : chemin de publication ; "./" = relatif, le build fonctionne dans n'importe quel dossier.
// VITE_DEV_API_PROXY : en local, URL de l'API PHP vers laquelle /api est redirigé.
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  return {
    plugins: [react()],
    base: env.VITE_BASE || './',
    server: {
      port: 5174,
      ...(env.VITE_DEV_API_PROXY ? { proxy: { '/api': { target: env.VITE_DEV_API_PROXY, changeOrigin: true } } } : {}),
    },
  }
})
