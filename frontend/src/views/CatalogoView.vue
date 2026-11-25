<template>
  <div class="catalogo-layout">
    <!-- ============================================================== -->
    <!-- HEADER INSTITUCIONAL (MAINHEADER - FIGMA FRAME 1 49:622)       -->
    <!-- ============================================================== -->
    <header class="main-header">
      <div class="header-container">
        <!-- Logo e Identidad Institucional -->
        <div class="institutional-brand" @click="router.push('/')">
          <img
            src="/logo-univalle-seccional-palmira.png"
            alt="Universidad del Valle - Seccional Palmira"
            class="header-logo"
          />
          <div class="institutional-texts">
            <span class="univ-name">Universidad del Valle</span>
            <span class="campus-name">SECCIONAL PALMIRA</span>
          </div>
        </div>

        <!-- Badge Educación Continua -->
        <div class="edu-continua-badge">
          <span>EDUCACIÓN CONTINUA</span>
        </div>

        <!-- Navegación Principal -->
        <nav class="main-nav" aria-label="Navegación principal">
          <router-link to="/" class="nav-link active">
            Oferta Académica
            <span class="active-indicator" aria-hidden="true"></span>
          </router-link>
          <router-link
            v-if="authStore.isAuthenticated"
            to="/mis-inscripciones"
            class="nav-link"
          >
            Mis Inscripciones
          </router-link>
          <a href="#ayuda-soporte" class="nav-link" @click.prevent="mostrarAyuda = true">
            Ayuda y Soporte
          </a>
        </nav>

        <!-- Selector de Idioma / Accesibilidad -->
        <div class="lang-selector" title="Idioma: Español">
          <svg class="globe-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10" />
            <line x1="2" y1="12" x2="22" y2="12" />
            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
          </svg>
          <span class="lang-text">ES</span>
        </div>

        <!-- Acciones de Usuario -->
        <div class="header-actions">
          <template v-if="!authStore.isAuthenticated">
            <button
              type="button"
              class="btn-action btn-login"
              @click="router.push('/login')"
              id="btn-iniciar-sesion"
            >
              INICIAR SESIÓN
            </button>
            <button
              type="button"
              class="btn-action btn-register"
              @click="abrirRegistroModal"
              id="btn-registrarse"
            >
              REGISTRARME
            </button>
          </template>

          <template v-else>
            <div class="user-session-bar">
              <!-- Botón de Notificaciones -->
              <div class="notif-wrapper" ref="notifRef">
                <button
                  type="button"
                  class="btn-notif-bell"
                  @click.stop="toggleNotificaciones"
                  :aria-expanded="mostrarNotificaciones"
                  title="Notificaciones"
                  id="btn-notificaciones"
                >
                  <svg class="bell-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                    <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                  </svg>
                  <span v-if="notificacionesNoLeidas > 0" class="notif-badge">
                    {{ notificacionesNoLeidas }}
                  </span>
                </button>

                <!-- Panel Flotante de Notificaciones -->
                <transition name="dropdown-fade">
                  <div v-if="mostrarNotificaciones" class="notif-popover">
                    <div class="notif-popover-header">
                      <span class="popover-title">Notificaciones</span>
                      <button
                        v-if="notificacionesNoLeidas > 0"
                        type="button"
                        class="btn-mark-read"
                        @click="marcarTodasLeidas"
                      >
                        Marcar leídas
                      </button>
                    </div>

                    <div class="notif-popover-list">
                      <div
                        v-for="notif in listaNotificaciones"
                        :key="notif.id"
                        class="notif-popover-item"
                        :class="{ 'item-unread': !notif.leida }"
                        @click="notif.leida = true"
                      >
                        <div class="notif-bullet" :class="{ active: !notif.leida }"></div>
                        <div class="notif-text-wrap">
                          <strong class="notif-item-title">{{ notif.titulo }}</strong>
                          <p class="notif-item-desc">{{ notif.mensaje }}</p>
                          <span class="notif-item-time">{{ notif.tiempo }}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </transition>
              </div>

              <!-- Separador vertical sutil -->
              <div class="user-divider" aria-hidden="true"></div>

              <!-- Perfil del Aspirante con Menú Desplegable -->
              <div class="user-menu-wrapper" ref="menuRef">
                <button
                  type="button"
                  class="user-profile-button"
                  @click.stop="toggleMenuUsuario"
                  :aria-expanded="mostrarMenuUsuario"
                  aria-haspopup="true"
                  id="btn-perfil-aspirante"
                >
                  <!-- Avatar Circular con Iniciales -->
                  <div class="user-avatar-circle" aria-hidden="true">
                    {{ inicialesUsuario }}
                  </div>

                  <!-- Textos: Nombre y Rol -->
                  <div class="user-details-box">
                    <span class="user-full-name">{{ nombreCortoUsuario }}</span>
                    <span class="user-role-chip">{{ etiquetaRol }}</span>
                  </div>

                  <!-- Flecha Desplegable -->
                  <svg
                    class="chevron-arrow"
                    :class="{ 'rotate-180': mostrarMenuUsuario }"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    aria-hidden="true"
                  >
                    <polyline points="6 9 12 15 18 9" />
                  </svg>
                </button>

                <!-- Menú Desplegable de Usuario -->
                <transition name="dropdown-fade">
                  <div v-if="mostrarMenuUsuario" class="user-dropdown-panel" role="menu">
                    <div class="user-dropdown-identity">
                      <span class="dropdown-user-title">{{ nombreCompletoUsuario }}</span>
                      <span class="dropdown-user-subtitle">{{ authStore.user?.email || authStore.user?.nombre_usuario }}</span>
                    </div>

                    <div class="panel-divider"></div>

                    <button
                      v-if="authStore.isAdmin"
                      type="button"
                      class="dropdown-action-item"
                      role="menuitem"
                      @click="router.push('/admin')"
                      id="menu-panel-admin"
                    >
                      <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect width="7" height="9" x="3" y="3" rx="1" />
                        <rect width="7" height="5" x="14" y="3" rx="1" />
                        <rect width="7" height="9" x="14" y="12" rx="1" />
                        <rect width="7" height="5" x="3" y="16" rx="1" />
                      </svg>
                      <span>Panel administrativo</span>
                    </button>

                    <button
                      type="button"
                      class="dropdown-action-item"
                      role="menuitem"
                      @click="abrirInscripcionesModal"
                      id="menu-mis-inscripciones"
                    >
                      <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                      </svg>
                      <span>Mis inscripciones</span>
                    </button>

                    <button
                      type="button"
                      class="dropdown-action-item"
                      role="menuitem"
                      @click="abrirConfiguracionModal"
                      id="menu-configuracion"
                    >
                      <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="3" />
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z" />
                      </svg>
                      <span>Configuración</span>
                    </button>

                    <div class="panel-divider"></div>

                    <button
                      type="button"
                      class="dropdown-action-item item-logout"
                      role="menuitem"
                      @click="cerrarSesionSegura"
                      id="btn-cerrar-sesion-menu"
                    >
                      <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <polyline points="16 17 21 12 16 7" />
                        <line x1="21" y1="12" x2="9" y2="12" />
                      </svg>
                      <span>Cerrar sesión</span>
                    </button>
                  </div>
                </transition>
              </div>
            </div>
          </template>
        </div>
      </div>
    </header>

    <!-- Sub-banner Institucional Superior -->
    <div class="sub-header-bar">
      <div class="sub-header-content">
        <span class="sub-header-quote">Educación para seguir creciendo</span>
        <div class="category-tabs">
          <button
            type="button"
            class="cat-tab"
            :class="{ active: categoriaActiva === 'Todos' }"
            @click="categoriaActiva = 'Todos'"
          >
            Todos
          </button>
          <button
            type="button"
            class="cat-tab"
            :class="{ active: categoriaActiva === 'Cursos' }"
            @click="categoriaActiva = 'Cursos'"
          >
            Cursos
          </button>
          <button
            type="button"
            class="cat-tab"
            :class="{ active: categoriaActiva === 'Diplomados' }"
            @click="categoriaActiva = 'Diplomados'"
          >
            Diplomados
          </button>
          <button
            type="button"
            class="cat-tab"
            :class="{ active: categoriaActiva === 'Talleres' }"
            @click="categoriaActiva = 'Talleres'"
          >
            Talleres
          </button>
        </div>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- CONTENIDO PRINCIPAL: SIDEBAR + GRILLA DE PROGRAMAS             -->
    <!-- ============================================================== -->
    <div class="catalog-main-layout">
      <!-- SIDEBAR DE FILTROS (EXPLORAR) -->
      <aside class="sidebar-filters" aria-label="Filtros de oferta académica">
        <div class="sidebar-header">
          <span class="sidebar-tag">EXPLORAR</span>
          <div class="sidebar-title-item">
            <svg class="compass-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" />
              <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76" />
            </svg>
            <span class="sidebar-title-text">Todos los programas</span>
          </div>
        </div>

        <div class="filter-divider"></div>

        <!-- Búsqueda rápida -->
        <div class="search-box">
          <label for="input-busqueda" class="filter-label">Buscar programa</label>
          <div class="search-input-wrapper">
            <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
              id="input-busqueda"
              v-model="ofertasStore.busquedaTexto"
              type="text"
              placeholder="Ej. Python, Proyectos..."
              class="search-input"
            />
          </div>
        </div>

        <div class="filter-group">
          <h3 class="filter-heading">Filtrar por</h3>

          <!-- Filtro Modalidad -->
          <div class="filter-subgroup">
            <h4 class="filter-subheading">Modalidad</h4>
            <div class="radio-options">
              <label
                v-for="mod in ['Todas', 'Virtual', 'Presencial']"
                :key="mod"
                class="radio-label"
                :class="{ selected: ofertasStore.filtroModalidad === mod }"
              >
                <input
                  type="radio"
                  name="modalidad"
                  :value="mod"
                  v-model="ofertasStore.filtroModalidad"
                  class="custom-radio"
                />
                <span>{{ mod }}</span>
              </label>
            </div>
          </div>

          <div class="filter-divider"></div>

          <!-- Filtro Área de Interés -->
          <div class="filter-subgroup">
            <h4 class="filter-subheading">Área de interés</h4>
            <div class="radio-options">
              <label
                v-for="area in ['Todas', 'Tecnología', 'Negocios', 'Diseño', 'Salud']"
                :key="area"
                class="radio-label"
                :class="{ selected: ofertasStore.filtroArea === area }"
              >
                <input
                  type="radio"
                  name="area"
                  :value="area"
                  v-model="ofertasStore.filtroArea"
                  class="custom-radio"
                />
                <span>{{ area }}</span>
              </label>
            </div>
          </div>

          <div class="filter-divider"></div>

          <!-- Filtro Duración -->
          <div class="filter-subgroup">
            <h4 class="filter-subheading">Duración</h4>
            <select v-model="ofertasStore.filtroDuracion" class="duration-select">
              <option value="Cualquier duración">Cualquier duración</option>
              <option value="Corto (< 30 horas)">Corto (&lt; 30 horas)</option>
              <option value="Medio (30-40 horas)">Medio (30-40 horas)</option>
              <option value="Extendido (> 40 horas)">Extendido (&gt; 40 horas)</option>
            </select>
          </div>

          <!-- Botón Limpiar Filtros -->
          <button
            type="button"
            class="btn-clear-filters"
            @click="ofertasStore.limpiarFiltros()"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="clear-icon">
              <path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
            </svg>
            Limpiar filtros
          </button>
        </div>

        <div class="sidebar-footer-brand">
          <span>Universidad del Valle</span>
          <small>Seccional Palmira • Valle del Cauca</small>
        </div>
      </aside>

      <!-- SECCIÓN CATÁLOGO DE PROGRAMAS -->
      <main class="catalog-content">
        <!-- Encabezado de la sección -->
        <header class="catalog-section-header">
          <div class="catalog-title-group">
            <span class="academic-eyebrow">OFERTA ACADÉMICA</span>
            <h1 class="academic-title">Explora nuestros cursos</h1>
            <p class="academic-subtitle">Encuentra nuevas oportunidades de aprendizaje certificadas.</p>
          </div>

          <div class="catalog-count-badge">
            <span class="count-number">{{ programasMostrados.length }}</span>
            <span class="count-label">programas disponibles</span>
          </div>
        </header>

        <!-- Indicador de carga -->
        <div v-if="ofertasStore.cargando" class="loading-state">
          <div class="spinner"></div>
          <p>Cargando oferta académica oficial...</p>
        </div>

        <!-- Sin resultados -->
        <div v-else-if="programasMostrados.length === 0" class="empty-state">
          <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10" />
            <line x1="8" y1="12" x2="16" y2="12" />
          </svg>
          <h3>No se encontraron cursos con estos filtros</h3>
          <p>Intenta cambiar los criterios de búsqueda o limpia los filtros para ver toda la oferta.</p>
          <button type="button" class="btn-reset" @click="ofertasStore.limpiarFiltros()">
            Restablecer todos los filtros
          </button>
        </div>

        <!-- Grilla de Tarjetas de Cursos (Frame 1) -->
        <template v-else>
          <div class="courses-grid">
            <article
              v-for="curso in cursosPaginados"
              :key="curso.oferta_academica_id"
              class="course-card"
            >
              <!-- Imagen / Banner de cabecera con badge de modalidad -->
              <div
                class="card-cover"
                :class="'cover-' + (curso.area ? curso.area.toLowerCase() : 'general')"
                :style="curso.imagen_url ? { backgroundImage: 'url(' + curso.imagen_url + ')', backgroundSize: 'cover', backgroundPosition: 'center' } : {}"
              >
                <div class="card-cover-overlay"></div>
                <span class="modality-pill" :class="'pill-' + curso.modalidad.toLowerCase()">
                  {{ curso.modalidad.toUpperCase() }}
                </span>
                <span class="area-pill">{{ curso.area }}</span>
                <span v-if="estaInscrito(curso.oferta_academica_id)" class="enrolled-badge-cover">
                  ✔ Ya Inscrito
                </span>
              </div>

              <!-- Contenido de la Tarjeta -->
              <div class="card-body">
                <h2 class="course-card-title">{{ curso.nombre }}</h2>
                <p class="course-card-desc">{{ curso.descripcion }}</p>

                <div class="card-metadata">
                  <span class="course-type-hours">
                    {{ curso.categoria?.nombre || 'Curso' }} · {{ curso.intensidad_horaria }} horas
                  </span>
                  <span class="course-price">
                    {{ formatearPrecio(curso.precio_base) }}
                  </span>
                </div>

                <div class="card-actions">
                  <button
                    type="button"
                    class="btn-ver-mas"
                    @click="abrirDetalleCurso(curso)"
                    :aria-label="'Ver detalles del curso ' + curso.nombre"
                  >
                    <span>Ver más</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="arrow-icon">
                      <line x1="5" y1="12" x2="19" y2="12" />
                      <polyline points="12 5 19 12 12 19" />
                    </svg>
                  </button>

                  <button
                    v-if="estaInscrito(curso.oferta_academica_id)"
                    type="button"
                    class="btn-inscribir-card btn-inscribir-card-enrolled"
                    @click="irAMisInscripciones"
                    title="Ya estás inscrito en este programa. Haz clic para consultar tu estado."
                  >
                    ✔ Ya Inscrito
                  </button>
                  <button
                    v-else
                    type="button"
                    class="btn-inscribir-card"
                    @click="abrirDetalleCurso(curso)"
                    title="Inscribirme en este programa"
                  >
                    Inscribirme
                  </button>
                </div>
              </div>
            </article>
          </div>

          <!-- Paginación Institucional de Cursos para Aspirantes -->
          <div class="catalogo-pagination-wrapper">
            <PaginacionInstitucional
              v-model:paginaActual="paginaActual"
              v-model:porPagina="porPagina"
              :totalElementos="programasMostrados.length"
              etiqueta="cursos ofertados"
              :opcionesPorPagina="[6, 9, 12, 24]"
            />
          </div>
        </template>
      </main>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL DE DETALLE DEL CURSO (EXPANDIDO Y DETALLADO)             -->
    <!-- ============================================================== -->
    <div v-if="cursoSeleccionado" class="modal-backdrop" @dblclick.self="cerrarModal">
      <div class="modal-card modal-card-detailed" role="dialog" aria-modal="true">
        <header
          class="modal-header"
          :style="cursoSeleccionado.imagen_url ? { backgroundImage: 'linear-gradient(135deg, rgba(255,255,255,0.95), rgba(255,255,255,0.90)), url(' + cursoSeleccionado.imagen_url + ')', backgroundSize: 'cover', backgroundPosition: 'center' } : {}"
        >
          <div class="modal-title-wrap">
            <div class="modal-badges-row">
              <span class="modality-pill" :class="'pill-' + (cursoSeleccionado.modalidad || 'presencial').toLowerCase()">
                {{ (cursoSeleccionado.modalidad || 'Presencial').toUpperCase() }}
              </span>
              <span class="area-pill">{{ cursoSeleccionado.area || cursoSeleccionado.categoria?.nombre || 'Educación Continua' }}</span>
              <span class="code-pill">CÓD: OF-{{ String(cursoSeleccionado.oferta_academica_id).padStart(4, '0') }}</span>
              <span class="campus-pill">Seccional Palmira</span>
            </div>
            <h2 class="modal-title">{{ cursoSeleccionado.nombre }}</h2>
          </div>
          <button type="button" class="btn-close-modal" @click="cerrarModal" aria-label="Cerrar modal">
            &times;
          </button>
        </header>

        <div class="modal-body modal-body-scrollable">
          <!-- Banner Resumen de Inversión y Cupos -->
          <div class="course-highlight-bar">
            <div class="highlight-item">
              <span class="hl-label">Inversión del programa</span>
              <strong class="hl-value hl-price">{{ formatearPrecio(cursoSeleccionado.precio_base) }}</strong>
            </div>
            <div class="highlight-item">
              <span class="hl-label">Disponibilidad de cupos</span>
              <strong class="hl-value hl-cupos">
                {{ Math.max(0, (cursoSeleccionado.cupo_maximo || 30) - (cursoSeleccionado.inscritos_confirmados || 0)) }} disponibles
              </strong>
              <span class="hl-sub">de {{ cursoSeleccionado.cupo_maximo || 30 }} cupos máximos</span>
            </div>
            <div class="highlight-item">
              <span class="hl-label">Estado de la convocatoria</span>
              <span class="status-chip chip-open">Inscripción Abierta</span>
            </div>
          </div>

          <!-- Aviso de Ya Inscrito en el Modal -->
          <div v-if="estaInscrito(cursoSeleccionado.oferta_academica_id)" class="already-enrolled-modal-banner">
            <div class="aemb-icon">✔</div>
            <div class="aemb-content">
              <strong>Ya te encuentras postulado a este programa académico</strong>
              <p>
                Radicado institucional: <code>#INS-{{ obtenerInscripcion(cursoSeleccionado.oferta_academica_id)?.inscripcion_id }}</code> ·
                Estado: <span class="aemb-status-chip">{{ (obtenerInscripcion(cursoSeleccionado.oferta_academica_id)?.estado_inscripcion || 'en espera').toUpperCase() }}</span>
              </p>
            </div>
            <button type="button" class="btn-aemb-view" @click="irAMisInscripciones">
              Ver estado &rarr;
            </button>
          </div>

          <!-- Descripción del Programa -->
          <div class="modal-section-block">
            <h3 class="section-block-title">
              <svg class="block-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="16" x2="12" y2="12"/>
                <line x1="12" y1="8" x2="12.01" y2="8"/>
              </svg>
              Descripción del Programa
            </h3>
            <p class="modal-description-full">
              {{ cursoSeleccionado.descripcion || 'Programa de formación y actualización académica enfocado en el desarrollo de competencias prácticas, avalado por la Universidad del Valle Seccional Palmira.' }}
            </p>
          </div>

          <!-- Cuadrícula de Especificaciones Clave -->
          <div class="modal-section-block">
            <h3 class="section-block-title">
              <svg class="block-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                <line x1="16" y1="2" x2="16" y2="6"/>
                <line x1="8" y1="2" x2="8" y2="6"/>
                <line x1="3" y1="10" x2="21" y2="10"/>
              </svg>
              Información Académica y Calendario
            </h3>

            <div class="detailed-info-grid">
              <div class="spec-card">
                <span class="spec-label">Modalidad</span>
                <strong class="spec-val">{{ cursoSeleccionado.modalidad || 'Presencial' }}</strong>
                <span class="spec-desc">Campus Palmira / Plataforma Virtual</span>
              </div>

              <div class="spec-card">
                <span class="spec-label">Intensidad Horaria</span>
                <strong class="spec-val">{{ cursoSeleccionado.intensidad_horaria || 40 }} Horas</strong>
                <span class="spec-desc">Certificables institucionalmente</span>
              </div>

              <div class="spec-card">
                <span class="spec-label">Periodo Académico</span>
                <strong class="spec-val">{{ formatearPeriodo(cursoSeleccionado.periodo_academico) }}</strong>
                <span class="spec-desc">Semestre académico vigente</span>
              </div>

              <div class="spec-card">
                <span class="spec-label">Apertura Inscripciones</span>
                <strong class="spec-val">{{ formatearFechaTexto(cursoSeleccionado.fecha_apertura, 'Convocatoria vigente') }}</strong>
                <span class="spec-desc">Inicio del proceso de registro</span>
              </div>

              <div class="spec-card">
                <span class="spec-label">Cierre de Inscripciones</span>
                <strong class="spec-val text-red">{{ formatearFechaTexto(cursoSeleccionado.fecha_cierre_inscripciones, 'Hasta completar cupos') }}</strong>
                <span class="spec-desc">Fecha límite para enviar soportes</span>
              </div>

              <div class="spec-card">
                <span class="spec-label">Fecha oportuna de inicio de clases</span>
                <strong class="spec-val text-blue">{{ formatearFechaTexto(cursoSeleccionado.fecha_inicio) }}</strong>
                <span class="spec-desc">Primera sesión académica</span>
              </div>

              <div class="spec-card">
                <span class="spec-label">Fecha de Finalización</span>
                <strong class="spec-val">{{ formatearFechaTexto(cursoSeleccionado.fecha_fin) }}</strong>
                <span class="spec-desc">Cierre y entrega de certificaciones</span>
              </div>

              <div class="spec-card">
                <span class="spec-label">Docente(s) a Cargo</span>
                <strong class="spec-val">
                  {{ (cursoSeleccionado.docentes && cursoSeleccionado.docentes.length > 0)
                    ? cursoSeleccionado.docentes.map(d => d.nombres_apellidos).join(', ')
                    : 'Docente institucional asignado' }}
                </strong>
                <span class="spec-desc">Docente certificado Univalle</span>
              </div>
            </div>
          </div>

          <!-- Documentos Requeridos para la Inscripción -->
          <div class="modal-section-block requirements-block">
            <h3 class="section-block-title">
              <svg class="block-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="16" y1="13" x2="8" y2="13"/>
                <line x1="16" y1="17" x2="8" y2="17"/>
                <polyline points="10 9 9 9 8 9"/>
              </svg>
              Documentos Requeridos para Formalizar Inscripción
            </h3>
            <p class="requirements-intro">
              En el siguiente paso podrás descargar las plantillas oficiales y subir tus documentos en formato PDF o imagen (máx. 2 MB cada uno):
            </p>
            <div class="docs-checklist">
              <div class="doc-check-item">
                <span class="check-bullet">1</span>
                <div>
                  <strong>Documento de Identidad</strong>
                  <p>Cédula de ciudadanía, tarjeta de identidad o documento válido al 150%.</p>
                </div>
              </div>
              <div class="doc-check-item">
                <span class="check-bullet">2</span>
                <div>
                  <strong>Ficha de Inscripción Diligenciada</strong>
                  <p>Formato institucional descargable firmado por el aspirante.</p>
                </div>
              </div>
              <div class="doc-check-item">
                <span class="check-bullet">3</span>
                <div>
                  <strong>Comprobante de Pago</strong>
                  <p>Consignación bancaria o recibo de caja de los derechos de matrícula.</p>
                </div>
              </div>
              <div class="doc-check-item">
                <span class="check-bullet">4</span>
                <div>
                  <strong>Consentimiento Informado (Menores de edad)</strong>
                  <p>Obligatorio exclusivamente para aspirantes menores de 18 años, firmado por el acudiente.</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Beneficios Institucionales -->
          <div class="benefit-box-modal">
            <h4>Beneficios para la Comunidad Univalle:</h4>
            <ul>
              <li>Descuentos aplicables a egresados, estudiantes y personal universitario.</li>
              <li>Certificación oficial emitida por la Universidad del Valle Seccional Palmira.</li>
              <li>Opción de liquidación en cuotas autorizadas para programas elegibles.</li>
            </ul>
          </div>
        </div>

        <footer class="modal-footer">
          <button type="button" class="btn-secondary" @click="cerrarModal">
            Cerrar
          </button>
          <button
            v-if="estaInscrito(cursoSeleccionado.oferta_academica_id)"
            type="button"
            class="btn-primary btn-inscribir-modal btn-modal-already-enrolled"
            @click="irAMisInscripciones"
          >
            <span>✔ Ya Inscrito · Consultar Estado</span>
            <svg class="btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="5" y1="12" x2="19" y2="12" />
              <polyline points="12 5 19 12 12 19" />
            </svg>
          </button>
          <button
            v-else
            type="button"
            class="btn-primary btn-inscribir-modal"
            @click="iniciarInscripcion(cursoSeleccionado)"
          >
            <span>Inscribirme en este programa</span>
            <svg class="btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="5" y1="12" x2="19" y2="12" />
              <polyline points="12 5 19 12 12 19" />
            </svg>
          </button>
        </footer>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL DE AYUDA Y SOPORTE                                      -->
    <!-- ============================================================== -->
    <div v-if="mostrarAyuda" class="modal-backdrop" @dblclick.self="mostrarAyuda = false">
      <div class="modal-card modal-support">
        <header
          class="modal-header"
          :style="cursoSeleccionado.imagen_url ? { backgroundImage: 'linear-gradient(135deg, rgba(255,255,255,0.95), rgba(255,255,255,0.90)), url(' + cursoSeleccionado.imagen_url + ')', backgroundSize: 'cover', backgroundPosition: 'center' } : {}"
        >
          <h2 class="modal-title">Ayuda y Soporte Institucional</h2>
          <button type="button" class="btn-close-modal" @click="mostrarAyuda = false">&times;</button>
        </header>
        <div class="modal-body">
          <p>
            El Sistema Integrado de Educación Continua de la <strong>Universidad del Valle Seccional Palmira</strong>
            permite consultar, inscribirse y gestionar certificaciones académicas oficiales.
          </p>
          <div class="support-channels">
            <div class="support-item">
              <strong>Atención Presencial:</strong>
              <span>Carrera 31 # 44-53, Palmira, Valle del Cauca. Edificio Administrativo.</span>
            </div>
            <div class="support-item">
              <strong>Correo Institucional:</strong>
              <span>educacioncontinua.palmira@correounivalle.edu.co</span>
            </div>
            <div class="support-item">
              <strong>Teléfono PBX:</strong>
              <span>+57 (602) 271 8000 Ext. 3100</span>
            </div>
          </div>
        </div>
        <footer class="modal-footer">
          <button type="button" class="btn-primary" @click="mostrarAyuda = false">Entendido</button>
        </footer>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL DE CONFIGURACIÓN (ASPIRANTE)                             -->
    <!-- ============================================================== -->
    <div v-if="mostrarModalConfiguracion" class="modal-backdrop" @dblclick.self="mostrarModalConfiguracion = false">
      <div class="modal-card" role="dialog" aria-modal="true">
        <header
          class="modal-header"
          :style="cursoSeleccionado.imagen_url ? { backgroundImage: 'linear-gradient(135deg, rgba(255,255,255,0.95), rgba(255,255,255,0.90)), url(' + cursoSeleccionado.imagen_url + ')', backgroundSize: 'cover', backgroundPosition: 'center' } : {}"
        >
          <div class="modal-title-wrap">
            <span class="modality-pill pill-presencial">CUENTA INSTITUCIONAL</span>
            <h2 class="modal-title">Configuración del Perfil</h2>
          </div>
          <button type="button" class="btn-close-modal" @click="mostrarModalConfiguracion = false" aria-label="Cerrar modal">&times;</button>
        </header>

        <div class="modal-body">
          <div class="config-profile-header">
            <div class="config-avatar">{{ inicialesUsuario }}</div>
            <div class="config-meta">
              <h4>{{ nombreCompletoUsuario }}</h4>
              <span class="config-rol-pill">{{ etiquetaRol }}</span>
            </div>
          </div>

          <div class="config-fields-grid">
            <div class="config-item">
              <span class="config-label">Nombre de usuario:</span>
              <strong class="config-val">{{ authStore.user?.nombre_usuario || 'aspirante.demo' }}</strong>
            </div>
            <div class="config-item">
              <span class="config-label">Correo electrónico:</span>
              <strong class="config-val">{{ authStore.user?.email || 'aspirante@correounivalle.edu.co' }}</strong>
            </div>
            <div class="config-item">
              <span class="config-label">Estado de cuenta:</span>
              <strong class="config-val text-success">Activa / Verificada</strong>
            </div>
            <div class="config-item">
              <span class="config-label">Sede / Campus:</span>
              <strong class="config-val">Seccional Palmira</strong>
            </div>
          </div>

          <div class="config-security-note">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="shield-icon">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
            </svg>
            <div>
              <strong>Seguridad y Privacidad Universitaria</strong>
              <p>Tu sesión está protegida mediante token criptográfico Sanctum con revocación en servidor al cerrar sesión.</p>
            </div>
          </div>
        </div>

        <footer class="modal-footer">
          <button type="button" class="btn-secondary" @click="mostrarModalConfiguracion = false">
            Cerrar
          </button>
          <button type="button" class="btn-logout-danger" @click="cerrarSesionSegura">
            Cerrar Sesión Segura
          </button>
        </footer>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- FOOTER INSTITUCIONAL OFICIAL                                   -->
    <!-- ============================================================== -->
    <footer class="official-footer">
      <div class="footer-container">
        <div class="footer-col brand-col">
          <div class="footer-brand">
            <img src="/logo-univalle-seccional-palmira.png" alt="Univalle Palmira" class="footer-logo" />
            <div>
              <h3>Universidad del Valle</h3>
              <span>SECCIONAL PALMIRA</span>
            </div>
          </div>
          <p class="footer-subtext">
            Plataforma Centralizada de Gestión Académica y Liquidación de Educación Continua.
          </p>
        </div>

        <div class="footer-col">
          <h4>Seccional Palmira</h4>
          <address>
            Carrera 31 # 44-53<br />
            Palmira, Valle del Cauca, Colombia<br />
            PBX: +57 (602) 271 8000
          </address>
        </div>

        <div class="footer-col">
          <h4>Educación Continua</h4>
          <p>Cursos de Actualización</p>
          <p>Diplomados Profesionales</p>
          <p>Talleres y Certificaciones</p>
        </div>

        <div class="footer-col">
          <h4>Acceso Rápido</h4>
          <router-link to="/login" class="footer-link">Portal de Usuarios (Login)</router-link>
          <a href="#ayuda" class="footer-link" @click.prevent="mostrarAyuda = true">Centro de Soporte</a>
          <span class="cert-status">Vigilada Mineducación</span>
        </div>
      </div>

      <div class="footer-bottom-line">
        <p>© 2026 Universidad del Valle - Seccional Palmira. Todos los derechos reservados.</p>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useOfertasStore } from '../stores/ofertas'
