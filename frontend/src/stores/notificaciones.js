import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import apiClient from '../services/api'

export const useNotificacionesStore = defineStore('notificaciones', () => {
  const notificaciones = ref([])
  const inscripcionesPendientes = ref(0)
  const cargando = ref(false)

  const noLeidas = computed(() => {
    return notificaciones.value.filter((n) => !n.leida).length
  })

  async function cargarNotificaciones() {
    if (!localStorage.getItem('sia_token')) {
      limpiar()
      return
    }
    cargando.value = true
    try {
      const res = await apiClient.get('/notificaciones')
      notificaciones.value = Array.isArray(res.data?.data) ? res.data.data : []
      inscripcionesPendientes.value = Number(res.data?.inscripciones_pendientes || 0)
    } catch {
      // Silencioso en caso de interrupción momentánea
    } finally {
      cargando.value = false
    }
  }

  async function marcarLeida(notif) {
    if (!notif) return
    notif.leida = true
    if (typeof notif.id === 'number' || /^\d+$/.test(String(notif.id))) {
      try {
        await apiClient.patch(`/notificaciones/${notif.id}/leer`)
      } catch {
        // Silencioso
      }
    }
  }

  async function marcarTodasLeidas() {
    notificaciones.value.forEach((n) => {
      n.leida = true
    })
    try {
      await apiClient.post('/notificaciones/leer-todas')
    } catch {
      // Silencioso
    }
  }

  function limpiar() {
    notificaciones.value = []
    inscripcionesPendientes.value = 0
  }

  return {
    notificaciones,
    inscripcionesPendientes,
    noLeidas,
    cargando,
    cargarNotificaciones,
    marcarLeida,
    marcarTodasLeidas,
    limpiar,
  }
})
