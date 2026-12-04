<template>
  <div class="parametros-section">
    <!-- ENCABEZADO Y TÍTULO DE SECCIÓN -->
    <header class="section-header">
      <div class="header-titles">
        <h1 class="page-title">Parámetros Académicos</h1>
        <p class="page-subtitle">
          Administre la habilitación de periodos académicos y configure las áreas de conocimiento
          que estructuran los filtros de cursos en el catálogo institucional.
        </p>
      </div>

      <div class="header-actions">
        <button
          v-if="tabActiva === 'periodos'"
          type="button"
          class="btn-primary-action"
          @click="abrirModalPeriodo()"
          id="btn-habilitar-periodo"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
          <span>Habilitar Nuevo Periodo</span>
        </button>

        <button
          v-else-if="tabActiva === 'areas'"
          type="button"
          class="btn-primary-action"
          @click="abrirModalArea()"
          id="btn-nueva-area"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
          <span>Nueva Categoría de Filtrado</span>
        </button>
      </div>
    </header>

    <!-- ALERTAS Y FEEDBACK -->
    <transition name="fade">
      <div v-if="mensajeExito" class="alert-box alert-success" role="alert">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon">
          <polyline points="20 6 9 17 4 12" />
        </svg>
        <span>{{ mensajeExito }}</span>
      </div>
    </transition>

    <transition name="fade">
      <div v-if="mensajeError" class="alert-box alert-error" role="alert">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon">
          <circle cx="12" cy="12" r="10" />
          <line x1="12" y1="8" x2="12" y2="12" />
          <line x1="12" y1="16" x2="12.01" y2="16" />
        </svg>
        <span>{{ mensajeError }}</span>
      </div>
    </transition>

    <!-- TARJETAS KPI DE RESUMEN (ESTILO ESTANDARIZADO) -->
    <div class="metricas-grid">
      <!-- Card 1: Periodos Académicos -->
      <div
        class="metric-card"
        :class="{ 'metric-selected': tabActiva === 'periodos' }"
        @click="tabActiva = 'periodos'"
        role="button"
        tabindex="0"
        title="Ver y gestionar Periodos Académicos"
      >
        <div class="metric-icon-box icon-red">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
            <line x1="16" y1="2" x2="16" y2="6" />
            <line x1="8" y1="2" x2="8" y2="6" />
            <line x1="3" y1="10" x2="21" y2="10" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Periodos Académicos</span>
          <strong class="metric-val">{{ periodos.length }}</strong>
          <span class="metric-sub">{{ metricasPeriodos.activos }} habilitados para oferta</span>
        </div>
      </div>

      <!-- Card 2: Categorías de Filtrado -->
      <div
        class="metric-card"
        :class="{ 'metric-selected': tabActiva === 'areas' }"
        @click="tabActiva = 'areas'"
        role="button"
        tabindex="0"
        title="Ver y gestionar Categorías de Filtrado"
      >
        <div class="metric-icon-box icon-blue">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Categorías de Cursos</span>
          <strong class="metric-val">{{ areas.length }}</strong>
          <span class="metric-sub">{{ metricasAreas.visibles }} visibles en catálogo</span>
        </div>
      </div>

      <!-- Card 3: Descuentos Institucionales -->
      <div
        class="metric-card"
        :class="{ 'metric-selected': tabActiva === 'descuentos' }"
        @click="tabActiva = 'descuentos'"
        role="button"
        tabindex="0"
        title="Configurar Descuentos Institucionales por Rol"
      >
        <div class="metric-icon-box icon-emerald">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <line x1="12" y1="1" x2="12" y2="23" />
            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Descuentos por Rol</span>
          <strong class="metric-val">{{ descuentos.length }}</strong>
          <span class="metric-sub">{{ metricasDescuentos.activos }} tarifas activas</span>
        </div>
      </div>
    </div>

    <!-- BARRA DE PESTAÑAS (TABS PRINCIPALES) -->
    <div class="tabs-nav-bar" role="tablist">
      <button
        type="button"
        role="tab"
        :aria-selected="tabActiva === 'periodos'"
        class="tab-btn"
        :class="{ active: tabActiva === 'periodos' }"
        @click="tabActiva = 'periodos'"
        id="tab-periodos"
      >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="tab-svg">
          <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
          <line x1="16" y1="2" x2="16" y2="6" />
          <line x1="8" y1="2" x2="8" y2="6" />
          <line x1="3" y1="10" x2="21" y2="10" />
        </svg>
        <span>Periodos Académicos</span>
        <span class="tab-badge">{{ periodos.length }}</span>
      </button>

      <button
        type="button"
        role="tab"
        :aria-selected="tabActiva === 'areas'"
        class="tab-btn"
        :class="{ active: tabActiva === 'areas' }"
        @click="tabActiva = 'areas'"
        id="tab-areas"
      >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="tab-svg">
          <path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6" />
        </svg>
        <span>Categorías de Filtrado (Cursos)</span>
        <span class="tab-badge">{{ areas.length }}</span>
      </button>

      <button
        type="button"
        role="tab"
        :aria-selected="tabActiva === 'descuentos'"
        class="tab-btn"
        :class="{ active: tabActiva === 'descuentos' }"
        @click="tabActiva = 'descuentos'"
        id="tab-descuentos"
      >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="tab-svg">
          <line x1="12" y1="1" x2="12" y2="23" />
          <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
        </svg>
        <span>Descuentos Institucionales</span>
        <span class="tab-badge">{{ descuentos.length }}</span>
      </button>
    </div>

    <!-- ============================================================== -->
    <!-- CONTENIDO TAB 1: PERIODOS ACADÉMICOS                            -->
    <!-- ============================================================== -->
    <div v-if="tabActiva === 'periodos'" class="tab-panel">
      <!-- Barra de Filtros y Búsqueda -->
      <div class="panel-toolbar">
        <div class="search-input-wrap">
          <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <input
            type="text"
            v-model="busquedaPeriodo"
            placeholder="Buscar por año o periodo (ej. 2026, 2026-1)..."
            class="search-input"
          />
        </div>

        <div class="filter-pills">
          <button
            type="button"
            class="filter-pill"
            :class="{ active: filtroEstadoPeriodo === 'todos' }"
            @click="filtroEstadoPeriodo = 'todos'"
          >
            Todos ({{ periodos.length }})
          </button>
          <button
            type="button"
            class="filter-pill"
            :class="{ active: filtroEstadoPeriodo === 'en_desarrollo' }"
            @click="filtroEstadoPeriodo = 'en_desarrollo'"
          >
            En desarrollo ({{ periodos.filter(p => (p.estado || (p.activo ? 'en_desarrollo' : 'ejecutado')) === 'en_desarrollo').length }})
          </button>
          <button
            type="button"
            class="filter-pill"
            :class="{ active: filtroEstadoPeriodo === 'ejecutado' }"
            @click="filtroEstadoPeriodo = 'ejecutado'"
          >
            Ejecutado ({{ periodos.filter(p => (p.estado || (p.activo ? 'en_desarrollo' : 'ejecutado')) === 'ejecutado').length }})
          </button>
          <button
            type="button"
            class="filter-pill"
            :class="{ active: filtroEstadoPeriodo === 'no_ejecutado' }"
            @click="filtroEstadoPeriodo = 'no_ejecutado'"
          >
            No ejecutado ({{ periodos.filter(p => p.estado === 'no_ejecutado').length }})
          </button>
        </div>
      </div>

      <!-- Tabla de Periodos -->
      <div class="table-container">
        <div v-if="cargando" class="loading-state">
          <div class="spinner"></div>
          <span>Cargando periodos académicos...</span>
        </div>

        <div v-else-if="periodosFiltrados.length === 0" class="empty-state">
          <p>No se encontraron periodos académicos con el criterio ingresado.</p>
        </div>

        <table v-else class="data-table">
          <thead>
            <tr>
              <th>Código Periodo</th>
              <th>Año Lectivo</th>
              <th>Semestre</th>
              <th>Fechas de Vigencia</th>
              <th>Cursos Asociados</th>
              <th>Estado</th>
              <th class="text-right">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="per in periodosPaginados" :key="per.periodo_academico_id">
              <td>
                <span class="code-badge">{{ per.codigo }}</span>
              </td>
              <td>
                <strong class="text-navy">{{ per.anio }}</strong>
              </td>
              <td>
                <span class="periodo-tag">
                  {{ per.periodo === 1 ? 'Primer Periodo (I)' : 'Segundo Periodo (II)' }}
                </span>
              </td>
              <td>
                <div v-if="per.fecha_inicio || per.fecha_fin" class="date-range">
                  <span>{{ formatearFecha(per.fecha_inicio) }}</span>
                  <span class="arrow-sep">→</span>
                  <span>{{ formatearFecha(per.fecha_fin) }}</span>
                </div>
                <span v-else class="text-muted">No especificadas</span>
              </td>
              <td>
                <span class="pill-count" :class="{ 'pill-zero': per.ofertas_count === 0 }">
                  {{ per.ofertas_count }} {{ per.ofertas_count === 1 ? 'programa' : 'programas' }}
                </span>
              </td>
              <td>
                <span
                  class="status-badge"
                  :class="{
                    'status-active': (per.estado || (per.activo ? 'en_desarrollo' : 'ejecutado')) === 'en_desarrollo',
                    'status-inactive': (per.estado || (per.activo ? 'en_desarrollo' : 'ejecutado')) !== 'en_desarrollo'
                  }"
                >
                  {{
                    (per.estado || (per.activo ? 'en_desarrollo' : 'ejecutado')) === 'en_desarrollo'
                      ? 'En desarrollo'
                      : (per.estado === 'no_ejecutado' ? 'No ejecutado' : 'Ejecutado')
                  }}
                </span>
              </td>
              <td class="text-right">
                <div class="action-buttons-wrap">
                  <!-- Toggle Habilitar/Inhabilitar -->
                  <button
                    type="button"
                    class="btn-action-icon"
                    :class="per.activo ? 'btn-inactivate' : 'btn-activate'"
                    @click="alternarEstadoPeriodo(per)"
                    :title="per.activo ? 'Inhabilitar para nuevas ofertas e inscripciones' : 'Habilitar periodo'"
                  >
                    <svg v-if="per.activo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <circle cx="12" cy="12" r="10" />
                      <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <polyline points="20 6 9 17 4 12" />
                    </svg>
                  </button>

                  <!-- Editar Fechas/Notas -->
                  <button
                    type="button"
                    class="btn-action-icon"
                    @click="abrirModalPeriodo(per)"
                    title="Editar periodo"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                    </svg>
                  </button>

                  <!-- Eliminar (solo si no tiene programas asociados) -->
                  <button
                    type="button"
                    class="btn-action-icon btn-delete"
                    :disabled="per.ofertas_count > 0"
                    @click="eliminarPeriodo(per)"
                    :title="per.ofertas_count > 0 ? 'No se puede eliminar porque tiene programas asociados' : 'Eliminar periodo académico'"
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

        <!-- Paginación Institucional de Periodos -->
        <PaginacionInstitucional
          v-model:paginaActual="paginaPeriodos"
          v-model:porPagina="porPaginaPeriodos"
          :totalElementos="periodosFiltrados.length"
          etiqueta="periodos académicos"
          :opcionesPorPagina="[5, 8, 15, 30]"
        />
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- CONTENIDO TAB 2: CATEGORÍAS Y ÁREAS DE CURSOS                   -->
    <!-- ============================================================== -->
    <div v-else-if="tabActiva === 'areas'" class="tab-panel">
      <!-- Barra de Filtros y Búsqueda -->
      <div class="panel-toolbar">
        <div class="search-input-wrap">
          <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <input
            type="text"
            v-model="busquedaArea"
            placeholder="Buscar por área o categoría (ej. Tecnología, Salud, Negocios)..."
            class="search-input"
          />
        </div>

        <div class="filter-pills">
          <button
            type="button"
            class="filter-pill"
            :class="{ active: filtroEstadoArea === 'todas' }"
            @click="filtroEstadoArea = 'todas'"
          >
            Todas ({{ areas.length }})
          </button>
          <button
            type="button"
            class="filter-pill"
            :class="{ active: filtroEstadoArea === 'visibles' }"
            @click="filtroEstadoArea = 'visibles'"
          >
            Visibles ({{ metricasAreas.visibles }})
          </button>
          <button
            type="button"
            class="filter-pill"
            :class="{ active: filtroEstadoArea === 'ocultas' }"
            @click="filtroEstadoArea = 'ocultas'"
          >
            Ocultas ({{ metricasAreas.ocultas }})
          </button>
        </div>
      </div>

      <!-- Tabla de Categorías / Áreas -->
      <div class="table-container">
        <div v-if="cargando" class="loading-state">
          <div class="spinner"></div>
          <span>Cargando categorías de filtrado...</span>
        </div>

        <div v-else-if="areasFiltradas.length === 0" class="empty-state">
          <p>No se encontraron categorías de cursos con el criterio ingresado.</p>
        </div>

        <table v-else class="data-table">
          <thead>
            <tr>
              <th>Categoría / Área de Conocimiento</th>
              <th>Descripción</th>
              <th>Cursos Vinculados</th>
              <th>Visibilidad en Catálogo</th>
              <th class="text-right">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="area in areasPaginadas" :key="area.tipo_inscripcion_id">
              <td>
                <div class="area-brand-cell">
                  <span
                    class="area-dot"
                    :style="{ backgroundColor: area.color || '#C20E1A' }"
                    aria-hidden="true"
                  ></span>
                  <div>
                    <strong class="area-name">{{ area.nombre }}</strong>
                    <span class="area-slug">filtro: {{ normalizarSlug(area.nombre) }}</span>
                  </div>
                </div>
              </td>
              <td>
                <span v-if="area.descripcion" class="text-desc">{{ area.descripcion }}</span>
                <span v-else class="text-muted">Sin descripción detallada</span>
              </td>
              <td>
                <span class="pill-count" :class="{ 'pill-zero': area.ofertas_count === 0 }">
                  {{ area.ofertas_count }} {{ area.ofertas_count === 1 ? 'curso' : 'cursos' }}
                </span>
              </td>
              <td>
                <span :class="['status-badge', area.activo ? 'status-active' : 'status-inactive']">
                  {{ area.activo ? 'Visible en filtros' : 'Oculta del catálogo' }}
                </span>
              </td>
              <td class="text-right">
                <div class="action-buttons-wrap">
                  <!-- Toggle Visibilidad -->
                  <button
                    type="button"
                    class="btn-action-icon"
                    :class="area.activo ? 'btn-inactivate' : 'btn-activate'"
                    @click="alternarEstadoArea(area)"
                    :title="area.activo ? 'Ocultar esta categoría de los filtros' : 'Habilitar visibilidad en catálogo'"
                  >
                    <svg v-if="area.activo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <circle cx="12" cy="12" r="10" />
                      <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <polyline points="20 6 9 17 4 12" />
                    </svg>
                  </button>

                  <!-- Editar -->
                  <button
                    type="button"
                    class="btn-action-icon"
                    @click="abrirModalArea(area)"
                    title="Editar categoría"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                    </svg>
                  </button>

                  <!-- Eliminar (solo si 0 ofertas) -->
                  <button
                    type="button"
                    class="btn-action-icon btn-delete"
                    :disabled="area.ofertas_count > 0"
                    @click="eliminarArea(area)"
                    :title="area.ofertas_count > 0 ? 'No se puede eliminar porque tiene cursos asociados' : 'Eliminar categoría'"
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

        <!-- Paginación Institucional de Categorías / Áreas -->
        <PaginacionInstitucional
          v-model:paginaActual="paginaAreas"
          v-model:porPagina="porPaginaAreas"
          :totalElementos="areasFiltradas.length"
          etiqueta="categorías y áreas"
          :opcionesPorPagina="[5, 8, 15, 30]"
        />
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- CONTENIDO TAB 3: DESCUENTOS INSTITUCIONALES POR ROL             -->
    <!-- ============================================================== -->
    <div v-else-if="tabActiva === 'descuentos'" class="tab-panel">
      <div class="panel-toolbar">
        <div class="descuentos-header-info">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="info-svg">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="16" x2="12" y2="12" />
            <line x1="12" y1="8" x2="12.01" y2="8" />
          </svg>
          <div>
            <strong>Parámetros de Tarifas y Beneficios Institucionales:</strong>
            <p>Aquí puedes asignar y actualizar el porcentaje de descuento que se aplicará automáticamente a cada aspirante según su rol en la Universidad del Valle.</p>
          </div>
        </div>
      </div>

      <div class="table-container">
        <div v-if="cargando" class="loading-state">
          <div class="spinner"></div>
          <span>Cargando beneficios institucionales...</span>
        </div>

        <div v-else-if="descuentos.length === 0" class="empty-state">
          <p>No se encontraron registros de descuentos institucionales.</p>
        </div>

        <div v-else class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Rol / Condición Institucional</th>
                <th>Nombre del Beneficio</th>
                <th class="text-center th-pct-col">% Descuento Aplicado</th>
                <th class="text-center th-estado-col">Estado</th>
                <th class="text-right">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="d in descuentos" :key="d.descuento_id">
                <td>
                  <div class="role-cell">
                    <strong class="role-title">{{ d.tipo_aspirante?.nombre || 'General' }}</strong>
                    <span class="role-sub">ID Aspirante: {{ d.tipo_aspirante_id }}</span>
                  </div>
                </td>
                <td>
                  <input
                    v-model="d.nombre"
                    type="text"
                    class="edit-inline-input"
                    placeholder="Nombre descriptivo del beneficio"
                  />
                </td>
                <td class="text-center td-pct-col">
                  <div class="pct-input-wrap">
                    <input
                      v-model.number="d.porcentaje"
                      type="number"
                      min="0"
                      max="100"
                      step="0.5"
                      class="edit-inline-pct"
                      placeholder="0"
                    />
                    <span class="pct-symbol">%</span>
                  </div>
                </td>
                <td class="text-center td-estado-col">
                  <span :class="['status-badge', d.activo ? 'status-active' : 'status-inactive']">
                    {{ d.activo ? 'Activo' : 'Inactivo' }}
                  </span>
                </td>
                <td class="text-right">
                  <div class="action-buttons-wrap">
                    <button
                      type="button"
                      class="btn-action-icon"
                      :class="d.activo ? 'btn-inactivate' : 'btn-activate'"
                      @click="alternarEstadoDescuento(d)"
                      :title="d.activo ? 'Inhabilitar beneficio para nuevas inscripciones' : 'Habilitar beneficio para este rol'"
                    >
                      <svg v-if="d.activo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                      </svg>
                      <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="20 6 9 17 4 12" />
                      </svg>
                    </button>

                    <button
                      type="button"
                      class="btn-save-inline"
                      @click="guardarDescuento(d)"
                      :disabled="d.guardando"
                      title="Guardar cambios de tarifa"
                    >
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="btn-svg-sm">
                        <polyline points="20 6 9 17 4 12" />
                      </svg>
                      <span>{{ d.guardando ? 'Guardando...' : 'Guardar' }}</span>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL 1: HABILITAR / EDITAR PERIODO ACADÉMICO                   -->
    <!-- Cierre por fondo solo con doble clic (@dblclick.self)           -->
    <!-- ============================================================== -->
    <transition name="modal-fade">
      <div
        v-if="modalPeriodo.visible"
        class="modal-backdrop-nodrop"
        @dblclick.self="cerrarModalPeriodo"
      >
        <div class="modal-card">
          <header class="modal-header">
            <div class="modal-title-wrap">
              <span class="modal-eyebrow">PERIODOS LECTIVOS</span>
              <h2 class="modal-title">
                {{ modalPeriodo.modoEdicion ? 'Editar Periodo Académico' : 'Habilitar Nuevo Periodo Académico' }}
              </h2>
            </div>
            <button type="button" class="btn-close-modal" @click="cerrarModalPeriodo" aria-label="Cerrar modal">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
              </svg>
            </button>
          </header>

          <form @submit.prevent="guardarPeriodo" class="modal-form" novalidate>
            <div class="form-grid-2">
              <!-- Año -->
              <div class="form-group">
                <label class="form-label">Año Académico <span class="req">*</span></label>
                <input
                  type="number"
                  v-model.number="modalPeriodo.form.anio"
                  :disabled="modalPeriodo.modoEdicion"
                  min="2020"
                  max="2050"
                  class="form-input"
                  required
                />
              </div>

              <!-- Periodo / Semestre -->
              <div class="form-group">
                <label class="form-label">Semestre / Periodo <span class="req">*</span></label>
                <select
                  v-model.number="modalPeriodo.form.periodo"
                  :disabled="modalPeriodo.modoEdicion"
                  class="form-select"
                  required
                >
                  <option :value="1">Periodo I (Primer Semestre)</option>
                  <option :value="2">Periodo II (Segundo Semestre)</option>
                </select>
              </div>
            </div>

            <div class="form-grid-2">
              <!-- Fecha Inicio -->
              <div class="form-group">
                <label class="form-label">Fecha de Inicio (Vigencia)</label>
                <input
                  type="date"
                  v-model="modalPeriodo.form.fecha_inicio"
                  class="form-input"
                />
              </div>

              <!-- Fecha Fin -->
              <div class="form-group">
                <label class="form-label">Fecha de Fin (Vigencia)</label>
                <input
                  type="date"
                  v-model="modalPeriodo.form.fecha_fin"
                  class="form-input"
                />
              </div>
            </div>

            <!-- Observaciones -->
            <div class="form-group">
              <label class="form-label">Notas u Observaciones Institucionales</label>
              <textarea
                v-model="modalPeriodo.form.observaciones"
                rows="2"
                placeholder="Ej. Periodo ordinario Seccional Palmira - Calendario Aprobado por Consejo."
                class="form-textarea"
              ></textarea>
            </div>

            <!-- Habilitar Checkbox -->
            <div class="checkbox-row">
              <label class="checkbox-label">
                <input
                  type="checkbox"
                  v-model="modalPeriodo.form.activo"
                  class="native-checkbox"
                />
                <span>Habilitar inmediatamente este periodo para vincular ofertas y postulaciones</span>
              </label>
            </div>

            <!-- Alerta de Error en Modal -->
            <div v-if="modalPeriodo.error" class="modal-error-box">
              <span>{{ modalPeriodo.error }}</span>
            </div>

            <!-- Footer y Acciones -->
            <footer class="modal-footer">
              <button
                type="button"
                class="btn-secondary"
                @click="cerrarModalPeriodo"
                :disabled="modalPeriodo.guardando"
              >
                Cancelar
              </button>
              <button
                type="submit"
                class="btn-submit"
                :disabled="modalPeriodo.guardando"
              >
                <span v-if="modalPeriodo.guardando" class="btn-spinner"></span>
                <span v-else>{{ modalPeriodo.modoEdicion ? 'Actualizar Periodo' : 'Habilitar Periodo Académico' }}</span>
              </button>
            </footer>
          </form>
        </div>
      </div>
    </transition>

    <!-- ============================================================== -->
    <!-- MODAL 2: CREAR / EDITAR CATEGORÍA DE FILTRADO (ÁREA)           -->
    <!-- Cierre por fondo solo con doble clic (@dblclick.self)           -->
    <!-- ============================================================== -->
    <transition name="modal-fade">
      <div
        v-if="modalArea.visible"
        class="modal-backdrop-nodrop"
        @dblclick.self="cerrarModalArea"
      >
        <div class="modal-card">
          <header class="modal-header">
            <div class="modal-title-wrap">
              <span class="modal-eyebrow">CATEGORÍAS DE FILTRADO</span>
              <h2 class="modal-title">
                {{ modalArea.modoEdicion ? 'Editar Categoría de Cursos' : 'Nueva Categoría de Filtrado' }}
              </h2>
            </div>
            <button type="button" class="btn-close-modal" @click="cerrarModalArea" aria-label="Cerrar modal">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
              </svg>
            </button>
          </header>

          <form @submit.prevent="guardarArea" class="modal-form" novalidate>
            <!-- Nombre del Área -->
            <div class="form-group">
              <label class="form-label">Nombre del Área / Categoría <span class="req">*</span></label>
              <input
                type="text"
                v-model="modalArea.form.nombre"
                placeholder="Ej. Tecnología, Salud, Negocios, Diseño, Idiomas..."
                class="form-input"
                required
              />
              <span class="field-hint">Este nombre se mostrará en los filtros de búsqueda del catálogo público.</span>
            </div>

            <!-- Descripción -->
            <div class="form-group">
              <label class="form-label">Descripción</label>
              <textarea
                v-model="modalArea.form.descripcion"
                rows="2"
                placeholder="Breve descripción de los programas pertenecientes a esta área..."
                class="form-textarea"
              ></textarea>
            </div>

            <!-- Color Institucional Distintivo -->
            <div class="form-group">
              <label class="form-label">Color Distintivo</label>
              <div class="color-picker-row">
                <input
                  type="color"
                  v-model="modalArea.form.color"
                  class="color-picker-input"
                />
                <span class="color-hex-tag">{{ modalArea.form.color }}</span>
                <div class="color-presets">
                  <button
                    type="button"
                    v-for="c in coloresPresets"
                    :key="c"
                    class="preset-btn"
                    :style="{ backgroundColor: c }"
                    @click="modalArea.form.color = c"
                    :title="c"
                  ></button>
                </div>
              </div>
            </div>

            <!-- Visibilidad Checkbox -->
            <div class="checkbox-row">
              <label class="checkbox-label">
                <input
                  type="checkbox"
                  v-model="modalArea.form.activo"
                  class="native-checkbox"
                />
                <span>Hacer visible inmediatamente en los filtros del catálogo de cursos</span>
              </label>
            </div>

            <!-- Alerta de Error en Modal -->
            <div v-if="modalArea.error" class="modal-error-box">
              <span>{{ modalArea.error }}</span>
            </div>

            <!-- Footer y Acciones -->
            <footer class="modal-footer">
              <button
                type="button"
                class="btn-secondary"
                @click="cerrarModalArea"
                :disabled="modalArea.guardando"
              >
                Cancelar
              </button>
              <button
                type="submit"
                class="btn-submit"
                :disabled="modalArea.guardando"
              >
                <span v-if="modalArea.guardando" class="btn-spinner"></span>
                <span v-else>{{ modalArea.modoEdicion ? 'Actualizar Categoría' : 'Crear Categoría de Filtrado' }}</span>
              </button>
            </footer>
          </form>
        </div>
      </div>
    </transition>

    <!-- MODAL DE CONFIRMACIÓN PARA DESHABILITAR / HABILITAR / ELIMINAR -->
    <transition name="modal-fade">
      <div
        v-if="modalConfirmacion.visible"
        class="modal-backdrop-nodrop"
        @dblclick.self="modalConfirmacion.visible = false"
      >
        <div class="confirm-dialog-card" role="alertdialog" aria-modal="true">
          <div class="confirm-icon-box" :class="modalConfirmacion.esInactivar ? 'icon-warn' : 'icon-info'">
            <svg v-if="modalConfirmacion.esInactivar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" />
              <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
            </svg>
            <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <polyline points="20 6 9 17 4 12" />
            </svg>
          </div>

          <h4 class="confirm-heading">{{ modalConfirmacion.titulo }}</h4>
          <p class="confirm-text">{{ modalConfirmacion.mensaje }}</p>

          <div class="confirm-actions-row">
            <button
              type="button"
              class="btn-cancel"
              :disabled="modalConfirmacion.procesando"
              @click="modalConfirmacion.visible = false"
            >
              Cancelar
            </button>
            <button
              type="button"
              class="btn-confirm-action"
              :class="modalConfirmacion.esInactivar ? 'btn-danger-confirm' : 'btn-success-confirm'"
              :disabled="modalConfirmacion.procesando"
              @click="ejecutarConfirmacion"
            >
              <span v-if="modalConfirmacion.procesando" class="btn-spinner"></span>
              <span v-else>{{ modalConfirmacion.textoBoton }}</span>
            </button>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import apiClient from '../../services/api'
