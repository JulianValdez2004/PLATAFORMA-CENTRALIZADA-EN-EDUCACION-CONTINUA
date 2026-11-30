<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue'
import apiClient from '../../services/api'
import { suscribirTiempoReal, notificarCambio } from '../../services/realtime'
import PaginacionInstitucional from '../common/PaginacionInstitucional.vue'

// --- TABS ---
const pestanaActiva = ref('inscripciones') // 'inscripciones' | 'plantillas'

// --- ESTADOS DE INSCRIPCIONES ---
const inscripciones = ref([])
const ofertas = ref([])
const periodos = ref([])
const cargandoInscripciones = ref(false)
const errorInscripciones = ref('')

// Filtros Inscripciones
const busqueda = ref('')
const filtroPeriodo = ref('todos')
const filtroEstado = ref('todos')
const filtroOferta = ref('todas')

// Inscripciones filtradas únicamente por periodo académico (base para las KPI cards)
const inscripcionesPorPeriodo = computed(() => {
  if (filtroPeriodo.value === 'todos') {
    return inscripciones.value
  }
  return inscripciones.value.filter(
    (ins) => Number(ins.oferta_academica?.periodo_academico_id) === Number(filtroPeriodo.value)
  )
})

const ofertasFiltradasPorPeriodo = computed(() => {
  if (filtroPeriodo.value === 'todos') {
    return ofertas.value
  }
  return ofertas.value.filter(
    (of) => Number(of.periodo_academico_id) === Number(filtroPeriodo.value)
  )
})

watch(filtroPeriodo, () => {
  filtroOferta.value = 'todas'
})

// Métricas de Inscripciones (variables únicamente por el filtro de periodo académico)
const metricas = computed(() => {
  const base = inscripcionesPorPeriodo.value
  const total = base.length
  const pendientes = base.filter((i) => i.estado_inscripcion === 'pendiente').length
  const aprobadas = base.filter((i) => ['aprobada', 'aceptada'].includes(i.estado_inscripcion)).length
  const devueltas = base.filter((i) => ['devuelta', 'en_devolucion'].includes(i.estado_inscripcion)).length

  return { total, pendientes, aprobadas, devueltas }
})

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

// Lista filtrada de inscripciones
const inscripcionesFiltradas = computed(() => {
  return inscripcionesPorPeriodo.value.filter((ins) => {
    // Filtro Estado
    if (filtroEstado.value !== 'todos') {
      if (filtroEstado.value === 'aprobada') {
        if (!['aprobada', 'aceptada'].includes(ins.estado_inscripcion)) return false
      } else if (filtroEstado.value === 'devuelta') {
        if (!['devuelta', 'en_devolucion'].includes(ins.estado_inscripcion)) return false
      } else if (filtroEstado.value === 'con_cuota_revision') {
        const r = resumenCuotas(ins)
        if (!r.esCuotas || r.enRevision === 0) return false
      } else if (filtroEstado.value === 'con_saldo_pendiente') {
        const r = resumenCuotas(ins)
        if (!['aprobada', 'aceptada'].includes(ins.estado_inscripcion) || !r.esCuotas || r.pendientes === 0) return false
      } else if (ins.estado_inscripcion !== filtroEstado.value) {
        return false
      }
    }

    // Filtro Oferta
    if (filtroOferta.value !== 'todas') {
      if (String(ins.oferta_academica_id) !== String(filtroOferta.value)) return false
    }

    // Filtro Búsqueda
    if (busqueda.value.trim()) {
      const q = busqueda.value.toLowerCase().trim()
      const asp = ins.aspirante
      const nomCompleto = `${asp?.nombres || ''} ${asp?.apellidos || ''}`.toLowerCase()
      const doc = (asp?.numero_documento || '').toLowerCase()
      const prog = (ins.oferta_academica?.nombre || '').toLowerCase()
      const rad = String(ins.inscripcion_id)

      if (!nomCompleto.includes(q) && !doc.includes(q) && !prog.includes(q) && !rad.includes(q)) {
        return false
      }
    }

    return true
  })
})

// Control de paginación institucional de inscripciones
const paginaActual = ref(1)
const porPagina = ref(10)

watch([filtroEstado, filtroOferta, busqueda], () => {
  paginaActual.value = 1
})

const inscripcionesPaginadas = computed(() => {
  const inicio = (paginaActual.value - 1) * porPagina.value
  return inscripcionesFiltradas.value.slice(inicio, inicio + porPagina.value)
})

// --- ESTADOS DE PLANTILLAS / FORMATOS ---
const plantillas = ref([])
const cargandoPlantillas = ref(false)

// Control de paginación de formatos/plantillas
const paginaPlantillas = ref(1)
const porPaginaPlantillas = ref(5)

const plantillasPaginadas = computed(() => {
  const inicio = (paginaPlantillas.value - 1) * porPaginaPlantillas.value
  return plantillas.value.slice(inicio, inicio + porPaginaPlantillas.value)
})

// Modal Subir / Editar Plantilla
const modalPlantilla = reactive({
  visible: false,
  esEdicion: false,
  plantillaId: null,
  procesando: false,
  error: '',
  form: {
    nombre: '',
    tipo_soporte: 'ficha_inscripcion',
    descripcion: '',
    es_obligatorio: true,
    solo_menor_edad: false,
    archivo: null,
  },
})

// Modal Revisión de Inscripción (Aprobar / Devolver)
const modalRevision = reactive({
  visible: false,
  inscripcion: null,
  procesando: false,
  error: '',
  nuevoEstado: 'aprobada',
  observacion: '',
  valorConfirmadoRaw: 0,
  valorConfirmadoFormatted: '',
  montoDevolucionRaw: 0,
  montoDevolucionFormatted: '$ 0',
  docsRevision: [],
})

function formatMoney(val) {
  if (!val && val !== 0) return '$ 0'
  return '$ ' + Number(val).toLocaleString('es-CO', { maximumFractionDigits: 0 })
}

function formatearEstadoTabla(estado) {
  const e = String(estado || '').toLowerCase().trim()
  if (e === 'aprobada' || e === 'aceptada' || e === 'inscrito') return 'INSCRITO'
  if (e === 'en_revision') return 'EN REVISIÓN'
  if (e === 'pendiente') return 'PENDIENTE'
  if (e === 'devuelta' || e === 'en_devolucion') return 'EN DEVOLUCIÓN'
  if (e === 'rechazada') return 'RECHAZADA'
  if (e === 'cancelada') return 'CANCELADA'
  return e ? e.toUpperCase() : 'PENDIENTE'
}

function permitirSoloDigitos(e) {
  if (['Backspace', 'ArrowLeft', 'ArrowRight', 'Tab', 'Delete'].includes(e.key)) return
  if (!/^\d$/.test(e.key)) {
    e.preventDefault()
  }
}

function onPasteSoloDigitos(e) {
  const paste = (e.clipboardData || window.clipboardData).getData('text')
  if (!/^\d+$/.test(paste.trim())) {
    e.preventDefault()
  }
}

function onInputValorConfirmado(e) {
  const raw = e.target.value.replace(/\D/g, '')
  const num = raw ? parseInt(raw, 10) : 0
  modalRevision.valorConfirmadoRaw = num
  modalRevision.valorConfirmadoFormatted = num > 0 ? formatMoney(num) : ''
  e.target.value = modalRevision.valorConfirmadoFormatted
}

function onInputMontoDevolucion(e) {
  const raw = e.target.value.replace(/\D/g, '')
  const num = raw ? parseInt(raw, 10) : 0
  modalRevision.montoDevolucionRaw = num
  modalRevision.montoDevolucionFormatted = formatMoney(num)
  e.target.value = modalRevision.montoDevolucionFormatted
}

const cuotaEnGestion = reactive({
  cuotaId: null,
  accion: null,
  valorRaw: 0,
  valorFormatted: '',
  observacion: '',
  procesando: false,
  error: '',
})

function iniciarGestionCuota(cuota, accion) {
  cuotaEnGestion.cuotaId = cuota.cuota_id
  cuotaEnGestion.accion = accion
  cuotaEnGestion.error = ''
  cuotaEnGestion.procesando = false
  if (accion === 'aprobar') {
    const val = Math.round(Number(cuota.valor_esperado || 0))
    cuotaEnGestion.valorRaw = val
    cuotaEnGestion.valorFormatted = val > 0 ? formatMoney(val) : ''
    cuotaEnGestion.observacion = ''
  } else {
    cuotaEnGestion.observacion = 'Comprobante ilegible o pago incompleto.'
  }
}

function cancelarGestionCuota() {
  cuotaEnGestion.cuotaId = null
  cuotaEnGestion.accion = null
  cuotaEnGestion.error = ''
  cuotaEnGestion.procesando = false
}

function onInputValorCuota(e) {
  const raw = e.target.value.replace(/\D/g, '')
  const num = raw ? parseInt(raw, 10) : 0
  cuotaEnGestion.valorRaw = num
  cuotaEnGestion.valorFormatted = num > 0 ? formatMoney(num) : ''
  e.target.value = cuotaEnGestion.valorFormatted
}

async function confirmarGestionCuota(cuota) {
  cuotaEnGestion.error = ''
  if (cuotaEnGestion.accion === 'aprobar' && (!cuotaEnGestion.valorRaw || cuotaEnGestion.valorRaw <= 0)) {
    cuotaEnGestion.error = 'Ingresa un valor consignado válido mayor a 0.'
    return
  }
  if (cuotaEnGestion.accion === 'rechazar' && !String(cuotaEnGestion.observacion || '').trim()) {
    cuotaEnGestion.error = 'Indica el motivo del rechazo del comprobante.'
    return
  }

  cuotaEnGestion.procesando = true
  try {
    const insId = modalRevision.inscripcion.inscripcion_id
    const res = await apiClient.post(`/admin/inscripciones/${insId}/cuotas/${cuota.cuota_id}/confirmar-pago`, {
      accion: cuotaEnGestion.accion,
      valor_confirmado: cuotaEnGestion.accion === 'aprobar' ? cuotaEnGestion.valorRaw : undefined,
      observacion: cuotaEnGestion.observacion,
    })
    modalRevision.inscripcion.liquidacion = res.data.data.liquidacion
    const item = inscripciones.value.find((i) => i.inscripcion_id === insId)
    if (item) {
      item.liquidacion = res.data.data.liquidacion
    }
    const fueAprobacion = cuotaEnGestion.accion === 'aprobar'
    cancelarGestionCuota()
    mostrarNotificacion(`Cuota #${cuota.numero_cuota} ${fueAprobacion ? 'aprobada' : 'rechazada'} exitosamente.`)
  } catch (err) {
    cuotaEnGestion.error = err.response?.data?.error || 'Error al procesar la cuota.'
  } finally {
    cuotaEnGestion.procesando = false
  }
}

