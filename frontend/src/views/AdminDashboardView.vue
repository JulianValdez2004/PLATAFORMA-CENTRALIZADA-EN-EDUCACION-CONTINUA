<template>
  <div class="admin-layout">
    <!-- ============================================================== -->
    <!-- BARRA LATERAL (SIDEBAR DE NAVEGACIÓN ADMINISTRATIVA)          -->
    <!-- FIGMA FRAME 4 (55:2566)                                       -->
    <!-- ============================================================== -->
    <aside class="admin-sidebar" aria-label="Navegación administrativa">
      <!-- Identidad Institucional -->
      <div class="sidebar-identity">
        <div class="brand-header" @click="router.push('/admin')">
          <img
            src="/logo-univalle-seccional-palmira.png"
            alt="Escudo Universidad del Valle"
            class="brand-shield"
          />
          <div class="brand-titles">
            <span class="univ-title">Universidad del Valle</span>
            <span class="campus-sub">SECCIONAL PALMIRA</span>
          </div>
        </div>

        <div class="product-badge">
          <span>EDUCACIÓN CONTINUA</span>
        </div>
      </div>

      <div class="sidebar-divider" aria-hidden="true"></div>

      <!-- Menú: GESTIÓN GENERAL -->
      <nav class="sidebar-nav-section" aria-label="Gestión general">
        <span class="nav-section-title">GESTIÓN GENERAL</span>

        <button
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'resumen' }"
          @click="seccionActiva = 'resumen'"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect width="7" height="9" x="3" y="3" rx="1" />
            <rect width="7" height="5" x="14" y="3" rx="1" />
            <rect width="7" height="9" x="14" y="12" rx="1" />
            <rect width="7" height="5" x="3" y="16" rx="1" />
          </svg>
          <span class="nav-label">Resumen</span>
        </button>

        <button
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'programas' }"
          @click="seccionActiva = 'programas'"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
          </svg>
          <span class="nav-label">Programas y cursos</span>
        </button>

        <button
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'aspirantes' }"
          @click="seccionActiva = 'aspirantes'"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
          <span class="nav-label">Aspirantes</span>
        </button>

        <!-- Apartado Pagos cambiado por Inscripciones (Matrícula eliminada según especificación) -->
        <button
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'inscripciones' }"
          @click="seccionActiva = 'inscripciones'"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
            <path d="M15 2H9a1 1 0 0 0-1 1v2a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V3a1 1 0 0 0-1-1Z" />
            <path d="m9 14 2 2 4-4" />
          </svg>
          <span class="nav-label">Inscripciones</span>
          <span class="nav-counter">12</span>
        </button>
      </nav>

      <!-- Menú: ADMINISTRACIÓN -->
      <nav class="sidebar-nav-section" aria-label="Administración del sistema">
        <span class="nav-section-title">ADMINISTRACIÓN</span>

        <button
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'usuarios' }"
          @click="seccionActiva = 'usuarios'"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <circle cx="19" cy="11" r="2" />
            <path d="M19 8v1M19 13v1M21.6 9.5l-.87.5M17.27 12l-.87.5M21.6 12.5l-.87-.5M17.27 10l-.87-.5" />
          </svg>
          <span class="nav-label">Usuarios y roles</span>
        </button>

        <button
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'reportes' }"
          @click="seccionActiva = 'reportes'"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 3v18h18" />
            <path d="M18 17V9" />
            <path d="M13 17V5" />
            <path d="M8 17v-3" />
          </svg>
          <span class="nav-label">Reportes</span>
        </button>

        <button
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'configuracion' }"
          @click="seccionActiva = 'configuracion'"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="3" />
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z" />
          </svg>
          <span class="nav-label">Configuración</span>
        </button>
      </nav>

      <!-- Pie de Sidebar: Soporte Institucional -->
      <div class="sidebar-support">
        <div class="support-card">
          <div class="support-header">
            <svg class="support-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" />
              <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
              <line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
            <span class="support-title">Centro de ayuda</span>
          </div>
          <p class="support-desc">Consulte guías o contacte a soporte institucional.</p>
        </div>
      </div>
    </aside>

    <!-- ============================================================== -->
    <!-- ÁREA DE TRABAJO PRINCIPAL (WORK AREA)                          -->
    <!-- FIGMA FRAME 4 (55:2615)                                       -->
    <!-- ============================================================== -->
    <div class="admin-main-area">
      <!-- ENCABEZADO ADMINISTRATIVO SUPERIOR (55:2616) -->
      <header class="admin-topbar">
        <div class="topbar-context">
          <span class="breadcrumb-tag">
            {{ seccionActiva === 'usuarios' ? 'ADMINISTRACIÓN / USUARIOS Y ROLES' : 'ADMINISTRACIÓN / RESUMEN' }}
          </span>
          <h1 class="page-title">
            {{ seccionActiva === 'usuarios' ? 'Gestión de Usuarios y Roles' : 'Panel de control' }}
          </h1>
        </div>

        <div class="topbar-actions">
          <!-- Indicador de actualización -->
          <button
            type="button"
            class="btn-sync-status"
            @click="refrescarDatos"
            :title="'Última sincronización: ' + horaActualizacion"
          >
            <svg
              class="sync-icon"
              :class="{ spinning: estaSincronizando }"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path d="M21 2v6h-6" />
              <path d="M3 12a9 9 0 0 1 15-6.7L21 8" />
              <path d="M3 22v-6h6" />
              <path d="M21 12a9 9 0 0 1-15 6.7L3 16" />
            </svg>
            <span>Actualizado hoy, {{ horaActualizacion }}</span>
          </button>

          <!-- Botón de Notificaciones Estandarizado -->
          <div class="notif-wrapper" ref="notifRef">
            <button
              type="button"
              class="btn-notif-bell"
              @click.stop="toggleNotif"
              :aria-expanded="mostrarNotif"
              title="Notificaciones de plataforma"
              id="btn-notificaciones-admin"
            >
              <svg class="bell-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                <path d="M13.73 21a2 2 0 0 1-3.46 0" />
              </svg>
              <span v-if="notificacionesNoLeidas > 0" class="notif-badge">
                {{ notificacionesNoLeidas }}
              </span>
            </button>

            <!-- Panel Flotante de Notificaciones Estandarizado -->
            <transition name="dropdown-fade">
              <div v-if="mostrarNotif" class="notif-popover">
                <div class="notif-popover-header">
                  <span class="popover-title">Notificaciones del Sistema</span>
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
                    v-for="notif in listaNotificacionesAdmin"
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

          <!-- Perfil del Administrador Estandarizado -->
          <div class="user-menu-wrapper" ref="profileRef">
            <button
              type="button"
              class="user-profile-button"
              @click.stop="toggleMenuPerfil"
              :aria-expanded="mostrarMenuPerfil"
              aria-haspopup="true"
              id="btn-perfil-admin"
            >
              <!-- Avatar Circular con Iniciales -->
              <div class="user-avatar-circle" aria-hidden="true">
                {{ inicialesAdmin }}
              </div>

              <!-- Textos: Nombre y Rol -->
              <div class="user-details-box">
                <span class="user-full-name">{{ nombreCortoAdmin }}</span>
                <span class="user-role-chip">{{ etiquetaRolAdmin }}</span>
              </div>

              <!-- Flecha Desplegable -->
              <svg
                class="chevron-arrow"
                :class="{ 'rotate-180': mostrarMenuPerfil }"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                aria-hidden="true"
              >
                <polyline points="6 9 12 15 18 9" />
              </svg>
            </button>

            <!-- Menú Desplegable Estandarizado -->
            <transition name="dropdown-fade">
              <div v-if="mostrarMenuPerfil" class="user-dropdown-panel" role="menu">
                <div class="user-dropdown-identity">
                  <span class="dropdown-user-title">{{ nombreCompletoAdmin }}</span>
                  <span class="dropdown-user-subtitle">{{ correoAdmin }}</span>
                </div>

                <div class="panel-divider"></div>

                <button
                  type="button"
                  class="dropdown-action-item"
                  role="menuitem"
                  @click="router.push('/')"
                  id="menu-ver-catalogo"
                >
                  <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                  </svg>
                  <span>Ver catálogo público</span>
                </button>

                <button
                  type="button"
                  class="dropdown-action-item"
                  role="menuitem"
                  @click="seccionActiva = 'configuracion'; mostrarMenuPerfil = false"
                  id="menu-configuracion-admin"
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
                  @click="cerrarSesionAdmin"
                  id="btn-cerrar-sesion-admin"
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
      </header>

      <!-- CONTENIDO DEL PANEL ADMINISTRATIVO (55:2634) -->
      <main class="admin-content-body">
        <!-- VISTA DE USUARIOS Y ROLES -->
        <template v-if="seccionActiva === 'usuarios'">
          <AdminUsuariosSection />
        </template>

        <!-- VISTA DE RESUMEN INSTITUCIONAL (ORIGINAL) -->
        <template v-else-if="seccionActiva === 'resumen'">
        <!-- 1. RESUMEN INSTITUCIONAL Y FILTROS (55:2635) -->
        <section class="overview-header-row">
          <div class="presentation-block">
            <h2 class="overview-main-title">Resumen institucional</h2>
            <p class="overview-description">
              Seguimiento de demanda, ocupación y recaudo de la oferta de educación continua.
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

        <!-- 2. INDICADORES RESUMEN (4 CARDS MÉTRICAS - 55:2660) -->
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
              <span class="kpi-variation variation-pos">+3 vs. 2026-1</span>
            </div>
            <div class="kpi-body">
              <div class="kpi-val-row">
                <span class="kpi-number">24</span>
                <span class="kpi-label">Cursos activos</span>
              </div>
              <p class="kpi-footer-note">6 inician en los próximos 30 días</p>
            </div>
          </div>

          <!-- Card 2: Aspirantes -->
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
              <span class="kpi-variation variation-pos">+12,4%</span>
            </div>
            <div class="kpi-body">
              <div class="kpi-val-row">
                <span class="kpi-number">486</span>
                <span class="kpi-label">Aspirantes</span>
              </div>
              <p class="kpi-footer-note">En 18 programas con inscripción abierta</p>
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
              <span class="kpi-variation variation-pos">+8,1%</span>
            </div>
            <div class="kpi-body">
              <div class="kpi-val-row">
                <span class="kpi-number">318</span>
                <span class="kpi-label">Pagos confirmados</span>
              </div>
              <p class="kpi-footer-note">65,4% de los aspirantes inscritos</p>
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
              <span class="kpi-variation variation-pos">21% restante</span>
            </div>
            <div class="kpi-body">
              <div class="kpi-val-row">
                <span class="kpi-number">127</span>
                <span class="kpi-label">Cupos disponibles</span>
              </div>
              <p class="kpi-footer-note">De 605 cupos habilitados</p>
            </div>
          </div>
        </section>

        <!-- 3. ESPACIO DE GRÁFICAS DEJADO EN BLANCO SEGÚN INSTRUCCIÓN DEL USUARIO -->
        <!-- "no me interesa que implementes la sesion de graficas, eso dejalo en blanco" -->
        <div class="charts-blank-spacer" aria-hidden="true"></div>

        <!-- 4. TABLA DE OPERACIÓN POR CURSO (55:2830) -->
        <section class="courses-table-card" aria-label="Operación consolidada por curso">
          <!-- Encabezado de la Tabla -->
          <div class="table-card-header">
            <div class="table-titles">
              <h3 class="table-main-title">Operación por curso</h3>
              <p class="table-subtext">Seguimiento consolidado de cupos, inscritos y pagos confirmados</p>
            </div>

            <div class="table-actions-toolbar">
              <!-- Buscador -->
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

              <!-- Exportar Excel -->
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
            <span class="col-header col-acciones"></span>
          </div>

          <!-- Filas de Datos -->
          <div class="table-rows-container">
            <div
              v-for="curso in cursosFiltrados"
              :key="curso.codigo"
              class="course-data-row"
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
              <div class="col-cell col-acciones">
                <button
                  type="button"
                  class="btn-row-action"
                  @click="abrirOpcionesCurso(curso)"
                  title="Acciones de gestión"
                >
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="1" />
                    <circle cx="12" cy="5" r="1" />
                    <circle cx="12" cy="19" r="1" />
                  </svg>
                </button>
              </div>
            </div>
          </div>

          <!-- Paginación Institucional -->
          <footer class="table-card-pagination">
            <span class="pagination-counter-text">
              Mostrando {{ cursosFiltrados.length }} de 24 cursos activos
            </span>

            <div class="pagination-controls">
              <button
                type="button"
                class="btn-page-nav"
                :disabled="paginaActual === 1"
                @click="paginaActual--"
                aria-label="Página anterior"
              >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <polyline points="15 18 9 12 15 6" />
                </svg>
              </button>

              <button
                type="button"
                class="btn-page-number"
                :class="{ active: paginaActual === 1 }"
                @click="paginaActual = 1"
              >
                1
              </button>
              <button
                type="button"
                class="btn-page-number"
                :class="{ active: paginaActual === 2 }"
                @click="paginaActual = 2"
              >
                2
              </button>
              <button
                type="button"
                class="btn-page-number"
                :class="{ active: paginaActual === 3 }"
                @click="paginaActual = 3"
              >
                3
              </button>

              <button
                type="button"
                class="btn-page-nav"
                :disabled="paginaActual === 3"
                @click="paginaActual++"
                aria-label="Página siguiente"
              >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <polyline points="9 18 15 12 9 6" />
                </svg>
              </button>
            </div>
          </footer>
        </section>
        </template>
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import AdminUsuariosSection from '../components/admin/AdminUsuariosSection.vue'