import apiClient from '../services/api'
import PaginacionInstitucional from '../components/common/PaginacionInstitucional.vue'

const router = useRouter()
const authStore = useAuthStore()
const ofertasStore = useOfertasStore()

const misInscripcionesMap = ref(new Map())

async function cargarMisInscripciones() {
  if (!authStore.isAuthenticated) {
    misInscripcionesMap.value = new Map()
    return
  }
  try {
    const res = await apiClient.get('/mis-inscripciones')
    const map = new Map()
    ;(res.data.data || []).forEach(ins => {
      if (ins.oferta_academica_id) {
        map.set(Number(ins.oferta_academica_id), ins)
      }
    })
    misInscripcionesMap.value = map
  } catch {
    misInscripcionesMap.value = new Map()
  }
}

function estaInscrito(ofertaId) {
  if (!ofertaId) return false
  return misInscripcionesMap.value.has(Number(ofertaId))
}

function obtenerInscripcion(ofertaId) {
  if (!ofertaId) return null
  return misInscripcionesMap.value.get(Number(ofertaId))
}

function irAMisInscripciones() {
  cerrarModal()
  router.push('/mis-inscripciones')
}

const categoriaActiva = ref('Todos')
const cursoSeleccionado = ref(null)
const mostrarAyuda = ref(false)

