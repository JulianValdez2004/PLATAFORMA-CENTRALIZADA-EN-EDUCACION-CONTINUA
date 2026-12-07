<template>
  <div class="registro-page-layout">
    <!-- HEADER INSTITUCIONAL UNIFICADO -->
    <AppPublicHeader />

    <div class="container">
      <!-- HERO INSTITUCIONAL -->
      <div class="register-header-card">
        <span class="pill-eyebrow">PORTAL DE ASPIRANTES</span>
        <h1 class="register-title">Crea tu cuenta de participante</h1>
        <p class="register-subtitle">
          Completa tus datos para inscribirte a los cursos, talleres y diplomados de la
          Universidad del Valle Seccional Palmira.
        </p>
      </div>

      <!-- ALERTA DE ERROR GENERAL DEL BACKEND -->
      <div v-if="errorMensaje" class="alert-box-error" role="alert">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-svg">
          <circle cx="12" cy="12" r="10" />
          <line x1="12" y1="8" x2="12" y2="12" />
          <line x1="12" y1="16" x2="12.01" y2="16" />
        </svg>
        <div class="alert-content">
          <strong>No se pudo completar el registro:</strong>
          <p>{{ errorMensaje }}</p>
        </div>
      </div>

      <!-- FORMULARIO REACTIVO -->
      <form @submit.prevent="ejecutarRegistro" class="form-main-card" novalidate>
        
        <!-- ============================================================== -->
        <!-- SECCIÓN 1: VINCULACIÓN INSTITUCIONAL                           -->
        <!-- ============================================================== -->
        <div class="section-title-wrap">
          <span class="section-num">1</span>
          <h2 class="section-heading">Tipo de Aspirante</h2>
        </div>

        <div class="type-selector-grid">
          <!-- Tarjeta 1: Estudiante Activo -->
          <div
            class="type-card"
            :class="{ active: formulario.tipo_aspirante_slug === 'estudiante' }"
            @click="seleccionarTipo('estudiante')"
          >
            <span class="type-check-indicator">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                <polyline points="20 6 9 17 4 12" />
              </svg>
            </span>
            <div class="type-icon-wrapper">
              <!-- SVG Birrete Académico Vectorial -->
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                <path d="M6 12v5c3 3 9 3 12 0v-5" />
              </svg>
            </div>
            <span class="type-card-name">Estudiante Activo</span>
            <span class="type-card-sub">Matriculado actualmente en la Universidad del Valle</span>
          </div>

          <!-- Tarjeta 2: Egresado Univalle -->
          <div
            class="type-card"
            :class="{ active: formulario.tipo_aspirante_slug === 'egresado' }"
            @click="seleccionarTipo('egresado')"
          >
            <span class="type-check-indicator">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                <polyline points="20 6 9 17 4 12" />
              </svg>
            </span>
            <div class="type-icon-wrapper">
              <!-- SVG Diploma / Pergamino Vectorial -->
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
                <path d="M6 6h10" />
                <path d="M6 10h10" />
                <path d="M9 18l3-3 3 3" />
              </svg>
            </div>
            <span class="type-card-name">Egresado Univalle</span>
            <span class="type-card-sub">Graduado de pregrado o posgrado institucional</span>
          </div>

          <!-- Tarjeta 3: Persona Externa -->
          <div
            class="type-card"
            :class="{ active: formulario.tipo_aspirante_slug === 'externo' }"
            @click="seleccionarTipo('externo')"
          >
            <span class="type-check-indicator">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                <polyline points="20 6 9 17 4 12" />
              </svg>
            </span>
            <div class="type-icon-wrapper">
              <!-- SVG Red / Globo Terráqueo Vectorial -->
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10" />
                <line x1="2" y1="12" x2="22" y2="12" />
                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
              </svg>
            </div>
            <span class="type-card-name">Persona Externa</span>
            <span class="type-card-sub">Público general y profesionales independientes</span>
          </div>
        </div>

        <!-- FORMULARIO DESPLEGABLE TRAS SELECCIONAR TIPO DE ASPIRANTE -->
        <transition name="slide">
          <div v-if="formulario.tipo_aspirante_slug" class="form-sections-wrapper">
            <!-- CONDICIONAL 1: VINCULACIÓN ACADÉMICA UNIVALLE (EXPANDIBLE SI ESTUDIANTE O EGRESADO) -->
            <transition name="slide">
          <div v-if="esEstudianteOEgresado" class="dynamic-panel" id="panel-carrera">
            <div class="dynamic-panel-header">
              <svg class="dynamic-panel-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
              </svg>
              <span class="dynamic-panel-title">Vinculación Académica Univalle</span>
            </div>
            <p class="dynamic-panel-desc">
              Selecciona tu programa académico o carrera de la Universidad del Valle para aplicar los descuentos y beneficios institucionales correspondientes.
            </p>

            <div class="form-group">
              <label class="label">
                Programa Académico o Carrera <span class="req">*</span>
              </label>
              <select v-model="formulario.carrera_id" class="select" required>
                <option :value="null">Selecciona tu programa académico...</option>
                <option
                  v-for="carrera in catalogosStore.carreras"
                  :key="carrera.carrera_id"
                  :value="carrera.carrera_id"
                >
                  {{ carrera.codigo }} - {{ carrera.nombre }}
                </option>
              </select>
            </div>

            <!-- Campos manuales cuando selecciona "0000 - No encontré mi carrera" -->
            <div v-if="esCarreraNoEncontrada" class="career-manual-panel">
              <p class="career-manual-hint">
                Ingresa el código y el nombre exacto de tu programa académico en la Universidad del Valle para registrarlo:
              </p>
              <div class="grid-2">
                <div class="form-group">
                  <label class="label">
                    Código de la carrera <span class="req">*</span>
                  </label>
                  <input
                    v-model="formulario.carrera_manual_codigo"
                    type="text"
                    class="input"
                    placeholder="Ej: 3743"
                    maxlength="20"
                    required
                  />
                </div>
                <div class="form-group">
                  <label class="label">
                    Nombre de la carrera <span class="req">*</span>
                  </label>
                  <input
                    v-model="formulario.carrera_manual_nombre"
                    type="text"
                    class="input"
                    placeholder="Ej: Tecnología en Sistemas de Información"
                    maxlength="150"
                    required
                  />
                </div>
              </div>

              <div v-if="advertenciaCarreraManual" class="career-warning-box" role="alert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="career-warning-icon">
                  <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                  <line x1="12" y1="9" x2="12" y2="13" />
                  <line x1="12" y1="17" x2="12.01" y2="17" />
                </svg>
                <span>{{ advertenciaCarreraManual }}</span>
              </div>
            </div>
          </div>
        </transition>

        <!-- ============================================================== -->
        <!-- SECCIÓN 2: DATOS PERSONALES E IDENTIFICACIÓN                   -->
        <!-- ============================================================== -->
        <div class="section-title-wrap">
          <span class="section-num">2</span>
          <h2 class="section-heading">Datos Personales e Identificación</h2>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="label">Nombres <span class="req">*</span></label>
            <input
              type="text"
              v-model="formulario.nombres"
              class="input"
              placeholder="Ej. Carlos Andrés"
              required
            />
          </div>
          <div class="form-group">
            <label class="label">Apellidos <span class="req">*</span></label>
            <input
              type="text"
              v-model="formulario.apellidos"
              class="input"
              placeholder="Ej. Gómez Ortiz"
              required
            />
          </div>
        </div>

        <!-- FILA 1 DE 2 COLUMNAS: TIPO DOC Y NÚMERO DOC -->
        <div class="grid-2">
          <div class="form-group">
            <label class="label">Tipo de Documento <span class="req">*</span></label>
            <select v-model="formulario.tipo_documento_id" class="select" required>
              <option :value="null">Seleccionar tipo...</option>
              <option
                v-for="tipo in catalogosStore.tiposDocumento"
                :key="tipo.tipo_documento_id"
                :value="tipo.tipo_documento_id"
              >
                {{ tipo.nombre }}
              </option>
            </select>
          </div>

          <div class="form-group">
            <label class="label">Número de Documento <span class="req">*</span></label>
            <input
              type="text"
              inputmode="numeric"
              v-model="formulario.numero_documento"
              @input="formulario.numero_documento = formulario.numero_documento.replace(/\D/g, '')"
              class="input"
              placeholder="Ej. 1114885230"
              required
            />
          </div>
        </div>

        <!-- FILA 2 DE 2 COLUMNAS: GÉNERO Y FECHA DE NACIMIENTO -->
        <div class="grid-2">
          <div class="form-group">
            <label class="label">Género <span class="req">*</span></label>
            <select v-model="formulario.genero" class="select" required>
              <option value="Femenino">Femenino</option>
              <option value="Masculino">Masculino</option>
              <option value="Otro">Otro / Prefiero no decir</option>
            </select>
          </div>

          <div class="form-group">
            <label class="label">Fecha de Nacimiento <span class="req">*</span></label>
            <input
              type="date"
              v-model="formulario.fecha_nacimiento"
              class="input"
              @change="calcularEdad"
              required
            />
            <div class="field-feedback">
              <span
                v-if="edadCalculada !== null"
                class="age-feedback-badge"
                :class="esMenorDeEdad ? 'badge-minor' : 'badge-adult'"
              >
                <svg v-if="esMenorDeEdad" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="badge-icon">
                  <path d="M12 9v4M12 17h.01M21.73 18l-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                </svg>
                <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="badge-icon">
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                  <polyline points="22 4 12 14.01 9 11.01" />
                </svg>
                <span>{{ edadCalculada }} años ({{ esMenorDeEdad ? 'Menor de edad' : 'Mayor de edad' }})</span>
              </span>
            </div>
          </div>
        </div>

        <!-- FILA 3 DE 2 COLUMNAS: DEPARTAMENTO Y CIUDAD -->
        <div class="grid-2">
          <div class="form-group">
            <label class="label">Departamento de Residencia <span class="req">*</span></label>
            <select
              v-model="departamentoSeleccionadoId"
              class="input"
              required
              :disabled="cargandoDepartamentos"
              @change="onDepartamentoChange"
            >
              <option value="" disabled>
                {{ cargandoDepartamentos ? 'Cargando departamentos...' : 'Selecciona un departamento...' }}
              </option>
              <option
                v-for="dep in departamentosColombia"
                :key="dep.id"
                :value="dep.id"
              >
                {{ dep.name }}
              </option>
            </select>
          </div>
          <div class="form-group">
            <label class="label">Ciudad o Municipio de Residencia <span class="req">*</span></label>
            <select
              v-model="ciudadSeleccionada"
              class="input"
              required
              :disabled="!departamentoSeleccionadoId || cargandoCiudades"
              @change="actualizarCiudadCompuesta"
            >
              <option value="" disabled>
                {{ !departamentoSeleccionadoId ? 'Primero selecciona un departamento...' : (cargandoCiudades ? 'Cargando ciudades...' : 'Selecciona tu ciudad o municipio...') }}
              </option>
              <option
                v-for="city in ciudadesColombia"
                :key="city.id"
                :value="city.name"
              >
                {{ city.name }}
              </option>
            </select>
          </div>
        </div>

        <!-- CONDICIONAL 2: ACUDIENTE (OBLIGATORIO SI ES MENOR DE 18 AÑOS) -->
        <transition name="slide">
          <div v-if="esMenorDeEdad" class="dynamic-panel panel-acudiente">
            <div class="minor-alert-box">
              <svg class="alert-svg-gold" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                <line x1="12" y1="9" x2="12" y2="13" />
                <line x1="12" y1="17" x2="12.01" y2="17" />
              </svg>
              <div class="minor-alert-text">
                <h4>Aspirante Menor de Edad ({{ edadCalculada }} años)</h4>
                <p>
                  Por política y protección institucional de la Universidad del Valle, los participantes
                  menores de edad deben registrar los datos de su acudiente o tutor legal para formalizar
                  su inscripción.
                </p>
              </div>
            </div>

            <div class="dynamic-panel-header">
              <svg class="dynamic-panel-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
              </svg>
              <span class="dynamic-panel-title">Información del Acudiente / Tutor Legal</span>
            </div>

            <div class="grid-2">
              <div class="form-group">
                <label class="label">Nombres del Acudiente <span class="req">*</span></label>
                <input
                  type="text"
                  v-model="formulario.acudiente_nombres"
                  class="input"
                  placeholder="Ej. María Elena"
                  :required="esMenorDeEdad"
                />
              </div>
              <div class="form-group">
                <label class="label">Apellidos del Acudiente <span class="req">*</span></label>
                <input
                  type="text"
                  v-model="formulario.acudiente_apellidos"
                  class="input"
                  placeholder="Ej. Ortiz Morales"
                  :required="esMenorDeEdad"
                />
              </div>
            </div>

            <div class="grid-3">
              <div class="form-group">
                <label class="label">Documento del Acudiente <span class="req">*</span></label>
                <input
                  type="text"
                  inputmode="numeric"
                  v-model="formulario.acudiente_numero_documento"
                  @input="formulario.acudiente_numero_documento = formulario.acudiente_numero_documento.replace(/\D/g, '')"
                  class="input"
                  placeholder="Ej. 31852960"
                  :required="esMenorDeEdad"
                />
              </div>
              <div class="form-group">
                <label class="label">Teléfono del Acudiente <span class="req">*</span></label>
                <input
                  type="tel"
                  inputmode="numeric"
                  v-model="formulario.acudiente_telefono"
                  @input="formulario.acudiente_telefono = formulario.acudiente_telefono.replace(/\D/g, '')"
                  class="input"
                  placeholder="Ej. 3158001234"
                  :required="esMenorDeEdad"
                />
              </div>
              <div class="form-group">
                <label class="label">Correo Electrónico del Acudiente <span class="req">*</span></label>
                <input
                  type="email"
                  v-model="formulario.acudiente_correo"
                  class="input"
                  placeholder="tutor@ejemplo.com"
                  :required="esMenorDeEdad"
                />
              </div>
            </div>
          </div>
        </transition>

        <!-- CONDICIONAL 3: INFORMACIÓN LABORAL (OBLIGATORIA PARA MAYORES DE 18 Y EGRESADOS O EXTERNOS) -->
        <transition name="slide">
          <div v-if="puedeLlenarInformacionLaboral" class="dynamic-panel">
            <div class="dynamic-panel-header">
              <svg class="dynamic-panel-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect width="20" height="14" x="2" y="7" rx="2" ry="2" />
                <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
              </svg>
              <span class="dynamic-panel-title">Información Laboral (Obligatoria para Mayores de Edad Egresados / Externos)</span>
            </div>
            <p class="dynamic-panel-desc">
              Esta información es obligatoria para caracterizar los perfiles ocupacionales y diseñar ofertas acordes a las necesidades del sector productivo regional.
            </p>

            <div class="grid-2">
              <div class="form-group">
                <label class="label">Empresa o Entidad donde labora <span class="req">*</span></label>
                <input
                  type="text"
                  v-model="formulario.empresa"
                  class="input"
                  placeholder="Ej. Ingenio Providencia / Independiente"
                  :required="puedeLlenarInformacionLaboral"
                />
              </div>
              <div class="form-group">
                <label class="label">Cargo u Ocupación actual <span class="req">*</span></label>
                <input
                  type="text"
                  v-model="formulario.profesion"
                  class="input"
                  placeholder="Ej. Coordinador de Sistemas / Analista"
                  :required="puedeLlenarInformacionLaboral"
                />
              </div>
            </div>
          </div>
        </transition>

        <!-- ============================================================== -->
        <!-- SECCIÓN 3: CUENTA Y SEGURIDAD                                  -->
        <!-- ============================================================== -->
        <div class="section-title-wrap">
          <span class="section-num">3</span>
          <h2 class="section-heading">Cuenta de Acceso y Seguridad</h2>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="label">Correo Electrónico <span class="req">*</span></label>
            <input
              type="email"
              v-model="formulario.correo"
              class="input"
              placeholder="tu.correo@ejemplo.com"
              required
            />
          </div>
          <div class="form-group">
            <label class="label">Teléfono o Celular <span class="req">*</span></label>
            <input
              type="tel"
              inputmode="numeric"
              v-model="formulario.telefono"
              @input="formulario.telefono = formulario.telefono.replace(/\D/g, '')"
              class="input"
              placeholder="Ej. 3124567890"
              required
            />
          </div>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="label">Contraseña <span class="req">*</span></label>
            <input
              type="password"
              v-model="formulario.password"
              autocomplete="new-password"
              class="input"
              placeholder="Mínimo 8 caracteres"
              required
            />
          </div>
          <div class="form-group">
            <label class="label">Confirmar Contraseña <span class="req">*</span></label>
            <input
              type="password"
              v-model="formulario.password_confirmation"
              autocomplete="new-password"
              class="input"
              :class="{
                'input-valid': passwordCoincide === true,
                'input-invalid': passwordCoincide === false
              }"
              placeholder="Repite tu contraseña"
              required
            />
            <!-- Validación reactiva mientras el usuario escribe -->
            <div v-if="formulario.password_confirmation" class="password-match-status">
              <span v-if="passwordCoincide" class="match-text match-ok">
                Las contraseñas coinciden
              </span>
              <span v-else class="match-text match-err">
                Las contraseñas no coinciden
              </span>
            </div>
          </div>
        </div>

        <!-- ENVÍO Y CONDICIONES -->
        <div class="form-footer-action">
          <label class="checkbox-terms">
            <input type="checkbox" v-model="formulario.acepta_terminos" required />
            <span>
              Autorizo el tratamiento de mis datos personales con fines académicos y de certificación conforme a la Ley Estatutaria 1581 de 2012, las directrices institucionales de la <strong>Universidad del Valle</strong> y la
              <a
                :href="soporteStore.infoSoporte.url_politica_datos || 'https://www.univalle.edu.co/politica-de-tratamiento-de-la-informacion-personal'"
                target="_blank"
                rel="noopener noreferrer"
                style="color: #c20e1a; font-weight: 600; text-decoration: underline;"
                @click.stop
              >
                Política de Tratamiento de la Información Personal
              </a>.
            </span>
          </label>

          <button
            type="submit"
            class="btn-submit"
            :disabled="authStore.loading"
          >
            <span v-if="authStore.loading" class="btn-spinner"></span>
            <span v-else>CREAR MI CUENTA DE ASPIRANTE</span>
          </button>
        </div>
      </div>
    </transition>
  </form>
    </div>

    <!-- FOOTER INSTITUCIONAL OFICIAL UNIFICADO -->
    <AppPublicFooter />
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useSoporteStore } from '../stores/soporte'
import { useCatalogosStore } from '../stores/catalogos'
import { obtenerDepartamentosColombia, obtenerCiudadesPorDepartamento } from '../services/colombiaApi'
import AppPublicHeader from '../components/layout/AppPublicHeader.vue'
import AppPublicFooter from '../components/layout/AppPublicFooter.vue'

