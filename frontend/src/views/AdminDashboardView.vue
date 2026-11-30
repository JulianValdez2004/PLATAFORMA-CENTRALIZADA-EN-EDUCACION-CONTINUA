<template>
  <div class="admin-layout">
    <!-- ============================================================== -->
    <!-- BARRA LATERAL (SIDEBAR DE NAVEGACIÓN ADMINISTRATIVA)          -->
    <!-- FIGMA FRAME 4 (55:2566)                                       -->
    <!-- ============================================================== -->
    <aside class="admin-sidebar" aria-label="Navegación administrativa">
      <!-- Identidad Institucional -->
      <div class="sidebar-identity">
        <div class="brand-header" @click="navegar('resumen')">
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
          v-if="authStore.tienePermiso('resumen')"
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'resumen' }"
          @click="navegar('resumen')"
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
          v-if="authStore.tienePermiso('programas')"
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'programas' }"
          @click="navegar('programas')"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
          </svg>
          <span class="nav-label">Programas y cursos</span>
        </button>

        <button
          v-if="authStore.tienePermiso('aspirantes')"
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'aspirantes' }"
          @click="navegar('aspirantes')"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
          <span class="nav-label">Aspirantes</span>
        </button>

        <button
          v-if="authStore.tienePermiso('docentes')"
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'docentes' }"
          @click="navegar('docentes')"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
            <path d="M6 12v5c3 3 9 3 12 0v-5" />
          </svg>
          <span class="nav-label">Docentes</span>
        </button>

        <button
          v-if="authStore.tienePermiso('inscripciones')"
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'inscripciones' }"
          @click="navegar('inscripciones')"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
            <path d="M15 2H9a1 1 0 0 0-1 1v2a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V3a1 1 0 0 0-1-1Z" />
            <path d="m9 14 2 2 4-4" />
          </svg>
          <span class="nav-label">Inscripciones</span>
          <span
            v-if="notificacionesStore.inscripcionesPendientes > 0"
            class="nav-pending-badge"
            :title="`${notificacionesStore.inscripcionesPendientes} inscripciones pendientes por revisar`"
          >
            {{ notificacionesStore.inscripcionesPendientes }}
          </span>
        </button>

        <button
          v-if="!authStore.isMonitor || authStore.tienePermiso('devoluciones')"
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'devoluciones' }"
          @click="navegar('devoluciones')"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
            <path d="M3 3v5h5" />
            <line x1="12" y1="8" x2="12" y2="16" />
            <path d="M14.5 10a2.5 2.5 0 0 0-5 0c0 2 5 1 5 3a2.5 2.5 0 0 1-5 0" />
          </svg>
          <span class="nav-label">Devolución de Dinero</span>
        </button>
      </nav>

      <!-- Menú: ADMINISTRACIÓN (Exclusivo Administrador) -->
      <nav v-if="!authStore.isMonitor" class="sidebar-nav-section" aria-label="Administración del sistema">
        <span class="nav-section-title">ADMINISTRACIÓN</span>

        <button
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'usuarios' }"
          @click="navegar('usuarios')"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
          <span class="nav-label">Usuarios y roles</span>
        </button>

        <button
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'parametros' }"
          @click="navegar('parametros')"
          id="nav-parametros-academicos"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6" />
          </svg>
          <span class="nav-label">Parámetros académicos</span>
        </button>

        <button
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'reportes' }"
          @click="navegar('reportes')"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 3v18h18" />
            <path d="m19 9-5 5-4-4-3 3" />
          </svg>
          <span class="nav-label">Reportes</span>
        </button>

        <button
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'configuracion' }"
          @click="navegar('configuracion')"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="3" />
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z" />
          </svg>
          <span class="nav-label">Configuración</span>
        </button>
      </nav>

      <!-- Menú: MI CUENTA / CONFIGURACIÓN (Exclusivo Monitor) -->
      <nav v-else class="sidebar-nav-section" aria-label="Configuración del monitor">
        <span class="nav-section-title">CONFIGURACIÓN</span>

        <button
          type="button"
          class="nav-item"
          :class="{ active: seccionActiva === 'configuracion' }"
          @click="navegar('configuracion')"
        >
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="3" />
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z" />
          </svg>
          <span class="nav-label">Mi Configuración</span>
        </button>
      </nav>

      <!-- Pie de Sidebar: Soporte Institucional -->
      <div class="sidebar-support">
        <div
          class="support-card"
          @click="soporteStore.abrirModalAyuda()"
          role="button"
          tabindex="0"
          title="Ver canales de ayuda y soporte institucional"
        >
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
      <!-- ENCABEZADO ADMINISTRATIVO SUPERIOR CON RUTA INSTITUCIONAL -->
      <header class="admin-topbar">
        <div class="topbar-context">
          <span class="breadcrumb-tag">
            {{ route.meta.breadcrumb || 'ADMINISTRACIÓN / PANEL' }}
          </span>
        </div>

        <div class="topbar-actions">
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
                  <div v-if="listaNotificacionesAdmin.length === 0" class="notif-empty-state">
                    No hay notificaciones recientes.
                  </div>
                  <div
                    v-for="notif in listaNotificacionesAdmin"
                    :key="notif.id"
                    class="notif-popover-item"
                    :class="{ 'item-unread': !notif.leida }"
                    @click="abrirNotificacionAdmin(notif)"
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
              <div class="user-avatar-circle" aria-hidden="true">
                {{ inicialesAdmin }}
              </div>

              <div class="user-details-box">
                <span class="user-full-name">{{ nombreCortoAdmin }}</span>
                <span class="user-role-chip">{{ etiquetaRolAdmin }}</span>
              </div>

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
                  @click="navegar('configuracion'); mostrarMenuPerfil = false"
                  id="menu-configuracion-admin"
                >
                  <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="3" />
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z" />
                  </svg>
                  <span>{{ authStore.isMonitor ? 'Mi Configuración' : 'Configuración' }}</span>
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

      <!-- CONTENIDO DEL PANEL ADMINISTRATIVO ENRUTADO (VUE ROUTER) -->
      <!-- Las rutas /admin/resumen, /admin/programas, /admin/programas/:id, etc. -->
      <!-- persisten de forma transparente al recargar la página (F5) -->
      <main class="admin-content-body">
        <router-view />
      </main>

      <!-- PIE DE PÁGINA INSTITUCIONAL VISIBLE EN TODOS LOS ROLES -->
      <AppPublicFooter />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useSoporteStore } from '../stores/soporte'
