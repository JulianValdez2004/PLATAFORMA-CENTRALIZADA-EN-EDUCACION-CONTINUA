<template>
  <header class="main-header">
    <div class="header-container">
      <!-- Logo e Identidad Institucional -->
      <div class="institutional-brand" @click="irAlCatalogo" role="button" tabindex="0">
        <img
          :src="logoUnivalleUrl"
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

      <!-- Navegación Principal Unificada -->
      <nav class="main-nav" aria-label="Navegación principal">
        <router-link to="/" class="nav-link" :class="{ active: route.path === '/' }">
          {{ idiomaStore.t('nav_ofertas') }}
          <span v-if="route.path === '/'" class="active-indicator" aria-hidden="true"></span>
        </router-link>

        <router-link
          v-if="authStore.isAuthenticated"
          to="/mis-inscripciones"
          class="nav-link"
          :class="{ active: route.path === '/mis-inscripciones' }"
        >
          {{ idiomaStore.t('nav_mis_inscripciones') }}
          <span v-if="route.path === '/mis-inscripciones'" class="active-indicator" aria-hidden="true"></span>
        </router-link>

        <a href="#ayuda" class="nav-link" @click.prevent="emitirAyuda">
          {{ idiomaStore.t('nav_ayuda') }}
        </a>
      </nav>

      <!-- Selector de Idioma (ES / EN, solo cliente) -->
      <button
        type="button"
        class="lang-selector"
        :title="idiomaStore.t('lang_tooltip')"
        @click="idiomaStore.alternarIdioma()"
        id="btn-cambiar-idioma"
      >
        <svg class="globe-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10" />
          <line x1="2" y1="12" x2="22" y2="12" />
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
        </svg>
        <span class="lang-text">{{ idiomaStore.t('lang_label') }}</span>
      </button>

      <!-- Acciones de Usuario (Iniciar sesión / Registrarme o Sesión activa) -->
      <div class="header-actions">
        <template v-if="!authStore.isAuthenticated">
          <button
            type="button"
            class="btn-action btn-login desktop-only-action"
            :class="{ 'btn-active-route': route.path === '/login' }"
            @click="router.push('/login')"
            id="btn-iniciar-sesion"
          >
            {{ idiomaStore.t('nav_iniciar_sesion') }}
          </button>
          <button
            type="button"
            class="btn-action btn-register desktop-only-action"
            :class="{ 'btn-active-route': route.path === '/registro' }"
            @click="router.push('/registro')"
            id="btn-registrarse"
          >
            {{ idiomaStore.t('nav_registrarme') }}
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

              <!-- Panel Desplegable de Notificaciones -->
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
                    <div v-if="listaNotificaciones.length === 0" class="notif-empty-state" style="padding:1.25rem 1rem;text-align:center;font-size:0.82rem;color:#64748b;">
                      No tienes notificaciones recientes.
                    </div>
                    <div
                      v-for="notif in listaNotificaciones"
                      :key="notif.id"
                      class="notif-popover-item"
                      :class="{ 'item-unread': !notif.leida }"
                      @click="abrirNotificacion(notif)"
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

            <!-- Separador vertical -->
            <div class="user-divider" aria-hidden="true"></div>

            <!-- Menú de Perfil de Usuario (Escritorio) -->
            <div class="user-menu-wrapper" ref="menuRef">
              <button
                type="button"
                class="user-profile-button"
                @click.stop="toggleMenuUsuario"
                :aria-expanded="mostrarMenuUsuario"
                aria-haspopup="true"
                id="btn-perfil-aspirante"
              >
                <!-- Avatar Circular -->
                <div class="user-avatar-circle" aria-hidden="true">
                  {{ inicialesUsuario }}
                </div>

                <!-- Textos -->
                <div class="user-details-box">
                  <span class="user-full-name">{{ nombreCortoUsuario }}</span>
                  <span class="user-role-chip">{{ etiquetaRol }}</span>
                </div>

                <!-- Flecha -->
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

              <!-- Panel Desplegable de Usuario -->
              <transition name="dropdown-fade">
                <div v-if="mostrarMenuUsuario" class="user-dropdown-panel" role="menu">
                  <div class="user-dropdown-identity">
                    <span class="dropdown-user-title">{{ nombreCompletoUsuario }}</span>
                    <span class="dropdown-user-subtitle">{{ authStore.user?.correo || authStore.user?.email }}</span>
                  </div>

                  <div class="panel-divider"></div>

                  <button
                    v-if="authStore.isAdmin || authStore.isMonitor"
                    type="button"
                    class="dropdown-action-item"
                    role="menuitem"
                    @click="irA('/admin')"
                    id="menu-panel-admin"
                  >
                    <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <rect width="7" height="9" x="3" y="3" rx="1" />
                      <rect width="7" height="5" x="14" y="3" rx="1" />
                      <rect width="7" height="9" x="14" y="12" rx="1" />
                      <rect width="7" height="5" x="3" y="16" rx="1" />
                    </svg>
                    <span>{{ authStore.isMonitor ? 'Panel operativo' : 'Panel administrativo' }}</span>
                  </button>

                  <button
                    type="button"
                    class="dropdown-action-item"
                    role="menuitem"
                    @click="irA('/mis-inscripciones')"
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
                    @click="irA('/')"
                  >
                    <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                      <polyline points="9 22 9 12 15 12 15 22" />
                    </svg>
                    <span>Oferta Educación Continua</span>
                  </button>

                  <button
                    v-if="authStore.isAspirante"
                    type="button"
                    class="dropdown-action-item"
                    role="menuitem"
                    @click="abrirConfiguracionAspirante"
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
                    @click="cerrarSesion"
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

        <!-- Botón Menú Hamburguesa (Móvil / Tablet <= 960px) -->
        <button
          type="button"
          class="btn-hamburger"
          @click.stop="toggleMenuMovil"
          :aria-expanded="mostrarMenuMovil"
          aria-controls="mobile-nav-drawer"
          :aria-label="mostrarMenuMovil ? 'Cerrar menú de navegación' : 'Abrir menú de navegación'"
          id="btn-hamburger-menu"
        >
          <svg v-if="!mostrarMenuMovil" class="hamburger-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
            <line x1="3" y1="6" x2="21" y2="6" />
            <line x1="3" y1="12" x2="21" y2="12" />
            <line x1="3" y1="18" x2="21" y2="18" />
          </svg>
          <svg v-else class="hamburger-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
          </svg>
        </button>
      </div>
    </div>

    <!-- Menú Hamburguesa Desplegable (Móvil / Tablet) -->
    <transition name="mobile-drawer">
      <div
        v-if="mostrarMenuMovil"
        id="mobile-nav-drawer"
        class="mobile-menu-drawer"
        ref="mobileMenuRef"
        role="navigation"
        aria-label="Menú móvil de aspirantes"
      >
        <div class="mobile-drawer-inner">
          <!-- Identidad de usuario autenticado (Aspirante Externo, Activo, Egresado, etc.) -->
          <div v-if="authStore.isAuthenticated" class="mobile-user-card">
            <div class="user-avatar-circle" aria-hidden="true">
              {{ inicialesUsuario }}
            </div>
            <div class="mobile-user-meta">
              <strong class="mobile-user-name">{{ nombreCompletoUsuario }}</strong>
              <span class="mobile-user-email">{{ authStore.user?.correo || authStore.user?.email }}</span>
              <div class="mobile-user-badges">
                <span class="user-role-chip">{{ etiquetaRol }}</span>
                <span v-if="tipoAspiranteEtiqueta" class="mobile-type-chip">{{ tipoAspiranteEtiqueta }}</span>
              </div>
            </div>
          </div>

          <div class="mobile-drawer-badge-row">
            <span class="mobile-edu-pill">EDUCACIÓN CONTINUA</span>
          </div>

          <!-- Enlaces principales -->
          <div class="mobile-nav-group">
            <span class="mobile-group-label">Navegación</span>

            <button
              type="button"
              class="mobile-nav-item"
              :class="{ active: route.path === '/' }"
              @click="irA('/')"
            >
              <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                <polyline points="9 22 9 12 15 12 15 22" />
              </svg>
              <span>Oferta Educación Continua</span>
            </button>

            <button
              v-if="authStore.isAuthenticated"
              type="button"
              class="mobile-nav-item"
              :class="{ active: route.path === '/mis-inscripciones' }"
              @click="irA('/mis-inscripciones')"
            >
              <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
              </svg>
              <span>Mis Inscripciones</span>
            </button>

            <button
              type="button"
              class="mobile-nav-item"
              @click="emitirAyudaMovil"
            >
              <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10" />
                <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
                <line x1="12" y1="17" x2="12.01" y2="17" />
              </svg>
              <span>Ayuda y Soporte</span>
            </button>
          </div>

          <!-- Acciones de cuenta -->
          <div v-if="!authStore.isAuthenticated" class="mobile-auth-actions">
            <button
              type="button"
              class="btn-action btn-login mobile-full-btn"
              :class="{ 'btn-active-route': route.path === '/login' }"
              @click="irA('/login')"
            >
              INICIAR SESIÓN
            </button>
            <button
              type="button"
              class="btn-action btn-register mobile-full-btn"
              :class="{ 'btn-active-route': route.path === '/registro' }"
              @click="irA('/registro')"
            >
              REGISTRARME
            </button>
          </div>

          <div v-else class="mobile-nav-group mobile-account-group">
            <span class="mobile-group-label">Mi Cuenta</span>

            <button
              v-if="authStore.isAdmin || authStore.isMonitor"
              type="button"
              class="mobile-nav-item"
              @click="irA('/admin')"
            >
              <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect width="7" height="9" x="3" y="3" rx="1" />
                <rect width="7" height="5" x="14" y="3" rx="1" />
                <rect width="7" height="9" x="14" y="12" rx="1" />
                <rect width="7" height="5" x="3" y="16" rx="1" />
              </svg>
              <span>{{ authStore.isMonitor ? 'Panel operativo' : 'Panel administrativo' }}</span>
            </button>

            <button
              v-if="authStore.isAspirante"
              type="button"
              class="mobile-nav-item"
              @click="abrirConfiguracionAspirante"
            >
              <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="3" />
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z" />
              </svg>
              <span>Configuración de Perfil</span>
            </button>

            <button
              type="button"
              class="mobile-nav-item item-logout"
              @click="cerrarSesion"
            >
              <svg class="dropdown-item-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                <polyline points="16 17 21 12 16 7" />
                <line x1="21" y1="12" x2="9" y2="12" />
              </svg>
              <span>Cerrar sesión</span>
            </button>
          </div>
        </div>
      </div>
    </transition>

    <!-- Sub-header Bar Institucional -->
    <div class="sub-header-bar" :class="{ 'sub-header-catalog': subheaderVariant === 'catalog' }">
      <div class="sub-header-content">
        <span class="sub-header-quote">Educación para seguir creciendo</span>
        <slot name="subheader-actions" />
      </div>
    </div>
  </header>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
