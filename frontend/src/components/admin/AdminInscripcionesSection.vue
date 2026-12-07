<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue'
import apiClient from '../../services/api'
import { suscribirTiempoReal, notificarCambio } from '../../services/realtime'
import { useNotificacionesStore } from '../../stores/notificaciones'

const notificacionesStore = useNotificacionesStore()
import { obtenerDepartamentosColombia, obtenerCiudadesPorDepartamento } from '../../services/colombiaApi'
import PaginacionInstitucional from '../common/PaginacionInstitucional.vue'

// --- TABS ---
const pestanaActiva = ref('inscripciones') // 'inscripciones' | 'empresas' | 'plantillas'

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
  const pendientes = base.filter((i) => ['pendiente', 'en_espera', 'en_revision'].includes(i.estado_inscripcion)).length
  const aprobadas = base.filter((i) => ['aprobada', 'aceptada'].includes(i.estado_inscripcion)).length
  const devueltas = base.filter((i) => ['devuelta', 'en_devolucion'].includes(i.estado_inscripcion)).length
  const rechazadas = base.filter((i) => i.estado_inscripcion === 'rechazada').length

  return { total, pendientes, aprobadas, devueltas, rechazadas }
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
      if (filtroEstado.value === 'pendiente') {
        if (!['pendiente', 'en_espera', 'en_revision'].includes(ins.estado_inscripcion)) return false
      } else if (filtroEstado.value === 'aprobada') {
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
  nombreArchivoActual: '',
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

const plantillaFileInputRef = ref(null)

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
        filtroPeriodoEmpresa.value = actual.periodo_academico_id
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
  modalRevision.procesando = false

  // Mapear documentos para revisión individual
  modalRevision.docsRevision = (ins.documentos || []).map((doc) => ({
    documento_inscripcion_id: doc.documento_inscripcion_id,
    tipo_soporte: doc.tipo_soporte,
    ruta_relativa: doc.ruta_relativa,
    estado: doc.estado === 'rechazado' ? 'rechazado' : (['valido', 'aprobado'].includes(doc.estado) ? 'valido' : 'cargado'),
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

  const docsPendientes = modalRevision.docsRevision.some(
    (d) => !['valido', 'rechazado'].includes((d.estado || '').toLowerCase())
  )
  if (docsPendientes) {
    modalRevision.error = 'Por favor, revisa y marca cada documento como Válido o Rechazado antes de guardar la decisión.'
    modalRevision.procesando = false
    return
  }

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

    const estadoActual = res.data.data.estado_inscripcion
    const estadoTexto = estadoActual === 'aprobada'
      ? 'Inscripción aprobada exitosamente.'
      : estadoActual === 'rechazada'
        ? 'Inscripción rechazada.'
        : 'Inscripción devuelta con observación.'
    const estadoTipo = estadoActual === 'aprobada'
      ? 'success'
      : estadoActual === 'rechazada'
        ? 'error'
        : 'warning'
    mostrarNotificacion(estadoTexto, estadoTipo)
    modalRevision.visible = false
    notificarCambio('inscripcion_actualizada')
    notificacionesStore.cargarNotificaciones()
  } catch (err) {
    console.error('Error al actualizar estado:', err)
    modalRevision.error = err.response?.data?.error || err.response?.data?.message || 'Error al actualizar el estado.'
  } finally {
    modalRevision.procesando = false
  }
}

// Abrir documento (almacenamiento local o Google Drive) en modal dentro de la página
async function verDocumentoDrive(doc) {
  if (!doc) return
  if (!doc.url_drive_vista && !doc.ruta_relativa) {
    mostrarNotificacion('El documento no tiene un archivo asociado.', 'error')
    return
  }

  if (visorArchivoEmpresa.url && visorArchivoEmpresa.url.startsWith('blob:')) {
    window.URL.revokeObjectURL(visorArchivoEmpresa.url)
  }

  visorArchivoEmpresa.visible = true
  visorArchivoEmpresa.cargando = true
  visorArchivoEmpresa.modalTitulo = doc.tipo_soporte || doc.nombre || 'Documento de Soporte'
  visorArchivoEmpresa.nombreArchivo = doc.nombre_archivo || doc.tipo_soporte || 'documento'
  visorArchivoEmpresa.url = ''
  visorArchivoEmpresa.esPdf = false
  visorArchivoEmpresa.esImagen = false
  visorArchivoEmpresa.esDrive = false
  visorArchivoEmpresa.registro = null
  visorArchivoEmpresa.doc = doc

  if (doc.ruta_relativa) {
    const rutaLower = String(doc.ruta_relativa).toLowerCase()
    const esImgExt = /\.(png|jpe?g|webp|gif|bmp)$/i.test(rutaLower)
    const esPdfExt = rutaLower.endsWith('.pdf')

    try {
      const res = await apiClient.get('/archivos/descargar', {
        params: { path: doc.ruta_relativa },
        responseType: 'blob',
      })
      const contentType = String(res.headers?.['content-type'] || '').toLowerCase()
      visorArchivoEmpresa.esPdf = contentType.includes('pdf') || esPdfExt
      visorArchivoEmpresa.esImagen = contentType.startsWith('image/') || esImgExt
      const blob = new Blob([res.data], { type: contentType || 'application/octet-stream' })
      visorArchivoEmpresa.url = window.URL.createObjectURL(blob)
    } catch (err) {
      cerrarVisorArchivoEmpresa()
      mostrarNotificacion('No se pudo cargar la vista previa del documento.', 'error')
    } finally {
      visorArchivoEmpresa.cargando = false
    }
    return
  }

  // Documento alojado en Google Drive u otra URL externa
  const rawUrl = String(doc.url_drive_vista)
  visorArchivoEmpresa.esDrive = true
  visorArchivoEmpresa.esPdf = true
  visorArchivoEmpresa.url = rawUrl.includes('drive.google.com')
    ? rawUrl.replace(/\/(view|edit)(\?.*)?$/, '/preview')
    : rawUrl
  visorArchivoEmpresa.cargando = false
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

// Gestión de Plantillas: Abrir modal Editar (solo documento y descripción)
function abrirModalEditarPlantilla(plt) {
  modalPlantilla.esEdicion = true
  modalPlantilla.plantillaId = plt.plantilla_documento_id
  modalPlantilla.nombreArchivoActual = plt.nombre_archivo_original || ''
  modalPlantilla.error = ''
  modalPlantilla.form = {
    nombre: plt.nombre || '',
    tipo_soporte: plt.tipo_soporte || '',
    descripcion: plt.descripcion || '',
    url_drive_vista: plt.url_drive_vista || '',
    es_obligatorio: Boolean(plt.es_obligatorio),
    solo_menor_edad: Boolean(plt.solo_menor_edad),
    archivo: null,
  }
  if (plantillaFileInputRef.value) {
    plantillaFileInputRef.value.value = ''
  }
  modalPlantilla.visible = true
}

function triggerArchivoPlantillaInput() {
  if (plantillaFileInputRef.value) {
    plantillaFileInputRef.value.click()
  }
}

function quitarArchivoPlantilla() {
  modalPlantilla.form.archivo = null
  if (plantillaFileInputRef.value) {
    plantillaFileInputRef.value.value = ''
  }
}

function verPlantillaOficial(plt) {
  const esArchivoLocal =
    plt.ruta_drive_id &&
    !String(plt.ruta_drive_id).startsWith('PLANTILLA_') &&
    String(plt.url_drive_vista || '').includes('/archivos/descargar')

  verDocumentoDrive({
    ...plt,
    tipo_soporte: plt.nombre,
    nombre_archivo: plt.nombre_archivo_original || plt.nombre,
    ruta_relativa: esArchivoLocal ? plt.ruta_drive_id : null,
  })
}

function seleccionarArchivoPlantilla(event) {
  const input = event.target
  if (input.files && input.files[0]) {
    modalPlantilla.form.archivo = input.files[0]
  }
}

// Subir / Actualizar Plantilla Oficial
async function guardarPlantilla() {
  modalPlantilla.error = ''

  if (!modalPlantilla.esEdicion && !modalPlantilla.form.nombre.trim()) {
    modalPlantilla.error = 'El nombre del formato es obligatorio.'
    return
  }
  if (!modalPlantilla.esEdicion && !modalPlantilla.form.archivo) {
    modalPlantilla.error = 'Debes seleccionar el archivo plantilla para subir.'
    return
  }

  modalPlantilla.procesando = true

  try {
    if (modalPlantilla.esEdicion) {
      const formData = new FormData()
      formData.append('descripcion', modalPlantilla.form.descripcion || '')
      if (modalPlantilla.form.tipo_soporte === 'link_prl' && modalPlantilla.form.url_drive_vista) {
        formData.append('url_drive_vista', modalPlantilla.form.url_drive_vista)
      }
      if (modalPlantilla.form.archivo) {
        formData.append('archivo', modalPlantilla.form.archivo)
      }
      await apiClient.post(`/admin/plantillas-documentos/${modalPlantilla.plantillaId}`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
      mostrarNotificacion('Formato oficial actualizado exitosamente.')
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
  await Promise.all([
    cargarInscripciones(),
    cargarOfertas(),
    cargarPeriodos(),
    cargarPlantillas(),
    cargarInscripcionesEmpresas(),
  ])

  desuscribirRealtime = suscribirTiempoReal((evento) => {
    if (evento === 'manual_sync' || evento === 'server_change' || evento === 'inscripcion_creada') {
      cargarInscripciones(true)
      cargarPlantillas(true)
      cargarInscripcionesEmpresas(true)
    }
  })
})

// --- INSCRIPCIONES GLOBALES DE EMPRESAS ---
const inscripcionesEmpresas = ref([])
const resumenEmpresas = ref({ total_empresas: 0, total_inscritos: 0, total_recaudado: 0 })
const cargandoEmpresas = ref(false)
const busquedaEmpresa = ref('')
const filtroPeriodoEmpresa = ref('todos')
const filtroOfertaEmpresa = ref('Todas')

const departamentosColombia = ref([])
const ciudadesColombia = ref([])
const departamentoSeleccionadoId = ref('')
const cargandoDepartamentos = ref(false)
const cargandoCiudades = ref(false)

const modalEmpresa = reactive({
  visible: false,
  guardando: false,
  esEdicion: false,
  inscripcionEmpresaId: null,
  cantidadOriginal: 0,
  ofertaOriginalId: null,
  archivoActualNombre: '',
  error: '',
  form: {
    oferta_academica_id: '',
    nit: '',
    nombre_empresa: '',
    departamento: '',
    ciudad: '',
    direccion: '',
    nombre_contacto: '',
    correo_contacto: '',
    telefono_contacto: '',
    cantidad_inscritos: '',
    monto_total_raw: 0,
    monto_total_formatted: '',
    archivo: null,
    observaciones: '',
  },
})

const empresaFileInputRef = ref(null)

const confirmCupoEmpresa = reactive({
  visible: false,
  cantidad: 0,
  disponibles: 0,
  faltantes: 0,
  cupoActual: 0,
  cupoNuevo: 0,
})

const ofertasAbiertasEmpresa = computed(() => {
  const hoy = new Date()
  hoy.setHours(0, 0, 0, 0)
  return ofertas.value.filter((of) => {
    if (modalEmpresa.esEdicion && String(of.oferta_academica_id) === String(modalEmpresa.form.oferta_academica_id)) {
      return true
    }
    if (Number(of.estado_oferta_id) !== 1) return false
    if (of.fecha_cierre_inscripciones) {
      const limpia = String(of.fecha_cierre_inscripciones).split('T')[0]
      const [y, m, d] = limpia.split('-').map(Number)
      if (!isNaN(y) && !isNaN(m) && !isNaN(d)) {
        const cierre = new Date(y, m - 1, d)
        cierre.setHours(0, 0, 0, 0)
        if (cierre < hoy) return false
      }
    }
    return true
  })
})

const ofertaEmpresaSeleccionada = computed(() => {
  if (!modalEmpresa.form.oferta_academica_id) return null
  return ofertas.value.find((o) => String(o.oferta_academica_id) === String(modalEmpresa.form.oferta_academica_id)) || null
})

const cuposDisponiblesEmpresa = computed(() => {
  const of = ofertaEmpresaSeleccionada.value
  if (!of) return 0
  const base = Math.max(0, Number(of.cupo_maximo || 0) - Number(of.inscritos_confirmados || 0))
  if (modalEmpresa.esEdicion && String(of.oferta_academica_id) === String(modalEmpresa.ofertaOriginalId)) {
    return base + Number(modalEmpresa.cantidadOriginal || 0)
  }
  return base
})

const ofertasEmpresaFiltradasPorPeriodo = computed(() => {
  if (filtroPeriodoEmpresa.value === 'todos') return ofertas.value
  return ofertas.value.filter(
    (of) => String(of.periodo_academico_id) === String(filtroPeriodoEmpresa.value)
  )
})

const empresasPorPeriodo = computed(() => {
  if (filtroPeriodoEmpresa.value === 'todos') return inscripcionesEmpresas.value
  return inscripcionesEmpresas.value.filter(
    (emp) => String(emp.oferta_academica?.periodo_academico_id) === String(filtroPeriodoEmpresa.value)
  )
})

const metricasEmpresas = computed(() => {
  const lista = empresasPorPeriodo.value
  return {
    total_empresas: lista.length,
    total_inscritos: lista.reduce((acc, e) => acc + Number(e.cantidad_inscritos || 0), 0),
    total_recaudado: lista.reduce((acc, e) => acc + Number(e.monto_total || 0), 0),
  }
})

const empresasFiltradas = computed(() => {
  const q = busquedaEmpresa.value.toLowerCase().trim()
  return empresasPorPeriodo.value.filter((emp) => {
    const matchOferta = filtroOfertaEmpresa.value === 'Todas' ||
      String(emp.oferta_academica_id) === String(filtroOfertaEmpresa.value)
    const matchQ = !q ||
      (emp.nombre_empresa || '').toLowerCase().includes(q) ||
      (emp.nit || '').toLowerCase().includes(q) ||
      (emp.ciudad || '').toLowerCase().includes(q) ||
      (emp.correo_contacto || '').toLowerCase().includes(q)
    return matchOferta && matchQ
  })
})

async function cargarInscripcionesEmpresas(silencioso = false) {
  if (!silencioso) cargandoEmpresas.value = true
  try {
    const res = await apiClient.get('/admin/inscripciones-empresas')
    if (res.data) {
      inscripcionesEmpresas.value = res.data.data || []
      resumenEmpresas.value = res.data.resumen || { total_empresas: 0, total_inscritos: 0, total_recaudado: 0 }
    }
  } catch (err) {
    console.error('Error cargando inscripciones de empresas:', err)
  } finally {
    cargandoEmpresas.value = false
  }
}

async function cargarDepartamentosSiNecesario() {
  if (departamentosColombia.value.length > 0) return
  cargandoDepartamentos.value = true
  try {
    departamentosColombia.value = await obtenerDepartamentosColombia()
  } finally {
    cargandoDepartamentos.value = false
  }
}

async function alCambiarDepartamentoEmpresa() {
  modalEmpresa.form.ciudad = ''
  ciudadesColombia.value = []
  const dep = departamentosColombia.value.find((d) => String(d.id) === String(departamentoSeleccionadoId.value))
  modalEmpresa.form.departamento = dep ? dep.name : ''
  if (!departamentoSeleccionadoId.value) return
  cargandoCiudades.value = true
  try {
    ciudadesColombia.value = await obtenerCiudadesPorDepartamento(departamentoSeleccionadoId.value)
  } finally {
    cargandoCiudades.value = false
  }
}

async function abrirModalEmpresa() {
  modalEmpresa.error = ''
  modalEmpresa.esEdicion = false
  modalEmpresa.inscripcionEmpresaId = null
  modalEmpresa.cantidadOriginal = 0
  modalEmpresa.ofertaOriginalId = null
  modalEmpresa.archivoActualNombre = ''
  departamentoSeleccionadoId.value = ''
  ciudadesColombia.value = []
  modalEmpresa.form = {
    oferta_academica_id: '',
    nit: '',
    nombre_empresa: '',
    departamento: '',
    ciudad: '',
    direccion: '',
    nombre_contacto: '',
    correo_contacto: '',
    telefono_contacto: '',
    cantidad_inscritos: '',
    monto_total_raw: 0,
    monto_total_formatted: '',
    archivo: null,
    observaciones: '',
  }
  modalEmpresa.visible = true
  await cargarDepartamentosSiNecesario()
}

async function abrirModalEditarEmpresa(emp) {
  modalEmpresa.error = ''
  modalEmpresa.esEdicion = true
  modalEmpresa.inscripcionEmpresaId = emp.inscripcion_empresa_id
  modalEmpresa.cantidadOriginal = Number(emp.cantidad_inscritos || 0)
  modalEmpresa.ofertaOriginalId = emp.oferta_academica_id
  modalEmpresa.archivoActualNombre = emp.archivo_nombre || ''
  departamentoSeleccionadoId.value = ''
  ciudadesColombia.value = []

  const montoNum = Math.round(Number(emp.monto_total || 0))
  modalEmpresa.form = {
    oferta_academica_id: emp.oferta_academica_id || '',
    nit: emp.nit || '',
    nombre_empresa: emp.nombre_empresa || '',
    departamento: emp.departamento || '',
    ciudad: emp.ciudad || '',
    direccion: emp.direccion || '',
    nombre_contacto: emp.nombre_contacto || '',
    correo_contacto: emp.correo_contacto || '',
    telefono_contacto: emp.telefono_contacto || '',
    cantidad_inscritos: String(emp.cantidad_inscritos || ''),
    monto_total_raw: montoNum,
    monto_total_formatted: montoNum > 0 ? formatMoney(montoNum) : '',
    archivo: null,
    observaciones: emp.observaciones || '',
  }
  modalEmpresa.visible = true

  await cargarDepartamentosSiNecesario()
  const depNombre = String(emp.departamento || '').trim().toLowerCase()
  const depMatch = departamentosColombia.value.find(
    (d) => String(d.name || '').trim().toLowerCase() === depNombre
  )
  if (depMatch) {
    departamentoSeleccionadoId.value = depMatch.id
    cargandoCiudades.value = true
    try {
      ciudadesColombia.value = await obtenerCiudadesPorDepartamento(depMatch.id)
    } finally {
      cargandoCiudades.value = false
    }
  }
}

function onInputMontoEmpresa(e) {
  const digits = String(e.target.value || '').replace(/\D/g, '')
  const num = digits ? parseInt(digits, 10) : 0
  modalEmpresa.form.monto_total_raw = num
  modalEmpresa.form.monto_total_formatted = num > 0 ? formatMoney(num) : ''
  e.target.value = modalEmpresa.form.monto_total_formatted
}

function onArchivoEmpresaChange(e) {
  const file = e.target.files?.[0] || null
  modalEmpresa.form.archivo = file
}

function triggerArchivoEmpresaInput() {
  if (empresaFileInputRef.value) {
    empresaFileInputRef.value.click()
  }
}

function quitarArchivoEmpresa() {
  modalEmpresa.form.archivo = null
  if (empresaFileInputRef.value) {
    empresaFileInputRef.value.value = ''
  }
}

async function confirmarAmpliacionYGuardarEmpresa() {
  confirmCupoEmpresa.visible = false
  await guardarInscripcionEmpresa(true)
}

async function guardarInscripcionEmpresa(ampliarCupo = false) {
  modalEmpresa.error = ''
  const f = modalEmpresa.form

  if (!f.oferta_academica_id) {
    modalEmpresa.error = 'Selecciona el programa académico.'
    return
  }
  if (!f.nit.trim() || !f.nombre_empresa.trim()) {
    modalEmpresa.error = 'El NIT y la razón social de la empresa son obligatorios.'
    return
  }
  if (!f.departamento || !f.ciudad) {
    modalEmpresa.error = 'Selecciona el departamento y la ciudad de la empresa.'
    return
  }
  if (!f.nombre_contacto.trim() || !f.correo_contacto.trim() || !f.telefono_contacto.trim()) {
    modalEmpresa.error = 'Completa los datos de contacto de la empresa.'
    return
  }
  if (!f.cantidad_inscritos || Number(f.cantidad_inscritos) < 1) {
    modalEmpresa.error = 'La cantidad de inscritos debe ser al menos 1.'
    return
  }
  if (f.monto_total_raw === '' || Number(f.monto_total_raw) < 0) {
    modalEmpresa.error = 'Ingresa el valor total pactado con la empresa.'
    return
  }

  const cantSolicitada = Number(f.cantidad_inscritos)
  const of = ofertaEmpresaSeleccionada.value
  if (!ampliarCupo && of) {
    const disp = cuposDisponiblesEmpresa.value
    if (cantSolicitada > disp) {
      const falt = cantSolicitada - disp
      confirmCupoEmpresa.cantidad = cantSolicitada
      confirmCupoEmpresa.disponibles = disp
      confirmCupoEmpresa.faltantes = falt
      confirmCupoEmpresa.cupoActual = Number(of.cupo_maximo || 0)
      confirmCupoEmpresa.cupoNuevo = Number(of.cupo_maximo || 0) + falt
      confirmCupoEmpresa.visible = true
      return
    }
  }

  modalEmpresa.guardando = true
  try {
    const fd = new FormData()
    fd.append('oferta_academica_id', Number(f.oferta_academica_id))
    fd.append('nit', f.nit.trim())
    fd.append('nombre_empresa', f.nombre_empresa.trim())
    fd.append('departamento', f.departamento)
    fd.append('ciudad', f.ciudad)
    if (f.direccion.trim()) fd.append('direccion', f.direccion.trim())
    fd.append('nombre_contacto', f.nombre_contacto.trim())
    fd.append('correo_contacto', f.correo_contacto.trim().toLowerCase())
    fd.append('telefono_contacto', f.telefono_contacto.trim())
    fd.append('cantidad_inscritos', cantSolicitada)
    fd.append('monto_total', Number(f.monto_total_raw))
    if (ampliarCupo) fd.append('ampliar_cupo', '1')
    if (f.observaciones.trim()) fd.append('observaciones', f.observaciones.trim())
    if (f.archivo) fd.append('archivo', f.archivo)

    const endpoint = modalEmpresa.esEdicion && modalEmpresa.inscripcionEmpresaId
      ? `/admin/inscripciones-empresas/${modalEmpresa.inscripcionEmpresaId}`
      : '/admin/inscripciones-empresas'

    await apiClient.post(endpoint, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })

    modalEmpresa.visible = false
    if (modalEmpresa.esEdicion) {
      mostrarNotificacion(
        ampliarCupo
          ? 'Inscripción de empresa actualizada y cupo del programa ampliado exitosamente.'
          : 'Inscripción de empresa actualizada correctamente.'
      )
    } else {
      mostrarNotificacion(
        ampliarCupo
          ? 'Inscripción de empresa registrada y cupo del programa ampliado exitosamente.'
          : 'Inscripción global de empresa registrada exitosamente.'
      )
    }
    await Promise.all([cargarInscripcionesEmpresas(), cargarOfertas()])
    notificarCambio('inscripcion_creada')
  } catch (err) {
    if (err.response?.data?.requiere_ampliacion_cupo) {
      const d = err.response.data
      confirmCupoEmpresa.cantidad = cantSolicitada
      confirmCupoEmpresa.disponibles = Number(d.cupos_restantes || 0)
      confirmCupoEmpresa.faltantes = Number(d.cupos_faltantes || 0)
      confirmCupoEmpresa.cupoActual = Number(d.cupo_actual || 0)
      confirmCupoEmpresa.cupoNuevo = Number(d.cupo_nuevo || 0)
      confirmCupoEmpresa.visible = true
    } else if (err.response?.data?.errors) {
      const firstErr = Object.values(err.response.data.errors)[0]
      modalEmpresa.error = Array.isArray(firstErr) ? firstErr[0] : firstErr
    } else {
      modalEmpresa.error = err.response?.data?.error || err.response?.data?.message || 'Error al registrar la inscripción de la empresa.'
    }
  } finally {
    modalEmpresa.guardando = false
  }
}

const visorArchivoEmpresa = reactive({
  visible: false,
  cargando: false,
  modalTitulo: '',
  titulo: '',
  nombreArchivo: '',
  url: '',
  esPdf: false,
  esImagen: false,
  esDrive: false,
  registro: null,
  doc: null,
})

function cerrarVisorArchivoEmpresa() {
  if (visorArchivoEmpresa.url && visorArchivoEmpresa.url.startsWith('blob:')) {
    window.URL.revokeObjectURL(visorArchivoEmpresa.url)
  }
  visorArchivoEmpresa.visible = false
  visorArchivoEmpresa.url = ''
  visorArchivoEmpresa.esPdf = false
  visorArchivoEmpresa.esImagen = false
  visorArchivoEmpresa.esDrive = false
  visorArchivoEmpresa.registro = null
  visorArchivoEmpresa.doc = null
}

async function verArchivoEmpresa(emp) {
  if (visorArchivoEmpresa.url && visorArchivoEmpresa.url.startsWith('blob:')) {
    window.URL.revokeObjectURL(visorArchivoEmpresa.url)
  }
  visorArchivoEmpresa.visible = true
  visorArchivoEmpresa.cargando = true
  visorArchivoEmpresa.modalTitulo = `Listado de Trabajadores — ${emp.nombre_empresa}`
  visorArchivoEmpresa.titulo = emp.nombre_empresa
  visorArchivoEmpresa.nombreArchivo = emp.archivo_nombre || `trabajadores_${emp.nit}`
  visorArchivoEmpresa.url = ''
  visorArchivoEmpresa.esImagen = false
  visorArchivoEmpresa.esDrive = false
  visorArchivoEmpresa.registro = emp
  visorArchivoEmpresa.doc = null
  const nombreLower = String(emp.archivo_nombre || '').toLowerCase()
  visorArchivoEmpresa.esPdf = nombreLower.endsWith('.pdf')

  try {
    const res = await apiClient.get(`/admin/inscripciones-empresas/${emp.inscripcion_empresa_id}/archivo`, {
      responseType: 'blob',
    })
    const contentType = res.headers?.['content-type'] || (visorArchivoEmpresa.esPdf ? 'application/pdf' : 'application/octet-stream')
    if (contentType.includes('pdf')) {
      visorArchivoEmpresa.esPdf = true
    }
    const blob = new Blob([res.data], { type: contentType })
    visorArchivoEmpresa.url = window.URL.createObjectURL(blob)
  } catch (err) {
    cerrarVisorArchivoEmpresa()
    mostrarNotificacion('No se pudo cargar el archivo adjunto.', 'error')
  } finally {
    visorArchivoEmpresa.cargando = false
  }
}

async function descargarArchivoEmpresa(emp) {
  try {
    const res = await apiClient.get(`/admin/inscripciones-empresas/${emp.inscripcion_empresa_id}/archivo?download=1`, {
      responseType: 'blob',
    })
    const url = window.URL.createObjectURL(new Blob([res.data]))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', emp.archivo_nombre || `trabajadores_${emp.nit}`)
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(url)
  } catch (err) {
    mostrarNotificacion('No se pudo descargar el archivo adjunto.', 'error')
  }
}

async function descargarDocumentoVisor() {
  if (visorArchivoEmpresa.registro) {
    await descargarArchivoEmpresa(visorArchivoEmpresa.registro)
    return
  }
  const doc = visorArchivoEmpresa.doc
  if (!doc) return
  if (doc.ruta_relativa) {
    try {
      const res = await apiClient.get('/archivos/descargar', {
        params: { path: doc.ruta_relativa, download: 1 },
        responseType: 'blob',
      })
      const url = window.URL.createObjectURL(new Blob([res.data]))
      const link = document.createElement('a')
      link.href = url
      const nombreDescarga = doc.nombre_archivo || doc.ruta_relativa.split('/').pop() || 'documento'
      link.setAttribute('download', nombreDescarga)
      document.body.appendChild(link)
      link.click()
      link.remove()
      window.URL.revokeObjectURL(url)
    } catch (err) {
      mostrarNotificacion('No se pudo descargar el documento.', 'error')
    }
  } else if (doc.url_drive_vista) {
    window.open(doc.url_drive_vista, '_blank', 'noopener,noreferrer')
  }
}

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
        :class="{ active: pestanaActiva === 'empresas' }"
        @click="pestanaActiva = 'empresas'"
      >
        <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M3 21h18" />
          <path d="M5 21V7l8-4v18" />
          <path d="M19 21V11l-6-4" />
        </svg>
        <span>Inscripción Empresas</span>
        <span class="tab-badge">{{ inscripcionesEmpresas.length }}</span>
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
          <div class="metric-icon-box icon-blue">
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
          <div class="metric-icon-box icon-orange">
            <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <polyline points="9 14 4 9 9 4" />
              <path d="M20 20v-7a4 4 0 0 0-4-4H4" />
            </svg>
          </div>
          <div class="metric-body">
            <span class="metric-label">En Devolución</span>
            <strong class="metric-val">{{ metricas.devueltas }}</strong>
            <span class="metric-sub">Observaciones enviadas</span>
          </div>
        </div>

        <!-- 5. Rechazadas -->
        <div
          class="metric-card card-rejected metric-clickable"
          :class="{ 'metric-active': filtroEstado === 'rechazada' }"
          @click="filtroEstado = 'rechazada'"
          role="button"
          tabindex="0"
          title="Filtrar inscripciones rechazadas"
        >
          <div class="metric-icon-box icon-red">
            <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" />
              <line x1="15" y1="9" x2="9" y2="15" />
              <line x1="9" y1="9" x2="15" y2="15" />
            </svg>
          </div>
          <div class="metric-body">
            <span class="metric-label">Rechazadas</span>
            <strong class="metric-val">{{ metricas.rechazadas }}</strong>
            <span class="metric-sub">Solicitudes no aprobadas</span>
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
              <option value="rechazada">Rechazadas</option>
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
                        'badge-pending': ['pendiente', 'en_espera', 'en_revision'].includes(ins.estado_inscripcion),
                        'badge-orange': ['devuelta', 'en_devolucion'].includes(ins.estado_inscripcion),
                        'badge-approved': ['aprobada', 'aceptada'].includes(ins.estado_inscripcion),
                        'badge-return': ['rechazada', 'cancelada'].includes(ins.estado_inscripcion),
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
    <!-- PESTAÑA 2: INSCRIPCIONES GLOBALES DE EMPRESAS                   -->
    <!-- ============================================================== -->
    <div v-else-if="pestanaActiva === 'empresas'" class="tab-content">
      <div class="templates-admin-header">
        <div>
          <h3 class="templates-title">Inscripción Global de Empresas</h3>
          <p class="templates-sub">
            Registre convenios o inscripciones grupales de empresas sin crear cuentas individuales. Se suman automáticamente a los cupos y al balance del programa.
          </p>
        </div>

        <button
          type="button"
          class="btn-primary-action"
          @click="abrirModalEmpresa"
        >
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
          <span>Nueva Inscripción Empresa</span>
        </button>
      </div>

      <!-- 3 KPI CARDS ESTANDARIZADAS -->
      <div class="metricas-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
        <div class="metric-card card-total">
          <div class="metric-icon-box icon-red">
            <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M3 21h18" />
              <path d="M5 21V7l8-4v18" />
              <path d="M19 21V11l-6-4" />
            </svg>
          </div>
          <div class="metric-body">
            <span class="metric-label">Empresas Registradas</span>
            <strong class="metric-val">{{ metricasEmpresas.total_empresas }}</strong>
            <span class="metric-sub">Convenios en el periodo</span>
          </div>
        </div>

        <div class="metric-card card-pending">
          <div class="metric-icon-box icon-blue">
            <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
              <circle cx="9" cy="7" r="4" />
              <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
              <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
          </div>
          <div class="metric-body">
            <span class="metric-label">Total Trabajadores Inscritos</span>
            <strong class="metric-val">{{ metricasEmpresas.total_inscritos }}</strong>
            <span class="metric-sub">Cupos empresariales asignados</span>
          </div>
        </div>

        <div class="metric-card card-approved">
          <div class="metric-icon-box icon-emerald">
            <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="12" x2="12" y1="2" y2="22" />
              <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
            </svg>
          </div>
          <div class="metric-body">
            <span class="metric-label">Total Pactado</span>
            <strong class="metric-val">{{ formatMoney(metricasEmpresas.total_recaudado) }}</strong>
            <span class="metric-sub">Recaudo empresarial del periodo</span>
          </div>
        </div>
      </div>

      <!-- BARRA DE FILTROS ESTANDARIZADA -->
      <div class="filters-bar-unified">
        <div class="search-wrap">
          <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <input
            type="text"
            v-model="busquedaEmpresa"
            class="input-search"
            placeholder="Buscar por empresa, NIT, ciudad o correo..."
          />
          <button v-if="busquedaEmpresa" type="button" class="btn-clear-search" @click="busquedaEmpresa = ''">&times;</button>
        </div>

        <div class="selects-row">
          <div class="select-group">
            <label class="select-label">Periodo:</label>
            <select v-model="filtroPeriodoEmpresa" class="filter-select" @change="filtroOfertaEmpresa = 'Todas'">
              <option value="todos">Todos los periodos</option>
              <option v-for="p in periodos" :key="p.periodo_academico_id" :value="p.periodo_academico_id">
                {{ p.anio }}-{{ p.periodo }}{{ p.activo ? ' (Actual)' : '' }}
              </option>
            </select>
          </div>

          <div class="select-group">
            <label class="select-label">Programa:</label>
            <select v-model="filtroOfertaEmpresa" class="filter-select">
              <option value="Todas">Todos los programas</option>
              <option v-for="of in ofertasEmpresaFiltradasPorPeriodo" :key="of.oferta_academica_id" :value="of.oferta_academica_id">
                {{ of.nombre }}
              </option>
            </select>
          </div>
        </div>
      </div>

      <div class="table-card">
        <div v-if="cargandoEmpresas" class="table-loading-box">
          <div class="spinner-sm"></div>
          <span>Cargando inscripciones de empresas...</span>
        </div>

        <div v-else-if="empresasFiltradas.length === 0" class="table-empty-box">
          <p>No hay inscripciones globales de empresas registradas.</p>
        </div>

        <div v-else class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Empresa / NIT</th>
                <th>Programa Académico</th>
                <th>Ubicación</th>
                <th>Contacto</th>
                <th class="text-center">Inscritos</th>
                <th class="text-right">Monto Pactado</th>
                <th class="text-center">Listado</th>
                <th class="text-right">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="emp in empresasFiltradas" :key="emp.inscripcion_empresa_id">
                <td>
                  <div class="user-cell">
                    <div>
                      <strong>{{ emp.nombre_empresa }}</strong>
                      <span class="text-muted text-xs" style="display:block;">NIT: {{ emp.nit }}</span>
                    </div>
                  </div>
                </td>
                <td>{{ emp.oferta_academica?.nombre || 'Programa' }}</td>
                <td>{{ emp.ciudad }}, {{ emp.departamento }}</td>
                <td>
                  <div>
                    <span style="display:block;font-weight:600;">{{ emp.nombre_contacto }}</span>
                    <span class="text-muted text-xs">{{ emp.correo_contacto }} · {{ emp.telefono_contacto }}</span>
                  </div>
                </td>
                <td class="text-center"><strong>{{ emp.cantidad_inscritos }}</strong></td>
                <td class="text-right"><strong>{{ formatMoney(emp.monto_total) }}</strong></td>
                <td class="text-center">
                  <button
                    v-if="emp.archivo_ruta"
                    type="button"
                    class="btn-open-drive"
                    @click="verArchivoEmpresa(emp)"
                    :title="emp.archivo_nombre || 'Ver archivo en línea'"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                      <polyline points="15 3 21 3 21 9" />
                      <line x1="10" y1="14" x2="21" y2="3" />
                    </svg>
                    <span>Ver Archivo</span>
                  </button>
                  <span v-else class="text-muted text-xs">Sin archivo</span>
                </td>
                <td class="text-right">
                  <button
                    type="button"
                    class="btn-table-action btn-edit"
                    style="margin-left: auto;"
                    @click="abrirModalEditarEmpresa(emp)"
                    title="Editar inscripción de empresa"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                    </svg>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- PESTAÑA 3: FORMATOS Y PLANTILLAS DE INSCRIPCIÓN                 -->
    <!-- ============================================================== -->
    <div v-else class="tab-content">
      <div class="templates-admin-header">
        <div>
          <h3 class="templates-title">Documentos Formato para Aspirantes</h3>
          <p class="templates-sub">
            Estos formatos se gestionan en el repositorio oficial y aparecen automáticamente en el formulario de inscripción para que los aspirantes los descarguen, diligencien y firmen.
          </p>
        </div>
      </div>

      <div class="table-card">
        <div v-if="cargandoPlantillas" class="table-loading-box">
          <div class="spinner-sm"></div>
          <span>Cargando plantillas oficiales...</span>
        </div>

        <div v-else-if="plantillas.length === 0" class="table-empty-box">
          <p>No hay plantillas de documentos registradas.</p>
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
                  <button
                    type="button"
                    class="btn-open-drive"
                    @click="verPlantillaOficial(plt)"
                    title="Ver archivo de soporte"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                      <polyline points="15 3 21 3 21 9" />
                      <line x1="10" y1="14" x2="21" y2="3" />
                    </svg>
                    <span>Ver Documento</span>
                  </button>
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
                  <button
                    type="button"
                    class="btn-table-action btn-edit"
                    style="margin-left: auto;"
                    @click="abrirModalEditarPlantilla(plt)"
                    title="Editar documento y descripción"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                    </svg>
                  </button>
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
    <!-- MODAL NUEVA INSCRIPCIÓN GLOBAL DE EMPRESA (DISEÑO INSTITUCIONAL)-->
    <!-- ============================================================== -->
    <div v-if="modalEmpresa.visible" class="modal-backdrop" @dblclick.self="modalEmpresa.visible = false">
      <div class="modal-card modal-empresa-card" role="dialog" aria-modal="true">
        <header class="modal-header emp-modal-header">
          <div class="emp-header-left">
            <div class="emp-modal-icon-badge">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 21h18" />
                <path d="M5 21V7l8-4v18" />
                <path d="M19 21V11l-6-4" />
              </svg>
            </div>
            <div>
              <h3 class="modal-title">{{ modalEmpresa.esEdicion ? 'Editar Inscripción de Empresa' : 'Inscripción Global de Empresa' }}</h3>
              <p class="emp-modal-sub">{{ modalEmpresa.esEdicion ? 'Actualización de convenio corporativo • Seccional Palmira' : 'Registro de convenio corporativo • Seccional Palmira' }}</p>
            </div>
          </div>
          <button type="button" class="btn-close-modal" @click="modalEmpresa.visible = false">&times;</button>
        </header>

        <form @submit.prevent="guardarInscripcionEmpresa(false)" class="modal-body emp-modal-body">
          <div v-if="modalEmpresa.error" class="alert-error" style="margin-bottom: 16px;">
            {{ modalEmpresa.error }}
          </div>

          <!-- Bloque 1: Empresa y Contacto -->
          <div class="emp-section-box">
            <div class="emp-section-tag">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
              </svg>
              <span>1. Información de la Empresa y Contacto</span>
            </div>

            <div class="form-grid-2">
              <div class="form-group">
                <label class="form-label">NIT de la Empresa <span class="req">*</span></label>
                <input v-model="modalEmpresa.form.nit" type="text" class="form-input" placeholder="Ej: 900123456-7" required />
              </div>

              <div class="form-group">
                <label class="form-label">Razón Social / Nombre <span class="req">*</span></label>
                <input v-model="modalEmpresa.form.nombre_empresa" type="text" class="form-input" placeholder="Ej: Ingenio del Valle S.A." required />
              </div>

              <div class="form-group">
                <label class="form-label">Departamento <span class="req">*</span></label>
                <select
                  v-model="departamentoSeleccionadoId"
                  class="form-input"
                  @change="alCambiarDepartamentoEmpresa"
                  required
                >
                  <option value="" disabled>{{ cargandoDepartamentos ? 'Cargando departamentos...' : 'Selecciona un departamento' }}</option>
                  <option v-for="dep in departamentosColombia" :key="dep.id" :value="dep.id">
                    {{ dep.name }}
                  </option>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label">Ciudad <span class="req">*</span></label>
                <select
                  v-model="modalEmpresa.form.ciudad"
                  class="form-input"
                  :disabled="!departamentoSeleccionadoId || cargandoCiudades"
                  required
                >
                  <option value="" disabled>{{ cargandoCiudades ? 'Cargando ciudades...' : 'Selecciona una ciudad' }}</option>
                  <option v-for="ciu in ciudadesColombia" :key="ciu.id || ciu.name" :value="ciu.name">
                    {{ ciu.name }}
                  </option>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label">Nombre del Contacto <span class="req">*</span></label>
                <input v-model="modalEmpresa.form.nombre_contacto" type="text" class="form-input" placeholder="Ej: María Fernanda López" required />
              </div>

              <div class="form-group">
                <label class="form-label">Correo de Contacto <span class="req">*</span></label>
                <input v-model="modalEmpresa.form.correo_contacto" type="email" class="form-input" placeholder="talento@empresa.com" required />
              </div>

              <div class="form-group">
                <label class="form-label">Teléfono de Contacto <span class="req">*</span></label>
                <input
                  :value="modalEmpresa.form.telefono_contacto"
                  @input="modalEmpresa.form.telefono_contacto = $event.target.value.replace(/\D/g, '')"
                  type="tel"
                  inputmode="numeric"
                  maxlength="15"
                  class="form-input"
                  placeholder="Ej: 3157891234"
                  required
                />
              </div>

              <div class="form-group">
                <label class="form-label">Dirección (Opcional)</label>
                <input v-model="modalEmpresa.form.direccion" type="text" class="form-input" placeholder="Ej: Calle 45 # 12-30" />
              </div>
            </div>
          </div>

          <!-- Bloque 2: Programa, Cupos, Precio y Archivo -->
          <div class="emp-section-box" style="margin-top: 16px;">
            <div class="emp-section-tag">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" x2="12" y1="2" y2="22" />
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
              </svg>
              <span>2. Programa Académico, Cupos y Pacto Financiero</span>
            </div>

            <div class="form-grid-2">
              <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label">Programa Académico <span class="req">*</span></label>
                <select v-model="modalEmpresa.form.oferta_academica_id" class="form-input" required>
                  <option value="" disabled>Selecciona un programa académico</option>
                  <option v-for="of in ofertasAbiertasEmpresa" :key="of.oferta_academica_id" :value="of.oferta_academica_id">
                    {{ of.nombre }} ({{ of.modalidad }} — Disponibles: {{ Math.max(0, (of.cupo_maximo || 0) - (of.inscritos_confirmados || 0)) }} / {{ of.cupo_maximo }} cupos)
                  </option>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label">Cantidad de Trabajadores a Inscribir <span class="req">*</span></label>
                <input
                  :value="modalEmpresa.form.cantidad_inscritos"
                  @input="modalEmpresa.form.cantidad_inscritos = $event.target.value.replace(/\D/g, '')"
                  type="text"
                  inputmode="numeric"
                  class="form-input"
                  placeholder="Ej: 15"
                  required
                />
                <span v-if="ofertaEmpresaSeleccionada" class="emp-cupo-hint">
                  Cupos disponibles actualmente: <strong>{{ cuposDisponiblesEmpresa }}</strong>
                </span>
              </div>

              <div class="form-group">
                <label class="form-label">Precio Total Pactado ($ COP) <span class="req">*</span></label>
                <input
                  :value="modalEmpresa.form.monto_total_formatted"
                  @input="onInputMontoEmpresa"
                  type="text"
                  inputmode="numeric"
                  class="form-input"
                  placeholder="Ej: $ 4.500.000"
                  required
                />
              </div>

              <!-- Dropzone con ícono para PDF o Excel -->
              <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label">Listado de Trabajadores (PDF o Excel - Opcional)</label>
                <input
                  ref="empresaFileInputRef"
                  type="file"
                  accept=".pdf,.xlsx,.xls"
                  style="display: none;"
                  @change="onArchivoEmpresaChange"
                />

                <div v-if="modalEmpresa.form.archivo" class="emp-file-selected-box">
                  <div class="emp-file-info">
                    <div class="emp-dropzone-icon-box">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <polyline points="14 2 14 8 20 8" />
                        <line x1="16" y1="13" x2="8" y2="13" />
                        <line x1="16" y1="17" x2="8" y2="17" />
                      </svg>
                    </div>
                    <div>
                      <strong class="emp-dropzone-title">{{ modalEmpresa.form.archivo.name }}</strong>
                      <span class="emp-dropzone-desc">{{ Math.round(modalEmpresa.form.archivo.size / 1024) }} KB • Listo para adjuntar</span>
                    </div>
                  </div>
                  <div class="emp-file-actions">
                    <button type="button" class="btn-sm-outline" @click="triggerArchivoEmpresaInput">Cambiar</button>
                    <button type="button" class="btn-sm-danger" @click="quitarArchivoEmpresa">Quitar</button>
                  </div>
                </div>

                <div v-else class="emp-upload-dropzone" @click="triggerArchivoEmpresaInput">
                  <div class="emp-dropzone-icon-box">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                      <polyline points="17 8 12 3 7 8" />
                      <line x1="12" y1="3" x2="12" y2="15" />
                    </svg>
                  </div>
                  <div class="emp-dropzone-text">
                    <strong class="emp-dropzone-title">
                      {{ modalEmpresa.esEdicion && modalEmpresa.archivoActualNombre ? 'Haz clic para reemplazar el archivo actual' : 'Haz clic para adjuntar el listado de trabajadores' }}
                    </strong>
                    <span class="emp-dropzone-desc">
                      {{ modalEmpresa.esEdicion && modalEmpresa.archivoActualNombre
                        ? `Archivo guardado: ${modalEmpresa.archivoActualNombre} • PDF o Excel (.pdf, .xlsx, .xls)`
                        : 'Formatos admitidos: PDF o Excel (.pdf, .xlsx, .xls) • Máximo 5 MB (Opcional)' }}
                    </span>
                  </div>
                </div>
              </div>

              <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label">Observaciones (Opcional)</label>
                <textarea v-model="modalEmpresa.form.observaciones" rows="2" class="form-input" placeholder="Acuerdo de pago o notas del convenio..."></textarea>
              </div>
            </div>
          </div>

          <footer class="modal-footer emp-modal-footer">
            <span class="modal-hint-text">Doble clic en el fondo para salir sin guardar</span>
            <div class="emp-footer-btns">
              <button type="button" class="btn-secondary" @click="modalEmpresa.visible = false" :disabled="modalEmpresa.guardando">
                Cancelar
              </button>
              <button type="submit" class="btn-primary-action" :disabled="modalEmpresa.guardando">
                <span>
                  {{ modalEmpresa.guardando
                    ? 'Guardando...'
                    : (modalEmpresa.esEdicion ? 'Actualizar Inscripción' : 'Registrar Inscripción Empresa') }}
                </span>
              </button>
            </div>
          </footer>
        </form>
      </div>
    </div>

    <!-- MODAL VISOR DE DOCUMENTOS Y ARCHIVOS (VER EN LÍNEA Y DESCARGAR) -->
    <div v-if="visorArchivoEmpresa.visible" class="modal-backdrop" style="z-index: 1200;" @dblclick.self="cerrarVisorArchivoEmpresa">
      <div class="modal-card" style="max-width: 920px; width: 95%;" role="dialog" aria-modal="true">
        <header class="modal-header emp-modal-header">
          <div class="emp-header-left">
            <div>
              <h3 class="modal-title">{{ visorArchivoEmpresa.modalTitulo || visorArchivoEmpresa.titulo }}</h3>
              <p class="emp-modal-sub">{{ visorArchivoEmpresa.nombreArchivo }}</p>
            </div>
          </div>
          <div style="display: flex; align-items: center; gap: 10px;">
            <button
              v-if="visorArchivoEmpresa.registro || visorArchivoEmpresa.doc"
              type="button"
              class="btn-primary-action"
              @click="descargarDocumentoVisor"
            >
              {{ visorArchivoEmpresa.esDrive ? 'Abrir / Descargar' : 'Descargar Archivo' }}
            </button>
            <button type="button" class="btn-close-modal" @click="cerrarVisorArchivoEmpresa">&times;</button>
          </div>
        </header>

        <div class="modal-body" style="padding: 16px;">
          <div v-if="visorArchivoEmpresa.cargando" class="table-loading-box">
            <div class="spinner-sm"></div>
            <span>Cargando vista previa...</span>
          </div>
          <div v-else-if="visorArchivoEmpresa.esImagen && visorArchivoEmpresa.url" style="text-align: center;">
            <img
              :src="visorArchivoEmpresa.url"
              :alt="visorArchivoEmpresa.nombreArchivo"
              style="max-width: 100%; max-height: 70vh; object-fit: contain; border-radius: 8px; border: 1px solid #e2e8f0;"
            />
          </div>
          <iframe
            v-else-if="visorArchivoEmpresa.esPdf && visorArchivoEmpresa.url"
            :src="visorArchivoEmpresa.url"
            style="width: 100%; height: 70vh; border: 1px solid #e2e8f0; border-radius: 8px;"
            title="Vista previa del documento"
          ></iframe>
          <div v-else class="table-empty-box" style="padding: 36px 20px;">
            <strong>Vista previa directa no disponible para este formato</strong>
            <p>El archivo ({{ visorArchivoEmpresa.nombreArchivo }}) no puede previsualizarse directamente. Puedes descargarlo desde el botón superior <strong>Descargar Archivo</strong>.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL DE CONFIRMACIÓN DE AMPLIACIÓN DE CUPO -->
    <div v-if="confirmCupoEmpresa.visible" class="modal-backdrop" @dblclick.self="confirmCupoEmpresa.visible = false">
      <div class="confirm-dialog-card" role="alertdialog" aria-modal="true">
        <div class="confirm-icon-box icon-warn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="8" x2="12" y2="12" />
            <line x1="12" y1="16" x2="12.01" y2="16" />
          </svg>
        </div>
        <h4 class="confirm-heading">¿Ampliar el cupo máximo del curso?</h4>
        <p class="confirm-text">
          El número de trabajadores a inscribir (<strong>{{ confirmCupoEmpresa.cantidad }}</strong>) supera los cupos disponibles actuales (<strong>{{ confirmCupoEmpresa.disponibles }}</strong>).
          <br />
          ¿Deseas confirmar esta inscripción y ampliar el cupo del programa en <strong>{{ confirmCupoEmpresa.faltantes }}</strong> cupo(s) adicionales (de {{ confirmCupoEmpresa.cupoActual }} a {{ confirmCupoEmpresa.cupoNuevo }})?
        </p>
        <div class="confirm-actions-row">
          <button type="button" class="btn-secondary" @click="confirmCupoEmpresa.visible = false">
            Cancelar
          </button>
          <button type="button" class="btn-primary-action" @click="confirmarAmpliacionYGuardarEmpresa">
            Sí, ampliar cupo y registrar
          </button>
        </div>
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
                    <span class="obs-icon"></span> Observación individual para este documento (el aspirante deberá corregirlo):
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
            <label class="form-label">Nombre del Formato / Documento:</label>
            <input
              type="text"
              v-model="modalPlantilla.form.nombre"
              class="form-input"
              :disabled="modalPlantilla.esEdicion"
              placeholder="Ej: Ficha de Inscripción Institucional 2026"
            />
          </div>

          <div v-if="!modalPlantilla.esEdicion" class="form-group">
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

          <!-- LINK DE PAGO (SI ES LINK PRL) -->
          <div v-if="modalPlantilla.form.tipo_soporte === 'link_prl'" class="form-group">
            <label class="form-label">Enlace Oficial del Portal de Pago (URL) *</label>
            <input
              v-model="modalPlantilla.form.url_drive_vista"
              type="url"
              class="form-input"
              placeholder="https://pagoenlinea.univalle.edu.co/autoliquidacion/"
            />
          </div>

          <!-- ARCHIVO DEL FORMATO OFICIAL -->
          <div v-else class="form-group">
            <label class="form-label">
              {{ modalPlantilla.esEdicion ? 'Documento del Formato (PDF, Word o Excel - Opcional)' : 'Archivo de la Plantilla (PDF, Word o Excel) *' }}
            </label>
            <input
              ref="plantillaFileInputRef"
              type="file"
              accept=".pdf,.doc,.docx,.xls,.xlsx"
              style="display: none;"
              @change="seleccionarArchivoPlantilla"
            />

            <div v-if="modalPlantilla.form.archivo" class="emp-file-selected-box">
              <div class="emp-file-info">
                <div class="emp-dropzone-icon-box">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                    <polyline points="14 2 14 8 20 8" />
                    <line x1="16" y1="13" x2="8" y2="13" />
                    <line x1="16" y1="17" x2="8" y2="17" />
                  </svg>
                </div>
                <div>
                  <strong class="emp-dropzone-title">{{ modalPlantilla.form.archivo.name }}</strong>
                  <span class="emp-dropzone-desc">{{ Math.round(modalPlantilla.form.archivo.size / 1024) }} KB • Listo para guardar</span>
                </div>
              </div>
              <div class="emp-file-actions">
                <button type="button" class="btn-sm-outline" @click="triggerArchivoPlantillaInput">Cambiar</button>
                <button type="button" class="btn-sm-danger" @click="quitarArchivoPlantilla">Quitar</button>
              </div>
            </div>

            <div v-else class="emp-upload-dropzone" @click="triggerArchivoPlantillaInput">
              <div class="emp-dropzone-icon-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                  <polyline points="17 8 12 3 7 8" />
                  <line x1="12" y1="3" x2="12" y2="15" />
                </svg>
              </div>
              <div class="emp-dropzone-text">
                <strong class="emp-dropzone-title">
                  {{ modalPlantilla.esEdicion && modalPlantilla.nombreArchivoActual ? 'Haz clic para reemplazar el archivo actual' : 'Haz clic para adjuntar el documento oficial' }}
                </strong>
                <span class="emp-dropzone-desc">
                  {{ modalPlantilla.esEdicion && modalPlantilla.nombreArchivoActual
                    ? `Archivo actual: ${modalPlantilla.nombreArchivoActual} • PDF, Word o Excel`
                    : 'Formatos admitidos: PDF, Word o Excel (.pdf, .doc, .docx, .xls, .xlsx) • Máximo 10 MB' }}
                </span>
              </div>
            </div>
          </div>

          <div v-if="!modalPlantilla.esEdicion" class="checkbox-row">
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
            <span v-if="!modalPlantilla.procesando">{{ modalPlantilla.esEdicion ? 'Guardar Cambios' : 'Subir Formato' }}</span>
            <span v-else>Guardando...</span>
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
  line-height: 1.4;
  margin: 4px 0 0;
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

.icon-orange {
  background: #ffedd5;
  color: #ea580c;
}

.icon-green {
  background: #dcfce7;
  color: #16a34a;
}

.icon-blue {
  background: #dbeafe;
  color: #1d4ed8;
}

.icon-emerald {
  background: #d1fae5;
  color: #059669;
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

.badge-orange {
  background: #ffedd5;
  color: #c2410c;
  border: 1px solid #fed7aa;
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

.toast-warning {
  background: #ca8a04;
}

.toast-error {
  background: #c20e1a;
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

/* Inscripción Global de Empresas */
.empresas-kpis-row {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 14px;
}

.emp-kpi-pill {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 8px 14px;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: #475569;
}

.emp-kpi-pill strong {
  color: #0f172a;
  font-weight: 800;
}

.emp-kpi-pill.emp-kpi-money {
  background: #ecfdf5;
  border-color: #a7f3d0;
  color: #065f46;
}

.emp-kpi-pill.emp-kpi-money strong {
  color: #059669;
}

.form-grid-2 {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px 16px;
}

.btn-table-action {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: #64748b;
  transition: all 0.16s ease;
}

.btn-table-action svg {
  width: 15px;
  height: 15px;
}

.btn-edit:hover {
  border-color: #2563eb;
  background: #eff6ff;
  color: #1e40af;
}

.btn-sm-outline {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #1e293b;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.btn-sm-outline:hover {
  background: #f1f5f9;
}

.btn-sm-danger {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #dc2626;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.btn-sm-danger:hover {
  background: #fee2e2;
}

@media (max-width: 640px) {
  .form-grid-2 {
    grid-template-columns: 1fr;
  }
}

/* Diseño Institucional Modal Empresa & Dropzone */
.modal-empresa-card {
  max-width: 780px;
  width: 100%;
  border-radius: 16px;
  overflow: hidden;
}

.emp-modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 18px 24px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
}

.emp-header-left {
  display: flex;
  align-items: center;
  gap: 14px;
}

.emp-modal-icon-badge {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #c20e1a;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.emp-modal-icon-badge svg {
  width: 22px;
  height: 22px;
}

.emp-modal-sub {
  margin: 2px 0 0;
  font-size: 12.5px;
  color: #64748b;
}

.emp-modal-body {
  padding: 20px 24px;
  max-height: 75vh;
  overflow-y: auto;
}

.emp-section-box {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 16px 18px;
}

.emp-section-tag {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  font-weight: 800;
  color: #0b1c30;
  margin-bottom: 14px;
  padding-bottom: 8px;
  border-bottom: 1px dashed #e2e8f0;
}

.emp-section-tag svg {
  width: 16px;
  height: 16px;
  color: #c20e1a;
}

.emp-cupo-hint {
  display: block;
  margin-top: 4px;
  font-size: 11.5px;
  color: #475569;
}

.emp-upload-dropzone {
  border: 2px dashed #cbd5e1;
  border-radius: 12px;
  padding: 18px 20px;
  background: #f8fafc;
  display: flex;
  align-items: center;
  gap: 14px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.emp-upload-dropzone:hover {
  border-color: #c20e1a;
  background: #fff5f5;
}

.emp-dropzone-icon-box {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  color: #c20e1a;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.emp-dropzone-icon-box svg {
  width: 22px;
  height: 22px;
}

.emp-dropzone-text {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.emp-dropzone-title {
  font-size: 13.5px;
  color: #0f172a;
}

.emp-dropzone-desc {
  font-size: 12px;
  color: #64748b;
}

.emp-file-selected-box {
  border: 1px solid #cbd5e1;
  border-radius: 12px;
  padding: 12px 16px;
  background: #f8fafc;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.emp-file-info {
  display: flex;
  align-items: center;
  gap: 12px;
}

.emp-file-info > div:last-child {
  display: flex;
  flex-direction: column;
}

.emp-file-actions {
  display: flex;
  gap: 8px;
}

.emp-modal-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-top: 16px;
  margin-top: 16px;
  border-top: 1px solid #e2e8f0;
  gap: 12px;
  flex-wrap: wrap;
}

.emp-footer-btns {
  display: flex;
  align-items: center;
  gap: 10px;
}

.confirm-dialog-card {
  background: #ffffff;
  border-radius: 16px;
  width: 100%;
  max-width: 440px;
  padding: 26px 24px 22px;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.18);
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.confirm-icon-box {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  background: #fef2f2;
  color: #dc2626;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 14px;
}

.confirm-icon-box svg {
  width: 26px;
  height: 26px;
}

.confirm-heading {
  margin: 0 0 8px;
  font-size: 17px;
  font-weight: 800;
  color: #0b1c30;
}

.confirm-text {
  margin: 0 0 18px;
  font-size: 13.5px;
  color: #475569;
  line-height: 1.5;
}

.confirm-actions-row {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  width: 100%;
}
</style>