import { notificarCambio } from '../../services/realtime'
import PaginacionInstitucional from '../common/PaginacionInstitucional.vue'

// Pestaña activa ('periodos' o 'areas')
const tabActiva = ref('periodos')
const cargando = ref(false)
const mensajeExito = ref('')
const mensajeError = ref('')

// Datos principales
const periodos = ref([])
const metricasPeriodos = ref({ total: 0, activos: 0, inactivos: 0 })
const busquedaPeriodo = ref('')
const filtroEstadoPeriodo = ref('todos')

const areas = ref([])
const metricasAreas = ref({ total: 0, visibles: 0, ocultas: 0 })
const busquedaArea = ref('')
const filtroEstadoArea = ref('todas')

const descuentos = ref([])

const metricasDescuentos = computed(() => {
  const total = descuentos.value.length
  const activos = descuentos.value.filter(d => d.activo).length
  return {
    total,
    activos,
    inactivos: total - activos,
  }
})

const coloresPresets = [
  '#C20E1A', // Rojo Univalle
  '#0B1C30', // Azul Marino
  '#0284C7', // Azul Celeste
  '#059669', // Verde Esmeralda
  '#D97706', // Ámbar
  '#7C3AED', // Violeta
  '#DB2777', // Rosa
  '#4B5563', // Gris Pizarra
]