const logoUnivalleUrl = `${import.meta.env.BASE_URL}logo-univalle-seccional-palmira.png`
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../../stores/auth'
import { useIdiomaStore } from '../../stores/idioma'
import { useSoporteStore } from '../../stores/soporte'
import { useNotificacionesStore } from '../../stores/notificaciones'

defineProps({
  subheaderVariant: {
    type: String,
    default: 'default',
  },
})

const emit = defineEmits(['ayuda'])

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const idiomaStore = useIdiomaStore()
const soporteStore = useSoporteStore()
const notificacionesStore = useNotificacionesStore()

// Menús desplegables
const mostrarMenuUsuario = ref(false)
const mostrarNotificaciones = ref(false)
const mostrarMenuMovil = ref(false)
const menuRef = ref(null)
const notifRef = ref(null)
const mobileMenuRef = ref(null)

const listaNotificaciones = computed(() => notificacionesStore.notificaciones)

const notificacionesNoLeidas = computed(() => notificacionesStore.noLeidas)

function marcarTodasLeidas() {
  notificacionesStore.marcarTodasLeidas()
}

function toggleNotificaciones() {
  mostrarNotificaciones.value = !mostrarNotificaciones.value
  if (mostrarNotificaciones.value) {
    mostrarMenuUsuario.value = false
    mostrarMenuMovil.value = false
    notificacionesStore.cargarNotificaciones()
  }
}