const router = useRouter()
const authStore = useAuthStore()

const seccionActiva = ref('resumen')
const filtroPeriodo = ref('2026-2')
const filtroPrograma = ref('Todos')
const filtroEstado = ref('Activos')
const busquedaCurso = ref('')
const paginaActual = ref(1)

const estaSincronizando = ref(false)
const horaActualizacion = ref('08:45')

const mostrarNotif = ref(false)
const mostrarMenuPerfil = ref(false)
const notifRef = ref(null)
const profileRef = ref(null)

// Datos de demostración de cursos basados exactamente en Frame 4 de Figma
const listaCursos = ref([
  {
    nombre: 'Analítica de Datos para la Gestión',
    codigo: 'EC-26018',
    modalidad: 'Virtual',
    cupos: 70,
    inscritos: 62,
    pagos: 51,
    porcentaje: 89,
    estadoTexto: 'Inscripciones abiertas',
    estadoClase: 'abiertas',
  },
  {
    nombre: 'Excel Avanzado y Power Query',
    codigo: 'EC-26011',
    modalidad: 'Híbrido',
    cupos: 60,
    inscritos: 56,
    pagos: 42,
    porcentaje: 93,
    estadoTexto: 'Próximo a iniciar',
    estadoClase: 'proximo',
  },
  {
    nombre: 'Diplomado en Liderazgo Estratégico',
    codigo: 'EC-26007',
    modalidad: 'Presencial',
    cupos: 50,
    inscritos: 45,
    pagos: 38,
    porcentaje: 90,
    estadoTexto: 'Inscripciones abiertas',
    estadoClase: 'abiertas',
  },
  {
    nombre: 'Contratación Estatal',
    codigo: 'EC-26015',
    modalidad: 'Virtual',
    cupos: 55,
    inscritos: 44,
    pagos: 31,
    porcentaje: 80,
    estadoTexto: 'En curso',
    estadoClase: 'encurso',
  },
  {
    nombre: 'Marketing Digital y Comercio Electrónico',
    codigo: 'EC-26022',
    modalidad: 'Virtual',
    cupos: 45,
    inscritos: 38,
    pagos: 29,
    porcentaje: 84,
    estadoTexto: 'Inscripciones abiertas',
    estadoClase: 'abiertas',
  },
  {
    nombre: 'Sistemas de Información Geográfica',
    codigo: 'EC-26004',
    modalidad: 'Presencial',
    cupos: 30,
    inscritos: 30,
    pagos: 27,
    porcentaje: 100,
    estadoTexto: 'Cupo completo',
    estadoClase: 'completo',
  },
])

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

