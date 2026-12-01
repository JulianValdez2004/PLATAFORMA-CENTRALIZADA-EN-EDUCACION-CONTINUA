<template>
  <div class="login-page-layout">
    <!-- Header Institucional Unificado -->
    <AppPublicHeader />

    <!-- Contenedor Principal del Layout SIA -->
    <main class="login-main-container">
      <div class="login-card-wrapper">
        <!-- ============================================================== -->
        <!-- COLUMNA IZQUIERDA: HERO INSTITUCIONAL (ROJO UNIVALLE #C20E1A)   -->
        <!-- ============================================================== -->
        <section class="hero-brand-column" aria-label="Información Institucional">
          <div class="geometric-shape shape-1" aria-hidden="true"></div>
          <div class="geometric-shape shape-2" aria-hidden="true"></div>

          <div class="hero-inner-content">
            <div class="hero-header-badge">
              <span class="eyebrow-pill">PORTAL UNIFICADO SIA</span>
            </div>

            <h1 class="hero-main-title">
              Plataforma Centralizada de <br />
              <span class="gold-highlight">Educación Continua</span>
            </h1>

            <div class="accent-bar" aria-hidden="true"></div>

            <p class="hero-intro-text">
              Accede a tu cuenta institucional o de participante para gestionar inscripciones,
              consultar el catálogo de programas, liquidaciones y certificaciones de la
              Universidad del Valle Seccional Palmira.
            </p>

            <ul class="hero-benefits-list">
              <li class="benefit-item">
                <span class="benefit-icon-wrapper" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                    <path d="M6 12v5c3 3 9 3 12 0v-5" />
                  </svg>
                </span>
                <div>
                  <strong>Programas con Aval Oficial</strong>
                  <p>Cursos y diplomados certificados con código seguro QR verificable.</p>
                </div>
              </li>

              <li class="benefit-item">
                <span class="benefit-icon-wrapper" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect width="20" height="14" x="2" y="5" rx="2" />
                    <line x1="2" x2="22" y1="10" y2="10" />
                    <path d="M7 15h.01M11 15h2" />
                  </svg>
                </span>
                <div>
                  <strong>Tarifas y Descuentos Institucionales</strong>
                  <p>Beneficios para egresados, estudiantes y comunidad de la región.</p>
                </div>
              </li>

              <li class="benefit-item">
                <span class="benefit-icon-wrapper" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                    <path d="m9 12 2 2 4-4" />
                  </svg>
                </span>
                <div>
                  <strong>Gestión y Validación Digital</strong>
                  <p>Carga segura de comprobantes y verificación de documentos en línea.</p>
                </div>
              </li>
            </ul>
          </div>

          <footer class="hero-footer-bar">
            <blockquote class="institutional-quote">
              <svg class="quote-svg" viewBox="0 0 24 24" fill="currentColor">
                <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z" />
              </svg>
              <span>«Un espacio para seguir aprendiendo.»</span>
            </blockquote>

            <div class="campus-meta">
              <span class="campus-tag">SECCIONAL PALMIRA</span>
              <span class="campus-dot">•</span>
              <span class="campus-tag">UNIVERSIDAD DEL VALLE</span>
            </div>
          </footer>
        </section>

        <!-- ============================================================== -->
        <!-- COLUMNA DERECHA: CONSOLA DE ACCESO                             -->
        <!-- ============================================================== -->
        <section class="login-console-column" aria-label="Consola de autenticación">
          <div class="console-box-wrapper">
            <!-- Cabecera de la Consola -->
            <header class="console-box-header">
              <img
                src="/logo-univalle-seccional-palmira.png"
                alt="Universidad del Valle"
                class="console-logo"
              />
              <h2 class="console-heading">Iniciar Sesión</h2>
              <p class="console-subheading">
                Ingresa tus credenciales para acceder a tu panel de gestión académica
              </p>
            </header>

            <!-- Si el usuario ya está autenticado -->
            <div v-if="authStore.isAuthenticated" class="session-active-card">
              <div class="session-active-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                  <polyline points="22 4 12 14.01 9 11.01" />
                </svg>
              </div>
              <h3>Sesión Activa</h3>
              <p>Has iniciado sesión como <strong>{{ authStore.user?.nombres_apellidos || authStore.user?.nombre_usuario }}</strong>.</p>
              <span class="badge-role">{{ authStore.user?.rol?.nombre || 'Usuario' }}</span>

              <div class="session-actions">
                <button
                  type="button"
                  class="btn-primary-action"
                  @click="(authStore.isAdmin || authStore.isMonitor) ? router.push('/admin') : router.push('/')"
                >
                  {{ (authStore.isAdmin || authStore.isMonitor) ? 'Ir al Panel de Gestión' : 'Ir al Catálogo de Cursos' }}
                </button>
                <button type="button" class="btn-logout-action" @click="authStore.logout()">
                  Cerrar Sesión
                </button>
              </div>
            </div>

            <!-- Formulario de Login -->
            <div v-else class="form-container">
              <!-- Pestañas de Selección de Rol -->
              <div class="role-selector-tabs" role="tablist">
                <button
                  type="button"
                  role="tab"
                  :aria-selected="rolSeleccionado === 'aspirante'"
                  :class="['role-tab', { active: rolSeleccionado === 'aspirante' }]"
                  @click="seleccionarRol('aspirante')"
                >
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="tab-svg">
                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                    <circle cx="12" cy="7" r="4" />
                  </svg>
                  <span>Aspirante</span>
                </button>

                <button
                  type="button"
                  role="tab"
                  :aria-selected="rolSeleccionado === 'monitor'"
                  :class="['role-tab', { active: rolSeleccionado === 'monitor' }]"
                  @click="seleccionarRol('monitor')"
                >
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="tab-svg">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                  </svg>
                  <span>Monitor</span>
                </button>

                <button
                  type="button"
                  role="tab"
                  :aria-selected="rolSeleccionado === 'administrador'"
                  :class="['role-tab', { active: rolSeleccionado === 'administrador' }]"
                  @click="seleccionarRol('administrador')"
                >
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="tab-svg">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                  </svg>
                  <span>Admin</span>
                </button>
              </div>

              <!-- Alerta de Sesión Expirada / Inactividad -->
              <div v-if="mensajeExpiracion" class="alert-box-error" role="alert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon" aria-hidden="true">
                  <circle cx="12" cy="12" r="10" />
                  <polyline points="12 6 12 12 16 14" />
                </svg>
                <span>{{ mensajeExpiracion }}</span>
              </div>

              <!-- Alerta de Error Genérico (solo visible si no hay bloqueo activo) -->
              <div v-else-if="!estaBloqueado && (authStore.error || errorLocal)" class="alert-box-error" role="alert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon" aria-hidden="true">
                  <circle cx="12" cy="12" r="10" />
                  <line x1="12" y1="8" x2="12" y2="12" />
                  <line x1="12" y1="16" x2="12.01" y2="16" />
                </svg>
                <span>{{ authStore.error || errorLocal }}</span>
              </div>

              <!-- Formulario Reactivo -->
              <form @submit.prevent="ejecutarLogin" class="login-native-form" novalidate>
                <!-- Campo Usuario / Correo -->
                <div class="form-field-group">
                  <label for="input-login" class="field-label">
                    Correo Institucional o Usuario
                  </label>
                  <div class="input-container" :class="{ focused: inputFocus === 'login' }">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="field-icon">
                      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                      <circle cx="12" cy="7" r="4" />
                    </svg>
                    <input
                      id="input-login"
                      v-model="formulario.login"
                      type="text"
                      required
                      autocomplete="username"
                      :placeholder="placeholderPorRol"
                      :disabled="authStore.cargando || estaBloqueado"
                      :aria-disabled="authStore.cargando || estaBloqueado"
                      class="native-input"
                      @focus="inputFocus = 'login'"
                      @blur="inputFocus = null"
                    />
                  </div>
                </div>

                <!-- Campo Contraseña -->
                <div class="form-field-group">
                  <div class="label-row">
                    <label for="input-password" class="field-label">Contraseña</label>
                    <a href="#recuperar" class="forgot-link" @click.prevent="olvideContrasena">
                      ¿Olvidaste tu contraseña?
                    </a>
                  </div>
                  <div class="input-container" :class="{ focused: inputFocus === 'password' }">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="field-icon">
                      <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                      <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                    <input
                      id="input-password"
                      v-model="formulario.password"
                      :type="mostrarPassword ? 'text' : 'password'"
                      required
                      autocomplete="current-password"
                      placeholder="••••••••••••"
                      :disabled="authStore.cargando || estaBloqueado"
                      :aria-disabled="authStore.cargando || estaBloqueado"
                      class="native-input"
                      @focus="inputFocus = 'password'"
                      @blur="inputFocus = null"
                    />
                    <button
                      type="button"
                      class="toggle-pass-btn"
                      :disabled="authStore.cargando || estaBloqueado"
                      @click="mostrarPassword = !mostrarPassword"
                      :aria-label="mostrarPassword ? 'Ocultar contraseña' : 'Ver contraseña'"
                    >
                      <svg v-if="!mostrarPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="pass-eye">
                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                        <circle cx="12" cy="12" r="3" />
                      </svg>
                      <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="pass-eye">
                        <path d="m2 2 20 20M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                        <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                        <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                      </svg>
                    </button>
                  </div>
                </div>

                <!-- Recordar sesión -->
                <div class="form-checkbox-row">
                  <label class="checkbox-label">
                    <input
                      type="checkbox"
                      v-model="formulario.recordarme"
                      :disabled="authStore.cargando || estaBloqueado"
                      class="native-checkbox"
                    />
                    <span>Recordar sesión en este equipo</span>
                  </label>
                </div>

                <!-- Alerta de Bloqueo Temporal (encima del botón iniciar sesión) -->
                <div v-if="estaBloqueado" class="alert-box-error alert-box-bloqueo" role="alert">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" y1="8" x2="12" y2="12" />
                    <line x1="12" y1="16" x2="12.01" y2="16" />
                  </svg>
                  <span>
                    Por seguridad, el acceso se bloqueó temporalmente. Podrás intentarlo de nuevo en
                    <span class="tabular-nums font-semibold" aria-live="off">{{ tiempoFormateado }}</span>.
                  </span>
                </div>

                <!-- Botón Submit -->
                <button
                  type="submit"
                  class="btn-submit-login"
                  :disabled="authStore.cargando || estaBloqueado"
                  :aria-disabled="authStore.cargando || estaBloqueado"
                  id="btn-login-submit"
                >
                  <div v-if="authStore.cargando" class="btn-spinner"></div>
                  <span v-else>INICIAR SESIÓN</span>
                </button>
              </form>

              <!-- Credenciales de prueba rápida (Solo en desarrollo) -->
              <div v-if="esDesarrollo" class="seed-credentials-helper">
                <span class="helper-title">Cuentas de prueba rápida:</span>
                <div class="helper-tags">
                  <button
                    type="button"
                    class="seed-tag"
                    :disabled="authStore.cargando || estaBloqueado"
                    @click="cargarCredencial('aspirante.demo', 'Aspirante2026*', 'aspirante')"
                  >
                    Aspirante Demo
                  </button>
                  <button
                    type="button"
                    class="seed-tag"
                    :disabled="authStore.cargando || estaBloqueado"
                    @click="cargarCredencial('admin.palmira', 'AdminUnivalle2026*', 'administrador')"
                  >
                    Administrador
                  </button>
                  <button
                    type="button"
                    class="seed-tag"
                    :disabled="authStore.cargando || estaBloqueado"
                    @click="cargarCredencial('monitor.palmira', 'MonitorUnivalle2026*', 'monitor')"
                  >
                    Monitor
                  </button>
                </div>
              </div>

              <!-- Registro Aspirante -->
              <div class="register-prompt">
                <span>¿No tienes una cuenta de aspirante?</span>
                <button type="button" class="register-link" @click="registrarNuevoAspirante">
                  Crear cuenta de participante
                </button>
              </div>
            </div>
          </div>
        </section>
      </div>
    </main>

    <!-- Footer Institucional Unificado Oficial -->
    <AppPublicFooter />

    <!-- Modal Recuperar Contraseña (Flujo sin SMTP vía Canales Oficiales) -->
    <div v-if="modalRecuperarVisible" class="recovery-modal-backdrop" @dblclick.self="modalRecuperarVisible = false">
      <div class="recovery-modal-card" role="dialog" aria-modal="true" aria-labelledby="recovery-modal-title">
        <header class="recovery-modal-header">
          <div class="recovery-title-wrap">
            <span class="recovery-badge">UNIVERSIDAD DEL VALLE • SECCIONAL PALMIRA</span>
            <h3 id="recovery-modal-title" class="recovery-modal-title">Recuperación de Contraseña</h3>
          </div>
          <button type="button" class="recovery-close-btn" @click="modalRecuperarVisible = false" aria-label="Cerrar">
            &times;
          </button>
        </header>

        <div class="recovery-modal-body">
          <p class="recovery-intro">
            Para restablecer tu contraseña de acceso, comunícate a través de nuestros canales oficiales de Educación Continua siguiendo estos pasos:
          </p>

          <ol class="recovery-steps">
            <li>
              <strong>Asunto obligatorio:</strong>
              <span class="recovery-subject-chip">RECUPERAR MI CONTRASEÑA EDUCACION CONTINUA</span>
            </li>
            <li>
              <strong>Documento de identidad:</strong> Adjunta una copia o foto legible de tu documento de identidad, el cual debe coincidir exactamente con el documento asociado a tu cuenta.
            </li>
            <li>
              <strong>Nueva contraseña:</strong> Indica en el mensaje la nueva contraseña que deseas asignar a tu cuenta (mínimo 8 caracteres). La Coordinación actualizará directamente tu cuenta existente sin crear registros adicionales.
            </li>
            <li>
              <strong>Confirmación:</strong> Una vez validada tu identidad, el equipo de Coordinación realizará el cambio y te notificará por el mismo canal cuando tu contraseña haya sido actualizada.
            </li>
          </ol>

          <div class="recovery-channels-section">
            <span class="recovery-channels-title">Canales oficiales de ayuda y soporte:</span>
            <CanalesSoporteGrid />
          </div>
        </div>

        <footer class="recovery-modal-footer">
          <span class="recovery-footer-note">SIA Educación Continua • Universidad del Valle</span>
          <button type="button" class="recovery-btn-close" @click="modalRecuperarVisible = false">
            Entendido
          </button>
        </footer>
      </div>
    </div>

    <!-- Modal Cuenta Bloqueada por Intentos Fallidos (Paso a paso guiado oficial) -->
    <div v-if="modalBloqueadoVisible" class="recovery-modal-backdrop" @dblclick.self="modalBloqueadoVisible = false">
      <div class="recovery-modal-card" role="dialog" aria-modal="true" aria-labelledby="locked-modal-title">
        <header class="recovery-modal-header header-locked">
          <div class="recovery-title-wrap">
            <span class="recovery-badge badge-locked">UNIVERSIDAD DEL VALLE • SECCIONAL PALMIRA</span>
            <h3 id="locked-modal-title" class="recovery-modal-title">Cuenta Bloqueada por Seguridad</h3>
          </div>
          <button type="button" class="recovery-close-btn" @click="modalBloqueadoVisible = false" aria-label="Cerrar">
            &times;
          </button>
        </header>

        <div class="recovery-modal-body">
          <div class="locked-alert-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="locked-shield-icon" aria-hidden="true">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
              <rect width="8" height="6" x="8" y="11" rx="1" />
              <path d="M10 11V9a2 2 0 1 1 4 0v2" />
            </svg>
            <p class="locked-intro-text">
              Tu cuenta ha superado el límite máximo de 15 intentos fallidos de inicio de sesión. Por políticas institucionales de la Universidad del Valle, tu acceso ha sido suspendido para proteger tu información. Sigue estos pasos para solicitar el <strong>desbloqueo y reactivación de tu cuenta</strong>:
            </p>
          </div>

          <ol class="recovery-steps">
            <li>
              <strong>Asunto obligatorio del correo:</strong>
              <span class="recovery-subject-chip">DESBLOQUEO Y REACTIVACIÓN DE CUENTA - SIA PALMIRA</span>
            </li>
            <li>
              <strong>Documento de identidad:</strong> Adjunta una copia o foto legible de tu documento de identidad (Cédula de Ciudadanía, T.I. o documento oficial asociado a tu cuenta).
            </li>
            <li>
              <strong>Actualización de correo y contraseña:</strong> Indica en el mensaje si necesitas actualizar tu correo y la nueva contraseña segura para tu cuenta (mínimo 8 caracteres). Coordinación modificará esos datos directamente sobre tu usuario actual en la plataforma, conservando tu historial.
            </li>
            <li>
              <strong>Verificación y confirmación:</strong> La Coordinación de Educación Continua validará tu titularidad, reactivará tu cuenta y te confirmará por el canal oficial cuando puedas ingresar nuevamente.
            </li>
          </ol>

          <div class="recovery-channels-section">
            <span class="recovery-channels-title">Canales oficiales de atención y soporte:</span>
            <CanalesSoporteGrid />
          </div>
        </div>

        <footer class="recovery-modal-footer">
          <span class="recovery-footer-note">SIA Educación Continua • Universidad del Valle</span>
          <button type="button" class="recovery-btn-close btn-locked-action" @click="modalBloqueadoVisible = false">
            Entendido, Contactaré a Coordinación
          </button>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted, nextTick } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useSoporteStore } from '../stores/soporte'