function abrirNotificacion(notif) {
  notificacionesStore.marcarLeida(notif)
  mostrarNotificaciones.value = false
  if (notif?.ruta_destino) {
    router.push(notif.ruta_destino)
  }
}

function toggleMenuUsuario() {
  mostrarMenuUsuario.value = !mostrarMenuUsuario.value
  if (mostrarMenuUsuario.value) {
    mostrarNotificaciones.value = false
    mostrarMenuMovil.value = false
  }
}

function toggleMenuMovil() {
  mostrarMenuMovil.value = !mostrarMenuMovil.value
  if (mostrarMenuMovil.value) {
    mostrarNotificaciones.value = false
    mostrarMenuUsuario.value = false
  }
}

function irAlCatalogo() {
  mostrarMenuMovil.value = false
  router.push('/')
}

function irA(ruta) {
  mostrarMenuUsuario.value = false
  mostrarNotificaciones.value = false
  mostrarMenuMovil.value = false
  router.push(ruta)
}

function abrirConfiguracionAspirante() {
  mostrarMenuUsuario.value = false
  mostrarMenuMovil.value = false
  authStore.abrirConfigAspirante()
}

async function cerrarSesion() {
  mostrarMenuUsuario.value = false
  mostrarNotificaciones.value = false
  mostrarMenuMovil.value = false
  await authStore.logout()
  router.push('/')
}