// Modal Periodo
const modalPeriodo = reactive({
  visible: false,
  modoEdicion: false,
  id: null,
  guardando: false,
  error: '',
  form: {
    anio: new Date().getFullYear(),
    periodo: 1,
    activo: true,
    fecha_inicio: '',
    fecha_fin: '',
    observaciones: '',
  },
})

// Modal Área
const modalArea = reactive({
  visible: false,
  modoEdicion: false,
  id: null,
  guardando: false,
  error: '',
  form: {
    nombre: '',
    descripcion: '',
    color: '#C20E1A',
    activo: true,
  },
})

// Helpers
function notificarExito(msg) {
  mensajeExito.value = msg
  mensajeError.value = ''
  setTimeout(() => {
    mensajeExito.value = ''
  }, 4000)
}

function notificarError(msg) {
  mensajeError.value = msg
  setTimeout(() => {
    mensajeError.value = ''
  }, 5000)
}

function normalizarSlug(str) {
  return (str || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/\s+/g, '-')
}

function formatearFecha(fechaStr) {
  if (!fechaStr) return ''
  try {
    const parts = String(fechaStr).split('-')
    if (parts.length === 3) {
      return `${parts[2]}/${parts[1]}/${parts[0]}`
    }
  } catch (e) {}
  return fechaStr
}

