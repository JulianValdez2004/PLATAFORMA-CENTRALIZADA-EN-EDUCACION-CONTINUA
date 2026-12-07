<template>
  <router-view />
  <ModalAyudaSoporte />
  <AspiranteConfigModal />

  <Transition name="auth-fade">
    <div
      v-if="authStore.authTransition"
      class="auth-transition-overlay"
      role="status"
      aria-live="polite"
    >
      <div class="auth-transition-card">
        <div class="auth-spinner-ring" aria-hidden="true">
          <div class="auth-spinner-core"></div>
        </div>
        <h3 class="auth-transition-title">
          {{ authStore.authTransition === 'login' ? 'Iniciando sesión...' : 'Cerrando sesión...' }}
        </h3>
        <p class="auth-transition-subtitle">
          {{
            authStore.authTransition === 'login'
              ? 'Validando credenciales y preparando tu portal'
              : 'Finalizando tu sesión de forma segura'
          }}
        </p>
      </div>
    </div>
  </Transition>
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
.auth-transition-overlay {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: rgba(15, 23, 42, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}

.auth-transition-card {
  background: #ffffff;
  border-radius: 14px;
  padding: 2rem 2.25rem;
  max-width: 340px;
  width: 100%;
  text-align: center;
  box-shadow: 0 20px 45px rgba(15, 23, 42, 0.22);
  border-top: 4px solid #c20e1a;
}

.auth-spinner-ring {
  width: 52px;
  height: 52px;
  margin: 0 auto 1rem;
  border-radius: 50%;
  border: 4px solid #fee2e2;
  border-top-color: #c20e1a;
  animation: auth-spin 0.8s linear infinite;
  display: flex;
  align-items: center;
  justify-content: center;
}

.auth-spinner-core {
  width: 14px;
  height: 14px;
  border-radius: 50%;
  background: #c20e1a;
  animation: auth-pulse 1.1s ease-in-out infinite;
}

.auth-transition-title {
  margin: 0 0 0.35rem;
  font-size: 1.05rem;
  font-weight: 700;
  color: #0f172a;
}

.auth-transition-subtitle {
  margin: 0;
  font-size: 0.84rem;
  color: #64748b;
  line-height: 1.4;
}

.auth-fade-enter-active,
.auth-fade-leave-active {
  transition: opacity 0.2s ease;
}

.auth-fade-enter-from,
.auth-fade-leave-to {
  opacity: 0;
}

@keyframes auth-spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes auth-pulse {
  0%, 100% {
    transform: scale(0.8);
    opacity: 0.65;
  }
  50% {
    transform: scale(1.1);
    opacity: 1;
  }
}
</style>
