<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted, onUpdated, nextTick } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import apiClient from '../../services/api'
import { descargarReporteExcelOferta } from '../../services/reportes'
import { suscribirTiempoReal, notificarCambio } from '../../services/realtime'
import PaginacionInstitucional from '../common/PaginacionInstitucional.vue'

const router = useRouter()
const route = useRoute()

// --- ESTADOS REACTIVOS ---
const ofertas = ref([])
const topScrollRef = ref(null)
const tableScrollRef = ref(null)
const tableScrollWidth = ref(0)
let isSyncingScroll = false

const syncScroll = (source) => {
  if (isSyncingScroll) return
  isSyncingScroll = true
  const topEl = topScrollRef.value
  const bottomEl = tableScrollRef.value
  if (topEl && bottomEl) {
    if (source === 'top') {
      bottomEl.scrollLeft = topEl.scrollLeft
    } else {
      topEl.scrollLeft = bottomEl.scrollLeft
    }
  }
  requestAnimationFrame(() => {
    isSyncingScroll = false
  })
}

const actualizarAnchoScrollTabla = () => {
  nextTick(() => {
    if (tableScrollRef.value) {
      tableScrollWidth.value = tableScrollRef.value.scrollWidth
    }
  })
}

onUpdated(actualizarAnchoScrollTabla)
const cargando = ref(false)
const errorCarga = ref('')
const busqueda = ref('')
const filtroCategoria = ref('Todas')
const filtroTipoInscripcion = ref('Todas')
const filtroModalidad = ref('Todas')
const filtroEstado = ref('Todas')
const filtroPeriodo = ref('Todos')
let periodoInicializado = false
const filtroKpiEspecial = ref('') // '' | 'vigentes' | 'cupo_completado' | 'cupo_pendiente' | 'por_vencer'

function toggleFiltroKpi(kpiKey) {
  if (filtroKpiEspecial.value === kpiKey) {
    filtroKpiEspecial.value = ''
    if (kpiKey === 'vigentes') filtroEstado.value = 'Todas'
    return
  }
  filtroKpiEspecial.value = kpiKey
  if (kpiKey === 'vigentes') {
    filtroEstado.value = '1'
  } else if (filtroEstado.value === '1') {
    filtroEstado.value = 'Todas'
  }
}

// Navegación directa por ruta hacia el detalle del curso
function verDetalleCurso(oferta) {
  router.push(`/admin/programas/${oferta.oferta_academica_id}`)
}

// Catálogos cargados desde la API
const categorias = ref([])
const tiposInscripcion = ref([])
const periodosAcademicos = ref([])
const estadosOferta = ref([])
const docentes = ref([])

