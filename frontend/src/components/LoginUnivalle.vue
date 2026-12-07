<template>
  <div class="univalle-login-page">
    <div class="top-nav-accent"></div>

    <main class="login-wrapper">
      <div class="card-container">
        
        <!-- ============================================================== -->
        <!-- COLUMNA IZQUIERDA: HERO INSTITUCIONAL (ROJO UNIVALLE #C20E1A)   -->
        <!-- ============================================================== -->
        <aside class="hero-brand" aria-label="Información Institucional">
          <div class="geometric-shape shape-1" aria-hidden="true"></div>
          <div class="geometric-shape shape-2" aria-hidden="true"></div>

          <div class="hero-content">
            <span class="eyebrow-text">BIENVENIDO A</span>
            <h1 class="main-title">
              Plataforma de <br />
              <span>educación continua</span>
            </h1>
            <div class="accent-bar" aria-hidden="true"></div>

            <p class="hero-description">
              Crea tu cuenta institucional o de participante para acceder a los
              diplomados, cursos y certificaciones oficiales de la Universidad del Valle.
            </p>

            <ul class="benefits-list">
              <li class="benefit-item">
                <span class="icon-bubble" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                    <path d="M6 12v5c3 3 9 3 12 0v-5" />
                  </svg>
                </span>
                <span>Validación directa de créditos académicos</span>
              </li>

              <li class="benefit-item">
                <span class="icon-bubble" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                    <path d="m9 12 2 2 4-4" />
                  </svg>
                </span>
                <span>Certificaciones con código seguro QR verificable</span>
              </li>

              <li class="benefit-item">
                <span class="icon-bubble" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="20" height="14" x="2" y="5" rx="2" />
                    <line x1="2" x2="22" y1="10" y2="10" />
                    <path d="M7 15h.01M11 15h2" />
                  </svg>
                </span>
                <span>Tarifas preferenciales para comunidad Univalle</span>
              </li>
            </ul>
          </div>

          <footer class="hero-footer">
            <blockquote class="quote-box">
              <svg class="quote-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z" />
              </svg>
              <span>«Un espacio para seguir aprendiendo.»</span>
            </blockquote>

            <div class="campus-tags">
              <span class="campus-badge">SECCIONAL PALMIRA</span>
              <span class="campus-divider" aria-hidden="true">•</span>
              <span class="campus-badge">EDUCACIÓN CONTINUA</span>
            </div>
          </footer>
        </aside>

        <!-- ============================================================== -->
        <!-- COLUMNA DERECHA: CONSOLA DE ACCESO                            -->
        <!-- ============================================================== -->
        <section class="login-console" aria-label="Formulario de inicio de sesión">
          <!-- Cabecera con Logotipo Oficial Seccional Palmira -->
          <header class="console-header">
            <div class="logo-container">
              <img
                :src="logoUnivalleUrl"
                alt="Universidad del Valle - Seccional Palmira"
                class="univalle-palmira-logo"
              />
            </div>
          </header>

          <!-- Estado: Sesión Ya Iniciada -->
          <div v-if="authStore.isAuthenticated" class="authenticated-box">
            <div class="auth-success-badge">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                <polyline points="22 4 12 14.01 9 11.01" />
              </svg>
              <h3>¡Sesión Activa en el SIA!</h3>
            </div>
            <p class="auth-user-info">
              Has iniciado sesión correctamente como <strong>{{ authStore.user?.correo }}</strong>
              <span class="user-role-pill">{{ authStore.user?.rol }}</span>
            </p>
            <p class="auth-email">{{ authStore.user?.correo }}</p>
            
            <div class="auth-actions">
              <button class="btn-submit" @click="handleContinue">
                Continuar al Portal de {{ authStore.user?.perfil_activo }}
              </button>
              <button class="btn-secondary" @click="authStore.logout">
                Cerrar Sesión
              </button>
            </div>
          </div>

          <!-- Estado: Formulario de Login -->
          <template v-else>
            <div class="form-intro">
              <span class="section-tag">ACCESO A LA PLATAFORMA</span>
              <h2 class="form-title">Iniciar sesión</h2>
              <p class="form-subtitle">Selecciona tu perfil e ingresa tus credenciales.</p>
            </div>

            <!-- Selector de Rol (3 Perfiles: Administrador, Monitor, Aspirante) -->
            <fieldset class="role-selector">
              <legend class="role-legend">Tipo de usuario</legend>
              <div class="role-group" role="radiogroup">
                
                <!-- Rol: Administrador -->
                <label :class="['role-option', { active: selectedRole === 'administrador' }]">
                  <input
                    type="radio"
                    name="user_role"
                    value="administrador"
                    v-model="selectedRole"
                  />
                  <span class="role-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                      <circle cx="12" cy="11" r="3" />
                    </svg>
                  </span>
                  <span class="role-name">Administrador</span>
                </label>

                <!-- Rol: Monitor -->
                <label :class="['role-option', { active: selectedRole === 'monitor' }]">
                  <input
                    type="radio"
                    name="user_role"
                    value="monitor"
                    v-model="selectedRole"
                  />
                  <span class="role-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                      <circle cx="9" cy="7" r="4" />
                      <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                      <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                  </span>
                  <span class="role-name">Monitor</span>
                </label>

                <!-- Rol: Aspirante -->
                <label :class="['role-option', { active: selectedRole === 'aspirante' }]">
                  <input
                    type="radio"
                    name="user_role"
                    value="aspirante"
                    v-model="selectedRole"
                  />
                  <span class="role-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                      <circle cx="12" cy="7" r="4" />
                    </svg>
                  </span>
                  <span class="role-name">Aspirante</span>
                </label>
              </div>
            </fieldset>

            <!-- Formulario de Credenciales con Validación Real -->
            <form class="auth-form" @submit.prevent="handleLogin">
              <!-- Mensaje de Error en Tiempo Real desde la API -->
              <div v-if="authStore.error" class="alert-banner alert-danger" role="alert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon">
                  <circle cx="12" cy="12" r="10" />
                  <line x1="12" y1="8" x2="12" y2="12" />
                  <line x1="12" y1="16" x2="12.01" y2="16" />
                </svg>
                <span>{{ authStore.error }}</span>
              </div>

              <div class="field-group">
                <label for="login_input" class="field-label">Nombre de usuario o correo</label>
                <div class="input-wrapper">
                  <input
                    id="login_input"
                    type="text"
                    v-model="loginInput"
                    required
                    autocomplete="username"
                    placeholder="ej. admin.palmira o correo institucional"
                    class="field-input"
                  />
                </div>
              </div>

              <div class="field-group">
                <label for="password_input" class="field-label">Contraseña</label>
                <div class="input-wrapper">
                  <input
                    id="password_input"
                    :type="showPassword ? 'text' : 'password'"
                    v-model="passwordInput"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••••••"
                    class="field-input"
                  />
                  <button
                    type="button"
                    class="btn-toggle-pwd"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Ocultar contraseña' : 'Ver contraseña'"
                  >
                    <svg v-if="showPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                      <line x1="1" x2="23" y1="1" y2="23" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  </button>
                </div>
              </div>

              <div class="form-links">
                <a href="#recuperar" class="inline-link" @click.prevent="notifyAction('recuperar')">
                  ¿Olvidaste tu contraseña?
                </a>
                <a href="#registro" class="inline-link accent-link" @click.prevent="notifyAction('registro')">
                  ¿No tienes cuenta? Regístrate
                </a>
              </div>

              <button
                type="submit"
                class="btn-submit"
                :disabled="authStore.loading"
              >
                <span v-if="authStore.loading" class="spinner" aria-hidden="true"></span>
                <span>{{ authStore.loading ? 'Validando en servidor...' : 'Ingresar' }}</span>
              </button>
            </form>
          </template>

          <footer class="console-footer">
            <p>SIA • Sistema Integrado de Educación Continua — Seccional Palmira</p>
          </footer>
        </section>

      </div>
    </main>

    <!-- ============================================================== -->
    <!-- FOOTER INSTITUCIONAL COMPLETO                                  -->
    <!-- ============================================================== -->
    <footer class="institutional-footer">
      <div class="footer-inner">
        <div class="footer-col brand-col">
          <h3 class="footer-brand-title">Universidad del Valle</h3>
          <p class="footer-legal-copy">
            Institución de Educación Superior sujeta a inspección y vigilancia por el Ministerio de
            Educación Nacional de Colombia. Excelencia académica para el desarrollo regional y global.
          </p>
          <div class="quality-badge">
            <svg viewBox="0 0 24 24" fill="currentColor" class="badge-star" aria-hidden="true">
              <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
            </svg>
            <span>Acreditación Institucional de Alta Calidad</span>
          </div>
        </div>

        <div class="footer-col">
          <h4 class="footer-heading">Programas Académicos</h4>
          <ul class="footer-links-list">
            <li><a href="#diplomados">Diplomados Ejecutivos</a></li>
            <li><a href="#certificaciones">Certificaciones Profesionales</a></li>
            <li><a href="#extension">Cursos de Extensión Abierta</a></li>
            <li><a href="#empresas">Formación a Medida Empresarial</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4 class="footer-heading">Atención Seccional Palmira</h4>
          <ul class="footer-links-list">
            <li><span>Carrera 31 con Calle 40 Esquina</span></li>
            <li><span>PBX: +57 (602) 321 2100 - Palmira</span></li>
            <li><a href="mailto:educacioncontinua.palmira@correounivalle.edu.co">educacioncontinua.palmira@correounivalle.edu.co</a></li>
            <li><a href="#mesa-ayuda">Mesa de Ayuda y Soporte SIA</a></li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom-bar">
        <p>© 2026 Universidad del Valle - Seccional Palmira. Todos los derechos reservados.</p>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref } from 'vue'
