<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'
import apiClient from '../../services/api'
import { suscribirTiempoReal, notificarCambio } from '../../services/realtime'
import { obtenerDepartamentosColombia, obtenerCiudadesPorDepartamento } from '../../services/colombiaApi'
import AdminAspiranteDetalleModal from './AdminAspiranteDetalleModal.vue'
import PaginacionInstitucional from '../common/PaginacionInstitucional.vue'

// --- ESTADOS REACTIVOS ---
const aspirantes = ref([])
const metricas = ref({
  total: 0,
  estudiantes: 0,
  egresados: 0,
  externos: 0,
  inhabilitados: 0,
})

const catalogos = ref({
  tipos: [],
  tipos_documento: [],
  ciudades: [],
  carreras: [],
})

const cargando = ref(false)
const errorCarga = ref('')

// Filtros
const busqueda = ref('')
const filtroTipo = ref('todos')
const filtroCiudad = ref('todos')
const filtroCarrera = ref('todos')
const filtroEstado = ref('todos')

function filtrarPorCardAspirante(modo) {
  if (modo === 'todos') {
    filtroTipo.value = 'todos'
    filtroEstado.value = 'todos'
  } else if (modo === 'inhabilitado') {
    filtroTipo.value = 'todos'
    filtroEstado.value = filtroEstado.value === 'inhabilitado' ? 'todos' : 'inhabilitado'
  } else {
    filtroEstado.value = 'todos'
    filtroTipo.value = filtroTipo.value === modo ? 'todos' : modo
  }
  cargarAspirantes(false)
}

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

// Modal de detalle del aspirante
const modalDetalleAbierto = ref(false)
const aspiranteSeleccionado = ref(null)

function abrirDetalleAspirante(asp) {
  aspiranteSeleccionado.value = asp
  modalDetalleAbierto.value = true
}

// Modal de edición de aspirante (datos sustanciales + contraseña)
const modalEdicion = reactive({
  visible: false,
  aspiranteId: null,
  procesando: false,
  error: '',
  nombres: '',
  apellidos: '',
  tipo_documento_id: 1,
  numero_documento: '',
  correo: '',
  tipo_aspirante_id: 1,
  ciudad: '',
  telefono: '',
  direccion: '',
  fecha_nacimiento: '',
  nueva_contrasena: '',
  confirmar_contrasena: '',
})

const departamentosColombia = ref([])
const ciudadesColombia = ref([])
const departamentoSeleccionadoId = ref('')
const cargandoDepartamentos = ref(false)
const cargandoCiudades = ref(false)

const contrasenasCoinciden = computed(() => {
  if (!modalEdicion.nueva_contrasena && !modalEdicion.confirmar_contrasena) return null
  if (!modalEdicion.confirmar_contrasena) return null
  return modalEdicion.nueva_contrasena === modalEdicion.confirmar_contrasena
})

async function cargarDepartamentosEdicion() {
  if (departamentosColombia.value.length > 0) return
  cargandoDepartamentos.value = true
  try {
    departamentosColombia.value = await obtenerDepartamentosColombia()
  } finally {
    cargandoDepartamentos.value = false
  }
}

async function onDepartamentoEdicionChange() {
  modalEdicion.ciudad = ''
  ciudadesColombia.value = []
  if (!departamentoSeleccionadoId.value) return
  cargandoCiudades.value = true
  try {
    ciudadesColombia.value = await obtenerCiudadesPorDepartamento(departamentoSeleccionadoId.value)
  } finally {
    cargandoCiudades.value = false
  }
}

function abrirModalEditarAspirante(asp) {
  modalEdicion.aspiranteId = asp.aspirante_id
  modalEdicion.nombres = asp.nombres || ''
  modalEdicion.apellidos = asp.apellidos || ''
  modalEdicion.tipo_documento_id = asp.tipo_documento_id || 1
  modalEdicion.numero_documento = asp.numero_documento || ''
  modalEdicion.correo = asp.correo || ''
  modalEdicion.tipo_aspirante_id = asp.tipo_aspirante_id || (catalogos.value.tipos?.[0]?.tipo_aspirante_id || 1)
  modalEdicion.ciudad = asp.ciudad || ''
  modalEdicion.telefono = asp.telefono || ''
  modalEdicion.direccion = asp.direccion_residencia || asp.direccion || ''
  modalEdicion.fecha_nacimiento = asp.fecha_nacimiento ? String(asp.fecha_nacimiento).slice(0, 10) : ''
  modalEdicion.nueva_contrasena = ''
  modalEdicion.confirmar_contrasena = ''
  departamentoSeleccionadoId.value = ''
  ciudadesColombia.value = []
  cargarDepartamentosEdicion()
  modalEdicion.error = ''
  modalEdicion.procesando = false
  modalEdicion.visible = true
}

function cerrarModalEditarAspirante() {
  if (modalEdicion.procesando) return
  modalEdicion.visible = false
}

async function guardarEdicionAspirante() {
  if (!modalEdicion.aspiranteId) return
  modalEdicion.error = ''

  if (modalEdicion.nueva_contrasena && modalEdicion.nueva_contrasena.trim()) {
    const pwd = modalEdicion.nueva_contrasena.trim()
    const regexPwd = /^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/
    if (!regexPwd.test(pwd)) {
      modalEdicion.error = 'La contraseña debe tener mínimo 8 caracteres, una mayúscula, un número y un carácter especial.'
      return
    }
    if (pwd !== modalEdicion.confirmar_contrasena.trim()) {
      modalEdicion.error = 'Las contraseñas no coinciden.'
      return
    }
  }

  modalEdicion.procesando = true
  try {
    const payload = {
      nombres: modalEdicion.nombres.trim(),
      apellidos: modalEdicion.apellidos.trim(),
      tipo_documento_id: Number(modalEdicion.tipo_documento_id),
      numero_documento: modalEdicion.numero_documento.trim(),
      correo: modalEdicion.correo.trim().toLowerCase(),
      tipo_aspirante_id: Number(modalEdicion.tipo_aspirante_id),
      ciudad: modalEdicion.ciudad.trim(),
      telefono: modalEdicion.telefono.trim(),
      direccion: modalEdicion.direccion.trim(),
      fecha_nacimiento: modalEdicion.fecha_nacimiento || null,
    }
    if (modalEdicion.nueva_contrasena.trim()) {
      payload.nueva_contrasena = modalEdicion.nueva_contrasena.trim()
    }

    const res = await apiClient.put(`/admin/aspirantes/${modalEdicion.aspiranteId}`, payload)
    modalEdicion.visible = false
    mostrarNotificacion(res.data?.message || 'Aspirante actualizado correctamente.', 'success')
    await cargarAspirantes(true)
    notificarCambio('aspirante_actualizado')
  } catch (err) {
    const errs = err.response?.data?.errors
    if (errs) {
      modalEdicion.error = Object.values(errs).flat().join(' ')
    } else {
      modalEdicion.error = err.response?.data?.message || err.response?.data?.error || 'Error al actualizar los datos del aspirante.'
    }
  } finally {
    modalEdicion.procesando = false
  }
}