import AppPublicHeader from '../components/layout/AppPublicHeader.vue'
import AppPublicFooter from '../components/layout/AppPublicFooter.vue'
import CanalesSoporteGrid from '../components/common/CanalesSoporteGrid.vue'

const esDesarrollo = import.meta.env.DEV
const STORAGE_KEY_BLOQUEO = 'sia_login_bloqueado_hasta'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const soporteStore = useSoporteStore()
const modalRecuperarVisible = ref(false)
const modalBloqueadoVisible = ref(false)

function abrirModalBloqueado() {
  if (!soporteStore.infoSoporte.actualizado_en) {
    soporteStore.cargarConfiguracionSoporte()
  }
  modalBloqueadoVisible.value = true
}

// Estado del bloqueo temporal
const bloqueadoHasta = ref(null)
const milisegundosRestantes = ref(0)
let temporizadorInterval = null

const estaBloqueado = computed(() => milisegundosRestantes.value > 0)

const tiempoFormateado = computed(() => {
  const totalSegundos = Math.ceil(milisegundosRestantes.value / 1000)
  const m = Math.floor(totalSegundos / 60)
  const s = totalSegundos % 60
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
})

function tickTemporizador() {
  if (!bloqueadoHasta.value) {
    milisegundosRestantes.value = 0
    return
  }
  const restante = Math.max(0, bloqueadoHasta.value - Date.now())
  milisegundosRestantes.value = restante

  if (restante <= 0) {
    limpiarBloqueo()
  }
}