const nombreAdmin = computed(() => {
  return authStore.user?.nombres_apellidos || authStore.user?.nombre_usuario || 'Andrea Martínez'
})

const nombreCortoAdmin = computed(() => {
  const nombre = nombreAdmin.value.trim()
  const partes = nombre.split(/\s+/).filter(Boolean)
  if (partes.length >= 2) {
    return `${partes[0]} ${partes[1]}`
  }
  return nombre
})

const nombreCompletoAdmin = computed(() => {
  return authStore.user?.nombres_apellidos || authStore.user?.nombre_usuario || 'Andrea Martínez'
})

const correoAdmin = computed(() => {
  return authStore.user?.email || authStore.user?.correo || 'admin@correounivalle.edu.co'
})

const etiquetaRolAdmin = computed(() => {
  const r = authStore.user?.rol?.nombre || authStore.user?.perfil_activo || authStore.userRole || 'ADMINISTRADOR'
  return r.toUpperCase()
})

const inicialesAdmin = computed(() => {
  const nombre = nombreAdmin.value.trim()
  const partes = nombre.split(/\s+/).filter(Boolean)
  if (partes.length === 0) return 'AD'
  if (partes.length === 1) return partes[0].substring(0, 2).toUpperCase()
  return (partes[0][0] + partes[partes.length - 1][0]).toUpperCase()
})