// Estados de la sesión activa del Aspirante
const mostrarMenuUsuario = ref(false)
const mostrarNotificaciones = ref(false)
const mostrarModalInscripciones = ref(false)
const mostrarModalConfiguracion = ref(false)
const menuRef = ref(null)
const notifRef = ref(null)

const listaNotificaciones = ref([
  {
    id: 1,
    titulo: 'Periodo 2026-1 Habilitado',
    mensaje: 'Las inscripciones a los cursos y diplomados de Educación Continua están abiertas.',
    tiempo: 'Hace 10 min',
    leida: false,
  },
  {
    id: 2,
    titulo: 'Cuenta de Aspirante Verificada',
    mensaje: 'Tu cuenta institucional está lista para formalizar inscripciones académicas.',
    tiempo: 'Hace 1 hora',
    leida: false,
  },
])

const notificacionesNoLeidas = computed(() => {
  return listaNotificaciones.value.filter((n) => !n.leida).length
})

const inicialesUsuario = computed(() => {
  const nombre = authStore.user?.nombres_apellidos || authStore.user?.nombre_usuario || 'Aspirante'
  const partes = nombre.trim().split(/\s+/).filter(Boolean)
  if (partes.length === 0) return 'UN'
  if (partes.length === 1) {
    return partes[0].substring(0, 2).toUpperCase()
  }
  return (partes[0][0] + partes[partes.length - 1][0]).toUpperCase()
})