import { useNotificacionesStore } from '../stores/notificaciones'
import { suscribirTiempoReal } from '../services/realtime'
import AppPublicFooter from '../components/layout/AppPublicFooter.vue'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const soporteStore = useSoporteStore()
const notificacionesStore = useNotificacionesStore()

// Sección activa basada en la URL del navegador para persistencia 100% en recargas
const seccionActiva = computed(() => {
  return route.meta.seccion || (route.path.split('/')[2] || 'resumen')
})

function navegar(seccion) {
  router.push(`/admin/${seccion}`)
}

// Estados del menú superior
const mostrarNotif = ref(false)
const mostrarMenuPerfil = ref(false)
const notifRef = ref(null)
const profileRef = ref(null)

const listaNotificacionesAdmin = computed(() => notificacionesStore.notificaciones)

const notificacionesNoLeidas = computed(() => notificacionesStore.noLeidas)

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
    notificacionesStore.cargarNotificaciones()
  }
}

function marcarTodasLeidas() {
  notificacionesStore.marcarTodasLeidas()
}

function abrirNotificacionAdmin(notif) {
  notificacionesStore.marcarLeida(notif)
  mostrarNotif.value = false
  if (notif?.ruta_destino) {
    router.push(notif.ruta_destino)
  }
}

// Perfil del administrador
const usuarioActual = computed(() => {
  return authStore.user || JSON.parse(localStorage.getItem('sia_user') || '{}')
})