// Modal de confirmación para Bloqueo / Desbloqueo (Inhabilitación)
const confirmBloqueo = reactive({
  visible: false,
  aspirante: null,
  procesando: false,
})

function solicitarToggleEstado(asp) {
  confirmBloqueo.aspirante = asp
  confirmBloqueo.visible = true
}

async function ejecutarToggleEstado() {
  if (!confirmBloqueo.aspirante) return
  confirmBloqueo.procesando = true
  try {
    const aspId = confirmBloqueo.aspirante.aspirante_id
    const res = await apiClient.patch(`/admin/aspirantes/${aspId}/toggle-estado`)
    const nuevoEstado = res.data.nuevo_estado

    // Actualizar localmente
    confirmBloqueo.aspirante.estado_cuenta = nuevoEstado
    const itemEnLista = aspirantes.value.find((a) => a.aspirante_id === aspId)
    if (itemEnLista) {
      itemEnLista.estado_cuenta = nuevoEstado
    }

    // Actualizar métricas locales
    if (nuevoEstado === 'bloqueado') {
      metricas.value.inhabilitados++
    } else {
      metricas.value.inhabilitados = Math.max(0, metricas.value.inhabilitados - 1)
    }

    mostrarNotificacion(res.data.message || 'Estado actualizado correctamente.', 'success')
    confirmBloqueo.visible = false
    notificarCambio('aspirante_estado_toggle')
  } catch (err) {
    console.error('Error al cambiar estado del aspirante:', err)
    mostrarNotificacion('No se pudo actualizar el estado de la cuenta.', 'error')
  } finally {
    confirmBloqueo.procesando = false
  }
}

// --- CARGA DE DATOS ---
async function cargarAspirantes(silencioso = false) {
  if (!silencioso) cargando.value = true
  errorCarga.value = ''
  try {
    const params = {}
    if (busqueda.value.trim()) params.q = busqueda.value.trim()
    if (filtroTipo.value !== 'todos') params.tipo_aspirante_id = filtroTipo.value
    if (filtroCiudad.value !== 'todos') params.ciudad = filtroCiudad.value
    if (filtroCarrera.value !== 'todos') params.carrera_id = filtroCarrera.value
    if (filtroEstado.value !== 'todos') params.estado = filtroEstado.value

    const res = await apiClient.get('/admin/aspirantes', { params })
    aspirantes.value = res.data.data || []

    if (res.data.metricas) {
      metricas.value = res.data.metricas
    }

    if (res.data.catalogos_filtros) {
      catalogos.value = res.data.catalogos_filtros
    }
  } catch (err) {
    console.error('Error al cargar aspirantes:', err)
    if (!silencioso) {
      errorCarga.value = 'No se pudo cargar el directorio de aspirantes. Intente nuevamente.'
    }
  } finally {
    cargando.value = false
  }
}

function limpiarFiltros() {
  busqueda.value = ''
  filtroTipo.value = 'todos'
  filtroCiudad.value = 'todos'
  filtroCarrera.value = 'todos'
  filtroEstado.value = 'todos'
  cargarAspirantes()
}

const hayFiltrosActivos = computed(() => {
  return (
    busqueda.value.trim() !== '' ||
    filtroTipo.value !== 'todos' ||
    filtroCiudad.value !== 'todos' ||
    filtroCarrera.value !== 'todos' ||
    filtroEstado.value !== 'todos'
  )
})

// Control de paginación institucional de aspirantes
const paginaActual = ref(1)
const porPagina = ref(10)

watch([busqueda, filtroTipo, filtroCiudad, filtroCarrera, filtroEstado], () => {
  paginaActual.value = 1
})

const aspirantesPaginados = computed(() => {
  const inicio = (paginaActual.value - 1) * porPagina.value
  return aspirantes.value.slice(inicio, inicio + porPagina.value)
})

// Deslizador horizontal superior sincronizado con la tabla
const topScrollRef = ref(null)
const tableScrollRef = ref(null)
const tablaScrollWidth = ref(0)
const tablaOverflowHorizontal = ref(false)
let syncScrollLock = false
let tableResizeObserver = null

function actualizarMetricasScrollTabla() {
  const el = tableScrollRef.value
  if (!el) {
    tablaOverflowHorizontal.value = false
    tablaScrollWidth.value = 0
    return
  }
  tablaScrollWidth.value = el.scrollWidth
  tablaOverflowHorizontal.value = el.scrollWidth > el.clientWidth + 1
  if (topScrollRef.value && Math.abs(topScrollRef.value.scrollLeft - el.scrollLeft) > 1) {
    topScrollRef.value.scrollLeft = el.scrollLeft
  }
}

function sincronizarDesdeArriba() {
  if (syncScrollLock || !topScrollRef.value || !tableScrollRef.value) return
  syncScrollLock = true
  tableScrollRef.value.scrollLeft = topScrollRef.value.scrollLeft
  requestAnimationFrame(() => {
    syncScrollLock = false
  })
}

function sincronizarDesdeTabla() {
  if (syncScrollLock || !topScrollRef.value || !tableScrollRef.value) return
  syncScrollLock = true
  topScrollRef.value.scrollLeft = tableScrollRef.value.scrollLeft
  requestAnimationFrame(() => {
    syncScrollLock = false
  })
}

watch(
  () => [aspirantesPaginados.value, cargando.value, errorCarga.value],
  async () => {
    await nextTick()
    actualizarMetricasScrollTabla()
    if (tableResizeObserver && tableScrollRef.value) {
      tableResizeObserver.disconnect()
      tableResizeObserver.observe(tableScrollRef.value)
    }
  }
)

