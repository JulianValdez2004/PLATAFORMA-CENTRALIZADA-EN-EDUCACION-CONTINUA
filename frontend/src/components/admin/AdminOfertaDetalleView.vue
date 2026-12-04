<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import apiClient from '../../services/api'
import { descargarReporteExcelOferta } from '../../services/reportes'
import { suscribirTiempoReal, notificarCambio } from '../../services/realtime'
import AdminOfertaModal from './AdminOfertaModal.vue'
import AdminAspiranteDetalleModal from './AdminAspiranteDetalleModal.vue'
import PaginacionInstitucional from '../common/PaginacionInstitucional.vue'

const route = useRoute()
const router = useRouter()

const props = defineProps({
  oferta: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['volver', 'editar'])

const cargando = ref(true)
const detalle = ref(null)
const errorCarga = ref('')

// Determinar el ID del curso (por prop o por parámetro de ruta)
const courseId = computed(() => {
  return props.oferta?.oferta_academica_id || route.params.id
})

// Helpers de Formato
function formatMoney(num) {
  if (num === null || num === undefined || isNaN(num)) return '$ 0'
  return '$ ' + Math.round(Number(num)).toLocaleString('es-CO')
}

function formatFecha(fechaStr) {
  if (!fechaStr) return 'No definida'
  const limpia = String(fechaStr).split('T')[0].split(' ')[0]
  const partes = limpia.split('-')
  if (partes.length === 3) {
    const [anio, mes, dia] = partes
    const meses = [
      'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
      'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'
    ]
    const idx = parseInt(mes, 10) - 1
    if (idx >= 0 && idx < 12) {
      return `${parseInt(dia, 10)} de ${meses[idx]} de ${anio}`
    }
    return `${dia}/${mes}/${anio}`
  }
  return fechaStr
}

function formatCompactMoney(num) {
  if (!num || isNaN(num)) return '$ 0'
  const val = Number(num)
  if (val >= 1000000) {
    return '$ ' + (val / 1000000).toFixed(1).replace('.0', '') + 'M'
  }
  if (val >= 1000) {
    return '$ ' + (val / 1000).toFixed(0) + 'K'
  }
  return '$ ' + val
}

function diasParaCierre(fechaCierreStr) {
  if (!fechaCierreStr) return 0
  const hoy = new Date()
  hoy.setHours(0, 0, 0, 0)
  const limpia = String(fechaCierreStr).split('T')[0]
  const partes = limpia.split('-').map(Number)
  if (partes.length < 3 || isNaN(partes[0])) return 0
  const cierre = new Date(partes[0], partes[1] - 1, partes[2])
  cierre.setHours(0, 0, 0, 0)
  const diffTime = cierre.getTime() - hoy.getTime()
  return Math.ceil(diffTime / (1000 * 60 * 60 * 24))
}

// Cargar detalle completo desde la API (con soporte de refresco silencioso en tiempo real)
async function cargarDetalle(silencioso = false) {
  const id = courseId.value
  if (!id) return

  if (!silencioso) cargando.value = true
  errorCarga.value = ''
  try {
    const res = await apiClient.get(`/admin/ofertas/${id}`)
    if (res.data) {
      detalle.value = res.data
    }
  } catch (err) {
    console.error('Error cargando detalle de oferta:', err)
    try {
      const resPub = await apiClient.get(`/ofertas/${id}`)
      if (resPub.data) {
        detalle.value = resPub.data
        return
      }
    } catch (errPub) {
      // Continuar con manejo de error estándar
    }
    if (props.oferta) {
      detalle.value = {
        data: props.oferta,
        estadisticas: generarEstadisticasFallback(props.oferta),
      }
    } else {
      errorCarga.value = err.response?.data?.message || err.response?.data?.error || 'No fue posible conectar con el servidor para obtener los datos del programa.'
    }
  } finally {
    cargando.value = false
  }
}

const modalEditarAbierto = ref(false)
const modalAspiranteAbierto = ref(false)
const aspiranteSeleccionado = ref(null)

function abrirDetalleAspirante(aspirante) {
  aspiranteSeleccionado.value = aspirante
  modalAspiranteAbierto.value = true
}

function accionVolver() {
  emit('volver')
  router.push('/admin/programas')
}

function accionEditar() {
  modalEditarAbierto.value = true
}

const exportandoExcel = ref(false)

async function exportarReporte() {
  const id = courseId.value
  if (!id || exportandoExcel.value) return
  exportandoExcel.value = true
  try {
    const nombreProg = ofertaData.value?.nombre || 'Programa'
    await descargarReporteExcelOferta(id, nombreProg)
  } catch (err) {
    console.error('Error al exportar reporte Excel:', err)
    alert('No se pudo generar el reporte Excel. Verifique su conexión e intente nuevamente.')
  } finally {
    exportandoExcel.value = false
  }
}

async function onOfertaGuardada() {
  // Recargar en tiempo real los datos y métricas en esta misma pantalla
  await cargarDetalle()
}

function generarEstadisticasFallback(o) {
  if (!o) {
    return {
      total_inscritos: 0,
      cupo_maximo: 30,
      minimo_inscritos: 15,
      cupos_disponibles: 30,
      faltantes_minimo: 15,
      porcentaje_minimo: 0,
      porcentaje_cupo: 0,

      precio_base: 0,
      recaudado_actual: 0,
      recaudacion_minima: 0,
      recaudacion_potencial_maxima: 0,
      faltante_recaudacion_minima: 0,
      porcentaje_recaudacion_minima: 0,

      honorarios_docentes: 0,
      viabilidad_alcanzada: false,

      ciudades: {},
      tipos_aspirante: { estudiantes: 0, egresados: 0, externos: 0 },
      aspirantes: [],
    }
  }

  const confirmados = Number(o.inscritos_confirmados || 0)
  const cupoMax = Number(o.cupo_maximo || 30)
  const minimo = Number(o.minimo_inscritos || 15)
  const precio = Number(o.precio_base || 350000)
  const recMin = Number(o.recaudacion_minima || minimo * precio)
  const recActual = confirmados * precio

  return {
    total_inscritos: confirmados,
    cupo_maximo: cupoMax,
    minimo_inscritos: minimo,
    cupos_disponibles: Math.max(0, cupoMax - confirmados),
    faltantes_minimo: Math.max(0, minimo - confirmados),
    porcentaje_minimo: minimo > 0 ? Math.round((confirmados / minimo) * 100) : 0,
    porcentaje_cupo: cupoMax > 0 ? Math.round((confirmados / cupoMax) * 100) : 0,

    precio_base: precio,
    recaudado_actual: recActual,
    recaudacion_minima: recMin,
    recaudacion_potencial_maxima: cupoMax * precio,
    faltante_recaudacion_minima: Math.max(0, recMin - recActual),
    porcentaje_recaudacion_minima: recMin > 0 ? Math.round((recActual / recMin) * 100) : 0,

    honorarios_docentes: 0,
    viabilidad_alcanzada: confirmados >= minimo,

    ciudades: { Palmira: confirmados },
    tipos_aspirante: { estudiantes: confirmados, egresados: 0, externos: 0 },
    aspirantes: [],
  }
}

let desuscribirRealtime = null

onMounted(() => {
  cargarDetalle()
  // Sincronización en tiempo real: cuando ocurra cualquier cambio en la base de datos o en otra pestaña
  desuscribirRealtime = suscribirTiempoReal((evento) => {
    cargarDetalle(true)
  })
})

// Detectar navegación reactiva cuando cambia el ID del curso en la ruta (/admin/programas/:id)
watch(
  () => route.params.id,
  (newId, oldId) => {
    if (newId && newId !== oldId) {
      cargarDetalle()
    }
  }
)

onUnmounted(() => {
  if (desuscribirRealtime) desuscribirRealtime()
})

const ofertaData = computed(() => detalle.value?.data || props.oferta)
const stats = computed(() => detalle.value?.estadisticas || generarEstadisticasFallback(ofertaData.value))

function obtenerIniciales(asp) {
  if (!asp) return '?'
  const nombre = (asp.nombres || '').trim().split(/\s+/)[0] || ''
  const apellido = (asp.apellidos || '').trim().split(/\s+/)[0] || ''
  if (nombre && apellido) {
    return (nombre.charAt(0) + apellido.charAt(0)).toUpperCase()
  }
  const partes = (asp.nombres_apellidos || '').trim().split(/\s+/).filter(Boolean)
  if (partes.length >= 2) {
    return (partes[0].charAt(0) + partes[1].charAt(0)).toUpperCase()
  }
  return (partes[0]?.charAt(0) || '?').toUpperCase()
}

function formatearEstadoInscripcion(estado) {
  const e = String(estado || '').toLowerCase().trim()
  if (e === 'aprobada' || e === 'aceptada' || e === 'inscrito') return 'Inscrito'
  if (e === 'en_revision') return 'En Revisión'
  if (e === 'pendiente') return 'Pendiente'
  if (e === 'devuelta' || e === 'en_devolucion') return 'En Devolución'
  if (e === 'rechazada') return 'Rechazada'
  if (e === 'cancelada') return 'Cancelada'
  return e ? e.charAt(0).toUpperCase() + e.slice(1) : 'Pendiente'
}

function claseEstadoInscripcion(estado) {
  const e = String(estado || '').toLowerCase().trim()
  if (e === 'aprobada' || e === 'aceptada' || e === 'inscrito') return 'estado-inscrito'
  if (e === 'pendiente' || e === 'en_revision') return 'estado-pendiente'
  if (e === 'devuelta' || e === 'en_devolucion') return 'estado-devuelta'
  if (e === 'rechazada' || e === 'cancelada') return 'estado-rechazada'
  return 'estado-pendiente'
}

// Control de paginación de participantes inscritos
const paginaParticipantes = ref(1)
const porPaginaParticipantes = ref(10)

const participantesPaginados = computed(() => {
  const lista = stats.value?.aspirantes || []
  const inicio = (paginaParticipantes.value - 1) * porPaginaParticipantes.value
  return lista.slice(inicio, inicio + porPaginaParticipantes.value)
})

// Circunferencia base para SVG r = 70
const C = 2 * Math.PI * 70 // ~439.82297

// Helper de Segmentos de Gráficos Circulares
function construirSegmentos(lista, total) {
  if (!total || total <= 0) {
    return lista.map(item => ({
      ...item,
      dasharray: `0 ${C.toFixed(2)}`,
      dashoffset: '0',
      pct: 0,
    }))
  }

  let acumulado = 0
  return lista.map(item => {
    const val = Math.max(0, Number(item.valor || 0))
    const ratio = val / total
    const len = ratio * C
    const offset = acumulado * C
    acumulado += ratio

    return {
      ...item,
      dasharray: `${len.toFixed(2)} ${(C - len).toFixed(2)}`,
      dashoffset: `-${offset.toFixed(2)}`,
      pct: Math.round(ratio * 100),
    }
  })
}

// -------------------------------------------------------------
// GRÁFICO 1: CANTIDAD DE INSCRITOS
// -------------------------------------------------------------
const graficoInscritos = computed(() => {
  const confirmados = stats.value.total_inscritos || 0
  const minimo = stats.value.minimo_inscritos || 1
  const maximo = stats.value.cupo_maximo || 1

  // Segmentos: Confirmados, Faltantes para Mínimo (si aún no se alcanza), Cupos Restantes Libres
  const faltantes = Math.max(0, minimo - confirmados)
  const disponibles = Math.max(0, maximo - confirmados - faltantes)

  const items = [
    {
      etiqueta: 'Inscritos Confirmados',
      valor: confirmados,
      color: confirmados >= minimo ? '#10B981' : '#2563EB',
      clase: 'slice-confirmados',
    },
  ]

  if (faltantes > 0) {
    items.push({
      etiqueta: 'Faltantes para Mínimo',
      valor: faltantes,
      color: '#F59E0B',
      clase: 'slice-faltantes',
    })
  }

  items.push({
    etiqueta: 'Cupos Libres Restantes',
    valor: disponibles,
    color: '#E2E8F0',
    clase: 'slice-disponibles',
  })

  return {
    total: maximo,
    confirmados,
    minimo,
    porcentajeMinimo: stats.value.porcentaje_minimo,
    porcentajeCupo: stats.value.porcentaje_cupo,
    segmentos: construirSegmentos(items, maximo),
    itemsLeyenda: items,
  }
})

// -------------------------------------------------------------
// GRÁFICO 2: SUMA DE VALORES DE INSCRIPCIÓN (RECAUDACIÓN)
// -------------------------------------------------------------
const graficoRecaudacion = computed(() => {
  const recaudado = stats.value.recaudado_actual || 0
  const recMinima = stats.value.recaudacion_minima || 1
  const recMaxima = stats.value.recaudacion_potencial_maxima || (stats.value.cupo_maximo * stats.value.precio_base)

  const faltante = Math.max(0, recMinima - recaudado)
  const potencialRestante = Math.max(0, recMaxima - Math.max(recMinima, recaudado))

  const items = [
    {
      etiqueta: 'Recaudado Actual',
      valor: recaudado,
      color: '#1E40AF',
      formateado: formatMoney(recaudado),
    },
  ]

  if (faltante > 0) {
    items.push({
      etiqueta: 'Faltante Punto Equilibrio',
      valor: faltante,
      color: '#F59E0B',
      formateado: formatMoney(faltante),
    })
  }

  items.push({
    etiqueta: 'Potencial Cupo Restante',
    valor: potencialRestante,
    color: '#93C5FD',
    formateado: formatMoney(potencialRestante),
  })

  return {
    total: recMaxima,
    recaudado,
    recaudacionMinima: recMinima,
    porcentajeMinimo: stats.value.porcentaje_recaudacion_minima,
    segmentos: construirSegmentos(items, recMaxima),
    itemsLeyenda: items,
  }
})

// -------------------------------------------------------------
// GRÁFICO 3: DISTRIBUCIÓN POR CIUDADES
// -------------------------------------------------------------
const paletaCiudades = [
  '#1E3A8A', // Azul Marino Palmira
  '#2563EB', // Azul Real Cali
  '#0D9488', // Verde Azulado Buga
  '#0284C7', // Celeste Yumbo
  '#6366F1', // Indigo Candelaria
  '#8B5CF6', // Violeta Jamundí
  '#D97706', // Ámbar Bogotá D.C.
  '#64748B', // Gris Otras Ciudades
]

const graficoCiudades = computed(() => {
  const rawCiudades = stats.value.ciudades || []
  let items = []

  if (Array.isArray(rawCiudades)) {
    items = rawCiudades.map((item, index) => ({
      etiqueta: item.ciudad || 'No especificada',
      valor: Number(item.cantidad || 0),
      color: paletaCiudades[index % paletaCiudades.length],
    }))
  } else {
    items = Object.entries(rawCiudades).map(([ciudad, cant], index) => ({
      etiqueta: ciudad || 'No especificada',
      valor: Number(cant || 0),
      color: paletaCiudades[index % paletaCiudades.length],
    }))
  }

  const total = items.reduce((acc, item) => acc + item.valor, 0)

  // Ordenar por mayor cantidad
  items.sort((a, b) => b.valor - a.valor)

  return {
    total,
    cantidadCiudades: items.length,
    segmentos: construirSegmentos(items, total),
    itemsLeyenda: items,
  }
})

// -------------------------------------------------------------
// GRÁFICO 4: TIPO DE ASPIRANTE (ESTUDIANTES, EGRESADOS, EXTERNOS)
// -------------------------------------------------------------
const graficoTiposAspirante = computed(() => {
  const rawTipos = stats.value.tipos_aspirante
  let estudiantes = 0
  let egresados = 0
  let externos = 0

  if (Array.isArray(rawTipos)) {
    rawTipos.forEach((item) => {
      const nombre = String(item.tipo || '').toLowerCase()
      const cant = Number(item.cantidad || 0)
      if (nombre.includes('estudiante')) {
        estudiantes += cant
      } else if (nombre.includes('egresado')) {
        egresados += cant
      } else {
        externos += cant
      }
    })
  } else if (rawTipos && typeof rawTipos === 'object') {
    estudiantes = Number(rawTipos.estudiantes || 0)
    egresados = Number(rawTipos.egresados || 0)
    externos = Number(rawTipos.externos || 0)
  }

  const total = estudiantes + egresados + externos

  const items = [
    {
      etiqueta: 'Estudiantes Univalle',
      valor: estudiantes,
      color: '#2563EB', // Azul
    },
    {
      etiqueta: 'Egresados Univalle',
      valor: egresados,
      color: '#0D9488', // Teal
    },
    {
      etiqueta: 'Externos / Comunidad General',
      valor: externos,
      color: '#F59E0B', // Ámbar
    },
  ]

  return {
    total,
    segmentos: construirSegmentos(items, total),
    itemsLeyenda: items,
  }
})

// Lista de docentes asignados con datos modulares
const docentesList = computed(() => {
  return ofertaData.value?.docentes || []
})

// Lista de otros gastos operativos
const gastosList = computed(() => {
  return ofertaData.value?.gastos || []
})

// Honorarios totales de docentes
const honorariosDocentes = computed(() => {
  if (stats.value.honorarios_docentes !== undefined && stats.value.honorarios_docentes !== null) {
    return Number(stats.value.honorarios_docentes)
  }
  return docentesList.value.reduce((acc, d) => {
    const horas = d.pivot?.horas_asignadas ? Number(d.pivot.horas_asignadas) : Number(ofertaData.value?.intensidad_horaria || 0)
    const tarifa = d.pivot?.valor_hora ? Number(d.pivot.valor_hora) : Number(d.valor_hora_base || 0)
    const honorarios = d.pivot?.valor_honorarios ? Number(d.pivot.valor_honorarios) : (horas * tarifa)
    return acc + honorarios
  }, 0)
})

// Gasto fijo obligatorio: 5% imprevistos
const gastoImprevistos = computed(() => {
  if (stats.value.imprevistos !== undefined && stats.value.imprevistos !== null) {
    return Number(stats.value.imprevistos)
  }
  const cupoMax = Number(ofertaData.value?.cupo_maximo || 0)
  const precio = Number(ofertaData.value?.precio_base || 0)
  return Math.round(cupoMax * precio * 0.05)
})

// Total de otros gastos operativos
const totalOtrosGastos = computed(() => {
  if (stats.value.total_otros_gastos !== undefined && stats.value.total_otros_gastos !== null) {
    return Number(stats.value.total_otros_gastos)
  }
  const adicionales = gastosList.value.reduce((acc, g) => acc + (parseFloat(g.valor) || 0), 0)
  return adicionales + gastoImprevistos.value
})

// Costo operativo total (Docentes + Gastos)
const costoOperativoTotal = computed(() => {
  if (stats.value.costo_operativo_total !== undefined && stats.value.costo_operativo_total !== null) {
    return Number(stats.value.costo_operativo_total)
  }
  return honorariosDocentes.value + totalOtrosGastos.value
})

// Total horas asignadas a docentes
const totalHorasDocentes = computed(() => {
  if (stats.value.horas_docentes_asignadas !== undefined && stats.value.horas_docentes_asignadas !== null) {
    return Number(stats.value.horas_docentes_asignadas)
  }
  return docentesList.value.reduce((acc, d) => acc + (Number(d.pivot?.horas_asignadas) || 0), 0)
})

// Margen operacional real (Ingresos Recaudados - Costos Operativos Totales)
const margenOperacionalReal = computed(() => {
  return (stats.value.recaudado_actual || 0) - costoOperativoTotal.value
})

// Margen operacional proyectado (Recaudación Mínima Meta - Costos Operativos Totales)
const margenOperacionalProyectado = computed(() => {
  return Number(ofertaData.value?.recaudacion_minima || 0) - costoOperativoTotal.value
})

// Porcentaje de cobertura de costos operativos
const porcentajeCostoCubierto = computed(() => {
  if (costoOperativoTotal.value <= 0) return 100
  return Math.round(((stats.value.recaudado_actual || 0) / costoOperativoTotal.value) * 100)
})
</script>

<template>
  <div class="oferta-detalle-view">
    <!-- BARRA SUPERIOR DE NAVEGACIÓN Y ACCIONES -->
    <div class="detalle-topbar">
      <button
        type="button"
        class="btn-volver"
        @click="accionVolver"
        title="Regresar a la lista de ofertas académicas"
      >
        <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
          <polyline points="15 18 9 12 15 6" />
        </svg>
        <span>Volver a Ofertas Académicas</span>
      </button>

      <div class="topbar-right-actions">
        <button
          v-if="ofertaData"
          type="button"
          class="btn-exportar-excel"
          :disabled="exportandoExcel"
          @click="exportarReporte"
          title="Descargar reporte integral en Excel (.xlsx) con viabilidad, aspirantes y cuotas"
        >
          <span v-if="exportandoExcel" class="spinner-sm"></span>
          <svg v-else class="icon-svg icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <polyline points="14 2 14 8 20 8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <line x1="8" y1="13" x2="16" y2="13" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <line x1="8" y1="17" x2="16" y2="17" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <span>{{ exportandoExcel ? 'Generando Excel...' : 'Exportar Excel (.xlsx)' }}</span>
        </button>

        <button
          v-if="ofertaData"
          type="button"
          class="btn-editar-oferta"
          @click="accionEditar"
        >
          <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
            <path d="M12 20h9" />
            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z" />
          </svg>
          <span>Editar Programa</span>
        </button>
      </div>
    </div>

    <!-- ESTADO DE CARGA -->
    <div v-if="cargando" class="detalle-estado-card">
      <div class="spinner-institutional"></div>
      <h3 class="estado-titulo">Cargando información y métricas del programa...</h3>
      <p class="estado-sub">Obteniendo consolidado de inscripciones, análisis financiero y distribución geográfica.</p>
    </div>

    <!-- ESTADO DE ERROR -->
    <div v-else-if="errorCarga" class="detalle-estado-card error-card">
      <svg class="icon-svg icon-xl text-danger" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="10" />
        <line x1="12" y1="8" x2="12" y2="12" />
        <line x1="12" y1="16" x2="12.01" y2="16" />
      </svg>
      <h3 class="estado-titulo">No se pudo cargar el detalle del programa</h3>
      <p class="estado-sub">{{ errorCarga }}</p>
      <div class="estado-acciones">
        <button type="button" class="btn-retry" @click="cargarDetalle(false)">
          <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
            <polyline points="23 4 23 10 17 10" />
            <polyline points="1 20 1 14 7 14" />
            <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15" />
          </svg>
          <span>Reintentar</span>
        </button>
        <button type="button" class="btn-volver-alt" @click="accionVolver">
          <span>Volver a Ofertas Académicas</span>
        </button>
      </div>
    </div>

    <!-- ESTADO NO ENCONTRADO -->
    <div v-else-if="!ofertaData" class="detalle-estado-card empty-card">
      <svg class="icon-svg icon-xl text-muted" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="10" />
        <line x1="12" y1="8" x2="12" y2="12" />
        <line x1="12" y1="16" x2="12.01" y2="16" />
      </svg>
      <h3 class="estado-titulo">Programa académico no encontrado</h3>
      <p class="estado-sub">El identificador de oferta académica no existe o ha sido deshabilitado.</p>
      <div class="estado-acciones">
        <button type="button" class="btn-volver-alt" @click="accionVolver">
          <span>Volver a Ofertas Académicas</span>
        </button>
      </div>
    </div>

    <!-- CONTENIDO PRINCIPAL DEL CURSO -->
    <template v-else>
      <!-- ENCABEZADO DEL CURSO CON CHIPS INSTITUCIONALES -->
      <div
        class="curso-header-card"
        :style="ofertaData?.imagen_url ? { backgroundImage: 'linear-gradient(rgba(255, 255, 255, 0.92), rgba(255, 255, 255, 0.95)), url(' + ofertaData.imagen_url + ')', backgroundSize: 'cover', backgroundPosition: 'center' } : {}"
      >
      <div class="curso-header-left">
        <div class="curso-avatar-box">
          <svg class="icon-svg icon-xl" viewBox="0 0 24 24">
            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
            <path d="M6 6h10" />
            <path d="M6 10h10" />
          </svg>
        </div>
        <div class="curso-title-group">
          <div class="curso-badges-row">
            <span class="badge badge-cat">{{ ofertaData.categoria?.nombre || 'Curso' }}</span>
            <span class="badge badge-area">{{ ofertaData.tipo_inscripcion?.nombre || ofertaData.area || 'General' }}</span>
            <span
              class="badge"
              :class="ofertaData.modalidad === 'Presencial' ? 'badge-presencial' : 'badge-virtual'"
            >
              {{ ofertaData.modalidad }}
            </span>
            <span class="badge badge-periodo">
              Periodo {{ ofertaData.periodo_academico?.codigo || ofertaData.periodo_academico || '2026-1' }}
            </span>
          </div>

          <h2 class="curso-main-title">{{ ofertaData.nombre }}</h2>
          <p class="curso-description">
            {{ ofertaData.descripcion || 'Programa de formación y capacitación continua impartido en Universidad del Valle - Seccional Palmira.' }}
          </p>
        </div>
      </div>

      <div class="curso-header-right">
        <!-- Indicador de Viabilidad Financiera -->
        <div
          class="viabilidad-status-card"
          :class="stats.viabilidad_alcanzada ? 'viabilidad-ok' : 'viabilidad-pending'"
        >
          <div class="viabilidad-icon">
            <svg v-if="stats.viabilidad_alcanzada" class="icon-svg" viewBox="0 0 24 24">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
              <polyline points="22 4 12 14.01 9 11.01" />
            </svg>
            <svg v-else class="icon-svg" viewBox="0 0 24 24">
              <circle cx="12" cy="12" r="10" />
              <line x1="12" x2="12" y1="8" y2="12" />
              <line x1="12" x2="12.01" y1="16" y2="16" />
            </svg>
          </div>
          <div class="viabilidad-info">
            <span class="viabilidad-label">Estado de Viabilidad</span>
            <strong class="viabilidad-val">
              {{ stats.viabilidad_alcanzada ? 'Viabilidad Alcanzada' : 'Punto de Equilibrio Pendiente' }}
            </strong>
            <span class="viabilidad-sub">
              {{ stats.viabilidad_alcanzada ? 'Cubre costos operativos y punto de equilibrio' : `Faltan ${stats.faltantes_minimo} inscritos para meta` }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- TARJETAS DE INFORMACIÓN SEGMENTADA DEL CURSO -->
    <div class="segmentos-grid">
      <!-- Segmento 1: Equipo Docente y Distribución Modular -->
      <div class="segmento-card segmento-wide">
        <div class="segmento-header">
          <div class="header-left-title">
            <svg class="icon-svg icon-sm text-primary" viewBox="0 0 24 24">
              <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
              <circle cx="9" cy="7" r="4" />
              <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
              <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
            <h3>Equipo Docente y Distribución de Horas</h3>
          </div>
          <span class="segmento-badge" :class="totalHorasDocentes === Number(ofertaData.intensidad_horaria) ? 'badge-ok' : 'badge-warning'">
            {{ totalHorasDocentes }} / {{ ofertaData.intensidad_horaria }} h lectivas
          </span>
        </div>

        <div class="segmento-body">
          <div v-if="docentesList.length > 0" class="table-responsive">
            <table class="modular-detail-table">
              <thead>
                <tr>
                  <th>Docente</th>
                  <th>Materia / Módulo Temático</th>
                  <th class="text-right">Horas</th>
                  <th class="text-right">Tarifa / h</th>
                  <th class="text-right">Honorarios</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="doc in docentesList" :key="doc.docente_id">
                  <td>
                    <strong class="doc-name">{{ doc.nombres_apellidos }}</strong>
                    <span v-if="doc.correo" class="doc-sub">{{ doc.correo }}</span>
                  </td>
                  <td>
                    <span class="area-materia-tag">{{ doc.pivot?.area_materia || 'Docencia General' }}</span>
                  </td>
                  <td class="text-right font-bold">{{ doc.pivot?.horas_asignadas || ofertaData.intensidad_horaria }} h</td>
                  <td class="text-right">{{ formatMoney(doc.pivot?.valor_hora || doc.valor_hora_base) }}</td>
                  <td class="text-right font-bold text-primary">
                    {{ formatMoney(doc.pivot?.valor_honorarios || ((doc.pivot?.horas_asignadas || ofertaData.intensidad_horaria) * (doc.pivot?.valor_hora || doc.valor_hora_base))) }}
                  </td>
                </tr>
              </tbody>
              <tfoot>
                <tr>
                  <td colspan="2" class="font-bold">Total Asignado:</td>
                  <td class="text-right font-bold">{{ totalHorasDocentes }} h</td>
                  <td class="text-right font-bold">Subtotal Docentes:</td>
                  <td class="text-right font-bold text-primary">{{ formatMoney(honorariosDocentes) }}</td>
                </tr>
              </tfoot>
            </table>
          </div>
          <p v-else class="text-muted">No se registran docentes asignados a este programa.</p>
        </div>
      </div>

      <!-- Segmento 2: Otros Gastos Operativos -->
      <div class="segmento-card">
        <div class="segmento-header">
          <div class="header-left-title">
            <svg class="icon-svg icon-sm text-primary" viewBox="0 0 24 24">
              <path d="M20 12V8H6a2 2 0 0 1-2-2c0-1.1.9-2 2-2h12v4" />
              <path d="M4 6v12a2 2 0 0 0 2 2h14v-4" />
              <path d="M18 12a2 2 0 0 0-2 2c0 1.1.9 2 2 2h4v-4Z" />
            </svg>
            <h3>Otros Gastos del Programa</h3>
          </div>
          <span class="segmento-badge badge-neutral">
            {{ formatMoney(totalOtrosGastos) }}
          </span>
        </div>

        <div class="segmento-body">
          <div v-if="gastosList.length > 0" class="table-responsive">
            <table class="modular-detail-table">
              <thead>
                <tr>
                  <th>Concepto del Rubro</th>
                  <th class="text-right">Valor</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="gasto in gastosList" :key="gasto.gasto_id">
                  <td>
                    <strong class="doc-name">{{ gasto.concepto }}</strong>
                    <span v-if="gasto.observaciones" class="doc-sub">{{ gasto.observaciones }}</span>
                  </td>
                  <td class="text-right font-bold">{{ formatMoney(gasto.valor) }}</td>
                </tr>
              </tbody>
              <tfoot>
                <tr>
                  <td class="font-bold">Subtotal Otros Gastos:</td>
                  <td class="text-right font-bold text-primary">{{ formatMoney(totalOtrosGastos) }}</td>
                </tr>
              </tfoot>
            </table>
          </div>
          <p v-else class="text-muted text-sm">Sin rubros adicionales de gasto registrados para este programa.</p>
        </div>
      </div>

      <!-- Segmento 3: Presupuesto y Viabilidad Financiera (Ingresos vs Gastos) -->
      <div class="segmento-card">
        <div class="segmento-header">
          <svg class="icon-svg icon-sm text-primary" viewBox="0 0 24 24">
            <line x1="12" x2="12" y1="2" y2="22" />
            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
          </svg>
          <h3>Presupuesto: Ingresos vs Costos</h3>
        </div>

        <div class="segmento-body">
          <div class="info-row">
            <span class="info-label">Precio por Participante:</span>
            <strong class="info-value">{{ formatMoney(ofertaData.precio_base) }}</strong>
          </div>
          <div class="info-row">
            <span class="info-label">Ingresos Actuales (Recaudados):</span>
            <strong class="info-value text-success">{{ formatMoney(stats.recaudado_actual) }}</strong>
          </div>
          <div class="info-row">
            <span class="info-label">Recaudación Mínima (Meta):</span>
            <strong class="info-value text-primary">{{ formatMoney(ofertaData.recaudacion_minima) }}</strong>
          </div>
          <div class="info-row border-top-soft">
            <span class="info-label">(-) Total Honorarios Docentes:</span>
            <span class="info-value">{{ formatMoney(honorariosDocentes) }}</span>
          </div>
          <div class="info-row">
            <span class="info-label">(-) Total Otros Gastos:</span>
            <span class="info-value">{{ formatMoney(totalOtrosGastos) }}</span>
          </div>
          <div class="info-row highlight-row">
            <span class="info-label font-bold">Costo Operativo Total:</span>
            <strong class="info-value text-primary">{{ formatMoney(costoOperativoTotal) }}</strong>
          </div>
          <div class="info-row border-top-soft">
            <span class="info-label">Margen Operacional Real Actual:</span>
            <strong class="info-value" :class="margenOperacionalReal >= 0 ? 'text-success' : 'text-danger'">
              {{ formatMoney(margenOperacionalReal) }}
            </strong>
          </div>
          <div class="info-row">
            <span class="info-label">Margen Proyectado en Meta:</span>
            <strong class="info-value" :class="margenOperacionalProyectado >= 0 ? 'text-success' : 'text-danger'">
              {{ formatMoney(margenOperacionalProyectado) }}
            </strong>
          </div>
          <div class="info-row">
            <span class="info-label">Cobertura de Costos:</span>
            <span class="info-value font-bold" :class="porcentajeCostoCubierto >= 100 ? 'text-success' : 'text-primary'">
              {{ porcentajeCostoCubierto }}% cubierto
            </span>
          </div>
        </div>
      </div>

      <!-- Segmento 3: Cronograma de Convocatoria -->
      <div class="segmento-card">
        <div class="segmento-header">
          <svg class="icon-svg icon-sm text-primary" viewBox="0 0 24 24">
            <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
            <line x1="16" x2="16" y1="2" y2="6" />
            <line x1="8" x2="8" y1="2" y2="6" />
            <line x1="3" x2="21" y1="10" y2="10" />
          </svg>
          <h3>Cronograma y Fechas</h3>
        </div>

        <div class="segmento-body">
          <div class="info-row">
            <span class="info-label">Apertura Inscripciones:</span>
            <span class="info-value">{{ formatFecha(ofertaData.fecha_apertura) }}</span>
          </div>
          <div class="info-row">
            <span class="info-label">Cierre Inscripciones:</span>
            <span class="info-value">
              {{ formatFecha(ofertaData.fecha_cierre_inscripciones) }}
              <span
                class="badge-dias"
                :class="diasParaCierre(ofertaData.fecha_cierre_inscripciones) <= 5 ? 'dias-urgente' : 'dias-normal'"
              >
                {{
                  (diasParaCierre(ofertaData.fecha_cierre_inscripciones) <= 0 ||
                  (ofertaData.estado_oferta?.nombre || '').toLowerCase().includes('finalizada') ||
                  (ofertaData.estado_oferta?.nombre || '').toLowerCase().includes('cerrada'))
                    ? '(Inscripción finalizada)'
                    : `(${diasParaCierre(ofertaData.fecha_cierre_inscripciones)} días restantes)`
                }}
              </span>
            </span>
          </div>
          <div class="info-row">
            <span class="info-label">Fecha de Inicio de Clases:</span>
            <span class="info-value">{{ formatFecha(ofertaData.fecha_inicio) }}</span>
          </div>
          <div class="info-row">
            <span class="info-label">Fecha de Finalización:</span>
            <span class="info-value">{{ formatFecha(ofertaData.fecha_fin) }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- SECCIÓN DE LOS 4 GRÁFICOS CIRCULARES SOLICITADOS -->
    <div class="seccion-graficos-header">
      <div class="titulo-graficos">
        <h3>Métricas y Estadísticas Circulares del Curso</h3>
        <p>Análisis en tiempo real de inscritos, recaudo financiero, procedencia geográfica y tipo de participante.</p>
      </div>
    </div>

    <div class="graficos-circulares-grid">
      <!-- ======================================================== -->
      <!-- GRÁFICO 1: CANTIDAD DE INSCRITOS                         -->
      <!-- ======================================================== -->
      <div class="chart-card">
        <div class="chart-card-header">
          <div class="chart-title-wrap">
            <span class="chart-kicker">Gráfico 1 • Cupos</span>
            <h4 class="chart-name">Cantidad de Inscritos</h4>
          </div>
          <span
            class="pill-meta"
            :class="graficoInscritos.confirmados >= graficoInscritos.minimo ? 'meta-cumplida' : 'meta-pendiente'"
          >
            {{ graficoInscritos.porcentajeMinimo }}% Meta
          </span>
        </div>

        <div class="chart-body-donut">
          <!-- Gráfico SVG Circular Donut -->
          <div class="donut-svg-wrapper">
            <svg class="donut-svg" viewBox="0 0 200 200">
              <!-- Círculo base de fondo -->
              <circle
                class="donut-bg"
                cx="100"
                cy="100"
                r="70"
                fill="transparent"
                stroke="#F1F5F9"
                stroke-width="24"
              />

              <!-- Segmentos circulares dinámicos -->
              <circle
                v-for="(seg, idx) in graficoInscritos.segmentos"
                :key="idx"
                class="donut-segment"
                cx="100"
                cy="100"
                r="70"
                fill="transparent"
                :stroke="seg.color"
                stroke-width="24"
                :stroke-dasharray="seg.dasharray"
                :stroke-dashoffset="seg.dashoffset"
                transform="rotate(-90 100 100)"
              />
            </svg>

            <!-- Centro del Donut -->
            <div class="donut-center-info">
              <span class="donut-big-val">{{ graficoInscritos.confirmados }}</span>
              <span class="donut-sub-label">de {{ graficoInscritos.total }} cupos</span>
              <span class="donut-caption-tag">
                {{ Math.round((graficoInscritos.confirmados / graficoInscritos.total) * 100) }}% Ocupación
              </span>
            </div>
          </div>

          <!-- Leyenda del Gráfico 1 -->
          <div class="chart-legend">
            <div
              v-for="(item, idx) in graficoInscritos.segmentos"
              :key="idx"
              class="legend-item"
            >
              <span class="legend-color-dot" :style="{ backgroundColor: item.color }"></span>
              <span class="legend-label">{{ item.etiqueta }}</span>
              <strong class="legend-value">{{ item.valor }}</strong>
              <span class="legend-pct">({{ item.pct }}%)</span>
            </div>
          </div>
        </div>
      </div>

      <!-- ======================================================== -->
      <!-- GRÁFICO 2: SUMA DE VALORES DE INSCRIPCIÓN (RECAUDACIÓN)  -->
      <!-- ======================================================== -->
      <div class="chart-card">
        <div class="chart-card-header">
          <div class="chart-title-wrap">
            <span class="chart-kicker">Gráfico 2 • Financiero</span>
            <h4 class="chart-name">Recaudación Monetaria</h4>
          </div>
          <span
            class="pill-meta"
            :class="graficoRecaudacion.recaudado >= graficoRecaudacion.recaudacionMinima ? 'meta-cumplida' : 'meta-pendiente'"
          >
            {{ graficoRecaudacion.porcentajeMinimo }}% Meta
          </span>
        </div>

        <div class="chart-body-donut">
          <!-- Gráfico SVG Circular Donut -->
          <div class="donut-svg-wrapper">
            <svg class="donut-svg" viewBox="0 0 200 200">
              <circle
                class="donut-bg"
                cx="100"
                cy="100"
                r="70"
                fill="transparent"
                stroke="#F1F5F9"
                stroke-width="24"
              />

              <circle
                v-for="(seg, idx) in graficoRecaudacion.segmentos"
                :key="idx"
                class="donut-segment"
                cx="100"
                cy="100"
                r="70"
                fill="transparent"
                :stroke="seg.color"
                stroke-width="24"
                :stroke-dasharray="seg.dasharray"
                :stroke-dashoffset="seg.dashoffset"
                transform="rotate(-90 100 100)"
              />
            </svg>

            <!-- Centro del Donut -->
            <div class="donut-center-info">
              <span class="donut-big-val text-primary">{{ formatCompactMoney(graficoRecaudacion.recaudado) }}</span>
              <span class="donut-sub-label">Recaudado actual</span>
              <span class="donut-caption-tag">
                Meta: {{ formatCompactMoney(graficoRecaudacion.recaudacionMinima) }}
              </span>
            </div>
          </div>

          <!-- Leyenda del Gráfico 2 -->
          <div class="chart-legend">
            <div
              v-for="(item, idx) in graficoRecaudacion.segmentos"
              :key="idx"
              class="legend-item"
            >
              <span class="legend-color-dot" :style="{ backgroundColor: item.color }"></span>
              <span class="legend-label">{{ item.etiqueta }}</span>
              <strong class="legend-value">{{ formatMoney(item.valor) }}</strong>
              <span class="legend-pct">({{ item.pct }}%)</span>
            </div>
          </div>
        </div>

        <!-- DESGLOSE INSTITUCIONAL DE DESCUENTOS Y RECAUDO NETO (APILADO VERTICALMENTE) -->
        <div v-if="stats.total_descuentos_otorgados > 0 || stats.permite_cuotas" class="descuentos-metricas-mini">
          <div class="mini-stat-item">
            <span class="mini-stat-lbl">Recaudo Bruto Pleno:</span>
            <strong>{{ formatMoney(stats.recaudado_bruto || stats.recaudado_actual) }}</strong>
          </div>
          <div v-if="stats.total_descuentos_otorgados > 0" class="mini-stat-item text-success">
            <span class="mini-stat-lbl">Descuentos Comunidad Univalle:</span>
            <strong>- {{ formatMoney(stats.total_descuentos_otorgados) }}</strong>
          </div>
          <div v-if="stats.permite_cuotas" class="mini-stat-item text-primary">
            <span class="mini-stat-lbl">Modalidad de Pago:</span>
            <span class="badge-modalidad-mini">Diferido hasta en {{ stats.max_cuotas || 2 }} Cuotas</span>
          </div>
        </div>
      </div>

      <!-- ======================================================== -->
      <!-- GRÁFICO 3: DISTRIBUCIÓN POR CIUDADES DE LOS ASPIRANTES   -->
      <!-- ======================================================== -->
      <div class="chart-card">
        <div class="chart-card-header">
          <div class="chart-title-wrap">
            <span class="chart-kicker">Gráfico 3 • Geografía</span>
            <h4 class="chart-name">Procedencia por Ciudades</h4>
          </div>
          <span class="pill-meta meta-neutral">
            {{ graficoCiudades.cantidadCiudades }} Ciudades
          </span>
        </div>

        <div class="chart-body-donut">
          <div v-if="graficoCiudades.total === 0" class="chart-empty-state">
            <svg class="icon-svg icon-lg text-muted" viewBox="0 0 24 24">
              <circle cx="12" cy="12" r="10" />
              <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
              <path d="M2 12h20" />
            </svg>
            <p>Aún no hay aspirantes registrados para este programa.</p>
          </div>

          <template v-else>
            <!-- Gráfico SVG Circular Donut -->
            <div class="donut-svg-wrapper">
              <svg class="donut-svg" viewBox="0 0 200 200">
                <circle
                  class="donut-bg"
                  cx="100"
                  cy="100"
                  r="70"
                  fill="transparent"
                  stroke="#F1F5F9"
                  stroke-width="24"
                />

                <circle
                  v-for="(seg, idx) in graficoCiudades.segmentos"
                  :key="idx"
                  class="donut-segment"
                  cx="100"
                  cy="100"
                  r="70"
                  fill="transparent"
                  :stroke="seg.color"
                  stroke-width="24"
                  :stroke-dasharray="seg.dasharray"
                  :stroke-dashoffset="seg.dashoffset"
                  transform="rotate(-90 100 100)"
                />
              </svg>

              <!-- Centro del Donut -->
              <div class="donut-center-info">
                <span class="donut-big-val">{{ graficoCiudades.total }}</span>
                <span class="donut-sub-label">Aspirantes</span>
                <span class="donut-caption-tag">Seccional Palmira</span>
              </div>
            </div>

            <!-- Leyenda del Gráfico 3 -->
            <div class="chart-legend legend-scrollable">
              <div
                v-for="(item, idx) in graficoCiudades.segmentos"
                :key="idx"
                class="legend-item"
              >
                <span class="legend-color-dot" :style="{ backgroundColor: item.color }"></span>
                <span class="legend-label">{{ item.etiqueta }}</span>
                <strong class="legend-value">{{ item.valor }}</strong>
                <span class="legend-pct">({{ item.pct }}%)</span>
              </div>
            </div>
          </template>
        </div>
      </div>

      <!-- ======================================================== -->
      <!-- GRÁFICO 4: TIPO DE ASPIRANTE (ESTUDIANTES, EGRESADOS...) -->
      <!-- ======================================================== -->
      <div class="chart-card">
        <div class="chart-card-header">
          <div class="chart-title-wrap">
            <span class="chart-kicker">Gráfico 4 • Segmentación</span>
            <h4 class="chart-name">Perfil del Aspirante</h4>
          </div>
          <span class="pill-meta meta-neutral">
            {{ graficoTiposAspirante.total }} Registros
          </span>
        </div>

        <div class="chart-body-donut">
          <div v-if="graficoTiposAspirante.total === 0" class="chart-empty-state">
            <svg class="icon-svg icon-lg text-muted" viewBox="0 0 24 24">
              <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
              <circle cx="9" cy="7" r="4" />
            </svg>
            <p>Aún no hay inscripciones registradas para categorizar perfiles.</p>
          </div>

          <template v-else>
            <!-- Gráfico SVG Circular Donut -->
            <div class="donut-svg-wrapper">
              <svg class="donut-svg" viewBox="0 0 200 200">
                <circle
                  class="donut-bg"
                  cx="100"
                  cy="100"
                  r="70"
                  fill="transparent"
                  stroke="#F1F5F9"
                  stroke-width="24"
                />

                <circle
                  v-for="(seg, idx) in graficoTiposAspirante.segmentos"
                  :key="idx"
                  class="donut-segment"
                  cx="100"
                  cy="100"
                  r="70"
                  fill="transparent"
                  :stroke="seg.color"
                  stroke-width="24"
                  :stroke-dasharray="seg.dasharray"
                  :stroke-dashoffset="seg.dashoffset"
                  transform="rotate(-90 100 100)"
                />
              </svg>

              <!-- Centro del Donut -->
              <div class="donut-center-info">
                <span class="donut-big-val">{{ graficoTiposAspirante.total }}</span>
                <span class="donut-sub-label">Participantes</span>
                <span class="donut-caption-tag">3 Perfiles</span>
              </div>
            </div>

            <!-- Leyenda del Gráfico 4 -->
            <div class="chart-legend">
              <div
                v-for="(item, idx) in graficoTiposAspirante.segmentos"
                :key="idx"
                class="legend-item"
              >
                <span class="legend-color-dot" :style="{ backgroundColor: item.color }"></span>
                <span class="legend-label">{{ item.etiqueta }}</span>
                <strong class="legend-value">{{ item.valor }}</strong>
                <span class="legend-pct">({{ item.pct }}%)</span>
              </div>
            </div>
          </template>
        </div>
      </div>
    </div>

    <!-- TABLA DETALLADA DE ASPIRANTES INSCRITOS EN EL CURSO -->
    <div class="participantes-card">
      <div class="participantes-header">
        <div>
          <h3 class="participantes-title">Aspirantes Inscritos en este Programa</h3>
          <p class="participantes-sub">
            Listado nominal de participantes con su ciudad de residencia y tipo de aspirante institucional.
          </p>
        </div>
        <div class="participantes-header-actions">
          <button
            type="button"
            class="btn-exportar-excel-alt"
            :disabled="exportandoExcel"
            @click="exportarReporte"
            title="Descargar reporte integral en Excel (.xlsx)"
          >
            <span v-if="exportandoExcel" class="spinner-micro"></span>
            <svg v-else class="icon-svg icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              <polyline points="14 2 14 8 20 8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              <line x1="8" y1="13" x2="16" y2="13" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              <line x1="8" y1="17" x2="16" y2="17" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Descargar Padrón Excel</span>
          </button>
          <span class="badge-total-participantes">
            {{ stats.aspirantes?.length || stats.total_inscritos || 0 }} participantes
          </span>
        </div>
      </div>

      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Aspirante / Participante</th>
              <th>Tipo de Aspirante</th>
              <th>Ciudad de Residencia</th>
              <th>Pago Registrado</th>
              <th>Saldo Pendiente</th>
              <th>Fecha de Inscripción</th>
              <th>Estado Inscripción</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!stats.aspirantes || stats.aspirantes.length === 0">
              <td colspan="7" class="empty-row">
                <p>No hay aspirantes registrados para este curso todavía.</p>
              </td>
            </tr>

            <tr
              v-for="asp in participantesPaginados"
              :key="asp.inscripcion_id"
              class="clickable-row"
              title="Haz clic para ver el expediente completo del aspirante"
              @click="abrirDetalleAspirante(asp)"
            >
              <td>
                <div class="user-cell">
                  <div class="user-avatar-mini">
                    {{ obtenerIniciales(asp) }}
                  </div>
                  <div>
                    <strong class="user-name">{{ asp.nombres_apellidos }}</strong>
                    <span v-if="asp.correo" class="user-sub">{{ asp.correo }}</span>
                  </div>
                </div>
              </td>
              <td>
                <span
                  class="chip-perfil"
                  :class="{
                    'perfil-estudiante': asp.categoria_tipo === 'estudiantes',
                    'perfil-egresado': asp.categoria_tipo === 'egresados',
                    'perfil-externo': asp.categoria_tipo === 'externos'
                  }"
                >
                  {{ asp.tipo_aspirante }}
                </span>
              </td>
              <td>
                <span class="chip-ciudad">
                  <svg class="icon-svg icon-xs" viewBox="0 0 24 24">
                    <path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8z" />
                    <circle cx="12" cy="10" r="3" />
                  </svg>
                  {{ asp.ciudad || 'No registrada' }}
                </span>
              </td>
              <td>
                <span class="monto-pagado-cell">
                  {{ formatMoney(asp.pago_registrado || 0) }}
                </span>
              </td>
              <td>
                <span
                  class="monto-deuda-cell"
                  :class="(asp.saldo_pendiente || 0) > 0 ? 'deuda-pendiente' : 'deuda-cero'"
                >
                  {{ formatMoney(asp.saldo_pendiente || 0) }}
                </span>
              </td>
              <td>
                <span class="fecha-texto">{{ formatFecha(asp.fecha_inscripcion) }}</span>
              </td>
              <td>
                <span
                  class="chip-estado-inscripcion"
                  :class="claseEstadoInscripcion(asp.estado_inscripcion || asp.estado)"
                >
                  {{ formatearEstadoInscripcion(asp.estado_inscripcion || asp.estado) }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Paginación Institucional de Participantes -->
      <PaginacionInstitucional
        v-model:paginaActual="paginaParticipantes"
        v-model:porPagina="porPaginaParticipantes"
        :totalElementos="(stats.aspirantes || []).length"
        etiqueta="participantes inscritos"
        :opcionesPorPagina="[5, 10, 25, 50]"
      />
    </div>
    </template>

    <!-- MODAL DE EDICIÓN DEL PROGRAMA ACADÉMICO -->
    <AdminOfertaModal
      v-model="modalEditarAbierto"
      modo="editar"
      :oferta="ofertaData"
      @guardado="onOfertaGuardada"
    />

    <!-- MODAL DE DETALLE DEL ASPIRANTE -->
    <AdminAspiranteDetalleModal
      v-model="modalAspiranteAbierto"
      :aspirante="aspiranteSeleccionado"
    />
  </div>
</template>

<style scoped>
.oferta-detalle-view {
  display: flex;
  flex-direction: column;
  gap: 24px;
  animation: fadeIn 0.25s ease-out;
}

/* ESTADOS DE CARGA, ERROR Y VACÍO */
.detalle-estado-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 14px;
  padding: 60px 24px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  gap: 12px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.spinner-institutional {
  width: 44px;
  height: 44px;
  border: 3px solid #E2E8F0;
  border-top-color: #1E40AF;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  margin-bottom: 8px;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.estado-titulo {
  font-size: 16px;
  font-weight: 700;
  color: #0F172A;
  margin: 0;
}

.estado-sub {
  font-size: 13px;
  color: #64748B;
  max-width: 480px;
  margin: 0;
  line-height: 1.5;
}

.estado-acciones {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 12px;
}

.btn-retry {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #1E40AF;
  color: #FFFFFF;
  border: none;
  font-size: 13px;
  font-weight: 600;
  padding: 9px 18px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-retry:hover {
  background: #1D4ED8;
}

.btn-volver-alt {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #F8FAFC;
  color: #334155;
  border: 1px solid #CBD5E1;
  font-size: 13px;
  font-weight: 600;
  padding: 9px 18px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-volver-alt:hover {
  background: #F1F5F9;
  border-color: #94A3B8;
  color: #0F172A;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(6px); }
  to { opacity: 1; transform: translateY(0); }
}

/* TOPBAR */
.detalle-topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.btn-volver {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #FFFFFF;
  border: 1px solid #CBD5E1;
  color: #1E293B;
  font-size: 13px;
  font-weight: 600;
  padding: 8px 16px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-volver:hover {
  background: #F8FAFC;
  border-color: #94A3B8;
  color: #0F172A;
}

.btn-editar-oferta {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #FFFFFF;
  border: 1px solid #BFDBFE;
  color: #1E40AF;
  font-size: 13px;
  font-weight: 600;
  padding: 8px 16px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-editar-oferta:hover {
  background: #EFF6FF;
  border-color: #93C5FD;
}

/* ENCABEZADO DEL CURSO */
.curso-header-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 14px;
  padding: 24px 28px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.curso-header-left {
  display: flex;
  align-items: flex-start;
  gap: 20px;
  flex: 1;
}

.curso-avatar-box {
  width: 56px;
  height: 56px;
  border-radius: 12px;
  background: #EFF6FF;
  color: #1E40AF;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.curso-title-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.curso-badges-row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
}

.badge {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  padding: 3px 10px;
  border-radius: 6px;
  letter-spacing: 0.3px;
}

.badge-cat {
  background: #EFF6FF;
  color: #1E40AF;
}

.badge-area {
  background: #F1F5F9;
  color: #475569;
}

.badge-presencial {
  background: #ECFDF5;
  color: #065F46;
}

.badge-virtual {
  background: #F5F3FF;
  color: #5B21B6;
}

.badge-periodo {
  background: #FEF3C7;
  color: #92400E;
}

.curso-main-title {
  font-size: 22px;
  font-weight: 800;
  color: #0F172A;
  margin: 0;
  line-height: 1.25;
}

.curso-description {
  font-size: 13px;
  color: #64748B;
  margin: 0;
  max-width: 720px;
  line-height: 1.5;
}

/* ESTADO DE VIABILIDAD CARD */
.viabilidad-status-card {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px 20px;
  border-radius: 12px;
  border: 1px solid;
  min-width: 280px;
}

.viabilidad-status-card.viabilidad-ok {
  background: #F0FDF4;
  border-color: #BBF7D0;
}

.viabilidad-status-card.viabilidad-pending {
  background: #FFFBEB;
  border-color: #FDE68A;
}

.viabilidad-icon {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.viabilidad-ok .viabilidad-icon {
  background: #DCFCE7;
  color: #16A34A;
}

.viabilidad-pending .viabilidad-icon {
  background: #FEF3C7;
  color: #D97706;
}

.viabilidad-info {
  display: flex;
  flex-direction: column;
}

.viabilidad-label {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  color: #64748B;
  letter-spacing: 0.3px;
}

.viabilidad-val {
  font-size: 14px;
  font-weight: 800;
}

.viabilidad-ok .viabilidad-val {
  color: #15803D;
}

.viabilidad-pending .viabilidad-val {
  color: #B45309;
}

.viabilidad-sub {
  font-size: 11px;
  color: #64748B;
}

/* SEGMENTOS DE INFORMACIÓN */
.segmentos-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 18px;
}

.segmento-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 12px;
  padding: 18px 20px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
  display: flex;
  flex-direction: column;
}

.segmento-card.segmento-wide {
  grid-column: span 2;
}

.header-left-title {
  display: flex;
  align-items: center;
  gap: 8px;
}

.segmento-badge {
  font-size: 11px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 9999px;
  margin-left: auto;
  white-space: nowrap;
}

.segmento-badge.badge-ok {
  background: #DCFCE7;
  color: #15803D;
  border: 1px solid #BBF7D0;
}

.segmento-badge.badge-warning {
  background: #FEF3C7;
  color: #B45309;
  border: 1px solid #FDE68A;
}

.segmento-badge.badge-neutral {
  background: #F1F5F9;
  color: #475569;
  border: 1px solid #E2E8F0;
}

.modular-detail-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}

.modular-detail-table th {
  background: #F8FAFC;
  color: #64748B;
  font-weight: 700;
  padding: 6px 10px;
  text-align: left;
  border-bottom: 1px solid #E2E8F0;
  font-size: 11px;
  text-transform: uppercase;
}

.modular-detail-table td {
  padding: 8px 10px;
  border-bottom: 1px solid #F1F5F9;
  color: #334155;
  vertical-align: middle;
}

.modular-detail-table tfoot td {
  background: #F8FAFC;
  border-top: 1px solid #E2E8F0;
  padding: 8px 10px;
}

.doc-name {
  display: block;
  font-weight: 700;
  color: #0F172A;
}

.doc-sub {
  display: block;
  font-size: 10.5px;
  color: #64748B;
}

.area-materia-tag {
  display: inline-block;
  background: #F1F5F9;
  color: #334155;
  font-size: 11px;
  font-weight: 600;
  padding: 2px 7px;
  border-radius: 4px;
  border: 1px solid #E2E8F0;
}

.border-top-soft {
  border-top: 1px solid #F1F5F9;
  padding-top: 8px;
  margin-top: 2px;
}

.highlight-row {
  background: #FFF1F2;
  padding: 6px 10px;
  border-radius: 6px;
  border: 1px solid #FFE4E6;
}

.segmento-header {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 14px;
  padding-bottom: 10px;
  border-bottom: 1px solid #F1F5F9;
}

.segmento-header h3 {
  font-size: 13px;
  font-weight: 700;
  color: #334155;
  margin: 0;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.segmento-body {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.info-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 12.5px;
}

.info-label {
  color: #64748B;
}

.info-value {
  font-weight: 600;
  color: #1E293B;
  text-align: right;
}

.badge-dias {
  font-size: 11px;
  font-weight: 700;
  padding: 1px 6px;
  border-radius: 4px;
  margin-left: 4px;
}

.dias-urgente {
  background: #FEE2E2;
  color: #DC2626;
}

.dias-normal {
  background: #EFF6FF;
  color: #2563EB;
}

/* ENCABEZADO DE GRÁFICOS */
.seccion-graficos-header {
  margin-top: 8px;
}

.titulo-graficos h3 {
  font-size: 16px;
  font-weight: 800;
  color: #0F172A;
  margin: 0 0 4px 0;
}

.titulo-graficos p {
  font-size: 13px;
  color: #64748B;
  margin: 0;
}

/* GRID DE LOS 4 GRÁFICOS CIRCULARES */
.graficos-circulares-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 20px;
}

.chart-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 14px;
  padding: 22px 24px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.chart-card-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  border-bottom: 1px solid #F1F5F9;
  padding-bottom: 12px;
}

.chart-title-wrap {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.chart-kicker {
  font-size: 11px;
  font-weight: 700;
  color: #94A3B8;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.chart-name {
  font-size: 15px;
  font-weight: 800;
  color: #0F172A;
  margin: 0;
}

.pill-meta {
  font-size: 11.5px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 6px;
}

.meta-cumplida {
  background: #DCFCE7;
  color: #15803D;
}

.meta-pendiente {
  background: #FEF3C7;
  color: #B45309;
}

.meta-neutral {
  background: #F1F5F9;
  color: #475569;
}

/* CUERPO DEL DONUT Y LEYENDA */
.chart-body-donut {
  display: flex;
  align-items: center;
  gap: 28px;
  min-height: 180px;
}

.donut-svg-wrapper {
  position: relative;
  width: 170px;
  height: 170px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
}

.donut-svg {
  width: 100%;
  height: 100%;
}

.donut-segment {
  transition: stroke-dasharray 0.4s ease, stroke-dashoffset 0.4s ease;
}

.donut-center-info {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  pointer-events: none;
  text-align: center;
}

.donut-big-val {
  font-size: 24px;
  font-weight: 800;
  color: #0F172A;
  line-height: 1.1;
}

.donut-sub-label {
  font-size: 11px;
  font-weight: 600;
  color: #64748B;
  margin-top: 2px;
}

.donut-caption-tag {
  font-size: 10px;
  font-weight: 700;
  color: #1E40AF;
  margin-top: 3px;
  background: #EFF6FF;
  padding: 1px 6px;
  border-radius: 4px;
}

/* LEYENDA */
.chart-legend {
  display: flex;
  flex-direction: column;
  gap: 10px;
  flex: 1;
}

.legend-scrollable {
  max-height: 170px;
  overflow-y: auto;
  padding-right: 4px;
}

.legend-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12.5px;
}

.legend-color-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
}

.legend-label {
  color: #475569;
  flex: 1;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.legend-value {
  color: #0F172A;
  font-weight: 700;
}

.legend-pct {
  color: #94A3B8;
  font-size: 11px;
  font-weight: 600;
  width: 44px;
  text-align: right;
}

.chart-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  width: 100%;
  text-align: center;
  color: #94A3B8;
  padding: 30px;
  gap: 10px;
}

.chart-empty-state p {
  margin: 0;
  font-size: 13px;
}

/* PARTICIPANTES LISTADO */
.participantes-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 14px;
  padding: 22px 24px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.participantes-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
  padding-bottom: 12px;
  border-bottom: 1px solid #F1F5F9;
}

.participantes-title {
  font-size: 16px;
  font-weight: 800;
  color: #0F172A;
  margin: 0 0 2px 0;
}

.participantes-sub {
  font-size: 12.5px;
  color: #64748B;
  margin: 0;
}

.badge-total-participantes {
  font-size: 12px;
  font-weight: 700;
  background: #EFF6FF;
  color: #1E40AF;
  padding: 4px 12px;
  border-radius: 20px;
}

/* TABLA DE PARTICIPANTES */
.table-responsive {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.data-table th {
  background: #F8FAFC;
  padding: 10px 14px;
  font-size: 11.5px;
  font-weight: 700;
  color: #64748B;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  border-bottom: 1px solid #E2E8F0;
}

.data-table td {
  padding: 12px 14px;
  font-size: 13px;
  border-bottom: 1px solid #F1F5F9;
  color: #1E293B;
  vertical-align: middle;
}

.data-table tr.clickable-row {
  cursor: pointer;
  transition: all 0.15s ease;
}

.data-table tr.clickable-row:hover td {
  background: #F8FAFC;
}

.user-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}

.user-avatar-mini {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: #FFF1F2;
  color: #C20E1A;
  border: 1px solid #FECDD3;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 12.5px;
  flex-shrink: 0;
}

.user-name {
  display: block;
  font-weight: 700;
  color: #0F172A;
}

.user-sub {
  display: block;
  font-size: 11px;
  color: #94A3B8;
}

.chip-perfil {
  display: inline-block;
  font-size: 0.75rem;
  font-weight: 600;
  padding: 0.25rem 0.65rem;
  border-radius: 6px;
  white-space: nowrap;
}

.perfil-estudiante {
  background: #EEF2FF;
  color: #4F46E5;
  border: 1px solid #C7D2FE;
}

.perfil-egresado {
  background: #F0F9FF;
  color: #0284C7;
  border: 1px solid #BAE6FD;
}

.perfil-externo {
  background: #ECFDF5;
  color: #059669;
  border: 1px solid #A7F3D0;
}

.monto-pagado-cell {
  font-weight: 700;
  color: #0F172A;
  font-size: 12.5px;
  white-space: nowrap;
}

.monto-deuda-cell {
  font-weight: 700;
  font-size: 12.5px;
  white-space: nowrap;
}

.monto-deuda-cell.deuda-pendiente {
  color: #B45309;
  background: #FEF3C7;
  padding: 2px 8px;
  border-radius: 6px;
  display: inline-block;
}

.monto-deuda-cell.deuda-cero {
  color: #64748B;
}

.chip-ciudad {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  background: #F1F5F9;
  color: #334155;
  font-size: 11.5px;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 6px;
}

.chip-estado-inscripcion {
  display: inline-block;
  background: #DCFCE7;
  color: #166534;
  font-size: 11px;
  font-weight: 700;
  padding: 3px 9px;
  border-radius: 6px;
}

.chip-estado-inscripcion.estado-inscrito {
  background: #DCFCE7;
  color: #166534;
}

.chip-estado-inscripcion.estado-pendiente {
  background: #FEF3C7;
  color: #B45309;
}

.chip-estado-inscripcion.estado-devuelta {
  background: #FFEDD5;
  color: #C2410C;
}

.chip-estado-inscripcion.estado-rechazada {
  background: #FEE2E2;
  color: #B91C1C;
}

.fecha-texto {
  font-size: 12px;
  color: #64748B;
}

.empty-row {
  text-align: center;
  color: #94A3B8;
  padding: 24px;
}

/* UTILIDADES */
.text-primary { color: #1E40AF; }
.text-success { color: #15803D; }
.text-danger { color: #DC2626; }
.text-muted { color: #94A3B8; }

.icon-svg {
  width: 18px;
  height: 18px;
  stroke: currentColor;
  stroke-width: 2;
  fill: none;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.icon-xs { width: 13px; height: 13px; }
.icon-sm { width: 16px; height: 16px; }
.icon-lg { width: 24px; height: 24px; }
.icon-xl { width: 28px; height: 28px; }

@media (max-width: 1100px) {
  .segmentos-grid {
    grid-template-columns: 1fr;
  }
  .segmento-card.segmento-wide {
    grid-column: span 1;
  }
  .graficos-circulares-grid {
    grid-template-columns: 1fr;
  }
  .curso-header-card {
    flex-direction: column;
    align-items: stretch;
  }
}

/* Descuentos Institucionales Mini Stats */
.descuentos-metricas-mini {
  margin-top: 14px;
  padding-top: 12px;
  border-top: 1px dashed #CBD5E1;
  display: flex;
  flex-direction: column;
  gap: 6px;
  background: #F8FAFC;
  padding: 10px 14px;
  border-radius: 8px;
}

.mini-stat-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 0.8rem;
}

.mini-stat-lbl {
  color: #64748B;
  font-weight: 600;
}

.badge-modalidad-mini {
  font-size: 11px;
  font-weight: 700;
  color: #0284C7;
  background: #E0F2FE;
  padding: 2px 8px;
  border-radius: 9999px;
}

/* Botones de Exportación a Excel */
.btn-exportar-excel {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  background: #166534;
  color: #FFFFFF;
  border: 1px solid #15803D;
  border-radius: 8px;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

.btn-exportar-excel:hover:not(:disabled) {
  background: #14532D;
  border-color: #14532D;
  box-shadow: 0 4px 6px -1px rgba(22, 101, 52, 0.25);
  transform: translateY(-1px);
}

.btn-exportar-excel:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.btn-exportar-excel-alt {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 14px;
  background: #F0FDF4;
  color: #166534;
  border: 1px solid #BBF7D0;
  border-radius: 6px;
  font-size: 0.8125rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-exportar-excel-alt:hover:not(:disabled) {
  background: #DCFCE7;
  border-color: #86EFAC;
}

.btn-exportar-excel-alt:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.participantes-header-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.spinner-sm {
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255, 255, 255, 0.35);
  border-top-color: #FFFFFF;
  border-radius: 50%;
  animation: spin-excel 0.7s linear infinite;
}

.spinner-micro {
  width: 12px;
  height: 12px;
  border: 2px solid rgba(22, 101, 52, 0.3);
  border-top-color: #166534;
  border-radius: 50%;
  animation: spin-excel 0.7s linear infinite;
}

@keyframes spin-excel {
  to { transform: rotate(360deg); }
}
</style>
