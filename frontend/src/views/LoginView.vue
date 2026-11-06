<template>
  <div class="full-screen-login-page">
    <!-- Barra Superior de Navegación Institucional -->
    <header class="top-nav-bar">
      <div class="nav-brand" @click="router.push('/')">
        <img
          src="/logo-univalle-seccional-palmira.png"
          alt="Universidad del Valle - Seccional Palmira"
          class="nav-logo"
        />
        <div class="nav-brand-texts">
          <span class="univ-title">Universidad del Valle</span>
          <span class="campus-sub">SECCIONAL PALMIRA • EDUCACIÓN CONTINUA</span>
        </div>
      </div>

      <div class="nav-return">
        <router-link to="/" class="btn-return-catalog">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="back-icon">
            <line x1="19" y1="12" x2="5" y2="12" />
            <polyline points="12 19 5 12 12 5" />
          </svg>
          <span>Volver a la Oferta Académica</span>
        </router-link>
      </div>
    </header>

    <!-- Contenedor Principal Full-Screen Split (50% Hero / 50% Consola) -->
    <main class="split-viewport-main">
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
                <strong>Gestión Centralizada y Conexión Drive</strong>
                <p>Carga segura de comprobantes y validación en tiempo real.</p>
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
      <!-- COLUMNA DERECHA: CONSOLA DE ACCESO FULL-HEIGHT                 -->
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
              <button type="button" class="btn-primary-action" @click="router.push('/')">
                Ir al Catálogo de Cursos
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

            <!-- Alerta de Error -->
            <div v-if="authStore.error || errorLocal" class="alert-box-error" role="alert">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon">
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
                    class="native-input"
                    @focus="inputFocus = 'password'"
                    @blur="inputFocus = null"
                  />
                  <button
                    type="button"
                    class="toggle-pass-btn"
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
                  <input type="checkbox" v-model="formulario.recordarme" class="native-checkbox" />
                  <span>Recordar sesión en este equipo</span>
                </label>
              </div>

              <!-- Botón Submit -->
              <button
                type="submit"
                class="btn-submit-login"
                :disabled="authStore.cargando"
                id="btn-login-submit"
              >
                <div v-if="authStore.cargando" class="btn-spinner"></div>
                <span v-else>INICIAR SESIÓN</span>
              </button>
            </form>

            <!-- Credenciales de prueba rápida -->
            <div class="seed-credentials-helper">
              <span class="helper-title">Cuentas de prueba rápida:</span>
              <div class="helper-tags">
                <button
                  type="button"
                  class="seed-tag"
                  @click="cargarCredencial('aspirante.demo', 'Aspirante2026*', 'aspirante')"
                >
                  Aspirante Demo
                </button>
                <button
                  type="button"
                  class="seed-tag"
                  @click="cargarCredencial('admin.palmira', 'AdminUnivalle2026*', 'administrador')"
                >
                  Administrador
                </button>
                <button
                  type="button"
                  class="seed-tag"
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
    </main>

    <!-- Footer Compacto -->
    <footer class="compact-screen-footer">
      <span>Universidad del Valle • Seccional Palmira</span>
      <span>Educación Continua • PBX: +57 (602) 271 8000</span>
      <span>Vigilada Mineducación</span>
    </footer>
  </div>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const authStore = useAuthStore()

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
  errorLocal.value = null

  if (!formulario.login.trim()) {
    errorLocal.value = 'Por favor ingresa tu usuario o correo electrónico.'
    return
  }
  if (!formulario.password) {
    errorLocal.value = 'Por favor ingresa tu contraseña.'
    return
  }

  const exito = await authStore.login(formulario.login, formulario.password, rolSeleccionado.value)

  if (exito) {
    // Si el aspirante inició sesión, podemos redirigirlo al catálogo o a su panel
    alert(`¡Bienvenido al SIA Educación Continua, ${authStore.user?.nombres_apellidos || 'Usuario'}!`)
    router.push('/')
  }
}

function olvideContrasena() {
  alert('Para restablecer tu contraseña institucional, comunícate con la coordinación de Educación Continua de la Seccional Palmira: educacioncontinua.palmira@correounivalle.edu.co')
}

function registrarNuevoAspirante() {
  alert('El módulo de registro de nuevo participante te permite crear tu perfil con documento de identidad y acceder de inmediato a la oferta.')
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

.full-screen-login-page {
  min-height: 100vh;
  width: 100%;
  display: flex;
  flex-direction: column;
  background-color: #f8f9ff;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  color: #111827;
}

/* ==========================================================================
   BARRA SUPERIOR DE NAVEGACIÓN
   ========================================================================== */
.top-nav-bar {
  height: 64px;
  background: #ffffff;
  border-bottom: 1px solid #e2e8f0;
  padding: 0 2rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
  position: relative;
  z-index: 20;
}

.nav-brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  cursor: pointer;
}

.nav-logo {
  height: 40px;
  width: auto;
  object-fit: contain;
}

.nav-brand-texts {
  display: flex;
  flex-direction: column;
}

.univ-title {
  font-size: 1.1rem;
  font-weight: 800;
  color: #0f172a;
  line-height: 1.2;
}

.campus-sub {
  font-size: 0.75rem;
  font-weight: 700;
  color: #c20e1a;
  letter-spacing: 0.06em;
}

.btn-return-catalog {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.88rem;
  font-weight: 700;
  color: #c20e1a;
  padding: 0.5rem 1rem;
  border-radius: 6px;
  background: #fef2f2;
  border: 1px solid #fee2e2;
  transition: all 0.2s ease;
}

.btn-return-catalog:hover {
  background: #fee2e2;
  transform: translateX(-2px);
}

.back-icon {
  width: 16px;
  height: 16px;
}

/* ==========================================================================
   SPLIT VIEWPORT MAIN (50% HERO / 50% CONSOLE)
   ========================================================================== */
.split-viewport-main {
  flex: 1;
  display: flex;
  width: 100%;
  min-height: calc(100vh - 64px - 40px);
}

/* HERO BRAND COLUMN */
.hero-brand-column {
  flex: 1;
  position: relative;
  background: #c20e1a;
  color: #ffffff;
  padding: 3.5rem 3rem 2.5rem 3.5rem;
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
  color: #dc911b;
}

.accent-bar {
  width: 70px;
  height: 4px;
  background: #dc911b;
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
  fill: #dc911b;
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
  color: #dc911b;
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
   FOOTER COMPACTO
   ========================================================================== */
.compact-screen-footer {
  height: 40px;
  background: #ffffff;
  border-top: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 2rem;
  font-size: 0.75rem;
  color: #94a3b8;
  padding: 0 1rem;
}

/* ==========================================================================
   RESPONSIVIDAD PANTALLAS
   ========================================================================== */
@media (max-width: 1024px) {
  .split-viewport-main {
    flex-direction: column;
  }
  .hero-brand-column {
    padding: 2.5rem 1.5rem;
  }
  .shape-1, .shape-2 {
    display: none;
  }
  .hero-inner-content {
    max-width: 100%;
  }
  .login-console-column {
    padding: 2.5rem 1.5rem;
  }
}
</style>