// Determina si algún documento evaluado se encuentra en estado rechazado
const hayDocumentosRechazados = computed(() => {
  return modalRevision.docsRevision.some((d) => d.estado === 'rechazado')
})

function cambiarEstadoDoc(doc, nuevoEstadoDoc) {
  doc.estado = nuevoEstadoDoc
  // Si se rechaza un documento y la decisión general estaba en "aprobada",
  // cambiar automáticamente a "devuelta" para guiar al revisor
  if (nuevoEstadoDoc === 'rechazado' && modalRevision.nuevoEstado === 'aprobada') {
    modalRevision.nuevoEstado = 'devuelta'
  }
}

// Toast
const toast = reactive({
  visible: false,
  mensaje: '',
  tipo: 'success',
})
let toastTimeout = null

function mostrarNotificacion(msg, tipo = 'success') {
  toast.mensaje = msg
  toast.tipo = tipo
  toast.visible = true
  if (toastTimeout) clearTimeout(toastTimeout)
  toastTimeout = setTimeout(() => {
    toast.visible = false
  }, 4000)
}

// Cargar Inscripciones desde Backend
async function cargarInscripciones(silencioso = false) {
  if (!silencioso) cargandoInscripciones.value = true
  errorInscripciones.value = ''

  try {
    const res = await apiClient.get('/admin/inscripciones')
    inscripciones.value = res.data.data || []
  } catch (err) {
    console.error('Error cargando inscripciones:', err)
    errorInscripciones.value = 'No se pudieron cargar las inscripciones.'
  } finally {
    cargandoInscripciones.value = false
  }
}

// Cargar Ofertas para el filtro
async function cargarOfertas() {
  try {
    const res = await apiClient.get('/ofertas?incluir_todas=true')
    ofertas.value = res.data.data || []
  } catch {
    ofertas.value = []
  }
}

// Cargar Periodos Académicos para el filtro y seleccionar el actual por defecto
async function cargarPeriodos() {
  try {
    const res = await apiClient.get('/catalogos')
    const lista = res.data?.periodos_academicos || []
    periodos.value = lista
    if (lista.length > 0 && filtroPeriodo.value === 'todos') {
      const actual = lista.find((p) => p.activo) || lista[0]
      if (actual) {
        filtroPeriodo.value = actual.periodo_academico_id
      }
    }
  } catch (err) {
    console.error('Error cargando periodos académicos:', err)
  }
}

// Cargar Plantillas desde Backend
async function cargarPlantillas(silencioso = false) {
  if (!silencioso) cargandoPlantillas.value = true

  try {
    const res = await apiClient.get('/admin/plantillas-documentos?todas=true')
    plantillas.value = res.data.data || []
  } catch (err) {
    console.error('Error cargando plantillas:', err)
  } finally {
    cargandoPlantillas.value = false
  }
}

// Abrir modal de revisión para una inscripción
function abrirModalRevision(ins) {
  modalRevision.inscripcion = ins
  modalRevision.observacion = ''
  modalRevision.error = ''

  // Mapear documentos para revisión individual
  modalRevision.docsRevision = (ins.documentos || []).map((doc) => ({
    documento_inscripcion_id: doc.documento_inscripcion_id,
    tipo_soporte: doc.tipo_soporte,
    ruta_relativa: doc.ruta_relativa,
    estado: doc.estado === 'rechazado' ? 'rechazado' : (doc.estado === 'cargado' ? 'valido' : doc.estado),
    observacion: doc.observacion || '',
  }))

  // Determinar valor sugerido del comprobante (Cuota 1 o Total)
  const liq = ins.liquidacion
  let valorSugerido = 0
  if (liq) {
    const cuota1 = liq.cuotas?.find(c => c.numero_cuota === 1)
    valorSugerido = cuota1?.valor_confirmado || cuota1?.valor_esperado || liq.total_a_pagar || 0
  } else if (ins.oferta_academica?.precio_base) {
    valorSugerido = ins.oferta_academica.precio_base
  }
  modalRevision.valorConfirmadoRaw = Number(valorSugerido)
  modalRevision.valorConfirmadoFormatted = modalRevision.valorConfirmadoRaw > 0 ? formatMoney(modalRevision.valorConfirmadoRaw) : ''
  const devExistente = Number(ins.monto_devolucion || 0)
  modalRevision.montoDevolucionRaw = devExistente
  modalRevision.montoDevolucionFormatted = formatMoney(devExistente)

  const tieneRechazados = modalRevision.docsRevision.some((d) => d.estado === 'rechazado')
  if (tieneRechazados) {
    modalRevision.nuevoEstado = ins.estado_inscripcion === 'rechazada' ? 'rechazada' : 'devuelta'
  } else {
    modalRevision.nuevoEstado = ins.estado_inscripcion === 'pendiente' ? 'aprobada' : ins.estado_inscripcion
  }

  modalRevision.visible = true
}

// Ejecutar cambio de estado de inscripción
async function guardarRevision() {
  if (!modalRevision.inscripcion) return

  modalRevision.procesando = true
  modalRevision.error = ''

  try {
    const insId = modalRevision.inscripcion.inscripcion_id
    const payload = {
      nuevo_estado: modalRevision.nuevoEstado,
      observacion: modalRevision.observacion,
      valor_confirmado: Number(modalRevision.valorConfirmadoRaw || 0),
      monto_devolucion: modalRevision.nuevoEstado === 'rechazada' ? Number(modalRevision.montoDevolucionRaw || 0) : 0,
      documentos: modalRevision.docsRevision.map((d) => ({
        documento_inscripcion_id: d.documento_inscripcion_id,
        estado: d.estado,
        observacion: d.estado === 'rechazado' ? d.observacion : null,
      })),
    }

    const res = await apiClient.patch(`/admin/inscripciones/${insId}/cambiar-estado`, payload)

    // Actualizar en memoria local
    modalRevision.inscripcion.estado_inscripcion = res.data.data.estado_inscripcion
    modalRevision.inscripcion.documentos = res.data.data.documentos
    if (res.data.data.liquidacion) {
      modalRevision.inscripcion.liquidacion = res.data.data.liquidacion
    }
    const item = inscripciones.value.find((i) => i.inscripcion_id === insId)
    if (item) {
      item.estado_inscripcion = res.data.data.estado_inscripcion
      item.documentos = res.data.data.documentos
      if (res.data.data.liquidacion) {
        item.liquidacion = res.data.data.liquidacion
      }
    }

    mostrarNotificacion(`Inscripción #INS-${insId} actualizada a: ${res.data.data.estado_inscripcion.toUpperCase()}`)
    modalRevision.visible = false
    notificarCambio('inscripcion_actualizada')
  } catch (err) {
    console.error('Error al actualizar estado:', err)
    modalRevision.error = err.response?.data?.error || err.response?.data?.message || 'Error al actualizar el estado.'
  } finally {
    modalRevision.procesando = false
  }
}

// Abrir URL de documento en Google Drive
function verDocumentoDrive(doc) {
  if (!doc) return
  if (doc.ruta_relativa) {
    // Si es un ID de Google Drive
    const driveUrl = `https://drive.google.com/file/d/${doc.ruta_relativa}/view`
    window.open(driveUrl, '_blank')
  } else {
    alert('El documento no tiene un enlace de Google Drive asociado.')
  }
}

// Gestión de Plantillas: Abrir modal Crear
function abrirModalPlantilla() {
  modalPlantilla.esEdicion = false
  modalPlantilla.plantillaId = null
  modalPlantilla.error = ''
  modalPlantilla.form = {
    nombre: '',
    tipo_soporte: 'ficha_inscripcion',
    descripcion: '',
    es_obligatorio: true,
    solo_menor_edad: false,
    archivo: null,
  }
  modalPlantilla.visible = true
}

function seleccionarArchivoPlantilla(event) {
  const input = event.target
  if (input.files && input.files[0]) {
    modalPlantilla.form.archivo = input.files[0]
  }
}