const router = useRouter()
const authStore = useAuthStore()
const soporteStore = useSoporteStore()
const catalogosStore = useCatalogosStore()

const errorMensaje = ref(null)
const edadCalculada = ref(null)

const departamentosColombia = ref([])
const ciudadesColombia = ref([])
const cargandoDepartamentos = ref(false)
const cargandoCiudades = ref(false)
const departamentoSeleccionadoId = ref('')
const ciudadSeleccionada = ref('')

const formulario = reactive({
  tipo_aspirante_id: null,
  tipo_aspirante_slug: null,
  carrera_id: null,
  carrera_manual_codigo: '',
  carrera_manual_nombre: '',
  nombres: '',
  apellidos: '',
  tipo_documento_id: null,
  numero_documento: '',
  fecha_nacimiento: '',
  ciudad: '',
  genero: 'Femenino',
  correo: '',
  telefono: '',
  password: '',
  password_confirmation: '',
  acudiente_numero_documento: '',
  acudiente_nombres: '',
  acudiente_apellidos: '',
  acudiente_telefono: '',
  acudiente_correo: '',
  empresa: '',
  profesion: '',
  acepta_terminos: true,
})

function actualizarCiudadCompuesta() {
  const dep = departamentosColombia.value.find((d) => String(d.id) === String(departamentoSeleccionadoId.value))
  if (dep && ciudadSeleccionada.value) {
    formulario.ciudad = `${dep.name}, ${ciudadSeleccionada.value}`
  } else {
    formulario.ciudad = ''
  }
}

