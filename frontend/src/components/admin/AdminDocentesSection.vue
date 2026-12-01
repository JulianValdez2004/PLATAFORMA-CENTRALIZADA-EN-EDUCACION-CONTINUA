<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue'
import apiClient from '../../services/api'
import { suscribirTiempoReal, notificarCambio } from '../../services/realtime'
import PaginacionInstitucional from '../common/PaginacionInstitucional.vue'

// --- ESTADOS REACTIVOS ---
const docentes = ref([])
const metricas = ref({
  total: 0,
  activos: 0,
  inhabilitados: 0,
  promedio_hora: 0,
  con_ofertas: 0,
})

const cargando = ref(false)
const errorCarga = ref('')

// Pestaña activa: 'directorio' | 'pagos'
const tabActiva = ref('directorio')

// Estado para pestaña de Pagos por Periodo
const pagosDocentes = ref([])
const periodosPago = ref([])
const filtroPeriodoPago = ref('')
const busquedaPago = ref('')
const cargandoPagos = ref(false)
const totalGeneralPagado = ref(0)
const docentePagoExpandidoId = ref(null)

async function cargarPagosDocentes(silencioso = false) {
  if (!silencioso) cargandoPagos.value = true
  try {
    const params = {}
    if (filtroPeriodoPago.value) params.periodo_academico_id = filtroPeriodoPago.value
    if (busquedaPago.value.trim()) params.q = busquedaPago.value.trim()

    const res = await apiClient.get('/admin/docentes/pagos-por-periodo', { params })
    if (res.data) {
      periodosPago.value = res.data.periodos || []
      if (!filtroPeriodoPago.value && res.data.periodo_seleccionado) {
        filtroPeriodoPago.value = String(res.data.periodo_seleccionado)
      }
      pagosDocentes.value = res.data.data || []
      totalGeneralPagado.value = Number(res.data.total_general_pagado || 0)
    }
  } catch (err) {
    console.error('Error cargando pagos a docentes por periodo:', err)
  } finally {
    cargandoPagos.value = false
  }
}

function toggleDetallePagoDocente(docenteId) {
  docentePagoExpandidoId.value = docentePagoExpandidoId.value === docenteId ? null : docenteId
}

watch(tabActiva, (nueva) => {
  if (nueva === 'pagos' && periodosPago.value.length === 0) {
    cargarPagosDocentes()
  }
})

watch(filtroPeriodoPago, () => {
  if (tabActiva.value === 'pagos') {
    docentePagoExpandidoId.value = null
    cargarPagosDocentes()
  }
})

let pagoDebounceTimer = null
watch(busquedaPago, () => {
  if (tabActiva.value !== 'pagos') return
  clearTimeout(pagoDebounceTimer)
  pagoDebounceTimer = setTimeout(() => {
    cargarPagosDocentes()
  }, 300)
})

// Filtros
const busqueda = ref('')
const filtroEstado = ref('todos')

// Toast de notificación
const toast = reactive({
  visible: false,
  mensaje: '',
  tipo: 'success',
})
let toastTimeout = null

function mostrarNotificacion(mensaje, tipo = 'success') {
  toast.mensaje = mensaje
  toast.tipo = tipo
  toast.visible = true
  if (toastTimeout) clearTimeout(toastTimeout)
  toastTimeout = setTimeout(() => {
    toast.visible = false
  }, 4000)
}

// Modal Crear / Editar Docente
const modalDocente = reactive({
  visible: false,
  esEdicion: false,
  docenteId: null,
  procesando: false,
  error: '',
  form: {
    numero_documento: '',
    nombres_apellidos: '',
    correo: '',
    telefono: '',
    valor_hora_base: 60000,
    area_especialidad: '',
    estado: 'activo',
  },
})

function abrirModalCrear() {
  modalDocente.esEdicion = false
  modalDocente.docenteId = null
  modalDocente.error = ''
  modalDocente.form = {
    numero_documento: '',
    nombres_apellidos: '',
    correo: '',
    telefono: '',
    valor_hora_base: '',
    area_especialidad: '',
    estado: '',
  }
  modalDocente.visible = true
}

function abrirModalEditar(doc) {
  modalDocente.esEdicion = true
  modalDocente.docenteId = doc.docente_id
  modalDocente.error = ''
  modalDocente.form = {
    numero_documento: doc.numero_documento || '',
    nombres_apellidos: doc.nombres_apellidos || '',
    correo: doc.correo || '',
    telefono: doc.telefono || '',
    valor_hora_base: Number(doc.valor_hora_base) || 0,
    area_especialidad: doc.area_especialidad || '',
    estado: doc.estado || 'activo',
  }
  modalDocente.visible = true
}

function cerrarModalDocente() {
  modalDocente.visible = false
}

function onInputSoloDigitos(campo, event) {
  const digits = String(event.target.value || '').replace(/\D/g, '')
  modalDocente.form[campo] = digits
  event.target.value = digits
}

function onInputTarifa(event) {
  const digits = String(event.target.value || '').replace(/\D/g, '')
  modalDocente.form.valor_hora_base = digits ? Number(digits) : 0
}