// Helpers
function formatFecha(fechaStr) {
  if (!fechaStr) return 'No registrada'
  const limpia = String(fechaStr).split('T')[0].split(' ')[0]
  const partes = limpia.split('-')
  if (partes.length === 3) {
    const [anio, mes, dia] = partes
    const meses = [
      'ene', 'feb', 'mar', 'abr', 'may', 'jun',
      'jul', 'ago', 'sep', 'oct', 'nov', 'dic',
    ]
    const idx = parseInt(mes, 10) - 1
    if (idx >= 0 && idx < 12) {
      return `${parseInt(dia, 10)} ${meses[idx]} ${anio}`
    }
    return `${dia}/${mes}/${anio}`
  }
  return fechaStr
}

function obtenerIniciales(asp) {
  if (!asp) return 'A'
  const nombre = (asp.nombres || '').trim().split(/\s+/)[0] || ''
  const apellido = (asp.apellidos || '').trim().split(/\s+/)[0] || ''
  if (nombre && apellido) {
    return (nombre.charAt(0) + apellido.charAt(0)).toUpperCase()
  }
  const partes = (asp.nombres_apellidos || '').trim().split(/\s+/).filter(Boolean)
  if (partes.length >= 2) {
    return (partes[0].charAt(0) + partes[1].charAt(0)).toUpperCase()
  }
  return (partes[0]?.charAt(0) || 'A').toUpperCase()
}

// Suscripción tiempo real
let desuscribirRealtime = null

onMounted(async () => {
  await cargarAspirantes()
  await nextTick()
  actualizarMetricasScrollTabla()

  if (typeof ResizeObserver !== 'undefined') {
    tableResizeObserver = new ResizeObserver(() => {
      actualizarMetricasScrollTabla()
    })
    if (tableScrollRef.value) {
      tableResizeObserver.observe(tableScrollRef.value)
    }
  }
  window.addEventListener('resize', actualizarMetricasScrollTabla)

  desuscribirRealtime = suscribirTiempoReal((evento) => {
    if (evento === 'manual_sync' || evento === 'server_change') {
      cargarAspirantes(true)
    }
  })
})

onUnmounted(() => {
  if (desuscribirRealtime) desuscribirRealtime()
  if (toastTimeout) clearTimeout(toastTimeout)
  if (tableResizeObserver) tableResizeObserver.disconnect()
  window.removeEventListener('resize', actualizarMetricasScrollTabla)
})
</script>