async function onDepartamentoChange() {
  ciudadSeleccionada.value = ''
  formulario.ciudad = ''
  ciudadesColombia.value = []
  if (!departamentoSeleccionadoId.value) return
  cargandoCiudades.value = true
  try {
    ciudadesColombia.value = await obtenerCiudadesPorDepartamento(departamentoSeleccionadoId.value)
  } catch {
    ciudadesColombia.value = []
  } finally {
    cargandoCiudades.value = false
  }
}

onMounted(async () => {
  await catalogosStore.cargarCatalogos()

  // Cargar departamentos desde API de Colombia
  cargandoDepartamentos.value = true
  try {
    departamentosColombia.value = await obtenerDepartamentosColombia()
  } catch {
    departamentosColombia.value = []
  } finally {
    cargandoDepartamentos.value = false
  }

  // Seleccionar valor por defecto de tipo documento (Cédula de Ciudadanía si existe)
  if (catalogosStore.tiposDocumento.length > 0) {
    const cc = catalogosStore.tiposDocumento.find((t) => t.nombre.toLowerCase().includes('ciudadan'))
    formulario.tipo_documento_id = cc ? cc.tipo_documento_id : catalogosStore.tiposDocumento[0].tipo_documento_id
  }

  // Establecer fecha de nacimiento por defecto (hace 20 años) para conveniencia visual
  const d = new Date()
  d.setFullYear(d.getFullYear() - 20)
  formulario.fecha_nacimiento = d.toISOString().split('T')[0]
  calcularEdad()
})