async function guardarDocente() {
  modalDocente.error = ''
  const docLimpio = String(modalDocente.form.numero_documento || '').trim()
  const nombreLimpio = String(modalDocente.form.nombres_apellidos || '').trim()
  const correoLimpio = String(modalDocente.form.correo || '').trim().toLowerCase()
  const telLimpio = String(modalDocente.form.telefono || '').trim()
  const areaLimpia = String(modalDocente.form.area_especialidad || '').trim()

  if (!docLimpio || !/^\d+$/.test(docLimpio)) {
    modalDocente.error = 'El número de documento es obligatorio y debe contener solo números.'
    return
  }
  if (!nombreLimpio) {
    modalDocente.error = 'Los nombres y apellidos son obligatorios.'
    return
  }
  if (!correoLimpio || !/^[a-zA-Z0-9._%+-]+@correounivalle\.edu\.co$/i.test(correoLimpio)) {
    modalDocente.error = 'El correo institucional es obligatorio y debe terminar en @correounivalle.edu.co.'
    return
  }
  if (!telLimpio || !/^\d+$/.test(telLimpio)) {
    modalDocente.error = 'El teléfono de contacto es obligatorio y debe contener solo números.'
    return
  }
  if (!modalDocente.form.valor_hora_base || Number(modalDocente.form.valor_hora_base) <= 0) {
    modalDocente.error = 'La tarifa horaria base es obligatoria y debe ser un valor numérico mayor a $0.'
    return
  }
  if (!areaLimpia) {
    modalDocente.error = 'El área de especialidad es obligatoria.'
    return
  }
  if (!modalDocente.form.estado) {
    modalDocente.error = 'Debes seleccionar el estado del docente.'
    return
  }

  const correoRepetido = docentes.value.some(
    (d) =>
      String(d.docente_id) !== String(modalDocente.docenteId) &&
      String(d.correo || '').trim().toLowerCase() === correoLimpio
  )
  if (correoRepetido) {
    modalDocente.error = 'Ya existe otro docente registrado con este correo institucional.'
    return
  }

  const telRepetido = docentes.value.some(
    (d) =>
      String(d.docente_id) !== String(modalDocente.docenteId) &&
      String(d.telefono || '').trim() === telLimpio
  )
  if (telRepetido) {
    modalDocente.error = 'Ya existe otro docente registrado con este número de teléfono.'
    return
  }

  modalDocente.procesando = true
  try {
    const payload = {
      ...modalDocente.form,
      numero_documento: docLimpio,
      nombres_apellidos: nombreLimpio,
      correo: correoLimpio,
      telefono: telLimpio,
      area_especialidad: areaLimpia,
      valor_hora_base: Number(modalDocente.form.valor_hora_base),
    }

    if (modalDocente.esEdicion) {
      await apiClient.put(`/admin/docentes/${modalDocente.docenteId}`, payload)
      mostrarNotificacion('Docente actualizado exitosamente.')
    } else {
      await apiClient.post('/admin/docentes', payload)
      mostrarNotificacion('Docente registrado exitosamente en el sistema.')
    }

    modalDocente.visible = false
    await cargarDocentes(false)
    notificarCambio('docente_modificado')
  } catch (err) {
    console.error('Error guardando docente:', err)
    if (err.response?.data?.errors) {
      const firstErr = Object.values(err.response.data.errors)[0]
      modalDocente.error = Array.isArray(firstErr) ? firstErr[0] : firstErr
    } else {
      modalDocente.error = err.response?.data?.message || err.response?.data?.error || 'Error al guardar los datos del docente.'
    }
  } finally {
    modalDocente.procesando = false
  }
}

// Modal Confirmación Inhabilitar / Habilitar
const confirmEstado = reactive({
  visible: false,
  docente: null,
  procesando: false,
})

function solicitarToggleEstado(doc) {
  confirmEstado.docente = doc
  confirmEstado.visible = true
}

async function ejecutarToggleEstado() {
  if (!confirmEstado.docente) return
  confirmEstado.procesando = true
  try {
    const docId = confirmEstado.docente.docente_id
    const res = await apiClient.patch(`/admin/docentes/${docId}/toggle-estado`)
    const nuevoEstado = res.data.nuevo_estado

    confirmEstado.docente.estado = nuevoEstado
    const item = docentes.value.find((d) => d.docente_id === docId)
    if (item) {
      item.estado = nuevoEstado
    }

    if (nuevoEstado === 'inactivo') {
      metricas.value.inhabilitados++
      metricas.value.activos = Math.max(0, metricas.value.activos - 1)
    } else {
      metricas.value.inhabilitados = Math.max(0, metricas.value.inhabilitados - 1)
      metricas.value.activos++
    }

    mostrarNotificacion(res.data.message || 'Estado del docente actualizado con éxito.')
    confirmEstado.visible = false
    notificarCambio('docente_estado_toggle')
  } catch (err) {
    console.error('Error al alternar estado del docente:', err)
    mostrarNotificacion('No se pudo actualizar el estado del docente.', 'error')
  } finally {
    confirmEstado.procesando = false
  }
}

// Cargar Docentes desde Backend
async function cargarDocentes(silencioso = false) {
  if (!silencioso) {
    cargando.value = true
    errorCarga.value = ''
  }

  try {
    const params = {}
    if (busqueda.value.trim()) params.q = busqueda.value.trim()
    if (filtroEstado.value !== 'todos') params.estado = filtroEstado.value

    const res = await apiClient.get('/admin/docentes', { params })

    if (res.data) {
      docentes.value = res.data.data || []
      if (res.data.metricas) {
        metricas.value = res.data.metricas
      }
    }
  } catch (err) {
    console.error('Error cargando docentes:', err)
    if (!silencioso) {
      errorCarga.value = 'No fue posible cargar el directorio de docentes. Intente nuevamente.'
    }
  } finally {
    if (!silencioso) cargando.value = false
  }
}

const hayFiltrosActivos = computed(() => {
  return busqueda.value.trim() !== '' || filtroEstado.value !== 'todos'
})

// Control de paginación institucional de docentes
const paginaActual = ref(1)
const porPagina = ref(10)

watch([busqueda, filtroEstado], () => {
  paginaActual.value = 1
})

const docentesPaginados = computed(() => {
  const inicio = (paginaActual.value - 1) * porPagina.value
  return docentes.value.slice(inicio, inicio + porPagina.value)
})

function filtrarPorCardDocente(estado) {
  if (estado !== 'todos' && filtroEstado.value === estado) {
    filtroEstado.value = 'todos'
  } else {
    filtroEstado.value = estado
  }
  cargarDocentes(false)
}

function limpiarFiltros() {
  busqueda.value = ''
  filtroEstado.value = 'todos'
  cargarDocentes(false)
}

function formatoMoneda(valor) {
  if (valor === undefined || valor === null || isNaN(valor)) return '$ 0'
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    maximumFractionDigits: 0,
  }).format(valor)
}

function iniciales(nombre) {
  if (!nombre) return 'DC'
  const partes = nombre.trim().split(' ').filter(Boolean)
  if (partes.length >= 2) {
    return (partes[0][0] + partes[1][0]).toUpperCase()
  }
  return nombre.slice(0, 2).toUpperCase()
}

// Suscripción a eventos en tiempo real
let desuscribirRealtime = null

onMounted(async () => {
  await cargarDocentes()

  desuscribirRealtime = suscribirTiempoReal((evento) => {
    if (evento === 'manual_sync' || evento === 'server_change') {
      cargarDocentes(true)
    }
  })
})

onUnmounted(() => {
  if (desuscribirRealtime) desuscribirRealtime()
  if (toastTimeout) clearTimeout(toastTimeout)
})
</script>

