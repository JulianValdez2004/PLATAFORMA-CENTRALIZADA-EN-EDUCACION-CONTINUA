<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth'
import apiClient from '../../services/api'
import { suscribirTiempoReal } from '../../services/realtime'

const router = useRouter()
const authStore = useAuthStore()

// Filtros de Cabecera
const periodosDisponibles = ref([])
const filtroPeriodo = ref('')
const busquedaCurso = ref('')

// Métricas de Resumen Reactivas en Tiempo Real
const metricas = ref({
  cursosActivos: 0,
  totalAspirantes: 0,
  recaudoPeriodo: 0,
  pagoDocentes: 0,
  dineroDevuelto: 0,
  totalCupos: 0,
  cuposDisponibles: 0,
})

function formatoMoneda(valor) {
  if (valor === undefined || valor === null || isNaN(valor)) return '$ 0'
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    maximumFractionDigits: 0,
  }).format(valor)
}

// Lista de Operación por Curso
const listaCursos = ref([
  {
    id: 1,
    codigo: 'CUR-001',
    nombre: 'Fundamentos de programación',
    modalidad: 'Virtual',
    cupos: 35,
    inscritos: 18,
    pagos: 18,
    porcentaje: 51,
    estadoClase: 'activo',
    estadoTexto: 'En curso',
  },
  {
    id: 2,
    codigo: 'CUR-002',
    nombre: 'Gestión de proyectos',
    modalidad: 'Presencial',
    cupos: 30,
    inscritos: 14,
    pagos: 14,
    porcentaje: 47,
    estadoClase: 'activo',
    estadoTexto: 'En curso',
  },
  {
    id: 3,
    codigo: 'CUR-003',
    nombre: 'Diseño de experiencias UX',
    modalidad: 'Virtual',
    cupos: 40,
    inscritos: 8,
    pagos: 8,
    porcentaje: 20,
    estadoClase: 'proximo',
    estadoTexto: 'Por iniciar',
  },
  {
    id: 4,
    codigo: 'CUR-004',
    nombre: 'Marketing digital',
    modalidad: 'Presencial',
    cupos: 25,
    inscritos: 6,
    pagos: 6,
    porcentaje: 24,
    estadoClase: 'proximo',
    estadoTexto: 'Por iniciar',
  },
  {
    id: 5,
    codigo: 'CUR-005',
    nombre: 'Análisis de datos',
    modalidad: 'Virtual',
    cupos: 35,
    inscritos: 16,
    pagos: 16,
    porcentaje: 46,
    estadoClase: 'activo',
    estadoTexto: 'En curso',
  },
  {
    id: 6,
    codigo: 'CUR-006',
    nombre: 'Comunicación efectiva',
    modalidad: 'Presencial',
    cupos: 25,
    inscritos: 5,
    pagos: 5,
    porcentaje: 20,
    estadoClase: 'proximo',
    estadoTexto: 'Por iniciar',
  },
])

const graficos = ref({
  recaudacion_cursos: [],
  ciudades: [],
  distribucion_aspirantes: {
    estudiantes: 0,
    egresados: 0,
    externos: 0,
    total: 0,
    total_descuentos: 0,
  },
})

function formatoMonedaCompacta(val) {
  const num = Number(val || 0)
  if (num >= 1000000) return `$${(num / 1000000).toFixed(1)}M`
  if (num >= 1000) return `$${Math.round(num / 1000)}K`
  return formatoMoneda(num)
}

const graficoComparativoCursos = computed(() => {
  const lista = graficos.value.recaudacion_cursos || []
  const maxVal = lista.reduce((max, c) => {
    return Math.max(max, Number(c.recaudo_confirmado || 0), Number(c.costo_operativo || 0), Number(c.meta_minima || 0))
  }, 1)
  return lista.map((c) => ({
    ...c,
    pctRecaudo: Math.min(100, Math.round((Number(c.recaudo_confirmado || 0) / maxVal) * 100)),
    pctCosto: Math.min(100, Math.round((Number(c.costo_operativo || 0) / maxVal) * 100)),
    pctMeta: Math.min(100, Math.round((Number(c.meta_minima || 0) / maxVal) * 100)),
  }))
})

const RADIO_DONUT = 64
const CIRCUNFERENCIA_DONUT = 2 * Math.PI * RADIO_DONUT

