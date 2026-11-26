<script setup>
import { computed } from 'vue'

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  aspirante: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['update:modelValue', 'cerrar'])

function cerrar() {
  emit('update:modelValue', false)
  emit('cerrar')
}

function onOverlayDblClick(e) {
  if (e.target.classList.contains('modal-overlay')) {
    cerrar()
  }
}

// Helpers de Formato
function formatFecha(fechaStr) {
  if (!fechaStr) return 'No registrada'
  const limpia = String(fechaStr).split('T')[0].split(' ')[0]
  const partes = limpia.split('-')
  if (partes.length === 3) {
    const [anio, mes, dia] = partes
    const meses = [
      'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
      'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
    ]
    const idx = parseInt(mes, 10) - 1
    if (idx >= 0 && idx < 12) {
      return `${parseInt(dia, 10)} de ${meses[idx]} de ${anio}`
    }
    return `${dia}/${mes}/${anio}`
  }
  return fechaStr
}

function calcularEdad(fechaNacStr) {
  if (!fechaNacStr) return null
  const limpia = String(fechaNacStr).split('T')[0]
  const partes = limpia.split('-').map(Number)
  if (partes.length < 3 || isNaN(partes[0])) return null
  const hoy = new Date()
  const cumple = new Date(partes[0], partes[1] - 1, partes[2])
  let edad = hoy.getFullYear() - cumple.getFullYear()
  const m = hoy.getMonth() - cumple.getMonth()
  if (m < 0 || (m === 0 && hoy.getDate() < cumple.getDate())) {
    edad--
  }
  return edad
}

const asp = computed(() => props.aspirante || {})
const edad = computed(() => calcularEdad(asp.value.fecha_nacimiento))
const tieneLaboral = computed(() => {
  return asp.value.informacion_laboral && asp.value.informacion_laboral.tiene_empleo && asp.value.informacion_laboral.empresa
})
</script>