<template>
  <div class="docentes-section-wrapper">
    <!-- ENCABEZADO DE SECCIÓN -->
    <div class="section-top-header">
      <div class="title-block">
        <h2 class="section-title">Directorio de Docentes</h2>
        <p class="section-subtitle">
          Cuerpo docente institucional, tarifas por hora base, áreas de especialidad y control de habilitación (Seccional Palmira).
        </p>
      </div>

      <button
        v-if="tabActiva === 'directorio'"
        type="button"
        class="btn-primary-action"
        @click="abrirModalCrear"
      >
        <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="12" y1="5" x2="12" y2="19" />
          <line x1="5" y1="12" x2="19" y2="12" />
        </svg>
        <span>Nuevo Docente</span>
      </button>
    </div>

    <!-- PESTAÑAS INTERNAS DEL MÓDULO DOCENTES -->
    <div class="docentes-tabs-bar">
      <button
        type="button"
        class="doc-tab-btn"
        :class="{ active: tabActiva === 'directorio' }"
        @click="tabActiva = 'directorio'"
      >
        <span>Planta de Docentes</span>
      </button>
      <button
        type="button"
        class="doc-tab-btn"
        :class="{ active: tabActiva === 'pagos' }"
        @click="tabActiva = 'pagos'"
      >
        <span>Pagos por Periodo</span>
      </button>
    </div>

    <template v-if="tabActiva === 'directorio'">
    <!-- TARJETAS DE MÉTRICAS GLOBALES (5 KPI CARDS ESTANDARIZADAS) -->
    <div class="metricas-grid">
      <!-- 1. Total Docentes -->
      <div
        class="metric-card card-total metric-clickable"
        :class="{ 'metric-active': filtroEstado === 'todos' }"
        @click="filtrarPorCardDocente('todos')"
        title="Mostrar todos los docentes"
      >
        <div class="metric-icon-box icon-red">
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Total Docentes</span>
          <strong class="metric-val">{{ metricas.total }}</strong>
          <span class="metric-sub">Docentes registrados</span>
        </div>
      </div>

      <!-- 2. Docentes Activos -->
      <div
        class="metric-card card-activos metric-clickable"
        :class="{ 'metric-active': filtroEstado === 'activo' }"
        @click="filtrarPorCardDocente('activo')"
        title="Filtrar docentes activos"
      >
        <div class="metric-icon-box icon-emerald">
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
            <polyline points="22 4 12 14.01 9 11.01" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Docentes Activos</span>
          <strong class="metric-val">{{ metricas.activos }}</strong>
          <span class="metric-sub">Habilitados para dictar cursos</span>
        </div>
      </div>

      <!-- 3. Inhabilitados -->
      <div
        class="metric-card card-inhabilitados metric-clickable"
        :class="{ 'metric-active': filtroEstado === 'inhabilitado' }"
        @click="filtrarPorCardDocente('inhabilitado')"
        title="Filtrar docentes inhabilitados"
      >
        <div class="metric-icon-box icon-rose">
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10" />
            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Inhabilitados</span>
          <strong class="metric-val">{{ metricas.inhabilitados }}</strong>
          <span class="metric-sub">Docentes suspendidos temporalmente</span>
        </div>
      </div>

      <!-- 4. Tarifa Hora Promedio -->
      <div class="metric-card card-tarifa">
        <div class="metric-icon-box icon-amber">
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="1" x2="12" y2="23" />
            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Tarifa Hora Promedio</span>
          <strong class="metric-val">{{ formatoMoneda(metricas.promedio_hora) }}</strong>
          <span class="metric-sub">Honorario base por hora académica</span>
        </div>
      </div>

      <!-- 5. Asignados a Ofertas -->
      <div class="metric-card card-asignados">
        <div class="metric-icon-box icon-indigo">
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
            <path d="M6 12v5c3 3 9 3 12 0v-5" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Con Cursos Activos</span>
          <strong class="metric-val">{{ metricas.con_ofertas }}</strong>
          <span class="metric-sub">Asignados a programas vigentes</span>
        </div>
      </div>
    </div>

    <!-- BARRA DE CONTROL, FILTROS Y BÚSQUEDA ALINEADA -->
    <div class="filters-panel">
      <!-- Input de búsqueda -->
      <div class="search-box">
        <svg class="search-icon icon-svg" viewBox="0 0 24 24">
          <circle cx="11" cy="11" r="8" />
          <line x1="21" y1="21" x2="16.65" y2="16.65" />
        </svg>
        <input
          v-model="busqueda"
          type="text"
          class="search-input"
          placeholder="Buscar por nombre, documento, correo o especialidad..."
          @input="cargarDocentes(false)"
        />
        <button
          v-if="busqueda"
          type="button"
          class="clear-search-btn"
          @click="busqueda = ''; cargarDocentes(false)"
          title="Limpiar búsqueda"
        >
          <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
          </svg>
        </button>
      </div>

      <!-- Filtro de estado al lado de la barra de búsqueda -->
      <div class="filter-controls">
        <select
          v-model="filtroEstado"
          class="filter-select"
          @change="cargarDocentes(false)"
        >
          <option value="todos">Todos los estados</option>
          <option value="activo">Solo Activos</option>
          <option value="inactivo">Solo Inhabilitados</option>
        </select>

        <button
          v-if="hayFiltrosActivos"
          type="button"
          class="btn-reset-filters"
          @click="limpiarFiltros"
          title="Restablecer filtros"
        >
          <svg class="icon-svg icon-xs" viewBox="0 0 24 24">
            <polyline points="1 4 1 10 7 10" />
            <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10" />
          </svg>
          <span>Limpiar filtros</span>
        </button>
      </div>

      <!-- Conteo de resultados en la misma fila -->
      <div class="filters-status-bar">
        <span class="results-count">
          Mostrando <strong>{{ docentes.length }}</strong> docentes
        </span>
      </div>
    </div>

    <!-- TABLA PRINCIPAL DE DOCENTES -->
    <div class="table-container-card">
      <div v-if="cargando" class="loading-state">
        <div class="spinner"></div>
        <p>Cargando docentes de Educación Continua...</p>
      </div>

      <div v-else-if="errorCarga" class="error-state">
        <p>{{ errorCarga }}</p>
        <button type="button" class="btn-retry" @click="cargarDocentes(false)">
          Reintentar
        </button>
      </div>

      <div v-else-if="docentes.length === 0" class="empty-state">
        <div class="empty-icon-wrap">
          <svg class="icon-svg empty-svg" viewBox="0 0 24 24">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
          </svg>
        </div>
        <h4 class="empty-title">No se encontraron docentes</h4>
        <p class="empty-desc">
          No existen registros que coincidan con los criterios de búsqueda aplicados.
        </p>
        <button
          v-if="hayFiltrosActivos"
          type="button"
          class="btn-reset-filters-empty"
          @click="limpiarFiltros"
        >
          Restablecer filtros
        </button>
      </div>

      <div v-else class="table-responsive">
        <table class="docentes-table">
          <thead>
            <tr>
              <th class="th-docente">Docente</th>
              <th class="th-documento">Documento</th>
              <th class="th-contacto">Contacto</th>
              <th class="th-tarifa">Tarifa Hora Base</th>
              <th class="th-ofertas">Ofertas Asignadas</th>
              <th class="th-estado">Estado</th>
              <th class="th-acciones">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="doc in docentesPaginados"
              :key="doc.docente_id"
              :class="{ 'row-inactivo': doc.estado === 'inactivo' }"
            >
              <!-- Docente -->
              <td class="td-docente">
                <div class="docente-identity-cell">
                  <div class="docente-avatar-circle">
                    {{ iniciales(doc.nombres_apellidos) }}
                  </div>
                  <div class="docente-meta">
                    <span class="docente-name">{{ doc.nombres_apellidos }}</span>
                    <span class="docente-specialty">{{ doc.area_especialidad || 'Educación Continua' }}</span>
                  </div>
                </div>
              </td>

              <!-- Documento -->
              <td class="td-documento">
                <span class="doc-badge">{{ doc.numero_documento }}</span>
              </td>

              <!-- Contacto -->
              <td class="td-contacto">
                <div class="contact-info">
                  <span class="contact-email" :title="doc.correo">
                    {{ doc.correo || 'Sin correo registrado' }}
                  </span>
                  <span class="contact-phone">
                    {{ doc.telefono || 'Sin teléfono' }}
                  </span>
                </div>
              </td>

              <!-- Tarifa Hora Base -->
              <td class="td-tarifa">
                <strong class="tarifa-val">{{ formatoMoneda(doc.valor_hora_base) }}</strong>
                <span class="tarifa-unit">/ hora</span>
              </td>

              <!-- Ofertas Asignadas -->
              <td class="td-ofertas">
                <span
                  class="badge-ofertas"
                  :class="{ 'has-ofertas': (doc.ofertas_count || 0) > 0 }"
                >
                  {{ doc.ofertas_count || 0 }} {{ (doc.ofertas_count || 0) === 1 ? 'curso' : 'cursos' }}
                </span>
              </td>

              <!-- Estado -->
              <td class="td-estado">
                <span
                  class="status-pill"
                  :class="doc.estado === 'activo' ? 'status-activo' : 'status-inactivo'"
                >
                  <span class="status-dot"></span>
                  {{ doc.estado === 'activo' ? 'Activo' : 'Inhabilitado' }}
                </span>
              </td>

              <!-- Acciones -->
              <td class="td-acciones">
                <div class="actions-group">
                  <!-- Botón Editar -->
                  <button
                    type="button"
                    class="btn-action btn-edit"
                    title="Editar información del docente"
                    @click="abrirModalEditar(doc)"
                  >
                    <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                    </svg>
                  </button>

                  <!-- Botón Inhabilitar / Habilitar -->
                  <button
                    type="button"
                    class="btn-action"
                    :class="doc.estado === 'activo' ? 'btn-disable' : 'btn-enable'"
                    :title="doc.estado === 'activo' ? 'Inhabilitar docente' : 'Habilitar docente'"
                    @click="solicitarToggleEstado(doc)"
                  >
                    <!-- Inhabilitar Icon -->
                    <svg
                      v-if="doc.estado === 'activo'"
                      class="icon-svg"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="2"
                    >
                      <circle cx="12" cy="12" r="10" />
                      <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                    </svg>
                    <!-- Habilitar Icon -->
                    <svg
                      v-else
                      class="icon-svg"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="2"
                    >
                      <polyline points="20 6 9 17 4 12" />
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Paginación Institucional de Docentes -->
      <PaginacionInstitucional
        v-model:paginaActual="paginaActual"
        v-model:porPagina="porPagina"
        :totalElementos="docentes.length"
        etiqueta="docentes registrados"
        :opcionesPorPagina="[5, 10, 20, 50]"
      />
    </div>
    </template>

    <!-- PESTAÑA 2: PAGOS A DOCENTES POR PERIODO (PROGRAMAS FINALIZADOS) -->
    <template v-else>
      <div class="pagos-toolbar-card">
        <div class="pagos-filters-row">
          <select v-model="filtroPeriodoPago" class="filter-select-pago">
            <option value="Todos">Todos los Periodos</option>
            <option v-for="per in periodosPago" :key="per.periodo_academico_id" :value="String(per.periodo_academico_id)">
              {{ per.codigo }}{{ per.activo ? ' (Actual)' : '' }}
            </option>
          </select>

          <div class="search-pago-box">
            <svg class="icon-svg search-icon-pago" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
              v-model="busquedaPago"
              type="text"
              class="search-pago-input"
              placeholder="Buscar docente por nombre o correo..."
            />
          </div>
        </div>

        <div class="pagos-total-pill">
          <span>Total a pagar (finalizados):</span>
          <strong>{{ formatoMoneda(totalGeneralPagado) }}</strong>
        </div>
      </div>

      <div class="table-card">
        <div v-if="cargandoPagos" class="loading-box">
          <div class="spinner"></div>
          <p>Calculando pagos de programas con inscripción finalizada...</p>
        </div>

        <div v-else-if="pagosDocentes.length === 0" class="empty-box">
          <p>No hay pagos registrados para docentes en programas con inscripción finalizada en este periodo.</p>
        </div>

        <div v-else class="table-responsive">
          <table class="docentes-table">
            <thead>
              <tr>
                <th>Docente</th>
                <th>Correo Institucional</th>
                <th class="text-center">Programas Finalizados</th>
                <th class="text-center">Horas Totales</th>
                <th class="text-right">Total Pagado</th>
              </tr>
            </thead>
            <tbody>
              <template v-for="item in pagosDocentes" :key="item.docente_id">
                <tr
                  class="clickable-pago-row"
                  :class="{ 'row-expanded': docentePagoExpandidoId === item.docente_id }"
                  @click="toggleDetallePagoDocente(item.docente_id)"
                  title="Haz clic para ver los programas académicos que atribuyen este pago"
                >
                  <td>
                    <div class="docente-cell">
                      <div class="avatar-circle">{{ iniciales(item.nombres_apellidos) }}</div>
                      <div>
                        <strong class="doc-name">{{ item.nombres_apellidos }}</strong>
                        <span class="doc-sub">CC {{ item.numero_documento }}</span>
                      </div>
                    </div>
                  </td>
                  <td>{{ item.correo || 'Sin correo' }}</td>
                  <td class="text-center">
                    <span class="badge-prog-count">{{ item.cantidad_programas }}</span>
                  </td>
                  <td class="text-center">{{ item.total_horas }} h</td>
                  <td class="text-right">
                    <strong class="pago-total-val">{{ formatoMoneda(item.total_pagado) }}</strong>
                    <span class="expand-chevron">{{ docentePagoExpandidoId === item.docente_id ? '▲' : '▼' }}</span>
                  </td>
                </tr>

                <tr v-if="docentePagoExpandidoId === item.docente_id" class="pago-detalle-row">
                  <td colspan="5">
                    <div class="pago-detalle-panel">
                      <div class="pago-detalle-header">
                        <strong>Programas Académicos Finalizados atribuidos a {{ item.nombres_apellidos }}</strong>
                        <span>{{ item.programas.length }} programa(s)</span>
                      </div>
                      <table class="detalle-programas-subtable">
                        <thead>
                          <tr>
                            <th>Programa Académico</th>
                            <th>Categoría / Modalidad</th>
                            <th>Periodo</th>
                            <th>Área / Materia</th>
                            <th class="text-center">Horas</th>
                            <th class="text-right">Tarifa/h</th>
                            <th class="text-right">Honorarios</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr v-for="prog in item.programas" :key="prog.oferta_academica_id + '-' + prog.area_materia">
                            <td><strong>{{ prog.nombre }}</strong></td>
                            <td>{{ prog.categoria }} · {{ prog.modalidad }}</td>
                            <td>{{ prog.periodo_academico }}</td>
                            <td>{{ prog.area_materia }}</td>
                            <td class="text-center">{{ prog.horas_asignadas }} h</td>
                            <td class="text-right">{{ formatoMoneda(prog.valor_hora) }}</td>
                            <td class="text-right"><strong>{{ formatoMoneda(prog.valor_honorarios) }}</strong></td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- MODAL CREAR / EDITAR DOCENTE -->
    <transition name="modal-fade">
      <div v-if="modalDocente.visible" class="modal-backdrop" @dblclick.self="cerrarModalDocente">
        <div class="modal-card modal-docente-card" role="dialog" aria-modal="true">
          <div class="modal-header">
            <div class="modal-title-group">
              <div class="modal-icon-badge">
                <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                  <path d="M6 12v5c3 3 9 3 12 0v-5" />
                </svg>
              </div>
              <div>
                <h3 class="modal-title">
                  {{ modalDocente.esEdicion ? 'Editar Información del Docente' : 'Registrar Nuevo Docente' }}
                </h3>
                <p class="modal-subtitle">
                  Gestión del perfil académico y tarifa horaria en Univalle Seccional Palmira.
                </p>
              </div>
            </div>

            <button type="button" class="btn-close-modal" @click="cerrarModalDocente" aria-label="Cerrar modal">
              <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
              </svg>
            </button>
          </div>

          <form @submit.prevent="guardarDocente" class="modal-body">
            <div v-if="modalDocente.error" class="modal-alert-error">
              <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="8" x2="12" y2="12" />
                <line x1="12" y1="16" x2="12.01" y2="16" />
              </svg>
              <span>{{ modalDocente.error }}</span>
            </div>

            <div class="form-grid">
              <!-- Documento de Identidad -->
              <div class="form-group">
                <label class="form-label" for="doc-num">Número de Documento <span class="req">*</span></label>
                <input
                  id="doc-num"
                  :value="modalDocente.form.numero_documento"
                  @input="onInputSoloDigitos('numero_documento', $event)"
                  type="text"
                  inputmode="numeric"
                  class="form-input"
                  placeholder="Ej. 1112223334"
                  required
                />
              </div>

              <!-- Nombres y Apellidos -->
              <div class="form-group">
                <label class="form-label" for="doc-nombre">Nombres y Apellidos <span class="req">*</span></label>
                <input
                  id="doc-nombre"
                  v-model="modalDocente.form.nombres_apellidos"
                  type="text"
                  class="form-input"
                  placeholder="Ej. Carlos Alberto Rodríguez Vélez"
                  required
                />
              </div>

              <!-- Correo Institucional -->
              <div class="form-group">
                <label class="form-label" for="doc-correo">Correo Institucional <span class="req">*</span></label>
                <input
                  id="doc-correo"
                  v-model="modalDocente.form.correo"
                  type="email"
                  class="form-input"
                  placeholder="ejemplo@correounivalle.edu.co"
                  required
                />
              </div>

              <!-- Teléfono -->
              <div class="form-group">
                <label class="form-label" for="doc-tel">Teléfono de Contacto <span class="req">*</span></label>
                <input
                  id="doc-tel"
                  :value="modalDocente.form.telefono"
                  @input="onInputSoloDigitos('telefono', $event)"
                  type="text"
                  inputmode="numeric"
                  class="form-input"
                  placeholder="Ej. 3157891234"
                  maxlength="15"
                  required
                />
              </div>

              <!-- Tarifa Hora Base -->
              <div class="form-group">
                <label class="form-label" for="doc-tarifa">Tarifa Hora Base ($ COP) <span class="req">*</span></label>
                <input
                  id="doc-tarifa"
                  :value="formatoMoneda(modalDocente.form.valor_hora_base)"
                  @input="onInputTarifa"
                  type="text"
                  inputmode="numeric"
                  class="form-input"
                  placeholder="Ej. $ 65.000"
                  required
                />
              </div>

              <!-- Área de Especialidad -->
              <div class="form-group">
                <label class="form-label" for="doc-area">Área de Especialidad <span class="req">*</span></label>
                <input
                  id="doc-area"
                  v-model="modalDocente.form.area_especialidad"
                  type="text"
                  class="form-input"
                  placeholder="Ej. Inteligencia Artificial, Marketing..."
                  required
                />
              </div>

              <!-- Estado -->
              <div class="form-group full-col">
                <label class="form-label" for="doc-estado">Estado del Docente <span class="req">*</span></label>
                <select id="doc-estado" v-model="modalDocente.form.estado" class="form-input" required>
                  <option value="" disabled>Selecciona un estado</option>
                  <option value="activo">Activo (Habilitado para dictar cursos)</option>
                  <option value="inactivo">Inactivo (Inhabilitado temporalmente)</option>
                </select>
              </div>
            </div>

            <div class="modal-footer">
              <button
                type="button"
                class="btn-modal-cancel"
                @click="cerrarModalDocente"
                :disabled="modalDocente.procesando"
              >
                Cancelar
              </button>
              <button
                type="submit"
                class="btn-modal-submit"
                :disabled="modalDocente.procesando"
              >
                <span v-if="modalDocente.procesando">Guardando...</span>
                <span v-else>{{ modalDocente.esEdicion ? 'Actualizar Docente' : 'Registrar Docente' }}</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </transition>

    <!-- MODAL CONFIRMACIÓN INHABILITAR / HABILITAR -->
    <transition name="modal-fade">
      <div v-if="confirmEstado.visible" class="modal-backdrop" @dblclick.self="confirmEstado.visible = false">
        <div class="modal-card modal-confirm-card" role="dialog" aria-modal="true">
          <div
            class="confirm-icon-box"
            :class="confirmEstado.docente?.estado === 'activo' ? 'icon-box-danger' : 'icon-box-success'"
          >
            <!-- Inhabilitar Icon -->
            <svg
              v-if="confirmEstado.docente?.estado === 'activo'"
              class="icon-svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <circle cx="12" cy="12" r="10" />
              <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
            </svg>
            <!-- Habilitar Icon -->
            <svg
              v-else
              class="icon-svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <polyline points="20 6 9 17 4 12" />
            </svg>
          </div>

          <h3 class="confirm-title">
            {{ confirmEstado.docente?.estado === 'activo' ? '¿Inhabilitar Docente?' : '¿Habilitar Docente?' }}
          </h3>

          <p class="confirm-desc">
            <template v-if="confirmEstado.docente?.estado === 'activo'">
              ¿Está seguro de inhabilitar a <strong>{{ confirmEstado.docente?.nombres_apellidos }}</strong>?
              El docente no podrá ser asignado a nuevos cursos hasta que sea rehabilitado.
            </template>
            <template v-else>
              ¿Desea restablecer el acceso y estado activo de <strong>{{ confirmEstado.docente?.nombres_apellidos }}</strong>?
              Podrá ser asignado nuevamente a programas académicos de Educación Continua.
            </template>
          </p>

          <div class="confirm-actions">
            <button
              type="button"
              class="btn-modal-cancel"
              :disabled="confirmEstado.procesando"
              @click="confirmEstado.visible = false"
            >
              Cancelar
            </button>
            <button
              type="button"
              class="btn-modal-confirm"
              :class="confirmEstado.docente?.estado === 'activo' ? 'btn-confirm-danger' : 'btn-confirm-success'"
              :disabled="confirmEstado.procesando"
              @click="ejecutarToggleEstado"
            >
              <span v-if="confirmEstado.procesando">Procesando...</span>
              <span v-else>
                {{ confirmEstado.docente?.estado === 'activo' ? 'Sí, inhabilitar' : 'Sí, habilitar' }}
              </span>
            </button>
          </div>
        </div>
      </div>
    </transition>

    <!-- TOAST NOTIFICACIÓN -->
    <transition name="toast-slide">
      <div
        v-if="toast.visible"
        class="toast-notification"
        :class="toast.tipo === 'success' ? 'toast-success' : 'toast-error'"
      >
        <svg v-if="toast.tipo === 'success'" class="icon-svg toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polyline points="20 6 9 17 4 12" />
        </svg>
        <svg v-else class="icon-svg toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10" />
          <line x1="12" y1="8" x2="12" y2="12" />
          <line x1="12" y1="16" x2="12.01" y2="16" />
        </svg>
        <span>{{ toast.mensaje }}</span>
      </div>
    </transition>
  </div>