const nombreCortoUsuario = computed(() => {
  const nombre = authStore.user?.nombres_apellidos || authStore.user?.nombre_usuario || 'Aspirante'
  const partes = nombre.trim().split(/\s+/).filter(Boolean)
  if (partes.length >= 2) {
    return `${partes[0]} ${partes[1]}`
  }
  return nombre
})

const nombreCompletoUsuario = computed(() => {
  return authStore.user?.nombres_apellidos || authStore.user?.nombre_usuario || 'Aspirante Univalle'
})

const etiquetaRol = computed(() => {
  const r = authStore.user?.rol?.nombre || authStore.userRole || 'ASPIRANTE'
  return r.toUpperCase()
})

function toggleMenuUsuario() {
  mostrarMenuUsuario.value = !mostrarMenuUsuario.value
  if (mostrarMenuUsuario.value) {
    mostrarNotificaciones.value = false
  }
}

function toggleNotificaciones() {
  mostrarNotificaciones.value = !mostrarNotificaciones.value
  if (mostrarNotificaciones.value) {
    mostrarMenuUsuario.value = false
  }
}

function marcarTodasLeidas() {
  listaNotificaciones.value.forEach((n) => {
    n.leida = true
  })
}

function abrirInscripcionesModal() {
  mostrarMenuUsuario.value = false
  router.push('/mis-inscripciones')
}

