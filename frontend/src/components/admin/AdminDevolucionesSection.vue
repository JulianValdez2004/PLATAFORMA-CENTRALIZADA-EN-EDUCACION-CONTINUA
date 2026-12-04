<template>
  <div class="admin-devoluciones-container">
    <div class="section-top-header">
      <div class="title-block">
        <h2 class="section-title">Devolución de Dinero</h2>
        <p class="section-subtitle">
          Gestión de reembolsos correspondientes a inscripciones rechazadas con saldo a favor del aspirante (Seccional Palmira).
        </p>
      </div>
    </div>

    <!-- 1. TARJETAS KPI CLICKEABLES (NÚMEROS NEGROS + ICONOS CARACTERÍSTICOS) -->
    <div class="metricas-grid">
      <div
        class="metric-card metric-clickable"
        :class="{ 'metric-active': filtroEstado === 'todos' }"
        @click="seleccionarFiltroCard('todos')"
        title="Mostrar todas las devoluciones"
      >
        <div class="metric-icon-box icon-slate">
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
            <path d="M3 3v5h5" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Total Devoluciones</span>
          <strong class="metric-val">{{ metricas.total }}</strong>
          <span class="metric-sub">Casos con saldo a reembolsar</span>
        </div>
      </div>

      <div
        class="metric-card metric-clickable"
        :class="{ 'metric-active': filtroEstado === 'pendiente' }"
        @click="seleccionarFiltroCard('pendiente')"
        title="Filtrar devoluciones pendientes"
      >
        <div class="metric-icon-box icon-amber">
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10" />
            <polyline points="12 6 12 12 16 14" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Pendientes por Devolver</span>
          <strong class="metric-val">{{ metricas.pendientes }}</strong>
          <span class="metric-sub">{{ formatoMoneda(metricas.monto_pendiente) }} por gestionar</span>
        </div>
      </div>

      <div
        class="metric-card metric-clickable"
        :class="{ 'metric-active': filtroEstado === 'completada' }"
        @click="seleccionarFiltroCard('completada')"
        title="Filtrar devoluciones completadas"
      >
        <div class="metric-icon-box icon-emerald">
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
            <polyline points="22 4 12 14.01 9 11.01" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Devoluciones Completadas</span>
          <strong class="metric-val">{{ metricas.completadas }}</strong>
          <span class="metric-sub">{{ formatoMoneda(metricas.monto_completado) }} reembolsados</span>
        </div>
      </div>

      <div class="metric-card">
        <div class="metric-icon-box icon-red">
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="1" x2="12" y2="23" />
            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Saldo Pendiente Total</span>
          <strong class="metric-val">{{ formatoMoneda(metricas.monto_pendiente) }}</strong>
          <span class="metric-sub">Monto acumulado por devolver</span>
        </div>
      </div>
    </div>

    <!-- 2. BARRA DE BÚSQUEDA Y FILTROS -->
    <div class="filters-panel">
      <div class="search-box">
        <svg class="search-icon icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="11" cy="11" r="8" />
          <line x1="21" y1="21" x2="16.65" y2="16.65" />
        </svg>
        <input
          v-model="busqueda"
          type="text"
          class="search-input"
          placeholder="Buscar por aspirante, documento, correo o programa académico..."
        />
        <button v-if="busqueda" type="button" class="clear-search-btn" @click="busqueda = ''" title="Limpiar búsqueda">
          <svg class="icon-svg icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
          </svg>
        </button>
      </div>

      <div class="filter-controls">
        <select v-model="filtroEstado" class="filter-select">
          <option value="todos">Todos los estados</option>
          <option value="pendiente">Pendientes por Devolver</option>
          <option value="completada">Devoluciones Completadas</option>
        </select>

        <button
          v-if="busqueda || filtroEstado !== 'todos'"
          type="button"
          class="btn-clear-filters"
          @click="limpiarFiltros"
        >
          Limpiar filtros
        </button>
      </div>
    </div>

    <!-- 3. TABLA DE DEVOLUCIONES -->
    <div class="table-card">
      <div v-if="cargando" class="estado-box">
        <div class="spinner-border"></div>
        <p>Cargando solicitudes de devolución...</p>
      </div>

      <div v-else-if="errorCarga" class="estado-box error-box">
        <p>{{ errorCarga }}</p>
        <button type="button" class="btn-retry" @click="cargarDevoluciones(false)">Reintentar</button>
      </div>

      <div v-else-if="devolucionesFiltradas.length === 0" class="empty-state-box">
        <div class="empty-state-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <circle cx="11" cy="11" r="8" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
        </div>
        <h3 class="empty-state-title">No se encontraron devoluciones</h3>
        <p class="empty-state-desc">
          Solo aparecen aquí las inscripciones rechazadas con un monto de devolución mayor a $ 0.
        </p>
        <button
          v-if="busqueda || filtroEstado !== 'todos'"
          type="button"
          class="btn-clear-filters"
          @click="limpiarFiltros"
        >
          Limpiar filtros aplicados
        </button>
      </div>

      <div v-else class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Radicado</th>
              <th>Aspirante y Contacto</th>
              <th>Programa Académico</th>
              <th>Motivo / Observación</th>
              <th>Monto a Devolver</th>
              <th>Estado Devolución</th>
              <th class="text-right">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in devolucionesPaginadas" :key="item.inscripcion_id">
              <td>
                <span class="radicado-badge">#INS-{{ item.inscripcion_id }}</span>
                <span class="fecha-sub">{{ formatFecha(item.fecha_inscripcion) }}</span>
              </td>
              <td>
                <div class="asp-cell">
                  <strong class="asp-name">{{ nombreCompleto(item.aspirante) }}</strong>
                  <span class="asp-doc">
                    {{ item.aspirante?.tipo_documento?.codigo || item.aspirante?.tipo_documento?.nombre || 'CC' }} {{ item.aspirante?.numero_documento || '—' }}
                  </span>
                  <div class="asp-contact">
                    <span>{{ item.aspirante?.usuario?.correo || 'Sin correo' }}</span>
                    <span v-if="item.aspirante?.telefono_principal || item.aspirante?.telefono"> · Tel: {{ item.aspirante.telefono_principal || item.aspirante.telefono }}</span>
                  </div>
                </div>
              </td>
              <td>
                <strong class="prog-name">{{ item.oferta_academica?.nombre || 'Programa académico' }}</strong>
                <span v-if="item.oferta_academica?.periodo_academico" class="prog-periodo">
                  Periodo {{ item.oferta_academica.periodo_academico.anio }}-{{ item.oferta_academica.periodo_academico.periodo }}
                </span>
              </td>
              <td>
                <span style="font-size: 0.85rem; color: #334155;">
                  {{ item.devolucion_observacion || item.observacion_revision || item.observacion || 'Sin observación registrada' }}
                </span>
              </td>
              <td>
                <strong class="monto-val">{{ formatoMoneda(item.monto_devolucion) }}</strong>
              </td>
              <td>
                <span
                  class="status-badge"
                  :class="item.estado_devolucion === 'completada' ? 'badge-completada' : 'badge-pendiente'"
                >
                  {{ item.estado_devolucion === 'completada' ? 'Completada' : 'Pendiente' }}
                </span>
                <span v-if="item.estado_devolucion === 'completada' && item.devolucion_completada_en" class="fecha-sub">
                  {{ formatFecha(item.devolucion_completada_en) }}
                </span>
              </td>
              <td class="text-right">
                <button
                  v-if="item.estado_devolucion !== 'completada'"
                  type="button"
                  class="btn-completar-devolucion"
                  @click="abrirModalConfirmacion(item)"
                >
                  Marcar Completada
                </button>
                <button
                  v-else
                  type="button"
                  class="btn-ver-comprobante"
                  @click="abrirModalConfirmacion(item)"
                >
                  Ver Detalle
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <PaginacionInstitucional
        v-if="devolucionesFiltradas.length > 0"
        v-model:paginaActual="paginaActual"
        v-model:porPagina="porPagina"
        :totalElementos="devolucionesFiltradas.length"
        etiqueta="devoluciones"
      />
    </div>

    <!-- MODAL DE CONFIRMACIÓN DE DEVOLUCIÓN COMPLETADA -->
    <div v-if="modalConfirm.visible" class="modal-backdrop" @dblclick.self="cerrarModalConfirmacion">
      <div class="modal-dialog" role="dialog" aria-modal="true">
        <header class="modal-header">
          <div>
            <span class="radicado-badge">#INS-{{ modalConfirm.item?.inscripcion_id }}</span>
            <h3 class="modal-title">
              {{ modalConfirm.soloLectura ? 'Detalle de Devolución Completada' : 'Confirmar Devolución de Dinero' }}
            </h3>
          </div>
          <button type="button" class="btn-close-modal" @click="cerrarModalConfirmacion" :disabled="modalConfirm.procesando">
            &times;
          </button>
        </header>

        <div class="modal-body" v-if="modalConfirm.item">
          <div v-if="!modalConfirm.soloLectura" class="confirm-warning-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" />
              <line x1="12" y1="8" x2="12" y2="12" />
              <line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
            <p>
              ¿Confirmas que ya te comunicaste con el aspirante y realizaste la devolución del dinero? Esta acción marcará el reembolso como <strong>Completado</strong> y notificará al aspirante.
            </p>
          </div>

          <div class="resumen-devolucion-card">
            <div class="resumen-row">
              <span class="resumen-label">Aspirante:</span>
              <strong class="resumen-val">{{ nombreCompleto(modalConfirm.item.aspirante) }}</strong>
            </div>
            <div class="resumen-row">
              <span class="resumen-label">Documento:</span>
              <span class="resumen-val">
                {{ modalConfirm.item.aspirante?.tipo_documento?.codigo || modalConfirm.item.aspirante?.tipo_documento?.nombre || 'CC' }} {{ modalConfirm.item.aspirante?.numero_documento || '—' }}
              </span>
            </div>
            <div class="resumen-row">
              <span class="resumen-label">Contacto:</span>
              <span class="resumen-val">
                {{ modalConfirm.item.aspirante?.usuario?.correo || 'Sin correo' }}
                <template v-if="modalConfirm.item.aspirante?.telefono_principal || modalConfirm.item.aspirante?.telefono">
                  · {{ modalConfirm.item.aspirante.telefono_principal || modalConfirm.item.aspirante.telefono }}
                </template>
              </span>
            </div>
            <div class="resumen-row">
              <span class="resumen-label">Programa:</span>
              <span class="resumen-val">{{ modalConfirm.item.oferta_academica?.nombre }}</span>
            </div>
            <div class="resumen-row resumen-monto">
              <span class="resumen-label">Valor a devolver:</span>
              <strong class="monto-destacado">{{ formatoMoneda(modalConfirm.item.monto_devolucion) }}</strong>
            </div>
          </div>

          <div class="form-group" v-if="!modalConfirm.soloLectura">
            <label class="field-label">Observación / Soporte de transferencia (opcional)</label>
            <textarea
              v-model="modalConfirm.observacion"
              rows="3"
              class="field-textarea"
              placeholder="Ej: Transferencia bancaria realizada el día... / Comprobante #..."
            ></textarea>
          </div>

          <div v-else class="detalle-completada-box">
            <p><strong>Estado:</strong> Devolución Completada</p>
            <p v-if="modalConfirm.item.devolucion_completada_en">
              <strong>Fecha de cierre:</strong> {{ formatFecha(modalConfirm.item.devolucion_completada_en) }}
            </p>
            <p v-if="modalConfirm.item.devolucion_observacion">
              <strong>Observación registrada:</strong> {{ modalConfirm.item.devolucion_observacion }}
            </p>
          </div>

          <div v-if="modalConfirm.error" class="alert-error">
            {{ modalConfirm.error }}
          </div>
        </div>

        <footer class="modal-footer">
          <button
            type="button"
            class="btn-secondary"
            @click="cerrarModalConfirmacion"
            :disabled="modalConfirm.procesando"
          >
            {{ modalConfirm.soloLectura ? 'Cerrar' : 'Cancelar' }}
          </button>
          <button
            v-if="!modalConfirm.soloLectura"
            type="button"
            class="btn-confirmar-rojo"
            @click="confirmarCompletarDevolucion"
            :disabled="modalConfirm.procesando"
          >
            {{ modalConfirm.procesando ? 'Guardando...' : 'Confirmar Devolución Completada' }}
          </button>
        </footer>
      </div>
    </div>

    <!-- TOAST -->
    <div v-if="toast.visible" class="toast-banner" :class="toast.tipo">
      {{ toast.mensaje }}
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue'
import apiClient from '../../services/api'
import { suscribirTiempoReal, notificarCambio } from '../../services/realtime'
import PaginacionInstitucional from '../common/PaginacionInstitucional.vue'