// Cargar Datos
async function cargarDatos() {
  cargando.value = true
  try {
    const [resPeriodos, resAreas, resDesc] = await Promise.all([
      apiClient.get('/admin/parametros/periodos'),
      apiClient.get('/admin/parametros/areas'),
      apiClient.get('/admin/parametros/descuentos').catch(() => ({ data: { data: [] } })),
    ])

    periodos.value = resPeriodos.data.data || []
    metricasPeriodos.value = resPeriodos.data.metricas || {
      total: periodos.value.length,
      activos: periodos.value.filter(p => p.activo).length,
      inactivos: periodos.value.filter(p => !p.activo).length,
    }

    areas.value = resAreas.data.data || []
    metricasAreas.value = resAreas.data.metricas || {
      total: areas.value.length,
      visibles: areas.value.filter(a => a.activo).length,
      ocultas: areas.value.filter(a => !a.activo).length,
    }

    descuentos.value = resDesc.data.data || []
  } catch (err) {
    console.error('Error cargando parámetros:', err)
    notificarError('No se pudieron sincronizar los parámetros académicos.')
  } finally {
    cargando.value = false
  }
}

async function guardarDescuento(d) {
  d.guardando = true
  try {
    const res = await apiClient.put(`/admin/parametros/descuentos/${d.descuento_id}`, {
      porcentaje: d.porcentaje,
      activo: d.activo,
      nombre: d.nombre,
    })
    notificarExito(res.data.message || 'Descuento institucional actualizado.')
  } catch (err) {
    notificarError(err.response?.data?.message || 'Error al actualizar el beneficio institucional.')
  } finally {
    d.guardando = false
  }
}