function iniciarContador() {
  if (temporizadorInterval) clearInterval(temporizadorInterval)
  tickTemporizador()
  if (milisegundosRestantes.value > 0) {
    temporizadorInterval = setInterval(tickTemporizador, 1000)
  }
}

function registrarBloqueo(segundos) {
  const duracionMs = Math.max(1, Number(segundos) || 300) * 1000
  const expiracion = Date.now() + duracionMs
  bloqueadoHasta.value = expiracion
  try {
    sessionStorage.setItem(STORAGE_KEY_BLOQUEO, String(expiracion))
  } catch {
    // sessionStorage no disponible
  }
  errorLocal.value = null
  if (authStore.error) authStore.error = null
  iniciarContador()
}

function limpiarBloqueo() {
  if (temporizadorInterval) {
    clearInterval(temporizadorInterval)
    temporizadorInterval = null
  }
  bloqueadoHasta.value = null
  milisegundosRestantes.value = 0
  try {
    sessionStorage.removeItem(STORAGE_KEY_BLOQUEO)
  } catch {
    // sessionStorage no disponible
  }
  errorLocal.value = null
  if (authStore.error) authStore.error = null
  formulario.password = ''
  nextTick(() => {
    document.getElementById('input-login')?.focus()
  })
}

onMounted(() => {
  try {
    const guardado = sessionStorage.getItem(STORAGE_KEY_BLOQUEO)
    if (guardado) {
      const timestamp = Number(guardado)
      if (timestamp > Date.now()) {
        bloqueadoHasta.value = timestamp
        iniciarContador()
      } else {
        sessionStorage.removeItem(STORAGE_KEY_BLOQUEO)
      }
    }
  } catch {
    // sessionStorage no disponible
  }

  if (!soporteStore.infoSoporte.actualizado_en) {
    soporteStore.cargarConfiguracionSoporte()
  }

  authStore.sincronizarDesdeStorage()
  if (authStore.isAuthenticated) {
    const redirectTarget = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/')
      ? route.query.redirect
      : null
    if (redirectTarget && !authStore.isAdmin && !authStore.isMonitor) {
      router.replace(redirectTarget)
    } else if (authStore.isAdmin || authStore.isMonitor) {
      router.replace('/admin')
    } else {
      router.replace('/')
    }
  }
})