const nombreCompletoAdmin = computed(() => {
  return usuarioActual.value.nombres_apellidos || usuarioActual.value.nombre_usuario || 'Administrador Palmira'
})

const nombreCortoAdmin = computed(() => {
  const nom = nombreCompletoAdmin.value.split(' ')
  return nom.length >= 2 ? `${nom[0]} ${nom[1]}` : nom[0]
})

const inicialesAdmin = computed(() => {
  const nom = nombreCompletoAdmin.value.split(' ')
  if (nom.length >= 2) {
    return (nom[0][0] + nom[1][0]).toUpperCase()
  }
  return nom[0].slice(0, 2).toUpperCase()
})

const etiquetaRolAdmin = computed(() => {
  if (authStore.isMonitor) return 'Monitor de Apoyo'
  return 'Administrador'
})

function verificarPermisoRuta() {
  if (!authStore.isMonitor) return
  const seccion = route.meta.seccion || (route.path.split('/')[2] || 'resumen')
  // Configuración es permitida para monitores (cuenta con su propio panel exclusivo de perfil)
  if (seccion === 'configuracion') return

  // Exclusivos de admin
  const exclusivoAdmin = ['usuarios', 'parametros', 'reportes']
  if (exclusivoAdmin.includes(seccion) || !authStore.tienePermiso(seccion)) {
    const permitidos = authStore.monitorPermisos || ['resumen']
    const primeraPermitida = permitidos[0] || 'resumen'
    router.replace(`/admin/${primeraPermitida}`)
  }
}

watch(
  () => route.path,
  () => {
    verificarPermisoRuta()
  },
  { immediate: true }
)

const correoAdmin = computed(() => {
  return usuarioActual.value.correo || 'admin.palmira@correounivalle.edu.co'
})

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
  if (event.persisted) {
    const token = localStorage.getItem('sia_token')
    if (!token) {
      router.push('/login')
    }
  }
}

let desuscribirRealtime = null

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
  window.addEventListener('pageshow', handlePageShow)
  notificacionesStore.cargarNotificaciones()
  desuscribirRealtime = suscribirTiempoReal(() => {
    notificacionesStore.cargarNotificaciones()
  })
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
  window.removeEventListener('pageshow', handlePageShow)
  if (desuscribirRealtime) desuscribirRealtime()
})
</script>

<style scoped>
/* ==========================================================================
   PALETA INSTITUCIONAL UNIVALLE & FIGMA FRAME 4
   ========================================================================== */

.admin-layout {
  display: flex;
  min-height: 100vh;
  width: 100%;
  background-color: #f6f8fc;
  color: #111827;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
}

.nav-pending-badge {
  margin-left: auto;
  background-color: #e20613;
  color: #ffffff;
  font-size: 0.72rem;
  font-weight: 700;
  line-height: 1;
  min-width: 22px;
  height: 22px;
  padding: 0 6px;
  border-radius: 9999px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 1px 2px rgba(226, 6, 19, 0.35);
}

.notif-empty-state {
  padding: 1.5rem 1rem;
  text-align: center;
  font-size: 0.82rem;
  color: #64748b;
}

/* ==========================================================================
   BARRA LATERAL (SIDEBAR)
   ========================================================================== */
.admin-sidebar {
  width: 256px;
  background-color: #ffffff;
  border-right: 1px solid #e2e8f0;
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
  height: 100vh;
  position: sticky;
  top: 0;
  overflow-y: auto;
  align-self: flex-start;
}