const devoluciones = ref([])
const metricas = ref({
  total: 0,
  pendientes: 0,
  completadas: 0,
  monto_pendiente: 0,
  monto_completado: 0,
})
const cargando = ref(false)
const errorCarga = ref('')
const busqueda = ref('')
const filtroEstado = ref('todos')

const paginaActual = ref(1)
const porPagina = ref(10)

const toast = reactive({
  visible: false,
  mensaje: '',
  tipo: 'success',
})
let toastTimer = null

function mostrarToast(mensaje, tipo = 'success') {
  toast.mensaje = mensaje
  toast.tipo = tipo
  toast.visible = true
  if (toastTimer) clearTimeout(toastTimer)
  toastTimer = setTimeout(() => {
    toast.visible = false
  }, 4000)
}

const modalConfirm = reactive({
  visible: false,
  item: null,
  soloLectura: false,
  observacion: '',
  procesando: false,
  error: '',
})

async function cargarDevoluciones(silencioso = false) {
  if (!silencioso) {
    cargando.value = true
    errorCarga.value = ''
  }
  try {
    const res = await apiClient.get('/admin/devoluciones')
    devoluciones.value = res.data?.data || []
    if (res.data?.metricas) {
      metricas.value = res.data.metricas
    }
  } catch (err) {
    console.error('Error cargando devoluciones:', err)
    if (!silencioso) {
      errorCarga.value = err.response?.data?.error || 'No fue posible cargar las devoluciones de dinero.'
    }
  } finally {
    if (!silencioso) cargando.value = false
  }
}

