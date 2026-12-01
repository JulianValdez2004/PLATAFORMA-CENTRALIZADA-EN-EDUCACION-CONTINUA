<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import apiClient from '../services/api'
import AppPublicHeader from '../components/layout/AppPublicHeader.vue'
import AppPublicFooter from '../components/layout/AppPublicFooter.vue'
import PaginacionInstitucional from '../components/common/PaginacionInstitucional.vue'

const router = useRouter()
const authStore = useAuthStore()

const cargando = ref(true)
const inscripciones = ref([])
const filtroActivo = ref('todas') // 'todas', 'espera', 'aprobadas', 'devueltas', 'rechazadas'
const busqueda = ref('')

// Modal de Corrección y Subsanación de Soportes Rechazados
const modalCorreccion = reactive({
  visible: false,
  inscripcion: null,
  procesando: false,
  error: '',
  exito: '',
  archivos: {},
  nombresArchivos: {},
})

// Modal de Subida de Comprobante para Cuotas Subsecuentes
const modalCuota = reactive({
  visible: false,
  inscripcion: null,
  cuota: null,
  archivo: null,
  nombreArchivo: '',
  procesando: false,
  error: '',
  exito: '',
})

function abrirModalCuota(ins, cuota) {
  modalCuota.inscripcion = ins
  modalCuota.cuota = cuota
  modalCuota.archivo = null
  modalCuota.nombreArchivo = ''
  modalCuota.error = ''
  modalCuota.exito = ''
  modalCuota.procesando = false
  modalCuota.visible = true
}

function cerrarModalCuota() {
  if (modalCuota.procesando) return
  modalCuota.visible = false
}

function onArchivoCuotaSeleccionado(e) {
  const file = e.target.files?.[0]
  if (file) {
    if (file.size > 5 * 1024 * 1024) {
      modalCuota.error = 'El archivo supera el tamaño máximo permitido de 5 MB.'
      return
    }
    modalCuota.archivo = file
    modalCuota.nombreArchivo = file.name
    modalCuota.error = ''
  }
}

async function enviarComprobanteCuota() {
  if (!modalCuota.archivo) {
    modalCuota.error = 'Debes adjuntar el archivo del comprobante de pago.'
    return
  }

  modalCuota.procesando = true
  modalCuota.error = ''

  try {
    const formData = new FormData()
    formData.append('comprobante', modalCuota.archivo)

    const insId = modalCuota.inscripcion.inscripcion_id
    const cuotaId = modalCuota.cuota.cuota_id

    const res = await apiClient.post(`/mis-inscripciones/${insId}/cuotas/${cuotaId}/subir-comprobante`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })

    const insActualizada = res.data.data
    const index = inscripciones.value.findIndex((i) => i.inscripcion_id === insId)
    if (index !== -1) {
      inscripciones.value[index] = {
        ...inscripciones.value[index],
        ...insActualizada,
      }
    }

    modalCuota.exito = `¡Comprobante de la Cuota #${modalCuota.cuota.numero_cuota} enviado exitosamente! Se encuentra en revisión institucional.`
    setTimeout(() => {
      modalCuota.visible = false
    }, 2000)
  } catch (err) {
    modalCuota.error = err.response?.data?.message || err.response?.data?.error || 'Error al enviar comprobante de cuota.'
  } finally {
    modalCuota.procesando = false
  }
}

function docsRechazados(ins) {
  if (!ins || !ins.documentos) return []
  return ins.documentos.filter((d) => d.estado === 'rechazado')
}

function abrirModalCorreccion(ins) {
  modalCorreccion.inscripcion = ins
  modalCorreccion.procesando = false
  modalCorreccion.error = ''
  modalCorreccion.exito = ''
  modalCorreccion.archivos = {}
  modalCorreccion.nombresArchivos = {}
  modalCorreccion.visible = true
}

function resumenCuotas(ins) {
  const liq = ins?.liquidacion
  const cuotas = Array.isArray(liq?.cuotas) ? liq.cuotas : []
  if (liq?.modalidad_pago !== 'cuotas' || cuotas.length <= 1) {
    return { esCuotas: false, total: 1, pagadas: 0, enRevision: 0, pendientes: 0, saldoPendiente: 0 }
  }
  const pagadas = cuotas.filter((c) => c.estado_pago === 'pagada').length
  const enRevision = cuotas.filter((c) => c.estado_pago === 'en_revision').length
  const pendientes = cuotas.filter((c) => c.estado_pago !== 'pagada').length
  const saldoPendiente = cuotas
    .filter((c) => c.estado_pago !== 'pagada')
    .reduce((acc, c) => acc + Number(c.valor_esperado || 0), 0)

  return {
    esCuotas: true,
    total: cuotas.length,
    pagadas,
    enRevision,
    pendientes,
    saldoPendiente,
  }
}

function cerrarModalCorreccion() {
  if (modalCorreccion.procesando) return
  modalCorreccion.visible = false
}

function onArchivoSeleccionado(event, docId) {
  const file = event.target.files?.[0]
  if (file) {
    if (file.size > 10 * 1024 * 1024) {
      modalCorreccion.error = 'El archivo supera el tamaño máximo permitido de 10 MB.'
      return
    }
    modalCorreccion.archivos[docId] = file
    modalCorreccion.nombresArchivos[docId] = file.name
    modalCorreccion.error = ''
  }
}

async function enviarCorreccion() {
  if (!modalCorreccion.inscripcion) return

  const seleccionados = Object.keys(modalCorreccion.archivos)
  if (seleccionados.length === 0) {
    modalCorreccion.error = 'Por favor selecciona al menos un archivo corregido para enviar.'
    return
  }

  modalCorreccion.procesando = true
  modalCorreccion.error = ''

  try {
    const formData = new FormData()
    for (const [docId, file] of Object.entries(modalCorreccion.archivos)) {
      formData.append(`archivos[${docId}]`, file)
    }

    const insId = modalCorreccion.inscripcion.inscripcion_id
    const res = await apiClient.post(`/mis-inscripciones/${insId}/corregir-documentos`, formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    })

    // Actualizar en el estado local reactivo
    const insActualizada = res.data.data
    const index = inscripciones.value.findIndex((i) => i.inscripcion_id === insId)
    if (index !== -1) {
      inscripciones.value[index] = {
        ...inscripciones.value[index],
        ...insActualizada,
      }
    }

    modalCorreccion.exito = '¡Documentos corregidos exitosamente! El soporte anterior fue actualizado correctamente y tu solicitud ha regresado a estado Pendiente de Revisión.'

    setTimeout(() => {
      modalCorreccion.visible = false
    }, 2000)
  } catch (err) {
    console.error('Error enviando corrección:', err)
    modalCorreccion.error = err.response?.data?.error || err.response?.data?.message || 'Error al enviar los documentos corregidos.'
  } finally {
    modalCorreccion.procesando = false
  }
}

// Helpers de formateo
function formatearPrecio(valor) {
  if (!valor) return '$ 0 COP'
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    maximumFractionDigits: 0,
  }).format(valor)
}

function formatearPeriodo(periodo) {
  if (!periodo) return '2026-1'
  if (typeof periodo === 'string') return periodo
  if (periodo.codigo) return String(periodo.codigo)
  if (periodo.anio && periodo.periodo) return `${periodo.anio}-${periodo.periodo}`
  return '2026-1'
}

function formatearFechaTexto(fechaStr, textoFallback = 'Fecha no registrada') {
  if (!fechaStr) return textoFallback
  try {
    const str = String(fechaStr).trim()
    const partes = str.split(/[-T :]/)
    if (partes.length >= 3) {
      const anio = parseInt(partes[0], 10)
      const mes = parseInt(partes[1], 10) - 1
      const dia = parseInt(partes[2], 10)
      const fecha = new Date(anio, mes, dia)
      if (!isNaN(fecha.getTime())) {
        return new Intl.DateTimeFormat('es-CO', {
          day: 'numeric',
          month: 'long',
          year: 'numeric',
        }).format(fecha)
      }
    }
  } catch (e) {
    // fallback
  }
  return fechaStr
}