function seleccionarTipo(slug) {
  formulario.tipo_aspirante_slug = slug
  errorMensaje.value = null

  if (catalogosStore.tiposAspirantes.length > 0) {
    const found = catalogosStore.tiposAspirantes.find((t) => {
      const nom = t.nombre.toLowerCase()
      if (slug === 'estudiante') return nom.includes('estudiante')
      if (slug === 'egresado') return nom.includes('egresado')
      return nom.includes('extern')
    })
    if (found) {
      formulario.tipo_aspirante_id = found.tipo_aspirante_id
    }
  }

  if (slug === 'externo') {
    formulario.carrera_id = null
    formulario.carrera_manual_codigo = ''
    formulario.carrera_manual_nombre = ''
  }
}

const carreraSeleccionada = computed(() => {
  return catalogosStore.carreras.find((c) => Number(c.carrera_id) === Number(formulario.carrera_id)) || null
})

const esCarreraNoEncontrada = computed(() => {
  return esEstudianteOEgresado.value && carreraSeleccionada.value?.codigo === '0000'
})

const advertenciaCarreraManual = computed(() => {
  if (!esCarreraNoEncontrada.value) return ''
  const cod = (formulario.carrera_manual_codigo || '').trim().toLowerCase()
  const nom = (formulario.carrera_manual_nombre || '').trim().toLowerCase()

  if (cod) {
    const porCodigo = catalogosStore.carreras.find((c) => String(c.codigo).trim().toLowerCase() === cod)
    if (porCodigo) {
      return `Advertencia: ya existe una carrera con el código "${porCodigo.codigo}" (${porCodigo.nombre}). Por favor selecciónala en la lista.`
    }
  }

  if (nom) {
    const porNombre = catalogosStore.carreras.find((c) => String(c.nombre).trim().toLowerCase() === nom)
    if (porNombre) {
      return `Advertencia: ya existe una carrera con el nombre "${porNombre.nombre}" (Código ${porNombre.codigo}). Por favor selecciónala en la lista.`
    }
  }

  return ''
})