const devolucionesFiltradas = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  return devoluciones.value.filter((item) => {
    if (filtroEstado.value !== 'todos' && item.estado_devolucion !== filtroEstado.value) {
      return false
    }
    if (!q) return true
    const nombre = nombreCompleto(item.aspirante).toLowerCase()
    const doc = String(item.aspirante?.numero_documento || '').toLowerCase()
    const correo = String(item.aspirante?.usuario?.correo || '').toLowerCase()
    const prog = String(item.oferta_academica?.nombre || '').toLowerCase()
    return nombre.includes(q) || doc.includes(q) || correo.includes(q) || prog.includes(q)
  })
})

watch([busqueda, filtroEstado], () => {
  paginaActual.value = 1
})

const devolucionesPaginadas = computed(() => {
  const inicio = (paginaActual.value - 1) * porPagina.value
  return devolucionesFiltradas.value.slice(inicio, inicio + porPagina.value)
})

function seleccionarFiltroCard(estado) {
  if (estado !== 'todos' && filtroEstado.value === estado) {
    filtroEstado.value = 'todos'
    return
  }
  filtroEstado.value = estado
}

function limpiarFiltros() {
  busqueda.value = ''
  filtroEstado.value = 'todos'
}

function nombreCompleto(asp) {
  if (!asp) return 'Aspirante'
  return `${asp.nombres || ''} ${asp.apellidos || ''}`.trim() || 'Aspirante'
}