const listaNotificacionesAdmin = ref([
  {
    id: 1,
    titulo: 'Inscripciones por validar',
    mensaje: '12 participantes registraron comprobante de pago para verificación.',
    tiempo: 'Hace 15 min',
    leida: false,
  },
  {
    id: 2,
    titulo: 'Límite de capacidad alcanzado',
    mensaje: 'El curso Sistemas de Información Geográfica alcanzó el 100% de cupos.',
    tiempo: 'Hace 1 hora',
    leida: false,
  },
])

const notificacionesNoLeidas = computed(() => {
  return listaNotificacionesAdmin.value.filter((n) => !n.leida).length
})

function toggleMenuPerfil() {
  mostrarMenuPerfil.value = !mostrarMenuPerfil.value
  if (mostrarMenuPerfil.value) {
    mostrarNotif.value = false
  }
}

function toggleNotif() {
  mostrarNotif.value = !mostrarNotif.value
  if (mostrarNotif.value) {
    mostrarMenuPerfil.value = false
  }
}

function marcarTodasLeidas() {
  listaNotificacionesAdmin.value.forEach((n) => {
    n.leida = true
  })
}

function refrescarDatos() {
  estaSincronizando.value = true
  setTimeout(() => {
    const now = new Date()
    const hh = String(now.getHours()).padStart(2, '0')
    const mm = String(now.getMinutes()).padStart(2, '0')
    horaActualizacion.value = `${hh}:${mm}`
    estaSincronizando.value = false
  }, 600)
}