function alternarEstadoDescuento(d) {
  const accionTexto = d.activo ? 'desactivar' : 'activar'
  solicitarConfirmacion({
    titulo: d.activo ? '¿Desactivar descuento?' : '¿Activar descuento?',
    mensaje: `¿Estás seguro de ${accionTexto} el descuento para "${d.tipo_aspirante}"?`,
    textoBoton: d.activo ? 'Sí, desactivar' : 'Sí, activar',
    esInactivar: Boolean(d.activo),
    accion: async () => {
      d.activo = !d.activo
      await guardarDescuento(d)
    },
  })
}

// Filtros Reactivos Periodos
const periodosFiltrados = computed(() => {
  return periodos.value.filter((p) => {
    const estadoActual = p.estado || (p.activo ? 'en_desarrollo' : 'ejecutado')
    if (filtroEstadoPeriodo.value !== 'todos' && estadoActual !== filtroEstadoPeriodo.value) return false

    if (busquedaPeriodo.value.trim()) {
      const q = busquedaPeriodo.value.toLowerCase().trim()
      const cod = (p.codigo || '').toLowerCase()
      const anio = String(p.anio)
      return cod.includes(q) || anio.includes(q)
    }
    return true
  })
})

// Paginación de periodos académicos
const paginaPeriodos = ref(1)
const porPaginaPeriodos = ref(8)

watch([busquedaPeriodo, filtroEstadoPeriodo], () => {
  paginaPeriodos.value = 1
})

const periodosPaginados = computed(() => {
  const inicio = (paginaPeriodos.value - 1) * porPaginaPeriodos.value
  return periodosFiltrados.value.slice(inicio, inicio + porPaginaPeriodos.value)
})

// Filtros Reactivos Áreas
const areasFiltradas = computed(() => {
  return areas.value.filter((a) => {
    if (filtroEstadoArea.value === 'visibles' && !a.activo) return false
    if (filtroEstadoArea.value === 'ocultas' && a.activo) return false

    if (busquedaArea.value.trim()) {
      const q = busquedaArea.value.toLowerCase().trim()
      const nom = (a.nombre || '').toLowerCase()
      const desc = (a.descripcion || '').toLowerCase()
      return nom.includes(q) || desc.includes(q)
    }
    return true
  })
})

// Paginación de categorías / áreas
const paginaAreas = ref(1)
const porPaginaAreas = ref(8)

watch([busquedaArea, filtroEstadoArea], () => {
  paginaAreas.value = 1
})

const areasPaginadas = computed(() => {
  const inicio = (paginaAreas.value - 1) * porPaginaAreas.value
  return areasFiltradas.value.slice(inicio, inicio + porPaginaAreas.value)
})

// Acciones Periodo
function abrirModalPeriodo(periodo = null) {
  modalPeriodo.error = ''
  if (periodo) {
    modalPeriodo.modoEdicion = true
    modalPeriodo.id = periodo.periodo_academico_id
    modalPeriodo.form = {
      anio: periodo.anio,
      periodo: periodo.periodo,
      activo: Boolean(periodo.activo),
      fecha_inicio: periodo.fecha_inicio || '',
      fecha_fin: periodo.fecha_fin || '',
      observaciones: periodo.observaciones || '',
    }
  } else {
    modalPeriodo.modoEdicion = false
    modalPeriodo.id = null
    const anioActual = new Date().getFullYear()
    modalPeriodo.form = {
      anio: anioActual,
      periodo: 1,
      activo: true,
      fecha_inicio: '',
      fecha_fin: '',
      observaciones: '',
    }
  }
  modalPeriodo.visible = true
}

async function cambiarEstadoPeriodo(per, nuevoEstado) {
  try {
    const res = await apiClient.put(`/admin/parametros/periodos/${per.periodo_academico_id}`, {
      estado: nuevoEstado,
    })
    per.estado = nuevoEstado
    per.activo = nuevoEstado === 'en_desarrollo'
    notificarExito(res.data.message || 'Estado del periodo actualizado correctamente.')
    cargarParametros()
  } catch (err) {
    notificarError(err.response?.data?.message || 'Error al cambiar el estado del periodo.')
  }
}

function cerrarModalPeriodo() {
  if (modalPeriodo.guardando) return
  modalPeriodo.visible = false
}

async function guardarPeriodo() {
  modalPeriodo.guardando = true
  modalPeriodo.error = ''

  try {
    if (modalPeriodo.modoEdicion) {
      const res = await apiClient.put(`/admin/parametros/periodos/${modalPeriodo.id}`, {
        activo: modalPeriodo.form.activo,
        fecha_inicio: modalPeriodo.form.fecha_inicio || null,
        fecha_fin: modalPeriodo.form.fecha_fin || null,
        observaciones: modalPeriodo.form.observaciones || null,
      })
      notificarExito(res.data.message || 'Periodo actualizado correctamente.')
    } else {
      const res = await apiClient.post('/admin/parametros/periodos', {
        anio: modalPeriodo.form.anio,
        periodo: modalPeriodo.form.periodo,
        activo: modalPeriodo.form.activo,
        fecha_inicio: modalPeriodo.form.fecha_inicio || null,
        fecha_fin: modalPeriodo.form.fecha_fin || null,
        observaciones: modalPeriodo.form.observaciones || null,
      })
      notificarExito(res.data.message || 'Periodo académico habilitado exitosamente.')
    }

    modalPeriodo.visible = false
    await cargarDatos()
  } catch (err) {
    console.error('Error guardando periodo:', err)
    modalPeriodo.error = err.response?.data?.message || 'Error al procesar el periodo académico.'
  } finally {
    modalPeriodo.guardando = false
  }
}

const modalConfirmacion = reactive({
  visible: false,
  titulo: '',
  mensaje: '',
  textoBoton: 'Confirmar',
  esInactivar: true,
  procesando: false,
  accion: null,
})

function solicitarConfirmacion({ titulo, mensaje, textoBoton = 'Confirmar', esInactivar = true, accion }) {
  modalConfirmacion.titulo = titulo
  modalConfirmacion.mensaje = mensaje
  modalConfirmacion.textoBoton = textoBoton
  modalConfirmacion.esInactivar = esInactivar
  modalConfirmacion.accion = accion
  modalConfirmacion.procesando = false
  modalConfirmacion.visible = true
}