function formatoMoneda(val) {
  return '$ ' + Number(val || 0).toLocaleString('es-CO', { maximumFractionDigits: 0 })
}

function formatFecha(fecha) {
  if (!fecha) return '—'
  const d = new Date(fecha)
  if (isNaN(d.getTime())) return '—'
  return d.toLocaleDateString('es-CO', { year: 'numeric', month: 'short', day: 'numeric' })
}

function abrirModalConfirmacion(item) {
  modalConfirm.item = item
  modalConfirm.soloLectura = item.estado_devolucion === 'completada'
  modalConfirm.observacion = item.devolucion_observacion || ''
  modalConfirm.error = ''
  modalConfirm.procesando = false
  modalConfirm.visible = true
}

function cerrarModalConfirmacion() {
  if (modalConfirm.procesando) return
  modalConfirm.visible = false
}

async function confirmarCompletarDevolucion() {
  if (!modalConfirm.item) return
  modalConfirm.procesando = true
  modalConfirm.error = ''
  try {
    const id = modalConfirm.item.inscripcion_id
    await apiClient.post(`/admin/devoluciones/${id}/completar`, {
      observacion: modalConfirm.observacion,
    })
    modalConfirm.visible = false
    mostrarToast(`Devolución #INS-${id} marcada como completada.`)
    await cargarDevoluciones(true)
    notificarCambio('devolucion_completada')
  } catch (err) {
    modalConfirm.error = err.response?.data?.error || 'Error al confirmar la devolución.'
  } finally {
    modalConfirm.procesando = false
  }
}