function calcularEdad() {
  if (!formulario.fecha_nacimiento) {
    edadCalculada.value = null
    return
  }

  const hoy = new Date()
  const fechaNac = new Date(formulario.fecha_nacimiento)
  let edad = hoy.getFullYear() - fechaNac.getFullYear()
  const m = hoy.getMonth() - fechaNac.getMonth()
  if (m < 0 || (m === 0 && hoy.getDate() < fechaNac.getDate())) {
    edad--
  }

  edadCalculada.value = edad
}

const esMenorDeEdad = computed(() => {
  return edadCalculada.value !== null && edadCalculada.value < 18
})

const esEstudianteOEgresado = computed(() => {
  return formulario.tipo_aspirante_slug === 'estudiante' || formulario.tipo_aspirante_slug === 'egresado'
})

const puedeLlenarInformacionLaboral = computed(() => {
  const esMayor = edadCalculada.value !== null && edadCalculada.value >= 18
  const esEgresadoOExterno = formulario.tipo_aspirante_slug === 'egresado' || formulario.tipo_aspirante_slug === 'externo'
  return esMayor && esEgresadoOExterno
})

// Validación reactiva en tiempo real al escribir la confirmación de contraseña
const passwordCoincide = computed(() => {
  if (!formulario.password_confirmation) return null
  return formulario.password === formulario.password_confirmation
})