function exportarReporteGeneral() {
  alert('Generando consolidado oficial en formato Excel para el periodo ' + filtroPeriodo.value + '...')
}

function exportarCursosExcel() {
  alert('Exportando la tabla de cursos consolidada en formato .xlsx...')
}

function abrirOpcionesCurso(curso) {
  alert(`Gestión operativa para: "${curso.nombre}" (${curso.codigo}). Modificar cupos o gestionar lista de aspirantes.`)
}

async function cerrarSesionAdmin() {
  mostrarMenuPerfil.value = false
  mostrarNotif.value = false
  await authStore.logout()
  router.push('/login')
}

function handleClickOutside(event) {
  if (profileRef.value && !profileRef.value.contains(event.target)) {
    mostrarMenuPerfil.value = false
  }
  if (notifRef.value && !notifRef.value.contains(event.target)) {
    mostrarNotif.value = false
  }
}

function handlePageShow(event) {
  // Protección de seguridad institucional: si se vuelve con el botón atrás tras revocar token, expulsar a login
  if (event.persisted) {
    const token = localStorage.getItem('sia_token')
    if (!token) {
      router.push('/login')
    }
  }
}

onMounted(() => {
  // Sincronizar hora actual al montar
  const now = new Date()
  const hh = String(now.getHours()).padStart(2, '0')
  const mm = String(now.getMinutes()).padStart(2, '0')
  horaActualizacion.value = `${hh}:${mm}`

  document.addEventListener('click', handleClickOutside)
  window.addEventListener('pageshow', handlePageShow)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
  window.removeEventListener('pageshow', handlePageShow)
})
</script>

<style scoped>
/* ==========================================================================
   PALETA INSTITUCIONAL UNIVALLE & FIGMA FRAME 4
   Fondo General:    #F6F8FC
   Blanco:           #FFFFFF
   Gris Bordes:      #E2E8F0
   Gris Texto:       #64748B / #475569
   Texto Oscuro:     #111827
   Rojo Univalle:    #AD1427 / #C20E1A
   Rojo Oscuro:      #8F0F20
   Rosa Institucional: #FFF2F4
   Verde Exito:      #16794B / #EAF7F0
   Azul Métrica:     #315B8A / #EAF2FB
   Ámbar Métrica:    #B45309 / #FFF7E6
   ========================================================================== */