const logoUnivalleUrl = `${import.meta.env.BASE_URL}logo-univalle-seccional-palmira.png`
import { useAuthStore } from '../stores/auth'

const authStore = useAuthStore()

// Estado del formulario
const selectedRole = ref('aspirante')
const loginInput = ref('')
const passwordInput = ref('')
const showPassword = ref(false)

async function handleLogin() {
  const result = await authStore.login({
    login: loginInput.value,
    password: passwordInput.value,
    rol: selectedRole.value,
  })

  if (result.success) {
    passwordInput.value = ''
  }
}

function handleContinue() {
  alert(`Bienvenido, ${authStore.user?.correo}. Redirigiendo al panel de ${authStore.user?.perfil_activo}...`)
}

function notifyAction(action) {
  if (action === 'recuperar') {
    alert('Recuperación de contraseña: Por favor contacte al soporte institucional de Seccional Palmira.')
  } else {
    alert('Registro: El portal de pre-inscripción de aspirantes se abrirá a continuación.')
  }
}
</script>

<style scoped>
/* ==========================================================================
   SIA EDUCACIÓN CONTINUA - PALETA OFICIAL UNIVALLE
   Rojo Principal Corporativo: #C20E1A
   Rojo Sólido Marca:          #E20613
   Rojo Funcional:             #9B1D1C
   Fondo General:              #F8F9FF
   Azul Footer:                #EFF4FF
   ========================================================================== */