onUnmounted(() => {
  if (temporizadorInterval) {
    clearInterval(temporizadorInterval)
    temporizadorInterval = null
  }
})

const mensajeExpiracion = computed(() => {
  if (route.query.expired === 'inactivity') {
    return 'Tu sesión se cerró automáticamente por inactividad para proteger tu cuenta.'
  }
  if (route.query.expired === '1') {
    return 'Tu sesión ha expirado. Por favor, inicia sesión nuevamente.'
  }
  return null
})

const rolSeleccionado = ref('aspirante')
const mostrarPassword = ref(false)
const inputFocus = ref(null)
const errorLocal = ref(null)

const formulario = reactive({
  login: '',
  password: '',
  recordarme: false,
})

const placeholderPorRol = computed(() => {
  switch (rolSeleccionado.value) {
    case 'aspirante':
      return 'aspirante.demo o tu correo personal'
    case 'monitor':
      return 'monitor.palmira o monitor@correounivalle.edu.co'
    case 'administrador':
      return 'admin.palmira o admin@correounivalle.edu.co'
    default:
      return 'Usuario o correo electrónico'
  }
})

function seleccionarRol(rol) {
  rolSeleccionado.value = rol
  errorLocal.value = null
  authStore.error = null
}

function cargarCredencial(usuario, pass, rol) {
  seleccionarRol(rol)
  formulario.login = usuario
  formulario.password = pass
}