async function ejecutarConfirmacion() {
  if (!modalConfirmacion.accion || modalConfirmacion.procesando) return
  modalConfirmacion.procesando = true
  try {
    await modalConfirmacion.accion()
    modalConfirmacion.visible = false
  } finally {
    modalConfirmacion.procesando = false
  }
}

function alternarEstadoPeriodo(periodo) {
  const accionTexto = periodo.activo ? 'deshabilitar' : 'habilitar'
  solicitarConfirmacion({
    titulo: periodo.activo ? '¿Deshabilitar periodo académico?' : '¿Habilitar periodo académico?',
    mensaje: `¿Estás seguro de ${accionTexto} el periodo ${periodo.anio}-${periodo.periodo}?`,
    textoBoton: periodo.activo ? 'Sí, deshabilitar' : 'Sí, habilitar',
    esInactivar: Boolean(periodo.activo),
    accion: async () => {
      try {
        const res = await apiClient.patch(`/admin/parametros/periodos/${periodo.periodo_academico_id}/toggle-estado`)
        notificarExito(res.data.message)
        periodo.activo = !periodo.activo
        metricasPeriodos.value.activos = periodos.value.filter(p => p.activo).length
        metricasPeriodos.value.inactivos = periodos.value.filter(p => !p.activo).length
      } catch (err) {
        notificarError('No se pudo cambiar el estado del periodo.')
      }
    },
  })
}

function eliminarPeriodo(periodo) {
  if (periodo.ofertas_count > 0) return
  solicitarConfirmacion({
    titulo: '¿Eliminar periodo académico?',
    mensaje: `¿Estás seguro de eliminar permanentemente el periodo ${periodo.anio}-${periodo.periodo}?`,
    textoBoton: 'Sí, eliminar',
    esInactivar: true,
    accion: async () => {
      try {
        const res = await apiClient.delete(`/admin/parametros/periodos/${periodo.periodo_academico_id}`)
        notificarExito(res.data.message || 'Periodo académico eliminado.')
        await cargarDatos()
        notificarCambio('periodos_actualizados')
      } catch (err) {
        notificarError(err.response?.data?.message || 'No se pudo eliminar el periodo académico.')
      }
    },
  })
}

// Acciones Área
function abrirModalArea(area = null) {
  modalArea.error = ''
  if (area) {
    modalArea.modoEdicion = true
    modalArea.id = area.tipo_inscripcion_id
    modalArea.form = {
      nombre: area.nombre,
      descripcion: area.descripcion || '',
      color: area.color || '#C20E1A',
      activo: Boolean(area.activo),
    }
  } else {
    modalArea.modoEdicion = false
    modalArea.id = null
    modalArea.form = {
      nombre: '',
      descripcion: '',
      color: '#C20E1A',
      activo: true,
    }
  }
  modalArea.visible = true
}

function cerrarModalArea() {
  if (modalArea.guardando) return
  modalArea.visible = false
}

async function guardarArea() {
  modalArea.guardando = true
  modalArea.error = ''

  try {
    if (modalArea.modoEdicion) {
      const res = await apiClient.put(`/admin/parametros/areas/${modalArea.id}`, {
        nombre: modalArea.form.nombre,
        descripcion: modalArea.form.descripcion || null,
        color: modalArea.form.color,
        activo: modalArea.form.activo,
      })
      notificarExito(res.data.message || 'Categoría de filtrado actualizada.')
    } else {
      const res = await apiClient.post('/admin/parametros/areas', {
        nombre: modalArea.form.nombre,
        descripcion: modalArea.form.descripcion || null,
        color: modalArea.form.color,
        activo: modalArea.form.activo,
      })
      notificarExito(res.data.message || 'Nueva categoría añadida para los cursos.')
    }

    modalArea.visible = false
    await cargarDatos()
    notificarCambio('areas_actualizadas')
  } catch (err) {
    console.error('Error guardando categoría:', err)
    modalArea.error = err.response?.data?.message || 'Error al guardar la categoría.'
  } finally {
    modalArea.guardando = false
  }
}

function alternarEstadoArea(area) {
  const accionTexto = area.activo ? 'deshabilitar' : 'habilitar'
  solicitarConfirmacion({
    titulo: area.activo ? '¿Deshabilitar categoría?' : '¿Habilitar categoría?',
    mensaje: `¿Estás seguro de ${accionTexto} la categoría "${area.nombre}"?`,
    textoBoton: area.activo ? 'Sí, deshabilitar' : 'Sí, habilitar',
    esInactivar: Boolean(area.activo),
    accion: async () => {
      try {
        const res = await apiClient.patch(`/admin/parametros/areas/${area.tipo_inscripcion_id}/toggle-estado`)
        notificarExito(res.data.message)
        area.activo = !area.activo
        metricasAreas.value.visibles = areas.value.filter(a => a.activo).length
        metricasAreas.value.ocultas = areas.value.filter(a => !a.activo).length
        notificarCambio('areas_actualizadas')
      } catch (err) {
        notificarError('No se pudo modificar la visibilidad de la categoría.')
      }
    },
  })
}

function eliminarArea(area) {
  if (area.ofertas_count > 0) return
  solicitarConfirmacion({
    titulo: 'Eliminar categoría',
    mensaje: `¿Estás seguro de eliminar permanentemente la categoría "${area.nombre}"?`,
    textoBoton: 'Sí, eliminar',
    accion: async () => {
      try {
        const res = await apiClient.delete(`/admin/parametros/areas/${area.tipo_inscripcion_id}`)
        notificarExito(res.data.message)
        await cargarDatos()
        notificarCambio('areas_actualizadas')
      } catch (err) {
        notificarError(err.response?.data?.message || 'No se pudo eliminar la categoría.')
      }
    },
  })
}

onMounted(() => {
  cargarDatos()
})
</script>

<style scoped>
/* ==========================================================================
   PALETA INSTITUCIONAL UNIVALLE
   Rojo Principal:   #C20E1A
   Rojo Hover:       #9B1D1C
   Azul Marino:      #0B1C30
   Gris Fondo:       #F8FAFC
   ========================================================================== */

.parametros-section {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
  padding: 0.5rem 0;
}

/* ENCABEZADO */
.section-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1.5rem;
  flex-wrap: wrap;
}

.eyebrow {
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.1em;
  color: #c20e1a;
  text-transform: uppercase;
}

.page-title {
  font-size: 22px;
  font-weight: 800;
  color: #0f172a;
  margin: 0;
  letter-spacing: -0.4px;
  line-height: 1.2;
}

.page-subtitle {
  font-size: 13.5px;
  color: #64748b;
  max-width: 760px;
  line-height: 1.45;
  margin: 4px 0 0;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.btn-refresh {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  padding: 0.55rem 0.95rem;
  border-radius: 8px;
  font-size: 0.85rem;
  font-weight: 600;
  color: #475569;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-refresh:hover:not(:disabled) {
  background: #f1f5f9;
  border-color: #cbd5e1;
  color: #0f172a;
}

.refresh-icon {
  width: 16px;
  height: 16px;
}

.refresh-icon.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.btn-primary-action {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  background: #c20e1a;
  color: #ffffff;
  border: none;
  padding: 0.6rem 1.15rem;
  border-radius: 8px;
  font-size: 0.88rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s ease;
  box-shadow: 0 2px 4px rgba(194, 14, 26, 0.2);
}

.btn-primary-action:hover {
  background: #9b1d1c;
  transform: translateY(-1px);
}

.btn-primary-action svg {
  width: 17px;
  height: 17px;
}

/* ALERTAS */
.alert-box {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.85rem 1.25rem;
  border-radius: 8px;
  font-size: 0.88rem;
  font-weight: 600;
}

.alert-success {
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  color: #166534;
}

.alert-error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
}

.alert-icon {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
}

