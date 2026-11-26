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

// Consulta periódica al servidor deshabilitada a petición del usuario para evitar sobrecarga de recursos.
// Los datos se actualizan de forma óptima al navegar entre pantallas o al ejecutar métodos CRUD.
export async function verificarCambiosServidor() {
  // Sin polling periódico en red
  sincronizando.value = false
}

export function iniciarServicioTiempoReal() {
  // Polling deshabilitado: no se ejecutan peticiones en segundo plano en bucle
}

export function detenerServicioTiempoReal() {
  // No-op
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