// Subir Plantilla a Google Drive
async function guardarPlantilla() {
  modalPlantilla.error = ''

  if (!modalPlantilla.form.nombre.trim()) {
    modalPlantilla.error = 'El nombre del formato es obligatorio.'
    return
  }
  if (!modalPlantilla.esEdicion && !modalPlantilla.form.archivo) {
    modalPlantilla.error = 'Debes seleccionar el archivo plantilla para subir a Google Drive.'
    return
  }

  modalPlantilla.procesando = true

  try {
    if (modalPlantilla.esEdicion) {
      await apiClient.put(`/admin/plantillas-documentos/${modalPlantilla.plantillaId}`, {
        nombre: modalPlantilla.form.nombre,
        descripcion: modalPlantilla.form.descripcion,
        es_obligatorio: modalPlantilla.form.es_obligatorio,
        solo_menor_edad: modalPlantilla.form.solo_menor_edad,
      })
      mostrarNotificacion('Metadatos de la plantilla actualizados exitosamente.')
    } else {
      const formData = new FormData()
      formData.append('nombre', modalPlantilla.form.nombre)
      formData.append('tipo_soporte', modalPlantilla.form.tipo_soporte)
      formData.append('descripcion', modalPlantilla.form.descripcion)
      formData.append('es_obligatorio', modalPlantilla.form.es_obligatorio ? '1' : '0')
      formData.append('solo_menor_edad', modalPlantilla.form.solo_menor_edad ? '1' : '0')
      formData.append('archivo', modalPlantilla.form.archivo)

      await apiClient.post('/admin/plantillas-documentos', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
      mostrarNotificacion('Plantilla oficial cargada exitosamente.')
    }

    modalPlantilla.visible = false
    await cargarPlantillas(false)
    notificarCambio('plantilla_actualizada')
  } catch (err) {
    console.error('Error guardando plantilla:', err)
    modalPlantilla.error = err.response?.data?.mensaje || err.response?.data?.error || 'Error al guardar la plantilla oficial.'
  } finally {
    modalPlantilla.procesando = false
  }
}

// Alternar estado activo / inactivo de plantilla
async function toggleEstadoPlantilla(plt) {
  try {
    const res = await apiClient.patch(`/admin/plantillas-documentos/${plt.plantilla_documento_id}/toggle-estado`)
    plt.activo = res.data.data.activo
    mostrarNotificacion(res.data.mensaje)
    notificarCambio('plantilla_actualizada')
  } catch (err) {
    console.error('Error al alternar estado plantilla:', err)
    mostrarNotificacion('No se pudo actualizar el estado de la plantilla.', 'error')
  }
}

// Eliminar plantilla
async function eliminarPlantilla(plt) {
  if (!confirm(`¿Estás seguro de eliminar la plantilla "${plt.nombre}"?`)) return

  try {
    await apiClient.delete(`/admin/plantillas-documentos/${plt.plantilla_documento_id}`)
    mostrarNotificacion('Plantilla eliminada exitosamente.')
    await cargarPlantillas(false)
    notificarCambio('plantilla_actualizada')
  } catch (err) {
    console.error('Error eliminando plantilla:', err)
    mostrarNotificacion('No se pudo eliminar la plantilla.', 'error')
  }
}

function formatearFecha(fechaStr) {
  if (!fechaStr) return '-'
  try {
    const f = new Date(fechaStr)
    if (isNaN(f.getTime())) return fechaStr
    return f.toLocaleDateString('es-CO', {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    })
  } catch (e) {
    return fechaStr
  }
}

let desuscribirRealtime = null

onMounted(async () => {
  await Promise.all([cargarInscripciones(), cargarOfertas(), cargarPeriodos(), cargarPlantillas()])

  desuscribirRealtime = suscribirTiempoReal((evento) => {
    if (evento === 'manual_sync' || evento === 'server_change' || evento === 'inscripcion_creada') {
      cargarInscripciones(true)
      cargarPlantillas(true)
    }
  })
})

onUnmounted(() => {
  if (desuscribirRealtime) desuscribirRealtime()
  if (toastTimeout) clearTimeout(toastTimeout)
})
</script>

<template>
  <div class="inscripciones-section-wrapper">
    <!-- ENCABEZADO -->
    <div class="section-top-header">
      <div class="title-block">
        <h2 class="section-title">Inscripciones y Documentación</h2>
        <p class="section-subtitle">
          Control de postulaciones, revisión de soportes digitales y administración de plantillas de inscripción (Seccional Palmira).
        </p>
      </div>

      <!-- BOTÓN DE ACCIÓN SEGÚN PESTAÑA -->
      <div class="header-action-wrap">
        <button
          v-if="pestanaActiva === 'plantillas'"
          type="button"
          class="btn-primary-action"
          @click="abrirModalPlantilla"
        >
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
          <span>Nueva Plantilla Oficial</span>
        </button>
      </div>
    </div>

    <!-- PESTAÑAS DE NAVEGACIÓN -->
    <div class="tabs-nav-bar">
      <button
        type="button"
        class="tab-btn"
        :class="{ active: pestanaActiva === 'inscripciones' }"
        @click="pestanaActiva = 'inscripciones'"
      >
        <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
          <path d="M15 2H9a1 1 0 0 0-1 1v2a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V3a1 1 0 0 0-1-1Z" />
          <path d="m9 14 2 2 4-4" />
        </svg>
        <span>Inscripciones Recibidas</span>
        <span class="tab-badge">{{ metricas.total }}</span>
      </button>

      <button
        type="button"
        class="tab-btn"
        :class="{ active: pestanaActiva === 'plantillas' }"
        @click="pestanaActiva = 'plantillas'"
      >
        <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
          <polyline points="14 2 14 8 20 8" />
          <line x1="16" y1="13" x2="8" y2="13" />
          <line x1="16" y1="17" x2="8" y2="17" />
        </svg>
        <span>Formatos y Plantillas Oficiales</span>
        <span class="tab-badge">{{ plantillas.length }}</span>
      </button>
    </div>

    <!-- ============================================================== -->
    <!-- PESTAÑA 1: INSCRIPCIONES RECIBIDAS                             -->
    <!-- ============================================================== -->
    <div v-if="pestanaActiva === 'inscripciones'" class="tab-content">
      <!-- 4 KPI CARDS ESTANDARIZADAS (SELECCIONABLES PARA FILTRAR) -->
      <div class="metricas-grid">
        <!-- 1. Total Inscripciones -->
        <div
          class="metric-card card-total metric-clickable"
          :class="{ 'metric-active': filtroEstado === 'todos' }"
          @click="filtroEstado = 'todos'"
          role="button"
          tabindex="0"
          title="Ver todas las inscripciones del periodo"
        >
          <div class="metric-icon-box icon-red">
            <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
              <path d="M15 2H9a1 1 0 0 0-1 1v2a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V3a1 1 0 0 0-1-1Z" />
            </svg>
          </div>
          <div class="metric-body">
            <span class="metric-label">Total Inscripciones</span>
            <strong class="metric-val">{{ metricas.total }}</strong>
            <span class="metric-sub">Solicitudes registradas</span>
          </div>
        </div>

        <!-- 2. Pendientes de Revisión -->
        <div
          class="metric-card card-pending metric-clickable"
          :class="{ 'metric-active': filtroEstado === 'pendiente' }"
          @click="filtroEstado = 'pendiente'"
          role="button"
          tabindex="0"
          title="Filtrar inscripciones pendientes de revisión"
        >
          <div class="metric-icon-box icon-amber">
            <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" />
              <polyline points="12 6 12 12 16 14" />
            </svg>
          </div>
          <div class="metric-body">
            <span class="metric-label">Pendientes de Revisión</span>
            <strong class="metric-val">{{ metricas.pendientes }}</strong>
            <span class="metric-sub">Requieren validación documental</span>
          </div>
        </div>

        <!-- 3. Aprobadas -->
        <div
          class="metric-card card-approved metric-clickable"
          :class="{ 'metric-active': filtroEstado === 'aprobada' }"
          @click="filtroEstado = 'aprobada'"
          role="button"
          tabindex="0"
          title="Filtrar inscripciones aprobadas"
        >
          <div class="metric-icon-box icon-green">
            <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
              <polyline points="22 4 12 14.01 9 11.01" />
            </svg>
          </div>
          <div class="metric-body">
            <span class="metric-label">Inscripciones Aprobadas</span>
            <strong class="metric-val">{{ metricas.aprobadas }}</strong>
            <span class="metric-sub">Documentos y pago verificados</span>
          </div>
        </div>

        <!-- 4. En Devolución -->
        <div
          class="metric-card card-return metric-clickable"
          :class="{ 'metric-active': filtroEstado === 'devuelta' }"
          @click="filtroEstado = 'devuelta'"
          role="button"
          tabindex="0"
          title="Filtrar inscripciones en devolución"
        >
          <div class="metric-icon-box icon-red">
            <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" />
              <line x1="15" y1="9" x2="9" y2="15" />
              <line x1="9" y1="9" x2="15" y2="15" />
            </svg>
          </div>
          <div class="metric-body">
            <span class="metric-label">En Devolución</span>
            <strong class="metric-val">{{ metricas.devueltas }}</strong>
            <span class="metric-sub">Observaciones enviadas</span>
          </div>
        </div>
      </div>

      <!-- BARRA DE FILTROS -->
      <div class="filters-bar-unified">
        <div class="search-wrap">
          <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <input
            type="text"
            v-model="busqueda"
            class="input-search"
            placeholder="Buscar por aspirante, cédula, programa o radicado..."
          />
          <button v-if="busqueda" type="button" class="btn-clear-search" @click="busqueda = ''">&times;</button>
        </div>

        <div class="selects-row">
          <div class="select-group">
            <label class="select-label">Periodo:</label>
            <select v-model="filtroPeriodo" class="filter-select">
              <option value="todos">Todos los periodos</option>
              <option v-for="p in periodos" :key="p.periodo_academico_id" :value="p.periodo_academico_id">
                {{ p.anio }}-{{ p.periodo }}{{ p.activo ? ' (Actual)' : '' }}
              </option>
            </select>
          </div>

          <div class="select-group">
            <label class="select-label">Estado:</label>
            <select v-model="filtroEstado" class="filter-select">
              <option value="todos">Todos los estados</option>
              <option value="pendiente">Pendientes de revisión</option>
              <option value="aprobada">Inscritos / Aprobadas</option>
              <option value="con_cuota_revision">Con cuotas por revisar</option>
              <option value="con_saldo_pendiente">Inscritos con cuotas pendientes</option>
              <option value="devuelta">En devolución</option>
            </select>
          </div>

          <div class="select-group">
            <label class="select-label">Programa:</label>
            <select v-model="filtroOferta" class="filter-select">
              <option value="todas">Todos los programas</option>
              <option v-for="of in ofertasFiltradasPorPeriodo" :key="of.oferta_academica_id" :value="of.oferta_academica_id">
                {{ of.nombre }}
              </option>
            </select>
          </div>
        </div>
      </div>

      <!-- TABLA DE INSCRIPCIONES -->
      <div class="table-card">
        <div v-if="cargandoInscripciones" class="table-loading-box">
          <div class="spinner-sm"></div>
          <span>Cargando inscripciones...</span>
        </div>

        <div v-else-if="inscripcionesFiltradas.length === 0" class="table-empty-box">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="empty-icon">
            <circle cx="11" cy="11" r="8" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <strong>No se encontraron inscripciones</strong>
          <p>No hay solicitudes que coincidan con el filtro o búsqueda actual.</p>
          <button
            v-if="busqueda || filtroEstado !== 'todos' || filtroOferta !== 'todas'"
            type="button"
            class="btn-clear-filters"
            @click="busqueda = ''; filtroEstado = 'todos'; filtroOferta = 'todas'"
          >
            Mostrar todas las inscripciones
          </button>
        </div>

        <div v-else class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Radicado</th>
                <th>Aspirante</th>
                <th>Programa Académico</th>
                <th>Fecha Solicitud</th>
                <th>Documentos de Soporte</th>
                <th>Estado</th>
                <th class="text-right">Acción</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="ins in inscripcionesPaginadas" :key="ins.inscripcion_id">
                <td>
                  <span class="radicado-pill">#INS-{{ ins.inscripcion_id }}</span>
                </td>

                <td>
                  <div class="aspirante-cell">
                    <strong class="asp-nombre">{{ ins.aspirante?.nombres }} {{ ins.aspirante?.apellidos }}</strong>
                    <span class="asp-doc">Doc: {{ ins.aspirante?.numero_documento }}</span>
                    <span class="asp-mail">{{ ins.aspirante?.usuario?.correo || ins.aspirante?.correo || 'Sin correo' }}</span>
                  </div>
                </td>

                <td>
                  <div class="program-cell">
                    <strong class="prog-name">{{ ins.oferta_academica?.nombre || 'Programa' }}</strong>
                    <span class="prog-meta">
                      {{ ins.oferta_academica?.tipo_inscripcion?.nombre || 'Educación Continua' }} &bull;
                      {{ ins.oferta_academica?.periodo_academico?.anio }}-{{ ins.oferta_academica?.periodo_academico?.periodo }}
                    </span>
                  </div>
                </td>

                <td class="text-muted text-sm">
                  {{ formatearFecha(ins.fecha_inscripcion) }}
                </td>

                <td>
                  <div class="docs-chips-list">
                    <template v-if="ins.documentos && ins.documentos.length > 0">
                      <button
                        v-for="doc in ins.documentos"
                        :key="doc.documento_inscripcion_id"
                        type="button"
                        class="doc-drive-chip"
                        @click="verDocumentoDrive(doc)"
                        :title="'Ver soporte: ' + doc.tipo_soporte"
                      >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                          <polyline points="14 2 14 8 20 8" />
                        </svg>
                        <span>{{ doc.tipo_soporte }}</span>
                      </button>
                    </template>
                    <span v-else class="text-muted text-xs">Sin documentos</span>
                  </div>
                </td>

                <td>
                  <div class="estado-stack">
                    <span
                      class="status-badge"
                      :class="{
                        'badge-pending': ['pendiente', 'en_revision'].includes(ins.estado_inscripcion),
                        'badge-approved': ['aprobada', 'aceptada'].includes(ins.estado_inscripcion),
                        'badge-return': ['devuelta', 'en_devolucion'].includes(ins.estado_inscripcion),
                      }"
                    >
                      {{ formatearEstadoTabla(ins.estado_inscripcion) }}
                    </span>

                    <template v-if="resumenCuotas(ins).esCuotas">
                      <span
                        v-if="resumenCuotas(ins).enRevision > 0"
                        class="cuota-debt-badge debt-review"
                        title="Tiene comprobante de cuota subsecuente por validar"
                      >
                        {{ resumenCuotas(ins).pagadas }}/{{ resumenCuotas(ins).total }} cuotas &bull; {{ resumenCuotas(ins).enRevision }} por revisar
                      </span>
                      <span
                        v-else-if="resumenCuotas(ins).pendientes > 0"
                        class="cuota-debt-badge debt-pending"
                        :title="`Saldo pendiente: ${formatMoney(resumenCuotas(ins).saldoPendiente)}`"
                      >
                        Debe {{ resumenCuotas(ins).pendientes }} cuota(s) &bull; {{ formatMoney(resumenCuotas(ins).saldoPendiente) }}
                      </span>
                      <span v-else class="cuota-debt-badge debt-clear">
                        Al día ({{ resumenCuotas(ins).total }}/{{ resumenCuotas(ins).total }} cuotas)
                      </span>
                    </template>
                  </div>
                </td>

                <td class="text-right">
                  <button
                    type="button"
                    class="btn-action-review"
                    @click="abrirModalRevision(ins)"
                    title="Revisar soportes y cambiar estado"
                  >
                    Revisar
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Paginación Institucional de Inscripciones -->
        <PaginacionInstitucional
          v-model:paginaActual="paginaActual"
          v-model:porPagina="porPagina"
          :totalElementos="inscripcionesFiltradas.length"
          etiqueta="solicitudes de inscripción"
          :opcionesPorPagina="[5, 10, 20, 50]"
        />
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- PESTAÑA 2: FORMATOS Y PLANTILLAS DE INSCRIPCIÓN                 -->
    <!-- ============================================================== -->
    <div v-else class="tab-content">
      <div class="templates-admin-header">
        <div>
          <h3 class="templates-title">Documentos Formato para Aspirantes</h3>
          <p class="templates-sub">
            Estos formatos se gestionan en el repositorio oficial y aparecen automáticamente en el formulario de inscripción para que los aspirantes los descarguen, diligencien y firmen.
          </p>
        </div>

        <button
          type="button"
          class="btn-primary-action"
          @click="abrirModalPlantilla"
        >
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
          <span>Subir Formato Oficial</span>
        </button>
      </div>

      <div class="table-card">
        <div v-if="cargandoPlantillas" class="table-loading-box">
          <div class="spinner-sm"></div>
          <span>Cargando plantillas oficiales...</span>
        </div>

        <div v-else-if="plantillas.length === 0" class="table-empty-box">
          <p>No hay plantillas de documentos registradas. Haz clic en "Subir Formato Oficial".</p>
        </div>

        <div v-else class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Nombre del Formato</th>
                <th>Tipo de Soporte</th>
                <th>Descripción / Instrucciones</th>
                <th>Documento</th>
                <th>Requisito</th>
                <th>Estado</th>
                <th class="text-right">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="plt in plantillasPaginadas" :key="plt.plantilla_documento_id">
                <td>
                  <div class="tpl-title-cell">
                    <strong>{{ plt.nombre }}</strong>
                    <span class="text-muted text-xs">{{ plt.nombre_archivo_original || 'Plantilla oficial' }}</span>
                  </div>
                </td>

                <td>
                  <span class="code-pill">{{ plt.tipo_soporte }}</span>
                </td>

                <td class="text-sm desc-col">
                  {{ plt.descripcion || 'Sin descripción' }}
                </td>

                <td>
                  <a
                    :href="plt.url_drive_vista || 'https://drive.google.com'"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn-drive-link"
                    title="Abrir archivo de soporte"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                      <polyline points="15 3 21 3 21 9" />
                      <line x1="10" y1="14" x2="21" y2="3" />
                    </svg>
                    <span>Ver Documento</span>
                  </a>
                </td>

                <td>
                  <div class="badges-stack">
                    <span v-if="plt.es_obligatorio" class="badge-req">Obligatorio</span>
                    <span v-if="plt.solo_menor_edad" class="badge-menor">Menores de edad</span>
                  </div>
                </td>

                <td>
                  <span class="status-badge" :class="plt.activo ? 'badge-approved' : 'badge-return'">
                    {{ plt.activo ? 'ACTIVO' : 'INACTIVO' }}
                  </span>
                </td>

                <td class="text-right">
                  <div class="row-actions">
                    <button
                      type="button"
                      class="btn-icon-action"
                      @click="toggleEstadoPlantilla(plt)"
                      :title="plt.activo ? 'Desactivar plantilla' : 'Activar plantilla'"
                    >
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18.36 6.64a9 9 0 1 1-12.73 0" />
                        <line x1="12" y1="2" x2="12" y2="12" />
                      </svg>
                    </button>

                    <button
                      type="button"
                      class="btn-icon-action btn-danger"
                      @click="eliminarPlantilla(plt)"
                      title="Eliminar formato"
                    >
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6" />
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Paginación Institucional de Formatos y Plantillas -->
        <PaginacionInstitucional
          v-model:paginaActual="paginaPlantillas"
          v-model:porPagina="porPaginaPlantillas"
          :totalElementos="plantillas.length"
          etiqueta="formatos institucionales"
          :opcionesPorPagina="[5, 10, 20]"
        />
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL DE REVISIÓN DE INSCRIPCIÓN (APROBAR / DEVOLVER)           -->
    <!-- ============================================================== -->
    <div v-if="modalRevision.visible" class="modal-backdrop" @dblclick.self="modalRevision.visible = false">
      <div class="modal-card modal-review" role="dialog" aria-modal="true">
        <header class="modal-header">
          <div class="modal-title-wrap">
            <span class="radicado-pill">#INS-{{ modalRevision.inscripcion?.inscripcion_id }}</span>
            <h3 class="modal-title">Revisión de Inscripción y Soportes</h3>
          </div>
          <button type="button" class="btn-close-modal" @click="modalRevision.visible = false">&times;</button>
        </header>

        <div class="modal-body">
          <div class="review-meta-box">
            <div>
              <strong>Aspirante:</strong>
              <p>{{ modalRevision.inscripcion?.aspirante?.nombres }} {{ modalRevision.inscripcion?.aspirante?.apellidos }}</p>
            </div>
            <div>
              <strong>Documento:</strong>
              <p>{{ modalRevision.inscripcion?.aspirante?.numero_documento }}</p>
            </div>
            <div>
              <strong>Programa:</strong>
              <p>{{ modalRevision.inscripcion?.oferta_academica?.nombre }}</p>
            </div>
            <div>
              <strong>Beneficio Institucional:</strong>
              <p>
                {{ modalRevision.inscripcion?.aspirante?.tipo_aspirante?.nombre || 'Externo' }}
                <span v-if="modalRevision.inscripcion?.liquidacion?.porcentaje_aplicado > 0" class="badge-descuento-sm">
                  (-{{ modalRevision.inscripcion?.liquidacion?.porcentaje_aplicado }}%)
                </span>
              </p>
            </div>
            <div>
              <strong>Total Liquidado:</strong>
              <p class="text-danger font-bold">
                {{ formatMoney(modalRevision.inscripcion?.liquidacion?.total_a_pagar || modalRevision.inscripcion?.oferta_academica?.precio_base || 0) }}
              </p>
            </div>
            <div>
              <strong>Modalidad de Pago:</strong>
              <p>
                <span v-if="modalRevision.inscripcion?.liquidacion?.modalidad_pago === 'cuotas'" class="badge-cuotas-pill">
                  Diferido en {{ modalRevision.inscripcion?.liquidacion?.cuotas?.length || 2 }} Cuotas
                </span>
                <span v-else class="badge-contado-pill">
                  Pago Único de Contado
                </span>
              </p>
            </div>
          </div>

          <!-- LISTA DE DOCUMENTOS SUBIDOS CON CHECKLIST DE EVALUACIÓN INDIVIDUAL -->
          <div class="review-docs-section">
            <div class="section-subheading-row">
              <h4 class="section-subheading">Evaluación de Soportes Documentales (Google Drive):</h4>
              <span class="subheading-hint">Evalúa individualmente cada documento antes de definir el estado general</span>
            </div>

            <div class="review-docs-grid">
              <div
                v-for="doc in modalRevision.docsRevision"
                :key="doc.documento_inscripcion_id"
                class="review-doc-card"
                :class="{ 'card-doc-rejected': doc.estado === 'rechazado' }"
              >
                <div class="review-doc-main-row">
                  <div class="doc-card-info">
                    <svg class="file-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                      <polyline points="14 2 14 8 20 8" />
                    </svg>
                    <div>
                      <strong class="doc-title">{{ doc.tipo_soporte }}</strong>
                      <span class="doc-status-badge" :class="'badge-' + doc.estado">
                        {{ doc.estado === 'rechazado' ? 'Rechazado' : (doc.estado === 'valido' ? 'Válido' : 'Pendiente') }}
                      </span>
                    </div>
                  </div>

                  <div class="doc-actions-right">
                    <button
                      type="button"
                      class="btn-open-drive"
                      @click="verDocumentoDrive(doc)"
                      title="Ver soporte digital"
                    >
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                        <polyline points="15 3 21 3 21 9" />
                        <line x1="10" y1="14" x2="21" y2="3" />
                      </svg>
                      <span>Ver Documento</span>
                    </button>

                    <!-- CHECKLIST TOGGLES: VÁLIDO / RECHAZADO -->
                    <div class="checklist-toggle-group">
                      <button
                        type="button"
                        class="toggle-eval-btn toggle-valid"
                        :class="{ active: doc.estado === 'valido' }"
                        @click="cambiarEstadoDoc(doc, 'valido')"
                        title="Marcar como documento válido"
                      >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                          <polyline points="20 6 9 17 4 12" />
                        </svg>
                        <span>Válido</span>
                      </button>

                      <button
                        type="button"
                        class="toggle-eval-btn toggle-reject"
                        :class="{ active: doc.estado === 'rechazado' }"
                        @click="cambiarEstadoDoc(doc, 'rechazado')"
                        title="Marcar como soporte rechazado"
                      >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                          <line x1="18" y1="6" x2="6" y2="18" />
                          <line x1="6" y1="6" x2="18" y2="18" />
                        </svg>
                        <span>Rechazado</span>
                      </button>
                    </div>
                  </div>
                </div>

                <!-- OBSERVACIÓN INDIVIDUAL CUANDO EL SOPORTE ES RECHAZADO -->
                <div v-if="doc.estado === 'rechazado'" class="doc-obs-box">
                  <label class="doc-obs-label">
                    <span class="obs-icon">✍</span> Observación individual para este documento (el aspirante deberá corregirlo):
                  </label>
                  <input
                    v-model="doc.observacion"
                    type="text"
                    class="doc-obs-input"
                    placeholder="Ej: Archivo borroso, ilegible o formato incorrecto..."
                  />
                </div>
              </div>
            </div>
          </div>

          <!-- FORMULARIO DE DECISIÓN GENERAL -->
          <div class="decision-form">
            <label class="form-label">Decisión Administrativa General:</label>

            <!-- AVISO DE RESTRICCIÓN CUANDO HAY DOCUMENTOS RECHAZADOS -->
            <div v-if="hayDocumentosRechazados" class="alert-blocked-approval">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="8" x2="12" y2="12" />
                <line x1="12" y1="16" x2="12.01" y2="16" />
              </svg>
              <span>
                <strong>Aprobación bloqueada:</strong> Existen documentos marcados como <em>Rechazados</em>. Debes seleccionar <strong>Devolver con Observación</strong> para que el aspirante subsane o <strong>Rechazar</strong>.
              </span>
            </div>

            <div class="radio-decision-group">
              <label
                class="radio-pill"
                :class="{
                  selected: modalRevision.nuevoEstado === 'aprobada',
                  'radio-pill-disabled': hayDocumentosRechazados
                }"
                :title="hayDocumentosRechazados ? 'No disponible mientras existan documentos rechazados' : 'Aprobar la inscripción'"
              >
                <input
                  type="radio"
                  value="aprobada"
                  v-model="modalRevision.nuevoEstado"
                  :disabled="hayDocumentosRechazados"
                />
                <span>Aprobar Inscripción</span>
              </label>

              <label class="radio-pill" :class="{ selected: modalRevision.nuevoEstado === 'devuelta' }">
                <input type="radio" value="devuelta" v-model="modalRevision.nuevoEstado" />
                <span>Devolver con Observación</span>
              </label>

              <label class="radio-pill" :class="{ selected: modalRevision.nuevoEstado === 'rechazada' }">
                <input type="radio" value="rechazada" v-model="modalRevision.nuevoEstado" />
                <span>Rechazar</span>
              </label>
            </div>

            <!-- REGISTRO DEL VALOR CONSIGNADO EN COMPROBANTE DE PAGO -->
            <div v-if="modalRevision.nuevoEstado === 'aprobada'" class="valor-consignado-box">
              <div class="valor-consignado-header">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="money-icon">
                  <line x1="12" y1="1" x2="12" y2="23" />
                  <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                </svg>
                <div>
                  <label class="valor-consignado-title">
                    {{
                      modalRevision.inscripcion?.liquidacion?.modalidad_pago === 'cuotas'
                        ? 'Valor consignado — Cuota #1 (Matrícula Inicial - COP)'
                        : 'Valor consignado en el comprobante (Pago Único - COP)'
                    }}
                    <span class="required">*</span>
                  </label>
                  <span class="valor-consignado-sub">
                    {{
                      modalRevision.inscripcion?.liquidacion?.modalidad_pago === 'cuotas'
                        ? 'Digita el monto verificado en el comprobante de la Cuota #1 al aprobar la inscripción. Las cuotas posteriores (#2, #3...) se validan en el Plan de Financiación.'
                        : 'Digita el monto verificado en el recibo bancario para registrarlo formalmente en el pago de la matrícula.'
                    }}
                  </span>
                </div>
              </div>

              <div class="input-money-wrap">
                <input
                  :value="modalRevision.valorConfirmadoFormatted"
                  type="text"
                  class="field-input input-money-val"
                  placeholder="$ 200.000"
                  @keypress="permitirSoloDigitos"
                  @paste="onPasteSoloDigitos"
                  @input="onInputValorConfirmado"
                />
              </div>
            </div>

            <!-- MONTO DE DEVOLUCIÓN CUANDO SE RECHAZA / CANCELA LA INSCRIPCIÓN -->
            <div v-if="modalRevision.nuevoEstado === 'rechazada'" class="valor-devolucion-box">
              <div class="valor-consignado-header">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="money-icon-red">
                  <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                  <path d="M3 3v5h5" />
                  <line x1="12" y1="8" x2="12" y2="16" />
                  <path d="M14.5 10a2.5 2.5 0 0 0-5 0c0 2 5 1 5 3a2.5 2.5 0 0 1-5 0" />
                </svg>
                <div>
                  <label class="valor-consignado-title">
                    Monto de Devolución de Dinero (COP)
                  </label>
                  <span class="valor-consignado-sub">
                    Si el aspirante realizó un depósito real y se rechaza su inscripción, ingresa el valor a reembolsar. Si el comprobante no verifica ningún pago, déjalo en <strong>$ 0</strong>.
                  </span>
                </div>
              </div>

              <div class="input-money-wrap">
                <input
                  :value="modalRevision.montoDevolucionFormatted"
                  type="text"
                  class="field-input input-money-val"
                  placeholder="$ 0"
                  @keypress="permitirSoloDigitos"
                  @paste="onPasteSoloDigitos"
                  @input="onInputMontoDevolucion"
                />
              </div>
            </div>

            <!-- PLAN DE CUOTAS SUBSECUENTES (SI APLICA) -->
            <div v-if="modalRevision.inscripcion?.liquidacion?.cuotas?.length > 1" class="admin-cuotas-plan-box">
              <span class="admin-cuotas-title">Estado del Plan de Financiación ({{ modalRevision.inscripcion.liquidacion.cuotas.length }} Cuotas):</span>
              <div class="admin-cuotas-list">
                <div
                  v-for="c in modalRevision.inscripcion.liquidacion.cuotas"
                  :key="c.cuota_id"
                  class="admin-cuota-card"
                  :class="'cuota-status-' + c.estado_pago"
                >
                  <div class="admin-cuota-row-top">
                    <div class="admin-cuota-info">
                      <strong>Cuota #{{ c.numero_cuota }}</strong>
                      <span class="cuota-monto-esperado">Esperado: {{ formatMoney(c.valor_esperado) }}</span>
                      <span v-if="c.valor_confirmado" class="cuota-monto-confirmado">
                        Confirmado: {{ formatMoney(c.valor_confirmado) }}
                      </span>
                    </div>

                    <div class="admin-cuota-estado">
                      <span class="badge-cuota-estado" :class="'badge-' + c.estado_pago">
                        {{ c.estado_pago === 'pagada' ? 'Pagada' : (c.estado_pago === 'en_revision' ? 'En Revisión' : (c.estado_pago === 'rechazada' ? 'Rechazada' : 'Pendiente')) }}
                      </span>

                      <!-- Ver comprobante si la cuota tiene soporte cargado -->
                      <button
                        v-if="c.comprobante_documento"
                        type="button"
                        class="btn-cuota-action btn-cuota-ver"
                        @click="verDocumentoDrive(c.comprobante_documento)"
                        title="Ver comprobante de esta cuota"
                      >
                        Ver Recibo
                      </button>

                      <!-- Acciones directas para cuotas posteriores (o inscripción ya aceptada) en revisión -->
                      <div
                        v-if="c.estado_pago === 'en_revision' && (c.numero_cuota > 1 || ['aceptada', 'aprobada'].includes(modalRevision.inscripcion?.estado_inscripcion)) && cuotaEnGestion.cuotaId !== c.cuota_id"
                        class="admin-cuota-actions"
                      >
                        <button
                          type="button"
                          class="btn-cuota-action btn-cuota-aprobar"
                          @click="iniciarGestionCuota(c, 'aprobar')"
                          title="Aprobar pago de esta cuota"
                        >
                          Aprobar Pago
                        </button>
                        <button
                          type="button"
                          class="btn-cuota-action btn-cuota-rechazar"
                          @click="iniciarGestionCuota(c, 'rechazar')"
                          title="Rechazar comprobante de esta cuota"
                        >
                          Rechazar
                        </button>
                      </div>
                    </div>
                  </div>

                  <!-- PANEL INTEGRADO DENTRO DEL MODAL PARA CONFIRMAR O RECHAZAR CUOTA (SIN POPUPS NATIVOS) -->
                  <div v-if="cuotaEnGestion.cuotaId === c.cuota_id" class="cuota-inline-panel">
                    <template v-if="cuotaEnGestion.accion === 'aprobar'">
                      <label class="cuota-inline-label">
                        Confirmar valor consignado para Cuota #{{ c.numero_cuota }} (COP):
                      </label>
                      <div class="cuota-inline-controls">
                        <input
                          :value="cuotaEnGestion.valorFormatted"
                          type="text"
                          class="field-input cuota-inline-input"
                          placeholder="$ 200.000"
                          @keypress="permitirSoloDigitos"
                          @paste="onPasteSoloDigitos"
                          @input="onInputValorCuota"
                        />
                        <button
                          type="button"
                          class="btn-cuota-action btn-cuota-aprobar"
                          :disabled="cuotaEnGestion.procesando"
                          @click="confirmarGestionCuota(c)"
                        >
                          {{ cuotaEnGestion.procesando ? 'Guardando...' : 'Confirmar Pago' }}
                        </button>
                        <button
                          type="button"
                          class="btn-cuota-action btn-cuota-cancel"
                          :disabled="cuotaEnGestion.procesando"
                          @click="cancelarGestionCuota"
                        >
                          Cancelar
                        </button>
                      </div>
                    </template>

                    <template v-else>
                      <label class="cuota-inline-label">
                        Motivo del rechazo del comprobante (Cuota #{{ c.numero_cuota }}):
                      </label>
                      <div class="cuota-inline-controls">
                        <input
                          v-model="cuotaEnGestion.observacion"
                          type="text"
                          class="field-input cuota-inline-input"
                          placeholder="Ej. Comprobante ilegible o valor incompleto"
                        />
                        <button
                          type="button"
                          class="btn-cuota-action btn-cuota-rechazar"
                          :disabled="cuotaEnGestion.procesando"
                          @click="confirmarGestionCuota(c)"
                        >
                          {{ cuotaEnGestion.procesando ? 'Guardando...' : 'Confirmar Rechazo' }}
                        </button>
                        <button
                          type="button"
                          class="btn-cuota-action btn-cuota-cancel"
                          :disabled="cuotaEnGestion.procesando"
                          @click="cancelarGestionCuota"
                        >
                          Cancelar
                        </button>
                      </div>
                    </template>

                    <p v-if="cuotaEnGestion.error" class="cuota-inline-error">{{ cuotaEnGestion.error }}</p>
                  </div>
                </div>
              </div>
            </div>

            <label class="form-label mt-3">Observaciones Generales de la Revisión:</label>
            <textarea
              v-model="modalRevision.observacion"
              class="textarea-observacion"
              placeholder="Indica al aspirante indicaciones generales sobre el proceso o instrucciones para el inicio de clases..."
              rows="3"
            ></textarea>
          </div>

          <div v-if="modalRevision.error" class="alert-error">
            {{ modalRevision.error }}
          </div>
        </div>

        <footer class="modal-footer">
          <button type="button" class="btn-secondary" @click="modalRevision.visible = false" :disabled="modalRevision.procesando">
            Cancelar
          </button>
          <button
            type="button"
            class="btn-primary"
            @click="guardarRevision"
            :disabled="modalRevision.procesando"
          >
            <span v-if="!modalRevision.procesando">Guardar Decisión</span>
            <span v-else>Guardando...</span>
          </button>
        </footer>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL DE SUBIR / EDITAR PLANTILLA OFICIAL                       -->
    <!-- ============================================================== -->
    <div v-if="modalPlantilla.visible" class="modal-backdrop" @dblclick.self="modalPlantilla.visible = false">
      <div class="modal-card modal-template-form" role="dialog" aria-modal="true">
        <header class="modal-header">
          <h3 class="modal-title">
            {{ modalPlantilla.esEdicion ? 'Editar Formato Oficial' : 'Subir Formato Oficial' }}
          </h3>
          <button type="button" class="btn-close-modal" @click="modalPlantilla.visible = false">&times;</button>
        </header>

        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Nombre del Formato / Documento: *</label>
            <input
              type="text"
              v-model="modalPlantilla.form.nombre"
              class="form-input"
              placeholder="Ej: Ficha de Inscripción Institucional 2026"
            />
          </div>

          <div class="form-group">
            <label class="form-label">Tipo de Soporte: *</label>
            <select v-model="modalPlantilla.form.tipo_soporte" class="form-input">
              <option value="ficha_inscripcion">Ficha de Inscripción</option>
              <option value="consentimiento_informado">Consentimiento Informado Menores</option>
              <option value="instructivo_pago">Instructivo de Pagos</option>
              <option value="autorizacion_datos">Autorización Tratamiento de Datos</option>
              <option value="otro">Otro Formato</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Descripción / Instrucciones para el Aspirante:</label>
            <textarea
              v-model="modalPlantilla.form.descripcion"
              class="form-input textarea-desc"
              placeholder="Explica cómo debe diligenciarse y firmarse este documento..."
              rows="3"
            ></textarea>
          </div>

          <!-- ARCHIVO A SUBIR A GOOGLE DRIVE -->
          <div v-if="!modalPlantilla.esEdicion" class="form-group">
            <label class="form-label">Archivo de la Plantilla (PDF, Word o Excel): *</label>
            <input
              type="file"
              accept=".pdf,.docx,.doc,.xlsx"
              class="form-input"
              @change="seleccionarArchivoPlantilla"
            />
            <span class="field-hint">Se cargará en el repositorio institucional de formatos oficiales.</span>
          </div>

          <div class="checkbox-row">
            <label class="checkbox-label">
              <input type="checkbox" v-model="modalPlantilla.form.es_obligatorio" />
              <span>Es obligatorio para todos los aspirantes</span>
            </label>

            <label class="checkbox-label">
              <input type="checkbox" v-model="modalPlantilla.form.solo_menor_edad" />
              <span>Aplica exclusivamente para menores de 18 años</span>
            </label>
          </div>

          <div v-if="modalPlantilla.error" class="alert-error">
            {{ modalPlantilla.error }}
          </div>
        </div>

        <footer class="modal-footer">
          <button type="button" class="btn-secondary" @click="modalPlantilla.visible = false" :disabled="modalPlantilla.procesando">
            Cancelar
          </button>
          <button
            type="button"
            class="btn-primary"
            @click="guardarPlantilla"
            :disabled="modalPlantilla.procesando"
          >
            <span v-if="!modalPlantilla.procesando">Subir a Google Drive</span>
            <span v-else>Transfiriendo a Google Drive...</span>
          </button>
        </footer>
      </div>
    </div>

    <!-- TOAST DE NOTIFICACIÓN -->
    <transition name="toast-fade">
      <div v-if="toast.visible" class="toast-notification" :class="'toast-' + toast.tipo">
        <span>{{ toast.mensaje }}</span>
      </div>
    </transition>
  </div>
</template>

<style scoped>
/* ==========================================================================
   PALETA OFICIAL UNIVALLE
   Rojo Principal:   #C20E1A
   Rojo Funcional:   #9B1D1C
   Azul Marino:      #0B1C30
   ========================================================================== */

.inscripciones-section-wrapper {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

/* TOP HEADER */
.section-top-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
}

.section-title {
  font-size: 1.35rem;
  font-weight: 800;
  color: #0b1c30;
  margin-bottom: 0.25rem;
}

.section-subtitle {
  font-size: 0.88rem;
  color: #64748b;
  line-height: 1.4;
}

.btn-primary-action {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: #c20e1a;
  color: #ffffff;
  border: none;
  padding: 0.65rem 1.25rem;
  border-radius: 6px;
  font-weight: 700;
  font-size: 0.88rem;
  cursor: pointer;
  transition: all 0.2s ease;
  white-space: nowrap;
}

.btn-primary-action:hover {
  background: #9b1d1c;
  transform: translateY(-1px);
}

.icon-svg {
  width: 18px;
  height: 18px;
}

/* TABS */
.tabs-nav-bar {
  display: flex;
  gap: 0.5rem;
  border-bottom: 2px solid #e2e8f0;
}

.tab-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.6rem;
  background: transparent;
  border: none;
  border-bottom: 2px solid transparent;
  padding: 0.75rem 1.25rem;
  font-size: 0.92rem;
  font-weight: 700;
  color: #64748b;
  cursor: pointer;
  transition: all 0.2s ease;
  margin-bottom: -2px;
}

