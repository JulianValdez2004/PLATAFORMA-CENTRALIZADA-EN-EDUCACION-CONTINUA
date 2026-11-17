import { ref, computed } from 'vue'
import apiClient from './api'

// Estado reactivo global del servicio de tiempo real
const conectado = ref(true)
const sincronizando = ref(false)
const ultimaActualizacion = ref(new Date())
const ultimaFirma = ref('')
const suscriptores = new Set()

// Canal de difusión entre pestañas del navegador (0ms latencia)
let broadcastChannel = null
try {
  if (typeof window !== 'undefined' && 'BroadcastChannel' in window) {
    broadcastChannel = new BroadcastChannel('sia_realtime_channel')
    broadcastChannel.onmessage = (event) => {
      if (event && event.data) {
        emitirActualizacion(event.data.tipo || 'external-change', event.data.payload)
      }
    }
  }
} catch (e) {
  console.warn('BroadcastChannel no soportado, usando sincronización HTTP y storage fallback:', e)
}

// Fallback por localStorage storage events
if (typeof window !== 'undefined') {
  window.addEventListener('storage', (e) => {
    if (e.key === 'sia_realtime_event' && e.newValue) {
      try {
        const parsed = JSON.parse(e.newValue)
        emitirActualizacion(parsed.tipo || 'storage-event', parsed.payload)
      } catch (err) {}
    }
  })
}

function emitirActualizacion(tipo, payload) {
  ultimaActualizacion.value = new Date()
  suscriptores.forEach((callback) => {
    try {
      callback({ tipo, payload, timestamp: ultimaActualizacion.value })
    } catch (err) {
      console.error('Error ejecutando suscriptor de tiempo real:', err)
    }
  })
}

// Emisión activa de cambio (cuando el usuario crea/edita una oferta, registra usuario, etc.)
export function notificarCambio(tipo = 'data_changed', payload = {}) {
  // 1. Notificar pestañas externas
  if (broadcastChannel) {
    try {
      broadcastChannel.postMessage({ tipo, payload, timestamp: Date.now() })
    } catch (err) {}
  }

  // 2. Fallback localStorage
  try {
    localStorage.setItem('sia_realtime_event', JSON.stringify({ tipo, payload, ts: Date.now() }))
  } catch (err) {}

  // 3. Notificar suscriptores locales de inmediato
  emitirActualizacion(tipo, payload)
}

// Suscripción a eventos en tiempo real
export function suscribirTiempoReal(callback) {
  suscriptores.add(callback)
  return () => {
    suscriptores.delete(callback)
  }
}

// Consulta periódica al servidor para detectar cambios externos
export async function verificarCambiosServidor() {
  if (sincronizando.value) return
  sincronizando.value = true
  try {
    const res = await apiClient.get('/realtime-poll')
    if (res.data && res.data.signature) {
      const nuevaFirma = res.data.signature
      conectado.value = true

      // Si la firma cambió con respecto a la anterior, disparar actualización global
      if (ultimaFirma.value && ultimaFirma.value !== nuevaFirma) {
        ultimaFirma.value = nuevaFirma
        emitirActualizacion('database_changed', res.data.metricas_globales)
      } else {
        ultimaFirma.value = nuevaFirma
      }
      ultimaActualizacion.value = new Date()
    }
  } catch (err) {
    // Si falla la conexión temporalmente, marcar reconexión
    conectado.value = false
  } finally {
    sincronizando.value = false
  }
}

// Temporizador inteligente de sondeo (polling cada 6 segundos cuando la pestaña está visible)
let intervaloPoll = null

export function iniciarServicioTiempoReal() {
  if (typeof window === 'undefined') return

  if (intervaloPoll) clearInterval(intervaloPoll)

  // Ejecución inicial inmediata
  verificarCambiosServidor()

  // Polling regular
  intervaloPoll = setInterval(() => {
    if (!document.hidden) {
      verificarCambiosServidor()
    }
  }, 6000)

  // Sincronizar de inmediato cuando el usuario vuelve a la pestaña
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
      verificarCambiosServidor()
    }
  })
}

export function detenerServicioTiempoReal() {
  if (intervaloPoll) {
    clearInterval(intervaloPoll)
    intervaloPoll = null
  }
}

// Helper: texto legible de tiempo
export const textoTiempoSincronizacion = computed(() => {
  const ahora = new Date()
  const diff = Math.floor((ahora.getTime() - ultimaActualizacion.value.getTime()) / 1000)
  if (diff < 5) return 'hace un momento'
  if (diff < 60) return `hace ${diff}s`
  const minutos = Math.floor(diff / 60)
  return `hace ${minutos}m`
})

export default {
  conectado,
  sincronizando,
  ultimaActualizacion,
  textoTiempoSincronizacion,
  notificarCambio,
  suscribirTiempoReal,
  verificarCambiosServidor,
  iniciarServicioTiempoReal,
  detenerServicioTiempoReal,
}
