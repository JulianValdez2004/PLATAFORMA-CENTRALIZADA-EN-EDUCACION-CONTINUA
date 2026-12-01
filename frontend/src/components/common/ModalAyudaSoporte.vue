<template>
  <transition name="fade">
    <div
      v-if="soporteStore.mostrarModalAyuda"
      class="modal-backdrop-soporte"
      @click.self="soporteStore.cerrarModalAyuda()"
      role="dialog"
      aria-modal="true"
      aria-labelledby="modal-soporte-title"
    >
      <div class="modal-card-soporte">
        <!-- CABECERA INSTITUCIONAL -->
        <header class="modal-header-soporte">
          <div class="header-branding">
            <span class="badge-univalle-soporte">UNIVERSIDAD DEL VALLE • SECCIONAL PALMIRA</span>
            <h2 id="modal-soporte-title" class="modal-title-soporte">
              {{ soporteStore.infoSoporte.titulo || 'Ayuda y Soporte Institucional' }}
            </h2>
          </div>
          <button
            type="button"
            class="btn-close-soporte"
            @click="soporteStore.cerrarModalAyuda()"
            title="Cerrar ventana"
            aria-label="Cerrar ventana de soporte"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="18" y1="6" x2="6" y2="18" />
              <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
          </button>
        </header>

        <!-- CUERPO DEL MODAL CON CANALES -->
        <div class="modal-body-soporte">
          <p class="modal-desc-soporte">
            {{ soporteStore.infoSoporte.descripcion }}
          </p>

          <CanalesSoporteGrid />
        </div>

        <!-- PIE DEL MODAL -->
        <footer class="modal-footer-soporte">
          <span class="footer-note">SIA Educación Continua • Universidad del Valle</span>
          <button
            type="button"
            class="btn-primary-soporte"
            @click="soporteStore.cerrarModalAyuda()"
          >
            Entendido
          </button>
        </footer>
      </div>
    </div>
  </transition>
</template>

<script setup>
import { onMounted, onUnmounted } from 'vue'
import { useSoporteStore } from '../../stores/soporte'
import CanalesSoporteGrid from './CanalesSoporteGrid.vue'

const soporteStore = useSoporteStore()

function manejarTecla(e) {
  if (e.key === 'Escape' && soporteStore.mostrarModalAyuda) {
    soporteStore.cerrarModalAyuda()
  }
}

onMounted(() => {
  window.addEventListener('keydown', manejarTecla)
})

onUnmounted(() => {
  window.removeEventListener('keydown', manejarTecla)
})
</script>

<style scoped>
.modal-backdrop-soporte {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background-color: rgba(11, 28, 48, 0.7);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
}

.modal-card-soporte {
  background: #FFFFFF;
  border-radius: 12px;
  width: 100%;
  max-width: 680px;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 10px 10px -5px rgba(0, 0, 0, 0.1);
  overflow: hidden;
  border: 1px solid #E2E8F0;
  animation: modal-enter 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes modal-enter {
  from {
    opacity: 0;
    transform: scale(0.96) translateY(10px);
  }
  to {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
}

.modal-header-soporte {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  padding: 20px 24px;
  background: #F8FAFC;
  border-bottom: 1px solid #E2E8F0;
}

.header-branding {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.badge-univalle-soporte {
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #C20E1A;
}

.modal-title-soporte {
  font-size: 1.25rem;
  font-weight: 700;
  color: #0F172A;
  margin: 0;
}

.btn-close-soporte {
  background: transparent;
  border: none;
  width: 32px;
  height: 32px;
  border-radius: 6px;
  color: #64748B;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-close-soporte svg {
  width: 18px;
  height: 18px;
}

.btn-close-soporte:hover {
  background: #E2E8F0;
  color: #0F172A;
}

.modal-body-soporte {
  padding: 24px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.modal-desc-soporte {
  font-size: 0.9375rem;
  line-height: 1.55;
  color: #475569;
  margin: 0;
}

.modal-footer-soporte {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 24px;
  background: #F8FAFC;
  border-top: 1px solid #E2E8F0;
}

.footer-note {
  font-size: 0.75rem;
  color: #94A3B8;
  font-weight: 500;
}

.btn-primary-soporte {
  padding: 8px 24px;
  background: #C20E1A;
  color: #FFFFFF;
  border: 1px solid #C20E1A;
  border-radius: 6px;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-primary-soporte:hover {
  background: #990B14;
  border-color: #990B14;
}

@media (max-width: 640px) {
  .modal-header-soporte,
  .modal-body-soporte,
  .modal-footer-soporte {
    padding: 16px;
  }
  .modal-footer-soporte {
    flex-direction: column-reverse;
    align-items: stretch;
    gap: 10px;
    text-align: center;
  }
  .btn-primary-soporte {
    width: 100%;
  }
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