/* 2. KPIS GRID (ESTILO ESTANDARIZADO DE LA APLICACIÓN) */
.metricas-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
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
  transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
  cursor: pointer;
}

.metric-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
  border-color: #CBD5E1;
}

.metric-card.metric-selected {
  border-color: #C20E1A;
  box-shadow: 0 0 0 1.5px #C20E1A, 0 4px 12px rgba(194, 14, 26, 0.08);
  background: #FFFBFB;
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
  font-size: 0.78rem;
  color: #64748B;
  margin-top: 2px;
}

/* PESTAÑAS (TABS) */
.tabs-nav-bar {
  display: flex;
  gap: 0.5rem;
  border-bottom: 2px solid #e2e8f0;
  padding-bottom: 0;
}

.tab-btn {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.75rem 1.25rem;
  background: none;
  border: none;
  border-bottom: 3px solid transparent;
  margin-bottom: -2px;
  font-size: 0.92rem;
  font-weight: 700;
  color: #64748b;
  cursor: pointer;
  transition: all 0.2s ease;
}

.tab-btn:hover {
  color: #0b1c30;
}

.tab-btn.active {
  color: #c20e1a;
  border-bottom-color: #c20e1a;
}

.tab-svg {
  width: 18px;
  height: 18px;
}

.tab-badge {
  background: #f1f5f9;
  color: #475569;
  padding: 0.15rem 0.5rem;
  border-radius: 9999px;
  font-size: 0.75rem;
  font-weight: 800;
}

.tab-btn.active .tab-badge {
  background: #fef2f2;
  color: #c20e1a;
}

/* PANEL Y TOOLBAR */
.tab-panel {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.panel-toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
}

.search-input-wrap {
  position: relative;
  flex: 1;
  max-width: 420px;
}

.search-icon {
  position: absolute;
  left: 0.85rem;
  top: 50%;
  transform: translateY(-50%);
  width: 17px;
  height: 17px;
  color: #94a3b8;
}

.search-input {
  width: 100%;
  padding: 0.55rem 0.85rem 0.55rem 2.4rem;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 0.88rem;
  color: #0f172a;
  background: #ffffff;
}

.search-input:focus {
  outline: none;
  border-color: #c20e1a;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.1);
}

.filter-pills {
  display: flex;
  gap: 0.4rem;
}

.filter-pill {
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  padding: 0.4rem 0.8rem;
  border-radius: 9999px;
  font-size: 0.8rem;
  font-weight: 600;
  color: #64748b;
  cursor: pointer;
  transition: all 0.15s ease;
}

.filter-pill:hover {
  background: #e2e8f0;
  color: #1e293b;
}

.filter-pill.active {
  background: #0b1c30;
  color: #ffffff;
  border-color: #0b1c30;
}

/* TABLAS */
.table-container {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 0.88rem;
}

.data-table thead th {
  background: #f8fafc;
  color: #475569;
  font-size: 0.75rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: 0.85rem 1rem;
  border-bottom: 1px solid #e2e8f0;
}

.data-table tbody tr {
  border-bottom: 1px solid #f1f5f9;
  transition: background-color 0.15s ease;
}

.data-table tbody tr:hover {
  background-color: #f8fafc;
}

.data-table td {
  padding: 0.9rem 1rem;
  vertical-align: middle;
}

.code-badge {
  display: inline-block;
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  color: #0b1c30;
  font-weight: 800;
  font-size: 0.85rem;
  padding: 0.25rem 0.6rem;
  border-radius: 6px;
  font-family: monospace;
}

.periodo-tag {
  font-size: 0.84rem;
  color: #334155;
  font-weight: 600;
}

.date-range {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.82rem;
  color: #475569;
}

.arrow-sep {
  color: #94a3b8;
}

.pill-count {
  display: inline-block;
  background: #eff6ff;
  color: #1d4ed8;
  font-weight: 700;
  font-size: 0.78rem;
  padding: 0.2rem 0.55rem;
  border-radius: 9999px;
  border: 1px solid #dbeafe;
}

.pill-count.pill-zero {
  background: #f8fafc;
  color: #94a3b8;
  border-color: #e2e8f0;
}

.drive-sync-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  background: #f0fdf4;
  border: 1px solid #dcfce7;
  color: #15803d;
  font-size: 0.78rem;
  font-weight: 600;
  padding: 0.25rem 0.6rem;
  border-radius: 6px;
}

.drive-svg {
  width: 14px;
  height: 14px;
  stroke: #16a34a;
}