async function ejecutarLogin() {
  if (estaBloqueado.value) return

  errorLocal.value = null

  if (!formulario.login.trim()) {
    errorLocal.value = 'Por favor ingresa tu usuario o correo electrónico.'
    return
  }
  if (!formulario.password) {
    errorLocal.value = 'Por favor ingresa tu contraseña.'
    return
  }

  const resultado = await authStore.login(formulario.login, formulario.password, rolSeleccionado.value)

  if (resultado?.success) {
    limpiarBloqueo()

    const redirectTarget = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/')
      ? route.query.redirect
      : null

    if (redirectTarget && !authStore.isAdmin && !authStore.isMonitor) {
      router.replace(redirectTarget)
      return
    }

    if (authStore.isAdmin || authStore.isMonitor || rolSeleccionado.value === 'administrador' || rolSeleccionado.value === 'monitor') {
      const perms = authStore.user?.monitor?.permisos || ['resumen']
      const primera = authStore.isMonitor ? (perms[0] || 'resumen') : 'resumen'
      router.replace(`/admin/${primera}`)
    } else {
      router.replace('/')
    }
  } else {
    const resData = resultado?.data
    if (resData?.bloqueado_definitivo || resData?.requiere_modal_desbloqueo) {
      limpiarBloqueo()
      abrirModalBloqueado()
    } else if (resultado?.status === 429) {
      const retryAfter = resData?.retry_after ?? 300
      registrarBloqueo(retryAfter)
    }
  }
}

function olvideContrasena() {
  if (!soporteStore.infoSoporte.actualizado_en) {
    soporteStore.cargarConfiguracionSoporte()
  }
  modalRecuperarVisible.value = true
}

function registrarNuevoAspirante() {
  router.push('/registro')
}
</script>

