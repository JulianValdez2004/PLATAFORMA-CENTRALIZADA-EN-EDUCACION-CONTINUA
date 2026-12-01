<template>
  <div class="canales-soporte-grid">
    <!-- Canal 1: Atención Presencial -->
    <div class="canal-card">
      <div class="canal-icon-box icon-red">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
          <circle cx="12" cy="10" r="3" />
        </svg>
      </div>
      <div class="canal-content">
        <span class="canal-label">Atención Presencial</span>
        <strong class="canal-val">{{ soporteStore.infoSoporte.direccion }}</strong>
      </div>
    </div>

    <!-- Canal 2: Correo Electrónico Institucional -->
    <div class="canal-card">
      <div class="canal-icon-box icon-blue">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <rect width="20" height="16" x="2" y="4" rx="2" />
          <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
        </svg>
      </div>
      <div class="canal-content">
        <span class="canal-label">Correo Institucional</span>
        <a
          :href="'mailto:' + soporteStore.infoSoporte.correo_soporte"
          class="canal-link"
          title="Enviar correo a Educación Continua"
        >
          {{ soporteStore.infoSoporte.correo_soporte }}
        </a>
      </div>
    </div>

    <!-- Canal 3: Teléfono y PBX -->
    <div class="canal-card">
      <div class="canal-icon-box icon-green">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
        </svg>
      </div>
      <div class="canal-content">
        <span class="canal-label">Teléfono PBX</span>
        <strong class="canal-val">{{ soporteStore.infoSoporte.telefono_pbx }}</strong>
      </div>
    </div>

    <!-- Canal 4: Horario de Atención -->
    <div class="canal-card">
      <div class="canal-icon-box icon-amber">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="12" cy="12" r="10" />
          <polyline points="12 6 12 12 16 14" />
        </svg>
      </div>
      <div class="canal-content">
        <span class="canal-label">Horario de Atención</span>
        <strong class="canal-val">{{ soporteStore.infoSoporte.horario_atencion }}</strong>
      </div>
    </div>

    <!-- Canal 5: WhatsApp Oficial (si existe) -->
    <div v-if="soporteStore.infoSoporte.whatsapp" class="canal-card">
      <div class="canal-icon-box icon-emerald">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
        </svg>
      </div>
      <div class="canal-content">
        <span class="canal-label">Línea WhatsApp Institucional</span>
        <a
          :href="'https://wa.me/' + limpiarTelefono(soporteStore.infoSoporte.whatsapp)"
          target="_blank"
          rel="noopener noreferrer"
          class="canal-link text-emerald"
          title="Abrir chat en WhatsApp"
        >
          {{ soporteStore.infoSoporte.whatsapp }} ↗
        </a>
      </div>
    </div>

    <!-- Canal 6: Preguntas Frecuentes y Portal -->
    <div v-if="soporteStore.infoSoporte.enlace_preguntas_frecuentes" class="canal-card">
      <div class="canal-icon-box icon-purple">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="12" cy="12" r="10" />
          <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
          <line x1="12" y1="17" x2="12.01" y2="17" />
        </svg>
      </div>
      <div class="canal-content">
        <span class="canal-label">Portal de Educación Continua</span>
        <a
          :href="soporteStore.infoSoporte.enlace_preguntas_frecuentes"
          target="_blank"
          rel="noopener noreferrer"
          class="canal-link"
          title="Visitar portal web de Univalle Palmira"
        >
          Visitar Portal Oficial ↗
        </a>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useSoporteStore } from '../../stores/soporte'

const soporteStore = useSoporteStore()

function limpiarTelefono(tel) {
  if (!tel) return ''
  return String(tel).replace(/[^0-9]/g, '')
}
</script>

<style scoped>
.canales-soporte-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 14px;
}

@media (max-width: 640px) {
  .canales-soporte-grid {
    grid-template-columns: 1fr;
    gap: 10px;
  }
}

.canal-card {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 14px;
  background: #F8FAFC;
  border: 1px solid #E2E8F0;
  border-radius: 8px;
  transition: all 0.2s ease;
  min-width: 0;
}

.canal-card:hover {
  border-color: #CBD5E1;
  background: #FFFFFF;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
}

.canal-icon-box {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.canal-icon-box svg {
  width: 18px;
  height: 18px;
}

.icon-red { background: #FEE2E2; color: #DC2626; }
.icon-blue { background: #DBEAFE; color: #1D4ED8; }
.icon-green { background: #DCFCE7; color: #15803D; }
.icon-amber { background: #FEF3C7; color: #D97706; }
.icon-emerald { background: #D1FAE5; color: #059669; }
.icon-purple { background: #F3E8FF; color: #7E22CE; }

.canal-content {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.canal-label {
  font-size: 0.75rem;
  font-weight: 600;
  color: #64748B;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.canal-val {
  font-size: 0.875rem;
  font-weight: 600;
  color: #0F172A;
  word-break: break-word;
  line-height: 1.35;
}

.canal-link {
  font-size: 0.875rem;
  font-weight: 600;
  color: #C20E1A;
  text-decoration: none;
  word-break: break-word;
  overflow-wrap: anywhere;
  line-height: 1.35;
  transition: color 0.15s ease;
}

.canal-link:hover {
  text-decoration: underline;
  color: #990B14;
}

.canal-link.text-emerald {
  color: #059669;
}

.canal-link.text-emerald:hover {
  color: #047857;
}
</style>