// Cargar listado de mis inscripciones
async function cargarInscripciones() {
  cargando.value = true
  try {
    const res = await apiClient.get('/mis-inscripciones')
    inscripciones.value = res.data.data || []
  } catch (err) {
    console.error('Error al cargar mis inscripciones:', err)
    inscripciones.value = []
  } finally {
    cargando.value = false
  }
}

// Clasificación de estados para filtros
function clasificarEstado(estado) {
  const est = (estado || '').toLowerCase()
  if (est === 'pendiente' || est === 'en espera') return 'espera'
  if (est === 'aprobada' || est === 'aceptada') return 'aprobadas'
  if (est === 'devuelta') return 'devueltas'
  if (est === 'rechazada') return 'rechazadas'
  return 'espera'
}

// Métricas de conteo por pestaña
const conteos = computed(() => {
  const c = { todas: inscripciones.value.length, espera: 0, aprobadas: 0, devueltas: 0, rechazadas: 0 }
  inscripciones.value.forEach(ins => {
    const tipo = clasificarEstado(ins.estado_inscripcion)
    if (c[tipo] !== undefined) c[tipo]++
  })
  return c
})

// Filtrado reactivo por pestaña y búsqueda
const inscripcionesFiltradas = computed(() => {
  return inscripciones.value.filter(ins => {
    // Filtro por pestaña
    if (filtroActivo.value !== 'todas') {
      const cat = clasificarEstado(ins.estado_inscripcion)
      if (cat !== filtroActivo.value) return false
    }

    // Filtro por término de búsqueda (nombre de curso o radicado)
    if (busqueda.value.trim()) {
      const q = busqueda.value.toLowerCase().trim()
      const nombreCurso = (ins.oferta_academica?.nombre || '').toLowerCase()
      const radicado = String(ins.inscripcion_id)
      return nombreCurso.includes(q) || radicado.includes(q)
    }

    return true
  })
})

// Paginación institucional para mis inscripciones
const paginaActual = ref(1)
const porPagina = ref(5)

watch([filtroActivo, busqueda], () => {
  paginaActual.value = 1
})

const inscripcionesPaginadas = computed(() => {
  const inicio = (paginaActual.value - 1) * porPagina.value
  return inscripcionesFiltradas.value.slice(inicio, inicio + porPagina.value)
})

function irAlCatalogo() {
  router.push('/')
}

onMounted(() => {
  cargarInscripciones()
})
</script>