.tab-btn:hover {
  color: #0b1c30;
}

.tab-btn.active {
  color: #c20e1a;
  border-bottom-color: #c20e1a;
}

.tab-icon {
  width: 18px;
  height: 18px;
}

.tab-badge {
  background: #f1f5f9;
  color: #475569;
  font-size: 0.72rem;
  font-weight: 800;
  padding: 0.15rem 0.5rem;
  border-radius: 12px;
}

.tab-btn.active .tab-badge {
  background: #fee2e2;
  color: #c20e1a;
}

.tab-content {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

/* 4 KPI CARDS (ESTANDARIZADAS CON ASPIRANTES Y DOCENTES) */
.metricas-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 1rem;
}

.metric-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 1.25rem;
  display: flex;
  align-items: center;
  gap: 1rem;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
  transition: all 0.2s ease;
}

.metric-clickable {
  cursor: pointer;
}

.metric-clickable:hover {
  border-color: #cbd5e1;
  transform: translateY(-2px);
  box-shadow: 0 6px 12px -2px rgba(15, 23, 42, 0.08);
}

.metric-clickable.metric-active {
  border-color: #c20e1a;
  box-shadow: 0 0 0 2px rgba(194, 14, 26, 0.16);
}

.metric-icon-box {
  width: 48px;
  height: 48px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.icon-red {
  background: #fee2e2;
  color: #c20e1a;
}

.icon-amber {
  background: #fef3c7;
  color: #d97706;
}

.icon-green {
  background: #dcfce7;
  color: #16a34a;
}

.metric-body {
  display: flex;
  flex-direction: column;
}

.metric-label {
  font-size: 0.75rem;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.metric-val {
  font-size: 1.6rem;
  font-weight: 800;
  color: #0b1c30;
  line-height: 1.2;
}

.metric-sub {
  font-size: 0.75rem;
  color: #94a3b8;
}

.text-amber {
  color: #d97706 !important;
}

.text-green {
  color: #16a34a !important;
}

.text-red {
  color: #c20e1a !important;
}

/* FILTERS BAR */
.filters-bar-unified {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 1rem 1.25rem;
  display: flex;
  flex-wrap: wrap;
  gap: 1rem;
  align-items: center;
  justify-content: space-between;
}

.search-wrap {
  position: relative;
  flex: 1;
  min-width: 260px;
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

.input-search {
  width: 100%;
  padding: 0.55rem 2rem 0.55rem 2.25rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 0.88rem;
  outline: none;
}

.input-search:focus {
  border-color: #c20e1a;
}

.btn-clear-search {
  position: absolute;
  right: 0.5rem;
  top: 50%;
  transform: translateY(-50%);
  background: transparent;
  border: none;
  font-size: 1.2rem;
  color: #94a3b8;
  cursor: pointer;
}

.selects-row {
  display: flex;
  gap: 1rem;
  flex-wrap: wrap;
}

.select-group {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.select-label {
  font-size: 0.82rem;
  font-weight: 700;
  color: #475569;
}

.filter-select {
  padding: 0.55rem 1rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 0.88rem;
  color: #0f172a;
  background: #ffffff;
}

/* TABLA CARD */
.table-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
}

.table-responsive {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.data-table th {
  background: #f8fafc;
  padding: 0.85rem 1rem;
  font-size: 0.75rem;
  font-weight: 800;
  color: #64748b;
  text-transform: uppercase;
  border-bottom: 1px solid #e2e8f0;
}

.data-table td {
  padding: 0.9rem 1rem;
  border-bottom: 1px solid #f1f5f9;
  vertical-align: middle;
  font-size: 0.88rem;
}

.data-table tbody tr:hover {
  background: #f8fafc;
}

.radicado-pill {
  font-size: 0.75rem;
  font-family: monospace;
  font-weight: 800;
  color: #0b1c30;
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  padding: 0.2rem 0.5rem;
  border-radius: 4px;
}

.aspirante-cell {
  display: flex;
  flex-direction: column;
}

.asp-nombre {
  color: #0f172a;
  font-weight: 700;
}

.asp-doc {
  font-size: 0.78rem;
  color: #64748b;
}

.asp-mail {
  font-size: 0.75rem;
  color: #94a3b8;
}

.program-cell {
  display: flex;
  flex-direction: column;
  max-width: 240px;
}

.prog-name {
  color: #0f172a;
  font-size: 0.88rem;
}

.prog-meta {
  font-size: 0.75rem;
  color: #64748b;
}

/* DOCS CHIPS LIST */
.docs-chips-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
  max-width: 220px;
}

.doc-drive-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  color: #1d4ed8;
  padding: 0.2rem 0.5rem;
  border-radius: 4px;
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
}

.doc-drive-chip:hover {
  background: #1d4ed8;
  color: #ffffff;
}

.doc-drive-chip svg {
  width: 12px;
  height: 12px;
}

/* BADGES ESTADO */
.status-badge {
  display: inline-block;
  padding: 0.25rem 0.65rem;
  border-radius: 4px;
  font-size: 0.75rem;
  font-weight: 800;
  letter-spacing: 0.03em;
}

.badge-pending {
  background: #fef3c7;
  color: #b45309;
  border: 1px solid #fde68a;
}

.badge-approved {
  background: #dcfce7;
  color: #15803d;
  border: 1px solid #bbf7d0;
}

.badge-return {
  background: #fee2e2;
  color: #b91c1c;
  border: 1px solid #fecdd3;
}

.btn-action-review {
  background: #c20e1a;
  color: #ffffff;
  border: none;
  padding: 0.45rem 0.95rem;
  border-radius: 6px;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-action-review:hover {
  background: #9b1d1c;
  box-shadow: 0 4px 10px rgba(194, 14, 26, 0.28);
  transform: translateY(-1px);
}

/* PLANTILLAS ADMIN TAB */
.templates-admin-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 1.25rem;
}

.templates-title {
  font-size: 1.05rem;
  font-weight: 800;
  color: #0b1c30;
  margin-bottom: 0.25rem;
}

.templates-sub {
  font-size: 0.85rem;
  color: #64748b;
}

.btn-drive-link {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  color: #1d4ed8;
  font-weight: 700;
  font-size: 0.82rem;
  text-decoration: none;
}

.btn-drive-link:hover {
  text-decoration: underline;
}

.btn-drive-link svg {
  width: 14px;
  height: 14px;
}

.row-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.4rem;
}

.btn-icon-action {
  width: 32px;
  height: 32px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #475569;
  border-radius: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-icon-action:hover {
  background: #f1f5f9;
  color: #0b1c30;
}

.btn-danger:hover {
  background: #fee2e2;
  color: #c20e1a;
  border-color: #fecdd3;
}

.btn-icon-action svg {
  width: 16px;
  height: 16px;
}

.desc-col {
  max-width: 260px;
  color: #475569;
}

/* MODALES */
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.65);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 100;
  padding: 1.5rem;
}