<template>
  <div
    v-if="modelValue && aspirante"
    class="modal-overlay"
    @dblclick.self="onOverlayDblClick"
  >
    <div class="modal-dialog" role="dialog" aria-modal="true">
      <!-- HEADER DEL MODAL -->
      <div class="modal-header">
        <div class="aspirante-header-info">
          <div class="aspirante-avatar">
            {{ (asp.nombres_apellidos || 'A').charAt(0).toUpperCase() }}
          </div>
          <div class="aspirante-title-group">
            <div class="badges-row">
              <span
                class="chip-perfil"
                :class="{
                  'perfil-estudiante': asp.categoria_tipo === 'estudiantes',
                  'perfil-egresado': asp.categoria_tipo === 'egresados',
                  'perfil-externo': asp.categoria_tipo === 'externos'
                }"
              >
                {{ asp.tipo_aspirante || 'Aspirante' }}
              </span>

              <span class="chip-ciudad">
                <svg class="icon-svg icon-xs" viewBox="0 0 24 24">
                  <path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8z" />
                  <circle cx="12" cy="10" r="3" />
                </svg>
                {{ asp.ciudad || 'Palmira' }}
              </span>

              <span class="chip-estado-inscripcion">
                {{ asp.estado_inscripcion || 'Pendiente' }}
              </span>
            </div>

            <h3 class="modal-title">{{ asp.nombres_apellidos }}</h3>
            <p class="modal-subtitle">
              Expediente consolidado de postulación académica • Universidad del Valle Seccional Palmira
            </p>
          </div>
        </div>

        <button
          type="button"
          class="modal-close-btn"
          title="Cerrar ventana"
          @click="cerrar"
        >
          <svg class="icon-svg" viewBox="0 0 24 24">
            <line x1="18" x2="6" y1="6" y2="18" />
            <line x1="6" x2="18" y1="6" y2="18" />
          </svg>
        </button>
      </div>

      <!-- BODY DEL MODAL CON PANELES SEGMENTADOS -->
      <div class="modal-body">
        <div class="details-grid">
          <!-- COLUMNA 1: DATOS PERSONALES Y CONTACTO -->
          <div class="detail-section-card">
            <div class="section-card-header">
              <div class="section-icon-box">
                <svg class="icon-svg" viewBox="0 0 24 24">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                  <circle cx="12" cy="7" r="4" />
                </svg>
              </div>
              <h4 class="section-card-title">1. Datos Personales & Contacto</h4>
            </div>

            <div class="section-fields-list">
              <div class="detail-item">
                <span class="detail-label">Documento de Identidad:</span>
                <strong class="detail-value">
                  {{ asp.tipo_documento || 'CC' }} {{ asp.numero_documento }}
                </strong>
              </div>

              <div class="detail-item">
                <span class="detail-label">Correo Electrónico:</span>
                <span class="detail-value text-break">
                  {{ asp.correo || 'No registrado' }}
                </span>
              </div>

              <div class="detail-item">
                <span class="detail-label">Teléfono / Celular:</span>
                <span class="detail-value">
                  {{ asp.telefono || 'No registrado' }}
                </span>
              </div>

              <div class="detail-item">
                <span class="detail-label">Ciudad de Residencia:</span>
                <strong class="detail-value text-primary">
                  {{ asp.ciudad || 'Palmira' }}, Valle del Cauca
                </strong>
              </div>

              <div class="detail-item">
                <span class="detail-label">Fecha de Nacimiento:</span>
                <span class="detail-value">
                  {{ formatFecha(asp.fecha_nacimiento) }}
                  <span v-if="edad !== null" class="edad-badge">
                    ({{ edad }} años)
                  </span>
                </span>
              </div>

              <div class="detail-item">
                <span class="detail-label">Género:</span>
                <span class="detail-value">
                  {{ asp.genero || 'No especificado' }}
                </span>
              </div>

              <!-- Información de Acudiente si aplica -->
              <div v-if="asp.acudiente" class="acudiente-box">
                <div class="acudiente-title">Acudiente / Contacto Responsable</div>
                <div class="acudiente-data">
                  <strong>{{ asp.acudiente.nombres_apellidos }}</strong>
                  <span v-if="asp.acudiente.telefono">Tel: {{ asp.acudiente.telefono }}</span>
                  <span v-if="asp.acudiente.correo">Correo: {{ asp.acudiente.correo }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- COLUMNA 2: INFORMACIÓN LABORAL Y ACADÉMICA -->
          <div class="right-stack">
            <!-- TARJETA: INFORMACIÓN LABORAL -->
            <div class="detail-section-card">
              <div class="section-card-header">
                <div class="section-icon-box">
                  <svg class="icon-svg" viewBox="0 0 24 24">
                    <rect width="20" height="14" x="2" y="7" rx="2" ry="2" />
                    <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
                  </svg>
                </div>
                <h4 class="section-card-title">2. Información Laboral & Ocupación</h4>
              </div>

              <div v-if="tieneLaboral" class="section-fields-list">
                <div class="detail-item">
                  <span class="detail-label">Empresa / Entidad:</span>
                  <strong class="detail-value text-primary">
                    {{ asp.informacion_laboral.empresa }}
                  </strong>
                </div>

                <div class="detail-item">
                  <span class="detail-label">Cargo o Profesión:</span>
                  <span class="detail-value">
                    {{ asp.informacion_laboral.profesion || 'No especificado' }}
                  </span>
                </div>

                <div class="laboral-status-banner laboral-ok">
                  <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
                    <polyline points="20 6 9 17 4 12" />
                  </svg>
                  <span>Actividad laboral y profesional formalmente registrada.</span>
                </div>
              </div>

              <div v-else class="laboral-empty-card">
                <svg class="icon-svg icon-md text-muted" viewBox="0 0 24 24">
                  <rect width="20" height="14" x="2" y="7" rx="2" ry="2" />
                  <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
                </svg>
                <div class="empty-text-wrap">
                  <strong>Sin vinculación laboral activa</strong>
                  <p>El aspirante no registra empresa ni relación laboral en su hoja de inscripción.</p>
                </div>
              </div>
            </div>

            <!-- TARJETA: PERFIL ACADÉMICO E INSTITUCIONAL -->
            <div class="detail-section-card">
              <div class="section-card-header">
                <div class="section-icon-box">
                  <svg class="icon-svg" viewBox="0 0 24 24">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                    <path d="M6 12v5c3 3 9 3 12 0v-5" />
                  </svg>
                </div>
                <h4 class="section-card-title">3. Perfil Académico & Convocatoria</h4>
              </div>

              <div class="section-fields-list">
                <div class="detail-item">
                  <span class="detail-label">Tipo de Aspirante:</span>
                  <strong class="detail-value">
                    {{ asp.tipo_aspirante }}
                  </strong>
                </div>

                <div v-if="asp.informacion_univalle" class="detail-item">
                  <span class="detail-label">Programa Univalle:</span>
                  <span class="detail-value">
                    {{ asp.informacion_univalle.carrera || 'Tecnología en Sistemas de Información' }}
                  </span>
                </div>

                <div v-if="asp.informacion_escolar" class="detail-item">
                  <span class="detail-label">Colegio de Procedencia:</span>
                  <span class="detail-value">
                    {{ asp.informacion_escolar.colegio }} (Grado: {{ asp.informacion_escolar.grado }})
                  </span>
                </div>

                <div class="detail-item">
                  <span class="detail-label">Fecha de Inscripción al Curso:</span>
                  <strong class="detail-value text-primary">
                    {{ formatFecha(asp.fecha_inscripcion) }}
                  </strong>
                </div>

                <div class="detail-item">
                  <span class="detail-label">Estado de la Postulación:</span>
                  <span class="chip-estado-inscripcion">
                    {{ asp.estado_inscripcion || 'Pendiente' }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- FOOTER DEL MODAL -->
      <div class="modal-footer">
        <div class="footer-hint">
          <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="16" x2="12" y2="12" />
            <line x1="12" y1="8" x2="12.01" y2="8" />
          </svg>
          <span>Información de aspirante protegida bajo la Ley 1581 de Protección de Datos Personales.</span>
        </div>

        <button
          type="button"
          class="btn-cerrar-modal"
          @click="cerrar"
        >
          Cerrar Expediente
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background: rgba(15, 23, 42, 0.48);
  z-index: 10000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
}

.modal-dialog {
  background: #FFFFFF;
  width: 100%;
  max-width: 960px;
  max-height: 92vh;
  border-radius: 16px;
  display: flex;
  flex-direction: column;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
  border: 1px solid #E2E8F0;
  animation: modalEnter 0.22s ease-out;
  overflow: hidden;
}

@keyframes modalEnter {
  from {
    opacity: 0;
    transform: translateY(14px) scale(0.98);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

/* HEADER */
.modal-header {
  padding: 22px 28px;
  border-bottom: 1px solid #E2E8F0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #FFFFFF;
}

.aspirante-header-info {
  display: flex;
  align-items: center;
  gap: 16px;
  flex: 1;
}

.aspirante-avatar {
  width: 52px;
  height: 52px;
  border-radius: 12px;
  background: #FFF1F2;
  border: 1.5px solid #FECDD3;
  color: #C20E1A;
  font-size: 20px;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.aspirante-title-group {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.badges-row {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.chip-perfil {
  padding: 2px 9px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 700;
}

.perfil-estudiante {
  background: #EFF6FF;
  color: #1E40AF;
  border: 1px solid #BFDBFE;
}

.perfil-egresado {
  background: #F0FDF4;
  color: #166534;
  border: 1px solid #BBF7D0;
}

.perfil-externo {
  background: #FEF3C7;
  color: #92400E;
  border: 1px solid #FDE68A;
}

.chip-ciudad {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 2px 8px;
  background: #F1F5F9;
  border: 1px solid #CBD5E1;
  color: #334155;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
}

.chip-estado-inscripcion {
  padding: 2px 8px;
  background: #ECFDF5;
  border: 1px solid #A7F3D0;
  color: #065F46;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 700;
  text-transform: capitalize;
}

.modal-title {
  font-size: 19px;
  font-weight: 800;
  color: #0F172A;
  margin: 0;
  letter-spacing: -0.3px;
}

.modal-subtitle {
  font-size: 12.5px;
  color: #64748B;
  margin: 0;
}

.modal-close-btn {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  border: 1px solid #CBD5E1;
  background: #FFFFFF;
  color: #64748B;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.15s ease;
}

.modal-close-btn:hover {
  border-color: #C20E1A;
  color: #C20E1A;
  background: #FFF1F2;
}

/* BODY */
.modal-body {
  padding: 24px 28px;
  overflow-y: auto;
  flex: 1;
  background: #F8FAFC;
}

.details-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

.right-stack {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.detail-section-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 12px;
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
}

.section-card-header {
  display: flex;
  align-items: center;
  gap: 10px;
  padding-bottom: 12px;
  border-bottom: 1px solid #F1F5F9;
}

.section-icon-box {
  width: 34px;
  height: 34px;
  border-radius: 8px;
  background: #FFF1F2;
  color: #C20E1A;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.section-card-title {
  font-size: 13.5px;
  font-weight: 800;
  color: #0F172A;
  margin: 0;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.section-fields-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.detail-item {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  font-size: 13px;
}

.detail-label {
  color: #64748B;
  font-weight: 600;
  flex-shrink: 0;
}

.detail-value {
  color: #0F172A;
  font-weight: 500;
  text-align: right;
}

.text-break {
  word-break: break-all;
}

.text-primary {
  color: #C20E1A !important;
  font-weight: 700 !important;
}

.edad-badge {
  font-size: 11.5px;
  color: #64748B;
  font-weight: 600;
  margin-left: 4px;
}

/* Acudiente */
.acudiente-box {
  margin-top: 8px;
  background: #FFF8F8;
  border: 1px dashed #FECDD3;
  border-radius: 8px;
  padding: 10px 14px;
}

.acudiente-title {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  color: #C20E1A;
  margin-bottom: 4px;
}

.acudiente-data {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 12px;
  color: #334155;
}

/* Laboral */
.laboral-status-banner {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 9px 12px;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
  margin-top: 4px;
}

.laboral-ok {
  background: #F0FDF4;
  border: 1px solid #BBF7D0;
  color: #166534;
}

.laboral-empty-card {
  display: flex;
  align-items: center;
  gap: 14px;
  background: #F8FAFC;
  border: 1px dashed #CBD5E1;
  border-radius: 8px;
  padding: 16px;
}

.empty-text-wrap {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.empty-text-wrap strong {
  font-size: 12.5px;
  color: #475569;
}

.empty-text-wrap p {
  font-size: 11.5px;
  color: #94A3B8;
  margin: 0;
  line-height: 1.35;
}

/* FOOTER */
.modal-footer {
  padding: 16px 28px;
  border-top: 1px solid #E2E8F0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #FFFFFF;
}

.footer-hint {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 11.5px;
  color: #64748B;
}

.btn-cerrar-modal {
  height: 38px;
  padding: 0 20px;
  background: #C20E1A;
  border: none;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 700;
  color: #FFFFFF;
  cursor: pointer;
  transition: all 0.18s ease;
}

.btn-cerrar-modal:hover {
  background: #9B0B15;
}

.icon-svg {
  width: 18px;
  height: 18px;
  stroke: currentColor;
  stroke-width: 2;
  stroke-linecap: round;
  stroke-linejoin: round;
  fill: none;
  display: inline-block;
  vertical-align: middle;
  flex-shrink: 0;
}

.icon-md {
  width: 28px;
  height: 28px;
}

.icon-sm {
  width: 15px;
  height: 15px;
}

.icon-xs {
  width: 12px;
  height: 12px;
}

.text-muted {
  color: #94A3B8;
}

@media (max-width: 800px) {
  .details-grid {
    grid-template-columns: 1fr;
  }
}
</style>
