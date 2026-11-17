<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()

const seccionInfo = computed(() => {
  const seccion = route.meta.seccion || 'modulo'
  const config = {
    aspirantes: {
      titulo: 'Módulo de Gestión de Aspirantes',
      subtitulo: 'Consulta de hojas de vida, documentos anexos y estado de validación de aspirantes.',
      icono: 'aspirantes',
    },
    inscripciones: {
      titulo: 'Módulo de Inscripciones y Recaudos',
      subtitulo: 'Control de recibos bancarios, confirmación de pagos y legalización de matrículas.',
      icono: 'inscripciones',
    },
    reportes: {
      titulo: 'Reportes y Estadísticas Consolidadas',
      subtitulo: 'Generación de informes ejecutivos en formato Excel y PDF para la Dirección Seccional Palmira.',
      icono: 'reportes',
    },
    configuracion: {
      titulo: 'Configuración Institucional',
      subtitulo: 'Parámetros del sistema, periodos académicos, vigencias presupuestales y políticas de cobro.',
      icono: 'configuracion',
    },
  }
  return config[seccion] || {
    titulo: 'Módulo Institucional',
    subtitulo: 'Administración centralizada de Educación Continua - Universidad del Valle.',
    icono: 'modulo',
  }
})
</script>

<template>
  <div class="placeholder-section-wrapper">
    <div class="placeholder-card">
      <div class="placeholder-icon-box">
        <svg v-if="seccionInfo.icono === 'aspirantes'" class="icon-svg icon-xl" viewBox="0 0 24 24">
          <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
          <circle cx="9" cy="7" r="4" />
          <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
          <path d="M16 3.13a4 4 0 0 1 0 7.75" />
        </svg>
        <svg v-else-if="seccionInfo.icono === 'inscripciones'" class="icon-svg icon-xl" viewBox="0 0 24 24">
          <path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z" />
          <path d="m9 12 2 2 4-4" />
        </svg>
        <svg v-else-if="seccionInfo.icono === 'reportes'" class="icon-svg icon-xl" viewBox="0 0 24 24">
          <path d="M3 3v18h18" />
          <path d="m19 9-5 5-4-4-3 3" />
        </svg>
        <svg v-else class="icon-svg icon-xl" viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="3" />
          <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z" />
        </svg>
      </div>

      <h2 class="placeholder-title">{{ seccionInfo.titulo }}</h2>
      <p class="placeholder-desc">{{ seccionInfo.subtitulo }}</p>

      <div class="placeholder-actions">
        <button
          type="button"
          class="btn-primary"
          @click="router.push('/admin/programas')"
        >
          <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
          </svg>
          <span>Ir a Programas y Cursos</span>
        </button>

        <button
          type="button"
          class="btn-secondary"
          @click="router.push('/admin/resumen')"
        >
          <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
            <rect width="7" height="9" x="3" y="3" rx="1" />
            <rect width="7" height="5" x="14" y="3" rx="1" />
            <rect width="7" height="9" x="14" y="12" rx="1" />
            <rect width="7" height="5" x="3" y="16" rx="1" />
          </svg>
          <span>Ir a Resumen</span>
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.placeholder-section-wrapper {
  padding: 40px 20px;
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 480px;
}

.placeholder-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 16px;
  padding: 48px 40px;
  max-width: 620px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}

.placeholder-icon-box {
  width: 64px;
  height: 64px;
  border-radius: 16px;
  background: #EFF6FF;
  color: #1E40AF;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 20px;
}

.placeholder-title {
  font-size: 20px;
  font-weight: 800;
  color: #0F172A;
  margin: 0 0 10px 0;
}

.placeholder-desc {
  font-size: 14px;
  color: #64748B;
  margin: 0 0 28px 0;
  line-height: 1.5;
}

.placeholder-actions {
  display: flex;
  gap: 12px;
}

.btn-primary {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #C20E1A;
  color: #FFFFFF;
  border: none;
  border-radius: 8px;
  padding: 10px 18px;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s ease;
}

.btn-primary:hover {
  background: #9B0B15;
}

.btn-secondary {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #FFFFFF;
  color: #1E293B;
  border: 1px solid #CBD5E1;
  border-radius: 8px;
  padding: 10px 18px;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-secondary:hover {
  background: #F8FAFC;
  border-color: #94A3B8;
}

.icon-svg {
  stroke: currentColor;
  stroke-width: 2;
  fill: none;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.icon-sm { width: 16px; height: 16px; }
.icon-xl { width: 32px; height: 32px; }
</style>