async function ejecutarRegistro() {
  errorMensaje.value = null

  if (!formulario.acepta_terminos) {
    errorMensaje.value = 'Debes autorizar el tratamiento de datos personales para continuar.'
    return
  }

  const regexPwd = /^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/
  if (!regexPwd.test(formulario.password)) {
    errorMensaje.value = 'La contraseña debe tener mínimo 8 caracteres, una mayúscula, un número y un carácter especial.'
    return
  }

  if (formulario.password !== formulario.password_confirmation) {
    errorMensaje.value = 'Las contraseñas ingresadas no coinciden. Por favor verifícalas antes de continuar.'
    return
  }

  // Validación obligatoria de información laboral para egresados o externos mayores de edad
  if (puedeLlenarInformacionLaboral.value) {
    if (!formulario.empresa || !formulario.empresa.trim() || !formulario.profesion || !formulario.profesion.trim()) {
      errorMensaje.value = 'Para aspirantes externos o egresados mayores de edad, los campos de empresa/institución y cargo u ocupación son obligatorios.'
      return
    }
  }

  if (esEstudianteOEgresado.value) {
    if (!formulario.carrera_id) {
      errorMensaje.value = 'Por favor selecciona tu programa académico o carrera de la Universidad del Valle.'
      return
    }
    if (esCarreraNoEncontrada.value) {
      if (!formulario.carrera_manual_codigo.trim() || !formulario.carrera_manual_nombre.trim()) {
        errorMensaje.value = 'Debes ingresar el código y el nombre de tu carrera.'
        return
      }
      if (advertenciaCarreraManual.value) {
        errorMensaje.value = advertenciaCarreraManual.value
        return
      }
    }
  }

  const payload = {
    correo: formulario.correo,
    password: formulario.password,
    password_confirmation: formulario.password_confirmation,
    telefono: formulario.telefono,
    tipo_documento_id: formulario.tipo_documento_id,
    numero_documento: formulario.numero_documento,
    nombres: formulario.nombres,
    apellidos: formulario.apellidos,
    fecha_nacimiento: formulario.fecha_nacimiento,
    ciudad: formulario.ciudad,
    genero: formulario.genero,
    tipo_aspirante_id: formulario.tipo_aspirante_id,
  }

  if (esEstudianteOEgresado.value) {
    payload.carrera_id = formulario.carrera_id
    if (esCarreraNoEncontrada.value) {
      payload.carrera_manual_codigo = formulario.carrera_manual_codigo.trim()
      payload.carrera_manual_nombre = formulario.carrera_manual_nombre.trim()
    }
  }

  if (esMenorDeEdad.value) {
    payload.acudiente_numero_documento = formulario.acudiente_numero_documento
    payload.acudiente_nombres = formulario.acudiente_nombres
    payload.acudiente_apellidos = formulario.acudiente_apellidos
    payload.acudiente_telefono = formulario.acudiente_telefono
    payload.acudiente_correo = formulario.acudiente_correo
  }

  if (puedeLlenarInformacionLaboral.value) {
    payload.empresa = formulario.empresa.trim()
    payload.profesion = formulario.profesion.trim()
  }

  const res = await authStore.register(payload)

  if (res.success) {
    alert(`¡Cuenta creada con éxito! Bienvenido(a) al SIA Educación Continua, ${res.data.usuario.nombres_apellidos}.`)
    router.push('/')
  } else {
    errorMensaje.value = res.error
  }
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
   Azul Pálido:      #EFF4FF
   ========================================================================== */

.registro-page-layout {
  min-height: 100vh;
  width: 100%;
  background-color: #f8f9ff;
  color: #111827;
  display: flex;
  flex-direction: column;
}

.container {
  max-width: 900px;
  width: 100%;
  margin: 0 auto;
  padding: 2.5rem 1.5rem 4rem;
  flex: 1;
}

.input.input-valid {
  border-color: #10b981;
  background-color: #f0fdf4;
}

.input.input-invalid {
  border-color: #ef4444;
  background-color: #fef2f2;
}

.password-match-status {
  margin-top: 0.35rem;
  font-size: 0.8rem;
  font-weight: 600;
}

.match-text.match-ok {
  color: #059669;
}

.match-text.match-err {
  color: #dc2626;
}

/* TOP HEADER */
.top-header {
  background: #ffffff;
  border-bottom: 1px solid #e2e8f0;
  height: 72px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 2.5rem;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
  position: sticky;
  top: 0;
  z-index: 50;
}

.brand-group {
  display: flex;
  align-items: center;
  gap: 1rem;
  cursor: pointer;
}

.header-logo {
  height: 44px;
  width: auto;
  object-fit: contain;
}

.brand-titles {
  display: flex;
  flex-direction: column;
}

.brand-univ {
  font-size: 1.15rem;
  font-weight: 800;
  color: #0f172a;
  line-height: 1.2;
}

.brand-campus {
  font-size: 0.78rem;
  font-weight: 800;
  color: #c20e1a;
  letter-spacing: 0.06em;
}

.badge-edu {
  background: #fef2f2;
  border: 1px solid #fee2e2;
  color: #c20e1a;
  padding: 0.35rem 0.85rem;
  border-radius: 9999px;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.04em;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 1.25rem;
}

.nav-action-link {
  font-size: 0.88rem;
  color: #475569;
  font-weight: 600;
  text-decoration: none;
  display: flex;
  align-items: center;
  gap: 0.4rem;
  transition: color 0.15s;
}

.nav-action-link:hover {
  color: #c20e1a;
}

.link-login-highlight {
  color: #c20e1a;
  font-weight: 700;
  background: #fef2f2;
  border: 1px solid #fee2e2;
  padding: 0.4rem 0.85rem;
  border-radius: 6px;
}

.action-icon {
  width: 16px;
  height: 16px;
}

/* CONTAINER */
.container {
  max-width: 960px;
  margin: 2.5rem auto;
  padding: 0 1.5rem;
}

/* HERO BANNER */
.register-header-card {
  background: linear-gradient(135deg, #c20e1a 0%, #9b1d1c 100%);
  color: #ffffff;
  padding: 2.5rem;
  border-radius: 12px;
  margin-bottom: 2rem;
  box-shadow: 0 10px 20px -5px rgba(194, 14, 26, 0.25);
  position: relative;
  overflow: hidden;
}

.pill-eyebrow {
  display: inline-block;
  background: rgba(255, 255, 255, 0.18);
  padding: 0.3rem 0.75rem;
  border-radius: 9999px;
  font-size: 0.75rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  margin-bottom: 0.75rem;
}

.register-title {
  font-size: 1.85rem;
  font-weight: 800;
  margin-bottom: 0.5rem;
  letter-spacing: -0.02em;
}

.register-subtitle {
  font-size: 0.95rem;
  opacity: 0.92;
  max-width: 680px;
  line-height: 1.5;
}

/* ALERTA DE ERROR */
.alert-box-error {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  background: #fef2f2;
  border: 1px solid #fee2e2;
  border-left: 4px solid #c20e1a;
  color: #9b1d1c;
  padding: 1rem 1.25rem;
  border-radius: 8px;
  margin-bottom: 1.5rem;
}

.alert-svg {
  width: 22px;
  height: 22px;
  flex-shrink: 0;
  margin-top: 2px;
}

.alert-content p {
  font-size: 0.88rem;
  margin-top: 0.2rem;
}

/* FORM CARD */
.form-main-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 2.5rem;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.section-title-wrap {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  margin-bottom: 1.5rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid #e2e8f0;
}

.section-num {
  width: 28px;
  height: 28px;
  flex-shrink: 0;
  border-radius: 50%;
  background: #c20e1a;
  color: #ffffff;
  font-size: 0.85rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
}

.section-heading {
  font-size: 1.15rem;
  font-weight: 800;
  color: #0f172a;
}

/* GRID FORM */
.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.25rem;
  margin-bottom: 1.5rem;
}

.grid-3 {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  gap: 1.25rem;
  margin-bottom: 1.5rem;
}

.form-group {
  display: flex;
  flex-direction: column;
}

.label {
  font-size: 0.82rem;
  font-weight: 700;
  color: #334155;
  margin-bottom: 0.35rem;
}

/* ALINEACIÓN ESTRICTA DE LA FILA DE 3 CAMPOS */
.aligned-row .aligned-label {
  height: 20px;
  display: flex;
  align-items: center;
  margin-bottom: 0.35rem;
}

.field-feedback-spacer {
  height: 22px; /* Mantiene la misma altura que el badge inferior para alinear las cajas */
}

.field-feedback {
  min-height: 22px;
  margin-top: 0.35rem;
  display: flex;
  align-items: center;
}

.req {
  color: #c20e1a;
  margin-left: 2px;
}

.input, .select {
  width: 100%;
  box-sizing: border-box;
  min-width: 0;
  height: 44px;
  padding: 0 0.85rem;
  border: 1.5px solid #cbd5e1;
  border-radius: 6px;
  font-size: 0.9rem;
  color: #0f172a;
  outline: none;
  transition: all 0.2s ease;
  background: #ffffff;
}

.input:focus, .select:focus {
  border-color: #c20e1a;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.12);
}

/* TYPE SELECTOR GRID (3 CARDS CON ICONOS VECTORIALES) */
.type-selector-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.type-card {
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  padding: 1.25rem 1rem;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 0.75rem;
  background: #ffffff;
  transition: all 0.2s ease;
  position: relative;
}

.type-card:hover {
  border-color: #cbd5e1;
  transform: translateY(-2px);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.type-card.active {
  border-color: #c20e1a;
  background: #fff8f8;
  box-shadow: 0 0 0 1px #c20e1a, 0 4px 10px rgba(194, 14, 26, 0.1);
}

.type-icon-wrapper {
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: #f1f5f9;
  color: #475569;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
}

.type-card.active .type-icon-wrapper {
  background: #fee2e2;
  color: #c20e1a;
}

.type-icon-wrapper svg {
  width: 24px;
  height: 24px;
}

.type-card-name {
  font-size: 0.92rem;
  font-weight: 700;
  color: #1e293b;
}

.type-card.active .type-card-name {
  color: #c20e1a;
}

.type-card-sub {
  font-size: 0.75rem;
  color: #64748b;
  line-height: 1.3;
}

.type-check-indicator {
  position: absolute;
  top: 10px;
  right: 10px;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: #c20e1a;
  color: #ffffff;
  display: none;
  align-items: center;
  justify-content: center;
}

.type-check-indicator svg {
  width: 11px;
  height: 11px;
}

.type-card.active .type-check-indicator {
  display: flex;
}

/* PANELES DINÁMICOS */
.dynamic-panel {
  background: #eff4ff;
  border: 1px solid #c7d9fc;
  border-left: 4px solid #c20e1a;
  border-radius: 8px;
  padding: 1.5rem;
  margin-bottom: 2rem;
}

.panel-acudiente {
  background: #fffdf5;
  border-color: #fef08a;
  border-left-color: #dc911b;
}

.dynamic-panel-header {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.5rem;
}

.dynamic-panel-icon {
  width: 20px;
  height: 20px;
  stroke: #c20e1a;
}

.panel-acudiente .dynamic-panel-icon {
  stroke: #dc911b;
}

.dynamic-panel-title {
  font-size: 0.95rem;
  font-weight: 800;
  color: #0b1c30;
}

.dynamic-panel-desc {
  font-size: 0.82rem;
  color: #475569;
  margin-bottom: 1rem;
}

/* BADGES DE EDAD */
.age-feedback-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.75rem;
  font-weight: 700;
  padding: 0.15rem 0.5rem;
  border-radius: 4px;
}

.badge-icon {
  width: 13px;
  height: 13px;
}

.badge-minor {
  background: #fef3c7;
  color: #92400e;
  border: 1px solid #fde68a;
}

.badge-adult {
  background: #dcfce7;
  color: #166534;
  border: 1px solid #bbf7d0;
}

/* CAJA DE ALERTA DE MENOR DE EDAD */
.minor-alert-box {
  background: #fffbeb;
  border: 1px solid #fde68a;
  border-left: 4px solid #dc911b;
  padding: 0.85rem 1rem;
  border-radius: 6px;
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  margin-bottom: 1.25rem;
}

.alert-svg-gold {
  width: 22px;
  height: 22px;
  stroke: #dc911b;
  flex-shrink: 0;
  margin-top: 2px;
}

.minor-alert-text h4 {
  font-size: 0.88rem;
  font-weight: 800;
  color: #92400e;
  margin-bottom: 0.2rem;
}

.minor-alert-text p {
  font-size: 0.8rem;
  color: #78350f;
  line-height: 1.4;
}

/* FOOTER DEL FORMULARIO */
.form-footer-action {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  margin-top: 2.5rem;
  padding-top: 1.5rem;
  border-top: 1px solid #e2e8f0;
}

.checkbox-terms {
  display: flex;
  align-items: flex-start;
  gap: 0.6rem;
  font-size: 0.82rem;
  color: #475569;
  cursor: pointer;
}

.checkbox-terms input {
  margin-top: 3px;
  accent-color: #c20e1a;
}

.btn-submit {
  height: 52px;
  background: #c20e1a;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  font-size: 0.95rem;
  font-weight: 800;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  cursor: pointer;
  box-shadow: 0 4px 6px -1px rgba(194, 14, 26, 0.25);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
}

.btn-submit:hover:not(:disabled) {
  background: #9b1d1c;
  transform: translateY(-1px);
}

.btn-submit:disabled {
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
  to { transform: rotate(360deg); }
}

/* ANIMACIONES */
.slide-enter-active,
.slide-leave-active {
  transition: all 0.25s ease-out;
}

.slide-enter-from,
.slide-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}