<template>
  <div class="mis-inscripciones-page">
    <!-- HEADER INSTITUCIONAL UNIFICADO -->
    <AppPublicHeader />

    <!-- CUERPO PRINCIPAL -->
    <main class="main-content">
      <div class="content-wrapper">
        <!-- BANNER DE ENCABEZADO Y BREADCRUMB -->
        <section class="page-intro">
          <nav class="breadcrumb-trail" aria-label="Ruta de navegación">
            <span class="breadcrumb-item link" @click="irAlCatalogo">Oferta Académica</span>
            <span class="breadcrumb-sep">/</span>
            <span class="breadcrumb-item active">Mis Inscripciones</span>
          </nav>

          <div class="intro-headline-row">
            <div>
              <h1 class="page-title">Mis Solicitudes de Inscripción</h1>
              <p class="page-subtitle">
                Consulta el estado de tus solicitudes, revisa el estado de tus soportes digitales y monitorea la respuesta de la Coordinación de Educación Continua.
              </p>
            </div>

            <button type="button" class="btn-new-inscription" @click="irAlCatalogo">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
              </svg>
              Explorar Nuevos Programas
            </button>
          </div>
        </section>

        <!-- KPI SUMMARY BAR -->
        <section class="kpi-strip">
          <div class="kpi-card" :class="{ active: filtroActivo === 'todas' }" @click="filtroActivo = 'todas'">
            <div class="kpi-icon-wrap kpi-icon-navy">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                <path d="M15 2H9a1 1 0 0 0-1 1v2a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V3a1 1 0 0 0-1-1Z" />
              </svg>
            </div>
            <div class="kpi-text-col">
              <span class="kpi-label">Total Solicitudes</span>
              <strong class="kpi-value">{{ conteos.todas }}</strong>
            </div>
          </div>

          <div class="kpi-card" :class="{ active: filtroActivo === 'espera' }" @click="filtroActivo = 'espera'">
            <div class="kpi-icon-wrap kpi-icon-amber">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10" />
                <polyline points="12 6 12 12 16 14" />
              </svg>
            </div>
            <div class="kpi-text-col">
              <span class="kpi-label">En Espera de Revisión</span>
              <strong class="kpi-value">{{ conteos.espera }}</strong>
            </div>
          </div>

          <div class="kpi-card" :class="{ active: filtroActivo === 'aprobadas' }" @click="filtroActivo = 'aprobadas'">
            <div class="kpi-icon-wrap kpi-icon-green">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                <polyline points="22 4 12 14.01 9 11.01" />
              </svg>
            </div>
            <div class="kpi-text-col">
              <span class="kpi-label">Inscripciones Aprobadas</span>
              <strong class="kpi-value">{{ conteos.aprobadas }}</strong>
            </div>
          </div>

          <div class="kpi-card" :class="{ active: filtroActivo === 'devueltas' }" @click="filtroActivo = 'devueltas'">
            <div class="kpi-icon-wrap kpi-icon-orange">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                <line x1="12" y1="9" x2="12" y2="13" />
                <line x1="12" y1="17" x2="12.01" y2="17" />
              </svg>
            </div>
            <div class="kpi-text-col">
              <span class="kpi-label">Devueltas / Corrección</span>
              <strong class="kpi-value">{{ conteos.devueltas }}</strong>
            </div>
          </div>

          <div class="kpi-card" :class="{ active: filtroActivo === 'rechazadas' }" @click="filtroActivo = 'rechazadas'">
            <div class="kpi-icon-wrap kpi-icon-red">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10" />
                <line x1="15" y1="9" x2="9" y2="15" />
                <line x1="9" y1="9" x2="15" y2="15" />
              </svg>
            </div>
            <div class="kpi-text-col">
              <span class="kpi-label">No Admitidas / Rechazadas</span>
              <strong class="kpi-value">{{ conteos.rechazadas }}</strong>
            </div>
          </div>
        </section>

        <!-- BARRA DE FILTRADO NAV Y BÚSQUEDA -->
        <section class="filters-nav-bar">
          <nav class="nav-tabs-wrapper" role="tablist" aria-label="Filtro por estado de inscripción">
            <button
              type="button"
              class="nav-tab-btn"
              :class="{ active: filtroActivo === 'todas' }"
              @click="filtroActivo = 'todas'"
            >
              <span>Todas</span>
              <span class="tab-badge">{{ conteos.todas }}</span>
            </button>

            <button
              type="button"
              class="nav-tab-btn tab-espera"
              :class="{ active: filtroActivo === 'espera' }"
              @click="filtroActivo = 'espera'"
            >
              <span class="dot-indicator dot-amber"></span>
              <span>En Espera</span>
              <span class="tab-badge">{{ conteos.espera }}</span>
            </button>

            <button
              type="button"
              class="nav-tab-btn tab-aprobadas"
              :class="{ active: filtroActivo === 'aprobadas' }"
              @click="filtroActivo = 'aprobadas'"
            >
              <span class="dot-indicator dot-green"></span>
              <span>Aprobadas</span>
              <span class="tab-badge">{{ conteos.aprobadas }}</span>
            </button>

            <button
              type="button"
              class="nav-tab-btn tab-devueltas"
              :class="{ active: filtroActivo === 'devueltas' }"
              @click="filtroActivo = 'devueltas'"
            >
              <span class="dot-indicator dot-orange"></span>
              <span>Devueltas</span>
              <span class="tab-badge">{{ conteos.devueltas }}</span>
            </button>

            <button
              type="button"
              class="nav-tab-btn tab-rechazadas"
              :class="{ active: filtroActivo === 'rechazadas' }"
              @click="filtroActivo = 'rechazadas'"
            >
              <span class="dot-indicator dot-red"></span>
              <span>Rechazadas</span>
              <span class="tab-badge">{{ conteos.rechazadas }}</span>
            </button>
          </nav>

          <!-- Búsqueda rápida -->
          <div class="search-input-box">
            <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
              v-model="busqueda"
              type="text"
              placeholder="Buscar por programa o N° radicado..."
              class="search-field"
            />
            <button v-if="busqueda" type="button" class="btn-clear-search" @click="busqueda = ''">&times;</button>
          </div>
        </section>

        <!-- ESTADO DE CARGA -->
        <div v-if="cargando" class="loading-state-box">
          <div class="spinner"></div>
          <p>Consultando tus solicitudes de inscripción...</p>
        </div>

        <!-- LISTADO DE INSCRIPCIONES (DE MÁS RECIENTE A MÁS ANTIGUA) -->
        <template v-else-if="inscripcionesFiltradas.length > 0">
          <div class="inscriptions-list">
            <article
              v-for="ins in inscripcionesPaginadas"
              :key="ins.inscripcion_id"
              class="inscription-card"
              :class="'card-status-' + clasificarEstado(ins.estado_inscripcion)"
            >
            <!-- CABECERA DE LA TARJETA -->
            <header class="card-header">
              <div class="card-header-left">
                <span class="radicado-badge">#INS-{{ ins.inscripcion_id }}</span>
                <span class="date-badge">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                    <line x1="16" y1="2" x2="16" y2="6" />
                    <line x1="8" y1="2" x2="8" y2="6" />
                    <line x1="3" y1="10" x2="21" y2="10" />
                  </svg>
                  Radicado el {{ formatearFechaTexto(ins.fecha_inscripcion) }}
                </span>
              </div>

              <!-- CHIP DE ESTADO -->
              <div class="card-header-right" style="display:flex;flex-direction:column;align-items:flex-end;gap:6px;">
                <span
                  class="status-pill"
                  :class="'pill-' + clasificarEstado(ins.estado_inscripcion)"
                >
                  <span v-if="clasificarEstado(ins.estado_inscripcion) === 'espera'">En Espera de Revisión</span>
                  <span v-else-if="clasificarEstado(ins.estado_inscripcion) === 'aprobadas'">Inscrito (Aprobada)</span>
                  <span v-else-if="clasificarEstado(ins.estado_inscripcion) === 'devueltas'">Devuelta (Requiere Corrección)</span>
                  <span v-else-if="clasificarEstado(ins.estado_inscripcion) === 'rechazadas'">Solicitud Rechazada</span>
                </span>

                <template v-if="clasificarEstado(ins.estado_inscripcion) === 'aprobadas' && resumenCuotas(ins).esCuotas">
                  <span
                    v-if="resumenCuotas(ins).pendientes > 0"
                    style="font-size:0.75rem;font-weight:700;padding:3px 9px;border-radius:9999px;background:#FFF7ED;color:#C2410C;border:1px solid #FED7AA;"
                  >
                    Debe {{ resumenCuotas(ins).pendientes }} cuota(s) &bull; Saldo: {{ formatearPrecio(resumenCuotas(ins).saldoPendiente) }}
                  </span>
                  <span
                    v-else
                    style="font-size:0.75rem;font-weight:700;padding:3px 9px;border-radius:9999px;background:#ECFDF5;color:#047857;border:1px solid #A7F3D0;"
                  >
                    Al día ({{ resumenCuotas(ins).total }}/{{ resumenCuotas(ins).total }} cuotas)
                  </span>
                </template>
              </div>
            </header>

            <!-- CUERPO DE LA TARJETA: INFORMACIÓN DEL CURSO -->
            <div class="card-body">
              <div class="course-main-info">
                <div class="course-tags-row">
                  <span class="tag-modality">{{ ins.oferta_academica?.modalidad || 'Presencial' }}</span>
                  <span class="tag-periodo">Periodo {{ formatearPeriodo(ins.oferta_academica?.periodo_academico) }}</span>
                  <span class="tag-intensity">{{ ins.oferta_academica?.intensidad_horaria || 40 }} Horas</span>
                  <span class="tag-campus">Seccional Palmira</span>
                </div>
                <h3 class="course-title">{{ ins.oferta_academica?.nombre || 'Programa Académico' }}</h3>
              </div>

              <div class="course-financial-info">
                <span class="fin-label">Inversión del Programa</span>
                <strong class="fin-value">{{ formatearPrecio(ins.oferta_academica?.precio_base) }}</strong>
              </div>
            </div>

            <!-- OBSERVACIONES / FEEDBACK DE COORDINACIÓN (SI FUE DEVUELTA O RECHAZADA) -->
            <div
              v-if="ins.revisiones && ins.revisiones.length > 0 && ['devueltas', 'rechazadas'].includes(clasificarEstado(ins.estado_inscripcion))"
              class="feedback-box"
              :class="'feedback-' + clasificarEstado(ins.estado_inscripcion)"
            >
              <div class="feedback-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="12" cy="12" r="10" />
                  <line x1="12" y1="8" x2="12" y2="12" />
                  <line x1="12" y1="16" x2="12.01" y2="16" />
                </svg>
              </div>
              <div class="feedback-text">
                <strong>Observaciones de Coordinación:</strong>
                <p>{{ ins.revisiones[0]?.observacion_general || ins.revisiones[0]?.observaciones || 'Por favor verifica tus documentos y vuelve a adjuntarlos legibles.' }}</p>
                <span class="feedback-date">Revisado el {{ formatearFechaTexto(ins.revisiones[0]?.fecha_revision || ins.revisiones[0]?.creado_en) }}</span>
              </div>
            </div>

            <!-- SECCIÓN DESTACADA DE DOCUMENTOS RECHAZADOS (CON BOTÓN DE CORRECCIÓN) -->
            <div
              v-if="clasificarEstado(ins.estado_inscripcion) === 'devueltas' && docsRechazados(ins).length > 0"
              class="rejected-docs-alert-card"
            >
              <div class="rejected-alert-header">
                <div class="alert-icon-title">
                  <svg class="warning-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                    <line x1="12" y1="9" x2="12" y2="13" />
                    <line x1="12" y1="17" x2="12.01" y2="17" />
                  </svg>
                  <div>
                    <h4>Soportes con Observaciones para Corrección</h4>
                    <p>Coordinación ha devuelto los siguientes soportes. Por favor adjunta nuevos archivos corregidos para continuar:</p>
                  </div>
                </div>

                <button
                  type="button"
                  class="btn-corregir-docs"
                  @click="abrirModalCorreccion(ins)"
                >
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                  </svg>
                  <span>Corregir Soportes Rechazados</span>
                </button>
              </div>

              <div class="rejected-items-list">
                <div
                  v-for="doc in docsRechazados(ins)"
                  :key="doc.documento_inscripcion_id"
                  class="rejected-item-row"
                >
                  <div class="rejected-item-top">
                    <strong class="rejected-item-title">{{ doc.tipo_soporte }}</strong>
                    <span class="badge-item-rejected">Devuelto</span>
                  </div>
                  <div class="rejected-item-obs">
                    <span class="obs-title">Observación:</span>
                    <span class="obs-text">{{ doc.observacion || 'Documento no válido o ilegible. Reemplázalo con un archivo claro.' }}</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- PLAN DE CUOTAS Y PAGOS -->
            <div v-if="ins.liquidacion?.cuotas && ins.liquidacion.cuotas.length > 0" class="plan-cuotas-container">
              <div class="plan-cuotas-top">
                <div class="plan-cuotas-title-row">
                  <svg class="cuotas-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="2" y="5" width="20" height="14" rx="2" />
                    <line x1="2" y1="10" x2="22" y2="10" />
                  </svg>
                  <div>
                    <span class="plan-cuotas-head">
                      Plan de Pagos ({{ ins.liquidacion.modalidad_pago === 'cuotas' ? ins.liquidacion.cuotas.length + ' Cuotas' : 'Pago Único' }})
                    </span>
                    <span class="plan-cuotas-subhead">
                      Total: {{ formatearPrecio(ins.liquidacion.total_a_pagar) }}
                      <span v-if="ins.liquidacion.porcentaje_aplicado > 0" class="badge-descuento-pill">
                        -{{ ins.liquidacion.porcentaje_aplicado }}% Descuento aplicado
                      </span>
                    </span>
                  </div>
                </div>
              </div>

              <div class="cuotas-cards-grid">
                <div
                  v-for="c in ins.liquidacion.cuotas"
                  :key="c.cuota_id"
                  class="cuota-card-aspirante"
                  :class="'cuota-est-' + c.estado_pago"
                >
                  <div class="cuota-top">
                    <strong>Cuota #{{ c.numero_cuota }}</strong>
                    <span class="cuota-pill" :class="'pill-' + c.estado_pago">
                      {{ c.estado_pago === 'pagada' ? 'Pagada' : (c.estado_pago === 'en_revision' ? 'En Revisión' : (c.estado_pago === 'rechazada' ? 'Devuelta' : 'Pendiente')) }}
                    </span>
                  </div>

                  <div class="cuota-mid">
                    <span class="cuota-monto-val">{{ formatearPrecio(c.valor_esperado) }}</span>
                    <span v-if="c.valor_confirmado" class="cuota-conf-val">
                      Confirmado: {{ formatearPrecio(c.valor_confirmado) }}
                    </span>
                  </div>

                  <!-- BOTÓN PARA SUBIR COMPROBANTE CUOTA SUBSECUENTE -->
                  <div
                    v-if="c.numero_cuota > 1 && ['pendiente', 'rechazada'].includes(c.estado_pago) && !['rechazada', 'cancelada'].includes(ins.estado_inscripcion)"
                    class="cuota-bot-action"
                  >
                    <button
                      type="button"
                      class="btn-subir-cuota-action"
                      @click="abrirModalCuota(ins, c)"
                    >
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="17 8 12 3 7 8" />
                        <line x1="12" y1="3" x2="12" y2="15" />
                      </svg>
                      <span>Subir Comprobante</span>
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- DOCUMENTOS SOPORTE ADJUNTOS EN GOOGLE DRIVE -->
            <footer class="card-footer">
              <div class="docs-section-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                  <polyline points="14 2 14 8 20 8" />
                </svg>
                <span>Documentos Oficiales Adjuntos:</span>
              </div>

              <div v-if="ins.documentos && ins.documentos.length > 0" class="docs-chips-grid">
                <a
                  v-for="doc in ins.documentos"
                  :key="doc.documento_inscripcion_id"
                  :href="doc.url_drive_vista || `https://drive.google.com/file/d/${doc.ruta_relativa}/view`"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="doc-chip-link"
                  :class="{ 'doc-chip-rejected': doc.estado === 'rechazado' }"
                  :title="doc.estado === 'rechazado' ? 'Documento rechazado: ' + (doc.observacion || 'Requiere corrección') : 'Ver documento de soporte'"
                >
                  <svg class="drive-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/>
                    <polyline points="13 2 13 9 20 9"/>
                  </svg>
                  <span class="doc-chip-name">{{ doc.tipo_soporte }}</span>
                  <span v-if="doc.estado === 'rechazado'" class="chip-state-sub">Rechazado</span>
                  <svg class="external-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                    <polyline points="15 3 21 3 21 9" />
                    <line x1="10" y1="14" x2="21" y2="3" />
                  </svg>
                </a>
              </div>
              <p v-else class="text-sm text-muted">No se registran soportes digitales asociados a este radicado.</p>
            </footer>
          </article>
        </div>

        <!-- Paginación Institucional de Solicitudes -->
        <div class="mis-inscripciones-pagination-wrap">
          <PaginacionInstitucional
            v-model:paginaActual="paginaActual"
            v-model:porPagina="porPagina"
            :totalElementos="inscripcionesFiltradas.length"
            etiqueta="inscripciones radicadas"
            :opcionesPorPagina="[5, 10, 20]"
          />
        </div>
      </template>

        <!-- ESTADO VACÍO: SIN INSCRIPCIONES EN EL FILTRO -->
        <div v-else-if="inscripciones.length > 0" class="empty-filter-card">
          <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <circle cx="11" cy="11" r="8" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <h3>No se encontraron inscripciones</h3>
          <p>No tienes solicitudes registradas bajo el filtro "{{ filtroActivo }}" o término de búsqueda.</p>
          <button type="button" class="btn-secondary" @click="filtroActivo = 'todas'; busqueda = ''">
            Ver todas mis inscripciones
          </button>
        </div>

        <!-- ESTADO VACÍO: ASPIRANTE SIN NINGUNA INSCRIPCIÓN -->
        <div v-else class="empty-total-card">
          <div class="empty-illustration">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
              <polyline points="14 2 14 8 20 8" />
              <line x1="16" y1="13" x2="8" y2="13" />
              <line x1="16" y1="17" x2="8" y2="17" />
              <polyline points="10 9 9 9 8 9" />
            </svg>
          </div>
          <h2>Aún no tienes solicitudes de inscripción</h2>
          <p>
            Explora el catálogo oficial de diplomados, cursos y talleres de la <strong>Universidad del Valle Seccional Palmira</strong> y postúlate en línea de forma ágil y segura.
          </p>
          <button type="button" class="btn-primary" @click="irAlCatalogo">
            Explorar Catálogo de Programas
          </button>
        </div>
      </div>
    </main>

    <!-- MODAL DE CORRECCIÓN DE DOCUMENTOS RECHAZADOS (DOBLE CLIC PARA CERRAR, SIN BLUR) -->
    <div
      v-if="modalCorreccion.visible"
      class="modal-backdrop"
      @dblclick.self="cerrarModalCorreccion"
    >
      <div class="modal-card modal-correccion" role="dialog" aria-modal="true">
        <header class="modal-header">
          <div class="modal-title-wrap">
            <span class="radicado-pill">#INS-{{ modalCorreccion.inscripcion?.inscripcion_id }}</span>
            <h3 class="modal-title">Subsanar y Corregir Documentos</h3>
          </div>
          <button type="button" class="btn-close-modal" @click="cerrarModalCorreccion">&times;</button>
        </header>

        <div class="modal-body">
          <!-- Aviso informativo sobre actualización de documentos -->
          <div class="drive-cleanup-banner">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" />
              <line x1="12" y1="16" x2="12" y2="12" />
              <line x1="12" y1="8" x2="12.01" y2="8" />
            </svg>
            <p>
              Adjunta los nuevos archivos para los soportes rechazados. El sistema <strong>reemplazará automáticamente el archivo anterior por el nuevo soporte actualizado</strong>. Tu inscripción regresará a estado <strong>Pendiente de Revisión</strong>.
            </p>
          </div>

          <div class="correccion-docs-list">
            <div
              v-for="doc in docsRechazados(modalCorreccion.inscripcion)"
              :key="doc.documento_inscripcion_id"
              class="correccion-doc-card"
            >
              <div class="correccion-doc-header">
                <div class="correccion-doc-title-row">
                  <svg class="file-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                    <polyline points="14 2 14 8 20 8" />
                  </svg>
                  <strong class="correccion-doc-title">{{ doc.tipo_soporte }}</strong>
                </div>
                <span class="badge-item-rejected">Rechazado</span>
              </div>

              <!-- Motivo del rechazo indicado por el revisor -->
              <div class="correccion-doc-obs">
                <strong>Motivo del rechazo indicado por Coordinación:</strong>
                <p>{{ doc.observacion || 'El archivo adjunto no cumple con los criterios de legibilidad o validez.' }}</p>
              </div>

              <!-- Input para cargar el nuevo archivo -->
              <div class="file-upload-row">
                <label :for="'file-' + doc.documento_inscripcion_id" class="btn-browse-file">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                    <polyline points="17 8 12 3 7 8" />
                    <line x1="12" y1="3" x2="12" y2="15" />
                  </svg>
                  <span>{{ modalCorreccion.nombresArchivos[doc.documento_inscripcion_id] ? 'Reemplazar archivo' : 'Seleccionar nuevo archivo' }}</span>
                </label>
                <input
                  :id="'file-' + doc.documento_inscripcion_id"
                  type="file"
                  accept=".pdf,.png,.jpg,.jpeg"
                  class="hidden-file-input"
                  @change="onArchivoSeleccionado($event, doc.documento_inscripcion_id)"
                />

                <span
                  v-if="modalCorreccion.nombresArchivos[doc.documento_inscripcion_id]"
                  class="selected-file-chip"
                >
                  {{ modalCorreccion.nombresArchivos[doc.documento_inscripcion_id] }}
                </span>
                <span v-else class="no-file-label">Formatos admitidos: PDF, JPG, PNG (Máx 10 MB)</span>
              </div>
            </div>
          </div>

          <!-- Mensajes de error o éxito -->
          <div v-if="modalCorreccion.error" class="alert-error">
            {{ modalCorreccion.error }}
          </div>
          <div v-if="modalCorreccion.exito" class="alert-success">
            {{ modalCorreccion.exito }}
          </div>
        </div>

        <footer class="modal-footer">
          <button
            type="button"
            class="btn-secondary"
            @click="cerrarModalCorreccion"
            :disabled="modalCorreccion.procesando"
          >
            Cancelar
          </button>

          <button
            type="button"
            class="btn-primary"
            @click="enviarCorreccion"
            :disabled="modalCorreccion.procesando || Object.keys(modalCorreccion.archivos).length === 0"
          >
            <span v-if="!modalCorreccion.procesando">Enviar Documentos Corregidos</span>
            <span v-else>Eliminando archivo anterior y guardando nuevo...</span>
          </button>
        </footer>
      </div>
    </div>

    <!-- MODAL DE SUBIDA DE COMPROBANTE PARA CUOTAS (DOBLE CLIC PARA CERRAR, SIN BLUR) -->
    <div
      v-if="modalCuota.visible"
      class="modal-backdrop"
      @dblclick.self="cerrarModalCuota"
    >
      <div class="modal-card modal-correccion-dialog" role="dialog" aria-modal="true">
        <header class="modal-header">
          <div class="modal-title-group">
            <span class="radicado-chip">Cuota #{{ modalCuota.cuota?.numero_cuota }}</span>
            <h3 class="modal-title">Subir Comprobante de Pago</h3>
          </div>
          <button
            type="button"
            class="btn-close-modal"
            @click="cerrarModalCuota"
            :disabled="modalCuota.procesando"
            aria-label="Cerrar modal"
          >
            &times;
          </button>
        </header>

        <div class="modal-body">
          <div class="alert-info-drive">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" />
              <line x1="12" y1="16" x2="12" y2="12" />
              <line x1="12" y1="8" x2="12.01" y2="8" />
            </svg>
            <p>
              Estás registrando el soporte para la <strong>Cuota #{{ modalCuota.cuota?.numero_cuota }}</strong> por valor esperado de <strong>{{ formatearPrecio(modalCuota.cuota?.valor_esperado) }}</strong>. Tu comprobante se guardará de forma segura en la plataforma y pasará a revisión de Coordinación.
            </p>
          </div>

          <div class="upload-cuota-dropzone">
            <label class="dropzone-cuota-label">
              <input
                type="file"
                class="file-input-hidden"
                accept=".pdf,.jpg,.jpeg,.png"
                @change="onArchivoCuotaSeleccionado"
              />
              <svg class="upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="17 8 12 3 7 8" />
                <line x1="12" y1="3" x2="12" y2="15" />
              </svg>
              <span v-if="!modalCuota.nombreArchivo" class="dropzone-text">Seleccionar comprobante (PDF, JPG, PNG)</span>
              <span v-else class="dropzone-text-selected">Archivo seleccionado: <strong>{{ modalCuota.nombreArchivo }}</strong></span>
              <span class="dropzone-hint">Tamaño máximo admitido: 5 MB</span>
            </label>
          </div>

          <div v-if="modalCuota.error" class="alert-error">
            {{ modalCuota.error }}
          </div>
          <div v-if="modalCuota.exito" class="alert-success">
            {{ modalCuota.exito }}
          </div>
        </div>

        <footer class="modal-footer">
          <button
            type="button"
            class="btn-secondary"
            @click="cerrarModalCuota"
            :disabled="modalCuota.procesando"
          >
            Cancelar
          </button>
          <button
            type="button"
            class="btn-primary"
            @click="enviarComprobanteCuota"
            :disabled="modalCuota.procesando || !modalCuota.archivo"
          >
            <span v-if="!modalCuota.procesando">Enviar Comprobante</span>
            <span v-else>Enviando comprobante...</span>
          </button>
        </footer>
      </div>
    </div>

    <!-- FOOTER INSTITUCIONAL OFICIAL UNIFICADO -->
    <AppPublicFooter />
  </div>