function abrirConfiguracionModal() {
  mostrarMenuUsuario.value = false
  mostrarModalConfiguracion.value = true
}

async function cerrarSesionSegura() {
  mostrarMenuUsuario.value = false
  mostrarNotificaciones.value = false
  mostrarModalConfiguracion.value = false
  mostrarModalInscripciones.value = false
  await authStore.logout()
}

function handleClickOutside(event) {
  if (menuRef.value && !menuRef.value.contains(event.target)) {
    mostrarMenuUsuario.value = false
  }
  if (notifRef.value && !notifRef.value.contains(event.target)) {
    mostrarNotificaciones.value = false
  }
}

function handlePageShow(event) {
  // Previene que el bfcache del navegador restaure una vista con sesión caducada
  if (event.persisted) {
    const token = localStorage.getItem('sia_token')
    if (!token && authStore.isAuthenticated) {
      authStore.logout()
    }
  }
}

onMounted(async () => {
  await Promise.all([
    ofertasStore.cargarOfertas(),
    cargarMisInscripciones(),
  ])
  document.addEventListener('click', handleClickOutside)
  window.addEventListener('pageshow', handlePageShow)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
  window.removeEventListener('pageshow', handlePageShow)
})

const programasMostrados = computed(() => {
  let lista = ofertasStore.ofertasFiltradas

  if (categoriaActiva.value !== 'Todos') {
    lista = lista.filter((item) => {
      const catNombre = item.categoria?.nombre || 'Cursos'
      return catNombre.toLowerCase() === categoriaActiva.value.toLowerCase()
    })
  }

  return lista
})

// Control de paginación institucional del catálogo
const paginaActual = ref(1)
const porPagina = ref(6)

watch([
  categoriaActiva,
  () => ofertasStore.busqueda,
  () => ofertasStore.tipoInscripcionSeleccionado,
  () => ofertasStore.modalidadSeleccionada,
], () => {
  paginaActual.value = 1
})

const cursosPaginados = computed(() => {
  const inicio = (paginaActual.value - 1) * porPagina.value
  return programasMostrados.value.slice(inicio, inicio + porPagina.value)
})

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

function formatearFechaTexto(fechaStr, textoFallback = 'Por programar') {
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
    // fallback a valor original
  }
  return fechaStr
}

function abrirDetalleCurso(curso) {
  cursoSeleccionado.value = curso
}

function cerrarModal() {
  cursoSeleccionado.value = null
}

function abrirRegistroModal() {
  router.push('/registro')
}

function iniciarInscripcion(curso) {
  cerrarModal()
  if (estaInscrito(curso.oferta_academica_id)) {
    router.push('/mis-inscripciones')
    return
  }
  if (!authStore.isAuthenticated) {
    router.push({
      path: '/login',
      query: { redirect: `/inscripcion/${curso.oferta_academica_id}` },
    })
  } else {
    router.push(`/inscripcion/${curso.oferta_academica_id}`)
  }
}
</script>

<style scoped>
/* ==========================================================================
   PALETA OFICIAL UNIVALLE
   Rojo Principal:   #C20E1A
   Rojo Marca:       #E20613
   Rojo Funcional:   #9B1D1C
   Dorado Acento:    #DC911B (< 10%)
   Azul Marino:      #0B1C30
   Azul Pálido:      #EFF4FF
   ========================================================================== */

.catalogo-layout {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  width: 100%;
  background-color: #f8f9ff;
  color: #111827;
}

/* ==========================================================================
   HEADER INSTITUCIONAL (MAINHEADER)
   ========================================================================== */
.main-header {
  background: #ffffff;
  border-bottom: 1px solid #e2e8f0;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
  position: sticky;
  top: 0;
  z-index: 50;
  width: 100%;
}

.header-container {
  max-width: 1440px;
  height: 80px;
  margin: 0 auto;
  padding: 0 2rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.5rem;
}

.institutional-brand {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  cursor: pointer;
  text-decoration: none;
}

.header-logo {
  height: 48px;
  width: auto;
  object-fit: contain;
}

.institutional-texts {
  display: flex;
  flex-direction: column;
}

.univ-name {
  font-size: 1.25rem;
  font-weight: 700;
  color: #0f172a;
  line-height: 1.2;
  letter-spacing: -0.02em;
}

.campus-name {
  font-size: 0.85rem;
  font-weight: 800;
  color: #c20e1a;
  letter-spacing: 0.08em;
  line-height: 1.2;
}

.edu-continua-badge {
  background: #fef2f2;
  border: 1px solid #fee2e2;
  padding: 0.4rem 1rem;
  border-radius: 9999px;
  color: #c20e1a;
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  white-space: nowrap;
}

.main-nav {
  display: flex;
  align-items: center;
  gap: 2rem;
  margin-left: 1rem;
}

.nav-link {
  position: relative;
  font-size: 0.95rem;
  font-weight: 500;
  color: #475569;
  padding: 0.5rem 0;
  transition: color 0.2s ease;
  cursor: pointer;
}

.nav-link:hover {
  color: #c20e1a;
}

.nav-link.active {
  color: #c20e1a;
  font-weight: 700;
}

.nav-link.active .active-indicator {
  position: absolute;
  bottom: -4px;
  left: 0;
  width: 100%;
  height: 2px;
  background-color: #c20e1a;
  border-radius: 2px;
}

.lang-selector {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.9rem;
  font-weight: 600;
  color: #5a403e;
  padding: 0.35rem 0.6rem;
  border-radius: 4px;
  background: #f1f5f9;
}

.globe-icon {
  width: 16px;
  height: 16px;
  stroke: #5a403e;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.btn-action {
  height: 40px;
  padding: 0 1.25rem;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  border-radius: 4px;
  transition: all 0.2s ease;
}

.btn-login {
  background-color: #c20e1a;
  color: #ffffff;
  border: 1px solid #c20e1a;
}

.btn-login:hover {
  background-color: #9b1d1c;
  border-color: #9b1d1c;
  box-shadow: 0 4px 6px -1px rgba(194, 14, 26, 0.2);
}

.btn-register {
  background-color: #ffffff;
  color: #c20e1a;
  border: 1.5px solid #c20e1a;
}

.btn-register:hover {
  background-color: #fef2f2;
}

/* ==========================================================================
   ESTADO DE SESIÓN ACTIVA (ASPIRANTE) FIGMA APPROVED
   ========================================================================== */
