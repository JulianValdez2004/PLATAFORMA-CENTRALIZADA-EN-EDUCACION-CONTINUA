<template>
  <router-view />
  <ModalAyudaSoporte />
  <AspiranteConfigModal />
</template>

<script setup>
import { onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from './stores/auth'
import ModalAyudaSoporte from './components/common/ModalAyudaSoporte.vue'
import AspiranteConfigModal from './components/common/AspiranteConfigModal.vue'

const router = useRouter()
const authStore = useAuthStore()

let ultimoRegistroMs = 0
let intervaloInactividad = null

function manejarActividadUsuario() {
  if (!authStore.isAuthenticated) return
  const ahora = Date.now()
  if (ahora - ultimoRegistroMs >= 15000) {
    ultimoRegistroMs = ahora
    authStore.registrarActividad()
  }
}

async function revisarInactividad() {
  if (!authStore.isAuthenticated) return
  const expiro = await authStore.verificarInactividad()
  if (expiro) {
    router.push({ path: '/login', query: { expired: 'inactivity' } })
  }
}

function manejarStorageSync(event) {
  if (event.key === 'sia_token' || event.key === 'sia_user') {
    authStore.sincronizarDesdeStorage()
    if (!event.newValue && router.currentRoute.value.meta?.requiresAuth) {
      router.push({ path: '/login', query: { expired: '1' } })
    }
  }
}

const eventosActividad = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click']

onMounted(() => {
  eventosActividad.forEach((ev) => window.addEventListener(ev, manejarActividadUsuario, { passive: true }))
  window.addEventListener('storage', manejarStorageSync)
  revisarInactividad()
  intervaloInactividad = setInterval(revisarInactividad, 15000)
})

onUnmounted(() => {
  eventosActividad.forEach((ev) => window.removeEventListener(ev, manejarActividadUsuario))
  window.removeEventListener('storage', manejarStorageSync)
  if (intervaloInactividad) clearInterval(intervaloInactividad)
})
</script>

<style scoped>
/* App Root Router View */
</style>
