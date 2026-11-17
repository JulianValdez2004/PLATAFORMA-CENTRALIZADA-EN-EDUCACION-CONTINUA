<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import apiClient from '../../services/api'
import { suscribirTiempoReal } from '../../services/realtime'

const router = useRouter()

// Filtros de Cabecera
const filtroPeriodo = ref('2026-1')
const filtroPrograma = ref('Todos')
const filtroEstado = ref('Activos')
const busquedaCurso = ref('')

// Métricas de Resumen Reactivas en Tiempo Real
const metricas = ref({
  cursosActivos: 6,
  totalAspirantes: 67,
  pagosConfirmados: 48,
  cuposDisponibles: 125,
  totalCupos: 190,
})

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

// Cargar métricas reales desde la API
async function cargarMetricasResumen() {
  try {
    const res = await apiClient.get('/admin/ofertas', { params: { incluir_todas: true } })
    if (res.data && res.data.data) {
      const ofertas = res.data.data
      metricas.value.cursosActivos = ofertas.length

      let totInscritos = 0
      let totCupos = 0

      const mapped = ofertas.map((o) => {
        const cupo = Number(o.cupo_maximo || 30)
        const ins = Number(o.inscritos_confirmados || 0)
        totInscritos += ins
        totCupos += cupo
        const pct = cupo > 0 ? Math.round((ins / cupo) * 100) : 0

        return {
          id: o.oferta_academica_id,
          codigo: `CUR-00${o.oferta_academica_id}`,
          nombre: o.nombre,
          modalidad: o.modalidad,
          cupos: cupo,
          inscritos: ins,
          pagos: ins,
          porcentaje: pct,
          estadoClase: pct >= 50 ? 'activo' : 'proximo',
          estadoTexto: pct >= 50 ? 'En curso' : 'Por iniciar',
        }
      })

      if (mapped.length > 0) {
        listaCursos.value = mapped
        metricas.value.totalAspirantes = totInscritos
        metricas.value.pagosConfirmados = totInscritos
        metricas.value.totalCupos = totCupos
        metricas.value.cuposDisponibles = Math.max(0, totCupos - totInscritos)
      }
    }
  } catch (err) {
    console.warn('Error cargando métricas de resumen en vivo:', err)
  }
}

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

function exportarReporteGeneral() {
  alert('Generando consolidado oficial en formato Excel para el periodo ' + filtroPeriodo.value + '...')
}