function emitirAyuda() {
  soporteStore.abrirModalAyuda()
  emit('ayuda')
}

function emitirAyudaMovil() {
  mostrarMenuMovil.value = false
  emitirAyuda()
}

// Helpers de identidad (unificados con CatalogoView para evitar saltos de layout)
const inicialesUsuario = computed(() => {
  const nombre = authStore.user?.nombres_apellidos || authStore.user?.correo || 'UN'
  const partes = nombre.trim().split(/\s+/).filter(Boolean)
  if (partes.length === 0) return 'UN'
  if (partes.length === 1) {
    return partes[0].substring(0, 2).toUpperCase()
  }
  return (partes[0][0] + partes[partes.length - 1][0]).toUpperCase()
})

const nombreCortoUsuario = computed(() => {
  const nombre = authStore.user?.nombres_apellidos || authStore.user?.correo || 'Aspirante'
  const partes = nombre.trim().split(/\s+/).filter(Boolean)
  if (partes.length >= 2) {
    return `${partes[0]} ${partes[1]}`
  }
  return nombre
})

const nombreCompletoUsuario = computed(() => {
  return authStore.user?.nombres_apellidos || authStore.user?.correo || 'Aspirante Univalle'
})

const etiquetaRol = computed(() => {
  if (authStore.isMonitor) return 'Monitor de Apoyo'
  if (authStore.isAdmin) return 'Administrador'
  return 'Aspirante'
})

const tipoAspiranteEtiqueta = computed(() => {
  return authStore.user?.aspirante?.tipo_aspirante?.nombre || ''
})

// Cierre al hacer click afuera o cambiar de ruta
function handleClickAfuera(e) {
  if (menuRef.value && !menuRef.value.contains(e.target)) {
    mostrarMenuUsuario.value = false
  }
  if (notifRef.value && !notifRef.value.contains(e.target)) {
    mostrarNotificaciones.value = false
  }
  if (mobileMenuRef.value && !mobileMenuRef.value.contains(e.target)) {
    const btn = document.getElementById('btn-hamburger-menu')
    if (!btn || !btn.contains(e.target)) {
      mostrarMenuMovil.value = false
    }
  }
}

watch(
  () => route.fullPath,
  () => {
    mostrarMenuMovil.value = false
    mostrarMenuUsuario.value = false
    mostrarNotificaciones.value = false
  }
)

onMounted(() => {
  window.addEventListener('click', handleClickAfuera)
  if (authStore.isAuthenticated) {
    notificacionesStore.cargarNotificaciones()
  }
})

watch(
  () => authStore.isAuthenticated,
  (val) => {
    if (val) notificacionesStore.cargarNotificaciones()
    else notificacionesStore.limpiar()
  }
)

onUnmounted(() => {
  window.removeEventListener('click', handleClickAfuera)
})
</script>

<style scoped>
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
  text-decoration: none;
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
  cursor: pointer;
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

.btn-active-route {
  box-shadow: 0 0 0 2px rgba(194, 14, 26, 0.3);
}

/* SESIÓN ACTIVA */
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

/* Botón de Perfil */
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
  border: none;
  background: transparent;
  color: #334155;
  font-size: 0.82rem;
  font-weight: 500;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s ease;
  text-align: left;
}

.dropdown-action-item:hover {
  background: #f8fafc;
  color: #c20e1a;
}

.dropdown-item-svg {
  width: 16px;
  height: 16px;
  color: #64748b;
}

.dropdown-action-item:hover .dropdown-item-svg {
  color: #c20e1a;
}

.item-logout {
  color: #dc2626;
}

.item-logout:hover {
  background: #fef2f2;
  color: #b91c1c;
}

.item-logout .dropdown-item-svg {
  color: #dc2626;
}

/* BOTÓN HAMBURGUESA Y DRAWER MÓVIL */
.btn-hamburger {
  display: none;
  width: 42px;
  height: 42px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  color: #0f172a;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s ease;
  flex-shrink: 0;
}

.btn-hamburger:hover {
  background: #fef2f2;
  border-color: #fecaca;
  color: #c20e1a;
}

.hamburger-svg {
  width: 22px;
  height: 22px;
}

.mobile-menu-drawer {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  background: #ffffff;
  border-top: 1px solid #e2e8f0;
  border-bottom: 2px solid #c20e1a;
  box-shadow: 0 18px 35px -10px rgba(15, 23, 42, 0.2);
  z-index: 60;
  max-height: calc(100vh - 68px);
  overflow-y: auto;
}