<style scoped>
/* ==========================================================================
   PALETA OFICIAL UNIVALLE
   Rojo Principal:   #C20E1A
   Rojo Marca:       #E20613
   Rojo Funcional:   #9B1D1C
   Dorado Acento:    #DC911B
   Azul Marino:      #0B1C30
   ========================================================================== */

.login-page-layout {
  min-height: 100vh;
  width: 100%;
  display: flex;
  flex-direction: column;
  background-color: #f8f9ff;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  color: #111827;
}

/* ==========================================================================
   CONTENEDOR PRINCIPAL DEL LAYOUT SIA (UNIFICADO CON REGISTRO E INSCRIPCIONES)
   ========================================================================== */
.login-main-container {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  max-width: 1180px;
  margin: 0 auto;
  padding: 2.5rem 1.5rem 3.5rem;
}

.login-card-wrapper {
  display: flex;
  width: 100%;
  background: #ffffff;
  border-radius: 20px;
  box-shadow: 0 10px 30px -5px rgba(15, 23, 42, 0.08), 0 4px 6px -2px rgba(15, 23, 42, 0.03);
  border: 1px solid #e2e8f0;
  overflow: hidden;
  min-height: 580px;
}

/* HERO BRAND COLUMN */
.hero-brand-column {
  flex: 1.1;
  position: relative;
  background: linear-gradient(145deg, #c20e1a 0%, #9b1d1c 100%);
  color: #ffffff;
  padding: 3rem 2.5rem 2rem 2.5rem;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  overflow: hidden;
}

.geometric-shape {
  position: absolute;
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 16px;
  pointer-events: none;
}

.shape-1 {
  width: 450px;
  height: 450px;
  right: -100px;
  bottom: -100px;
  transform: rotate(15deg);
}

.shape-2 {
  width: 700px;
  height: 700px;
  right: -200px;
  bottom: -200px;
  transform: rotate(45deg);
}

.hero-inner-content {
  position: relative;
  z-index: 2;
  max-width: 580px;
}

.eyebrow-pill {
  font-size: 0.75rem;
  font-weight: 800;
  letter-spacing: 0.1em;
  background: rgba(255, 255, 255, 0.15);
  padding: 0.35rem 0.8rem;
  border-radius: 9999px;
  display: inline-block;
  margin-bottom: 1.25rem;
}

.hero-main-title {
  font-size: 2.25rem;
  font-weight: 800;
  line-height: 1.2;
  letter-spacing: -0.02em;
  margin-bottom: 1rem;
}

.gold-highlight {
  color: #ffffff;
}

.accent-bar {
  width: 70px;
  height: 4px;
  background: #ffffff;
  border-radius: 2px;
  margin-bottom: 1.5rem;
}

.hero-intro-text {
  font-size: 1rem;
  line-height: 1.6;
  opacity: 0.92;
  margin-bottom: 2rem;
}

.hero-benefits-list {
  list-style: none;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.benefit-item {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
}

.benefit-icon-wrapper {
  flex-shrink: 0;
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.15);
  display: flex;
  align-items: center;
  justify-content: center;
}

.benefit-icon-wrapper svg {
  width: 18px;
  height: 18px;
  stroke: #ffffff;
}

.benefit-item strong {
  display: block;
  font-size: 0.95rem;
  margin-bottom: 0.2rem;
}

.benefit-item p {
  font-size: 0.85rem;
  opacity: 0.85;
  line-height: 1.4;
  margin: 0;
}

.hero-footer-bar {
  position: relative;
  z-index: 2;
  margin-top: 2rem;
  padding-top: 1.5rem;
  border-top: 1px solid rgba(255, 255, 255, 0.15);
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.institutional-quote {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-style: italic;
  font-size: 0.92rem;
  opacity: 0.9;
  margin: 0;
}

.quote-svg {
  width: 16px;
  height: 16px;
  fill: #ffffff;
}

.campus-meta {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  opacity: 0.8;
}

.campus-dot {
  color: #ffffff;
}

/* ==========================================================================
   LOGIN CONSOLE COLUMN
   ========================================================================== */
.login-console-column {
  flex: 1;
  background: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 3rem 2rem;
}

.console-box-wrapper {
  width: 100%;
  max-width: 460px;
}

.console-box-header {
  text-align: center;
  margin-bottom: 2rem;
}

.console-logo {
  height: 52px;
  margin-bottom: 1rem;
  object-fit: contain;
}

.console-heading {
  font-size: 1.75rem;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.02em;
  margin-bottom: 0.35rem;
}

.console-subheading {
  font-size: 0.9rem;
  color: #64748b;
  line-height: 1.4;
}

/* SESSION ACTIVE CARD */
.session-active-card {
  text-align: center;
  padding: 2.5rem 1.5rem;
  background: #f8f9ff;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
}

.session-active-icon {
  width: 54px;
  height: 54px;
  background: #dcfce7;
  color: #16a34a;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1rem;
}

.session-active-icon svg {
  width: 28px;
  height: 28px;
}

.session-active-card h3 {
  font-size: 1.3rem;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 0.5rem;
}

.session-active-card p {
  color: #64748b;
  font-size: 0.92rem;
  margin-bottom: 1rem;
}

.badge-role {
  display: inline-block;
  background: #c20e1a;
  color: white;
  padding: 0.25rem 0.75rem;
  border-radius: 9999px;
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  margin-bottom: 1.5rem;
}

.session-actions {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.btn-primary-action {
  background: #c20e1a;
  color: white;
  padding: 0.75rem;
  border-radius: 6px;
  font-weight: 700;
  font-size: 0.9rem;
  transition: background 0.2s;
}

.btn-primary-action:hover {
  background: #9b1d1c;
}

.btn-logout-action {
  background: transparent;
  color: #64748b;
  border: 1px solid #cbd5e1;
  padding: 0.75rem;
  border-radius: 6px;
  font-weight: 600;
  font-size: 0.88rem;
}

/* ROLE SELECTOR TABS */
.role-selector-tabs {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.5rem;
  background: #f1f5f9;
  padding: 0.35rem;
  border-radius: 8px;
  margin-bottom: 1.75rem;
}

.role-tab {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  padding: 0.6rem 0.5rem;
  font-size: 0.82rem;
  font-weight: 700;
  color: #64748b;
  border-radius: 6px;
  transition: all 0.2s;
}

.tab-svg {
  width: 16px;
  height: 16px;
}

.role-tab.active {
  background: #ffffff;
  color: #c20e1a;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

/* ALERTA DE ERROR */
.alert-box-error {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  background: #fef2f2;
  border: 1px solid #fee2e2;
  color: #9b1d1c;
  padding: 0.75rem 1rem;
  border-radius: 6px;
  font-size: 0.85rem;
  font-weight: 600;
  margin-bottom: 1.5rem;
}

.alert-box-error.alert-box-bloqueo {
  margin-bottom: 0;
}

.alert-icon {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
}

/* FORMULARIO */
.login-native-form {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.form-field-group {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.label-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.field-label {
  font-size: 0.82rem;
  font-weight: 700;
  color: #334155;
}

.forgot-link {
  font-size: 0.78rem;
  color: #c20e1a;
  font-weight: 600;
}

.input-container {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  background: #ffffff;
  border: 1.5px solid #cbd5e1;
  border-radius: 6px;
  padding: 0 0.85rem;
  height: 46px;
  transition: all 0.2s;
}

.input-container.focused {
  border-color: #c20e1a;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.12);
}

.field-icon {
  width: 18px;
  height: 18px;
  stroke: #94a3b8;
  flex-shrink: 0;
}

.native-input {
  flex: 1;
  border: none;
  outline: none;
  font-size: 0.9rem;
  color: #0f172a;
  background: transparent;
}

.toggle-pass-btn {
  color: #94a3b8;
  display: flex;
  align-items: center;
  justify-content: center;
}

.pass-eye {
  width: 18px;
  height: 18px;
}

.form-checkbox-row {
  display: flex;
  align-items: center;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.82rem;
  color: #64748b;
  cursor: pointer;
}

.native-checkbox {
  accent-color: #c20e1a;
}

.btn-submit-login {
  height: 48px;
  background: #c20e1a;
  color: #ffffff;
  border-radius: 6px;
  font-size: 0.88rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-top: 0.5rem;
  box-shadow: 0 4px 6px -1px rgba(194, 14, 26, 0.25);
  transition: all 0.2s;
}

.btn-submit-login:hover:not(:disabled) {
  background: #9b1d1c;
  transform: translateY(-1px);
}

.btn-submit-login:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.btn-spinner {
  width: 20px;
  height: 20px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-top-color: #ffffff;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* HELPER DE CREDENCIALES SEEDED */
.seed-credentials-helper {
  margin-top: 1.75rem;
  padding: 1rem;
  background: #f8f9ff;
  border: 1px dashed #cbd5e1;
  border-radius: 6px;
}

.helper-title {
  display: block;
  font-size: 0.75rem;
  font-weight: 700;
  color: #64748b;
  margin-bottom: 0.5rem;
}

.helper-tags {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.seed-tag {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  padding: 0.3rem 0.6rem;
  border-radius: 4px;
  font-size: 0.75rem;
  font-weight: 600;
  color: #334155;
  transition: all 0.15s;
}

.seed-tag:hover {
  border-color: #c20e1a;
  color: #c20e1a;
  background: #fef2f2;
}

/* PROMPT DE REGISTRO */
.register-prompt {
  margin-top: 1.5rem;
  text-align: center;
  font-size: 0.85rem;
  color: #64748b;
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.register-link {
  font-weight: 700;
  color: #c20e1a;
  text-decoration: underline;
}

/* ==========================================================================
   RESPONSIVIDAD PANTALLAS
   ========================================================================== */
@media (max-width: 960px) {
  .login-main-container {
    padding: 1.5rem 1rem 2.5rem;
  }
  .login-card-wrapper {
    flex-direction: column;
    border-radius: 16px;
  }
  .hero-brand-column {
    padding: 2.25rem 1.5rem;
  }
  .shape-1, .shape-2 {
    display: none;
  }
  .hero-inner-content {
    max-width: 100%;
  }
  .login-console-column {
    padding: 2.25rem 1.5rem;
  }
}

@media (max-width: 640px) {
  .login-main-container {
    padding: 1rem 0.75rem 2rem;
  }
  .hero-brand-column {
    padding: 1.75rem 1.25rem;
  }
  .hero-main-title {
    font-size: 1.65rem;
  }
  .hero-intro-text {
    font-size: 0.92rem;
    margin-bottom: 1.5rem;
  }
  .hero-benefits-list {
    gap: 1.1rem;
  }
  .login-console-column {
    padding: 1.75rem 1.15rem;
  }
  .console-heading {
    font-size: 1.45rem;
  }
  .role-selector-tabs {
    gap: 4px;
    padding: 4px;
  }
  .role-tab {
    padding: 0.55rem 0.35rem;
    font-size: 0.8rem;
    gap: 0.3rem;
  }
  .tab-svg {
    width: 15px;
    height: 15px;
  }
  .label-row {
    flex-wrap: wrap;
    gap: 0.35rem;
  }
  .recovery-modal-header,
  .recovery-modal-body,
  .recovery-modal-footer {
    padding: 16px;
  }
  .recovery-modal-footer {
    flex-direction: column-reverse;
    align-items: stretch;
    gap: 10px;
    text-align: center;
  }
  .recovery-btn-close {
    width: 100%;
  }
  .recovery-subject-chip {
    display: block;
    word-break: break-word;
    font-size: 11px;
  }
}

/* Modal Recuperar Contraseña y Cuenta Bloqueada */
.recovery-modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(11, 28, 48, 0.7);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1200;
  padding: 16px;
}

.recovery-modal-card {
  background: #ffffff;
  border-radius: 12px;
  width: 100%;
  max-width: 680px;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 10px 10px -5px rgba(0, 0, 0, 0.1);
  overflow: hidden;
  border: 1px solid #e2e8f0;
}

.recovery-modal-header {
  padding: 20px 24px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

.recovery-title-wrap {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.recovery-badge {
  display: inline-block;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #c20e1a;
  text-transform: uppercase;
}

.recovery-modal-title {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 700;
  color: #0f172a;
}

.recovery-close-btn {
  background: transparent;
  border: none;
  font-size: 22px;
  color: #64748b;
  cursor: pointer;
  width: 32px;
  height: 32px;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: all 0.15s ease;
}

.recovery-close-btn:hover {
  background: #e2e8f0;
  color: #0f172a;
}

.recovery-modal-body {
  padding: 24px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 18px;
  font-size: 0.92rem;
  color: #475569;
  line-height: 1.55;
}

.recovery-intro {
  margin: 0;
}

.recovery-steps {
  margin: 0;
  padding-left: 20px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  color: #334155;
  font-size: 0.875rem;
}

.recovery-steps li strong {
  color: #0f172a;
}

.recovery-subject-chip {
  display: inline-block;
  margin-top: 4px;
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  color: #0b1c30;
  font-family: monospace;
  font-size: 12px;
  font-weight: 700;
  padding: 4px 8px;
  border-radius: 6px;
}

.recovery-channels-section {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding-top: 6px;
  border-top: 1px solid #e2e8f0;
}

.recovery-channels-title {
  font-size: 0.78rem;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.recovery-modal-footer {
  padding: 16px 24px;
  background: #f8fafc;
  border-top: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.recovery-footer-note {
  font-size: 0.75rem;
  color: #94a3b8;
  font-weight: 500;
}

.recovery-btn-close {
  padding: 8px 22px;
  background: #c20e1a;
  color: #ffffff;
  border: 1px solid #c20e1a;
  border-radius: 6px;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.recovery-btn-close:hover {
  background: #990b14;
  border-color: #990b14;
}

/* Modal Cuenta Bloqueada por Seguridad */
.header-locked {
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
}

.badge-locked {
  color: #c20e1a;
}

.locked-alert-box {
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 8px;
  padding: 12px 14px;
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.locked-shield-icon {
  width: 24px;
  height: 24px;
  color: #c20e1a;
  flex-shrink: 0;
  margin-top: 2px;
}

.locked-intro-text {
  font-size: 0.875rem;
  color: #7f1d1d;
  line-height: 1.5;
  margin: 0;
}

.btn-locked-action {
  background: #c20e1a;
  color: #ffffff;
  transition: background 0.2s;
}

.btn-locked-action:hover {
  background: #990b14;
}

.tabular-nums {
  font-variant-numeric: tabular-nums;
}

.native-input:disabled,
.native-checkbox:disabled,
.toggle-pass-btn:disabled,
.btn-submit-login:disabled,
.seed-tag:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(4px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>