<template>
  <div class="aspirantes-section-wrapper">
    <!-- ENCABEZADO DE SECCIÓN -->
    <div class="section-top-header">
      <div class="title-block">
        <h2 class="section-title">Directorio de Aspirantes</h2>
        <p class="section-subtitle">
          Registro centralizado de aspirantes, perfil académico Univalle, ciudad de procedencia y control de habilitación (Seccional Palmira).
        </p>
      </div>
    </div>

    <!-- TARJETAS DE MÉTRICAS GLOBALES (5 KPI CARDS) -->
    <div class="metricas-grid">
      <!-- 1. Total Aspirantes -->
      <div
        class="metric-card card-total metric-clickable"
        :class="{ 'metric-active': filtroTipo === 'todos' && filtroEstado === 'todos' }"
        @click="filtrarPorCardAspirante('todos')"
        title="Mostrar todos los aspirantes"
      >
        <div class="metric-icon-box icon-red">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Total de Aspirantes</span>
          <strong class="metric-val">{{ metricas.total }}</strong>
          <span class="metric-sub">Base consolidada registrada</span>
        </div>
      </div>

      <!-- 2. Estudiantes Univalle -->
      <div
        class="metric-card card-estudiantes metric-clickable"
        :class="{ 'metric-active': filtroTipo === 'estudiantes' && filtroEstado === 'todos' }"
        @click="filtrarPorCardAspirante('estudiantes')"
        title="Filtrar estudiantes Univalle"
      >
        <div class="metric-icon-box icon-indigo">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
            <path d="M6 12v5c3 3 9 3 12 0v-5" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Estudiantes Univalle</span>
          <strong class="metric-val">{{ metricas.estudiantes }}</strong>
          <span class="metric-sub">Matriculados en pregrado/posgrado</span>
        </div>
      </div>

      <!-- 3. Egresados Univalle -->
      <div
        class="metric-card card-egresados metric-clickable"
        :class="{ 'metric-active': filtroTipo === 'egresados' && filtroEstado === 'todos' }"
        @click="filtrarPorCardAspirante('egresados')"
        title="Filtrar egresados Univalle"
      >
        <div class="metric-icon-box icon-blue">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Egresados Univalle</span>
          <strong class="metric-val">{{ metricas.egresados }}</strong>
          <span class="metric-sub">Comunidad graduada</span>
        </div>
      </div>

      <!-- 4. Comunidad Externa -->
      <div
        class="metric-card card-externos metric-clickable"
        :class="{ 'metric-active': filtroTipo === 'externos' && filtroEstado === 'todos' }"
        @click="filtrarPorCardAspirante('externos')"
        title="Filtrar comunidad externa"
      >
        <div class="metric-icon-box icon-emerald">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" />
            <line x1="2" y1="12" x2="22" y2="12" />
            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Comunidad Externa</span>
          <strong class="metric-val">{{ metricas.externos }}</strong>
          <span class="metric-sub">Público general y convenios</span>
        </div>
      </div>

      <!-- 5. Inhabilitados -->
      <div
        class="metric-card card-inhabilitados metric-clickable"
        :class="{ 'metric-active': filtroEstado === 'inhabilitado' }"
        @click="filtrarPorCardAspirante('inhabilitado')"
        title="Filtrar aspirantes inhabilitados"
      >
        <div class="metric-icon-box icon-rose">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" />
            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Inhabilitados</span>
          <strong class="metric-val">{{ metricas.inhabilitados }}</strong>
          <span class="metric-sub">Cuentas con acceso bloqueado</span>
        </div>
      </div>
    </div>

    <!-- BARRA DE CONTROL, FILTROS Y BÚSQUEDA ALINEADA -->
    <div class="filters-panel">
      <!-- Input de búsqueda por texto alineado -->
      <div class="search-box">
        <svg class="icon-svg search-icon" viewBox="0 0 24 24">
          <circle cx="11" cy="11" r="8" />
          <line x1="21" y1="21" x2="16.65" y2="16.65" />
        </svg>
        <input
          v-model="busqueda"
          type="text"
          class="search-input"
          placeholder="Buscar por nombre, documento o correo..."
          @input="cargarAspirantes(false)"
        />
        <button
          v-if="busqueda"
          type="button"
          class="clear-search-btn"
          @click="busqueda = ''; cargarAspirantes(false)"
          title="Limpiar búsqueda"
        >
          <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
          </svg>
        </button>
      </div>

      <!-- Controles de filtros en línea -->
      <div class="filter-controls">
        <!-- Filtro por Tipo de Aspirante -->
        <select
          v-model="filtroTipo"
          class="filter-select"
          @change="cargarAspirantes(false)"
        >
          <option value="todos">Todos los tipos</option>
          <option value="estudiantes">Estudiantes Univalle</option>
          <option value="egresados">Egresados Univalle</option>
          <option value="externos">Comunidad Externa</option>
          <option
            v-for="tipo in catalogos.tipos"
            :key="tipo.tipo_aspirante_id"
            :value="tipo.tipo_aspirante_id"
          >
            {{ tipo.nombre }}
          </option>
        </select>

        <!-- Filtro por Ciudad -->
        <select
          v-model="filtroCiudad"
          class="filter-select"
          @change="cargarAspirantes(false)"
        >
          <option value="todos">Todas las ciudades</option>
          <option
            v-for="ciudad in catalogos.ciudades"
            :key="ciudad"
            :value="ciudad"
          >
            {{ ciudad }}
          </option>
        </select>

        <!-- Filtro por Carrera Univalle -->
        <select
          v-model="filtroCarrera"
          class="filter-select"
          @change="cargarAspirantes(false)"
        >
          <option value="todos">Todos los programas</option>
          <option value="ninguna">Sin vinculación Univalle</option>
          <option
            v-for="carrera in catalogos.carreras"
            :key="carrera.carrera_id"
            :value="carrera.carrera_id"
          >
            {{ carrera.nombre }}
          </option>
        </select>

        <!-- Filtro por Estado de Cuenta -->
        <select
          v-model="filtroEstado"
          class="filter-select"
          @change="cargarAspirantes(false)"
        >
          <option value="todos">Todos los estados</option>
          <option value="activo">Solo Activos</option>
          <option value="inhabilitado">Solo Inhabilitados</option>
        </select>

        <!-- Botón Limpiar filtros si hay alguno activo -->
        <button
          v-if="hayFiltrosActivos"
          type="button"
          class="btn-reset-filters"
          @click="limpiarFiltros"
          title="Restablecer todos los filtros"
        >
          <svg class="icon-svg icon-xs" viewBox="0 0 24 24">
            <polyline points="1 4 1 10 7 10" />
            <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10" />
          </svg>
          <span>Limpiar filtros</span>
        </button>
      </div>

      <!-- Barra de estado de filtros -->
      <div class="filters-status-bar">
        <span class="results-count">
          Mostrando <strong>{{ aspirantes.length }}</strong> aspirantes encontrados
        </span>
        <span v-if="hayFiltrosActivos" class="filters-active-badge">
          Filtros aplicados
        </span>
      </div>
    </div>

    <!-- TABLA DE ASPIRANTES -->
    <div class="table-card">
      <!-- Loading Skeleton / Spinner -->
      <div v-if="cargando && aspirantes.length === 0" class="table-loading-state">
        <div class="spinner-circle"></div>
        <span>Cargando expediente de aspirantes...</span>
      </div>

      <!-- Error State -->
      <div v-else-if="errorCarga" class="table-error-state">
        <svg class="icon-svg icon-lg text-danger" viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="10" />
          <line x1="12" y1="8" x2="12" y2="12" />
          <line x1="12" y1="16" x2="12.01" y2="16" />
        </svg>
        <p class="error-text">{{ errorCarga }}</p>
        <button type="button" class="btn-retry" @click="cargarAspirantes(false)">
          Reintentar
        </button>
      </div>

      <!-- Empty State -->
      <div v-else-if="aspirantes.length === 0" class="table-empty-state">
        <div class="empty-icon-wrap">
          <svg class="icon-svg icon-xl text-muted" viewBox="0 0 24 24">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
          </svg>
        </div>
        <h3 class="empty-title">No se encontraron aspirantes</h3>
        <p class="empty-subtitle">
          No hay registros que coincidan con los criterios de búsqueda o filtros seleccionados.
        </p>
        <button
          v-if="hayFiltrosActivos"
          type="button"
          class="btn-reset-filters btn-reset-center"
          @click="limpiarFiltros"
        >
          Limpiar todos los filtros
        </button>
      </div>

      <!-- Data Table -->
      <template v-else>
        <!-- Deslizador horizontal superior sincronizado con el inferior -->
        <div
          v-show="tablaOverflowHorizontal"
          ref="topScrollRef"
          class="table-top-scrollbar"
          aria-hidden="true"
          @scroll="sincronizarDesdeArriba"
        >
          <div class="table-top-scrollbar-track" :style="{ width: tablaScrollWidth + 'px' }"></div>
        </div>

        <div
          ref="tableScrollRef"
          class="table-scroll-container"
          @scroll="sincronizarDesdeTabla"
        >
          <table class="aspirantes-table">
          <thead>
            <tr>
              <th scope="col" class="th-user">Aspirante / Identificación</th>
              <th scope="col" class="th-tipo">Tipo de Aspirante</th>
              <th scope="col" class="th-programa">Programa / Ocupación</th>
              <th scope="col" class="th-ciudad">Ciudad</th>
              <th scope="col" class="th-contacto">Contacto</th>
              <th scope="col" class="th-estado">Estado Cuenta</th>
              <th scope="col" class="th-acciones text-right">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="asp in aspirantesPaginados"
              :key="asp.aspirante_id"
              class="table-row-clickable"
              @click="abrirDetalleAspirante(asp)"
            >
              <!-- 1. Aspirante / Identificación -->
              <td class="td-user">
                <div class="user-cell-wrap">
                  <div class="user-avatar-circle">
                    {{ obtenerIniciales(asp) }}
                  </div>
                  <div class="user-info-text">
                    <strong class="user-name">{{ asp.nombres_apellidos }}</strong>
                    <span class="user-doc">
                      {{ asp.tipo_documento_abbr || 'CC' }} {{ asp.numero_documento }}
                    </span>
                  </div>
                </div>
              </td>

              <!-- 2. Tipo de Aspirante -->
              <td class="td-tipo">
                <span
                  class="badge-tipo"
                  :class="{
                    'badge-estudiante': asp.categoria_tipo === 'estudiantes',
                    'badge-egresado': asp.categoria_tipo === 'egresados',
                    'badge-externo': asp.categoria_tipo === 'externos'
                  }"
                >
                  {{ asp.tipo_aspirante }}
                </span>
              </td>

              <!-- 3. Programa / Ocupación -->
              <td class="td-programa">
                <div v-if="asp.carrera" class="carrera-info-cell">
                  <span class="carrera-name">{{ asp.carrera }}</span>
                  <span v-if="asp.carrera_codigo" class="carrera-code">Cód. {{ asp.carrera_codigo }}</span>
                </div>
                <div v-else-if="asp.informacion_laboral && asp.informacion_laboral.empresa" class="laboral-info-cell">
                  <span class="empresa-name">{{ asp.informacion_laboral.empresa }}</span>
                  <span v-if="asp.informacion_laboral.cargo" class="cargo-name">{{ asp.informacion_laboral.cargo }}</span>
                </div>
                <span v-else class="text-muted-italic">Sin vinculación específica</span>
              </td>

              <!-- 4. Ciudad -->
              <td class="td-ciudad">
                <span class="pill-ciudad">
                  <svg class="icon-svg icon-xs text-primary" viewBox="0 0 24 24">
                    <path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8z" />
                    <circle cx="12" cy="10" r="3" />
                  </svg>
                  <span>{{ asp.ciudad || 'No registrada' }}</span>
                </span>
              </td>

              <!-- 5. Contacto -->
              <td class="td-contacto">
                <div class="contacto-cell">
                  <span class="contacto-email" :title="asp.correo">{{ asp.correo || 'Sin correo' }}</span>
                  <span v-if="asp.telefono" class="contacto-tel">Tel: {{ asp.telefono }}</span>
                </div>
              </td>

              <!-- 6. Estado Cuenta -->
              <td class="td-estado">
                <span
                  class="chip-status"
                  :class="asp.estado_cuenta === 'activo' ? 'chip-active' : 'chip-blocked'"
                >
                  <span class="status-dot"></span>
                  {{ asp.estado_cuenta === 'activo' ? 'Activo' : 'Inhabilitado' }}
                </span>
              </td>

              <!-- 7. Acciones -->
              <td class="td-acciones text-right" @click.stop>
                <div class="action-buttons-group">
                  <!-- Botón Ver Expediente -->
                  <button
                    type="button"
                    class="btn-icon-action btn-view"
                    title="Ver expediente del aspirante"
                    @click="abrirDetalleAspirante(asp)"
                  >
                    <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  </button>

                  <!-- Botón Editar Aspirante y Contraseña -->
                  <button
                    type="button"
                    class="btn-icon-action btn-edit-asp"
                    title="Editar datos y restablecer contraseña"
                    @click="abrirModalEditarAspirante(asp)"
                  >
                    <svg class="icon-svg icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                    </svg>
                  </button>

                  <!-- Botón Inhabilitar / Habilitar -->
                  <button
                    type="button"
                    class="btn-icon-action"
                    :class="asp.estado_cuenta === 'activo' ? 'btn-danger-action' : 'btn-success-action'"
                    :title="asp.estado_cuenta === 'activo' ? 'Inhabilitar acceso de la cuenta' : 'Habilitar acceso de la cuenta'"
                    @click="solicitarToggleEstado(asp)"
                  >
                    <svg v-if="asp.estado_cuenta === 'activo'" class="icon-svg icon-sm" viewBox="0 0 24 24">
                      <circle cx="12" cy="12" r="10" />
                      <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                    </svg>
                    <svg v-else class="icon-svg icon-sm" viewBox="0 0 24 24">
                      <polyline points="20 6 9 17 4 12" />
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        </div>
      </template>

      <!-- Paginación Institucional de Aspirantes -->
      <PaginacionInstitucional
        v-model:paginaActual="paginaActual"
        v-model:porPagina="porPagina"
        :totalElementos="aspirantes.length"
        etiqueta="aspirantes registrados"
        :opcionesPorPagina="[10, 25, 50]"
      />
    </div>

    <!-- MODAL DE DETALLE DEL ASPIRANTE -->
    <AdminAspiranteDetalleModal
      v-model="modalDetalleAbierto"
      :aspirante="aspiranteSeleccionado"
      @cerrar="modalDetalleAbierto = false"
    />

    <!-- MODAL DE CONFIRMACIÓN DE INHABILITACIÓN / HABILITACIÓN -->
    <div
      v-if="confirmBloqueo.visible"
      class="confirm-modal-overlay"
      @click.self="confirmBloqueo.visible = false"
    >
      <div class="confirm-modal-dialog" role="dialog" aria-modal="true">
        <div
          class="confirm-icon-box"
          :class="confirmBloqueo.aspirante?.estado_cuenta === 'activo' ? 'icon-warn' : 'icon-info'"
        >
          <svg v-if="confirmBloqueo.aspirante?.estado_cuenta === 'activo'" class="icon-svg icon-md" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="8" x2="12" y2="12" />
            <line x1="12" y1="16" x2="12.01" y2="16" />
          </svg>
          <svg v-else class="icon-svg icon-md" viewBox="0 0 24 24">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
          </svg>
        </div>

        <h3 class="confirm-title">
          {{ confirmBloqueo.aspirante?.estado_cuenta === 'activo' ? '¿Inhabilitar cuenta del aspirante?' : '¿Habilitar cuenta del aspirante?' }}
        </h3>

        <p class="confirm-desc">
          <template v-if="confirmBloqueo.aspirante?.estado_cuenta === 'activo'">
            El aspirante <strong>{{ confirmBloqueo.aspirante?.nombres_apellidos }}</strong> no podrá iniciar sesión en la plataforma ni consultar sus certificados mientras su cuenta permanezca inhabilitada.
          </template>
          <template v-else>
            Se restaurará el acceso del aspirante <strong>{{ confirmBloqueo.aspirante?.nombres_apellidos }}</strong> a su portal personal.
          </template>
        </p>

        <div class="confirm-actions">
          <button
            type="button"
            class="btn-cancel"
            :disabled="confirmBloqueo.procesando"
            @click="confirmBloqueo.visible = false"
          >
            Cancelar
          </button>
          <button
            type="button"
            class="btn-confirm-action"
            :class="confirmBloqueo.aspirante?.estado_cuenta === 'activo' ? 'btn-danger-confirm' : 'btn-success-confirm'"
            :disabled="confirmBloqueo.procesando"
            @click="ejecutarToggleEstado"
          >
            {{ confirmBloqueo.procesando ? 'Procesando...' : (confirmBloqueo.aspirante?.estado_cuenta === 'activo' ? 'Sí, inhabilitar' : 'Sí, habilitar') }}
          </button>
        </div>
      </div>
    </div>

    <!-- MODAL DE EDICIÓN DE ASPIRANTE (DATOS SUSTANCIALES Y CONTRASEÑA) -->
    <div
      v-if="modalEdicion.visible"
      class="confirm-modal-overlay"
      @dblclick.self="cerrarModalEditarAspirante"
    >
      <div class="edit-asp-dialog" role="dialog" aria-modal="true">
        <header class="edit-asp-header">
          <div>
            <span class="edit-asp-badge">Gestión de Cuenta y Datos</span>
            <h3 class="edit-asp-title">Editar Aspirante</h3>
          </div>
          <button
            type="button"
            class="edit-asp-close"
            @click="cerrarModalEditarAspirante"
            :disabled="modalEdicion.procesando"
          >
            &times;
          </button>
        </header>

        <form class="edit-asp-body" @submit.prevent="guardarEdicionAspirante">
          <div class="edit-grid-2">
            <div class="edit-field">
              <label>Nombres <span class="req">*</span></label>
              <input v-model="modalEdicion.nombres" type="text" required class="edit-input" />
            </div>
            <div class="edit-field">
              <label>Apellidos <span class="req">*</span></label>
              <input v-model="modalEdicion.apellidos" type="text" required class="edit-input" />
            </div>
          </div>

          <div class="edit-grid-2">
            <div class="edit-field">
              <label>Tipo de Documento <span class="req">*</span></label>
              <select v-model="modalEdicion.tipo_documento_id" class="edit-input" required>
                <option
                  v-for="td in (catalogos.tipos_documento?.length ? catalogos.tipos_documento : [{ tipo_documento_id: 1, nombre: 'Cédula de Ciudadanía (CC)' }])"
                  :key="td.tipo_documento_id"
                  :value="td.tipo_documento_id"
                >
                  {{ td.nombre }}
                </option>
              </select>
            </div>
            <div class="edit-field">
              <label>Número de Documento <span class="req">*</span></label>
              <input v-model="modalEdicion.numero_documento" type="text" required class="edit-input" />
            </div>
          </div>

          <div class="edit-grid-2">
            <div class="edit-field">
              <label>Correo Electrónico <span class="req">*</span></label>
              <input v-model="modalEdicion.correo" type="email" required class="edit-input" />
            </div>
            <div class="edit-field">
              <label>Tipo de Aspirante <span class="req">*</span></label>
              <select v-model="modalEdicion.tipo_aspirante_id" class="edit-input" required>
                <option
                  v-for="t in catalogos.tipos"
                  :key="t.tipo_aspirante_id"
                  :value="t.tipo_aspirante_id"
                >
                  {{ t.nombre }}
                </option>
              </select>
            </div>
          </div>

          <div class="edit-grid-2">
            <div class="edit-field">
              <label>Teléfono</label>
              <input v-model="modalEdicion.telefono" type="text" class="edit-input" />
            </div>
            <div class="edit-field">
              <label>Fecha Nacimiento</label>
              <input v-model="modalEdicion.fecha_nacimiento" type="date" class="edit-input" />
            </div>
          </div>

          <div class="edit-grid-2">
            <div class="edit-field">
              <label>Departamento (para cambiar ciudad)</label>
              <select
                v-model="departamentoSeleccionadoId"
                class="edit-input"
                :disabled="cargandoDepartamentos"
                @change="onDepartamentoEdicionChange"
              >
                <option value="">{{ cargandoDepartamentos ? 'Cargando...' : 'Mantener ciudad actual' }}</option>
                <option v-for="dep in departamentosColombia" :key="dep.id" :value="dep.id">
                  {{ dep.name }}
                </option>
              </select>
            </div>
            <div class="edit-field">
              <label>Ciudad / Municipio</label>
              <select
                v-if="departamentoSeleccionadoId"
                v-model="modalEdicion.ciudad"
                class="edit-input"
                :disabled="cargandoCiudades"
              >
                <option value="">{{ cargandoCiudades ? 'Cargando municipios...' : 'Selecciona municipio...' }}</option>
                <option v-for="ciu in ciudadesColombia" :key="ciu.id || ciu.name" :value="ciu.name">
                  {{ ciu.name }}
                </option>
              </select>
              <input v-else v-model="modalEdicion.ciudad" type="text" class="edit-input" readonly />
            </div>
          </div>

          <div class="edit-password-box">
            <div class="edit-grid-2">
              <div class="edit-field">
                <label>Nueva Contraseña (opcional)</label>
                <input
                  v-model="modalEdicion.nueva_contrasena"
                  type="password"
                  autocomplete="new-password"
                  class="edit-input"
                  placeholder="Mín. 8 car., 1 mayús., 1 núm., 1 especial"
                />
              </div>
              <div class="edit-field">
                <label>Repetir Nueva Contraseña</label>
                <input
                  v-model="modalEdicion.confirmar_contrasena"
                  type="password"
                  autocomplete="new-password"
                  class="edit-input"
                  placeholder="Repite la nueva contraseña"
                />
              </div>
            </div>
            <div v-if="contrasenasCoinciden !== null" class="pwd-match-feedback" :class="contrasenasCoinciden ? 'match-ok' : 'match-err'">
              {{ contrasenasCoinciden ? '✓ Las contraseñas coinciden' : '✕ Las contraseñas no coinciden' }}
            </div>
          </div>

          <div v-if="modalEdicion.error" class="edit-error-box">
            {{ modalEdicion.error }}
          </div>

          <footer class="edit-asp-footer">
            <button type="button" class="btn-cancel-asp" @click="cerrarModalEditarAspirante" :disabled="modalEdicion.procesando">
              Cancelar
            </button>
            <button type="submit" class="btn-save-asp" :disabled="modalEdicion.procesando">
              {{ modalEdicion.procesando ? 'Guardando...' : 'Guardar Cambios' }}
            </button>
          </footer>
        </form>
      </div>
    </div>

    <!-- TOAST NOTIFICATION -->
    <transition name="toast-fade">
      <div
        v-if="toast.visible"
        class="toast-notification"
        :class="toast.tipo === 'success' ? 'toast-success' : 'toast-error'"
      >
        <svg v-if="toast.tipo === 'success'" class="icon-svg icon-sm" viewBox="0 0 24 24">
          <polyline points="20 6 9 17 4 12" />
        </svg>
        <svg v-else class="icon-svg icon-sm" viewBox="0 0 24 24">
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
/* VARIABLES INSTITUCIONALES UNIVALLE */
.aspirantes-section-wrapper {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

/* Header de Sección */
.section-top-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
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

/* GRID DE 5 MÉTRICAS */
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

.icon-indigo {
  background: #EEF2FF;
  color: #4F46E5;
  border: 1px solid #C7D2FE;
}

.icon-blue {
  background: #F0F9FF;
  color: #0284C7;
  border: 1px solid #BAE6FD;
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

/* FILTROS Y BÚSQUEDA ALINEADOS */
.filters-panel {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 12px;
  padding: 14px 18px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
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
  stroke: currentColor;
  stroke-width: 2;
  fill: none;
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
  flex-wrap: wrap;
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
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-top: 10px;
  margin-top: 2px;
  border-top: 1px solid #F1F5F9;
}

.btn-reset-center {
  align-self: center;
  margin-top: 1rem;
}

.filters-status-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-top: 0.5rem;
  border-top: 1px solid #F1F5F9;
}

.results-count {
  font-size: 0.8rem;
  color: #64748B;
}

.results-count strong {
  color: #0F172A;
}

.filters-active-badge {
  font-size: 0.72rem;
  font-weight: 700;
  color: #C20E1A;
  background: #FFF1F2;
  padding: 0.2rem 0.55rem;
  border-radius: 9999px;
  border: 1px solid #FECDD3;
}

/* TABLA CARD */
.table-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.table-top-scrollbar {
  overflow-x: auto;
  overflow-y: hidden;
  background: #F8FAFC;
  border-bottom: 1px solid #E2E8F0;
}

.table-top-scrollbar-track {
  height: 1px;
  pointer-events: none;
}

.table-scroll-container {
  overflow-x: auto;
}

.aspirantes-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.aspirantes-table thead th {
  background: #F8FAFC;
  padding: 0.85rem 1rem;
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #64748B;
  border-bottom: 1px solid #E2E8F0;
  white-space: nowrap;
}

.aspirantes-table tbody tr {
  border-bottom: 1px solid #F1F5F9;
  transition: background-color 0.15s ease;
}

.table-row-clickable {
  cursor: pointer;
}

.table-row-clickable:hover {
  background: #FFF1F2/30;
  background-color: #FFF9FA;
}

.aspirantes-table tbody td {
  padding: 0.85rem 1rem;
  font-size: 0.85rem;
  color: #334155;
  vertical-align: middle;
}

/* User cell */
.user-cell-wrap {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.user-avatar-circle {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: #FFF1F2;
  color: #C20E1A;
  border: 1px solid #FECDD3;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.95rem;
  flex-shrink: 0;
}

.user-info-text {
  display: flex;
  flex-direction: column;
}

.user-name {
  font-size: 0.88rem;
  color: #0F172A;
  font-weight: 600;
}

.user-doc {
  font-size: 0.75rem;
  color: #64748B;
}

/* Badges de Tipo */
.badge-tipo {
  display: inline-block;
  padding: 0.25rem 0.65rem;
  border-radius: 6px;
  font-size: 0.75rem;
  font-weight: 600;
  white-space: nowrap;
}

.badge-estudiante {
  background: #EEF2FF;
  color: #4F46E5;
  border: 1px solid #C7D2FE;
}

.badge-egresado {
  background: #F0F9FF;
  color: #0284C7;
  border: 1px solid #BAE6FD;
}

.badge-externo {
  background: #ECFDF5;
  color: #059669;
  border: 1px solid #A7F3D0;
}

/* Programa / Ocupación */
.carrera-info-cell,
.laboral-info-cell {
  display: flex;
  flex-direction: column;
  max-width: 240px;
}

.carrera-name,
.empresa-name {
  font-weight: 600;
  color: #0F172A;
  font-size: 0.82rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.carrera-code,
.cargo-name {
  font-size: 0.72rem;
  color: #64748B;
}

.text-muted-italic {
  font-size: 0.78rem;
  color: #94A3B8;
  font-style: italic;
}

/* Ciudad */
.pill-ciudad {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.25rem 0.6rem;
  background: #F8FAFC;
  border: 1px solid #E2E8F0;
  border-radius: 6px;
  font-size: 0.78rem;
  font-weight: 600;
  color: #334155;
  white-space: nowrap;
}

/* Contacto */
.contacto-cell {
  display: flex;
  flex-direction: column;
  font-size: 0.78rem;
}

.contacto-email {
  color: #0F172A;
  font-weight: 500;
  max-width: 180px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.contacto-tel {
  color: #64748B;
  font-size: 0.72rem;
}

/* Chips de Estado */
.chip-status {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.25rem 0.6rem;
  border-radius: 9999px;
  font-size: 0.75rem;
  font-weight: 600;
  white-space: nowrap;
}

.status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
}

.chip-active {
  background: #ECFDF5;
  color: #059669;
  border: 1px solid #A7F3D0;
}

.chip-active .status-dot {
  background: #10B981;
}

.chip-blocked {
  background: #FFF1F2;
  color: #E11D48;
  border: 1px solid #FECDD3;
}

.chip-blocked .status-dot {
  background: #F43F5E;
}

/* Acciones */
.action-buttons-group {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.btn-icon-action {
  width: 32px;
  height: 32px;
  border-radius: 6px;
  border: 1px solid #E2E8F0;
  background: #FFFFFF;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s ease;
  color: #64748B;
}

.btn-view:hover {
  background: #F0F9FF;
  border-color: #BAE6FD;
  color: #0284C7;
}

.btn-danger-action:hover {
  background: #FFF1F2;
  border-color: #FECDD3;
  color: #E11D48;
}

.btn-success-action:hover {
  background: #ECFDF5;
  border-color: #A7F3D0;
  color: #059669;
}

/* Loading & Empty states */
.table-loading-state,
.table-error-state,
.table-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 3.5rem 2rem;
  gap: 0.75rem;
  text-align: center;
}

.spinner-circle {
  width: 36px;
  height: 36px;
  border: 3px solid #E2E8F0;
  border-top-color: #C20E1A;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.empty-title {
  font-size: 1.1rem;
  font-weight: 700;
  color: #0F172A;
  margin: 0;
}

.empty-subtitle {
  font-size: 0.85rem;
  color: #64748B;
  max-width: 440px;
  margin: 0;
}

/* MODAL DE CONFIRMACIÓN */
.confirm-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  padding: 1rem;
}

.confirm-modal-dialog {
  background: #FFFFFF;
  border-radius: 14px;
  padding: 1.75rem;
  max-width: 420px;
  width: 100%;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 0.85rem;
}

.btn-edit-asp {
  background: #eff6ff;
  color: #1d4ed8;
  border: 1px solid #bfdbfe;
}

.btn-edit-asp:hover {
  background: #dbeafe;
}

.edit-asp-dialog {
  background: #ffffff;
  border-radius: 14px;
  width: 100%;
  max-width: 660px;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
}

.edit-asp-header {
  padding: 18px 22px;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.edit-asp-badge {
  display: inline-block;
  background: #fff2f4;
  color: #c20e1a;
  font-size: 11px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 6px;
  text-transform: uppercase;
}

.edit-asp-title {
  margin: 4px 0 0;
  font-size: 18px;
  font-weight: 800;
  color: #0b1c30;
}

.edit-asp-close {
  background: none;
  border: none;
  font-size: 24px;
  color: #64748b;
  cursor: pointer;
  width: 34px;
  height: 34px;
  border-radius: 6px;
}

.edit-asp-close:hover {
  background: #f1f5f9;
  color: #0b1c30;
}

.edit-asp-body {
  padding: 20px 22px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.edit-grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.edit-grid-3 {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  gap: 12px;
}

.edit-field {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.edit-field label,
.edit-password-box label {
  font-size: 12px;
  font-weight: 700;
  color: #334155;
}

.req {
  color: #c20e1a;
}

.edit-input {
  padding: 8px 11px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 13px;
  color: #0f172a;
}

.edit-password-box {
  background: #fffbeb;
  border: 1px solid #fde68a;
  border-radius: 10px;
  padding: 12px 14px;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.edit-error-box {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #b91c1c;
  padding: 10px 12px;
  border-radius: 8px;
  font-size: 12.5px;
}

.edit-asp-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding-top: 8px;
  border-top: 1px solid #e2e8f0;
}

.btn-save-asp {
  background: #c20e1a;
  color: #ffffff;
  border: none;
  padding: 9px 18px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}

.btn-save-asp:hover {
  background: #9b1d1c;
}

.btn-cancel-asp {
  background: #f1f5f9;
  color: #334155;
  border: 1px solid #cbd5e1;
  padding: 9px 18px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.btn-cancel-asp:hover:not(:disabled) {
  background: #e2e8f0;
}

.pwd-match-feedback {
  margin-top: 6px;
  font-size: 12px;
  font-weight: 600;
}

.pwd-match-feedback.match-ok {
  color: #16a34a;
}

.pwd-match-feedback.match-err {
  color: #dc2626;
}

.confirm-icon-box {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.icon-warn {
  background: #FFF1F2;
  color: #E11D48;
  border: 1px solid #FECDD3;
}

.icon-info {
  background: #ECFDF5;
  color: #059669;
  border: 1px solid #A7F3D0;
}

.confirm-title {
  font-size: 1.15rem;
  font-weight: 800;
  color: #0F172A;
  margin: 0;
}

.confirm-desc {
  font-size: 0.88rem;
  color: #64748B;
  line-height: 1.5;
  margin: 0;
}

.confirm-actions {
  display: flex;
  gap: 0.75rem;
  width: 100%;
  margin-top: 0.5rem;
}

.btn-cancel {
  flex: 1;
  padding: 0.65rem 1rem;
  background: #F1F5F9;
  border: 1px solid #CBD5E1;
  border-radius: 8px;
  font-weight: 600;
  font-size: 0.85rem;
  color: #334155;
  cursor: pointer;
}

.btn-cancel:hover:not(:disabled) {
  background: #E2E8F0;
}

.btn-confirm-action {
  flex: 1;
  padding: 0.65rem 1rem;
  border-radius: 8px;
  font-weight: 700;
  font-size: 0.85rem;
  border: none;
  cursor: pointer;
  color: #FFFFFF;
}

.btn-danger-confirm {
  background: #C20E1A;
}

.btn-danger-confirm:hover:not(:disabled) {
  background: #9B0B15;
}

.btn-success-confirm {
  background: #059669;
}

.btn-success-confirm:hover:not(:disabled) {
  background: #047857;
}

/* TOAST */
.toast-notification {
  position: fixed;
  bottom: 1.5rem;
  right: 1.5rem;
  padding: 0.75rem 1.25rem;
  border-radius: 8px;
  font-size: 0.85rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
  z-index: 10000;
}

.toast-success {
  background: #065F46;
  color: #FFFFFF;
}

.toast-error {
  background: #991B1B;
  color: #FFFFFF;
}

.toast-fade-enter-active,
.toast-fade-leave-active {
  transition: opacity 0.25s, transform 0.25s;
}

.toast-fade-enter-from,
.toast-fade-leave-to {
  opacity: 0;
  transform: translateY(10px);
}

/* ÍCONOS AUXILIARES */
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
  width: 24px;
  height: 24px;
}

.icon-lg {
  width: 32px;
  height: 32px;
}

.icon-xl {
  width: 44px;
  height: 44px;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.text-primary {
  color: #C20E1A;
}

.text-danger {
  color: #E11D48;
}

.text-muted {
  color: #94A3B8;
}

.text-right {
  text-align: right;
}
</style>