.sidebar-identity {
  padding: 20px 18px 14px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.brand-header {
  display: flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  min-width: 0;
  width: 100%;
}

.brand-shield {
  height: 40px;
  width: auto;
  flex-shrink: 0;
  object-fit: contain;
}

.brand-titles {
  display: flex;
  flex-direction: column;
  justify-content: center;
  min-width: 0;
  flex: 1;
  overflow: hidden;
}

.univ-title {
  font-size: 13px;
  font-weight: 700;
  color: #111827;
  letter-spacing: -0.2px;
  line-height: 1.2;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.campus-sub {
  font-size: 8.8px;
  font-weight: 700;
  color: #c20e1a;
  letter-spacing: 0.35px;
  line-height: 1.25;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 100%;
}

.product-badge {
  background-color: #fff2f4;
  border: 1px solid #fed7dc;
  border-radius: 4px;
  padding: 4px 8px;
  display: inline-flex;
}

.product-badge span {
  font-size: 10px;
  font-weight: 700;
  color: #c20e1a;
  letter-spacing: 0.5px;
}

.sidebar-divider {
  height: 1px;
  background-color: #f1f5f9;
  margin: 0 20px 16px;
}

.sidebar-nav-section {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 0 12px 16px;
}

.nav-section-title {
  font-size: 10.5px;
  font-weight: 700;
  color: #94a3b8;
  letter-spacing: 0.6px;
  padding: 6px 12px;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 8px;
  border: none;
  background: transparent;
  color: #475569;
  font-size: 13.5px;
  font-weight: 500;
  cursor: pointer;
  width: 100%;
  text-align: left;
  transition: all 0.15s ease;
}

.nav-item:hover {
  background-color: #f8fafc;
  color: #111827;
}

.nav-item.active {
  background-color: #fff2f4;
  color: #c20e1a;
  font-weight: 600;
}

.nav-icon {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
}

.nav-label {
  flex: 1;
}

.sidebar-support {
  margin-top: auto;
  padding: 20px;
}

.support-card {
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 14px;
  display: flex;
  flex-direction: column;
  gap: 6px;
  cursor: pointer;
  transition: all 0.2s ease;
  user-select: none;
}

.support-card:hover {
  background-color: #FFFFFF;
  border-color: #CBD5E1;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
  transform: translateY(-1px);
}

.support-header {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #111827;
}

.support-icon {
  width: 16px;
  height: 16px;
  color: #c20e1a;
}

.support-title {
  font-size: 12.5px;
  font-weight: 600;
}

.support-desc {
  font-size: 11px;
  color: #64748b;
  margin: 0;
  line-height: 1.4;
}

/* ==========================================================================
   ÁREA PRINCIPAL Y TOPBAR
   ========================================================================== */
.admin-main-area {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.admin-topbar {
  height: 72px;
  background-color: #ffffff;
  border-bottom: 1px solid #e2e8f0;
  padding: 0 32px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: sticky;
  top: 0;
  z-index: 20;
}

.topbar-context {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.breadcrumb-tag {
  font-size: 0.72rem;
  font-weight: 700;
  color: #64748b;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.page-title {
  font-size: 1.25rem;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.02em;
  margin: 0;
}

.topbar-actions {
  display: flex;
  align-items: center;
  gap: 16px;
}

/* PILL DE TIEMPO REAL */
.btn-sync-action-clean {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background-color: #f8fafc;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  padding: 6px 12px;
  font-size: 13px;
  font-weight: 600;
  color: #334155;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-sync-action-clean:hover {
  background-color: #f1f5f9;
  border-color: #94a3b8;
  color: #0f172a;
}

.btn-sync-action-clean .sync-icon {
  width: 14px;
  height: 14px;
}

.live-pulse-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background-color: #94a3b8;
  display: inline-block;
  transition: all 0.2s ease;
}

.live-pulse-dot.dot-active {
  background-color: #10b981;
  box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
  animation: pulse-green 2s infinite ease-in-out;
}

@keyframes pulse-green {
  0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); }
  70% { box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
  100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

.live-text-wrap {
  display: flex;
  align-items: center;
  gap: 4px;
}

.live-title {
  font-weight: 800;
  font-size: 0.72rem;
  letter-spacing: 0.05em;
  color: #0f172a;
}

.live-time {
  font-size: 0.78rem;
  color: #64748b;
  font-weight: 500;
}

.btn-sync-action {
  background: none;
  border: none;
  padding: 0;
  cursor: pointer;
  color: #64748b;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-left: 2px;
  transition: color 0.15s ease;
}

.btn-sync-action:hover {
  color: #1e40af;
}

.sync-icon {
  width: 14px;
  height: 14px;
}

.sync-icon.spinning {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

/* NOTIFICACIONES */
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

.notif-popover {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  width: 320px;
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.1);
  overflow: hidden;
  z-index: 50;
}

.notif-popover-header {
  padding: 12px 16px;
  border-bottom: 1px solid #f1f5f9;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.popover-title {
  font-size: 12.5px;
  font-weight: 700;
  color: #0f172a;
}

.btn-mark-read {
  background: none;
  border: none;
  color: #1e40af;
  font-size: 11px;
  font-weight: 600;
  cursor: pointer;
}

.notif-popover-list {
  display: flex;
  flex-direction: column;
  max-height: 280px;
  overflow-y: auto;
}

.notif-popover-item {
  padding: 10px 16px;
  display: flex;
  gap: 10px;
  border-bottom: 1px solid #f8fafc;
  cursor: pointer;
}

.notif-popover-item:hover {
  background-color: #f8fafc;
}

.notif-bullet {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background-color: #cbd5e1;
  margin-top: 5px;
  flex-shrink: 0;
}

.notif-bullet.active {
  background-color: #c20e1a;
}

.notif-text-wrap {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.notif-item-title {
  font-size: 12px;
  color: #0f172a;
}

.notif-item-desc {
  font-size: 11.5px;
  color: #64748b;
  margin: 0;
  line-height: 1.35;
}

.notif-item-time {
  font-size: 10px;
  color: #94a3b8;
}

/* PERFIL DE USUARIO */
.user-divider {
  width: 1px;
  height: 28px;
  background-color: #e2e8f0;
}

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
  margin-right: 0.25rem;
}

.chevron-arrow.rotate-180 {
  transform: rotate(180deg);
}

.user-dropdown-panel {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  width: 240px;
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.1);
  padding: 8px 0;
  z-index: 50;
}

.user-dropdown-identity {
  padding: 8px 16px;
  display: flex;
  flex-direction: column;
}

.dropdown-user-title {
  font-size: 13px;
  font-weight: 700;
  color: #0f172a;
}

.dropdown-user-subtitle {
  font-size: 11px;
  color: #64748b;
}

.panel-divider {
  height: 1px;
  background-color: #f1f5f9;
  margin: 6px 0;
}

.dropdown-action-item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 9px 16px;
  background: none;
  border: none;
  font-size: 13px;
  color: #334155;
  cursor: pointer;
  text-align: left;
  transition: background-color 0.15s ease;
}

.dropdown-action-item:hover {
  background-color: #f8fafc;
  color: #0f172a;
}

.item-logout {
  color: #c20e1a;
}

.item-logout:hover {
  background-color: #fff1f2;
  color: #9f1239;
}

.dropdown-item-svg {
  width: 16px;
  height: 16px;
}

/* ==========================================================================
   CUERPO DE CONTENIDO ADMINISTRATIVO
   ========================================================================== */
.admin-content-body {
  padding: 28px 32px;
  flex: 1;
}

@media (max-width: 900px) {
  .admin-layout {
    flex-direction: column;
  }
  .admin-sidebar {
    width: 100%;
    min-height: auto;
    position: static;
  }
  .admin-topbar {
    padding: 0 16px;
  }
  .admin-content-body {
    padding: 20px 16px;
  }
}
</style>