.univalle-login-page {
  min-height: 100vh;
  width: 100%;
  display: flex;
  flex-direction: column;
  background-color: #f8f9ff;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
  color: #111827;
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

.top-nav-accent {
  height: 4px;
  background: linear-gradient(90deg, #c20e1a 0%, #e20613 60%, #dc911b 100%);
  width: 100%;
  flex-shrink: 0;
}

.login-wrapper {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 3rem 1.5rem;
}

.card-container {
  display: flex;
  width: 100%;
  max-width: 1024px;
  min-height: 620px;
  background: #ffffff;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.08);
}

/* ==========================================================================
   COLUMNA IZQUIERDA: HERO
   ========================================================================== */
.hero-brand {
  position: relative;
  width: 52%;
  background: #c20e1a;
  color: #ffffff;
  padding: 2.75rem 2.5rem;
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
  width: 380px;
  height: 380px;
  right: -90px;
  bottom: -90px;
  transform: rotate(15deg);
}

.shape-2 {
  width: 600px;
  height: 600px;
  right: -180px;
  bottom: -180px;
  transform: rotate(45deg);
}

.hero-content {
  position: relative;
  z-index: 2;
}

.eyebrow-text {
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: rgba(255, 255, 255, 0.9);
  display: block;
  margin-bottom: 0.5rem;
}

.main-title {
  font-size: 2.3rem;
  font-weight: 800;
  line-height: 1.1;
  letter-spacing: -0.02em;
  margin: 0 0 1rem 0;
  color: #ffffff;
}

.main-title span {
  font-weight: 400;
  opacity: 0.95;
}

.accent-bar {
  width: 48px;
  height: 4px;
  background-color: rgba(255, 255, 255, 0.4);
  border-radius: 9999px;
  margin-bottom: 1.25rem;
}

.hero-description {
  font-size: 0.92rem;
  line-height: 1.55;
  color: rgba(255, 255, 255, 0.9);
  margin-bottom: 1.75rem;
  max-width: 90%;
}

.benefits-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.benefit-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  font-size: 0.85rem;
  color: rgba(255, 255, 255, 0.95);
}

.icon-bubble {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  flex-shrink: 0;
  color: #ffffff;
}

.icon-bubble svg {
  width: 18px;
  height: 18px;
}

.hero-footer {
  position: relative;
  z-index: 2;
  margin-top: 2rem;
}

.quote-box {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1rem;
  background: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(8px);
  border-radius: 4px;
  font-size: 0.85rem;
  font-style: italic;
  color: rgba(255, 255, 255, 0.88);
  margin: 0 0 1rem 0;
}

.quote-icon {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
  opacity: 0.7;
}

.campus-tags {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: rgba(255, 255, 255, 0.75);
}

.campus-divider {
  opacity: 0.5;
}

/* ==========================================================================
   COLUMNA DERECHA: CONSOLA
   ========================================================================== */
.login-console {
  width: 48%;
  background: #ffffff;
  padding: 2.75rem 3rem;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.console-header {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 1rem;
}

.logo-container {
  display: flex;
  align-items: center;
}

.univalle-palmira-logo {
  height: 50px;
  width: auto;
  object-fit: contain;
}

.form-intro {
  margin-bottom: 1.25rem;
}

.section-tag {
  display: block;
  font-size: 0.7rem;
  font-weight: 700;
  color: #c20e1a;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  margin-bottom: 0.35rem;
}

.form-title {
  font-size: 1.85rem;
  font-weight: 800;
  color: #111827;
  letter-spacing: -0.02em;
  margin: 0 0 0.35rem 0;
}

.form-subtitle {
  font-size: 0.85rem;
  color: #6b7280;
  margin: 0;
}

/* ==========================================================================
   ROL SELECTOR
   ========================================================================== */
.role-selector {
  border: none;
  padding: 0;
  margin: 0 0 1.25rem 0;
}

.role-legend {
  font-size: 0.75rem;
  font-weight: 600;
  color: #374151;
  margin-bottom: 0.5rem;
}

.role-group {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.5rem;
}

.role-option {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.65rem 0.35rem;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  cursor: pointer;
  background: #ffffff;
  transition: all 0.2s ease;
}

.role-option input[type="radio"] {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.role-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  color: #6b7280;
  transition: color 0.2s ease;
}

.role-icon svg {
  width: 18px;
  height: 18px;
}

.role-name {
  font-size: 0.72rem;
  font-weight: 600;
  color: #4b5563;
  text-align: center;
}

.role-option.active {
  border: 2px solid #c20e1a;
  background-color: #fffafb;
}

.role-option.active .role-icon {
  color: #c20e1a;
}

.role-option.active .role-name {
  color: #841f1c;
  font-weight: 700;
}

/* ==========================================================================
   FORMULARIO Y CAMPOS
   ========================================================================== */
.auth-form {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.alert-banner {
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
  padding: 0.65rem 0.85rem;
  border-radius: 4px;
  font-size: 0.8rem;
  line-height: 1.4;
}

.alert-icon {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
  margin-top: 1px;
}

.alert-banner.alert-danger {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
}

.field-group {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.field-label {
  font-size: 0.75rem;
  font-weight: 600;
  color: #374151;
}

.input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.field-input {
  width: 100%;
  height: 42px;
  padding: 0 0.85rem;
  font-size: 0.88rem;
  color: #111827;
  border: 1px solid #e5e7eb;
  border-radius: 4px;
  background: #ffffff;
  outline: none;
  transition: border-color 0.2s, box-shadow 0.2s;
  box-sizing: border-box;
}

.field-input:focus {
  border-color: #c20e1a;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.12);
}

.btn-toggle-pwd {
  position: absolute;
  right: 8px;
  background: none;
  border: none;
  padding: 4px;
  cursor: pointer;
  color: #9ca3af;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-toggle-pwd:hover {
  color: #4b5563;
}

.btn-toggle-pwd svg {
  width: 16px;
  height: 16px;
}

.form-links {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 0.15rem;
  font-size: 0.75rem;
}

.inline-link {
  color: #c20e1a;
  text-decoration: none;
  font-weight: 600;
  transition: color 0.15s;
}

.inline-link:hover {
  color: #841f1c;
  text-decoration: underline;
}

.accent-link {
  color: #374151;
}

.accent-link:hover {
  color: #c20e1a;
}

.btn-submit {
  width: 100%;
  height: 44px;
  margin-top: 0.5rem;
  background-color: #c20e1a;
  color: #ffffff;
  border: none;
  border-radius: 4px;
  font-size: 0.9rem;
  font-weight: 600;
  letter-spacing: 0.02em;
  cursor: pointer;
  box-shadow: 0 2px 4px rgba(194, 14, 26, 0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  transition: background-color 0.2s, transform 0.1s;
}

.btn-submit:hover:not(:disabled) {
  background-color: #9b1d1c;
}

.btn-submit:active:not(:disabled) {
  transform: translateY(1px);
}

.btn-submit:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.btn-secondary {
  width: 100%;
  height: 40px;
  background: transparent;
  color: #6b7280;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  margin-top: 0.5rem;
  transition: all 0.2s;
}

.btn-secondary:hover {
  background: #f3f4f6;
  color: #111827;
}

.authenticated-box {
  padding: 1.5rem 0;
  text-align: center;
}

.auth-success-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  color: #15803d;
  margin-bottom: 0.75rem;
}

.auth-success-badge svg {
  width: 24px;
  height: 24px;
}

.auth-success-badge h3 {
  margin: 0;
  font-size: 1.25rem;
}

.auth-user-info {
  font-size: 0.95rem;
  color: #374151;
  margin: 0.5rem 0;
}

.user-role-pill {
  display: inline-block;
  background: #e0e7ff;
  color: #3730a3;
  padding: 0.15rem 0.5rem;
  border-radius: 4px;
  font-size: 0.75rem;
  font-weight: 700;
  margin-left: 0.35rem;
  text-transform: uppercase;
}

.auth-email {
  font-size: 0.85rem;
  color: #6b7280;
  margin-bottom: 1.5rem;
}

.auth-actions {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.4);
  border-top-color: #ffffff;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.console-footer {
  margin-top: 1.5rem;
  text-align: center;
  font-size: 0.72rem;
  color: #9ca3af;
}

/* ==========================================================================
   FOOTER INSTITUCIONAL
   ========================================================================== */
.institutional-footer {
  background-color: #eff4ff;
  border-top: 1px solid #e0e7ff;
  padding: 3rem 1.5rem 1.5rem;
  color: #374151;
  flex-shrink: 0;
}

.footer-inner {
  max-width: 1024px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: 2fr 1fr 1.2fr;
  gap: 2.5rem;
}

.footer-brand-title {
  color: #7c000f;
  font-size: 1.15rem;
  font-weight: 700;
  margin: 0 0 0.5rem 0;
}

.footer-legal-copy {
  font-size: 0.8rem;
  line-height: 1.55;
  color: #4b5563;
  margin: 0 0 1rem 0;
}

.quality-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  background: #e5eeff;
  padding: 0.35rem 0.65rem;
  border-radius: 4px;
  font-size: 0.72rem;
  font-weight: 700;
  color: #0b1c30;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.badge-star {
  width: 14px;
  height: 14px;
  color: #dc911b;
}

.footer-heading {
  font-size: 0.95rem;
  font-weight: 700;
  color: #0b1c30;
  margin: 0 0 0.75rem 0;
}

.footer-links-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  font-size: 0.82rem;
}

.footer-links-list a {
  color: #4b5563;
  text-decoration: none;
  transition: color 0.15s;
}

.footer-links-list a:hover {
  color: #c20e1a;
  text-decoration: underline;
}

.footer-bottom-bar {
  max-width: 1024px;
  margin: 2rem auto 0;
  padding-top: 1.25rem;
  border-top: 1px solid #dbeafe;
  text-align: center;
  font-size: 0.75rem;
  color: #6b7280;
}

/* ==========================================================================
   RESPONSIVIDAD
   ========================================================================== */
@media (max-width: 860px) {
  .card-container {
    flex-direction: column;
    max-width: 540px;
  }

  .hero-brand,
  .login-console {
    width: 100%;
    padding: 2rem 1.75rem;
  }

  .footer-inner {
    grid-template-columns: 1fr;
    gap: 1.75rem;
  }
}
</style>