</template>

<style scoped>
.mis-inscripciones-page {
  min-height: 100vh;
  background-color: #f8fafc;
  display: flex;
  flex-direction: column;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  color: #1e293b;
}

/* HEADER */
.app-header {
  background: #ffffff;
  border-bottom: 1px solid #e2e8f0;
  position: sticky;
  top: 0;
  z-index: 40;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.header-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0.85rem 1.5rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 1rem;
  cursor: pointer;
}

.header-logo {
  height: 48px;
  width: auto;
  object-fit: contain;
}

.header-titles {
  display: flex;
  flex-direction: column;
}

.header-system-name {
  font-size: 1.05rem;
  font-weight: 700;
  color: #0b1c30;
  line-height: 1.2;
}

.header-campus-name {
  font-size: 0.8rem;
  font-weight: 600;
  color: #c20e1a;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 1.25rem;
}

.btn-nav-catalogo {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #334155;
  padding: 0.5rem 0.9rem;
  border-radius: 6px;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-nav-catalogo:hover {
  background: #f1f5f9;
  border-color: #94a3b8;
  color: #0f172a;
}

.btn-nav-catalogo svg {
  width: 16px;
  height: 16px;
}

.user-chip {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.35rem 0.65rem;
  background: #f1f5f9;
  border-radius: 9999px;
}

.user-avatar {
  width: 32px;
  height: 32px;
  background: #0b1c30;
  color: #ffffff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.85rem;
}

.user-meta {
  display: flex;
  flex-direction: column;
  padding-right: 0.4rem;
}

.user-name {
  font-size: 0.82rem;
  font-weight: 600;
  color: #0f172a;
  max-width: 140px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.user-role {
  font-size: 0.72rem;
  color: #64748b;
}

/* MAIN CONTENT */
.main-content {
  flex: 1;
  padding: 2rem 1.5rem 4rem;
}

.content-wrapper {
  max-width: 1200px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

/* INTRO */
.breadcrumb-trail {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.82rem;
  color: #64748b;
  margin-bottom: 0.5rem;
}

.breadcrumb-item.link {
  color: #c20e1a;
  cursor: pointer;
  font-weight: 600;
}

.breadcrumb-item.link:hover {
  text-decoration: underline;
}

.breadcrumb-item.active {
  color: #334155;
  font-weight: 600;
}

.intro-headline-row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1.5rem;
  flex-wrap: wrap;
}

.page-title {
  font-size: 1.75rem;
  font-weight: 800;
  color: #0b1c30;
  margin: 0 0 0.4rem;
}

.page-subtitle {
  font-size: 0.95rem;
  color: #475569;
  max-width: 780px;
  line-height: 1.5;
  margin: 0;
}

.btn-new-inscription {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: #c20e1a;
  color: #ffffff;
  padding: 0.7rem 1.25rem;
  border-radius: 6px;
  font-weight: 700;
  font-size: 0.9rem;
  border: none;
  cursor: pointer;
  transition: background 0.2s;
  box-shadow: 0 2px 4px rgba(194, 14, 26, 0.25);
}

.btn-new-inscription:hover {
  background: #9b1d1c;
}

.btn-new-inscription svg {
  width: 18px;
  height: 18px;
}

/* KPI STRIP */
.kpi-strip {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 1rem;
}

.kpi-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 1rem 1.1rem;
  display: flex;
  flex-direction: row;
  align-items: center;
  gap: 0.85rem;
  cursor: pointer;
  transition: all 0.2s ease;
}

.kpi-icon-wrap {
  width: 40px;
  height: 40px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.kpi-icon-wrap svg {
  width: 20px;
  height: 20px;
}

.kpi-icon-navy {
  background: #eff6ff;
  color: #1e40af;
}

.kpi-icon-amber {
  background: #fef3c7;
  color: #d97706;
}

.kpi-icon-green {
  background: #dcfce7;
  color: #16a34a;
}

.kpi-icon-orange {
  background: #ffedd5;
  color: #ea580c;
}

.kpi-icon-red {
  background: #fee2e2;
  color: #dc2626;
}

.kpi-text-col {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  min-width: 0;
}

.kpi-card:hover {
  border-color: #cbd5e1;
  transform: translateY(-2px);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.kpi-card.active {
  border-color: #c20e1a;
  box-shadow: 0 0 0 2px rgba(194, 14, 26, 0.15);
}

.kpi-label {
  font-size: 0.78rem;
  font-weight: 600;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.kpi-value {
  font-size: 1.65rem;
  font-weight: 800;
  line-height: 1;
  color: #0b1c30;
}

.text-navy { color: #0b1c30; }
.text-amber { color: #d97706; }
.text-green { color: #16a34a; }
.text-orange { color: #ea580c; }
.text-red { color: #dc2626; }

/* FILTROS NAV Y BUSQUEDA */
.filters-nav-bar {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 0.75rem 1rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.nav-tabs-wrapper {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  flex-wrap: wrap;
}

.nav-tab-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.45rem 0.85rem;
  border-radius: 6px;
  border: 1px solid transparent;
  background: transparent;
  color: #475569;
  font-size: 0.86rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.nav-tab-btn:hover {
  background: #f1f5f9;
  color: #0f172a;
}

.nav-tab-btn.active {
  background: #0b1c30;
  color: #ffffff;
}

.dot-indicator {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  display: inline-block;
}

.dot-amber { background: #f59e0b; }
.dot-green { background: #22c55e; }
.dot-orange { background: #f97316; }
.dot-red { background: #ef4444; }

.tab-badge {
  background: rgba(0, 0, 0, 0.08);
  padding: 0.15rem 0.45rem;
  border-radius: 9999px;
  font-size: 0.72rem;
  font-weight: 700;
}

.nav-tab-btn.active .tab-badge {
  background: rgba(255, 255, 255, 0.2);
  color: #ffffff;
}

.search-input-box {
  position: relative;
  min-width: 280px;
}

.search-icon {
  position: absolute;
  left: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  width: 16px;
  height: 16px;
  color: #94a3b8;
}

.search-field {
  width: 100%;
  box-sizing: border-box;
  padding: 0.45rem 2rem 0.45rem 2.25rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 0.85rem;
  outline: none;
  transition: border-color 0.2s;
}

.search-field:focus {
  border-color: #c20e1a;
  box-shadow: 0 0 0 2px rgba(194, 14, 26, 0.12);
}

.btn-clear-search {
  position: absolute;
  right: 0.5rem;
  top: 50%;
  transform: translateY(-50%);
  background: transparent;
  border: none;
  font-size: 1.1rem;
  color: #94a3b8;
  cursor: pointer;
}

/* LISTADO DE TARJETAS */
.inscriptions-list {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.inscription-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
  overflow: hidden;
  transition: all 0.2s ease;
}

.inscription-card:hover {
  border-color: #cbd5e1;
  box-shadow: 0 4px 12px -2px rgba(0, 0, 0, 0.08);
}

.card-status-espera { border-left: 5px solid #f59e0b; }
.card-status-aprobadas { border-left: 5px solid #16a34a; }
.card-status-devueltas { border-left: 5px solid #ea580c; }
.card-status-rechazadas { border-left: 5px solid #dc2626; }

/* CABECERA TARJETA */
.card-header {
  padding: 1rem 1.25rem;
  background: #fafafa;
  border-bottom: 1px solid #f1f5f9;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.card-header-left {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.radicado-badge {
  font-family: monospace;
  font-size: 0.88rem;
  font-weight: 700;
  background: #0b1c30;
  color: #ffffff;
  padding: 0.2rem 0.55rem;
  border-radius: 4px;
}

.date-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.82rem;
  color: #64748b;
  font-weight: 500;
}

.date-badge svg {
  width: 14px;
  height: 14px;
}

/* CHIPS DE ESTADO */
.status-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.3rem 0.75rem;
  border-radius: 9999px;
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.2px;
}

.pill-espera {
  background: #fef3c7;
  color: #b45309;
}

.pill-aprobadas {
  background: #dcfce7;
  color: #15803d;
}

.pill-devueltas {
  background: #ffedd5;
  color: #c2410c;
}

.pill-rechazadas {
  background: #fee2e2;
  color: #b91c1c;
}

/* CUERPO TARJETA */
.card-body {
  padding: 1.25rem;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1.5rem;
  flex-wrap: wrap;
}

.course-main-info {
  flex: 1;
  min-width: 280px;
}

.course-tags-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.45rem;
  flex-wrap: wrap;
}

.tag-modality {
  background: #e0f2fe;
  color: #0369a1;
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.15rem 0.5rem;
  border-radius: 4px;
  text-transform: uppercase;
}

.tag-periodo {
  background: #f1f5f9;
  color: #475569;
  font-size: 0.75rem;
  font-weight: 600;
  padding: 0.15rem 0.5rem;
  border-radius: 4px;
}

.tag-intensity {
  background: #f8fafc;
  color: #64748b;
  font-size: 0.75rem;
  font-weight: 600;
  padding: 0.15rem 0.5rem;
  border-radius: 4px;
  border: 1px solid #e2e8f0;
}

.tag-campus {
  font-size: 0.75rem;
  color: #c20e1a;
  font-weight: 600;
}

.course-title {
  font-size: 1.25rem;
  font-weight: 700;
  color: #0b1c30;
  margin: 0;
  line-height: 1.3;
}

.course-financial-info {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  text-align: right;
}

.fin-label {
  font-size: 0.75rem;
  color: #64748b;
  text-transform: uppercase;
  font-weight: 600;
}

.fin-value {
  font-size: 1.25rem;
  font-weight: 800;
  color: #0b1c30;
}

/* FEEDBACK BOX */
.feedback-box {
  margin: 0 1.25rem 1rem;
  padding: 0.85rem 1rem;
  border-radius: 6px;
  display: flex;
  gap: 0.75rem;
  align-items: flex-start;
}

.feedback-devueltas {
  background: #fff7ed;
  border: 1px solid #fed7aa;
}

.feedback-rechazadas {
  background: #fef2f2;
  border: 1px solid #fecaca;
}

.feedback-icon svg {
  width: 20px;
  height: 20px;
  color: #ea580c;
}

.feedback-rechazadas .feedback-icon svg {
  color: #dc2626;
}

.feedback-text strong {
  display: block;
  font-size: 0.84rem;
  color: #9a3412;
  margin-bottom: 0.2rem;
}

.feedback-rechazadas .feedback-text strong {
  color: #991b1b;
}

.feedback-text p {
  font-size: 0.88rem;
  color: #334155;
  margin: 0 0 0.3rem;
  line-height: 1.4;
}

.feedback-date {
  font-size: 0.75rem;
  color: #64748b;
}

/* PIE DE TARJETA: DOCUMENTOS */
.card-footer {
  padding: 1rem 1.25rem;
  background: #f8fafc;
  border-top: 1px solid #e2e8f0;
}

.docs-section-title {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.8rem;
  font-weight: 700;
  color: #475569;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  margin-bottom: 0.65rem;
}

.docs-section-title svg {
  width: 15px;
  height: 15px;
  color: #c20e1a;
}

.docs-chips-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.doc-chip-link {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  padding: 0.4rem 0.75rem;
  border-radius: 6px;
  font-size: 0.82rem;
  font-weight: 600;
  color: #0b1c30;
  text-decoration: none;
  transition: all 0.2s ease;
}

.doc-chip-link:hover {
  background: #eff6ff;
  border-color: #3b82f6;
  color: #1d4ed8;
}

.drive-icon {
  width: 15px;
  height: 15px;
  color: #0284c7;
}

.external-icon {
  width: 13px;
  height: 13px;
  color: #94a3b8;
}

/* ESTADOS VACÍOS */
.loading-state-box,
.empty-filter-card,
.empty-total-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 3.5rem 1.5rem;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
}

.spinner {
  width: 38px;
  height: 38px;
  border: 3px solid #e2e8f0;
  border-top-color: #c20e1a;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.empty-icon {
  width: 52px;
  height: 52px;
  color: #94a3b8;
}

.empty-illustration svg {
  width: 64px;
  height: 64px;
  color: #c20e1a;
  opacity: 0.75;
}

.empty-total-card h2 {
  font-size: 1.45rem;
  font-weight: 800;
  color: #0b1c30;
  margin: 0;
}

.empty-total-card p {
  font-size: 0.95rem;
  color: #64748b;
  max-width: 520px;
  line-height: 1.5;
  margin: 0 0 0.5rem;
}

.btn-primary {
  background: #c20e1a;
  color: #ffffff;
  padding: 0.7rem 1.5rem;
  border-radius: 6px;
  font-weight: 700;
  font-size: 0.9rem;
  border: none;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-primary:hover {
  background: #9b1d1c;
}

.btn-secondary {
  background: #f1f5f9;
  color: #334155;
  padding: 0.6rem 1.25rem;
  border-radius: 6px;
  font-weight: 600;
  font-size: 0.85rem;
  border: 1px solid #cbd5e1;
  cursor: pointer;
}

.btn-secondary:hover {
  background: #e2e8f0;
}

/* SECCIÓN DESTACADA DE DOCUMENTOS RECHAZADOS */
.rejected-docs-alert-card {
  margin: 1rem 1.5rem 0.5rem;
  background: #fffafa;
  border: 1px solid #fecaca;
  border-left: 4px solid #dc2626;
  border-radius: 8px;
  padding: 1rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.rejected-alert-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
}

.alert-icon-title {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.warning-svg {
  width: 24px;
  height: 24px;
  color: #dc2626;
  flex-shrink: 0;
}

.alert-icon-title h4 {
  font-size: 0.95rem;
  font-weight: 800;
  color: #991b1b;
  margin: 0;
}

.alert-icon-title p {
  font-size: 0.8rem;
  color: #7f1d1d;
  margin: 0.15rem 0 0;
}

.btn-corregir-docs {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: #dc2626;
  color: #ffffff;
  border: none;
  border-radius: 6px;
  padding: 0.55rem 1rem;
  font-size: 0.85rem;
  font-weight: 700;
  cursor: pointer;
  transition: background 0.15s ease;
  box-shadow: 0 2px 4px rgba(220, 38, 38, 0.2);
}

.btn-corregir-docs:hover {
  background: #b91c1c;
}

.btn-corregir-docs svg {
  width: 16px;
  height: 16px;
}

.rejected-items-list {
  display: grid;
  grid-template-columns: 1fr;
  gap: 0.6rem;
  border-top: 1px solid #fee2e2;
  padding-top: 0.75rem;
}

.rejected-item-row {
  background: #ffffff;
  border: 1px solid #fca5a5;
  border-radius: 6px;
  padding: 0.65rem 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.rejected-item-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.rejected-item-title {
  font-size: 0.88rem;
  font-weight: 700;
  color: #0f172a;
}

.badge-item-rejected {
  font-size: 0.72rem;
  font-weight: 800;
  background: #fef2f2;
  color: #dc2626;
  border: 1px solid #fca5a5;
  padding: 0.15rem 0.5rem;
  border-radius: 9999px;
  text-transform: uppercase;
}

.rejected-item-obs {
  font-size: 0.82rem;
  color: #475569;
  display: flex;
  gap: 0.35rem;
  align-items: baseline;
}

.obs-title {
  font-weight: 700;
  color: #b91c1c;
}

.obs-text {
  color: #334155;
  font-style: italic;
}

.doc-chip-rejected {
  border-color: #fca5a5 !important;
  background: #fff5f5 !important;
  color: #b91c1c !important;
}

.chip-state-sub {
  font-size: 0.7rem;
  font-weight: 800;
  color: #dc2626;
  margin-left: 0.25rem;
}

/* MODAL DE CORRECCIÓN (SIN BLUR, SOLO FONDO OSCURO SÓLIDO Y DOBLE CLIC PARA SALIR) */
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 2000;
  padding: 1.5rem;
}

.modal-card {
  background: #ffffff;
  width: 100%;
  border-radius: 8px;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
  overflow: hidden;
  max-width: 650px;
}

.modal-correccion {
  max-width: 650px;
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid #e2e8f0;
  background: #ffffff;
}

.modal-title-wrap {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.radicado-pill {
  font-size: 0.75rem;
  font-weight: 800;
  background: #fee2e2;
  color: #c20e1a;
  padding: 0.25rem 0.6rem;
  border-radius: 9999px;
}

.modal-title {
  font-size: 1.1rem;
  font-weight: 800;
  color: #0b1c30;
  margin: 0;
}

.btn-close-modal {
  background: none;
  border: none;
  width: 34px;
  height: 34px;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1.65rem;
  color: #64748b;
  cursor: pointer;
  line-height: 1;
  padding: 0;
  transition: background-color 0.15s, color 0.15s;
}

.btn-close-modal:hover {
  background-color: #f1f5f9;
  color: #0f172a;
}

.modal-body {
  padding: 1.5rem;
  max-height: 70vh;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.drive-cleanup-banner {
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  color: #1e40af;
  padding: 0.85rem 1rem;
  border-radius: 6px;
  font-size: 0.82rem;
  line-height: 1.45;
  display: flex;
  gap: 0.75rem;
  align-items: flex-start;
}

.drive-cleanup-banner svg {
  width: 20px;
  height: 20px;
  flex-shrink: 0;
  color: #2563eb;
  margin-top: 0.1rem;
}

.correccion-docs-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.correccion-doc-card {
  border: 1px solid #e2e8f0;
  border-left: 4px solid #dc2626;
  border-radius: 6px;
  padding: 1rem;
  background: #ffffff;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.correccion-doc-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.correccion-doc-title-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.file-icon {
  width: 20px;
  height: 20px;
  color: #dc2626;
}

.correccion-doc-title {
  font-size: 0.92rem;
  color: #0f172a;
}

.correccion-doc-obs {
  background: #fffafa;
  border: 1px dashed #fca5a5;
  padding: 0.65rem 0.85rem;
  border-radius: 6px;
  font-size: 0.82rem;
}

.correccion-doc-obs strong {
  color: #991b1b;
  display: block;
  margin-bottom: 0.2rem;
}

.correccion-doc-obs p {
  color: #334155;
  margin: 0;
  font-style: italic;
}

.file-upload-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.hidden-file-input {
  display: none;
}

.btn-browse-file {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  padding: 0.45rem 0.85rem;
  border-radius: 4px;
  font-size: 0.82rem;
  font-weight: 700;
  color: #334155;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-browse-file:hover {
  background: #e2e8f0;
  color: #0f172a;
}

.btn-browse-file svg {
  width: 14px;
  height: 14px;
}

.selected-file-chip {
  font-size: 0.8rem;
  font-weight: 700;
  color: #059669;
  background: #ecfdf5;
  border: 1px solid #a7f3d0;
  padding: 0.35rem 0.75rem;
  border-radius: 4px;
}

.no-file-label {
  font-size: 0.78rem;
  color: #94a3b8;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  padding: 1rem 1.5rem;
  border-top: 1px solid #e2e8f0;
  background: #f8fafc;
}

.alert-error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
  padding: 0.75rem 1rem;
  border-radius: 6px;
  font-size: 0.85rem;
}

.alert-success {
  background: #ecfdf5;
  border: 1px solid #a7f3d0;
  color: #065f46;
  padding: 0.75rem 1rem;
  border-radius: 6px;
  font-size: 0.85rem;
  font-weight: 600;
}

@media (max-width: 768px) {
  .header-container {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.75rem;
  }
  .header-right {
    width: 100%;
    justify-content: space-between;
  }
  .filters-nav-bar {
    flex-direction: column;
    align-items: stretch;
  }
  .search-input-box {
    width: 100%;
    min-width: 0;
  }
  .course-financial-info {
    align-items: flex-start;
    text-align: left;
  }
}

.mis-inscripciones-pagination-wrap {
  margin-top: 20px;
  border: 1px solid #E2E8F0;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

/* Plan de Cuotas Aspirante */
.plan-cuotas-container {
  background: #F8FAFC;
  border: 1px solid #E2E8F0;
  border-radius: 10px;
  padding: 1.25rem;
  margin-bottom: 1.5rem;
}

.plan-cuotas-top {
  margin-bottom: 1rem;
}

.plan-cuotas-title-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.cuotas-icon-svg {
  width: 22px;
  height: 22px;
  color: #B91C1C;
  flex-shrink: 0;
}

.plan-cuotas-head {
  font-size: 0.95rem;
  font-weight: 700;
  color: #0F172A;
  display: block;
}

.plan-cuotas-subhead {
  font-size: 0.8rem;
  color: #64748B;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-top: 2px;
}

.badge-descuento-pill {
  font-size: 11px;
  font-weight: 700;
  color: #15803D;
  background: #DCFCE7;
  padding: 1px 6px;
  border-radius: 4px;
}

.cuotas-cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
  gap: 12px;
}

.cuota-card-aspirante {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 8px;
  padding: 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.cuota-card-aspirante.cuota-est-pagada {
  border-left: 4px solid #16A34A;
}

.cuota-card-aspirante.cuota-est-en_revision {
  border-left: 4px solid #F59E0B;
  background: #FFFDF5;
}

.cuota-card-aspirante.cuota-est-rechazada {
  border-left: 4px solid #DC2626;
  background: #FEF2F2;
}

.cuota-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  font-size: 0.85rem;
}

.cuota-pill {
  font-size: 10px;
  font-weight: 700;
  padding: 2px 6px;
  border-radius: 4px;
}

.pill-pagada {
  background: #DCFCE7;
  color: #15803D;
}

.pill-en_revision {
  background: #FEF3C7;
  color: #92400E;
}

.pill-pendiente {
  background: #F1F5F9;
  color: #475569;
}

.pill-rechazada {
  background: #FEE2E2;
  color: #991B1B;
}

.cuota-mid {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.cuota-monto-val {
  font-size: 1.05rem;
  font-weight: 800;
  color: #0F172A;
}

.cuota-conf-val {
  font-size: 0.75rem;
  color: #15803D;
  font-weight: 700;
}

.cuota-bot-action {
  margin-top: 6px;
  padding-top: 6px;
  border-top: 1px dashed #E2E8F0;
}

.btn-subir-cuota-action {
  width: 100%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  background: #B91C1C;
  color: #FFFFFF;
  border: none;
  border-radius: 6px;
  padding: 6px 10px;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-subir-cuota-action:hover {
  background: #991B1B;
}

.btn-subir-cuota-action svg {
  width: 14px;
  height: 14px;
}

/* Modal Subir Cuota Dropzone */
.alert-info-drive {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  color: #1e40af;
  padding: 0.85rem 1rem;
  border-radius: 8px;
  font-size: 0.82rem;
  line-height: 1.45;
}

.alert-info-drive svg {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
  margin-top: 2px;
}

.alert-info-drive p {
  margin: 0;
}

.file-input-hidden {
  display: none;
}

.upload-cuota-dropzone {
  margin: 1.25rem 0;
}

.dropzone-cuota-label {
  border: 2px dashed #CBD5E1;
  border-radius: 8px;
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  cursor: pointer;
  background: #F8FAFC;
  transition: all 0.2s;
  text-align: center;
}

.dropzone-cuota-label:hover {
  border-color: #B91C1C;
  background: #FEF2F2;
}

.dropzone-cuota-label svg {
  width: 32px;
  height: 32px;
  color: #B91C1C;
}

.dropzone-text {
  font-size: 0.9rem;
  font-weight: 700;
  color: #1E293B;
}

.dropzone-text-selected {
  font-size: 0.9rem;
  color: #15803D;
}

.dropzone-hint {
  font-size: 0.75rem;
  color: #64748B;
}

@media (max-width: 640px) {
  .main-content {
    padding: 1.25rem 0.85rem 2.5rem;
  }
  .content-wrapper {
    gap: 1.1rem;
  }
  .intro-headline-row {
    gap: 1rem;
  }
  .page-title {
    font-size: 1.38rem;
    line-height: 1.25;
  }
  .page-subtitle {
    font-size: 0.88rem;
  }
  .btn-new-inscription {
    width: 100%;
    justify-content: center;
  }
  .kpi-strip {
    grid-template-columns: repeat(2, 1fr);
    gap: 0.75rem;
  }
  .kpi-card {
    padding: 0.85rem;
    gap: 0.65rem;
  }
  .kpi-icon-wrap {
    width: 34px;
    height: 34px;
  }
  .kpi-value {
    font-size: 1.35rem;
  }
  .kpi-label {
    font-size: 0.72rem;
  }
  .nav-tab-btn {
    padding: 0.4rem 0.65rem;
    font-size: 0.8rem;
  }
  .card-header {
    padding: 0.85rem 1rem;
    gap: 0.65rem;
  }
  .card-header-left {
    flex-wrap: wrap;
    gap: 0.5rem;
  }
  .card-body {
    padding: 1rem;
    gap: 1rem;
  }
  .course-main-info {
    min-width: 0;
    width: 100%;
  }
  .course-title {
    font-size: 1.08rem;
  }
  .course-financial-info {
    width: 100%;
    align-items: flex-start;
    text-align: left;
    padding-top: 0.65rem;
    border-top: 1px dashed #e2e8f0;
  }
  .feedback-box {
    margin: 0 1rem 0.85rem;
    padding: 0.75rem 0.85rem;
  }
  .rejected-docs-alert-card {
    margin: 0.85rem 1rem 0.5rem;
    padding: 0.85rem 1rem;
  }
  .btn-corregir-docs {
    width: 100%;
    justify-content: center;
  }
  .plan-cuotas-container {
    padding: 0.95rem;
  }
  .cuotas-cards-grid {
    grid-template-columns: 1fr;
  }
  .card-footer {
    padding: 0.85rem 1rem;
  }
  .doc-chip-link {
    max-width: 100%;
    word-break: break-word;
  }
  .modal-backdrop {
    padding: 0.75rem;
  }
  .modal-header {
    padding: 1rem;
  }
  .modal-title-wrap {
    flex-wrap: wrap;
    gap: 0.45rem;
  }
  .modal-body {
    padding: 1rem;
    max-height: 75vh;
  }
  .modal-footer {
    flex-direction: column-reverse;
    align-items: stretch;
    padding: 0.85rem 1rem;
    gap: 0.6rem;
  }
  .modal-footer > button {
    width: 100%;
    justify-content: center;
  }
}

@media (max-width: 420px) {
  .kpi-strip {
    grid-template-columns: 1fr;
  }
}
</style>