.modal-card {
  background: #ffffff;
  width: 100%;
  border-radius: 8px;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
  overflow: hidden;
}

.modal-review {
  max-width: 680px;
}

.modal-template-form {
  max-width: 580px;
}

.modal-header {
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.modal-title-wrap {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.modal-title {
  font-size: 1.15rem;
  font-weight: 800;
  color: #0b1c30;
}

.btn-close-modal {
  background: transparent;
  border: none;
  font-size: 1.75rem;
  color: #64748b;
  cursor: pointer;
  line-height: 1;
}

.modal-body {
  padding: 1.5rem;
  max-height: 75vh;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.review-meta-box {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 0.85rem 1rem;
  font-size: 0.85rem;
}

.review-meta-box strong {
  color: #64748b;
  font-size: 0.75rem;
  text-transform: uppercase;
}

.review-meta-box p {
  color: #0f172a;
  font-weight: 700;
  margin: 0.2rem 0 0 0;
}

.section-subheading-row {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  margin-bottom: 0.75rem;
}

.section-subheading {
  font-size: 0.92rem;
  font-weight: 800;
  color: #0b1c30;
  margin: 0;
}

.subheading-hint {
  font-size: 0.78rem;
  color: #64748b;
}

.review-docs-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 0.85rem;
}

.review-doc-card {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-left: 4px solid #1d4ed8;
  border-radius: 6px;
  padding: 0.85rem 1rem;
  transition: all 0.2s ease;
}

.review-doc-card.card-doc-rejected {
  border-left-color: #dc2626;
  background: #fffafa;
  border-color: #fca5a5;
}

.review-doc-main-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
}

.doc-card-info {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.file-svg {
  width: 22px;
  height: 22px;
  color: #1d4ed8;
}

.card-doc-rejected .file-svg {
  color: #dc2626;
}

.doc-title {
  font-size: 0.9rem;
  color: #0f172a;
  display: block;
  font-weight: 700;
}

.doc-status-badge {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.15rem 0.5rem;
  border-radius: 9999px;
  text-transform: uppercase;
  display: inline-block;
  margin-top: 0.15rem;
}

.doc-status-badge.badge-valido {
  background: #ecfdf5;
  color: #059669;
  border: 1px solid #a7f3d0;
}

.doc-status-badge.badge-rechazado {
  background: #fef2f2;
  color: #dc2626;
  border: 1px solid #fecaca;
}

.doc-status-badge.badge-cargado {
  background: #f1f5f9;
  color: #475569;
}

.doc-actions-right {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.checklist-toggle-group {
  display: inline-flex;
  border-radius: 6px;
  overflow: hidden;
  border: 1px solid #cbd5e1;
  background: #f8fafc;
}

.toggle-eval-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.4rem 0.75rem;
  font-size: 0.8rem;
  font-weight: 700;
  border: none;
  background: transparent;
  color: #64748b;
  cursor: pointer;
  transition: all 0.15s ease;
}

.toggle-eval-btn svg {
  width: 13px;
  height: 13px;
}

.toggle-eval-btn.toggle-valid.active {
  background: #059669;
  color: #ffffff;
}

.toggle-eval-btn.toggle-reject.active {
  background: #dc2626;
  color: #ffffff;
}

.doc-obs-box {
  background: #fff;
  border: 1px dashed #f87171;
  border-radius: 6px;
  padding: 0.65rem 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.doc-obs-label {
  font-size: 0.78rem;
  font-weight: 700;
  color: #b91c1c;
  display: flex;
  align-items: center;
  gap: 0.35rem;
}

.doc-obs-input {
  width: 100%;
  padding: 0.45rem 0.65rem;
  font-size: 0.85rem;
  border: 1px solid #fca5a5;
  border-radius: 4px;
  background: #fff;
  outline: none;
  color: #1e293b;
}

.doc-obs-input:focus {
  border-color: #dc2626;
  box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.15);
}

.alert-blocked-approval {
  background: #fffbeb;
  border: 1px solid #fde68a;
  color: #92400e;
  padding: 0.65rem 0.85rem;
  border-radius: 6px;
  font-size: 0.82rem;
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.alert-blocked-approval svg {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
  color: #d97706;
}

.radio-pill-disabled {
  opacity: 0.5;
  cursor: not-allowed !important;
  background: #f1f5f9 !important;
  border-color: #cbd5e1 !important;
  color: #94a3b8 !important;
}

.doc-card-info {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.file-svg {
  width: 22px;
  height: 22px;
  color: #1d4ed8;
}

.doc-title {
  font-size: 0.9rem;
  color: #0f172a;
  display: block;
}

.doc-sub {
  font-size: 0.75rem;
  color: #64748b;
}

.btn-open-drive {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  background: #eff6ff;
  color: #1d4ed8;
  border: 1px solid #bfdbfe;
  padding: 0.4rem 0.85rem;
  border-radius: 4px;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-open-drive:hover {
  background: #1d4ed8;
  color: #ffffff;
}

.btn-open-drive svg {
  width: 14px;
  height: 14px;
}

.decision-form {
  border-top: 1px solid #e2e8f0;
  padding-top: 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.form-label {
  font-size: 0.85rem;
  font-weight: 700;
  color: #334155;
}

.radio-decision-group {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.radio-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 1rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  cursor: pointer;
  font-size: 0.88rem;
  font-weight: 600;
  color: #475569;
  background: #ffffff;
}

.radio-pill.selected {
  border-color: #c20e1a;
  background: #fef2f2;
  color: #c20e1a;
  font-weight: 700;
}

.textarea-observacion {
  width: 100%;
  padding: 0.75rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 0.88rem;
  resize: vertical;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.form-input {
  padding: 0.6rem 0.85rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 0.88rem;
}

.checkbox-row {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  margin-top: 0.5rem;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.85rem;
  color: #334155;
  cursor: pointer;
}

.modal-footer {
  padding: 1rem 1.5rem;
  border-top: 1px solid #e2e8f0;
  background: #f8fafc;
  display: flex;
  justify-content: flex-end;
  gap: 1rem;
}

.btn-secondary {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #475569;
  padding: 0.6rem 1.25rem;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
}

.btn-primary {
  background: #c20e1a;
  color: #ffffff;
  border: none;
  padding: 0.6rem 1.5rem;
  border-radius: 6px;
  font-weight: 700;
  cursor: pointer;
}

.btn-primary:hover:not(:disabled) {
  background: #9b1d1c;
}

.alert-error {
  background: #fef2f2;
  border: 1px solid #fecdd3;
  color: #991b1b;
  padding: 0.75rem;
  border-radius: 6px;
  font-size: 0.85rem;
}

/* TOAST */
.toast-notification {
  position: fixed;
  bottom: 2rem;
  right: 2rem;
  padding: 0.85rem 1.5rem;
  border-radius: 6px;
  color: #ffffff;
  font-weight: 700;
  font-size: 0.9rem;
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
  z-index: 200;
}

.toast-success {
  background: #15803d;
}

.toast-error {
  background: #b91c1c;
}

.toast-fade-enter-active,
.toast-fade-leave-active {
  transition: all 0.3s ease;
}

.toast-fade-enter-from,
.toast-fade-leave-to {
  opacity: 0;
  transform: translateY(10px);
}

/* Valor Consignado y Cuotas en Modal de Revisión */
.badge-descuento-sm {
  font-size: 11px;
  font-weight: 700;
  color: #15803D;
  background: #DCFCE7;
  padding: 1px 6px;
  border-radius: 4px;
  margin-left: 4px;
}

.badge-cuotas-pill {
  font-size: 11px;
  font-weight: 700;
  color: #0369A1;
  background: #E0F2FE;
  padding: 2px 8px;
  border-radius: 9999px;
}

.badge-contado-pill {
  font-size: 11px;
  font-weight: 700;
  color: #475569;
  background: #F1F5F9;
  padding: 2px 8px;
  border-radius: 9999px;
}

.valor-consignado-box {
  background: #FFFBEB;
  border: 1px solid #FDE68A;
  border-radius: 8px;
  padding: 1rem;
  margin-top: 1rem;
}

.valor-consignado-header {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin-bottom: 0.75rem;
}

.money-icon {
  width: 22px;
  height: 22px;
  color: #B45309;
  flex-shrink: 0;
  margin-top: 2px;
}

.valor-consignado-title {
  font-size: 0.9rem;
  font-weight: 800;
  color: #78350F;
  display: block;
}

.valor-consignado-sub {
  font-size: 0.78rem;
  color: #92400E;
}

.input-money-wrap {
  position: relative;
}

.input-money-val {
  font-size: 1.15rem !important;
  font-weight: 800 !important;
  color: #78350F !important;
  background: #FFFFFF !important;
  border: 2px solid #F59E0B !important;
  padding: 0.65rem 1rem !important;
  border-radius: 6px !important;
  width: 100% !important;
  box-sizing: border-box !important;
}

.admin-cuotas-plan-box {
  background: #F8FAFC;
  border: 1px solid #E2E8F0;
  border-radius: 8px;
  padding: 1rem;
  margin-top: 1rem;
}

.admin-cuotas-title {
  font-size: 0.85rem;
  font-weight: 800;
  color: #1E293B;
  display: block;
  margin-bottom: 0.75rem;
}

.admin-cuotas-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.admin-cuota-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 8px;
  padding: 0.75rem 1rem;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.admin-cuota-row-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.cuota-inline-panel {
  border-top: 1px dashed #CBD5E1;
  padding-top: 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}

.cuota-inline-label {
  font-size: 0.78rem;
  font-weight: 700;
  color: #334155;
}

.cuota-inline-controls {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.cuota-inline-input {
  flex: 1;
  min-width: 180px;
  padding: 0.45rem 0.7rem;
  font-size: 0.85rem;
}

.cuota-inline-error {
  margin: 0;
  font-size: 0.78rem;
  font-weight: 600;
  color: #DC2626;
}

.btn-cuota-ver {
  background: #EFF6FF;
  color: #1D4ED8;
  border: 1px solid #BFDBFE;
}

.btn-cuota-cancel {
  background: #F1F5F9;
  color: #475569;
  border: 1px solid #CBD5E1;
}

.estado-stack {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 5px;
}

.cuota-debt-badge {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 4px;
  white-space: nowrap;
}

.cuota-debt-badge.debt-pending {
  background: #FFF7ED;
  color: #C2410C;
  border: 1px solid #FED7AA;
}

.cuota-debt-badge.debt-review {
  background: #FEF3C7;
  color: #92400E;
  border: 1px solid #FDE68A;
}

.cuota-debt-badge.debt-clear {
  background: #ECFDF5;
  color: #047857;
  border: 1px solid #A7F3D0;
}

.table-empty-box {
  padding: 3.5rem 1.5rem;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
}

.table-empty-box .empty-icon {
  width: 52px;
  height: 52px;
  color: #94a3b8;
  flex-shrink: 0;
}

.table-empty-box strong {
  font-size: 1.05rem;
  font-weight: 700;
  color: #0b1c30;
}

.table-empty-box p {
  font-size: 0.9rem;
  color: #64748b;
  margin: 0;
  max-width: 440px;
}

.btn-clear-filters {
  margin-top: 0.25rem;
  padding: 0.55rem 1.15rem;
  border-radius: 6px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #334155;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-clear-filters:hover {
  background: #f8fafc;
  border-color: #94a3b8;
  color: #0b1c30;
}

.admin-cuota-card.cuota-status-pagada {
  border-left: 4px solid #16A34A;
}

.admin-cuota-card.cuota-status-en_revision {
  border-left: 4px solid #F59E0B;
  background: #FFFDF5;
}

.admin-cuota-info {
  display: flex;
  align-items: center;
  gap: 14px;
  font-size: 0.85rem;
}

.cuota-monto-esperado {
  color: #475569;
}

.cuota-monto-confirmado {
  color: #15803D;
  font-weight: 700;
}

.admin-cuota-estado {
  display: flex;
  align-items: center;
  gap: 10px;
}

.badge-cuota-estado {
  font-size: 11px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 4px;
}

.badge-pagada {
  background: #DCFCE7;
  color: #166534;
}

.badge-en_revision {
  background: #FEF3C7;
  color: #92400E;
}

.badge-pendiente {
  background: #F1F5F9;
  color: #475569;
}

.badge-rechazada {
  background: #FEE2E2;
  color: #991B1B;
}

.admin-cuota-actions {
  display: flex;
  gap: 6px;
}

.btn-cuota-action {
  font-size: 11px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 4px;
  cursor: pointer;
  border: none;
}

.btn-cuota-aprobar {
  background: #16A34A;
  color: #FFFFFF;
}

.btn-cuota-rechazar {
  background: #DC2626;
  color: #FFFFFF;
}

.valor-devolucion-box {
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 10px;
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.money-icon-red {
  width: 24px;
  height: 24px;
  color: #c20e1a;
  flex-shrink: 0;
  margin-top: 2px;
}
</style>