/* RESPONSIVE */
@media (max-width: 840px) {
  .top-header { padding: 0 1rem; }
  .type-selector-grid { grid-template-columns: 1fr; }
  .grid-2, .grid-3 { grid-template-columns: 1fr; }
  .aligned-row .aligned-label { height: auto; }
  .field-feedback-spacer { display: none; }
  .form-main-card { padding: 1.5rem; }
}

@media (max-width: 640px) {
  .container {
    margin: 1.25rem auto;
    padding: 0 0.85rem;
  }
  .register-header-card {
    padding: 1.5rem 1.25rem;
    margin-bottom: 1.25rem;
    border-radius: 10px;
  }
  .register-title {
    font-size: 1.38rem;
    line-height: 1.25;
  }
  .register-subtitle {
    font-size: 0.86rem;
  }
  .form-main-card {
    padding: 1.25rem 1rem;
    border-radius: 10px;
  }
  .section-title-wrap {
    margin-bottom: 1.15rem;
  }
  .section-heading {
    font-size: 1rem;
    line-height: 1.3;
  }
  .type-card {
    flex-direction: row;
    text-align: left;
    align-items: center;
    padding: 0.95rem 1rem;
    gap: 0.85rem;
  }
  .type-icon-wrapper {
    width: 42px;
    height: 42px;
    flex-shrink: 0;
  }
  .dynamic-panel {
    padding: 1rem;
  }
  .dynamic-panel-header {
    align-items: flex-start;
  }
  .minor-alert-box {
    flex-direction: column;
    gap: 0.5rem;
    padding: 0.85rem;
  }
  .form-footer-action {
    margin-top: 1.75rem;
    padding-top: 1.25rem;
  }
  .btn-submit {
    height: auto;
    min-height: 48px;
    padding: 0.85rem 1rem;
    font-size: 0.88rem;
    white-space: normal;
    text-align: center;
    line-height: 1.3;
  }
}

.career-manual-panel {
  margin-top: 1rem;
  padding: 1rem;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
}

.career-manual-hint {
  margin: 0 0 0.85rem;
  font-size: 0.84rem;
  color: #475569;
  line-height: 1.4;
}

.career-warning-box {
  margin-top: 0.75rem;
  padding: 0.75rem 0.9rem;
  background: #fef3c7;
  border: 1px solid #f59e0b;
  border-radius: 6px;
  color: #92400e;
  font-size: 0.84rem;
  font-weight: 600;
  display: flex;
  align-items: flex-start;
  gap: 0.55rem;
}

.career-warning-icon {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
  margin-top: 1px;
  color: #d97706;
}
</style>