let desuscribir = null
onMounted(() => {
  cargarDevoluciones(false)
  desuscribir = suscribirTiempoReal(() => {
    cargarDevoluciones(true)
  })
})

onUnmounted(() => {
  if (desuscribir) desuscribir()
})
</script>

<style scoped>
.admin-devoluciones-container {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.section-top-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
}

.section-title {
  font-size: 22px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.4px;
  line-height: 1.2;
  margin: 0;
}

.section-subtitle {
  font-size: 13.5px;
  color: #64748b;
  margin: 4px 0 0;
}

.metricas-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 16px;
}

.metric-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.1rem 1.25rem;
  display: flex;
  align-items: center;
  gap: 1rem;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.metric-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
}

.metric-clickable {
  cursor: pointer;
}

.metric-active {
  border-color: #c20e1a;
  box-shadow: 0 0 0 2px rgba(194, 14, 26, 0.14);
  background: #fffafa;
}

.metric-icon-box {
  width: 46px;
  height: 46px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.icon-svg {
  width: 22px;
  height: 22px;
}

.icon-xs {
  width: 14px;
  height: 14px;
}

.icon-slate {
  background: #f1f5f9;
  color: #0b1c30;
}

.icon-amber {
  background: #fef3c7;
  color: #b45309;
}

.icon-emerald {
  background: #dcfce7;
  color: #15803d;
}

.icon-red {
  background: #fee2e2;
  color: #c20e1a;
}

.metric-body {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.metric-label {
  font-size: 0.78rem;
  font-weight: 600;
  color: #64748B;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.metric-val {
  font-size: 1.6rem;
  font-weight: 800;
  color: #0F172A;
  line-height: 1.2;
}

.metric-sub {
  font-size: 0.72rem;
  color: #94A3B8;
}

.filters-panel {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 14px 16px;
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
}

.search-box {
  position: relative;
  flex: 1;
  min-width: 260px;
  display: flex;
  align-items: center;
}

.search-icon {
  position: absolute;
  left: 12px;
  width: 17px;
  height: 17px;
  color: #94a3b8;
}

.search-input {
  width: 100%;
  padding: 9px 34px 9px 38px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 13px;
  color: #0f172a;
}

.clear-search-btn {
  position: absolute;
  right: 10px;
  background: none;
  border: none;
  cursor: pointer;
  color: #64748b;
}

.filter-controls {
  display: flex;
  gap: 10px;
  align-items: center;
}

.filter-select {
  padding: 9px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 13px;
  color: #1e293b;
  background: #ffffff;
}

.btn-clear-filters {
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  color: #334155;
  padding: 8px 14px;
  border-radius: 8px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
}

.table-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  overflow: hidden;
}

.table-responsive {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
}

.data-table th {
  text-align: left;
  font-size: 11.5px;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  padding: 13px 16px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
}

.data-table td {
  padding: 14px 16px;
  border-bottom: 1px solid #f1f5f9;
  vertical-align: middle;
  font-size: 13px;
  color: #1e293b;
}

.text-right {
  text-align: right;
}

.radicado-badge {
  display: inline-block;
  background: #f1f5f9;
  color: #0b1c30;
  font-weight: 700;
  font-size: 11.5px;
  padding: 3px 8px;
  border-radius: 6px;
}

.fecha-sub {
  display: block;
  font-size: 11px;
  color: #64748b;
  margin-top: 3px;
}

.asp-cell {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.asp-name {
  color: #0b1c30;
  font-weight: 700;
}

.asp-doc {
  font-size: 12px;
  color: #475569;
}

.asp-contact {
  font-size: 11.5px;
  color: #64748b;
}

.prog-name {
  display: block;
  color: #0f172a;
}

.prog-periodo {
  font-size: 11.5px;
  color: #64748b;
}

.monto-val {
  color: #c20e1a;
  font-size: 14px;
  font-weight: 800;
}

.status-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 700;
}

.badge-pendiente {
  background: #fef3c7;
  color: #b45309;
}

.badge-completada {
  background: #dcfce7;
  color: #166534;
}

.btn-completar-devolucion {
  background: #c20e1a;
  color: #ffffff;
  border: none;
  padding: 7px 14px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.15s, box-shadow 0.15s;
}

.btn-completar-devolucion:hover {
  background: #9b1d1c;
  box-shadow: 0 3px 8px rgba(194, 14, 26, 0.25);
}

.btn-ver-comprobante {
  background: #f1f5f9;
  color: #0b1c30;
  border: 1px solid #cbd5e1;
  padding: 6px 12px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.empty-state-box {
  padding: 48px 24px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.empty-state-icon {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  background: #f1f5f9;
  color: #64748b;
  display: flex;
  align-items: center;
  justify-content: center;
}

.empty-state-icon svg {
  width: 24px;
  height: 24px;
}

.empty-state-title {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
  color: #0b1c30;
}

.empty-state-desc {
  margin: 0;
  font-size: 13px;
  color: #64748b;
  max-width: 420px;
}

.estado-box {
  padding: 40px 20px;
  text-align: center;
  color: #64748b;
}

.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1200;
  padding: 16px;
}

.modal-dialog {
  background: #ffffff;
  border-radius: 14px;
  width: 100%;
  max-width: 540px;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
  overflow: hidden;
}

.modal-header {
  padding: 18px 22px;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.modal-title {
  margin: 4px 0 0;
  font-size: 17px;
  font-weight: 800;
  color: #0b1c30;
}

.btn-close-modal {
  background: none;
  border: none;
  font-size: 24px;
  color: #64748b;
  cursor: pointer;
  width: 32px;
  height: 32px;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.btn-close-modal:hover {
  background: #f1f5f9;
  color: #0b1c30;
}

.modal-body {
  padding: 20px 22px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.confirm-warning-box {
  display: flex;
  gap: 10px;
  align-items: flex-start;
  background: #fffbeb;
  border: 1px solid #fde68a;
  color: #92400e;
  padding: 12px 14px;
  border-radius: 8px;
  font-size: 12.5px;
  line-height: 1.45;
}

.confirm-warning-box svg {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
  margin-top: 2px;
}

.confirm-warning-box p {
  margin: 0;
}

.resumen-devolucion-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.resumen-row {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  font-size: 13px;
}

.resumen-label {
  color: #64748b;
}

.resumen-val {
  color: #0f172a;
  text-align: right;
}

.resumen-monto {
  padding-top: 8px;
  border-top: 1px dashed #cbd5e1;
}

.monto-destacado {
  color: #c20e1a;
  font-size: 16px;
}

.field-label {
  display: block;
  font-size: 12.5px;
  font-weight: 700;
  color: #334155;
  margin-bottom: 6px;
}

.field-textarea {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 13px;
  resize: vertical;
  box-sizing: border-box;
}

.detalle-completada-box {
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  color: #166534;
  padding: 12px 14px;
  border-radius: 8px;
  font-size: 13px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.detalle-completada-box p {
  margin: 0;
}

.alert-error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #b91c1c;
  padding: 10px 12px;
  border-radius: 8px;
  font-size: 12.5px;
}

.modal-footer {
  padding: 14px 22px;
  border-top: 1px solid #e2e8f0;
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

.btn-secondary {
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  color: #334155;
  padding: 8px 16px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.btn-confirmar-rojo {
  background: #c20e1a;
  border: none;
  color: #ffffff;
  padding: 8px 18px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}

.btn-confirmar-rojo:hover {
  background: #9b1d1c;
}

.toast-banner {
  position: fixed;
  bottom: 24px;
  right: 24px;
  background: #0b1c30;
  color: #ffffff;
  padding: 12px 18px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 600;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
  z-index: 1500;
}
</style>