.mobile-drawer-inner {
  padding: 1rem 1.25rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.mobile-user-card {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  padding: 0.85rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.mobile-user-meta {
  display: flex;
  flex-direction: column;
  min-width: 0;
  gap: 2px;
}

.mobile-user-name {
  font-size: 0.92rem;
  font-weight: 700;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.mobile-user-email {
  font-size: 0.76rem;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.mobile-user-badges {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
  margin-top: 4px;
}

.mobile-type-chip {
  font-size: 0.65rem;
  font-weight: 700;
  color: #1e3a8a;
  background: #dbeafe;
  padding: 0.1rem 0.45rem;
  border-radius: 4px;
}

.mobile-drawer-badge-row {
  display: flex;
  align-items: center;
}

.mobile-edu-pill {
  background: #fef2f2;
  border: 1px solid #fee2e2;
  padding: 0.28rem 0.75rem;
  border-radius: 9999px;
  color: #c20e1a;
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.04em;
}

.mobile-nav-group {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.mobile-account-group {
  padding-top: 0.75rem;
  border-top: 1px solid #f1f5f9;
}

.mobile-group-label {
  font-size: 0.68rem;
  font-weight: 800;
  color: #94a3b8;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  padding: 0 0.5rem 0.2rem;
}

.mobile-nav-item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.7rem 0.85rem;
  border-radius: 8px;
  border: none;
  background: transparent;
  color: #334155;
  font-size: 0.92rem;
  font-weight: 600;
  cursor: pointer;
  text-align: left;
  transition: all 0.15s ease;
}

.mobile-nav-item:hover {
  background: #f8fafc;
  color: #c20e1a;
}

.mobile-nav-item.active {
  background: #fef2f2;
  color: #c20e1a;
  font-weight: 700;
}

.mobile-nav-item.active .dropdown-item-svg {
  color: #c20e1a;
}

.mobile-nav-item.item-logout {
  color: #dc2626;
}

.mobile-nav-item.item-logout:hover {
  background: #fef2f2;
}

.mobile-auth-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.65rem;
  padding-top: 0.5rem;
  border-top: 1px solid #f1f5f9;
}

.mobile-full-btn {
  width: 100%;
  text-align: center;
  justify-content: center;
}

.mobile-drawer-enter-active,
.mobile-drawer-leave-active {
  transition: opacity 0.18s ease, transform 0.18s ease;
}

.mobile-drawer-enter-from,
.mobile-drawer-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

/* SUB-HEADER BAR */
.sub-header-bar {
  background: #f8fafc;
  border-top: 1px solid #f1f5f9;
  border-bottom: 1px solid #e2e8f0;
  min-height: 48px;
  padding: 0.45rem 0;
  display: flex;
  align-items: center;
}

.sub-header-bar.sub-header-catalog {
  background: #ffffff;
  border-top: none;
  border-bottom: 1px solid #f1f5f9;
  padding: 0.75rem 0;
}

.sub-header-content {
  max-width: 1440px;
  width: 100%;
  margin: 0 auto;
  padding: 0 2rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.65rem 1.25rem;
}

.sub-header-quote {
  font-size: 0.85rem;
  font-style: italic;
  color: #64748b;
  font-weight: 500;
}

.sub-header-catalog .sub-header-quote {
  font-size: 1.05rem;
  font-style: normal;
  font-weight: 700;
  color: #252328;
}

@media (max-width: 1120px) {
  .header-container {
    padding: 0 1.25rem;
    gap: 1rem;
  }
  .edu-continua-badge {
    display: none;
  }
  .main-nav {
    gap: 1.15rem;
    margin-left: 0.25rem;
  }
}

@media (max-width: 960px) {
  .main-nav,
  .lang-selector,
  .desktop-only-action,
  .user-divider,
  .user-menu-wrapper {
    display: none;
  }
  .btn-hamburger {
    display: inline-flex;
  }
  .header-container {
    height: 70px;
    padding: 0 1rem;
    gap: 0.75rem;
  }
  .sub-header-content {
    padding: 0 1rem;
  }
  .notif-popover {
    right: -46px;
    width: min(320px, calc(100vw - 1.5rem));
  }
}

@media (max-width: 480px) {
  .header-container {
    height: 64px;
    padding: 0 0.85rem;
  }
  .institutional-brand {
    gap: 0.55rem;
    min-width: 0;
  }
  .header-logo {
    height: 38px;
  }
  .univ-name {
    font-size: 0.98rem;
  }
  .campus-name {
    font-size: 0.7rem;
    letter-spacing: 0.05em;
  }
  .mobile-auth-actions {
    grid-template-columns: 1fr;
  }
}
</style>