</template>

<style scoped>
.docentes-section-wrapper {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

/* ENCABEZADO */
.section-top-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.title-block {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.section-title {
  font-size: 22px;
  font-weight: 800;
  color: #0F172A;
  letter-spacing: -0.4px;
  line-height: 1.2;
  margin: 0;
}

.section-subtitle {
  font-size: 13.5px;
  color: #64748B;
  margin: 0;
  line-height: 1.5;
}

.btn-primary-action {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  padding: 0 16px;
  background: #c20e1a;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
  box-shadow: 0 1px 3px rgba(194, 14, 26, 0.25);
}

.btn-primary-action:hover {
  background: #9b1d1c;
  transform: translateY(-1px);
}

.btn-primary-action .icon-svg {
  width: 18px;
  height: 18px;
}

/* MÉTRICAS (EXACTAMENTE IGUAL A ASPIRANTES Y OFERTAS) */
.metricas-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 16px;
}

.metric-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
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

.icon-red {
  background: #FFF1F2;
  color: #C20E1A;
  border: 1px solid #FECDD3;
}

.icon-emerald {
  background: #ECFDF5;
  color: #059669;
  border: 1px solid #A7F3D0;
}

.icon-rose {
  background: #FFF1F2;
  color: #E11D48;
  border: 1px solid #FECDD3;
}

.icon-amber {
  background: #FEF3C7;
  color: #D97706;
  border: 1px solid #FDE68A;
}

.icon-indigo {
  background: #EEF2FF;
  color: #4F46E5;
  border: 1px solid #C7D2FE;
}

.metric-body {
  display: flex;
  flex-direction: column;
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

/* FILTROS Y BÚSQUEDA ALINEADOS EN LÍNEA */
.filters-panel {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 12px;
  padding: 14px 18px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.search-box {
  flex: 1;
  min-width: 280px;
  position: relative;
  display: flex;
  align-items: center;
}

.search-icon {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  width: 18px;
  height: 18px;
  color: #94A3B8;
  pointer-events: none;
}

.search-input {
  width: 100%;
  height: 40px;
  padding: 0 38px 0 40px;
  background: #F8FAFC;
  border: 1px solid #CBD5E1;
  border-radius: 8px;
  font-size: 13.5px;
  color: #0F172A;
  outline: none;
  transition: all 0.18s ease;
  box-sizing: border-box;
}

.search-input:focus {
  background: #FFFFFF;
  border-color: #C20E1A;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.12);
}

.clear-search-btn {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: #94A3B8;
  cursor: pointer;
  padding: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 4px;
}

.clear-search-btn:hover {
  color: #C20E1A;
}

.filter-controls {
  display: flex;
  align-items: center;
  gap: 10px;
}

.filter-select {
  height: 40px;
  padding: 0 14px;
  background: #F8FAFC;
  border: 1px solid #CBD5E1;
  border-radius: 8px;
  font-size: 13px;
  color: #0F172A;
  font-weight: 500;
  cursor: pointer;
  outline: none;
  transition: all 0.18s ease;
  min-width: 160px;
}

.filter-select:focus {
  background: #FFFFFF;
  border-color: #C20E1A;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.12);
}

.btn-reset-filters {
  height: 40px;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 0 14px;
  background: #FFF1F2;
  border: 1px solid #FECDD3;
  color: #C20E1A;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.18s ease;
  white-space: nowrap;
}

.btn-reset-filters:hover {
  background: #FFE4E6;
}

.filters-status-bar {
  display: flex;
  align-items: center;
  white-space: nowrap;
}

.results-count {
  font-size: 13px;
  color: #64748B;
  white-space: nowrap;
}

.results-count strong {
  color: #0F172A;
}

/* TABLA CARD */
.table-container-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
  overflow: hidden;
}

.table-responsive {
  width: 100%;
  overflow-x: auto;
}

.docentes-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.docentes-table th {
  background: #f8fafc;
  padding: 12px 18px;
  font-size: 0.72rem;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  border-bottom: 1px solid #e2e8f0;
  text-align: left;
}

.docentes-table td {
  padding: 14px 18px;
  border-bottom: 1px solid #f1f5f9;
  vertical-align: middle;
  font-size: 0.83rem;
}

.docentes-table th.text-center,
.docentes-table td.text-center {
  text-align: center;
}

.docentes-table th.text-right,
.docentes-table td.text-right {
  text-align: right;
  white-space: nowrap;
}

.docentes-table tbody tr:hover {
  background: #fbfcfe;
}

.docentes-table tbody tr.row-inactivo {
  background: #fffafa;
}

/* IDENTIDAD DOCENTE */
.docente-identity-cell {
  display: flex;
  align-items: center;
  gap: 12px;
}

.docente-avatar-circle {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: linear-gradient(135deg, #c20e1a 0%, #9b1d1c 100%);
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.8rem;
  font-weight: 700;
  letter-spacing: 0.5px;
  box-shadow: 0 1px 3px rgba(194, 14, 26, 0.25);
  flex-shrink: 0;
}

.docente-meta {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.docente-name {
  font-weight: 700;
  color: #0f172a;
}

.docente-specialty {
  font-size: 0.72rem;
  color: #64748b;
}

.doc-badge {
  font-family: monospace;
  font-size: 0.8rem;
  font-weight: 600;
  color: #334155;
  background: #f1f5f9;
  padding: 3px 8px;
  border-radius: 4px;
}

.contact-info {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.contact-email {
  color: #0f172a;
  font-weight: 500;
  font-size: 0.78rem;
}

.contact-phone {
  color: #64748b;
  font-size: 0.72rem;
}

.tarifa-val {
  font-size: 0.88rem;
  color: #0b1c30;
  font-weight: 700;
}

.tarifa-unit {
  font-size: 0.7rem;
  color: #64748b;
  margin-left: 2px;
}

.badge-ofertas {
  font-size: 0.72rem;
  font-weight: 600;
  color: #64748b;
  background: #f1f5f9;
  padding: 3px 10px;
  border-radius: 9999px;
  display: inline-block;
}

.badge-ofertas.has-ofertas {
  background: #eff6ff;
  color: #1e40af;
  font-weight: 700;
}

/* ESTADO PILL */
.status-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 9999px;
  font-size: 0.72rem;
  font-weight: 700;
}

.status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
}

.status-activo {
  background: #dcfce7;
  color: #065f46;
}

.status-activo .status-dot {
  background: #10b981;
}

.status-inactivo {
  background: #ffe4e6;
  color: #9f1239;
}

.status-inactivo .status-dot {
  background: #e11d48;
}

/* ACCIONES */
.actions-group {
  display: flex;
  align-items: center;
  gap: 6px;
}

.btn-action {
  width: 32px;
  height: 32px;
  border-radius: 6px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.15s ease;
  color: #64748b;
}

.btn-action .icon-svg {
  width: 15px;
  height: 15px;
}

.btn-edit:hover {
  background: #eff6ff;
  border-color: #bfdbfe;
  color: #1d4ed8;
}

.btn-disable:hover {
  background: #fff1f2;
  border-color: #fecdd3;
  color: #e11d48;
}

.btn-enable:hover {
  background: #ecfdf5;
  border-color: #a7f3d0;
  color: #059669;
}

/* ESTADOS DE CARGA Y VACÍO */
.loading-state,
.error-state,
.empty-state {
  padding: 48px 24px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}

.spinner {
  width: 32px;
  height: 32px;
  border: 3px solid #f1f5f9;
  border-top-color: #c20e1a;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.empty-icon-wrap {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: #f1f5f9;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #94a3b8;
}

.empty-svg {
  width: 28px;
  height: 28px;
}

.empty-title {
  font-size: 1rem;
  font-weight: 700;
  color: #0f172a;
  margin: 0;
}

.empty-desc {
  font-size: 0.82rem;
  color: #64748b;
  margin: 0;
  max-width: 400px;
}

.btn-retry,
.btn-reset-filters-empty {
  padding: 8px 16px;
  background: #c20e1a;
  color: #ffffff;
  border: none;
  border-radius: 6px;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  margin-top: 8px;
}

/* MODALES */
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 16px;
}

.modal-card {
  background: #ffffff;
  border-radius: 14px;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
  width: 100%;
  overflow: hidden;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
}

.modal-docente-card {
  max-width: 620px;
}

.modal-confirm-card {
  max-width: 440px;
  padding: 24px;
  text-align: center;
  align-items: center;
}

.modal-header {
  padding: 20px 24px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.modal-title-group {
  display: flex;
  align-items: center;
  gap: 14px;
}

.modal-icon-badge {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  background: #fee2e2;
  color: #c20e1a;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.modal-icon-badge .icon-svg {
  width: 22px;
  height: 22px;
}

.modal-title {
  font-size: 1.15rem;
  font-weight: 800;
  color: #0f172a;
  margin: 0;
}

.modal-subtitle {
  font-size: 0.78rem;
  color: #64748b;
  margin: 2px 0 0 0;
}

.btn-close-modal {
  background: none;
  border: none;
  color: #94a3b8;
  cursor: pointer;
  padding: 4px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s ease;
}

.btn-close-modal:hover {
  background: #e2e8f0;
  color: #0f172a;
}

.btn-close-modal .icon-svg {
  width: 20px;
  height: 20px;
}

.modal-body {
  padding: 24px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.modal-alert-error {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 14px;
  background: #fef2f2;
  border: 1px solid #fecdd3;
  border-radius: 8px;
  color: #991b1b;
  font-size: 0.8rem;
}

.modal-alert-error .icon-svg {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.form-group.full-col {
  grid-column: 1 / -1;
}

.form-label {
  font-size: 0.78rem;
  font-weight: 700;
  color: #334155;
}

.form-label .req {
  color: #c20e1a;
}

.form-input {
  height: 40px;
  padding: 0 12px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 0.85rem;
  color: #0f172a;
  transition: all 0.2s ease;
}

.form-input:focus {
  border-color: #c20e1a;
  outline: none;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.1);
}

.modal-footer {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 12px;
  padding-top: 12px;
  border-top: 1px solid #f1f5f9;
}

.btn-modal-cancel {
  height: 38px;
  padding: 0 16px;
  background: none;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  color: #475569;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-modal-cancel:hover {
  background: #f8fafc;
  color: #0f172a;
}

.btn-modal-submit {
  height: 38px;
  padding: 0 20px;
  background: #c20e1a;
  border: none;
  border-radius: 8px;
  color: #ffffff;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
  box-shadow: 0 1px 3px rgba(194, 14, 26, 0.2);
}

.btn-modal-submit:hover {
  background: #9b1d1c;
}

.btn-modal-submit:disabled,
.btn-modal-cancel:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* CONFIRM MODAL */
.confirm-icon-box {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 8px;
}

.confirm-icon-box .icon-svg {
  width: 26px;
  height: 26px;
}

.icon-box-danger {
  background: #fee2e2;
  color: #dc2626;
}

.icon-box-success {
  background: #dcfce7;
  color: #16a34a;
}

.confirm-title {
  font-size: 1.15rem;
  font-weight: 800;
  color: #0f172a;
  margin: 0;
}

.confirm-desc {
  font-size: 0.84rem;
  color: #64748b;
  margin: 8px 0 20px 0;
  line-height: 1.45;
}

.confirm-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
}

.confirm-actions button {
  flex: 1;
}

.btn-modal-confirm {
  height: 38px;
  border: none;
  border-radius: 8px;
  color: #ffffff;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-confirm-danger {
  background: #dc2626;
}

.btn-confirm-danger:hover {
  background: #b91c1c;
}

.btn-confirm-success {
  background: #16a34a;
}

.btn-confirm-success:hover {
  background: #15803d;
}

/* TOAST */
.toast-notification {
  position: fixed;
  bottom: 24px;
  right: 24px;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 18px;
  border-radius: 10px;
  font-size: 0.84rem;
  font-weight: 600;
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
  z-index: 2000;
}

.toast-success {
  background: #065f46;
  color: #ffffff;
}

.toast-error {
  background: #991b1b;
  color: #ffffff;
}

.toast-icon {
  width: 18px;
  height: 18px;
}

/* TRANSICIONES */
.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.2s ease;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

.toast-slide-enter-active,
.toast-slide-leave-active {
  transition: all 0.25s ease;
}

.toast-slide-enter-from,
.toast-slide-leave-to {
  opacity: 0;
  transform: translateY(16px);
}

/* ICONOS UNIVERSALES */
.icon-svg {
  width: 22px;
  height: 22px;
  stroke: currentColor;
  stroke-width: 2;
  stroke-linecap: round;
  stroke-linejoin: round;
  fill: none;
}

.icon-xs {
  width: 14px;
  height: 14px;
}

.icon-sm {
  width: 16px;
  height: 16px;
}

.icon-md {
  width: 20px;
  height: 20px;
}

/* Pestañas Docentes y Pagos por Periodo */
.docentes-tabs-bar {
  display: flex;
  gap: 8px;
  border-bottom: 1px solid #e2e8f0;
  padding-bottom: 2px;
}

.doc-tab-btn {
  background: transparent;
  border: none;
  border-bottom: 2px solid transparent;
  padding: 10px 16px;
  font-size: 13.5px;
  font-weight: 700;
  color: #64748b;
  cursor: pointer;
  transition: all 0.2s ease;
}

.doc-tab-btn.active {
  color: #c20e1a;
  border-bottom-color: #c20e1a;
}

.pagos-toolbar-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 14px 18px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  flex-wrap: wrap;
}

.pagos-filters-row {
  display: flex;
  align-items: center;
  gap: 12px;
  flex: 1;
  flex-wrap: wrap;
}

.filter-select-pago {
  padding: 9px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 13.5px;
  color: #0f172a;
  background: #ffffff;
  min-width: 175px;
}

.search-pago-box {
  position: relative;
  flex: 1;
  min-width: 240px;
}

.search-icon-pago {
  position: absolute;
  left: 11px;
  top: 50%;
  transform: translateY(-50%);
  width: 16px;
  height: 16px;
  color: #94a3b8;
}

.search-pago-input {
  width: 100%;
  padding: 9px 12px 9px 34px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 13.5px;
  color: #0f172a;
}

.pagos-total-pill {
  background: #ecfdf5;
  border: 1px solid #a7f3d0;
  color: #065f46;
  padding: 8px 14px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
}

.pagos-total-pill strong {
  font-size: 15px;
  font-weight: 800;
}

.clickable-pago-row {
  cursor: pointer;
  transition: background 0.15s ease;
}

.clickable-pago-row:hover,
.clickable-pago-row.row-expanded {
  background: #f8fafc;
}

.badge-prog-count {
  display: inline-block;
  background: #eff6ff;
  color: #1e40af;
  font-weight: 700;
  font-size: 12px;
  padding: 2px 10px;
  border-radius: 999px;
}

.pago-total-val {
  color: #059669;
  font-size: 14px;
}

.expand-chevron {
  margin-left: 8px;
  font-size: 10px;
  color: #64748b;
}

.pago-detalle-row td {
  background: #f8fafc;
  padding: 0 !important;
}

.pago-detalle-panel {
  padding: 14px 20px;
  border-top: 1px dashed #cbd5e1;
  border-bottom: 1px solid #e2e8f0;
}

.pago-detalle-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 10px;
  font-size: 12.5px;
  color: #334155;
}

.detalle-programas-subtable {
  width: 100%;
  border-collapse: collapse;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  overflow: hidden;
  font-size: 12.5px;
}

.detalle-programas-subtable th {
  background: #f1f5f9;
  color: #475569;
  font-weight: 700;
  padding: 8px 12px;
  text-align: left;
  white-space: nowrap;
}

.detalle-programas-subtable td {
  padding: 8px 12px;
  border-top: 1px solid #f1f5f9;
  color: #1e293b;
  vertical-align: middle;
}

.detalle-programas-subtable th.text-center,
.detalle-programas-subtable td.text-center {
  text-align: center;
}

.detalle-programas-subtable th.text-right,
.detalle-programas-subtable td.text-right {
  text-align: right;
  white-space: nowrap;
}

.loading-box,
.empty-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 3rem 1.5rem;
  gap: 0.75rem;
  color: #64748b;
  font-size: 0.9rem;
}

.loading-box p,
.empty-box p {
  margin: 0;
}
</style>