// Toast de notificación institucional
const toast = reactive({
  visible: false,
  mensaje: '',
  tipo: 'success', // 'success' | 'error'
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

// Helper: Formato de Moneda Colombiana COP
function formatMoney(num) {
  if (num === null || num === undefined || isNaN(num)) return '$ 0'
  return '$ ' + Math.round(Number(num)).toLocaleString('es-CO')
}

// Helper: Desformatear moneda para cálculos numéricos
function parseMoney(val) {
  if (!val) return 0
  const clean = String(val).replace(/[^0-9]/g, '')
  return parseFloat(clean) || 0
}

// Helper: Limpiar fecha para inputs tipo date (YYYY-MM-DD)
function limpiarFecha(fechaStr) {
  if (!fechaStr) return ''
  return String(fechaStr).split('T')[0].split(' ')[0]
}

// Helper: Cálculo de días restantes para cierre de inscripción
function diasParaCierre(fechaCierreStr) {
  if (!fechaCierreStr) return 999
  const hoy = new Date()
  hoy.setHours(0, 0, 0, 0)
  const limpia = limpiarFecha(fechaCierreStr)
  const partes = limpia.split('-').map(Number)
  if (partes.length < 3 || isNaN(partes[0])) return 999
  const cierre = new Date(partes[0], partes[1] - 1, partes[2])
  cierre.setHours(0, 0, 0, 0)
  const diffTime = cierre.getTime() - hoy.getTime()
  return Math.ceil(diffTime / (1000 * 60 * 60 * 24))
}

// --- ESTADÍSTICAS GENERALES (KPIS SOLICITADOS) ---
// 1. Ofertas vigentes
// 2. Ofertas que completaron el cupo mínimo
// 3. Ofertas que no lo han completado
// 4. Ofertas cuyo periodo de inscripción está a punto de vencer (<= 5 días)
const kpis = computed(() => {
  const lista = ofertas.value

  const vigentes = lista.filter(o => o.estado_oferta_id === 1 || o.estado === 'Inscripción Abierta').length

  const cupoMinimoCompletado = lista.filter(o => {
    const confirmados = Number(o.inscritos_confirmados || 0)
    const minimo = Number(o.minimo_inscritos || 0)
    return minimo > 0 && confirmados >= minimo
  }).length

  const cupoMinimoPendiente = lista.filter(o => {
    const confirmados = Number(o.inscritos_confirmados || 0)
    const minimo = Number(o.minimo_inscritos || 0)
    return confirmados < minimo
  }).length

  const inscripcionPorVencer = lista.filter(o => {
    const dias = diasParaCierre(o.fecha_cierre_inscripciones)
    return dias >= 0 && dias <= 5 && (o.estado_oferta_id === 1 || o.estado === 'Inscripción Abierta')
  }).length

  return {
    vigentes,
    cupoMinimoCompletado,
    cupoMinimoPendiente,
    inscripcionPorVencer,
  }
})

// --- CARGA DE DATOS ---
async function cargarCatalogos() {
  try {
    const res = await apiClient.get('/catalogos')
    if (res.data) {
      categorias.value = res.data.categorias_ofertas || []
      tiposInscripcion.value = res.data.tipos_inscripcion || []
      periodosAcademicos.value = res.data.periodos_academicos || []
      if (!periodoInicializado && periodosAcademicos.value.length > 0) {
        const periodoActual = periodosAcademicos.value.find(p => p.activo) || periodosAcademicos.value[0]
        filtroPeriodo.value = periodoActual.periodo_academico_id
        periodoInicializado = true
      }
      estadosOferta.value = res.data.estados_oferta || []
      docentes.value = res.data.docentes || []
    }
  } catch (err) {
    console.error('Error cargando catálogos:', err)
  }
}

async function cargarOfertas(silencioso = false) {
  if (!silencioso) cargando.value = true
  errorCarga.value = ''
  try {
    const res = await apiClient.get('/admin/ofertas', {
      params: { incluir_todas: true },
    })
    if (res.data && res.data.data) {
      ofertas.value = res.data.data
    }
  } catch (err) {
    console.error('Error cargando ofertas:', err)
    if (!silencioso) {
      errorCarga.value = 'No fue posible conectar con el servidor para obtener las ofertas académicas.'
    }
  } finally {
    cargando.value = false
  }
}

let desuscribirRealtime = null

onMounted(async () => {
  await Promise.all([cargarCatalogos(), cargarOfertas()])

  // Si se ingresó solicitando editar directamente un programa específico (?editar=ID)
  if (route.query.editar) {
    const editId = Number(route.query.editar)
    const target = ofertas.value.find(o => o.oferta_academica_id === editId)
    if (target) {
      abrirModalEditar(target)
    }
  }

  // Sincronización en tiempo real
  desuscribirRealtime = suscribirTiempoReal((evento) => {
    cargarOfertas(true)
    cargarCatalogos()
  })
})

onUnmounted(() => {
  if (desuscribirRealtime) desuscribirRealtime()
})

// --- FILTRADO DE OFERTAS ---
const ofertasFiltradas = computed(() => {
  const q = busqueda.value.toLowerCase().trim()
  return ofertas.value.filter(o => {
    const matchBusqueda = !q ||
      (o.nombre && o.nombre.toLowerCase().includes(q)) ||
      (o.descripcion && o.descripcion.toLowerCase().includes(q)) ||
      (o.docentes && o.docentes.some(d => d.nombres_apellidos && d.nombres_apellidos.toLowerCase().includes(q)))

    const matchCategoria = filtroCategoria.value === 'Todas' ||
      String(o.categoria_id) === String(filtroCategoria.value)

    const matchTipoInscripcion = filtroTipoInscripcion.value === 'Todas' ||
      String(o.tipo_inscripcion_id) === String(filtroTipoInscripcion.value) ||
      (o.area && o.area === filtroTipoInscripcion.value)

    const matchModalidad = filtroModalidad.value === 'Todas' ||
      o.modalidad === filtroModalidad.value

    const matchEstado = filtroEstado.value === 'Todas' ||
      String(o.estado_oferta_id) === String(filtroEstado.value) ||
      o.estado === filtroEstado.value

    const matchPeriodo = filtroPeriodo.value === 'Todos' ||
      String(o.periodo_academico_id) === String(filtroPeriodo.value)

    let matchKpi = true
    if (filtroKpiEspecial.value === 'vigentes') {
      matchKpi = o.estado_oferta_id === 1 || o.estado === 'Inscripción Abierta'
    } else if (filtroKpiEspecial.value === 'cupo_completado') {
      const confirmados = Number(o.inscritos_confirmados || 0)
      const minimo = Number(o.minimo_inscritos || 0)
      matchKpi = minimo > 0 && confirmados >= minimo
    } else if (filtroKpiEspecial.value === 'cupo_pendiente') {
      const confirmados = Number(o.inscritos_confirmados || 0)
      const minimo = Number(o.minimo_inscritos || 0)
      matchKpi = confirmados < minimo
    } else if (filtroKpiEspecial.value === 'por_vencer') {
      const dias = diasParaCierre(o.fecha_cierre_inscripciones)
      matchKpi = dias >= 0 && dias <= 5 && (o.estado_oferta_id === 1 || o.estado === 'Inscripción Abierta')
    }

    return matchBusqueda && matchCategoria && matchTipoInscripcion && matchModalidad && matchEstado && matchPeriodo && matchKpi
  })
})

// Control de paginación institucional de ofertas académicas
const paginaActual = ref(1)
const porPagina = ref(8)

watch([busqueda, filtroCategoria, filtroTipoInscripcion, filtroModalidad, filtroEstado, filtroPeriodo, filtroKpiEspecial], () => {
  paginaActual.value = 1
})

const ofertasPaginadas = computed(() => {
  const inicio = (paginaActual.value - 1) * porPagina.value
  return ofertasFiltradas.value.slice(inicio, inicio + porPagina.value)
})

// Utilidades de Fechas Institucionales
function getHoyStr() {
  const d = new Date()
  const year = d.getFullYear()
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

function sumarDias(fechaStr, dias = 1) {
  if (!fechaStr) return ''
  const partes = String(fechaStr).split('T')[0].split('-')
  if (partes.length !== 3) return ''
  const d = new Date(Number(partes[0]), Number(partes[1]) - 1, Number(partes[2]))
  d.setDate(d.getDate() + dias)
  const year = d.getFullYear()
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

const hoyStr = computed(() => getHoyStr())

// --- MODAL DE CREACIÓN Y EDICIÓN ---
const modalAbierto = ref(false)
const modalModo = ref('crear') // 'crear' | 'editar'
const ofertaEditandoId = ref(null)
const guardando = ref(false)
const errorModal = ref('')

// Manejo de archivo de imagen
const imageInputRef = ref(null)
const archivoImagen = ref(null)
const imagenPreviewUrl = ref('')

function triggerImageInput() {
  imageInputRef.value?.click()
}

function onImageSelected(e) {
  const file = e.target.files?.[0]
  if (!file) return

  // Validar tamaño máximo 5 MB (5,242,880 bytes)
  const maxBytes = 5 * 1024 * 1024
  if (file.size > maxBytes) {
    erroresValidacion.value = ['La imagen seleccionada supera el límite máximo permitido de 5 MB.']
    archivoImagen.value = null
    imagenPreviewUrl.value = ''
    e.target.value = ''
    return
  }

  // Validar formato de imagen
  if (!file.type.startsWith('image/')) {
    erroresValidacion.value = ['El archivo seleccionado debe ser una imagen válida (JPG, PNG, WEBP).']
    archivoImagen.value = null
    imagenPreviewUrl.value = ''
    e.target.value = ''
    return
  }

  archivoImagen.value = file
  imagenPreviewUrl.value = URL.createObjectURL(file)
  erroresValidacion.value = erroresValidacion.value.filter(msg => !msg.toLowerCase().includes('imagen'))
}

function removerImagen() {
  archivoImagen.value = null
  imagenPreviewUrl.value = ''
  form.imagen_url = ''
  if (imageInputRef.value) {
    imageInputRef.value.value = ''
  }
}

// Cascada de fechas oficiales
function onFechaAperturaChange() {
  if (form.fecha_apertura && form.fecha_cierre_inscripciones && form.fecha_cierre_inscripciones < form.fecha_apertura) {
    form.fecha_cierre_inscripciones = form.fecha_apertura
  }
  onFechaCierreChange()
}

function onFechaCierreChange() {
  if (form.fecha_cierre_inscripciones && form.fecha_inicio && form.fecha_inicio <= form.fecha_cierre_inscripciones) {
    form.fecha_inicio = sumarDias(form.fecha_cierre_inscripciones, 1)
  }
  onFechaInicioChange()
}

function onFechaInicioChange() {
  if (form.fecha_inicio && form.fecha_fin && form.fecha_fin <= form.fecha_inicio) {
    form.fecha_fin = sumarDias(form.fecha_inicio, 1)
  }
}

const formInicial = () => {
  return {
    nombre: '',
    categoria_id: '',
    tipo_inscripcion_id: '',
    modalidad: '',
    periodo_academico_id: '',
    docente_id: '',
    intensidad_horaria: '',
    cupo_maximo: '',
    precio_base_raw: 0,
    permite_cuotas: false,
    max_cuotas: 2,
    recaudacion_minima_raw: 0,
    precio_base_formatted: '',
    recaudacion_minima_formatted: '',
    fecha_apertura: '',
    fecha_cierre_inscripciones: '',
    fecha_inicio: '',
    fecha_fin: '',
    estado_oferta_id: '',
    imagen_url: '',
    descripcion: '',
  }
}

const form = reactive(formInicial())

// Listas reactivas de asignación modular y gastos operativos
const docentesAsignados = ref([])
const gastosOperativos = ref([])

// Errores de validación institucional Univalle
const erroresValidacion = ref([])
const erroresCampos = ref({})

// Cálculos de horas y costos de docentes
const totalHorasAsignadas = computed(() => {
  return docentesAsignados.value.reduce((acc, d) => acc + (parseInt(d.horas_asignadas) || 0), 0)
})

const horasRestantes = computed(() => {
  return (parseInt(form.intensidad_horaria) || 0) - totalHorasAsignadas.value
})

const horasExcedidas = computed(() => {
  const intensidad = parseInt(form.intensidad_horaria) || 0
  return totalHorasAsignadas.value > intensidad
})

const costoTotalDocentes = computed(() => {
  return docentesAsignados.value.reduce((acc, d) => {
    const horas = parseInt(d.horas_asignadas) || 0
    const tarifa = parseFloat(d.valor_hora) || 0
    return acc + (horas * tarifa)
  }, 0)
})

// Gasto obligatorio de imprevistos (porcentaje variable sobre cupo_maximo * precio_base)
const porcentajeImprevistos = ref(5)
const gastoImprevistos = computed(() => {
  const cupoMax = parseInt(form.cupo_maximo) || 0
  const precio = parseFloat(form.precio_base_raw) || 0
  const pct = Math.max(0, Math.min(100, parseFloat(porcentajeImprevistos.value) || 0)) / 100
  return Math.round(cupoMax * precio * pct)
})

// Costos de otros gastos operativos adicionales
const costoGastosAdicionales = computed(() => {
  return gastosOperativos.value.reduce((acc, g) => acc + (parseFloat(g.valor) || 0), 0)
})

// Costos de otros gastos operativos (incluye 5% de imprevistos)
const costoTotalGastos = computed(() => {
  return costoGastosAdicionales.value + gastoImprevistos.value
})

// Costo operativo total (Docentes + Gastos)
const costoOperativoTotal = computed(() => {
  return costoTotalDocentes.value + costoTotalGastos.value
})

const esCategoriaDiplomado = computed(() => {
  const cat = categorias.value.find((c) => String(c.categoria_id) === String(form.categoria_id))
  return Boolean(cat?.nombre?.toLowerCase().includes('diplomado'))
})

watch(() => form.categoria_id, (nuevo, anterior) => {
  if (anterior && nuevo !== anterior && modalModo.value === 'crear') {
    form.intensidad_horaria = ''
  }
})

// Cálculo de viabilidad financiera y validación de cupo
const viabilidad = computed(() => {
  const precio = form.precio_base_raw || 0
  const recaudacion = form.recaudacion_minima_raw || 0
  const cupoMax = parseInt(form.cupo_maximo) || 0
  const intensidad = parseInt(form.intensidad_horaria) || 0
  const costoTotal = costoOperativoTotal.value

  let minimoInscritos = 0
  if (precio > 0 && recaudacion > 0) {
    minimoInscritos = Math.ceil(recaudacion / precio)
  }

  const superaCupo = cupoMax > 0 && minimoInscritos > cupoMax
  const noCubreCostos = costoTotal > 0 && recaudacion < costoTotal
  const horasIncompletas = intensidad > 0 && totalHorasAsignadas.value !== intensidad
  const esViable = !superaCupo && !noCubreCostos && !horasIncompletas && minimoInscritos > 0

  let porcentajeCupo = 0
  if (cupoMax > 0 && minimoInscritos > 0) {
    porcentajeCupo = Math.round((minimoInscritos / cupoMax) * 100)
  }

  let alertaTexto = null
  if (superaCupo) {
    alertaTexto = `Inviable: Se requieren mínimo ${minimoInscritos} inscritos para punto de equilibrio, pero el cupo máximo es de ${cupoMax} cupos.`
  } else if (horasExcedidas.value) {
    alertaTexto = `Inconsistencia de Horas: Las horas asignadas a los docentes (${totalHorasAsignadas.value} h) superan la intensidad total del curso (${form.intensidad_horaria} h).`
  } else if (totalHorasAsignadas.value < intensidad) {
    const faltan = intensidad - totalHorasAsignadas.value
    alertaTexto = `Distribución Incompleta: Debes distribuir las ${intensidad} horas completas entre los docentes (faltan ${faltan} h por asignar).`
  } else if (noCubreCostos) {
    alertaTexto = `Alerta Financiera: La recaudación mínima (${formatMoney(recaudacion)}) no cubre los costos operativos del programa (${formatMoney(costoTotal)} = Docentes: ${formatMoney(costoTotalDocentes.value)} + Gastos: ${formatMoney(costoTotalGastos.value)}).`
  }

  return {
    minimoInscritos,
    superaCupo,
    noCubreCostos,
    horasIncompletas,
    esViable,
    porcentajeCupo,
    alertaTexto,
  }
})

// Control estricto de solo dígitos (bloquea letras y símbolos al teclear)
function permitirSoloDigitos(event) {
  if (event.ctrlKey || event.metaKey || event.altKey) return
  const teclasControl = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Enter', 'Home', 'End']
  if (teclasControl.includes(event.key)) return

  if (!/^[0-9]$/.test(event.key)) {
    event.preventDefault()
  }
}

// Pegado seguro: solo deja pasar dígitos numéricos
function onPasteSoloDigitos(event) {
  event.preventDefault()
  const pasteData = (event.clipboardData || window.clipboardData)?.getData('text') || ''
  const clean = pasteData.replace(/\D/g, '')
  if (clean) {
    document.execCommand('insertText', false, clean)
  }
}

// Gestión interactiva de docentes modulares
function esDocenteYaAsignado(docenteId, currentIdx) {
  if (!docenteId) return false
  return docentesAsignados.value.some(
    (d, i) => i !== currentIdx && String(d.docente_id) === String(docenteId)
  )
}

function agregarDocenteAsignado() {
  if (docentes.value.length > 0 && docentesAsignados.value.length >= docentes.value.length) {
    mostrarNotificacion('Todos los docentes disponibles ya han sido asignados a este programa.', 'error')
    return
  }
  const horasSugeridas = Math.max(1, horasRestantes.value > 0 ? horasRestantes.value : 10)
  docentesAsignados.value.push({
    docente_id: '',
    area_materia: '',
    horas_asignadas: horasSugeridas,
    valor_hora: 60000,
  })
}

function eliminarDocenteAsignado(idx) {
  if (docentesAsignados.value.length > 1) {
    docentesAsignados.value.splice(idx, 1)
  } else {
    mostrarNotificacion('El programa debe contar al menos con un docente asignado.', 'error')
  }
}

function onDocenteSelectChange(item) {
  const d = docentes.value.find(doc => String(doc.docente_id) === String(item.docente_id))
  if (d) {
    item.valor_hora = parseFloat(d.valor_hora_base) || 60000
    if (!item.area_materia && d.area_especialidad) {
      item.area_materia = d.area_especialidad
    }
  }
}

function onInputDocenteHoras(e, item, idx) {
  const clean = e.target.value.replace(/[^0-9]/g, '')
  item.horas_asignadas = clean ? parseInt(clean, 10) : ''
  e.target.value = item.horas_asignadas
  if (erroresCampos.value['docente_horas_' + idx]) {
    delete erroresCampos.value['docente_horas_' + idx]
  }
  if (erroresCampos.value.distribucion_horas) {
    delete erroresCampos.value.distribucion_horas
  }
}

// Gestión interactiva de otros gastos operativos
function agregarGastoOperativo() {
  gastosOperativos.value.push({
    concepto: '',
    valor: 0,
    valor_formatted: '',
    observaciones: '',
  })
}

function eliminarGastoOperativo(idx) {
  gastosOperativos.value.splice(idx, 1)
}

function onInputGastoValor(e, gasto, idx) {
  const num = parseMoney(e.target.value)
  gasto.valor = num
  gasto.valor_formatted = num > 0 ? formatMoney(num) : ''
  e.target.value = gasto.valor_formatted
  if (erroresCampos.value['gasto_valor_' + idx]) {
    delete erroresCampos.value['gasto_valor_' + idx]
  }
}

// Manejo de inputs monetarios
function onInputPrecioBase(e) {
  const num = parseMoney(e.target.value)
  form.precio_base_raw = num
  form.precio_base_formatted = num > 0 ? formatMoney(num) : ''
  e.target.value = form.precio_base_formatted
  if (erroresCampos.value.precio_base) {
    delete erroresCampos.value.precio_base
  }
}

function onInputRecaudacionMinima(e) {
  const num = parseMoney(e.target.value)
  form.recaudacion_minima_raw = num
  form.recaudacion_minima_formatted = num > 0 ? formatMoney(num) : ''
  e.target.value = form.recaudacion_minima_formatted
  if (erroresCampos.value.recaudacion_minima) {
    delete erroresCampos.value.recaudacion_minima
  }
}

// Restricción estricta de solo números en inputs numéricos
function onInputSoloNumeros(e, campo) {
  const clean = e.target.value.replace(/[^0-9]/g, '')
  form[campo] = clean ? parseInt(clean, 10) : ''
  e.target.value = form[campo]
  if (campo === 'intensidad_horaria' && docentesAsignados.value.length === 1) {
    docentesAsignados.value[0].horas_asignadas = form[campo] || 0
  }
  if (erroresCampos.value[campo]) {
    delete erroresCampos.value[campo]
  }
  if (erroresCampos.value.distribucion_horas) {
    delete erroresCampos.value.distribucion_horas
  }
}

function abrirModalCrear() {
  cargarCatalogos()
  modalModo.value = 'crear'
  ofertaEditandoId.value = null
  errorModal.value = ''
  erroresValidacion.value = []
  erroresCampos.value = {}
  archivoImagen.value = null
  imagenPreviewUrl.value = ''
  if (imageInputRef.value) {
    imageInputRef.value.value = ''
  }
  Object.assign(form, formInicial())

  docentesAsignados.value = []
  gastosOperativos.value = []

  modalAbierto.value = true
}

function abrirModalEditar(oferta) {
  cargarCatalogos()
  modalModo.value = 'editar'
  ofertaEditandoId.value = oferta.oferta_academica_id
  errorModal.value = ''
  erroresValidacion.value = []
  erroresCampos.value = {}
  archivoImagen.value = null
  imagenPreviewUrl.value = oferta.imagen_url || ''
  if (imageInputRef.value) {
    imageInputRef.value.value = ''
  }

  form.nombre = oferta.nombre || ''
  form.categoria_id = oferta.categoria_id || ''
  form.tipo_inscripcion_id = oferta.tipo_inscripcion_id || ''
  form.modalidad = oferta.modalidad || 'Virtual'
  form.periodo_academico_id = oferta.periodo_academico_id || ''
  form.intensidad_horaria = oferta.intensidad_horaria || 40
  form.cupo_maximo = oferta.cupo_maximo || 30
  form.precio_base_raw = parseFloat(oferta.precio_base) || 0
  form.permite_cuotas = Boolean(oferta.permite_cuotas)
  form.max_cuotas = Number(oferta.max_cuotas) || 2
  form.recaudacion_minima_raw = parseFloat(oferta.recaudacion_minima) || 0
  form.precio_base_formatted = formatMoney(form.precio_base_raw)
  form.recaudacion_minima_formatted = formatMoney(form.recaudacion_minima_raw)
  form.fecha_apertura = limpiarFecha(oferta.fecha_apertura) || '2026-02-01'
  form.fecha_cierre_inscripciones = limpiarFecha(oferta.fecha_cierre_inscripciones) || '2026-04-30'
  form.fecha_inicio = limpiarFecha(oferta.fecha_inicio) || '2026-05-10'
  form.fecha_fin = limpiarFecha(oferta.fecha_fin) || '2026-06-20'
  form.estado_oferta_id = oferta.estado_oferta_id || 1
  form.imagen_url = oferta.imagen_url || ''
  form.descripcion = oferta.descripcion || ''

  // Cargar lista de docentes asignados con datos modulares
  if (Array.isArray(oferta.docentes) && oferta.docentes.length > 0) {
    docentesAsignados.value = oferta.docentes.map(d => ({
      docente_id: d.docente_id,
      area_materia: d.pivot?.area_materia || '',
      horas_asignadas: d.pivot?.horas_asignadas ? Number(d.pivot.horas_asignadas) : Number(oferta.intensidad_horaria || 0),
      valor_hora: d.pivot?.valor_hora ? Number(d.pivot.valor_hora) : Number(d.valor_hora_base || 60000),
    }))
    form.docente_id = oferta.docentes[0].docente_id
  } else if (docentes.value.length > 0) {
    const primerDoc = docentes.value[0]
    form.docente_id = primerDoc.docente_id
    docentesAsignados.value = [
      {
        docente_id: primerDoc.docente_id,
        area_materia: 'Docencia General del Programa',
        horas_asignadas: form.intensidad_horaria,
        valor_hora: parseFloat(primerDoc.valor_hora_base) || 60000,
      },
    ]
  } else {
    docentesAsignados.value = []
  }

  // Cargar lista de otros gastos operativos con formateo de dinero
  if (Array.isArray(oferta.gastos) && oferta.gastos.length > 0) {
    gastosOperativos.value = oferta.gastos.map(g => {
      const val = parseFloat(g.valor) || 0
      return {
        concepto: g.concepto || '',
        valor: val,
        valor_formatted: val > 0 ? formatMoney(val) : '',
        observaciones: g.observaciones || '',
      }
    })
  } else {
    gastosOperativos.value = []
  }

  modalAbierto.value = true
}

function cerrarModal() {
  modalAbierto.value = false
  errorModal.value = ''
  erroresValidacion.value = []
  erroresCampos.value = {}
}

const exportandoId = ref(null)

async function exportarExcelOferta(oferta) {
  if (!oferta?.oferta_academica_id || exportandoId.value) return
  exportandoId.value = oferta.oferta_academica_id
  try {
    await descargarReporteExcelOferta(oferta.oferta_academica_id, oferta.nombre)
    mostrarToast('Reporte Excel descargado exitosamente.', 'success')
  } catch (err) {
    console.error('Error al exportar reporte Excel:', err)
    mostrarToast('No se pudo generar el reporte Excel del programa.', 'error')
  } finally {
    exportandoId.value = null
  }
}

// Cierre seguro por doble clic exterior
function onOverlayDblClick(e) {
  if (e.target.classList.contains('modal-overlay')) {
    cerrarModal()
  }
}

async function guardarOferta() {
  errorModal.value = ''
  erroresValidacion.value = []
  erroresCampos.value = {}

  // 1. Información General y Curricular
  if (!form.nombre || !form.nombre.trim()) {
    erroresValidacion.value.push('El nombre del programa académico institucional es obligatorio.')
    erroresCampos.value.nombre = true
  }

  if (!form.categoria_id) {
    erroresValidacion.value.push('Debe seleccionar la categoría curricular del programa.')
    erroresCampos.value.categoria_id = true
  }

  if (!form.tipo_inscripcion_id) {
    erroresValidacion.value.push('Debe seleccionar el tipo de inscripción (área de conocimiento).')
    erroresCampos.value.tipo_inscripcion_id = true
  }

  if (!form.periodo_academico_id) {
    erroresValidacion.value.push('Debe seleccionar el periodo académico institucional de la Seccional Palmira.')
    erroresCampos.value.periodo_academico_id = true
  }

  const intensidad = parseInt(form.intensidad_horaria, 10) || 0
  const categoriaSeleccionada = categorias.value.find(
    (c) => String(c.categoria_id) === String(form.categoria_id)
  )
  const esDiplomado = categoriaSeleccionada?.nombre?.toLowerCase().includes('diplomado')

  if (intensidad <= 0) {
    erroresValidacion.value.push('La intensidad horaria total del curso debe ser un valor numérico mayor a 0 horas.')
    erroresCampos.value.intensidad_horaria = true
  } else if (esDiplomado && intensidad < 100) {
    erroresValidacion.value.push('Un diplomado no puede tener menos de 100 horas de intensidad horaria.')
    erroresCampos.value.intensidad_horaria = true
  }

  const cupoMax = parseInt(form.cupo_maximo, 10) || 0
  if (cupoMax <= 0) {
    erroresValidacion.value.push('El cupo máximo de participantes debe ser un número entero mayor a 0.')
    erroresCampos.value.cupo_maximo = true
  }

  // 2. Equipo Docente y Distribución de Horas
  if (docentesAsignados.value.length === 0) {
    erroresValidacion.value.push('Debe asignar al menos un docente responsable al programa académico.')
    erroresCampos.value.docentes = true
  } else {
    const docentesVistos = new Set()
    docentesAsignados.value.forEach((doc, idx) => {
      if (!doc.docente_id) {
        erroresValidacion.value.push(`Docente #${idx + 1}: Debe seleccionar el docente de la lista institucional.`)
        erroresCampos.value['docente_' + idx] = true
      } else if (docentesVistos.has(String(doc.docente_id))) {
        erroresValidacion.value.push(`Docente #${idx + 1}: Este docente ya está asignado. No se puede repetir un docente en el mismo programa.`)
        erroresCampos.value['docente_' + idx] = true
      } else {
        docentesVistos.add(String(doc.docente_id))
      }
      if (!doc.area_materia || !doc.area_materia.trim()) {
        erroresValidacion.value.push(`Docente #${idx + 1}: Especifique el área o materia que impartirá en el curso.`)
        erroresCampos.value['docente_area_' + idx] = true
      }
      const h = parseInt(doc.horas_asignadas, 10) || 0
      if (h <= 0) {
        erroresValidacion.value.push(`Docente #${idx + 1}: Las horas asignadas deben ser un número mayor a 0.`)
        erroresCampos.value['docente_horas_' + idx] = true
      }
    })

    // Restricción crítica: Las horas deben distribuirse completas (no guardar si faltan horas)
    if (intensidad > 0) {
      if (totalHorasAsignadas.value < intensidad) {
        const faltan = intensidad - totalHorasAsignadas.value
        erroresValidacion.value.push(`Distribución horaria incompleta: Debe distribuir las ${intensidad} horas completas del programa entre los docentes asignados. Faltan ${faltan} horas por asignar.`)
        erroresCampos.value.distribucion_horas = true
      } else if (totalHorasAsignadas.value > intensidad) {
        const exceso = totalHorasAsignadas.value - intensidad
        erroresValidacion.value.push(`Exceso en horas docentes: Las horas asignadas (${totalHorasAsignadas.value} h) superan la intensidad total del curso (${intensidad} h) por ${exceso} horas.`)
        erroresCampos.value.distribucion_horas = true
      }
    }
  }

  // 3. Gastos Operativos (si hay concepto, el valor debe ser mayor a 0)
  gastosOperativos.value.forEach((g, gIdx) => {
    if (g.concepto && g.concepto.trim() && (!g.valor || g.valor <= 0)) {
      erroresValidacion.value.push(`Gasto Operativo #${gIdx + 1} (${g.concepto}): Ingrese un valor mayor a $0 en formato de dinero.`)
      erroresCampos.value['gasto_valor_' + gIdx] = true
    }
  })

  // 4. Parámetros Financieros & Viabilidad
  if (!form.precio_base_raw || form.precio_base_raw <= 0) {
    erroresValidacion.value.push('El precio base por participante debe ser un monto numérico mayor a $0.')
    erroresCampos.value.precio_base = true
  }

  if (!form.recaudacion_minima_raw || form.recaudacion_minima_raw <= 0) {
    erroresValidacion.value.push('La recaudación mínima para el punto de equilibrio debe ser mayor a $0.')
    erroresCampos.value.recaudacion_minima = true
  }

  if (viabilidad.value.superaCupo) {
    erroresValidacion.value.push(viabilidad.value.alertaTexto)
    erroresCampos.value.cupo_maximo = true
  }

  if (viabilidad.value.noCubreCostos) {
    erroresValidacion.value.push(viabilidad.value.alertaTexto)
    erroresCampos.value.recaudacion_minima = true
  }

  // 5. Validación de Cronograma y Fechas Institucionales
  const hoyActual = getHoyStr()
  if (modalModo.value === 'crear' && form.fecha_apertura && form.fecha_apertura < hoyActual) {
    erroresValidacion.value.push('La fecha de apertura de inscripciones no puede ser menor a la fecha actual.')
    erroresCampos.value.fecha_apertura = true
  }
  if (form.fecha_apertura && form.fecha_cierre_inscripciones && form.fecha_cierre_inscripciones < form.fecha_apertura) {
    erroresValidacion.value.push('El cierre de inscripciones no puede ser menor a la fecha de apertura.')
    erroresCampos.value.fecha_cierre_inscripciones = true
  }
  if (form.fecha_cierre_inscripciones && form.fecha_inicio && form.fecha_inicio <= form.fecha_cierre_inscripciones) {
    erroresValidacion.value.push('La fecha de inicio de clases no puede ser igual o anterior a la fecha de cierre de inscripciones.')
    erroresCampos.value.fecha_inicio = true
  }
  if (form.fecha_inicio && form.fecha_fin && form.fecha_fin <= form.fecha_inicio) {
    erroresValidacion.value.push('La fecha de finalización de clases no puede ser igual o menor a la fecha de inicio de clases.')
    erroresCampos.value.fecha_fin = true
  }

  // Si existen errores, detener ejecución y hacer scroll al banner de validación
  if (erroresValidacion.value.length > 0) {
    const dialogEl = document.querySelector('.modal-body-form')
    if (dialogEl) dialogEl.scrollTop = 0
    return
  }

  guardando.value = true

  const formData = new FormData()
  formData.append('categoria_id', Number(form.categoria_id))
  formData.append('tipo_inscripcion_id', Number(form.tipo_inscripcion_id))
  formData.append('nombre', form.nombre.trim())
  if (form.descripcion) formData.append('descripcion', form.descripcion.trim())
  formData.append('modalidad', form.modalidad)
  formData.append('intensidad_horaria', Number(form.intensidad_horaria))
  formData.append('precio_base', Number(form.precio_base_raw))
  formData.append('permite_cuotas', form.permite_cuotas ? 1 : 0)
  formData.append('max_cuotas', form.permite_cuotas ? Number(form.max_cuotas || 2) : 1)
  formData.append('recaudacion_minima', Number(form.recaudacion_minima_raw))
  formData.append('periodo_academico_id', Number(form.periodo_academico_id))
  formData.append('fecha_apertura', form.fecha_apertura)
  formData.append('fecha_cierre_inscripciones', form.fecha_cierre_inscripciones)
  formData.append('fecha_inicio', form.fecha_inicio)
  formData.append('fecha_fin', form.fecha_fin)
  formData.append('cupo_maximo', Number(form.cupo_maximo))
  formData.append('estado_oferta_id', Number(form.estado_oferta_id))

  // Manejo de archivo de imagen (máx 5MB) o URL
  if (archivoImagen.value) {
    formData.append('imagen', archivoImagen.value)
  } else if (form.imagen_url) {
    formData.append('imagen_url', form.imagen_url.trim())
  }

  // Estructura modular de docentes
  const docentesPayload = docentesAsignados.value.map(d => ({
    docente_id: Number(d.docente_id),
    area_materia: d.area_materia ? d.area_materia.trim() : 'Docencia Modular',
    horas_asignadas: Number(d.horas_asignadas || 0),
    valor_hora: Number(d.valor_hora || 0),
  }))
  formData.append('docentes', JSON.stringify(docentesPayload))

  // Rubros de otros gastos operativos
  const gastosPayload = gastosOperativos.value
    .filter(g => g.concepto && g.concepto.trim())
    .map(g => ({
      concepto: g.concepto.trim(),
      valor: Number(g.valor || 0),
      observaciones: g.observaciones ? g.observaciones.trim() : null,
    }))
  formData.append('gastos', JSON.stringify(gastosPayload))

  try {
    if (modalModo.value === 'crear') {
      const res = await apiClient.post('/admin/ofertas', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
      if (res.data && res.data.data) {
        mostrarNotificacion('¡Oferta de Educación Continua creada exitosamente!')
        cerrarModal()
        await cargarOfertas()
        notificarCambio('oferta_creada', { id: res.data.data.oferta_academica_id })
      }
    } else {
      formData.append('_method', 'PUT')
      const res = await apiClient.post(`/admin/ofertas/${ofertaEditandoId.value}`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
      if (res.data && res.data.data) {
        mostrarNotificacion('Oferta de Educación Continua actualizada con éxito.')
        cerrarModal()
        await cargarOfertas()
        notificarCambio('oferta_actualizada', { id: res.data.data.oferta_academica_id })
      }
    }
  } catch (err) {
    console.error('Error al guardar oferta:', err)
    if (err.response && err.response.data && err.response.data.errors) {
      const serverErrors = Object.values(err.response.data.errors).flat()
      erroresValidacion.value = serverErrors
      const dialogEl = document.querySelector('.modal-body-form')
      if (dialogEl) dialogEl.scrollTop = 0
    } else if (err.response && err.response.data && err.response.data.message) {
      erroresValidacion.value = [err.response.data.message]
      const dialogEl = document.querySelector('.modal-body-form')
      if (dialogEl) dialogEl.scrollTop = 0
    } else {
      errorModal.value = 'Ocurrió un error al procesar la solicitud en el servidor institucional. Por favor intente de nuevo.'
    }
  } finally {
    guardando.value = false
  }
}
</script>

<template>
  <div class="ofertas-section-wrapper">
    <!-- Notificación Toast -->
    <transition name="toast-fade">
      <div
        v-if="toast.visible"
        class="toast-notification"
        :class="toast.tipo"
        role="alert"
      >
        <svg v-if="toast.tipo === 'success'" class="icon-svg icon-sm" viewBox="0 0 24 24">
          <polyline points="20 6 9 17 4 12" />
        </svg>
        <svg v-else class="icon-svg icon-sm" viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="10" />
          <line x1="12" x2="12" y1="8" y2="12" />
          <line x1="12" x2="12.01" y1="16" y2="16" />
        </svg>
        <span>{{ toast.mensaje }}</span>
      </div>
    </transition>

    <!-- Header de sección y botón principal -->
    <div class="section-top-header">
      <div class="title-block">
        <h2 class="section-title">Ofertas y Programas Académicos</h2>
        <p class="section-subtitle">
          Administración de cursos, diplomados y talleres con viabilidad presupuestal y control de cupos (Seccional Palmira).
        </p>
      </div>

      <button
        type="button"
        class="btn-primary"
        @click="abrirModalCrear"
      >
        <svg class="icon-svg" viewBox="0 0 24 24">
          <line x1="12" x2="12" y1="5" y2="19" />
          <line x1="5" x2="19" y1="12" y2="12" />
        </svg>
        <span>Crear Oferta Educación Continua</span>
      </button>
    </div>

    <!-- TARJETAS DE ESTADÍSTICAS GENERALES (KPIS ESTILO ASPIRANTES) -->
    <div class="metricas-grid">
      <!-- 1. Ofertas Vigentes -->
      <div
        class="metric-card metric-clickable"
        :class="{ 'metric-active': filtroKpiEspecial === 'vigentes' }"
        @click="toggleFiltroKpi('vigentes')"
        title="Filtrar ofertas vigentes"
      >
        <div class="metric-icon-box icon-blue">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
            <path d="M6 6h10" />
            <path d="M6 10h10" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Ofertas Vigentes</span>
          <strong class="metric-val">{{ kpis.vigentes }}</strong>
          <span class="metric-sub">Programas activos en Palmira</span>
        </div>
      </div>

      <!-- 2. Cupo Mínimo Completado -->
      <div
        class="metric-card metric-clickable"
        :class="{ 'metric-active': filtroKpiEspecial === 'cupo_completado' }"
        @click="toggleFiltroKpi('cupo_completado')"
        title="Filtrar ofertas con cupo mínimo completado"
      >
        <div class="metric-icon-box icon-emerald">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" />
            <polyline points="16 10 11 15 8 12" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Cupo Mínimo Completado</span>
          <strong class="metric-val">{{ kpis.cupoMinimoCompletado }}</strong>
          <span class="metric-sub">Viabilidad financiera alcanzada</span>
        </div>
      </div>

      <!-- 3. Cupo Mínimo Pendiente -->
      <div
        class="metric-card metric-clickable"
        :class="{ 'metric-active': filtroKpiEspecial === 'cupo_pendiente' }"
        @click="toggleFiltroKpi('cupo_pendiente')"
        title="Filtrar ofertas con cupo mínimo pendiente"
      >
        <div class="metric-icon-box icon-amber">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" x2="12" y1="8" y2="12" />
            <line x1="12" x2="12.01" y1="16" y2="16" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Cupo Mínimo Pendiente</span>
          <strong class="metric-val">{{ kpis.cupoMinimoPendiente }}</strong>
          <span class="metric-sub">En captación de inscritos</span>
        </div>
      </div>

      <!-- 4. Por Vencer Inscripciones (<= 5 días) -->
      <div
        class="metric-card metric-clickable"
        :class="{ 'metric-active': filtroKpiEspecial === 'por_vencer' }"
        @click="toggleFiltroKpi('por_vencer')"
        title="Filtrar ofertas por vencer en 5 días o menos"
      >
        <div class="metric-icon-box icon-rose">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
            <line x1="16" x2="16" y1="2" y2="6" />
            <line x1="8" x2="8" y1="2" y2="6" />
            <line x1="3" x2="21" y1="10" y2="10" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Por Vencer Inscripciones</span>
          <strong class="metric-val">{{ kpis.inscripcionPorVencer }}</strong>
          <span class="metric-sub">Cierre en 5 días o menos</span>
        </div>
      </div>
    </div>

    <!-- BARRA DE BÚSQUEDA Y FILTROS -->
    <div class="filters-panel">
      <div class="search-box">
        <svg class="icon-svg search-icon" viewBox="0 0 24 24">
          <circle cx="11" cy="11" r="8" />
          <line x1="21" x2="16.65" y1="21" y2="16.65" />
        </svg>
        <input
          v-model="busqueda"
          type="text"
          placeholder="Buscar curso, diplomado o docente asignado..."
          class="search-input"
        />
        <button
          v-if="busqueda"
          type="button"
          class="clear-search-btn"
          @click="busqueda = ''"
          title="Limpiar búsqueda"
        >
          <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
            <line x1="18" x2="6" y1="6" y2="18" />
            <line x1="6" x2="18" y1="6" y2="18" />
          </svg>
        </button>
      </div>

      <div class="filter-controls">
        <!-- Filtro Periodo Académico -->
        <select v-model="filtroPeriodo" class="filter-select">
          <option value="Todos">Todos los Periodos</option>
          <option v-for="per in periodosAcademicos" :key="per.periodo_academico_id" :value="per.periodo_academico_id">
            {{ per.codigo || `${per.anio}-${per.periodo}` }}
          </option>
        </select>

        <!-- Filtro Categoría -->
        <select v-model="filtroCategoria" class="filter-select">
          <option value="Todas">Todas las Categorías</option>
          <option v-for="cat in categorias" :key="cat.categoria_id" :value="cat.categoria_id">
            {{ cat.nombre }}
          </option>
        </select>

        <!-- Filtro Tipo de Inscripción (Área) -->
        <select v-model="filtroTipoInscripcion" class="filter-select">
          <option value="Todas">Todas las Áreas</option>
          <option v-for="tipo in tiposInscripcion" :key="tipo.tipo_inscripcion_id" :value="tipo.tipo_inscripcion_id">
            {{ tipo.nombre }}
          </option>
        </select>

        <!-- Filtro Modalidad -->
        <select v-model="filtroModalidad" class="filter-select">
          <option value="Todas">Cualquier Modalidad</option>
          <option value="Presencial">Presencial</option>
          <option value="Virtual">Virtual (PAT)</option>
        </select>

        <!-- Filtro Estado -->
        <select v-model="filtroEstado" class="filter-select">
          <option value="Todas">Cualquier Estado</option>
          <option v-for="est in estadosOferta" :key="est.estado_oferta_id" :value="est.estado_oferta_id">
            {{ est.nombre }}
          </option>
        </select>
      </div>
    </div>

    <!-- TABLA DE OFERTAS ACADÉMICAS -->
    <div class="table-card">
      <div v-if="cargando" class="loading-state">
        <div class="spinner"></div>
        <p>Cargando ofertas académicas de la Seccional Palmira...</p>
      </div>

      <div v-else-if="errorCarga" class="error-state">
        <svg class="icon-svg icon-lg text-danger" viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="10" />
          <line x1="12" x2="12" y1="8" y2="12" />
          <line x1="12" x2="12.01" y1="16" y2="16" />
        </svg>
        <p>{{ errorCarga }}</p>
        <button type="button" class="btn-secondary btn-sm" @click="cargarOfertas">
          Reintentar
        </button>
      </div>

      <template v-else>
        <div ref="topScrollRef" class="top-scrollbar" @scroll="syncScroll('top')">
          <div :style="{ width: tableScrollWidth + 'px', height: '1px' }"></div>
        </div>
        <div ref="tableScrollRef" class="table-responsive" @scroll="syncScroll('bottom')">
          <table class="data-table">
          <thead>
            <tr>
              <th>Programa de Educación Continua</th>
              <th>Tipo Inscripción</th>
              <th>Modalidad</th>
              <th class="th-periodo">Periodo</th>
              <th>Precio Base</th>
              <th>Recaudación Mín.</th>
              <!-- DINERO RECAUDADO: SUMA DE MONTOS VALIDADOS -->
              <th class="text-center">Dinero Recaudado</th>
              <!-- INSCRITOS CONFIRMADOS: CON GRÁFICA PROGRESIVA (REQUERIMIENTO) -->
              <th>Inscritos Confirmados</th>
              <th>Estado</th>
              <th class="text-right">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="ofertasFiltradas.length === 0">
              <td colspan="10" class="empty-row">
                <p>No se encontraron Programas de Educación Continua que coincidan con los filtros aplicados.</p>
              </td>
            </tr>

            <tr
              v-for="oferta in ofertasPaginadas"
              :key="oferta.oferta_academica_id"
              class="clickable-row"
              @click="verDetalleCurso(oferta)"
              title="Haz clic sobre el curso para ver sus estadísticas y 4 gráficos circulares"
            >
              <!-- Programa Académico -->
              <td>
                <div class="course-cell">
                  <div class="course-avatar" :class="{ 'has-img': oferta.imagen_url }">
                    <img
                      v-if="oferta.imagen_url"
                      :src="oferta.imagen_url"
                      alt="Portada"
                      class="course-avatar-img"
                      @error="$event.target.style.display='none'"
                    />
                    <svg v-else class="icon-svg" viewBox="0 0 24 24">
                      <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
                    </svg>
                  </div>
                  <div class="course-meta">
                    <span class="course-name">{{ oferta.nombre }}</span>
                    <span class="course-sub">
                      {{ oferta.categoria?.nombre || 'Curso' }}
                      <template v-if="oferta.docentes && oferta.docentes[0]">
                        • Prof. {{ oferta.docentes[0].nombres_apellidos }}
                      </template>
                    </span>
                  </div>
                </div>
              </td>

              <!-- Tipo de Inscripción (Área) -->
              <td>
                <span class="chip-badge chip-area">
                  {{ oferta.tipo_inscripcion?.nombre || oferta.area || 'General' }}
                </span>
              </td>

              <!-- Modalidad -->
              <td>
                <span
                  class="chip-badge"
                  :class="oferta.modalidad === 'Presencial' ? 'chip-presencial' : 'chip-virtual'"
                >
                  {{ oferta.modalidad === 'Virtual' ? 'Virtual (PAT)' : oferta.modalidad }}
                </span>
              </td>

              <!-- Periodo Académico (con ancho asegurado para lectura nítida) -->
              <td class="td-periodo">
                <span class="periodo-badge">
                  {{ oferta.periodo_academico?.codigo || oferta.periodo_academico || '2026-1' }}
                </span>
              </td>

              <!-- Precio Base y Modalidad de Pago -->
              <td>
                <div class="precio-col">
                  <strong class="precio-texto">{{ formatMoney(oferta.precio_base) }}</strong>
                  <span v-if="oferta.permite_cuotas" class="badge-cuotas-chip">
                    Hasta {{ oferta.max_cuotas || 2 }} cuotas
                  </span>
                  <span v-else class="badge-contado-chip">
                    Pago Único
                  </span>
                </div>
              </td>

              <!-- Recaudación Mínima -->
              <td>
                <strong class="recaudacion-texto">{{ formatMoney(oferta.recaudacion_minima) }}</strong>
              </td>

              <!-- DINERO RECAUDADO: SUMA DE MONTOS VALIDADOS AL ACEPTAR INSCRIPCIÓN -->
              <td class="text-center">
                <strong class="recaudacion-texto">{{ formatMoney(oferta.dinero_recaudado || 0) }}</strong>
              </td>

              <!-- INSCRITOS CONFIRMADOS: CON GRÁFICA PROGRESIVA (REQUERIMIENTO EXPLÍCITO) -->
              <td>
                <div class="progress-col">
                  <div class="progress-labels">
                    <strong class="confirmados-num">{{ oferta.inscritos_confirmados || 0 }}</strong>
                    <span class="cupo-max-label">/ {{ oferta.cupo_maximo }} cupos</span>
                    <span class="pct-label">
                      ({{ Math.round(((oferta.inscritos_confirmados || 0) / oferta.cupo_maximo) * 100) }}%)
                    </span>
                  </div>
                  <div class="progress-track" :title="`Confirmados: ${oferta.inscritos_confirmados || 0} de ${oferta.cupo_maximo}`">
                    <div
                      class="progress-bar-fill"
                      :class="{ 'bar-complete': (oferta.inscritos_confirmados || 0) >= oferta.minimo_inscritos }"
                      :style="{ width: Math.min(100, Math.round(((oferta.inscritos_confirmados || 0) / oferta.cupo_maximo) * 100)) + '%' }"
                    ></div>
                  </div>
                </div>
              </td>

              <!-- Estado -->
              <td>
                <span
                  class="chip-badge"
                  :class="{
                    'chip-estado-abierto': oferta.estado_oferta_id === 1 || oferta.estado === 'Inscripción Abierta',
                    'chip-estado-finalizado': oferta.estado_oferta_id === 2 || oferta.estado === 'Inscripción Finalizada',
                    'chip-estado-cancelado': oferta.estado_oferta_id === 3 || oferta.estado === 'Cancelada'
                  }"
                >
                  {{ oferta.estado_oferta?.nombre || oferta.estado || 'Activo' }}
                </span>
              </td>

              <!-- Acciones (con click.stop para no activar el detalle del curso al hacer clic en editar) -->
              <td class="text-right" @click.stop>
                <div class="table-actions">
                  <button
                    type="button"
                    class="action-btn action-btn-excel"
                    title="Exportar reporte integral en Excel (.xlsx)"
                    :disabled="exportandoId === oferta.oferta_academica_id"
                    @click.stop="exportarExcelOferta(oferta)"
                  >
                    <span v-if="exportandoId === oferta.oferta_academica_id" class="spinner-micro"></span>
                    <svg v-else class="icon-svg icon-sm text-excel" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                      <polyline points="14 2 14 8 20 8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                      <line x1="8" y1="13" x2="16" y2="13" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                      <line x1="8" y1="17" x2="16" y2="17" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                  </button>

                  <button
                    type="button"
                    class="action-btn"
                    title="Editar programa académico"
                    @click.stop="abrirModalEditar(oferta)"
                  >
                    <svg class="icon-svg icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      </template>

      <!-- Paginación Institucional de Ofertas Académicas -->
      <PaginacionInstitucional
        v-model:paginaActual="paginaActual"
        v-model:porPagina="porPagina"
        :totalElementos="ofertasFiltradas.length"
        etiqueta="Programas de Educación Continua"
        :opcionesPorPagina="[5, 8, 15, 30]"
      />
    </div>

    <!-- MODAL: CREAR / EDITAR OFERTA ACADÉMICA -->
    <!-- Cierre por doble clic en el overlay sin blur en el layout -->
    <div
      v-if="modalAbierto"
      class="modal-overlay"
      @dblclick.self="onOverlayDblClick"
    >
      <div class="modal-dialog" role="dialog" aria-modal="true">
        <!-- Header del Modal -->
        <div class="modal-header">
          <div class="header-icon-box">
            <svg class="icon-svg icon-lg" viewBox="0 0 24 24">
              <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
              <path d="M6 12v5c3 3 9 3 12 0v-5" />
            </svg>
          </div>
          <div class="header-text-block">
            <h3 class="modal-title">
              {{ modalModo === 'crear' ? 'Registrar Nueva Oferta de Educación Continua' : 'Editar Oferta de Educación Continua' }}
            </h3>
            <p class="modal-subtitle">
              Parámetros curriculares, asignación docente y viabilidad financiera para la Seccional Palmira.
            </p>
          </div>
          <button
            type="button"
            class="modal-close-btn"
            title="Cerrar modal"
            @click="cerrarModal"
          >
            <svg class="icon-svg" viewBox="0 0 24 24">
              <line x1="18" x2="6" y1="6" y2="18" />
              <line x1="6" x2="18" y1="6" y2="18" />
            </svg>
          </button>
        </div>

        <!-- Banner de Error dentro del Modal -->
        <div v-if="errorModal" class="modal-error-banner" role="alert">
          <svg class="icon-svg icon-sm text-danger" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" x2="12" y1="8" y2="12" />
            <line x1="12" x2="12.01" y1="16" y2="16" />
          </svg>
          <span>{{ errorModal }}</span>
        </div>

        <!-- Formulario en Dos Columnas -->
        <form class="modal-body-form" novalidate @submit.prevent="guardarOferta">
          <!-- BANNER INSTITUCIONAL UNIVALLE: VALIDACIÓN DE REQUISITOS OBLIGATORIOS -->
          <transition name="univalle-fade">
            <div v-if="erroresValidacion.length > 0" class="univalle-alert-banner" role="alert">
              <div class="univalle-alert-header">
                <div class="univalle-alert-brand">
                  <div class="univalle-shield-icon-box">
                    <svg viewBox="0 0 24 24" class="univalle-shield-svg">
                      <path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3z" fill="#C20E1A" />
                      <path d="M12 7v5M12 15h.01" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" />
                    </svg>
                  </div>
                  <div class="univalle-alert-titles">
                    <span class="univalle-entity-tag">UNIVERSIDAD DEL VALLE • SECCIONAL PALMIRA</span>
                    <h4 class="univalle-alert-title">Requisitos Obligatorios Pendientes por Completar</h4>
                  </div>
                </div>
                <button
                  type="button"
                  class="univalle-alert-dismiss"
                  title="Cerrar advertencia"
                  @click="erroresValidacion = []"
                >
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                  </svg>
                </button>
              </div>
              <div class="univalle-alert-content">
                <p class="univalle-alert-intro">
                  Estimado coordinador(a), para registrar la oferta curricular institucional debe corregir las siguientes inconsistencias:
                </p>
                <ul class="univalle-alert-list">
                  <li v-for="(msg, i) in erroresValidacion" :key="i" class="univalle-alert-item">
                    <svg class="univalle-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                      <circle cx="12" cy="12" r="10" />
                      <line x1="12" y1="8" x2="12" y2="12" />
                      <line x1="12" y1="16" x2="12.01" y2="16" />
                    </svg>
                    <span>{{ msg }}</span>
                  </li>
                </ul>
              </div>
            </div>
          </transition>

          <div class="modal-columns-grid">
            <!-- COLUMNA 1: INFORMACIÓN CURRICULAR Y DOCENTE -->
            <div class="form-column">
              <div class="column-header-tag">
                <svg class="icon-svg" viewBox="0 0 24 24">
                  <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
                </svg>
                <span>1. Información General y Docente</span>
              </div>

              <!-- Nombre del Programa -->
              <div class="form-field">
                <label class="field-label">
                  Nombre del Programa <span class="required">*</span>
                </label>
                <input
                  v-model="form.nombre"
                  type="text"
                  class="field-input"
                  :class="{ 'field-input-error-univalle': erroresCampos.nombre }"
                  placeholder="Ej: Diplomado en Inteligencia Artificial Aplicada"
                />
              </div>

              <!-- Categoría y Tipo de Inscripción -->
              <div class="form-row-2">
                <div class="form-field">
                  <label class="field-label">Categoría <span class="required">*</span></label>
                  <select
                    v-model="form.categoria_id"
                    class="field-select"
                    :class="{ 'field-input-error-univalle': erroresCampos.categoria_id }"
                  >
                    <option value="" disabled>Selecciona una categoría</option>
                    <option v-for="cat in categorias" :key="cat.categoria_id" :value="cat.categoria_id">
                      {{ cat.nombre }}
                    </option>
                  </select>
                </div>

                <div class="form-field">
                  <label class="field-label">Tipo Inscripción (Área) <span class="required">*</span></label>
                  <select
                    v-model="form.tipo_inscripcion_id"
                    class="field-select"
                    :class="{ 'field-input-error-univalle': erroresCampos.tipo_inscripcion_id }"
                  >
                    <option value="" disabled>Selecciona un tipo de inscripción</option>
                    <option v-for="tipo in tiposInscripcion" :key="tipo.tipo_inscripcion_id" :value="tipo.tipo_inscripcion_id">
                      {{ tipo.nombre }}
                    </option>
                  </select>
                </div>
              </div>

              <!-- Modalidad y Periodo Académico -->
              <div class="form-row-2">
                <div class="form-field">
                  <label class="field-label">Modalidad <span class="required">*</span></label>
                  <select v-model="form.modalidad" class="field-select">
                    <option value="" disabled>Selecciona una modalidad</option>
                    <option value="Virtual">Virtual (PAT)</option>
                    <option value="Presencial">Presencial</option>
                  </select>
                </div>

                <div class="form-field">
                  <label class="field-label">Periodo Académico <span class="required">*</span></label>
                  <select
                    v-model="form.periodo_academico_id"
                    class="field-select"
                    :class="{ 'field-input-error-univalle': erroresCampos.periodo_academico_id }"
                  >
                    <option value="" disabled>Selecciona un periodo académico</option>
                    <option v-for="per in periodosAcademicos" :key="per.periodo_academico_id" :value="per.periodo_academico_id">
                      {{ per.codigo || `${per.anio}-${per.periodo}` }}
                    </option>
                  </select>
                </div>
              </div>

              <!-- Intensidad Horaria y Cupo Máximo -->
              <div class="form-row-2">
                <div class="form-field">
                  <label class="field-label">Intensidad Horaria Total (Horas) <span class="required">*</span></label>
                  <input
                    :value="form.intensidad_horaria"
                    type="text"
                    class="field-input text-right"
                    :class="{ 'field-input-error-univalle': erroresCampos.intensidad_horaria || erroresCampos.distribucion_horas || (esCategoriaDiplomado && Number(form.intensidad_horaria) > 0 && Number(form.intensidad_horaria) < 100) }"
                    maxlength="4"
                    @keypress="permitirSoloDigitos"
                    @input="onInputSoloNumeros($event, 'intensidad_horaria')"
                    @blur="esCategoriaDiplomado && Number(form.intensidad_horaria) < 100 && (form.intensidad_horaria = 100)"
                  />
                  <small v-if="esCategoriaDiplomado" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a; border-radius: 9999px; padding: 4px 12px; font-weight: 700; font-size: 0.78rem; margin-top: 6px; display: inline-block;">
                    Un diplomado debe tener mínimo 100 horas.
                  </small>
                </div>

                <div class="form-field">
                  <label class="field-label">Cupo Máximo de Cupos <span class="required">*</span></label>
                  <input
                    :value="form.cupo_maximo"
                    type="text"
                    class="field-input text-right"
                    :class="{ 'field-input-error-univalle': erroresCampos.cupo_maximo }"
                    maxlength="4"
                    @keypress="permitirSoloDigitos"
                    @paste="onPasteSoloDigitos"
                    @input="onInputSoloNumeros($event, 'cupo_maximo')"
                  />
                </div>
              </div>

              <!-- EQUIPO DOCENTE Y DISTRIBUCIÓN DE HORAS MODULARES (SEGÚN WIREFRAME) -->
              <div class="wireframe-modular-section" :class="{ 'wireframe-section-error': erroresCampos.distribucion_horas }">
                <div class="wireframe-section-header">
                  <span class="wireframe-title">Equipo Docente y Distribución de Horas</span>
                  <div class="hours-meter-badge" :class="{
                    'meter-complete': totalHorasAsignadas === Number(form.intensidad_horaria),
                    'meter-pending': totalHorasAsignadas < Number(form.intensidad_horaria),
                    'meter-exceeded': horasExcedidas
                  }">
                    <span>{{ totalHorasAsignadas }} / {{ form.intensidad_horaria }} h</span>
                    <small v-if="totalHorasAsignadas === Number(form.intensidad_horaria)">✓ Completo</small>
                    <small v-else-if="horasExcedidas">⚠ Excede {{ totalHorasAsignadas - Number(form.intensidad_horaria) }}h</small>
                    <small v-else>Faltan {{ horasRestantes }}h</small>
                  </div>
                </div>

                <!-- Column Headers according to sketch: select de docente | area | horas -->
                <div class="wireframe-grid-headers">
                  <span class="wireframe-header-label col-docente">Seleccionar docente</span>
                  <span class="wireframe-header-label col-area">Módulo</span>
                  <span class="wireframe-header-label col-horas">horas</span>
                  <span class="wireframe-header-label col-action"></span>
                </div>

                <!-- Rows of teachers -->
                <div class="wireframe-rows-list">
                  <div v-for="(item, idx) in docentesAsignados" :key="idx" class="wireframe-item-row">
                    <!-- select de docente -->
                    <div class="col-docente">
                      <select
                        v-model="item.docente_id"
                        class="field-select wireframe-input"
                        :class="{ 'field-input-error-univalle': erroresCampos['docente_' + idx] }"
                        @change="onDocenteSelectChange(item)"
                      >
                        <option value="" disabled>Selecciona un docente...</option>
                        <option
                          v-for="doc in docentes"
                          :key="doc.docente_id"
                          :value="doc.docente_id"
                          :disabled="esDocenteYaAsignado(doc.docente_id, idx)"
                        >
                          {{ doc.nombres_apellidos }} ({{ formatMoney(doc.valor_hora_base) }}/h){{ esDocenteYaAsignado(doc.docente_id, idx) ? ' — Ya asignado' : '' }}
                        </option>
                      </select>
                    </div>

                    <!-- area -->
                    <div class="col-area">
                      <input
                        v-model="item.area_materia"
                        type="text"
                        class="field-input wireframe-input"
                        :class="{ 'field-input-error-univalle': erroresCampos['docente_area_' + idx] }"
                        placeholder="Área o materia..."
                      />
                    </div>

                    <!-- horas (solo dígitos numéricos) -->
                    <div class="col-horas">
                      <input
                        :value="item.horas_asignadas"
                        type="text"
                        class="field-input wireframe-input text-center"
                        :class="{ 'field-input-error-univalle': erroresCampos['docente_horas_' + idx] || erroresCampos.distribucion_horas }"
                        placeholder="Horas"
                        maxlength="4"
                        @keypress="permitirSoloDigitos"
                        @paste="onPasteSoloDigitos"
                        @input="onInputDocenteHoras($event, item, idx)"
                      />
                    </div>

                    <!-- eliminar fila -->
                    <div class="col-action">
                      <button
                        type="button"
                        class="btn-wireframe-remove"
                        :disabled="docentesAsignados.length <= 1"
                        title="Eliminar este docente"
                        @click="eliminarDocenteAsignado(idx)"
                      >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <line x1="18" y1="6" x2="6" y2="18" />
                          <line x1="6" y1="6" x2="18" y2="18" />
                        </svg>
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Botón [+] ubicado exactamente debajo a la izquierda como en el boceto -->
                <div class="wireframe-actions-bar">
                  <button
                    type="button"
                    class="btn-wireframe-plus"
                    title="Añadir otro docente"
                    @click="agregarDocenteAsignado"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                      <line x1="12" y1="5" x2="12" y2="19" />
                      <line x1="5" y1="12" x2="19" y2="12" />
                    </svg>
                  </button>
                  <span class="wireframe-subtotal-text">
                    Total Honorarios Docentes: <strong>{{ formatMoney(costoTotalDocentes) }}</strong>
                  </span>
                </div>
              </div>

              <!-- OTROS GASTOS OPERATIVOS DEL PROGRAMA (MISMO ESQUEMA WIREFRAME) -->
              <div class="wireframe-modular-section wireframe-gastos-box">
                <div class="wireframe-section-header">
                  <span class="wireframe-title">Otros Gastos Operativos (Opcional)</span>
                  <span class="subtotal-gastos-badge">
                    Total Gastos: {{ formatMoney(costoTotalGastos) }}
                  </span>
                </div>

                <!-- Column Headers: concepto | valor -->
                <div class="wireframe-grid-headers gastos-grid-headers">
                  <span class="wireframe-header-label col-concepto">concepto del gasto</span>
                  <span class="wireframe-header-label col-valor">valor ($ COP)</span>
                  <span class="wireframe-header-label col-action"></span>
                </div>

                <!-- Gasto fijo obligatorio: 5% Imprevistos -->
                <div class="wireframe-item-row gastos-item-row" style="margin-bottom: 8px; opacity: 0.92;">
                  <div class="col-concepto" style="display: flex; gap: 6px; align-items: center;">
                    <input
                      value="Imprevistos"
                      type="text"
                      class="field-input wireframe-input"
                      style="flex: 1;"
                      readonly
                      title="Gasto automático según porcentaje sobre (Cupo Máximo × Precio Base)"
                    />
                    <div style="display: flex; align-items: center; gap: 3px; width: 78px;">
                      <input
                        v-model.number="porcentajeImprevistos"
                        type="number"
                        min="0"
                        max="100"
                        step="0.5"
                        class="field-input wireframe-input text-right"
                        style="width: 58px; padding: 0 6px;"
                        title="Porcentaje de imprevistos (%)"
                      />
                      <span style="font-size: 0.85rem; font-weight: 700; color: #475569;">%</span>
                    </div>
                  </div>
                  <div class="col-valor">
                    <input
                      :value="formatMoney(gastoImprevistos)"
                      type="text"
                      class="field-input wireframe-input text-right"
                      readonly
                    />
                  </div>
                  <div class="col-action"></div>
                </div>

                <div v-if="gastosOperativos.length === 0" class="empty-gastos-note">
                  No hay gastos adicionales registrados. Pulsa el botón <strong>[+]</strong> para añadir uno.
                </div>

                <!-- Rows of expenses -->
                <div v-else class="wireframe-rows-list">
                  <div v-for="(gasto, gIdx) in gastosOperativos" :key="gIdx" class="wireframe-item-row gastos-item-row">
                    <div class="col-concepto">
                      <input
                        v-model="gasto.concepto"
                        type="text"
                        class="field-input wireframe-input"
                        placeholder="Ej. Licencias Cloud, Refrigerios, Publicidad..."
                      />
                    </div>
                    <div class="col-valor">
                      <input
                        :value="gasto.valor_formatted"
                        type="text"
                        class="field-input wireframe-input text-right"
                        :class="{ 'field-input-error-univalle': erroresCampos['gasto_valor_' + gIdx] }"
                        placeholder="$ 0"
                        @keypress="permitirSoloDigitos"
                        @paste="onPasteSoloDigitos"
                        @input="onInputGastoValor($event, gasto, gIdx)"
                      />
                    </div>
                    <div class="col-action">
                      <button
                        type="button"
                        class="btn-wireframe-remove"
                        title="Eliminar este gasto"
                        @click="eliminarGastoOperativo(gIdx)"
                      >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <line x1="18" y1="6" x2="6" y2="18" />
                          <line x1="6" y1="6" x2="18" y2="18" />
                        </svg>
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Botón [+] para gastos -->
                <div class="wireframe-actions-bar">
                  <button
                    type="button"
                    class="btn-wireframe-plus btn-plus-gasto"
                    title="Añadir otro gasto operativo"
                    @click="agregarGastoOperativo"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                      <line x1="12" y1="5" x2="12" y2="19" />
                      <line x1="5" y1="12" x2="19" y2="12" />
                    </svg>
                  </button>
                </div>
              </div>

              <!-- Imagen de Portada del Programa (Carga máx. 5 MB con almacenamiento y vista previa) -->
              <div class="form-field">
                <label class="field-label">
                  Imagen de Portada del Programa <span class="optional-label">(Máx. 5 MB)</span>
                </label>

                <!-- Input oculto de tipo file -->
                <input
                  ref="imageInputRef"
                  type="file"
                  accept="image/png,image/jpeg,image/webp,image/jpg"
                  class="sr-only"
                  @change="onImageSelected"
                />

                <!-- Card de Previsualización si existe imagen -->
                <div v-if="imagenPreviewUrl || form.imagen_url" class="image-preview-banner-card">
                  <div class="image-preview-media">
                    <img
                      :src="imagenPreviewUrl || form.imagen_url"
                      alt="Vista previa de portada"
                      class="banner-preview-img"
                      @error="imagenPreviewUrl = ''"
                    />
                    <div class="image-preview-overlay">
                      <span class="preview-badge-pill">
                        <svg class="icon-svg icon-xs" viewBox="0 0 24 24">
                          <polyline points="20 6 9 17 4 12" />
                        </svg>
                        Portada del Programa
                      </span>
                    </div>
                  </div>
                  <div class="image-preview-actions">
                    <button
                      type="button"
                      class="btn-img-action btn-change-img"
                      @click="triggerImageInput"
                    >
                      <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="17 8 12 3 7 8" />
                        <line x1="12" y1="3" x2="12" y2="15" />
                      </svg>
                      <span>Cambiar Portada</span>
                    </button>
                    <button
                      type="button"
                      class="btn-img-action btn-remove-img"
                      @click="removerImagen"
                    >
                      <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                      </svg>
                      <span>Quitar</span>
                    </button>
                  </div>
                </div>

                <!-- Dropzone interactivo si no hay imagen seleccionada -->
                <div
                  v-else
                  class="image-upload-dropzone"
                  @click="triggerImageInput"
                >
                  <div class="dropzone-icon-box">
                    <svg class="icon-svg icon-lg" viewBox="0 0 24 24">
                      <rect width="18" height="18" x="3" y="3" rx="2" ry="2" />
                      <circle cx="9" cy="9" r="2" />
                      <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />
                    </svg>
                  </div>
                  <div class="dropzone-text-group">
                    <strong class="dropzone-title">Haz clic para cargar la portada del curso</strong>
                    <span class="dropzone-desc">Formatos: JPG, PNG, WEBP (límite máximo 5 MB)</span>
                  </div>
                </div>
              </div>

              <!-- Descripción y Objetivos -->
              <div class="form-field">
                <label class="field-label">Descripción & Alcance del Programa</label>
                <textarea
                  v-model="form.descripcion"
                  class="field-textarea"
                  rows="3"
                  placeholder="Describe brevemente el alcance del curso, público objetivo y competencias a certificar..."
                ></textarea>
              </div>
            </div>

            <!-- COLUMNA 2: VIABILIDAD FINANCIERA Y CRONOGRAMA -->
            <div class="form-column">
              <div class="column-header-tag">
                <svg class="icon-svg" viewBox="0 0 24 24">
                  <line x1="12" x2="12" y1="2" y2="22" />
                  <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                </svg>
                <span>2. Viabilidad Financiera & Cronograma</span>
              </div>

              <!-- Precio Base y Recaudación Mínima (Formateados como Moneda y con bloqueo de letras) -->
              <div class="form-row-2">
                <div class="form-field">
                  <label class="field-label">Precio Base (COP) <span class="required">*</span></label>
                  <input
                    :value="form.precio_base_formatted"
                    type="text"
                    class="field-input text-right"
                    :class="{ 'field-input-error-univalle': erroresCampos.precio_base }"
                    placeholder="$ 350.000"
                    @keypress="permitirSoloDigitos"
                    @paste="onPasteSoloDigitos"
                    @input="onInputPrecioBase"
                  />
                </div>

                <div class="form-field">
                  <label class="field-label">Recaudación Mínima (COP) <span class="required">*</span></label>
                  <input
                    :value="form.recaudacion_minima_formatted"
                    type="text"
                    class="field-input text-right"
                    :class="{ 'field-input-error-univalle': erroresCampos.recaudacion_minima }"
                    placeholder="$ 5.250.000"
                    @keypress="permitirSoloDigitos"
                    @paste="onPasteSoloDigitos"
                    @input="onInputRecaudacionMinima"
                  />
                </div>
              </div>

              <!-- Configuración de Financiación / Pago a Cuotas -->
              <div class="cuotas-config-card">
                <div class="cuotas-header-row">
                  <div class="cuotas-title-group">
                    <svg class="cuotas-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <rect x="2" y="5" width="20" height="14" rx="2" />
                      <line x1="2" y1="10" x2="22" y2="10" />
                    </svg>
                    <div>
                      <span class="cuotas-label">Modalidad de Financiación (Cuotas)</span>
                      <p class="cuotas-desc">Permite que el aspirante difiera el costo de la matrícula en pagos mensuales.</p>
                    </div>
                  </div>
                  <label class="switch-toggle">
                    <input
                      type="checkbox"
                      v-model="form.permite_cuotas"
                    />
                    <span class="switch-slider"></span>
                  </label>
                </div>

                <div v-if="form.permite_cuotas" class="cuotas-selector-row">
                  <div class="form-field cuotas-field">
                    <label class="field-label">Número Máximo de Cuotas Permitidas</label>
                    <select v-model.number="form.max_cuotas" class="field-select">
                      <option :value="2">2 Cuotas</option>
                      <option :value="3">3 Cuotas</option>
                      <option :value="4">4 Cuotas</option>
                      <option :value="5">5 Cuotas</option>
                      <option :value="6">6 Cuotas</option>
                    </select>
                  </div>
                  <div class="cuotas-calculo-box">
                    <span class="cuotas-calc-title">Estimación por cuota para el aspirante:</span>
                    <strong class="cuotas-calc-valor">
                      {{ formatMoney(Math.round((form.precio_base_raw || 0) / (form.max_cuotas || 2))) }}
                    </strong>
                    <span class="cuotas-calc-sub">x {{ form.max_cuotas || 2 }} pagos (antes de descuentos)</span>
                  </div>
                </div>
              </div>

              <!-- CAJA DE VIABILIDAD Y VALIDACIÓN DE CUPO MÁXIMO -->
              <div
                class="viabilidad-card"
                :class="{ 'inviable': !viabilidad.esViable }"
              >
                <div class="viabilidad-card-header">
                  <span class="viabilidad-card-title">Análisis de Viabilidad & Punto de Equilibrio</span>
                  <span
                    class="viabilidad-status-badge"
                    :class="viabilidad.esViable ? 'badge-viable' : 'badge-inviable'"
                  >
                    <svg v-if="viabilidad.esViable" class="icon-svg icon-sm" viewBox="0 0 24 24">
                      <polyline points="20 6 9 17 4 12" />
                    </svg>
                    <svg v-else class="icon-svg icon-sm" viewBox="0 0 24 24">
                      <circle cx="12" cy="12" r="10" />
                      <line x1="15" x2="9" y1="9" y2="15" />
                      <line x1="9" x2="15" y1="9" y2="15" />
                    </svg>
                    <span>{{ viabilidad.esViable ? 'Viable' : 'Inviable' }}</span>
                  </span>
                </div>

                <!-- Desglose de Costos vs Ingresos Proyectados -->
                <div class="viabilidad-costs-breakdown">
                  <div class="cost-row">
                    <span>Honorarios Docentes ({{ totalHorasAsignadas }} h):</span>
                    <strong>{{ formatMoney(costoTotalDocentes) }}</strong>
                  </div>
                  <div class="cost-row">
                    <span>Otros Gastos Operativos:</span>
                    <strong>{{ formatMoney(costoGastosAdicionales) }}</strong>
                  </div>
                  <div class="cost-row">
                    <span>Imprevistos ({{ porcentajeImprevistos || 0 }}%):</span>
                    <strong>{{ formatMoney(gastoImprevistos) }}</strong>
                  </div>
                  <div class="cost-row cost-total-row">
                    <span>Costo Operativo Total:</span>
                    <strong class="text-primary">{{ formatMoney(costoOperativoTotal) }}</strong>
                  </div>
                  <div class="cost-row">
                    <span>Margen Bruto Proyectado:</span>
                    <strong :class="form.recaudacion_minima_raw >= costoOperativoTotal ? 'text-success' : 'text-danger'">
                      {{ formatMoney(form.recaudacion_minima_raw - costoOperativoTotal) }}
                    </strong>
                  </div>
                </div>

                <div class="viabilidad-stats-grid">
                  <div class="viabilidad-stat-item">
                    <span class="stat-number">{{ viabilidad.minimoInscritos }}</span>
                    <span class="stat-label">Inscritos Mínimos Requeridos</span>
                  </div>
                  <div class="viabilidad-stat-item border-left">
                    <span
                      class="stat-number"
                      :class="{ 'text-danger': viabilidad.superaCupo }"
                    >
                      {{ viabilidad.porcentajeCupo }}%
                    </span>
                    <span class="stat-label">
                      Ocupación requerida ({{ viabilidad.minimoInscritos }} / {{ form.cupo_maximo || 0 }} cupos)
                    </span>
                  </div>
                </div>

                <!-- Alerta Contextual de Inviabilidad -->
                <div v-if="viabilidad.alertaTexto" class="viabilidad-alert">
                  <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" x2="12" y1="8" y2="12" />
                    <line x1="12" x2="12.01" y1="16" y2="16" />
                  </svg>
                  <span>{{ viabilidad.alertaTexto }}</span>
                </div>
              </div>

              <!-- Cronograma de Fechas -->
              <div class="cronograma-title">Fechas Oficiales del Programa</div>

              <div class="form-row-2">
                <div class="form-field">
                  <label class="field-label">Apertura Inscripciones <span class="required">*</span></label>
                  <input
                    v-model="form.fecha_apertura"
                    type="date"
                    class="field-input"
                    :class="{ 'field-input-error-univalle': erroresCampos.fecha_apertura }"
                    :min="modalModo === 'crear' ? hoyStr : undefined"
                    required
                    @change="onFechaAperturaChange"
                  />
                </div>

                <div class="form-field">
                  <label class="field-label">Cierre Inscripciones <span class="required">*</span></label>
                  <input
                    v-model="form.fecha_cierre_inscripciones"
                    type="date"
                    class="field-input"
                    :class="{ 'field-input-error-univalle': erroresCampos.fecha_cierre_inscripciones }"
                    :min="form.fecha_apertura || hoyStr"
                    required
                    @change="onFechaCierreChange"
                  />
                </div>
              </div>

              <div class="form-row-2">
                <div class="form-field">
                  <label class="field-label">Inicio de Clases <span class="required">*</span></label>
                  <input
                    v-model="form.fecha_inicio"
                    type="date"
                    class="field-input"
                    :class="{ 'field-input-error-univalle': erroresCampos.fecha_inicio }"
                    :min="sumarDias(form.fecha_cierre_inscripciones, 1)"
                    required
                    @change="onFechaInicioChange"
                  />
                </div>

                <div class="form-field">
                  <label class="field-label">Finalización de Clases <span class="required">*</span></label>
                  <input
                    v-model="form.fecha_fin"
                    type="date"
                    class="field-input"
                    :class="{ 'field-input-error-univalle': erroresCampos.fecha_fin }"
                    :min="sumarDias(form.fecha_inicio, 1)"
                    required
                  />
                </div>
              </div>

              <!-- Estado Inicial -->
              <div class="form-field">
                <label class="field-label">Estado de la Oferta <span class="required">*</span></label>
                <select v-model="form.estado_oferta_id" class="field-select" required>
                  <option value="" disabled>Selecciona un estado</option>
                  <option v-for="est in estadosOferta" :key="est.estado_oferta_id" :value="est.estado_oferta_id">
                    {{ est.nombre }}
                  </option>
                </select>
              </div>
            </div>
          </div>

          <!-- Footer del Modal -->
          <div class="modal-footer">
            <div class="modal-footer-hint">
              <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" x2="12" y1="16" y2="12" />
                <line x1="12" x2="12.01" y1="8" y2="8" />
              </svg>
              <span>Haz doble clic fuera del modal o presiona Cancelar para cerrar sin perder datos.</span>
            </div>

            <div class="modal-buttons-group">
              <button
                type="button"
                class="btn-secondary"
                :disabled="guardando"
                @click="cerrarModal"
              >
                Cancelar
              </button>

              <button
                type="submit"
                class="btn-primary"
                :disabled="guardando || !viabilidad.esViable"
                :title="!viabilidad.esViable ? 'No se puede guardar una oferta con parámetros financieramente inviables' : 'Guardar oferta académica'"
              >
                <svg v-if="!guardando" class="icon-svg" viewBox="0 0 24 24">
                  <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
                  <polyline points="17 21 17 13 7 13 7 21" />
                  <polyline points="7 3 7 8 15 8" />
                </svg>
                <div v-else class="spinner-mini"></div>
                <span>{{ guardando ? 'Guardando...' : (modalModo === 'crear' ? 'Guardar Oferta de Educación Continua' : 'Actualizar Oferta') }}</span>
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* VARIABLES INSTITUCIONALES UNIVALLE */
.ofertas-section-wrapper {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

/* Toast de notificación */
.toast-notification {
  position: fixed;
  top: 24px;
  right: 28px;
  z-index: 9999;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 20px;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 600;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15);
}

.toast-notification.success {
  background: #DCFCE7;
  color: #166534;
  border: 1px solid #86EFAC;
}

.toast-notification.error {
  background: #FEE2E2;
  color: #991B1B;
  border: 1px solid #FCA5A5;
}

.toast-fade-enter-active,
.toast-fade-leave-active {
  transition: all 0.25s ease;
}

.toast-fade-enter-from,
.toast-fade-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}

/* Header de Sección */
.section-top-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
}

.section-title {
  font-size: 22px;
  font-weight: 800;
  color: #0F172A;
  letter-spacing: -0.4px;
  line-height: 1.2;
}

.section-subtitle {
  font-size: 13.5px;
  color: #64748B;
  margin-top: 4px;
}

.btn-primary {
  background: #C20E1A;
  color: #FFFFFF;
  border: none;
  padding: 11px 20px;
  border-radius: 9px;
  font-size: 13.5px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(194, 14, 26, 0.22);
  transition: all 0.18s ease;
  white-space: nowrap;
}

.btn-primary:hover:not(:disabled) {
  background: #9B0B15;
  transform: translateY(-1px);
  box-shadow: 0 6px 16px rgba(194, 14, 26, 0.32);
}

.btn-primary:disabled {
  background: #94A3B8;
  cursor: not-allowed;
  box-shadow: none;
}

.btn-secondary {
  background: #FFFFFF;
  border: 1px solid #CBD5E1;
  color: #0F172A;
  padding: 10px 18px;
  border-radius: 8px;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-secondary:hover:not(:disabled) {
  background: #F1F5F9;
  border-color: #94A3B8;
}

.btn-secondary.btn-sm {
  padding: 6px 14px;
  font-size: 12.5px;
}

/* GRID DE 4 MÉTRICAS (ESTILO ESTANDARIZADO ASPIRANTES) */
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

.icon-amber {
  background: #FEF3C7;
  color: #D97706;
  border: 1px solid #FDE68A;
}

.icon-rose {
  background: #FFF1F2;
  color: #E11D48;
  border: 1px solid #FECDD3;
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

/* FILTROS Y BÚSQUEDA */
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
  color: #94A3B8;
  pointer-events: none;
}

.search-input {
  width: 100%;
  height: 40px;
  padding: 0 38px 0 40px;
  border: 1px solid #CBD5E1;
  border-radius: 8px;
  font-size: 13.5px;
  color: #0F172A;
  outline: none;
  transition: all 0.18s ease;
}

.search-input:focus {
  border-color: #C20E1A;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.12);
}

.clear-search-btn {
  position: absolute;
  right: 10px;
  background: none;
  border: none;
  color: #94A3B8;
  cursor: pointer;
  padding: 4px;
  display: flex;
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
  border: 1px solid #CBD5E1;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 500;
  color: #0F172A;
  background: #FFFFFF;
  outline: none;
  cursor: pointer;
  transition: all 0.18s ease;
}

.filter-select:hover {
  border-color: #C20E1A;
}

.filter-select:focus {
  border-color: #C20E1A;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.12);
}

/* TABLA DE OFERTAS */
.table-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.top-scrollbar {
  overflow-x: auto;
  overflow-y: hidden;
  border-bottom: 1px solid #f1f5f9;
}

.table-responsive {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.data-table thead {
  background: #F8FAFC;
  border-bottom: 1px solid #E2E8F0;
}

.data-table th {
  padding: 13px 16px;
  font-size: 11.5px;
  font-weight: 700;
  color: #64748B;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  white-space: nowrap;
}

.data-table td {
  padding: 15px 16px;
  font-size: 13px;
  border-bottom: 1px solid #F1F5F9;
  vertical-align: middle;
}

.data-table tr:last-child td {
  border-bottom: none;
}

.data-table tr.clickable-row {
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.data-table tr.clickable-row:hover td {
  background: #EFF6FF;
}

.data-table tr:hover td {
  background: #FAFBFD;
}

.course-cell {
  display: flex;
  align-items: center;
  gap: 12px;
}

.course-avatar {
  width: 42px;
  height: 42px;
  border-radius: 8px;
  background: #FFF1F2;
  color: #C20E1A;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  overflow: hidden;
  border: 1px solid #FECDD3;
}

.course-avatar.has-img {
  background: #F1F5F9;
  border-color: #E2E8F0;
}

.course-avatar-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.course-meta {
  display: flex;
  flex-direction: column;
}

.course-name {
  font-size: 13.5px;
  font-weight: 700;
  color: #0F172A;
  line-height: 1.25;
}

.course-sub {
  font-size: 11.5px;
  color: #64748B;
  margin-top: 2px;
}

/* Espaciado óptimo para la columna del Periodo Académico */
.th-periodo,
.td-periodo {
  min-width: 110px;
  width: 110px;
  white-space: nowrap;
  text-align: center;
}

/* Badges y Chips */
.chip-badge {
  display: inline-flex;
  align-items: center;
  padding: 3px 9px;
  border-radius: 14px;
  font-size: 11px;
  font-weight: 700;
  line-height: 1;
  white-space: nowrap;
}

.chip-area {
  background: #EEF2FF;
  color: #3730A3;
  border: 1px solid #C7D2FE;
}

.chip-presencial {
  background: #FEF3C7;
  color: #92400E;
  border: 1px solid #FDE68A;
}

.chip-virtual {
  background: #E0E7FF;
  color: #1E40AF;
  border: 1px solid #BFDBFE;
}

.chip-estado-abierto {
  background: #DCFCE7;
  color: #166534;
  border: 1px solid #86EFAC;
}

.chip-estado-finalizado {
  background: #F1F5F9;
  color: #475569;
  border: 1px solid #CBD5E1;
}

.chip-estado-cancelado {
  background: #FEE2E2;
  color: #991B1B;
  border: 1px solid #FCA5A5;
}

.periodo-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 76px;
  font-size: 12px;
  font-weight: 700;
  color: #0F172A;
  background: #F8FAFC;
  padding: 4px 10px;
  border-radius: 6px;
  border: 1px solid #CBD5E1;
  letter-spacing: 0.3px;
}

.precio-texto {
  color: #0F172A;
  font-weight: 700;
  font-size: 13px;
}

.recaudacion-texto {
  color: #C20E1A;
  font-weight: 800;
  font-size: 13px;
}

/* BADGE INSCRITOS MÍNIMOS: SOLO NÚMERO (REQUERIMIENTO) */
.badge-minimo-num {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 6px;
  background: #F1F5F9;
  color: #0F172A;
  font-weight: 800;
  font-size: 13.5px;
  border: 1px solid #E2E8F0;
}

/* BARRA PROGRESIVA DE CONFIRMADOS (REQUERIMIENTO) */
.progress-col {
  display: flex;
  flex-direction: column;
  gap: 5px;
  min-width: 140px;
}

.progress-labels {
  display: flex;
  align-items: baseline;
  gap: 4px;
  font-size: 12px;
}

.confirmados-num {
  font-size: 13px;
  font-weight: 800;
  color: #0F172A;
}

.cupo-max-label {
  color: #64748B;
  font-size: 11.5px;
}

.pct-label {
  color: #64748B;
  font-size: 11px;
  margin-left: auto;
}

.progress-track {
  width: 100%;
  height: 6px;
  background: #E2E8F0;
  border-radius: 4px;
  overflow: hidden;
}

.progress-bar-fill {
  height: 100%;
  background: #C20E1A;
  border-radius: 4px;
  transition: width 0.3s ease;
}

.progress-bar-fill.bar-complete {
  background: #16A34A;
}

.table-actions {
  display: flex;
  justify-content: flex-end;
  gap: 6px;
}

.action-btn {
  width: 32px;
  height: 32px;
  border-radius: 6px;
  border: 1px solid #E2E8F0;
  background: #FFFFFF;
  color: #64748B;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.15s ease;
}

.action-btn:hover {
  border-color: #C20E1A;
  color: #C20E1A;
  background: #FFF1F2;
}

.text-center { text-align: center; }
.text-right { text-align: right; }

.empty-row {
  text-align: center;
  padding: 40px !important;
  color: #64748B;
}

.loading-state, .error-state {
  padding: 48px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  color: #64748B;
}

.spinner {
  width: 32px;
  height: 32px;
  border: 3px solid #E2E8F0;
  border-top-color: #C20E1A;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

.spinner-mini {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.4);
  border-top-color: #FFFFFF;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* ============================================================== */
/* MODAL: ESTILOS, DOBLE CLIC SEGURO Y LAYOUT NÍTIDO SIN BLUR     */
/* ============================================================== */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background: rgba(15, 23, 42, 0.48); /* Nítido, sin blur */
  z-index: 10000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
}

.modal-dialog {
  background: #FFFFFF;
  width: 100%;
  max-width: 1040px;
  max-height: 94vh;
  border-radius: 16px;
  display: flex;
  flex-direction: column;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
  border: 1px solid #E2E8F0;
  animation: modalEnter 0.22s ease-out;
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

.modal-header {
  padding: 20px 28px;
  border-bottom: 1px solid #E2E8F0;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.header-icon-box {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  background: #FFF1F2;
  border: 1px solid #FECDD3;
  color: #C20E1A;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.header-text-block {
  flex: 1;
  margin-left: 14px;
}

.modal-title {
  font-size: 18px;
  font-weight: 800;
  color: #0F172A;
  letter-spacing: -0.3px;
}

.modal-subtitle {
  font-size: 13px;
  color: #64748B;
  margin-top: 2px;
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

.modal-error-banner {
  background: #FEF2F2;
  border-bottom: 1px solid #FECACA;
  padding: 10px 28px;
  display: flex;
  align-items: center;
  gap: 8px;
  color: #991B1B;
  font-size: 13px;
  font-weight: 600;
}

/* BANNER INSTITUCIONAL UNIVALLE DE VALIDACIÓN OBLIGATORIA */
.univalle-alert-banner {
  background: #FFFBFB;
  border: 1.5px solid #FECACA;
  border-left: 5px solid #C20E1A;
  border-radius: 10px;
  padding: 14px 18px;
  margin-bottom: 20px;
  box-shadow: 0 4px 14px rgba(194, 14, 26, 0.08);
}

.univalle-fade-enter-active,
.univalle-fade-leave-active {
  transition: all 0.25s ease-out;
}

.univalle-fade-enter-from,
.univalle-fade-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}

.univalle-alert-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 1px solid #FEE2E2;
  padding-bottom: 8px;
  margin-bottom: 8px;
}

.univalle-alert-brand {
  display: flex;
  align-items: center;
  gap: 10px;
}

.univalle-shield-icon-box {
  width: 32px;
  height: 32px;
  border-radius: 7px;
  background: #FFF1F2;
  border: 1px solid #FECDD3;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.univalle-shield-svg {
  width: 20px;
  height: 20px;
}

.univalle-alert-titles {
  display: flex;
  flex-direction: column;
}

.univalle-entity-tag {
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.5px;
  color: #C20E1A;
  text-transform: uppercase;
}

.univalle-alert-title {
  font-size: 13px;
  font-weight: 800;
  color: #881337;
  margin: 0;
}

.univalle-alert-dismiss {
  width: 26px;
  height: 26px;
  border-radius: 6px;
  border: 1px solid #FECACA;
  background: #FFFFFF;
  color: #991B1B;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.15s ease;
}

.univalle-alert-dismiss:hover {
  background: #FEE2E2;
  color: #7F1D1D;
}

.univalle-alert-dismiss svg {
  width: 13px;
  height: 13px;
}

.univalle-alert-intro {
  font-size: 11.5px;
  color: #4B5563;
  font-weight: 600;
  margin: 0 0 8px 0;
}

.univalle-alert-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.univalle-alert-item {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  font-size: 12px;
  font-weight: 600;
  color: #991B1B;
  background: #FEF2F2;
  padding: 6px 10px;
  border-radius: 6px;
  border-left: 3px solid #DC2626;
  line-height: 1.35;
}

.univalle-item-icon {
  width: 14px;
  height: 14px;
  color: #DC2626;
  flex-shrink: 0;
  margin-top: 1px;
}

/* RESALTADO INSTITUCIONAL DE CAMPOS CON ERROR */
.field-input-error-univalle {
  border-color: #C20E1A !important;
  background-color: #FFFBFB !important;
  box-shadow: 0 0 0 2.5px rgba(194, 14, 26, 0.15) !important;
}

.wireframe-section-error {
  border-color: #F87171 !important;
  background: #FFFDFD !important;
}

.modal-body-form {
  padding: 24px 28px;
  overflow-y: auto;
  flex: 1;
  display: flex;
  flex-direction: column;
}

.modal-columns-grid {
  display: grid;
  grid-template-columns: 1.12fr 1fr;
  gap: 28px;
}

.form-column {
  display: flex;
  flex-direction: column;
  gap: 15px;
}

.column-header-tag {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.6px;
  color: #C20E1A;
  padding-bottom: 6px;
  border-bottom: 2px solid #FFF1F2;
}

.form-field {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.form-row-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}

.field-label {
  font-size: 12px;
  font-weight: 700;
  color: #0F172A;
}

.required {
  color: #C20E1A;
}

.optional-label {
  font-weight: 400;
  color: #94A3B8;
}

.field-input,
.field-select,
.field-textarea {
  width: 100%;
  height: 40px;
  padding: 0 13px;
  border: 1.5px solid #CBD5E1;
  border-radius: 8px;
  font-size: 13px;
  color: #0F172A;
  background: #FFFFFF;
  outline: none;
  transition: all 0.18s ease;
}

.field-textarea {
  height: 72px;
  padding: 9px 13px;
  resize: vertical;
}

.field-input:hover,
.field-select:hover,
.field-textarea:hover {
  border-color: #C20E1A;
}

.field-input:focus,
.field-select:focus,
.field-textarea:focus {
  border-color: #C20E1A;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.12);
}

.field-input.text-right {
  text-align: right;
  font-weight: 700;
}

/* Previsualización costo docente y estructura modular */
.modular-section-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 14px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.modular-header-bar {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 10px;
}

.modular-title-wrap {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.modular-label {
  font-size: 13px;
  font-weight: 700;
  color: #0f172a;
}

.modular-hint {
  font-size: 11px;
  color: #64748b;
}

.hours-meter-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 9999px;
  font-size: 11px;
  font-weight: 700;
  white-space: nowrap;
}

.meter-complete {
  background: #dcfce7;
  color: #15803d;
  border: 1px solid #bbf7d0;
}

.meter-pending {
  background: #fef3c7;
  color: #b45309;
  border: 1px solid #fde68a;
}

.meter-exceeded {
  background: #fee2e2;
  color: #b91c1c;
  border: 1px solid #fca5a5;
}

/* WIREFRAME MODULAR DOCENTES & GASTOS */
.wireframe-modular-section {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 12px 14px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.wireframe-gastos-box {
  background: #fafaf9;
  border-color: #e7e5e4;
}

.wireframe-section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.wireframe-title {
  font-size: 12px;
  font-weight: 700;
  color: #0f172a;
}

.wireframe-grid-headers {
  display: grid;
  grid-template-columns: 2.3fr 1.7fr 75px 32px;
  gap: 8px;
  align-items: center;
  padding: 0 2px;
}

.gastos-grid-headers {
  grid-template-columns: 2.8fr 1.2fr 32px;
}

.wireframe-header-label {
  font-size: 11px;
  font-weight: 700;
  color: #475569;
  text-transform: lowercase;
  letter-spacing: 0.02em;
}

.wireframe-rows-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.wireframe-item-row {
  display: grid;
  grid-template-columns: 2.3fr 1.7fr 75px 32px;
  gap: 8px;
  align-items: center;
}

.gastos-item-row {
  grid-template-columns: 2.8fr 1.2fr 32px;
}

.wireframe-input {
  width: 100%;
  padding: 8px 10px;
  font-size: 12px;
  border-radius: 8px;
  border: 1.5px solid #cbd5e1;
  background: #ffffff;
  transition: all 0.2s ease;
}

.wireframe-input:focus {
  border-color: #0f172a;
  outline: none;
  box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.1);
}

.btn-wireframe-remove {
  width: 32px;
  height: 32px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: none;
  background: transparent;
  color: #94a3b8;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-wireframe-remove:hover:not(:disabled) {
  color: #dc2626;
  background: #fee2e2;
}

.btn-wireframe-remove:disabled {
  opacity: 0.25;
  cursor: not-allowed;
}

.btn-wireframe-remove svg {
  width: 16px;
  height: 16px;
}

.wireframe-actions-bar {
  display: flex;
  align-items: center;
  gap: 12px;
  padding-top: 4px;
}

.btn-wireframe-plus {
  width: 38px;
  height: 36px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 2px solid #0f172a;
  border-radius: 8px;
  background: #ffffff;
  color: #0f172a;
  cursor: pointer;
  transition: all 0.15s ease;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
}

.btn-wireframe-plus:hover {
  background: #0f172a;
  color: #ffffff;
  transform: translateY(-1px);
  box-shadow: 0 3px 6px rgba(0, 0, 0, 0.12);
}

.btn-wireframe-plus svg {
  width: 18px;
  height: 18px;
}

.btn-plus-gasto {
  border-color: #475569;
  color: #475569;
}

.btn-plus-gasto:hover {
  background: #475569;
  color: #ffffff;
}

.wireframe-subtotal-text {
  font-size: 11.5px;
  color: #475569;
}

.wireframe-subtotal-text strong {
  color: #c20e1a;
  font-weight: 800;
}

.empty-gastos-note {
  font-size: 11.5px;
  color: #64748b;
  font-style: italic;
  padding: 4px 0;
}

.subtotal-gastos-badge {
  font-size: 11px;
  font-weight: 700;
  color: #0f172a;
  background: #e2e8f0;
  padding: 3px 8px;
  border-radius: 9999px;
  white-space: nowrap;
}

/* DESGLOSE EN CAJA DE VIABILIDAD */
.viabilidad-costs-breakdown {
  display: flex;
  flex-direction: column;
  gap: 5px;
  background: #ffffff;
  border: 1px solid #fecdd3;
  border-radius: 8px;
  padding: 8px 12px;
  font-size: 11.5px;
}

.cost-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  color: #475569;
}

.cost-total-row {
  border-top: 1px solid #f1f5f9;
  padding-top: 4px;
  margin-top: 2px;
  font-weight: 800;
  color: #0f172a;
}

.docente-cost-preview {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #F8FAFC;
  border: 1px solid #E2E8F0;
  border-radius: 6px;
  padding: 7px 12px;
  font-size: 11.5px;
}

.preview-title {
  color: #64748B;
  font-weight: 600;
}

.preview-amount {
  color: #C20E1A;
  font-weight: 800;
}

/* CAJA DE VIABILIDAD */
.viabilidad-card {
  background: #FFF8F8;
  border: 1.5px dashed #FECDD3;
  border-radius: 12px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  transition: all 0.2s ease;
}

.viabilidad-card.inviable {
  background: #FEF2F2;
  border-color: #DC2626;
  border-style: solid;
}

.viabilidad-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.viabilidad-card-title {
  font-size: 11.5px;
  font-weight: 700;
  color: #0F172A;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.viabilidad-status-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 3px 9px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 800;
  text-transform: uppercase;
}

.badge-viable {
  background: #16A34A;
  color: #FFFFFF;
}

.badge-inviable {
  background: #DC2626;
  color: #FFFFFF;
}

.viabilidad-stats-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  background: #FFFFFF;
  border: 1px solid #FECACA;
  border-radius: 9px;
  padding: 12px 14px;
}

.viabilidad-stat-item {
  display: flex;
  flex-direction: column;
}

.viabilidad-stat-item.border-left {
  border-left: 1px solid #FECACA;
  padding-left: 14px;
}

.stat-number {
  font-size: 22px;
  font-weight: 800;
  color: #C20E1A;
  line-height: 1;
}

.stat-label {
  font-size: 11px;
  color: #64748B;
  font-weight: 600;
  margin-top: 4px;
}

.viabilidad-alert {
  background: #FEE2E2;
  border: 1px solid #FCA5A5;
  color: #991B1B;
  padding: 9px 12px;
  border-radius: 7px;
  font-size: 11.5px;
  font-weight: 600;
  display: flex;
  align-items: flex-start;
  gap: 8px;
  line-height: 1.35;
}

.cronograma-title {
  font-size: 11.5px;
  font-weight: 700;
  text-transform: uppercase;
  color: #64748B;
  letter-spacing: 0.4px;
  margin-top: 4px;
}

/* Subida de Imagen Institucional (Dropzone y Preview) */
.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

.image-preview-banner-card {
  border: 1px solid #E2E8F0;
  border-radius: 10px;
  overflow: hidden;
  background: #FFFFFF;
}

.image-preview-media {
  position: relative;
  width: 100%;
  height: 130px;
  background: #0F172A;
  overflow: hidden;
}

.banner-preview-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.2s ease;
}

.image-preview-overlay {
  position: absolute;
  top: 10px;
  left: 10px;
}

.preview-badge-pill {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: rgba(15, 23, 42, 0.75);
  backdrop-filter: blur(4px);
  color: #FFFFFF;
  font-size: 11px;
  font-weight: 700;
  padding: 4px 9px;
  border-radius: 14px;
  border: 1px solid rgba(255, 255, 255, 0.2);
}

.image-preview-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 10px;
  padding: 10px 14px;
  background: #F8FAFC;
  border-top: 1px solid #E2E8F0;
}