.user-session-bar {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.notif-wrapper {
  position: relative;
}

.btn-notif-bell {
  position: relative;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: #374151;
  transition: all 0.2s ease;
}

.btn-notif-bell:hover {
  background: #f1f5f9;
  border-color: #cbd5e1;
  color: #c20e1a;
}

.bell-icon {
  width: 20px;
  height: 20px;
}

/* Badge de Notificaciones con espacio generoso (sin amontonamiento) */
.notif-badge {
  position: absolute;
  top: -4px;
  right: -5px;
  background-color: #e20613;
  color: #ffffff;
  font-size: 11px;
  font-weight: 700;
  line-height: 1;
  min-width: 20px;
  height: 20px;
  border-radius: 9999px;
  padding: 0 5px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
  border: 2px solid #ffffff;
  pointer-events: none;
}

/* Popover Notificaciones */
.notif-popover {
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  width: 320px;
  background: #ffffff;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
  z-index: 100;
  overflow: hidden;
}

.notif-popover-header {
  padding: 0.75rem 1rem;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.popover-title {
  font-size: 0.85rem;
  font-weight: 700;
  color: #0b1c30;
}

.btn-mark-read {
  font-size: 0.75rem;
  color: #c20e1a;
  background: none;
  border: none;
  cursor: pointer;
  font-weight: 600;
}

.btn-mark-read:hover {
  text-decoration: underline;
}

.notif-popover-list {
  max-height: 280px;
  overflow-y: auto;
}

.notif-popover-item {
  display: flex;
  gap: 0.75rem;
  padding: 0.75rem 1rem;
  border-bottom: 1px solid #f1f5f9;
  cursor: pointer;
  transition: background 0.15s ease;
}

.notif-popover-item:hover {
  background: #f8fafc;
}

.notif-popover-item.item-unread {
  background: #fff5f5;
}

.notif-bullet {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  margin-top: 5px;
  flex-shrink: 0;
  background: #cbd5e1;
}

.notif-bullet.active {
  background: #e20613;
}

.notif-text-wrap {
  flex: 1;
}

.notif-item-title {
  display: block;
  font-size: 0.8rem;
  color: #1e293b;
  margin-bottom: 0.15rem;
}

.notif-item-desc {
  font-size: 0.75rem;
  color: #64748b;
  line-height: 1.35;
  margin: 0 0 0.25rem 0;
}

.notif-item-time {
  font-size: 0.68rem;
  color: #94a3b8;
}

.user-divider {
  width: 1px;
  height: 28px;
  background: #e2e8f0;
}

/* Contenedor del Botón de Perfil */
.user-menu-wrapper {
  position: relative;
}

.user-profile-button {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.35rem 0.65rem 0.35rem 0.35rem;
  border-radius: 9999px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  cursor: pointer;
  transition: all 0.2s ease;
}

.user-profile-button:hover {
  background: #f1f5f9;
  border-color: #cbd5e1;
}

.user-avatar-circle {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: linear-gradient(135deg, #c20e1a 0%, #9b1d1c 100%);
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.5px;
  box-shadow: 0 1px 3px rgba(194, 14, 26, 0.3);
  flex-shrink: 0;
}

.user-details-box {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  text-align: left;
  line-height: 1.2;
}

.user-full-name {
  font-size: 0.83rem;
  font-weight: 600;
  color: #0b1c30;
  max-width: 160px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.user-role-chip {
  font-size: 0.65rem;
  font-weight: 700;
  color: #c20e1a;
  background: #eff4ff;
  padding: 0.1rem 0.45rem;
  border-radius: 4px;
  margin-top: 2px;
  letter-spacing: 0.3px;
}

.chevron-arrow {
  width: 16px;
  height: 16px;
  color: #64748b;
  transition: transform 0.2s ease;
  margin-left: 0.15rem;
}

.rotate-180 {
  transform: rotate(180deg);
}

/* Panel Desplegable */
.user-dropdown-panel {
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  width: 240px;
  background: #ffffff;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
  padding: 0.5rem;
  z-index: 100;
}

.user-dropdown-identity {
  padding: 0.6rem 0.75rem;
}

.dropdown-user-title {
  display: block;
  font-size: 0.85rem;
  font-weight: 700;
  color: #0b1c30;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.dropdown-user-subtitle {
  display: block;
  font-size: 0.72rem;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-top: 2px;
}

.panel-divider {
  height: 1px;
  background: #f1f5f9;
  margin: 0.35rem 0;
}

.dropdown-action-item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.6rem 0.75rem;
  border-radius: 8px;
  border: none;
  background: transparent;
  color: #334155;
  font-size: 0.83rem;
  font-weight: 500;
  cursor: pointer;
  text-align: left;
  transition: all 0.15s ease;
}

.dropdown-action-item:hover {
  background: #f8fafc;
  color: #0b1c30;
}

.dropdown-item-svg {
  width: 17px;
  height: 17px;
  color: #64748b;
  transition: color 0.15s ease;
}

.dropdown-action-item:hover .dropdown-item-svg {
  color: #0b1c30;
}

.dropdown-action-item.item-logout {
  color: #c20e1a;
}

.dropdown-action-item.item-logout .dropdown-item-svg {
  color: #c20e1a;
}

.dropdown-action-item.item-logout:hover {
  background: #fef2f2;
  color: #9b1d1c;
}

/* Transición suave para dropdowns */
.dropdown-fade-enter-active,
.dropdown-fade-leave-active {
  transition: all 0.15s ease-out;
}

.dropdown-fade-enter-from,
.dropdown-fade-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

/* Modal Configuración & Inscripciones */
.empty-inscriptions-box {
  text-align: center;
  padding: 2.5rem 1.5rem;
}

.empty-icon {
  width: 52px;
  height: 52px;
  color: #94a3b8;
  margin-bottom: 1rem;
}

.empty-inscriptions-box h3 {
  font-size: 1.1rem;
  color: #0b1c30;
  margin-bottom: 0.5rem;
}

.empty-inscriptions-box p {
  color: #64748b;
  font-size: 0.9rem;
  max-width: 440px;
  margin: 0 auto;
  line-height: 1.5;
}

.config-profile-header {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem;
  background: #f8fafc;
  border-radius: 10px;
  margin-bottom: 1.25rem;
}

.config-avatar {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  background: #c20e1a;
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  font-weight: 700;
}

.config-meta h4 {
  font-size: 1rem;
  color: #0b1c30;
  margin: 0 0 4px 0;
}

.config-rol-pill {
  font-size: 0.7rem;
  font-weight: 700;
  background: #eff4ff;
  color: #c20e1a;
  padding: 0.2rem 0.6rem;
  border-radius: 4px;
}

.config-fields-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
  margin-bottom: 1.25rem;
}

.config-item {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.config-label {
  font-size: 0.75rem;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.config-val {
  font-size: 0.88rem;
  color: #1e293b;
}

.text-success {
  color: #16a34a !important;
}

.config-security-note {
  display: flex;
  gap: 0.75rem;
  padding: 0.85rem 1rem;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  border-radius: 8px;
  color: #1e3a8a;
}

.shield-icon {
  width: 22px;
  height: 22px;
  flex-shrink: 0;
  color: #2563eb;
  margin-top: 2px;
}

.config-security-note strong {
  display: block;
  font-size: 0.82rem;
  margin-bottom: 2px;
}

.config-security-note p {
  font-size: 0.76rem;
  margin: 0;
  line-height: 1.4;
}

.btn-logout-danger {
  padding: 0.65rem 1.25rem;
  border-radius: 6px;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  background: #fee2e2;
  color: #991b1b;
  border: 1px solid #fecaca;
  transition: all 0.2s ease;
}

.btn-logout-danger:hover {
  background: #fecaca;
}

/* ==========================================================================
   SUB-BANNER INSTITUCIONAL SUPERIOR
   ========================================================================== */
.sub-header-bar {
  background: #ffffff;
  border-bottom: 1px solid #f1f5f9;
  padding: 0.75rem 2rem;
}

.sub-header-content {
  max-width: 1440px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.sub-header-quote {
  font-size: 1.05rem;
  font-weight: 700;
  color: #252328;
}

.category-tabs {
  display: flex;
  gap: 0.5rem;
}

.cat-tab {
  padding: 0.35rem 1rem;
  font-size: 0.88rem;
  font-weight: 600;
  color: #72696d;
  border-radius: 9999px;
  transition: all 0.2s ease;
}

.cat-tab:hover {
  color: #c20e1a;
  background: #fef2f2;
}

.cat-tab.active {
  background: #fef2f2;
  color: #c20e1a;
  font-weight: 700;
}

/* ==========================================================================
   LAYOUT PRINCIPAL: SIDEBAR + CATÁLOGO
   ========================================================================== */
.catalog-main-layout {
  max-width: 1440px;
  width: 100%;
  margin: 0 auto;
  padding: 2.5rem 2rem 4rem;
  display: flex;
  gap: 2.5rem;
  flex: 1;
}

/* SIDEBAR DE FILTROS */
.sidebar-filters {
  width: 280px;
  flex-shrink: 0;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 1.75rem 1.5rem;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
  height: fit-content;
}

.sidebar-header {
  margin-bottom: 1rem;
}

.sidebar-tag {
  font-size: 0.75rem;
  font-weight: 800;
  color: #c20e1a;
  letter-spacing: 0.08em;
  display: block;
  margin-bottom: 0.35rem;
}

.sidebar-title-item {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  color: #c20e1a;
  font-weight: 700;
  font-size: 0.95rem;
}

.compass-icon {
  width: 18px;
  height: 18px;
}

.filter-divider {
  height: 1px;
  background-color: #f1f5f9;
  margin: 1.25rem 0;
}

.search-box {
  margin-bottom: 1.25rem;
}

.filter-label {
  display: block;
  font-size: 0.8rem;
  font-weight: 700;
  color: #252328;
  margin-bottom: 0.4rem;
}

.search-input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.search-icon {
  position: absolute;
  left: 0.75rem;
  width: 16px;
  height: 16px;
  stroke: #94a3b8;
}

.search-input {
  width: 100%;
  padding: 0.5rem 0.75rem 0.5rem 2.25rem;
  font-size: 0.85rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  outline: none;
  transition: border-color 0.2s;
}

.search-input:focus {
  border-color: #c20e1a;
  box-shadow: 0 0 0 2px rgba(194, 14, 26, 0.1);
}

.filter-heading {
  font-size: 1rem;
  font-weight: 700;
  color: #252328;
  margin-bottom: 1rem;
}

.filter-subgroup {
  margin-bottom: 1rem;
}

.filter-subheading {
  font-size: 0.88rem;
  font-weight: 700;
  color: #252328;
  margin-bottom: 0.65rem;
}

.radio-options {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.radio-label {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  font-size: 0.88rem;
  color: #72696d;
  cursor: pointer;
  transition: color 0.15s;
}

.radio-label:hover {
  color: #c20e1a;
}

.radio-label.selected {
  color: #c20e1a;
  font-weight: 600;
}

.custom-radio {
  accent-color: #c20e1a;
  cursor: pointer;
}

.duration-select {
  width: 100%;
  padding: 0.5rem 0.75rem;
  font-size: 0.88rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background-color: #ffffff;
  color: #475569;
  cursor: pointer;
  outline: none;
}

.duration-select:focus {
  border-color: #c20e1a;
}

.btn-clear-filters {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  width: 100%;
  margin-top: 1.5rem;
  padding: 0.6rem;
  font-size: 0.85rem;
  font-weight: 700;
  color: #c20e1a;
  border: 1px solid #fee2e2;
  border-radius: 6px;
  background: #fef2f2;
  transition: all 0.2s;
}

.btn-clear-filters:hover {
  background: #fee2e2;
}

.clear-icon {
  width: 16px;
  height: 16px;
}

.sidebar-footer-brand {
  margin-top: 2rem;
  padding-top: 1.5rem;
  border-top: 1px solid #f1f5f9;
  display: flex;
  flex-direction: column;
  font-size: 0.78rem;
  color: #94a3b8;
}

/* CONTENIDO CATÁLOGO */
.catalog-content {
  flex: 1;
  display: flex;
  flex-direction: column;
}

.catalog-section-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  margin-bottom: 2rem;
  border-bottom: 1px solid #e2e8f0;
  padding-bottom: 1.25rem;
}

.academic-eyebrow {
  font-size: 0.75rem;
  font-weight: 800;
  color: #c20e1a;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}

.academic-title {
  font-size: 2rem;
  font-weight: 800;
  color: #252328;
  margin: 0.35rem 0;
  line-height: 1.2;
}

.academic-subtitle {
  font-size: 0.95rem;
  color: #72696d;
}

.catalog-count-badge {
  display: flex;
  align-items: baseline;
  gap: 0.35rem;
  font-size: 0.88rem;
  color: #64748b;
  background: #ffffff;
  padding: 0.5rem 1rem;
  border-radius: 9999px;
  border: 1px solid #e2e8f0;
}

.count-number {
  font-weight: 800;
  color: #c20e1a;
  font-size: 1.1rem;
}

/* GRILLA DE TARJETAS */
.courses-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1.75rem;
}

.course-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
  display: flex;
  flex-direction: column;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.course-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
  border-color: #cbd5e1;
}

.card-cover {
  position: relative;
  height: 160px;
  background-size: cover;
  background-position: center;
  padding: 1rem;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.cover-tecnología {
  background: linear-gradient(135deg, #0b1c30 0%, #1e3a8a 100%);
}

.cover-negocios {
  background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
}

.cover-diseño {
  background: linear-gradient(135deg, #4c1d95 0%, #7c3aed 100%);
}

.cover-salud {
  background: linear-gradient(135deg, #064e3b 0%, #059669 100%);
}

.cover-general {
  background: linear-gradient(135deg, #9b1d1c 0%, #c20e1a 100%);
}

.card-cover-overlay {
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.15);
  pointer-events: none;
}

.modality-pill {
  position: relative;
  z-index: 2;
  font-size: 0.72rem;
  font-weight: 800;
  padding: 0.25rem 0.65rem;
  border-radius: 4px;
  letter-spacing: 0.06em;
  background: #ffffff;
  color: #c20e1a;
  border: 1px solid #fee2e2;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.area-pill {
  position: relative;
  z-index: 2;
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.25rem 0.65rem;
  border-radius: 4px;
  background: rgba(255, 255, 255, 0.9);
  color: #0f172a;
}

.card-body {
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  flex: 1;
}

.course-card-title {
  font-size: 1.15rem;
  font-weight: 700;
  color: #252328;
  line-height: 1.3;
  margin-bottom: 0.5rem;
}

.course-card-desc {
  font-size: 0.85rem;
  color: #64748b;
  line-height: 1.45;
  margin-bottom: 1.25rem;
  flex: 1;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.card-metadata {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.75rem 0;
  border-top: 1px solid #f1f5f9;
  border-bottom: 1px solid #f1f5f9;
  margin-bottom: 1rem;
}

.course-type-hours {
  font-size: 0.82rem;
  color: #72696d;
  font-weight: 500;
}

.course-price {
  font-size: 0.9rem;
  font-weight: 700;
  color: #c20e1a;
}

.card-actions {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
}

.btn-ver-mas {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.88rem;
  font-weight: 700;
  color: #c20e1a;
  transition: color 0.15s;
}

.btn-ver-mas:hover {
  color: #9b1d1c;
}

.arrow-icon {
  width: 14px;
  height: 14px;
  stroke: currentColor;
}

.btn-inscribir-card {
  background-color: #c20e1a;
  color: white;
  padding: 0.45rem 0.9rem;
  border-radius: 4px;
  font-size: 0.8rem;
  font-weight: 700;
  transition: background-color 0.2s;
}

.btn-inscribir-card:hover {
  background-color: #9b1d1c;
}

/* ESTADOS DE CARGA Y VACÍO */
.loading-state,
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 4rem 2rem;
  background: #ffffff;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  text-align: center;
}

.spinner {
  width: 40px;
  height: 40px;
  border: 3px solid #fee2e2;
  border-top-color: #c20e1a;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  margin-bottom: 1rem;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.empty-icon {
  width: 48px;
  height: 48px;
  stroke: #94a3b8;
  margin-bottom: 1rem;
}

.btn-reset {
  margin-top: 1rem;
  background: #c20e1a;
  color: white;
  padding: 0.6rem 1.25rem;
  border-radius: 4px;
  font-weight: 600;
  font-size: 0.88rem;
}

/* ==========================================================================
   MODALES (DETALLES Y AYUDA)
   ========================================================================== */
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
  max-width: 640px;
  border-radius: 8px;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
  overflow: hidden;
  animation: modalFadeIn 0.2s ease-out;
}

.modal-card-detailed {
  max-width: 820px;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
}

.modal-badges-row {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  align-items: center;
  margin-bottom: 0.35rem;
}

.code-pill {
  font-size: 0.72rem;
  font-weight: 700;
  color: #1e293b;
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  padding: 0.15rem 0.5rem;
  border-radius: 4px;
  font-family: monospace;
}

.campus-pill {
  font-size: 0.72rem;
  font-weight: 600;
  color: #c20e1a;
  background: #fff1f2;
  border: 1px solid #fecdd3;
  padding: 0.15rem 0.5rem;
  border-radius: 4px;
}

.modal-body-scrollable {
  overflow-y: auto;
  max-height: calc(90vh - 150px);
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.course-highlight-bar {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 1rem;
  background: linear-gradient(135deg, #f8f9ff 0%, #edf2f7 100%);
  border: 1px solid #cbd5e1;
  border-left: 4px solid #c20e1a;
  border-radius: 8px;
  padding: 1rem 1.25rem;
}

.highlight-item {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

.hl-label {
  font-size: 0.75rem;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.hl-value {
  font-size: 1.2rem;
  font-weight: 800;
  color: #0b1c30;
}

.hl-price {
  color: #c20e1a;
}

.hl-cupos {
  color: #047857;
}

.hl-sub {
  font-size: 0.75rem;
  color: #64748b;
}

.status-chip {
  display: inline-block;
  padding: 0.25rem 0.6rem;
  border-radius: 4px;
  font-size: 0.8rem;
  font-weight: 700;
  width: fit-content;
}

.chip-open {
  background: #dcfce7;
  color: #15803d;
  border: 1px solid #bbf7d0;
}

.modal-section-block {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.section-block-title {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1rem;
  font-weight: 800;
  color: #0b1c30;
  border-bottom: 1px solid #e2e8f0;
  padding-bottom: 0.4rem;
}

.block-icon {
  width: 18px;
  height: 18px;
  color: #c20e1a;
}

.modal-description-full {
  font-size: 0.93rem;
  line-height: 1.65;
  color: #334155;
}

.detailed-info-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 0.85rem;
}

.spec-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 0.75rem 0.9rem;
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

.spec-label {
  font-size: 0.72rem;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
}

.spec-val {
  font-size: 0.95rem;
  font-weight: 700;
  color: #0f172a;
}

.spec-desc {
  font-size: 0.73rem;
  color: #94a3b8;
}

.text-red {
  color: #c20e1a !important;
}

.text-blue {
  color: #1d4ed8 !important;
}

.requirements-block {
  background: #fffbeb;
  border: 1px solid #fef3c7;
  border-radius: 8px;
  padding: 1.25rem;
}

.requirements-intro {
  font-size: 0.88rem;
  color: #78350f;
  margin-bottom: 0.5rem;
}

.docs-checklist {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 0.75rem;
}

.doc-check-item {
  display: flex;
  gap: 0.75rem;
  align-items: flex-start;
  background: #ffffff;
  border: 1px solid #fde68a;
  border-radius: 6px;
  padding: 0.75rem;
}

.check-bullet {
  background: #d97706;
  color: #ffffff;
  font-size: 0.75rem;
  font-weight: 800;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.doc-check-item strong {
  font-size: 0.88rem;
  color: #0f172a;
  display: block;
}

.doc-check-item p {
  font-size: 0.78rem;
  color: #64748b;
  margin: 0.2rem 0 0 0;
  line-height: 1.35;
}

.btn-inscribir-modal {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: #c20e1a !important;
  color: #ffffff !important;
  font-weight: 700 !important;
  padding: 0.65rem 1.5rem !important;
  border-radius: 6px !important;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-inscribir-modal:hover {
  background: #9b1d1c !important;
  transform: translateY(-1px);
}

.btn-arrow {
  width: 18px;
  height: 18px;
}

@keyframes modalFadeIn {
  from {
    opacity: 0;
    transform: scale(0.96);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

.modal-header {
  padding: 1.5rem;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.modal-title-wrap {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.modal-title {
  font-size: 1.35rem;
  font-weight: 800;
  color: #0f172a;
}

.btn-close-modal {
  font-size: 1.75rem;
  color: #64748b;
  line-height: 1;
}

.modal-body {
  padding: 1.5rem;
  max-height: 60vh;
  overflow-y: auto;
}

.modal-description {
  font-size: 0.95rem;
  line-height: 1.6;
  color: #475569;
  margin-bottom: 1.5rem;
}

.modal-info-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
  background: #f8f9ff;
  border: 1px solid #e2e8f0;
  padding: 1rem;
  border-radius: 6px;
  margin-bottom: 1.5rem;
}

.info-cell {
  display: flex;
  flex-direction: column;
}

.cell-label {
  font-size: 0.75rem;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
}

.cell-value {
  font-size: 0.95rem;
  font-weight: 600;
  color: #0f172a;
}

.price-highlight {
  color: #c20e1a;
  font-size: 1.1rem;
  font-weight: 800;
}

.benefit-box-modal {
  background: #fef2f2;
  border: 1px solid #fee2e2;
  padding: 1rem;
  border-radius: 6px;
  font-size: 0.88rem;
  color: #9b1d1c;
}

.benefit-box-modal h4 {
  margin-bottom: 0.5rem;
  font-weight: 700;
}

.benefit-box-modal ul {
  padding-left: 1.25rem;
  line-height: 1.5;
}

.modal-footer {
  padding: 1rem 1.5rem;
  border-top: 1px solid #e2e8f0;
  display: flex;
  justify-content: flex-end;
  gap: 1rem;
  background: #f8f9fa;
}

.btn-secondary {
  padding: 0.5rem 1rem;
  font-size: 0.88rem;
  font-weight: 600;
  color: #475569;
  border: 1px solid #cbd5e1;
  border-radius: 4px;
}

.btn-primary {
  padding: 0.5rem 1.25rem;
  font-size: 0.88rem;
  font-weight: 700;
  color: #ffffff;
  background: #c20e1a;
  border-radius: 4px;
}

.btn-primary:hover {
  background: #9b1d1c;
}

.support-channels {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  margin-top: 1rem;
}

.support-item {
  display: flex;
  flex-direction: column;
  background: #f8f9ff;
  padding: 0.75rem 1rem;
  border-radius: 6px;
  border-left: 3px solid #c20e1a;
}

/* ==========================================================================
   FOOTER INSTITUCIONAL OFICIAL
   ========================================================================== */
.official-footer {
  background: #0b1c30;
  color: #ffffff;
  margin-top: auto;
  border-top: 4px solid #c20e1a;
}

.footer-container {
  max-width: 1440px;
  margin: 0 auto;
  padding: 3rem 2rem 2rem;
  display: grid;
  grid-template-columns: 2fr 1fr 1fr 1fr;
  gap: 2.5rem;
}

.brand-col {
  padding-right: 1.5rem;
}

.footer-brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.footer-logo {
  height: 48px;
  filter: brightness(0) invert(1);
}

.footer-brand h3 {
  font-size: 1.2rem;
  font-weight: 700;
  line-height: 1.2;
}

.footer-brand span {
  font-size: 0.8rem;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: 0.08em;
}

.footer-subtext {
  font-size: 0.85rem;
  color: #94a3b8;
  line-height: 1.5;
}

.footer-col h4 {
  font-size: 0.95rem;
  font-weight: 700;
  margin-bottom: 1rem;
  color: #ffffff;
  border-bottom: 2px solid #c20e1a;
  padding-bottom: 0.35rem;
  display: inline-block;
}

.footer-col address,
.footer-col p {
  font-size: 0.85rem;
  color: #94a3b8;
  font-style: normal;
  line-height: 1.6;
  margin-bottom: 0.4rem;
}

.footer-link {
  display: block;
  font-size: 0.85rem;
  color: #94a3b8;
  margin-bottom: 0.5rem;
  transition: color 0.15s;
}

.footer-link:hover {
  color: #ffffff;
  text-decoration: underline;
}

.cert-status {
  display: inline-block;
  margin-top: 0.75rem;
  font-size: 0.72rem;
  color: #dc911b;
  font-weight: 700;
  letter-spacing: 0.05em;
  text-transform: uppercase;
}

.footer-bottom-line {
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding: 1.25rem 2rem;
  text-align: center;
  font-size: 0.8rem;
  color: #64748b;
}

/* ==========================================================================
   RESPONSIVIDAD Y ADAPTACIÓN PANTALLAS
   ========================================================================== */
@media (max-width: 1200px) {
  .courses-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  .footer-container {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 900px) {
  .header-container {
    height: auto;
    padding: 1rem;
    flex-wrap: wrap;
  }
  .edu-continua-badge {
    display: none;
  }
  .catalog-main-layout {
    flex-direction: column;
    padding: 1.5rem 1rem;
  }
  .sidebar-filters {
    width: 100%;
  }
  .courses-grid {
    grid-template-columns: 1fr;
  }
  .footer-container {
    grid-template-columns: 1fr;
  }
}

/* ESTILOS DE YA INSCRITO */
.enrolled-badge-cover {
  position: absolute;
  top: 0.85rem;
  right: 0.85rem;
  background: #16a34a;
  color: #ffffff;
  font-size: 0.72rem;
  font-weight: 800;
  padding: 0.25rem 0.65rem;
  border-radius: 9999px;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
  text-transform: uppercase;
  letter-spacing: 0.3px;
  z-index: 2;
}

.btn-inscribir-card-enrolled {
  background: #15803d !important;
  color: #ffffff !important;
  border: 1px solid #16a34a !important;
}

.btn-inscribir-card-enrolled:hover {
  background: #166534 !important;
}

.already-enrolled-modal-banner {
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  border-radius: 8px;
  padding: 0.85rem 1.15rem;
  margin: 1rem 0;
  display: flex;
  align-items: center;
  gap: 0.85rem;
  flex-wrap: wrap;
}

.aemb-icon {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: #16a34a;
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 0.9rem;
  flex-shrink: 0;
}

.aemb-content {
  flex: 1;
  min-width: 220px;
}

.aemb-content strong {
  display: block;
  font-size: 0.92rem;
  color: #14532d;
  margin-bottom: 0.15rem;
}

.aemb-content p {
  font-size: 0.82rem;
  color: #166534;
  margin: 0;
}

.aemb-status-chip {
  background: #dcfce7;
  color: #15803d;
  font-weight: 700;
  padding: 0.1rem 0.4rem;
  border-radius: 4px;
}

.btn-aemb-view {
  background: #15803d;
  color: #ffffff;
  border: none;
  padding: 0.45rem 0.85rem;
  border-radius: 6px;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-aemb-view:hover {
  background: #166534;
}

.btn-modal-already-enrolled {
  background: #15803d !important;
  border-color: #16a34a !important;
}

.btn-modal-already-enrolled:hover {
  background: #166534 !important;
}

.catalogo-pagination-wrapper {
  margin-top: 24px;
  border: 1px solid #E2E8F0;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}
</style>