function exportarCursosExcel() {
  alert('Exportando métricas operacionales de cursos de Educación Continua...')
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
          Seguimiento de demanda, ocupación y recaudo de la oferta de educación continua en tiempo real (Sede Palmira).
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
              <option value="2026-2">2026-2</option>
              <option value="2026-1">2026-1</option>
              <option value="2025-2">2025-2</option>
            </select>
          </div>
        </div>

        <div class="filter-group group-programa">
          <label for="filtro-programa" class="filter-field-label">Programa</label>
          <div class="select-field-box">
            <svg class="select-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
              <path d="M6 12v5c3 3 9 3 12 0v-5" />
            </svg>
            <select id="filtro-programa" v-model="filtroPrograma" class="header-select">
              <option value="Todos">Todos los programas</option>
              <option value="Cursos">Solo Cursos</option>
              <option value="Diplomados">Solo Diplomados</option>
            </select>
          </div>
        </div>

        <div class="filter-group">
          <label for="filtro-estado" class="filter-field-label">Estado</label>
          <div class="select-field-box">
            <svg class="select-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" />
              <circle cx="12" cy="12" r="3" />
            </svg>
            <select id="filtro-estado" v-model="filtroEstado" class="header-select">
              <option value="Activos">Cursos activos</option>
              <option value="Todos">Todos los estados</option>
              <option value="Proximos">Próximos a iniciar</option>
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

    <!-- 2. INDICADORES RESUMEN (4 CARDS MÉTRICAS EN TIEMPO REAL) -->
    <section class="kpi-metrics-grid" aria-label="Indicadores resumen">
      <!-- Card 1: Cursos Activos -->
      <div class="kpi-card">
        <div class="kpi-head">
          <div class="kpi-icon-box icon-red">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
              <path d="m9 9.5 2 2 4-4" />
            </svg>
          </div>
          <span class="kpi-variation variation-pos">Vigentes</span>
        </div>
        <div class="kpi-body">
          <div class="kpi-val-row">
            <span class="kpi-number">{{ metricas.cursosActivos }}</span>
            <span class="kpi-label">Cursos activos</span>
          </div>
          <p class="kpi-footer-note">Sede Palmira en periodo {{ filtroPeriodo }}</p>
        </div>
      </div>

      <!-- Card 2: Aspirantes Inscritos -->
      <div class="kpi-card">
        <div class="kpi-head">
          <div class="kpi-icon-box icon-blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
              <circle cx="9" cy="7" r="4" />
              <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
              <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
          </div>
          <span class="kpi-variation variation-pos">En tiempo real</span>
        </div>
        <div class="kpi-body">
          <div class="kpi-val-row">
            <span class="kpi-number">{{ metricas.totalAspirantes }}</span>
            <span class="kpi-label">Aspirantes inscritos</span>
          </div>
          <p class="kpi-footer-note">Registrados en la plataforma</p>
        </div>
      </div>

      <!-- Card 3: Pagos / Inscripciones Confirmadas -->
      <div class="kpi-card">
        <div class="kpi-head">
          <div class="kpi-icon-box icon-green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z" />
              <path d="m9 12 2 2 4-4" />
            </svg>
          </div>
          <span class="kpi-variation variation-pos">Legalizados</span>
        </div>
        <div class="kpi-body">
          <div class="kpi-val-row">
            <span class="kpi-number">{{ metricas.pagosConfirmados }}</span>
            <span class="kpi-label">Inscripciones confirmadas</span>
          </div>
          <p class="kpi-footer-note">Con recaudo y viabilidad activa</p>
        </div>
      </div>

      <!-- Card 4: Cupos Disponibles -->
      <div class="kpi-card">
        <div class="kpi-head">
          <div class="kpi-icon-box icon-amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M19 9V6a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v3" />
              <path d="M3 16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v2H7v-2a2 2 0 0 0-4 0Z" />
              <path d="M5 18v2" />
              <path d="M19 18v2" />
            </svg>
          </div>
          <span class="kpi-variation variation-pos">
            {{ Math.round((metricas.cuposDisponibles / (metricas.totalCupos || 1)) * 100) }}% disp.
          </span>
        </div>
        <div class="kpi-body">
          <div class="kpi-val-row">
            <span class="kpi-number">{{ metricas.cuposDisponibles }}</span>
            <span class="kpi-label">Cupos disponibles</span>
          </div>
          <p class="kpi-footer-note">De {{ metricas.totalCupos }} cupos habilitados</p>
        </div>
      </div>
    </section>

    <!-- 3. TABLA DE OPERACIÓN POR CURSO CON NAVEGACIÓN DIRECTA -->
    <section class="courses-table-card" aria-label="Operación consolidada por curso">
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
          Mostrando {{ cursosFiltrados.length }} programas activos en Sede Palmira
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
  font-size: 20px;
  font-weight: 700;
  color: #111827;
  letter-spacing: -0.3px;
  margin: 0;
}

.overview-description {
  font-size: 13.5px;
  color: #64748b;
  margin: 0;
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

/* 2. KPIS GRID */
.kpi-metrics-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
}

.kpi-card {
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 16px 18px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  min-height: 110px;
  box-shadow: 0px 2px 6px 0px rgba(15, 23, 42, 0.03);
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.kpi-card:hover {
  transform: translateY(-2px);
  box-shadow: 0px 4px 12px 0px rgba(15, 23, 42, 0.06);
}

.kpi-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.kpi-icon-box {
  width: 34px;
  height: 34px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.kpi-icon-box svg {
  width: 18px;
  height: 18px;
}

.icon-red { background-color: #fff2f4; color: #c20e1a; }
.icon-blue { background-color: #eff6ff; color: #1e40af; }
.icon-green { background-color: #eaf7f0; color: #16794b; }
.icon-amber { background-color: #fff7e6; color: #b45309; }

.kpi-variation {
  font-size: 11px;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 4px;
}

.variation-pos {
  background-color: #f0fdf4;
  color: #15803d;
}

.kpi-body {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.kpi-val-row {
  display: flex;
  align-items: baseline;
  gap: 8px;
}

.kpi-number {
  font-size: 26px;
  font-weight: 800;
  color: #111827;
  line-height: 1;
}

.kpi-label {
  font-size: 13px;
  font-weight: 600;
  color: #475569;
}

.kpi-footer-note {
  font-size: 11px;
  color: #64748b;
  margin: 0;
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
