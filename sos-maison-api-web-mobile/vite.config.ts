import vue from '@vitejs/plugin-vue'
import path from 'path'
import fs from 'fs'
import { defineConfig } from 'vite'

// Dev-only: Reverb (WebSocket) is TLS-only even in local dev, because
// pusher-js always forces wss:// when the page itself is https — and the
// Capacitor app is always https (needed for getUserMedia/Geolocation). To
// test web<->phone calls/messaging against the same Reverb instance, the
// dev server needs to be https too, using the same self-signed cert Reverb
// uses (see sos-maison-api/storage/certs/). Falls back to plain http if the
// cert isn't present, so `npm run dev` still works without any setup.
const certDir = path.resolve(__dirname, '../sos-maison-api/storage/certs')
const certPath = path.join(certDir, 'reverb.crt')
const keyPath = path.join(certDir, 'reverb.key')
const httpsConfig = fs.existsSync(certPath) && fs.existsSync(keyPath)
  ? { cert: fs.readFileSync(certPath), key: fs.readFileSync(keyPath) }
  : undefined

export default defineConfig({
  plugins: [vue()],
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
    },
  },
  server: {
    port: 5190,
    https: httpsConfig,
  },
})