.status-badge {
  display: inline-block;
  font-size: 0.75rem;
  font-weight: 800;
  padding: 0.25rem 0.65rem;
  border-radius: 9999px;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.status-active {
  background: #dcfce7;
  color: #15803d;
}

.status-inactive {
  background: #f1f5f9;
  color: #64748b;
}

.text-right {
  text-align: right;
}

.action-buttons-wrap {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.5rem;
}

.btn-toggle {
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  color: #475569;
  font-size: 0.78rem;
  font-weight: 700;
  padding: 0.35rem 0.7rem;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-toggle:hover {
  border-color: #94a3b8;
  color: #0f172a;
}

.btn-toggle.btn-toggle-on {
  background: #fef2f2;
  border-color: #fecaca;
  color: #991b1b;
}

.btn-action-icon {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  color: #475569;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-action-icon svg {
  width: 15px;
  height: 15px;
}

.btn-action-icon:hover {
  background: #f1f5f9;
  border-color: #cbd5e1;
  color: #0f172a;
}

.btn-delete:hover:not(:disabled) {
  background: #fef2f2;
  border-color: #fecaca;
  color: #dc2626;
}

.btn-delete:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.btn-inactivate:hover {
  background: #fef2f2;
  border-color: #fecaca;
  color: #dc2626;
}

.btn-activate:hover {
  background: #ecfdf5;
  border-color: #a7f3d0;
  color: #059669;
}

.confirm-dialog-card {
  background: #ffffff;
  border-radius: 16px;
  width: 100%;
  max-width: 420px;
  padding: 1.75rem 1.5rem 1.5rem;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.confirm-icon-box {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1rem;
}

.confirm-icon-box svg {
  width: 26px;
  height: 26px;
}

.confirm-icon-box.icon-warn {
  background: #fef2f2;
  color: #dc2626;
}

.confirm-icon-box.icon-info {
  background: #ecfdf5;
  color: #059669;
}

.confirm-heading {
  margin: 0 0 0.5rem;
  font-size: 1.1rem;
  font-weight: 800;
  color: #0b1c30;
}

.confirm-text {
  margin: 0 0 1.4rem;
  font-size: 0.88rem;
  color: #475569;
  line-height: 1.5;
}

.confirm-actions-row {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  width: 100%;
}

.btn-confirm-action {
  border: none;
  border-radius: 8px;
  padding: 0.6rem 1.15rem;
  font-size: 0.86rem;
  font-weight: 700;
  color: #ffffff;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  transition: all 0.2s ease;
}

.btn-danger-confirm {
  background: #dc2626;
}

.btn-danger-confirm:hover:not(:disabled) {
  background: #b91c1c;
}

.btn-success-confirm {
  background: #059669;
}

.btn-success-confirm:hover:not(:disabled) {
  background: #047857;
}

/* ÁREAS CELL */
.area-brand-cell {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.area-dot {
  width: 12px;
  height: 12px;
  border-radius: 50%;
  flex-shrink: 0;
}

.area-name {
  font-weight: 800;
  color: #0b1c30;
  font-size: 0.92rem;
  display: block;
}

.area-slug {
  font-size: 0.75rem;
  color: #94a3b8;
  font-family: monospace;
}

.text-desc {
  font-size: 0.84rem;
  color: #475569;
  display: block;
  max-width: 380px;
}

.text-muted {
  color: #94a3b8;
  font-style: italic;
  font-size: 0.8rem;
}

.loading-state, .empty-state {
  padding: 3rem;
  text-align: center;
  color: #64748b;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.75rem;
}

.spinner {
  width: 28px;
  height: 28px;
  border: 3px solid #e2e8f0;
  border-top-color: #c20e1a;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

/* ==========================================================================
   MODALES (SIN DESENFOQUE, CIERRE CON DOBLE CLIC EN EL BACKDROP)
   ========================================================================== */
.modal-backdrop-nodrop {
  position: fixed;
  inset: 0;
  background-color: rgba(11, 28, 48, 0.6);
  /* SIN backdrop-filter: blur */
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 1.5rem;
}

.modal-card {
  background: #ffffff;
  border-radius: 14px;
  width: 100%;
  max-width: 600px;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 10px 10px -5px rgba(0, 0, 0, 0.08);
  overflow: hidden;
  animation: modalEnter 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes modalEnter {
  from { opacity: 0; transform: scale(0.96) translateY(8px); }
  to { opacity: 1; transform: scale(1) translateY(0); }
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid #e2e8f0;
  background: #fafafa;
}

.modal-eyebrow {
  font-size: 0.7rem;
  font-weight: 800;
  color: #c20e1a;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.modal-title {
  font-size: 1.25rem;
  font-weight: 800;
  color: #0b1c30;
  margin: 0.2rem 0 0;
}

.btn-close-modal {
  background: none;
  border: none;
  color: #64748b;
  width: 32px;
  height: 32px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-close-modal:hover {
  background: #e2e8f0;
  color: #0f172a;
}

.btn-close-modal svg {
  width: 18px;
  height: 18px;
}

.modal-form {
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 1.1rem;
}

.drive-notice-card {
  display: flex;
  align-items: flex-start;
  gap: 0.85rem;
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  border-radius: 8px;
  padding: 0.85rem 1rem;
}

.drive-notice-icon {
  width: 24px;
  height: 24px;
  color: #16a34a;
  flex-shrink: 0;
  margin-top: 0.1rem;
}

.drive-notice-text {
  font-size: 0.82rem;
  color: #166534;
  line-height: 1.4;
}

.drive-notice-text strong {
  display: block;
  margin-bottom: 0.2rem;
  color: #14532d;
}

.form-grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.form-label {
  font-size: 0.82rem;
  font-weight: 700;
  color: #334155;
}

.req {
  color: #dc2626;
}

.form-input, .form-select, .form-textarea {
  width: 100%;
  padding: 0.55rem 0.75rem;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 0.88rem;
  color: #0f172a;
  background: #ffffff;
  font-family: inherit;
}

.form-input:focus, .form-select:focus, .form-textarea:focus {
  outline: none;
  border-color: #c20e1a;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.1);
}

.field-hint {
  font-size: 0.75rem;
  color: #64748b;
}

.checkbox-row {
  margin-top: 0.2rem;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.84rem;
  font-weight: 600;
  color: #334155;
  cursor: pointer;
}

.native-checkbox {
  width: 17px;
  height: 17px;
  accent-color: #c20e1a;
  cursor: pointer;
}

.color-picker-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.color-picker-input {
  width: 40px;
  height: 38px;
  padding: 0;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  cursor: pointer;
}

.color-hex-tag {
  font-size: 0.82rem;
  font-weight: 700;
  color: #475569;
  font-family: monospace;
}

.color-presets {
  display: flex;
  gap: 0.35rem;
}

.preset-btn {
  width: 22px;
  height: 22px;
  border-radius: 50%;
  border: 2px solid #ffffff;
  box-shadow: 0 0 0 1px #cbd5e1;
  cursor: pointer;
  transition: transform 0.15s ease;
}

.preset-btn:hover {
  transform: scale(1.15);
}

.modal-error-box {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
  padding: 0.65rem 0.9rem;
  border-radius: 6px;
  font-size: 0.82rem;
  font-weight: 600;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  margin-top: 0.5rem;
  padding-top: 1rem;
  border-top: 1px solid #e2e8f0;
}

.btn-secondary {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #475569;
  padding: 0.6rem 1.1rem;
  border-radius: 8px;
  font-size: 0.88rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-secondary:hover:not(:disabled) {
  background: #f1f5f9;
  color: #0f172a;
}

.btn-submit {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  background: #c20e1a;
  color: #ffffff;
  border: none;
  padding: 0.6rem 1.25rem;
  border-radius: 8px;
  font-size: 0.88rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-submit:hover:not(:disabled) {
  background: #9b1d1c;
}

.btn-submit:disabled, .btn-secondary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.4);
  border-top-color: #ffffff;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

/* TRANSITIONS */
.fade-enter-active, .fade-leave-active {
  transition: opacity 0.2s ease;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
}

.modal-fade-enter-active, .modal-fade-leave-active {
  transition: opacity 0.2s ease;
}
.modal-fade-enter-from, .modal-fade-leave-to {
  opacity: 0;
}

@media (max-width: 768px) {
  .section-header {
    flex-direction: column;
  }
  .header-actions {
    width: 100%;
    justify-content: space-between;
  }
  .panel-toolbar {
    flex-direction: column;
    align-items: stretch;
  }
  .search-input-wrap {
    max-width: 100%;
  }
  .form-grid-2 {
    grid-template-columns: 1fr;
  }
}

/* Descuentos Institucionales Styles */
.descuentos-header-info {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  background: #EFF6FF;
  border: 1px solid #BFDBFE;
  border-radius: 8px;
  padding: 1rem 1.25rem;
  width: 100%;
}

.descuentos-header-info .info-svg {
  width: 22px;
  height: 22px;
  color: #1D4ED8;
  flex-shrink: 0;
  margin-top: 2px;
}

.descuentos-header-info strong {
  display: block;
  font-size: 0.92rem;
  color: #1E3A8A;
  margin-bottom: 2px;
}

.descuentos-header-info p {
  font-size: 0.82rem;
  color: #1E40AF;
  margin: 0;
  line-height: 1.4;
}

.role-cell {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.role-title {
  font-size: 13px;
  font-weight: 700;
  color: #0F172A;
}

.role-sub {
  font-size: 11px;
  color: #64748B;
}

.edit-inline-input {
  width: 100%;
  max-width: 320px;
  height: 36px;
  padding: 6px 10px;
  border: 1px solid #CBD5E1;
  border-radius: 6px;
  font-size: 13px;
  color: #0F172A;
  font-family: inherit;
  box-sizing: border-box;
  background: #FFFFFF;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.edit-inline-input:focus {
  border-color: #C20E1A;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.12);
  outline: none;
}

.th-pct-col {
  min-width: 140px;
  width: 140px;
  text-align: center;
}

.td-pct-col {
  text-align: center;
  vertical-align: middle;
}

.th-estado-col,
.td-estado-col {
  min-width: 110px;
  width: 110px;
  text-align: center;
}

.pct-input-wrap {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  margin: 0 auto;
}

.edit-inline-pct {
  width: 76px;
  height: 36px;
  padding: 4px 8px;
  border: 1px solid #CBD5E1;
  border-radius: 6px;
  text-align: center;
  font-size: 13.5px;
  font-weight: 700;
  color: #15803D;
  background: #FFFFFF;
  font-family: inherit;
  box-sizing: border-box;
  transition: all 0.15s ease;
}

.edit-inline-pct:focus {
  border-color: #15803D;
  box-shadow: 0 0 0 3px rgba(21, 128, 61, 0.14);
  outline: none;
}

.pct-symbol {
  font-size: 13.5px;
  font-weight: 700;
  color: #15803D;
}

.btn-save-inline {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: #C20E1A;
  color: #FFFFFF;
  border: none;
  padding: 6px 14px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-save-inline:hover:not(:disabled) {
  background: #9B1D1C;
}

.btn-save-inline:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-svg-sm {
  width: 14px;
  height: 14px;
}
</style>