.btn-img-action {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  font-weight: 600;
  padding: 6px 12px;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-change-img {
  background: #FFFFFF;
  color: #1E293B;
  border: 1px solid #CBD5E1;
}

.btn-change-img:hover {
  background: #EFF6FF;
  border-color: #93C5FD;
  color: #1E40AF;
}

.btn-remove-img {
  background: #FFF1F2;
  color: #BE123C;
  border: 1px solid #FECDD3;
}

.btn-remove-img:hover {
  background: #FFE4E6;
  border-color: #FDA4AF;
}

.image-upload-dropzone {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px 20px;
  border: 2px dashed #CBD5E1;
  border-radius: 10px;
  background: #F8FAFC;
  cursor: pointer;
  transition: all 0.18s ease;
}

.image-upload-dropzone:hover {
  border-color: #C20E1A;
  background: #FFF5F5;
}

.dropzone-icon-box {
  width: 44px;
  height: 44px;
  border-radius: 8px;
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  color: #64748B;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: color 0.18s ease;
}

.image-upload-dropzone:hover .dropzone-icon-box {
  color: #C20E1A;
  border-color: #FECDD3;
}

.dropzone-text-group {
  display: flex;
  flex-direction: column;
}

.dropzone-title {
  font-size: 13px;
  font-weight: 700;
  color: #1E293B;
}

.dropzone-desc {
  font-size: 11.5px;
  color: #64748B;
  margin-top: 2px;
}

.modal-footer {
  margin-top: 24px;
  padding-top: 18px;
  border-top: 1px solid #E2E8F0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.modal-footer-hint {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 11.5px;
  color: #64748B;
}

.modal-buttons-group {
  display: flex;
  align-items: center;
  gap: 12px;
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

.icon-lg {
  width: 22px;
  height: 22px;
}

.icon-sm {
  width: 15px;
  height: 15px;
}

.text-danger { color: #DC2626 !important; }
.text-muted { color: #94A3B8 !important; }

/* Modalidad de Financiación y Cuotas */
.precio-col {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.badge-cuotas-chip {
  display: inline-block;
  font-size: 11px;
  font-weight: 600;
  color: #0369A1;
  background-color: #E0F2FE;
  padding: 2px 8px;
  border-radius: 9999px;
  width: fit-content;
}

.badge-contado-chip {
  display: inline-block;
  font-size: 11px;
  font-weight: 600;
  color: #475569;
  background-color: #F1F5F9;
  padding: 2px 8px;
  border-radius: 9999px;
  width: fit-content;
}

.cuotas-config-card {
  background-color: #F8FAFC;
  border: 1px solid #E2E8F0;
  border-radius: 10px;
  padding: 16px;
  margin-bottom: 20px;
}

.cuotas-header-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
}

.cuotas-title-group {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.cuotas-icon {
  width: 22px;
  height: 22px;
  color: #B91C1C;
  flex-shrink: 0;
  margin-top: 2px;
}

.cuotas-label {
  font-size: 14px;
  font-weight: 700;
  color: #1E293B;
  display: block;
}

.cuotas-desc {
  font-size: 12px;
  color: #64748B;
  margin: 2px 0 0;
}

.cuotas-selector-row {
  margin-top: 14px;
  padding-top: 14px;
  border-top: 1px dashed #CBD5E1;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  align-items: center;
}

.cuotas-field {
  margin-bottom: 0 !important;
}

.cuotas-calculo-box {
  background-color: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 8px;
  padding: 10px 14px;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.cuotas-calc-title {
  font-size: 11px;
  color: #64748B;
  text-transform: uppercase;
  font-weight: 600;
  letter-spacing: 0.5px;
}

.cuotas-calc-valor {
  font-size: 16px;
  color: #B91C1C;
  font-weight: 800;
}

.cuotas-calc-sub {
  font-size: 11px;
  color: #94A3B8;
}

/* Switch Toggle Institucional */
.switch-toggle {
  position: relative;
  display: inline-block;
  width: 44px;
  height: 24px;
  flex-shrink: 0;
}

.switch-toggle input {
  opacity: 0;
  width: 0;
  height: 0;
}

.switch-slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #CBD5E1;
  transition: .3s;
  border-radius: 24px;
}

.switch-slider:before {
  position: absolute;
  content: "";
  height: 18px;
  width: 18px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  transition: .3s;
  border-radius: 50%;
  box-shadow: 0 1px 3px rgba(0,0,0,0.2);
}

.switch-toggle input:checked + .switch-slider {
  background-color: #B91C1C;
}

.switch-toggle input:checked + .switch-slider:before {
  transform: translateX(20px);
}

/* Botón de Exportación Excel en Tabla */
.action-btn-excel {
  color: #166534;
  background-color: #F0FDF4;
  border-color: #BBF7D0;
  transition: all 0.2s ease;
}

.action-btn-excel:hover:not(:disabled) {
  background-color: #DCFCE7;
  color: #14532D;
  border-color: #86EFAC;
  transform: translateY(-1px);
}

.action-btn-excel:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.text-excel {
  stroke: #166534;
}

.spinner-micro {
  width: 14px;
  height: 14px;
  border: 2px solid rgba(22, 101, 52, 0.25);
  border-top-color: #166534;
  border-radius: 50%;
  animation: spin-ofertas 0.7s linear infinite;
  display: inline-block;
}

@keyframes spin-ofertas {
  to { transform: rotate(360deg); }
}
</style>