const graficoTiposAspirante = computed(() => {
  const dist = graficos.value.distribucion_aspirantes || { estudiantes: 0, egresados: 0, externos: 0, total: 0, total_descuentos: 0 }
  const total = Number(dist.total || 0)
  const items = [
    { etiqueta: 'Estudiantes Univalle', valor: Number(dist.estudiantes || 0), color: '#4F46E5' },
    { etiqueta: 'Egresados Univalle', valor: Number(dist.egresados || 0), color: '#0284C7' },
    { etiqueta: 'Externos / General', valor: Number(dist.externos || 0), color: '#059669' },
  ]
  let acumulado = 0
  const segmentos = items.map((item) => {
    const pct = total > 0 ? Math.round((item.valor / total) * 100) : 0
    const longitud = total > 0 ? (item.valor / total) * CIRCUNFERENCIA_DONUT : 0
    const dasharray = `${longitud} ${CIRCUNFERENCIA_DONUT}`
    const dashoffset = -acumulado
    acumulado += longitud
    return { ...item, pct, dasharray, dashoffset }
  })
  return {
    total,
    totalDescuentos: Number(dist.total_descuentos || 0),
    segmentos,
  }
})

const paletaCiudades = ['#C20E1A', '#1E40AF', '#0D9488', '#0284C7', '#6366F1', '#D97706', '#64748B']

const graficoCiudades = computed(() => {
  const raw = graficos.value.ciudades || []
  const total = raw.reduce((acc, item) => acc + Number(item.cantidad || 0), 0)
  let acumulado = 0
  const segmentos = raw.map((item, idx) => {
    const valor = Number(item.cantidad || 0)
    const pct = total > 0 ? Math.round((valor / total) * 100) : 0
    const longitud = total > 0 ? (valor / total) * CIRCUNFERENCIA_DONUT : 0
    const dasharray = `${longitud} ${CIRCUNFERENCIA_DONUT}`
    const dashoffset = -acumulado
    acumulado += longitud
    return {
      etiqueta: item.ciudad || 'No especificada',
      valor,
      pct,
      color: paletaCiudades[idx % paletaCiudades.length],
      dasharray,
      dashoffset,
    }
  })

  return {
    total,
    cantidadCiudades: raw.length,
    segmentos,
  }
})

// Cargar métricas reales desde la API
async function cargarMetricasResumen() {
  try {
    const res = await apiClient.get('/admin/resumen/metricas', {
      params: { periodo: filtroPeriodo.value }
    })
    if (res.data && res.data.periodos) {
      periodosDisponibles.value = res.data.periodos
      if (!filtroPeriodo.value && res.data.periodo) {
        filtroPeriodo.value = res.data.periodo
      }
    }
    if (res.data && res.data.metricas) {
      const m = res.data.metricas
      metricas.value.cursosActivos = m.cursos_activos
      metricas.value.totalAspirantes = m.total_aspirantes
      metricas.value.recaudoPeriodo = m.recaudo_periodo
      metricas.value.pagoDocentes = m.pago_docentes
      metricas.value.costosAdicionales = m.costos_adicionales ?? 0
      metricas.value.dineroDevuelto = m.dinero_devuelto ?? 0
      metricas.value.totalCupos = m.total_cupos
      metricas.value.cuposDisponibles = m.cupos_disponibles
    }
    if (res.data && Array.isArray(res.data.cursos)) {
      listaCursos.value = res.data.cursos
    }
    if (res.data && res.data.graficos) {
      graficos.value = res.data.graficos
    }
  } catch (err) {
    console.warn('Error cargando métricas de resumen en vivo:', err)
  }
}

watch(filtroPeriodo, () => {
  cargarMetricasResumen()
})

// Filtro de cursos
const cursosFiltrados = computed(() => {
  let resultado = listaCursos.value
  if (busquedaCurso.value.trim()) {
    const q = busquedaCurso.value.toLowerCase().trim()
    resultado = resultado.filter(
      (c) => c.nombre.toLowerCase().includes(q) || c.codigo.toLowerCase().includes(q)
    )
  }
  return resultado
})

function irAPrograma(cursoId) {
  router.push(`/admin/programas/${cursoId}`)
}