.admin-layout {
  display: flex;
  min-height: 100vh;
  width: 100%;
  background-color: #f6f8fc;
  color: #111827;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
}

/* ==========================================================================
   BARRA LATERAL (SIDEBAR)
   ========================================================================== */
.admin-sidebar {
  width: 244px;
  min-height: 100vh;
  background-color: #ffffff;
  border-right: 1px solid #e2e8f0;
  display: flex;
  flex-direction: column;
  position: sticky;
  top: 0;
  height: 100vh;
  overflow-y: auto;
  flex-shrink: 0;
  z-index: 40;
}

.sidebar-identity {
  padding: 24px 22px 20px 22px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.brand-header {
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
}

.brand-shield {
  width: 40px;
  height: 40px;
  object-fit: contain;
  flex-shrink: 0;
}

.brand-titles {
  display: flex;
  flex-direction: column;
  line-height: 1.15;
}

.univ-title {
  font-size: 15px;
  font-weight: 700;
  color: #111827;
}

.campus-sub {
  font-size: 10.5px;
  font-weight: 700;
  color: #ad1427;
  letter-spacing: 0.3px;
  margin-top: 2px;
}

.product-badge {
  background-color: #fff2f4;
  padding: 6px 10px;
  border-radius: 6px;
}

.product-badge span {
  font-size: 10.5px;
  font-weight: 700;
  color: #8f0f20;
  letter-spacing: 0.5px;
}

.sidebar-divider {
  height: 1px;
  background-color: #e2e8f0;
  width: 100%;
}

.sidebar-nav-section {
  padding: 16px 14px 8px 14px;
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.nav-section-title {
  font-size: 10px;
  font-weight: 700;
  color: #64748b;
  letter-spacing: 0.5px;
  padding: 0 10px 4px 10px;
}

.nav-item {
  width: 100%;
  height: 42px;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 0 12px;
  border-radius: 6px;
  border: none;
  background: transparent;
  color: #475569;
  font-size: 13.5px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.15s ease;
  position: relative;
  text-align: left;
}

.nav-item:hover {
  background-color: #f8fafc;
  color: #111827;
}

.nav-item.active {
  background-color: #fff2f4;
  color: #8f0f20;
  font-weight: 700;
  border-left: 3px solid #ad1427;
}

.nav-icon {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
}

.nav-label {
  flex: 1;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.nav-counter {
  background-color: #ad1427;
  color: #ffffff;
  font-size: 10px;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 999px;
  line-height: 1;
}

.sidebar-support {
  margin-top: auto;
  padding: 18px 14px 22px 14px;
}

.support-card {
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 14px;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.support-header {
  display: flex;
  align-items: center;
  gap: 8px;
}

.support-icon {
  width: 16px;
  height: 16px;
  color: #64748b;
}

.support-title {
  font-size: 12px;
  font-weight: 700;
  color: #111827;
}

.support-desc {
  font-size: 11px;
  color: #64748b;
  line-height: 1.4;
  margin: 0;
}

/* ==========================================================================
   ÁREA DE TRABAJO PRINCIPAL (WORK AREA)
   ========================================================================== */
.admin-main-area {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-width: 0;
}

/* TOPBAR SUPERIOR */
.admin-topbar {
  height: 74px;
  background-color: #ffffff;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 32px;
  position: sticky;
  top: 0;
  z-index: 30;
}

.topbar-context {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}

.breadcrumb-tag {
  font-size: 11px;
  font-weight: 700;
  color: #ad1427;
  letter-spacing: 0.5px;
}

.page-title {
  font-size: 19px;
  font-weight: 700;
  color: #111827;
  margin: 2px 0 0 0;
}

.topbar-actions {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.btn-sync-status {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 9999px;
  padding: 0.35rem 0.85rem;
  font-size: 0.78rem;
  font-weight: 600;
  color: #475569;
  cursor: pointer;
  transition: all 0.2s ease;
  height: 38px;
}

.btn-sync-status:hover {
  background-color: #f1f5f9;
  border-color: #cbd5e1;
  color: #0b1c30;
}

.sync-icon {
  width: 14px;
  height: 14px;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  100% {
    transform: rotate(360deg);
  }
}

/* ==========================================================================
   NOTIFICACIONES ESTANDARIZADAS (IGUAL A ASPIRANTE)
   ========================================================================== */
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

/* ==========================================================================
   BOTÓN DE PERFIL Y DROPDOWN ESTANDARIZADOS (IGUAL A ASPIRANTE)
   ========================================================================== */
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
  text-transform: uppercase;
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

.dropdown-fade-enter-active,
.dropdown-fade-leave-active {
  transition: all 0.15s ease-out;
}

.dropdown-fade-enter-from,
.dropdown-fade-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

/* CUERPO DEL CONTENIDO */
.admin-content-body {
  padding: 28px 32px 40px 32px;
  display: flex;
  flex-direction: column;
  gap: 24px;
}

/* 1. RESUMEN Y FILTROS */
.overview-header-row {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
}

.presentation-block {
  max-width: 480px;
}

.overview-main-title {
  font-size: 26px;
  font-weight: 700;
  color: #111827;
  margin: 0 0 6px 0;
  letter-spacing: -0.3px;
}

.overview-description {
  font-size: 13.5px;
  color: #64748b;
  margin: 0;
  line-height: 1.45;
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
  gap: 6px;
  min-width: 140px;
}

.filter-group.group-programa {
  min-width: 190px;
}

.filter-field-label {
  font-size: 11.5px;
  font-weight: 600;
  color: #475569;
}

.select-field-box {
  position: relative;
  display: flex;
  align-items: center;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  height: 38px;
  padding: 0 10px;
}

.select-icon {
  width: 15px;
  height: 15px;
  color: #64748b;
  flex-shrink: 0;
}

.header-select {
  border: none;
  background: transparent;
  font-size: 12.5px;
  font-weight: 500;
  color: #111827;
  padding-left: 8px;
  width: 100%;
  cursor: pointer;
  outline: none;
}

.btn-download-report {
  width: 38px;
  height: 38px;
  border-radius: 6px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: #475569;
  transition: all 0.2s ease;
}

.btn-download-report:hover {
  background: #f8fafc;
  color: #ad1427;
  border-color: #ad1427;
}

.btn-download-report svg {
  width: 16px;
  height: 16px;
}

/* 2. KPIS / INDICADORES RESUMEN */
.kpi-metrics-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
}

@media (max-width: 1180px) {
  .kpi-metrics-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

.kpi-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 18px;
  box-shadow: 0px 2px 8px 0px rgba(15, 23, 42, 0.04);
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.kpi-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.kpi-icon-box {
  width: 34px;
  height: 34px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.kpi-icon-box svg {
  width: 18px;
  height: 18px;
}

.icon-red {
  background-color: #fce8eb;
  color: #ad1427;
}

.icon-blue {
  background-color: #eaf2fb;
  color: #315b8a;
}

.icon-green {
  background-color: #eaf7f0;
  color: #16794b;
}

.icon-amber {
  background-color: #fff7e6;
  color: #b45309;
}

.kpi-variation {
  font-size: 11px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 999px;
}

.variation-pos {
  background-color: #eaf7f0;
  color: #16794b;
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
  font-size: 28px;
  font-weight: 700;
  color: #111827;
  line-height: 1;
}

.kpi-label {
  font-size: 13.5px;
  font-weight: 600;
  color: #475569;
}

.kpi-footer-note {
  font-size: 11px;
  color: #64748b;
  margin: 0;
}

/* 3. ESPACIO DE GRÁFICAS EN BLANCO */
.charts-blank-spacer {
  height: 8px;
}

/* 4. TABLA DE OPERACIÓN POR CURSO */
.courses-table-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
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
  width: 220px;
}

.search-icon {
  width: 14px;
  height: 14px;
  color: #64748b;
}

.input-search-course {
  border: none;
  background: transparent;
  font-size: 11.5px;
  color: #111827;
  width: 100%;
  outline: none;
}

.btn-export-excel {
  height: 36px;
  padding: 0 12px;
  display: flex;
  align-items: center;
  gap: 6px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 11.5px;
  font-weight: 700;
  color: #ad1427;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-export-excel:hover {
  background-color: #fff2f4;
  border-color: #ad1427;
}

.btn-export-excel svg {
  width: 14px;
  height: 14px;
}

/* Columnas de la tabla */
.table-column-headers {
  display: grid;
  grid-template-columns: 2.2fr 80px 80px 80px 150px 140px 40px;
  align-items: center;
  padding: 10px 20px;
  background-color: #f8fafc;
  border-top: 1px solid #e2e8f0;
  border-bottom: 1px solid #e2e8f0;
  font-size: 10px;
  font-weight: 700;
  color: #64748b;
  letter-spacing: 0.5px;
}

.col-header.col-cupos,
.col-header.col-inscritos,
.col-header.col-pagos,
.col-header.col-estado {
  text-align: center;
}

.table-rows-container {
  display: flex;
  flex-direction: column;
}

.course-data-row {
  display: grid;
  grid-template-columns: 2.2fr 80px 80px 80px 150px 140px 40px;
  align-items: center;
  padding: 12px 20px;
  border-bottom: 1px solid #e2e8f0;
  transition: background 0.15s ease;
}

.course-data-row:hover {
  background-color: #fbfcfe;
}

.col-cell.col-curso {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.course-name-text {
  font-size: 12.5px;
  font-weight: 700;
  color: #111827;
}

.course-meta-text {
  font-size: 10.5px;
  color: #64748b;
}

.numeric-val {
  font-size: 12.5px;
}

.val-cupos {
  font-weight: 600;
  color: #475569;
}

.val-inscritos {
  font-weight: 700;
  color: #111827;
}

.val-pagos {
  font-weight: 700;
  color: #16794b;
}

/* Ocupación */
.col-cell.col-ocupacion {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.occupancy-stats {
  display: flex;
  align-items: center;
  justify-content: space-between;
  line-height: 1;
}

.occupancy-pct {
  font-size: 10.5px;
  font-weight: 700;
  color: #475569;
}

.occupancy-pct.text-danger {
  color: #ad1427;
}

.occupancy-disp {
  font-size: 9.5px;
  color: #64748b;
}

.occupancy-track {
  height: 5px;
  background-color: #e2e8f0;
  border-radius: 999px;
  overflow: hidden;
  width: 100%;
}

.occupancy-bar {
  height: 100%;
  border-radius: 999px;
  transition: width 0.3s ease;
}

.bar-primary {
  background-color: #315b8a;
}

.bar-danger {
  background-color: #ad1427;
}

/* Chips de Estado */
.status-chip {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 10.5px;
  font-weight: 700;
  white-space: nowrap;
}

.chip-abiertas {
  background-color: #eaf7f0;
  color: #16794b;
}

.chip-proximo {
  background-color: #fff7e6;
  color: #b45309;
}

.chip-encurso {
  background-color: #eaf2fb;
  color: #315b8a;
}

.chip-completo {
  background-color: #fce8eb;
  color: #ad1427;
}

.btn-row-action {
  width: 28px;
  height: 28px;
  border-radius: 6px;
  border: none;
  background: transparent;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: #94a3b8;
  transition: all 0.15s ease;
}

.btn-row-action:hover {
  background-color: #f1f5f9;
  color: #111827;
}

.btn-row-action svg {
  width: 16px;
  height: 16px;
}

/* Paginación */
.table-card-pagination {
  padding: 12px 20px;
  background-color: #f8fafc;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.pagination-counter-text {
  font-size: 10.5px;
  color: #64748b;
}

.pagination-controls {
  display: flex;
  align-items: center;
  gap: 6px;
}

.btn-page-nav {
  width: 28px;
  height: 28px;
  border-radius: 6px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: #64748b;
  transition: all 0.15s ease;
}

.btn-page-nav:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.btn-page-nav:not(:disabled):hover {
  background-color: #f1f5f9;
  color: #111827;
}

.btn-page-nav svg {
  width: 13px;
  height: 13px;
}

.btn-page-number {
  width: 28px;
  height: 28px;
  border-radius: 6px;
  border: 1px solid transparent;
  background: transparent;
  font-size: 11px;
  font-weight: 600;
  color: #64748b;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s ease;
}

.btn-page-number.active {
  background-color: #ad1427;
  color: #ffffff;
  font-weight: 700;
}

.btn-page-number:not(.active):hover {
  background-color: #f1f5f9;
  color: #111827;
}
</style>