async function descargarExcelDesdeApi(url, fallbackFilename) {
  try {
    const response = await apiClient.get(url, {
      responseType: 'blob',
      headers: {
        Accept: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
      },
    })

    let filename = fallbackFilename
    const disposition = response.headers?.['content-disposition'] || response.headers?.['Content-Disposition'] || ''
    if (disposition && disposition.includes('filename=')) {
      const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/)
      if (match && match[1]) {
        filename = match[1].replace(/['"]/g, '').trim()
      }
    }

    const blob = new Blob([response.data], {
      type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    })
    const blobUrl = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = blobUrl
    a.download = filename
    document.body.appendChild(a)
    a.click()
    a.remove()
    window.URL.revokeObjectURL(blobUrl)
  } catch (err) {
    console.error('Error descargando Excel:', err)
    alert('No fue posible descargar el archivo Excel.')
  }
}

function exportarReporteGeneral() {
  const periodo = encodeURIComponent(filtroPeriodo.value || 'todos')
  descargarExcelDesdeApi(
    `/admin/reportes/consolidado-periodo?periodo=${periodo}`,
    `Consolidado_SIA_${filtroPeriodo.value || 'Todos'}.xlsx`
  )
}

function exportarCursosExcel() {
  const periodo = encodeURIComponent(filtroPeriodo.value || 'todos')
  descargarExcelDesdeApi(
    `/admin/reportes/metricas-cursos?periodo=${periodo}`,
    `Metricas_Cursos_SIA_${filtroPeriodo.value || 'Todos'}.xlsx`
  )
}

let desuscribirRealtime = null

onMounted(() => {
  cargarMetricasResumen()
  // Escuchar eventos en tiempo real
  desuscribirRealtime = suscribirTiempoReal(() => {
    cargarMetricasResumen()
  })
})

onUnmounted(() => {
  if (desuscribirRealtime) desuscribirRealtime()
})
</script>

<template>
  <div class="resumen-section-wrapper">
    <!-- 1. RESUMEN INSTITUCIONAL Y FILTROS -->
    <section class="overview-header-row">
      <div class="presentation-block">
        <h2 class="overview-main-title">Resumen institucional</h2>
        <p class="overview-description">
          Seguimiento de demanda, ocupación y recaudo de la oferta de educación continua en tiempo real (Seccional Palmira).
        </p>
      </div>

      <!-- Filtros de Cabecera -->
      <div class="filters-toolbar">
        <div class="filter-group">
          <label for="filtro-periodo" class="filter-field-label">Periodo</label>
          <div class="select-field-box">
            <svg class="select-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
              <line x1="16" y1="2" x2="16" y2="6" />
              <line x1="8" y1="2" x2="8" y2="6" />
              <line x1="3" y1="10" x2="21" y2="10" />
            </svg>
            <select id="filtro-periodo" v-model="filtroPeriodo" class="header-select">
              <option v-for="p in periodosDisponibles" :key="p.id" :value="p.codigo">
                {{ p.codigo }}
              </option>
            </select>
          </div>
        </div>

        <button
          type="button"
          class="btn-download-report"
          @click="exportarReporteGeneral"
          title="Descargar reporte consolidado"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
            <polyline points="7 10 12 15 17 10" />
            <line x1="12" y1="15" x2="12" y2="3" />
          </svg>
        </button>
      </div>
    </section>

    <!-- 2. INDICADORES RESUMEN (ESTILO ESTANDARIZADO ASPIRANTES) -->
    <div class="metricas-grid">
      <!-- Card 1: Cursos Activos -->
      <div v-if="authStore.tienePermiso('programas')" class="metric-card">
        <div class="metric-icon-box icon-red">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
            <path d="m9 9.5 2 2 4-4" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Cursos Activos</span>
          <strong class="metric-val">{{ metricas.cursosActivos }}</strong>
          <span class="metric-sub">Seccional Palmira en periodo {{ filtroPeriodo }}</span>
        </div>
      </div>

      <!-- Card 2: Recaudo por Periodo -->
      <div v-if="!authStore.isMonitor" class="metric-card">
        <div class="metric-icon-box icon-emerald">
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="1" x2="12" y2="23" />
            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Recaudo por periodo</span>
          <strong class="metric-val">{{ formatoMoneda(metricas.recaudoPeriodo) }}</strong>
          <span class="metric-sub">Pagos verificados en programas finalizados ({{ filtroPeriodo }})</span>
        </div>
      </div>

      <!-- Card 3: Pago a Docentes -->
      <div v-if="authStore.tienePermiso('docentes')" class="metric-card">
        <div class="metric-icon-box icon-amber">
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
            <path d="M6 12v5c3 3 9 3 12 0v-5" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Pago a docentes</span>
          <strong class="metric-val">{{ formatoMoneda(metricas.pagoDocentes) }}</strong>
          <span class="metric-sub">Honorarios en programas finalizados ({{ filtroPeriodo }})</span>
        </div>
      </div>

      <!-- Card 4: Costos Adicionales (incluye 5% imprevistos) -->
      <div v-if="!authStore.isMonitor" class="metric-card">
        <div class="metric-icon-box icon-blue">
          <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
            <polyline points="14 2 14 8 20 8" />
            <line x1="16" y1="13" x2="8" y2="13" />
            <line x1="16" y1="17" x2="8" y2="17" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Costos adicionales</span>
          <strong class="metric-val">{{ formatoMoneda(metricas.costosAdicionales) }}</strong>
          <span class="metric-sub">Gastos operativos + 5% imprevistos en finalizados ({{ filtroPeriodo }})</span>
        </div>
      </div>
    </div>

    <!-- 2.5 ANALÍTICA VISUAL DEL PERIODO (GRÁFICAS DEL PERIODO) -->
    <div v-if="authStore.tienePermiso('programas')" class="analytics-section">
      <!-- Fila 1 (Ancho completo): Recaudación vs Meta y Costo Operativo por Curso -->
      <article v-if="!authStore.isMonitor" class="analytics-card">
        <header class="analytics-card-header">
          <div>
            <h3 class="analytics-title">Recaudación vs. Meta y Costo Operativo por Curso</h3>
            <p class="analytics-sub">Comparativo horizontal en periodo {{ filtroPeriodo }}</p>
          </div>
          <div class="comp-legend-inline">
            <span class="leg-dot"><i style="background:#059669"></i> Recaudo Confirmado</span>
            <span class="leg-dot"><i style="background:#dc2626"></i> Costo Operativo</span>
            <span class="leg-dot"><i style="background:#0284c7"></i> Meta Mínima</span>
          </div>
        </header>

        <div v-if="graficoComparativoCursos.length === 0" class="analytics-empty">
          No hay programas registrados en el periodo {{ filtroPeriodo }}.
        </div>
        <div v-else class="comp-bars-list">
          <div v-for="c in graficoComparativoCursos" :key="c.id" class="comp-course-row" @click="irAPrograma(c.id)">
            <div class="comp-course-head">
              <strong class="comp-course-name">{{ c.nombre }}</strong>
              <span class="comp-course-vals">
                Recaudado: <b>{{ formatoMoneda(c.recaudo_confirmado) }}</b> · Costo Op.: {{ formatoMoneda(c.costo_operativo) }} · Meta: {{ formatoMoneda(c.meta_minima) }}
              </span>
            </div>
            <div class="comp-bars-stack">
              <div class="comp-track"><div class="comp-fill fill-recaudo" :style="{ width: c.pctRecaudo + '%' }"></div></div>
              <div class="comp-track"><div class="comp-fill fill-costo" :style="{ width: c.pctCosto + '%' }"></div></div>
              <div class="comp-track"><div class="comp-fill fill-meta" :style="{ width: c.pctMeta + '%' }"></div></div>
            </div>
          </div>
        </div>
      </article>

      <!-- Fila 2 (2 columnas): Tipo de Aspirante + Ciudades -->
      <div class="analytics-row-2col">
        <!-- Gráfica 4: Distribución por Tipo de Aspirante y Descuentos -->
        <article class="analytics-card">
          <header class="analytics-card-header">
            <div>
              <h3 class="analytics-title">Distribución por Tipo de Aspirante</h3>
              <p class="analytics-sub">Inscritos y descuentos en periodo {{ filtroPeriodo }}</p>
            </div>
            <span v-if="!authStore.isMonitor" class="descuentos-pill">
              Descuentos: {{ formatoMoneda(graficoTiposAspirante.totalDescuentos) }}
            </span>
          </header>

          <div v-if="graficoTiposAspirante.total === 0" class="analytics-empty">
            No hay inscripciones activas en el periodo {{ filtroPeriodo }}.
          </div>
          <div v-else class="donut-resumen-wrap">
            <div class="donut-svg-box">
              <svg viewBox="0 0 180 180" class="donut-svg">
                <circle cx="90" cy="90" r="64" fill="transparent" stroke="#f1f5f9" stroke-width="22" />
                <circle
                  v-for="(seg, idx) in graficoTiposAspirante.segmentos"
                  :key="idx"
                  cx="90"
                  cy="90"
                  r="64"
                  fill="transparent"
                  :stroke="seg.color"
                  stroke-width="22"
                  :stroke-dasharray="seg.dasharray"
                  :stroke-dashoffset="seg.dashoffset"
                  transform="rotate(-90 90 90)"
                />
              </svg>
              <div class="donut-center">
                <strong>{{ graficoTiposAspirante.total }}</strong>
                <span>Inscritos</span>
              </div>
            </div>

            <div class="donut-legend-list">
              <div v-for="(seg, idx) in graficoTiposAspirante.segmentos" :key="idx" class="donut-legend-row">
                <span class="donut-dot" :style="{ backgroundColor: seg.color }"></span>
                <span class="donut-lbl">{{ seg.etiqueta }}</span>
                <strong class="donut-val">{{ seg.valor }} ({{ seg.pct }}%)</strong>
              </div>
            </div>
          </div>
        </article>

        <!-- Gráfica 5: Procedencia por Ciudades de los Aspirantes -->
        <article class="analytics-card">
          <header class="analytics-card-header">
            <div>
              <h3 class="analytics-title">Ciudades de los Aspirantes</h3>
              <p class="analytics-sub">Procedencia geográfica en periodo {{ filtroPeriodo }}</p>
            </div>
            <span class="descuentos-pill" style="background:#f1f5f9;color:#334155;border-color:#cbd5e1;">
              {{ graficoCiudades.cantidadCiudades }} ciudades
            </span>
          </header>

          <div v-if="graficoCiudades.total === 0" class="analytics-empty">
            No hay ciudades registradas en el periodo {{ filtroPeriodo }}.
          </div>
          <div v-else class="donut-resumen-wrap">
            <div class="donut-svg-box">
              <svg viewBox="0 0 180 180" class="donut-svg">
                <circle cx="90" cy="90" r="64" fill="transparent" stroke="#f1f5f9" stroke-width="22" />
                <circle
                  v-for="(seg, idx) in graficoCiudades.segmentos"
                  :key="idx"
                  cx="90"
                  cy="90"
                  r="64"
                  fill="transparent"
                  :stroke="seg.color"
                  stroke-width="22"
                  :stroke-dasharray="seg.dasharray"
                  :stroke-dashoffset="seg.dashoffset"
                  transform="rotate(-90 90 90)"
                />
              </svg>
              <div class="donut-center">
                <strong>{{ graficoCiudades.total }}</strong>
                <span>Aspirantes</span>
              </div>
            </div>

            <div class="donut-legend-list" style="max-height: 155px; overflow-y: auto;">
              <div v-for="(seg, idx) in graficoCiudades.segmentos" :key="idx" class="donut-legend-row">
                <span class="donut-dot" :style="{ backgroundColor: seg.color }"></span>
                <span class="donut-lbl">{{ seg.etiqueta }}</span>
                <strong class="donut-val">{{ seg.valor }} ({{ seg.pct }}%)</strong>
              </div>
            </div>
          </div>
        </article>
      </div>
    </div>

    <!-- 3. TABLA DE OPERACIÓN POR CURSO CON NAVEGACIÓN DIRECTA -->
    <section v-if="authStore.tienePermiso('programas')" class="courses-table-card" aria-label="Operación consolidada por curso">
      <div class="table-card-header">
        <div class="table-titles">
          <h3 class="table-main-title">Operación por curso</h3>
          <p class="table-subtext">Haz clic en cualquier programa para acceder a sus 4 gráficos circulares y métricas segmentadas.</p>
        </div>

        <div class="table-actions-toolbar">
          <div class="search-input-box">
            <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
              v-model="busquedaCurso"
              type="text"
              placeholder="Buscar curso o código…"
              class="input-search-course"
            />
          </div>

          <button
            type="button"
            class="btn-export-excel"
            @click="exportarCursosExcel"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
              <path d="M14 2v4a2 2 0 0 0 2 2h4" />
              <path d="M8 13h2" />
              <path d="M14 13h2" />
              <path d="M8 17h2" />
              <path d="M14 17h2" />
            </svg>
            <span>Exportar</span>
          </button>
        </div>
      </div>

      <!-- Cabeceras de Columna -->
      <div class="table-column-headers">
        <span class="col-header col-curso">CURSO / MODALIDAD</span>
        <span class="col-header col-cupos">CUPOS</span>
        <span class="col-header col-inscritos">INSCRITOS</span>
        <span class="col-header col-pagos">PAGOS</span>
        <span class="col-header col-ocupacion">OCUPACIÓN</span>
        <span class="col-header col-estado">ESTADO</span>
        <span class="col-header col-acciones">ACCIONES</span>
      </div>

      <!-- Filas de Datos -->
      <div class="table-rows-container">
        <div
          v-for="curso in cursosFiltrados"
          :key="curso.id"
          class="course-data-row clickable-row"
          @click="irAPrograma(curso.id)"
          title="Ver detalle completo y gráficos de este programa"
        >
          <!-- Identificación del Curso -->
          <div class="col-cell col-curso">
            <span class="course-name-text">{{ curso.nombre }}</span>
            <span class="course-meta-text">{{ curso.codigo }} · {{ curso.modalidad }}</span>
          </div>

          <!-- Cupos -->
          <div class="col-cell col-cupos text-center">
            <span class="numeric-val val-cupos">{{ curso.cupos }}</span>
          </div>

          <!-- Inscritos -->
          <div class="col-cell col-inscritos text-center">
            <span class="numeric-val val-inscritos">{{ curso.inscritos }}</span>
          </div>

          <!-- Pagos -->
          <div class="col-cell col-pagos text-center">
            <span class="numeric-val val-pagos">{{ curso.pagos }}</span>
          </div>

          <!-- Ocupación -->
          <div class="col-cell col-ocupacion">
            <div class="occupancy-stats">
              <span class="occupancy-pct" :class="{ 'text-danger': curso.porcentaje >= 90 }">
                {{ curso.porcentaje }}%
              </span>
              <span class="occupancy-disp">
                {{ curso.cupos - curso.inscritos }} disp.
              </span>
            </div>
            <div class="occupancy-track">
              <div
                class="occupancy-bar"
                :class="{ 'bar-danger': curso.porcentaje >= 90, 'bar-primary': curso.porcentaje < 90 }"
                :style="{ width: curso.porcentaje + '%' }"
              ></div>
            </div>
          </div>

          <!-- Estado -->
          <div class="col-cell col-estado text-center">
            <span
              class="status-chip"
              :class="'chip-' + curso.estadoClase"
            >
              {{ curso.estadoTexto }}
            </span>
          </div>

          <!-- Acciones -->
          <div class="col-cell col-acciones" @click.stop>
            <button
              type="button"
              class="btn-row-action"
              @click.stop="irAPrograma(curso.id)"
              title="Ver analítica del curso"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M5 12h14" />
                <path d="m12 5 7 7-7 7" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      <!-- Paginación Institucional -->
      <footer class="table-card-pagination">
        <span class="pagination-counter-text">
          Mostrando {{ cursosFiltrados.length }} programas activos en Seccional Palmira
        </span>
        <button
          type="button"
          class="btn-ver-todos"
          @click="router.push('/admin/programas')"
        >
          <span>Ir a Gestión Completa de Programas →</span>
        </button>
      </footer>
    </section>
  </div>
</template>

<style scoped>
.resumen-section-wrapper {
  display: flex;
  flex-direction: column;
  gap: 22px;
}

/* 1. RESUMEN Y FILTROS */
.overview-header-row {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.presentation-block {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.overview-main-title {
  font-size: 22px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.4px;
  line-height: 1.2;
  margin: 0;
}

.overview-description {
  font-size: 13.5px;
  color: #64748b;
  margin: 4px 0 0;
}

.filters-toolbar {
  display: flex;
  align-items: flex-end;
  gap: 10px;
  flex-wrap: wrap;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.filter-field-label {
  font-size: 11px;
  font-weight: 600;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.select-field-box {
  display: flex;
  align-items: center;
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 0 8px;
  height: 36px;
  box-shadow: 0px 1px 2px 0px rgba(15, 23, 42, 0.04);
}

.select-icon {
  width: 14px;
  height: 14px;
  color: #64748b;
  margin-right: 6px;
  flex-shrink: 0;
}

.header-select {
  border: none;
  background: transparent;
  font-size: 13px;
  color: #111827;
  font-weight: 500;
  outline: none;
  cursor: pointer;
  padding-right: 4px;
}

.btn-download-report {
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  width: 36px;
  height: 36px;
  color: #475569;
  cursor: pointer;
  box-shadow: 0px 1px 2px 0px rgba(15, 23, 42, 0.04);
  transition: all 0.15s ease;
}

.btn-download-report:hover {
  background-color: #f8fafc;
  color: #111827;
}

.btn-download-report svg {
  width: 16px;
  height: 16px;
}

/* 2. KPIS GRID (ESTILO ESTANDARIZADO ASPIRANTES) */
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

.icon-svg {
  width: 22px;
  height: 22px;
  stroke: currentColor;
  stroke-width: 2;
  stroke-linecap: round;
  stroke-linejoin: round;
  fill: none;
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

/* 4. TABLA DE OPERACIÓN POR CURSO */
.courses-table-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  box-shadow: 0px 2px 8px 0px rgba(15, 23, 42, 0.04);
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.table-card-header {
  padding: 16px 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.table-titles {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.table-main-title {
  font-size: 16px;
  font-weight: 700;
  color: #111827;
  margin: 0;
}

.table-subtext {
  font-size: 11.5px;
  color: #64748b;
  margin: 0;
}

.table-actions-toolbar {
  display: flex;
  align-items: center;
  gap: 10px;
}

.search-input-box {
  display: flex;
  align-items: center;
  gap: 8px;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 0 10px;
  height: 36px;
  width: 240px;
}

.search-icon {
  width: 14px;
  height: 14px;
  color: #64748b;
}

.input-search-course {
  border: none;
  background: transparent;
  font-size: 12.5px;
  color: #111827;
  outline: none;
  width: 100%;
}

.btn-export-excel {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background-color: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  padding: 0 12px;
  height: 36px;
  font-size: 12.5px;
  font-weight: 600;
  color: #334155;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-export-excel:hover {
  background-color: #f1f5f9;
  color: #0f172a;
}

.btn-export-excel svg {
  width: 14px;
  height: 14px;
}

.table-column-headers {
  display: grid;
  grid-template-columns: 2.5fr 1fr 1fr 1fr 2fr 1.2fr 0.8fr;
  padding: 10px 20px;
  background-color: #f8fafc;
  border-top: 1px solid #e2e8f0;
  border-bottom: 1px solid #e2e8f0;
}

.col-header {
  font-size: 11px;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.4px;
}

.table-rows-container {
  display: flex;
  flex-direction: column;
}

.course-data-row {
  display: grid;
  grid-template-columns: 2.5fr 1fr 1fr 1fr 2fr 1.2fr 0.8fr;
  padding: 14px 20px;
  align-items: center;
  border-bottom: 1px solid #f1f5f9;
  transition: background-color 0.15s ease;
}

.clickable-row {
  cursor: pointer;
}

.clickable-row:hover {
  background-color: #f8fafc;
}

.col-cell {
  display: flex;
  align-items: center;
}

.col-curso {
  flex-direction: column;
  align-items: flex-start;
  gap: 2px;
}

.course-name-text {
  font-size: 13.5px;
  font-weight: 600;
  color: #111827;
}

.course-meta-text {
  font-size: 11.5px;
  color: #64748b;
}

.text-center {
  justify-content: center;
}

.numeric-val {
  font-size: 13px;
  font-weight: 600;
  color: #334155;
}

.val-pagos {
  color: #16794b;
}

.col-ocupacion {
  flex-direction: column;
  align-items: stretch;
  gap: 6px;
}

.occupancy-stats {
  display: flex;
  justify-content: space-between;
  font-size: 11.5px;
}

.occupancy-pct {
  font-weight: 700;
  color: #111827;
}

.occupancy-disp {
  color: #64748b;
}

.occupancy-track {
  width: 100%;
  height: 6px;
  background-color: #f1f5f9;
  border-radius: 999px;
  overflow: hidden;
}

.occupancy-bar {
  height: 100%;
  border-radius: 999px;
}

.bar-primary { background-color: #1e40af; }
.bar-danger { background-color: #dc2626; }

.status-chip {
  font-size: 11px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 4px;
}

.chip-activo {
  background-color: #eaf7f0;
  color: #16794b;
}

.chip-proximo {
  background-color: #fff7e6;
  color: #b45309;
}

.chip-finalizado {
  background-color: #f1f5f9;
  color: #475569;
}

.chip-cancelado {
  background-color: #fef2f2;
  color: #dc2626;
}

/* ANALÍTICA VISUAL DEL PERIODO */
.analytics-section {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.analytics-row-2col {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.analytics-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 18px 20px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.analytics-card-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.analytics-title {
  margin: 0;
  font-size: 15px;
  font-weight: 800;
  color: #0f172a;
}

.analytics-sub {
  margin: 2px 0 0;
  font-size: 12px;
  color: #64748b;
}

.analytics-empty {
  padding: 28px 12px;
  text-align: center;
  font-size: 13px;
  color: #94a3b8;
}

.comp-legend-inline {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 11.5px;
  font-weight: 600;
  color: #475569;
}

.leg-dot {
  display: inline-flex;
  align-items: center;
  gap: 5px;
}

.leg-dot i {
  width: 9px;
  height: 9px;
  border-radius: 2px;
  display: inline-block;
}

.comp-bars-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
  max-height: 260px;
  overflow-y: auto;
}

.comp-course-row {
  display: flex;
  flex-direction: column;
  gap: 5px;
  cursor: pointer;
}

.comp-course-head {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  gap: 8px;
  flex-wrap: wrap;
}

.comp-course-name {
  font-size: 12.5px;
  color: #0f172a;
}

.comp-course-vals {
  font-size: 11px;
  color: #64748b;
}

.comp-bars-stack {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.comp-track {
  width: 100%;
  height: 6px;
  background: #f1f5f9;
  border-radius: 999px;
  overflow: hidden;
}

.comp-fill {
  height: 100%;
  border-radius: 999px;
  transition: width 0.35s ease;
}

.fill-recaudo { background: #059669; }
.fill-costo { background: #dc2626; }
.fill-meta { background: #0284c7; }

.descuentos-pill {
  background: #ecfdf5;
  color: #059669;
  border: 1px solid #a7f3d0;
  font-size: 11.5px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 999px;
}

.donut-resumen-wrap {
  display: flex;
  align-items: center;
  gap: 24px;
  flex-wrap: wrap;
}

.donut-svg-box {
  position: relative;
  width: 155px;
  height: 155px;
  flex-shrink: 0;
}

.donut-svg {
  width: 100%;
  height: 100%;
}

.donut-center {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  pointer-events: none;
}

.donut-center strong {
  font-size: 22px;
  font-weight: 800;
  color: #0f172a;
  line-height: 1.1;
}

.donut-center span {
  font-size: 11px;
  color: #64748b;
  font-weight: 600;
}

.donut-legend-list {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 180px;
}

.donut-legend-row {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12.5px;
}

.donut-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
}

.donut-lbl {
  color: #475569;
  flex: 1;
}

.donut-val {
  color: #0f172a;
  font-weight: 700;
}

.evolucion-svg-wrap {
  width: 100%;
  overflow-x: auto;
}

.evolucion-svg {
  width: 100%;
  min-width: 480px;
  height: 195px;
}

.svg-val-ins {
  font-size: 10.5px;
  font-weight: 700;
  fill: #c20e1a;
}

.svg-val-rec {
  font-size: 10px;
  font-weight: 700;
  fill: #059669;
}

.svg-axis-lbl {
  font-size: 11px;
  font-weight: 600;
  fill: #64748b;
}

.demo-tag {
  display: inline-block;
  margin-left: 8px;
  padding: 1px 7px;
  border-radius: 999px;
  background: #fef3c7;
  color: #b45309;
  font-size: 10.5px;
  font-weight: 700;
}

.ig-bars-wrap {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.ig-bar-row {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.ig-bar-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.ig-lbl {
  font-size: 13px;
  font-weight: 600;
  color: #334155;
}

.ig-val {
  font-size: 14px;
  font-weight: 800;
}

.text-emerald { color: #059669; }
.text-danger { color: #dc2626; }

.ig-track {
  width: 100%;
  height: 12px;
  background: #f1f5f9;
  border-radius: 999px;
  overflow: hidden;
}

.ig-fill {
  height: 100%;
  border-radius: 999px;
  transition: width 0.35s ease;
}

.ig-breakdown-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 10px;
  padding-top: 10px;
  border-top: 1px dashed #e2e8f0;
}

.ig-mini-item {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 8px 12px;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.ig-mini-item span {
  font-size: 11px;
  color: #64748b;
  font-weight: 600;
}

.ig-mini-item strong {
  font-size: 13px;
  color: #0f172a;
  font-weight: 800;
}

@media (max-width: 960px) {
  .analytics-row-2col {
    grid-template-columns: 1fr;
  }
  .ig-breakdown-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

.btn-row-action {
  background: transparent;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  color: #64748b;
  cursor: pointer;
  padding: 5px 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s ease;
}

.btn-row-action:hover {
  background: #eff6ff;
  border-color: #bfdbfe;
  color: #1e40af;
}

.btn-row-action svg {
  width: 14px;
  height: 14px;
}

.table-card-pagination {
  padding: 12px 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  background-color: #ffffff;
}

.pagination-counter-text {
  font-size: 12px;
  color: #64748b;
}

.btn-ver-todos {
  background: none;
  border: none;
  color: #1e40af;
  font-size: 12.5px;
  font-weight: 700;
  cursor: pointer;
}

.btn-ver-todos:hover {
  text-decoration: underline;
}

@media (max-width: 1100px) {
  .kpi-metrics-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}
</style>
