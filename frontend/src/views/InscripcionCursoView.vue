<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import apiClient from '../services/api'
import AppPublicHeader from '../components/layout/AppPublicHeader.vue'
import AppPublicFooter from '../components/layout/AppPublicFooter.vue'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const ofertaId = route.params.ofertaId
const oferta = ref(null)
const plantillas = ref([])
const cargando = ref(true)
const enviando = ref(false)
const errorCarga = ref('')
const errorEnvio = ref('')
const inscripcionExistente = ref(null)

// Control menor de edad
const esMenorEdad = ref(false)
const aceptoTerminos = ref(false)

// Archivos seleccionados y errores individuales
const archivos = reactive({
  documento_identidad: null,
  ficha_inscripcion: null,
  comprobante_pago: null,
  consentimiento_informado: null,
})

const erroresArchivos = reactive({
  documento_identidad: '',
  ficha_inscripcion: '',
  comprobante_pago: '',
  consentimiento_informado: '',
})

// Modal de éxito
const modalExito = reactive({
  visible: false,
  inscripcionId: null,
  mensaje: '',
  programa: '',
})

// Límite de tamaño: 2 MB
const MAX_BYTES = 2 * 1024 * 1024 // 2,097,152 bytes
const FORMATOS_VALIDOS = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg']

function formatearTamanio(bytes) {
  if (!bytes) return '0 B'
  const k = 1024
  const sizes = ['B', 'KB', 'MB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
}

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
    // fallback
  }
  return fechaStr
}

// Manejar selección de archivos con validación estricta <= 2MB
function seleccionarArchivo(event, campo) {
  const input = event.target
  erroresArchivos[campo] = ''

  if (!input.files || input.files.length === 0) {
    archivos[campo] = null
    return
  }

  const file = input.files[0]

  // Validar formato
  const esPdfOImagen = FORMATOS_VALIDOS.includes(file.type) || /\.(pdf|jpg|jpeg|png)$/i.test(file.name)
  if (!esPdfOImagen) {
    erroresArchivos[campo] = 'Formato no admitido. Debe ser PDF, JPG o PNG.'
    input.value = ''
    archivos[campo] = null
    return
  }

  // Validar tamaño máximo 2MB
  if (file.size > MAX_BYTES) {
    erroresArchivos[campo] = `El archivo supera el tamaño máximo permitido de 2 MB (Tu archivo pesa ${formatearTamanio(file.size)}).`
    input.value = ''
    archivos[campo] = null
    return
  }

  archivos[campo] = file
}

function eliminarArchivo(campo) {
  archivos[campo] = null
  erroresArchivos[campo] = ''
}

// Cargar información de la oferta y de las plantillas oficiales
async function cargarDatos() {
  cargando.value = true
  errorCarga.value = ''

  try {
    // 1. Cargar detalle de la oferta
    const resOferta = await apiClient.get(`/ofertas/${ofertaId}`)
    oferta.value = resOferta.data.oferta || resOferta.data

    // 2. Cargar plantillas de documentos activas
    try {
      const resPlantillas = await apiClient.get('/plantillas-documentos')
      plantillas.value = resPlantillas.data.data || []
    } catch {
      // Fallback si no carga plantillas
      plantillas.value = []
    }

    // 3. Verificar si el usuario ya cuenta con una inscripción previa
    if (authStore.isAuthenticated) {
      try {
        const resMis = await apiClient.get('/mis-inscripciones')
        const misIns = resMis.data.data || []
        const previa = misIns.find(item => Number(item.oferta_academica_id) === Number(ofertaId))
        if (previa) {
          inscripcionExistente.value = previa
        }
      } catch {
        // Silencioso
      }
    }
  } catch (err) {
    console.error('Error cargando curso para inscripción:', err)
    errorCarga.value = 'No fue posible cargar la información de la oferta académica. Verifica que el programa exista.'
  } finally {
    cargando.value = false
  }
}

// Validar formulario completo antes de enviar
const formularioValido = computed(() => {
  if (!archivos.documento_identidad) return false
  if (!archivos.ficha_inscripcion) return false
  if (!archivos.comprobante_pago) return false
  if (esMenorEdad.value && !archivos.consentimiento_informado) return false
  if (!aceptoTerminos.value) return false
  return true
})

// Enviar formulario a la API y Google Drive
async function enviarInscripcion() {
  errorEnvio.value = ''

  if (!authStore.isAuthenticated) {
    router.push({
      path: '/login',
      query: { redirect: `/inscripcion/${ofertaId}` }
    })
    return
  }

  // Validaciones
  let hayErrores = false
  if (!archivos.documento_identidad) {
    erroresArchivos.documento_identidad = 'Debes adjuntar el documento de identidad.'
    hayErrores = true
  }
  if (!archivos.ficha_inscripcion) {
    erroresArchivos.ficha_inscripcion = 'Debes adjuntar la ficha de inscripción diligenciada.'
    hayErrores = true
  }
  if (!archivos.comprobante_pago) {
    erroresArchivos.comprobante_pago = 'Debes adjuntar el comprobante de pago.'
    hayErrores = true
  }
  if (esMenorEdad.value && !archivos.consentimiento_informado) {
    erroresArchivos.consentimiento_informado = 'El consentimiento informado es obligatorio para aspirantes menores de 18 años.'
    hayErrores = true
  }

  if (hayErrores || !aceptoTerminos.value) {
    return
  }

  enviando.value = true

  try {
    const formData = new FormData()
    formData.append('oferta_academica_id', ofertaId)
    formData.append('es_menor_edad', esMenorEdad.value ? '1' : '0')
    formData.append('documento_identidad', archivos.documento_identidad)
    formData.append('ficha_inscripcion', archivos.ficha_inscripcion)
    formData.append('comprobante_pago', archivos.comprobante_pago)

    if (esMenorEdad.value && archivos.consentimiento_informado) {
      formData.append('consentimiento_informado', archivos.consentimiento_informado)
    }

    const res = await apiClient.post('/inscripciones', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
      timeout: 120000,
    })

    const datosRespuesta = res.data?.data || res.data || {}
    modalExito.inscripcionId = datosRespuesta.inscripcion_id || 'OK'
    modalExito.mensaje = res.data?.mensaje || 'Inscripción enviada exitosamente.'
    modalExito.programa = datosRespuesta.programa || oferta.value?.nombre || 'Programa Académico'
    modalExito.visible = true
  } catch (err) {
    console.error('Error enviando inscripción:', err)
    if (err.response?.data?.errors) {
      const errs = err.response.data.errors
      const mensajes = Object.values(errs).flat()
      errorEnvio.value = mensajes.join(' ')
    } else {
      errorEnvio.value = err.response?.data?.error ||
        err.response?.data?.message ||
        'Ocurrió un error al procesar tu inscripción y transferir los documentos a Google Drive. Por favor intenta de nuevo.'
    }
  } finally {
    enviando.value = false
  }
}

function irAlCatalogo() {
  router.push('/')
}

onMounted(() => {
  cargarDatos()
})
</script>

<template>
  <div class="inscripcion-layout">
    <!-- HEADER INSTITUCIONAL UNIFICADO -->
    <AppPublicHeader />

    <!-- CUERPO PRINCIPAL -->
    <main class="inscripcion-main">
      <!-- BREADCRUMB -->
      <nav class="breadcrumb-bar" aria-label="Navegación secundaria">
        <router-link to="/" class="bc-link">Inicio</router-link>
        <span class="bc-sep">/</span>
        <router-link to="/" class="bc-link">Oferta Académica</router-link>
        <span class="bc-sep">/</span>
        <span class="bc-current">Formulario de Inscripción</span>
      </nav>

      <!-- CARGANDO / ERROR -->
      <div v-if="cargando" class="state-container">
        <div class="spinner-univalle"></div>
        <p class="state-msg">Cargando información del programa y requisitos...</p>
      </div>

      <div v-else-if="errorCarga" class="state-container error-state">
        <div class="error-icon-box">!</div>
        <h3>No se pudo cargar el programa</h3>
        <p>{{ errorCarga }}</p>
        <button class="btn-retry" @click="cargarDatos">Reintentar</button>
      </div>

      <!-- FORMULARIO DE INSCRIPCIÓN Y RESUMEN -->
      <div v-else class="inscripcion-content-grid">
        <!-- COLUMNA IZQUIERDA: RESUMEN DEL PROGRAMA -->
        <aside class="sidebar-info">
          <div class="course-summary-card">
            <div class="summary-card-header">
              <span class="pill-modality">
                {{ (oferta?.modalidad || 'Presencial').toUpperCase() }}
              </span>
              <span class="code-badge">CÓD: OF-{{ String(oferta?.oferta_academica_id).padStart(4, '0') }}</span>
            </div>

            <h2 class="course-name">{{ oferta?.nombre }}</h2>

            <div class="course-meta-list">
              <div class="meta-row">
                <span class="meta-lbl">Inversión:</span>
                <strong class="meta-val price-val">{{ formatearPrecio(oferta?.precio_base) }}</strong>
              </div>
              <div class="meta-row">
                <span class="meta-lbl">Intensidad:</span>
                <span class="meta-val">{{ oferta?.intensidad_horaria || 40 }} Horas académicas</span>
              </div>
              <div class="meta-row">
                <span class="meta-lbl">Periodo:</span>
                <span class="meta-val">{{ formatearPeriodo(oferta?.periodo_academico) }}</span>
              </div>
              <div class="meta-row">
                <span class="meta-lbl">Fecha oportuna de inicio de clases:</span>
                <span class="meta-val">{{ formatearFechaTexto(oferta?.fecha_inicio) }}</span>
              </div>
              <div class="meta-row">
                <span class="meta-lbl">Cierre Inscripciones:</span>
                <span class="meta-val text-red">{{ formatearFechaTexto(oferta?.fecha_cierre_inscripciones, 'Hasta completar cupos') }}</span>
              </div>
              <div class="meta-row">
                <span class="meta-lbl">Sede:</span>
                <span class="meta-val">Universidad del Valle - Seccional Palmira</span>
              </div>
            </div>

            <!-- Datos del Aspirante Autenticado -->
            <div class="aspirante-preview-box">
              <span class="box-tag">Aspirante Postulado</span>
              <strong class="aspirante-name">{{ authStore.user?.nombres_apellidos || 'Aspirante Registrado' }}</strong>
              <span class="aspirante-detail">{{ authStore.user?.correo || 'Usuario autenticado' }}</span>
              <span class="aspirante-detail">Doc: {{ authStore.user?.numero_documento || 'Registrado' }}</span>
            </div>

            <!-- Ayuda -->
            <div class="support-hint-box">
              <strong>¿Tienes dudas con el proceso?</strong>
              <p>Comunícate con la Coordinación de Educación Continua al correo: <code>educacioncontinua.palmira@correounivalle.edu.co</code></p>
            </div>
          </div>
        </aside>

        <!-- COLUMNA DERECHA: DOCUMENTOS Y ADJUNTOS -->
        <section class="form-container">
          <!-- AVISO SI YA SE ENCUENTRA INSCRITO -->
          <div v-if="inscripcionExistente" class="already-enrolled-form-card">
            <div class="aefc-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <polyline points="20 6 9 17 4 12" />
              </svg>
            </div>
            <div class="aefc-body">
              <h3 class="aefc-title">Ya te encuentras formalmente inscrito en este programa</h3>
              <p class="aefc-text">
                Tu solicitud ya fue registrada en la plataforma con el número de radicado <strong>#INS-{{ inscripcionExistente.inscripcion_id }}</strong>
                el día <strong>{{ formatearFechaTexto(inscripcionExistente.fecha_inscripcion) }}</strong>.
              </p>
              <div class="aefc-status-row">
                <span class="aefc-label">Estado actual:</span>
                <span class="aefc-chip">{{ (inscripcionExistente.estado_inscripcion || 'en espera').toUpperCase() }}</span>
              </div>
              <p class="aefc-subhint">
                No es necesario volver a postularte. Puedes hacer seguimiento a tus documentos y a la respuesta institucional desde el módulo de Mis Inscripciones.
              </p>
              <div class="aefc-actions">
                <button type="button" class="btn-primary" @click="router.push('/mis-inscripciones')">
                  Ir a Mis Inscripciones
                </button>
                <button type="button" class="btn-secondary" @click="irAlCatalogo">
                  Explorar otros programas
                </button>
              </div>
            </div>
          </div>

          <template v-else>
            <!-- PASO 1: DESCARGA DE FORMATOS OFICIALES -->
            <div class="step-card">
            <div class="step-header">
              <span class="step-number">1</span>
              <div>
                <h3 class="step-title">Descarga de Formatos y Plantillas Requeridas</h3>
                <p class="step-sub">
                  Descarga los siguientes formatos institucionales, diligéncialos en su totalidad y fírmalos antes de adjuntarlos en el siguiente paso.
                </p>
              </div>
            </div>

            <div class="templates-grid">
              <!-- Si hay plantillas de la BD -->
              <template v-if="plantillas.length > 0">
                <div v-for="plt in plantillas" :key="plt.plantilla_documento_id" class="template-item">
                  <div class="template-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                      <polyline points="14 2 14 8 20 8" />
                      <line x1="16" y1="13" x2="8" y2="13" />
                      <line x1="16" y1="17" x2="8" y2="17" />
                    </svg>
                  </div>
                  <div class="template-info">
                    <strong class="template-name">{{ plt.nombre }}</strong>
                    <p class="template-desc">{{ plt.descripcion || 'Formato oficial de la Universidad del Valle Seccional Palmira.' }}</p>
                    <div class="template-badges">
                      <span v-if="plt.es_obligatorio" class="badge-req">Obligatorio</span>
                      <span v-if="plt.solo_menor_edad" class="badge-menor">Solo menores de 18 años</span>
                    </div>
                  </div>
                  <a
                    :href="plt.url_drive_vista || 'https://drive.google.com'"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn-download-tpl"
                    title="Ver y descargar formato oficial"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                      <polyline points="7 10 12 15 17 10" />
                      <line x1="12" y1="15" x2="12" y2="3" />
                    </svg>
                    <span>Descargar</span>
                  </a>
                </div>
              </template>

              <!-- Plantillas predeterminadas de respaldo -->
              <template v-else>
                <div class="template-item">
                  <div class="template-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                      <polyline points="14 2 14 8 20 8" />
                    </svg>
                  </div>
                  <div class="template-info">
                    <strong class="template-name">Ficha de Inscripción Institucional</strong>
                    <p class="template-desc">Formato oficial obligatorio de matrícula académica.</p>
                    <span class="badge-req">Obligatorio</span>
                  </div>
                  <a href="https://drive.google.com" target="_blank" class="btn-download-tpl">
                    <span>Descargar</span>
                  </a>
                </div>

                <div class="template-item">
                  <div class="template-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                      <polyline points="14 2 14 8 20 8" />
                    </svg>
                  </div>
                  <div class="template-info">
                    <strong class="template-name">Consentimiento Informado para Menores de Edad</strong>
                    <p class="template-desc">Diligenciado y firmado por el acudiente o tutor legal.</p>
                    <span class="badge-menor">Solo menores de 18 años</span>
                  </div>
                  <a href="https://drive.google.com" target="_blank" class="btn-download-tpl">
                    <span>Descargar</span>
                  </a>
                </div>
              </template>
            </div>
          </div>

          <!-- PASO 2: ADJUNTAR ARCHIVOS -->
          <div class="step-card">
            <div class="step-header">
              <span class="step-number">2</span>
              <div>
                <h3 class="step-title">Carga de Documentos Adjuntos</h3>
                <p class="step-sub">
                  Adjunta cada uno de los archivos solicitados en formato <strong>PDF, JPG o PNG</strong>.
                  <span class="text-important">El tamaño de cada archivo no debe superar los 2 MB.</span>
                </p>
              </div>
            </div>

            <!-- INTERRUPTOR MENOR DE EDAD -->
            <div class="minor-toggle-box">
              <label class="toggle-switch">
                <input type="checkbox" v-model="esMenorEdad" />
                <span class="slider"></span>
              </label>
              <div class="toggle-label-wrap">
                <span class="toggle-title">¿El aspirante es menor de 18 años de edad?</span>
                <span class="toggle-desc">
                  Si activas esta opción, se habilitará y requerirá obligatoriamente el <strong>Consentimiento Informado</strong> firmado por el acudiente.
                </span>
              </div>
            </div>

            <!-- GRID DE CAMPOS DE CARGA -->
            <div class="upload-fields-grid">
              <!-- CAMPO 1: DOCUMENTO DE IDENTIDAD -->
              <div class="upload-field-card" :class="{ 'has-file': !!archivos.documento_identidad, 'has-error': !!erroresArchivos.documento_identidad }">
                <div class="field-label-row">
                  <span class="field-title">1. Documento de Identidad</span>
                  <span class="req-tag">* Obligatorio</span>
                </div>
                <span class="field-hint">Cédula de ciudadanía, tarjeta de identidad o documento al 150%. Máx. 2 MB.</span>

                <div v-if="!archivos.documento_identidad" class="dropzone-area">
                  <input
                    type="file"
                    id="file-doc-identidad"
                    class="file-input-hidden"
                    accept=".pdf,.jpg,.jpeg,.png"
                    @change="seleccionarArchivo($event, 'documento_identidad')"
                  />
                  <label for="file-doc-identidad" class="dropzone-label">
                    <svg class="upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                      <polyline points="17 8 12 3 7 8" />
                      <line x1="12" y1="3" x2="12" y2="15" />
                    </svg>
                    <span class="dropzone-text">Seleccionar archivo (PDF o Imagen)</span>
                    <span class="dropzone-sub">Máx. 2 MB</span>
                  </label>
                </div>

                <div v-else class="file-loaded-box">
                  <div class="file-meta">
                    <svg class="file-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                      <polyline points="14 2 14 8 20 8" />
                    </svg>
                    <div class="file-details">
                      <strong class="file-name">{{ archivos.documento_identidad.name }}</strong>
                      <span class="file-size">{{ formatearTamanio(archivos.documento_identidad.size) }}</span>
                    </div>
                  </div>
                  <button type="button" class="btn-remove-file" @click="eliminarArchivo('documento_identidad')" title="Quitar archivo">
                    &times;
                  </button>
                </div>

                <span v-if="erroresArchivos.documento_identidad" class="error-msg">
                  {{ erroresArchivos.documento_identidad }}
                </span>
              </div>

              <!-- CAMPO 2: FICHA DE INSCRIPCIÓN -->
              <div class="upload-field-card" :class="{ 'has-file': !!archivos.ficha_inscripcion, 'has-error': !!erroresArchivos.ficha_inscripcion }">
                <div class="field-label-row">
                  <span class="field-title">2. Ficha de Inscripción Diligenciada</span>
                  <span class="req-tag">* Obligatorio</span>
                </div>
                <span class="field-hint">Formato institucional con datos personales y firma del aspirante. Máx. 2 MB.</span>

                <div v-if="!archivos.ficha_inscripcion" class="dropzone-area">
                  <input
                    type="file"
                    id="file-ficha-inscripcion"
                    class="file-input-hidden"
                    accept=".pdf,.jpg,.jpeg,.png"
                    @change="seleccionarArchivo($event, 'ficha_inscripcion')"
                  />
                  <label for="file-ficha-inscripcion" class="dropzone-label">
                    <svg class="upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                      <polyline points="17 8 12 3 7 8" />
                      <line x1="12" y1="3" x2="12" y2="15" />
                    </svg>
                    <span class="dropzone-text">Seleccionar ficha diligenciada</span>
                    <span class="dropzone-sub">Máx. 2 MB</span>
                  </label>
                </div>

                <div v-else class="file-loaded-box">
                  <div class="file-meta">
                    <svg class="file-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                      <polyline points="14 2 14 8 20 8" />
                    </svg>
                    <div class="file-details">
                      <strong class="file-name">{{ archivos.ficha_inscripcion.name }}</strong>
                      <span class="file-size">{{ formatearTamanio(archivos.ficha_inscripcion.size) }}</span>
                    </div>
                  </div>
                  <button type="button" class="btn-remove-file" @click="eliminarArchivo('ficha_inscripcion')" title="Quitar archivo">
                    &times;
                  </button>
                </div>

                <span v-if="erroresArchivos.ficha_inscripcion" class="error-msg">
                  {{ erroresArchivos.ficha_inscripcion }}
                </span>
              </div>

              <!-- CAMPO 3: COMPROBANTE DE PAGO -->
              <div class="upload-field-card" :class="{ 'has-file': !!archivos.comprobante_pago, 'has-error': !!erroresArchivos.comprobante_pago }">
                <div class="field-label-row">
                  <span class="field-title">3. Comprobante de Pago</span>
                  <span class="req-tag">* Obligatorio</span>
                </div>
                <span class="field-hint">Consignación bancaria, recibo de caja o comprobante de transferencia exitosa. Máx. 2 MB.</span>

                <div v-if="!archivos.comprobante_pago" class="dropzone-area">
                  <input
                    type="file"
                    id="file-comprobante-pago"
                    class="file-input-hidden"
                    accept=".pdf,.jpg,.jpeg,.png"
                    @change="seleccionarArchivo($event, 'comprobante_pago')"
                  />
                  <label for="file-comprobante-pago" class="dropzone-label">
                    <svg class="upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                      <polyline points="17 8 12 3 7 8" />
                      <line x1="12" y1="3" x2="12" y2="15" />
                    </svg>
                    <span class="dropzone-text">Seleccionar comprobante de pago</span>
                    <span class="dropzone-sub">Máx. 2 MB</span>
                  </label>
                </div>

                <div v-else class="file-loaded-box">
                  <div class="file-meta">
                    <svg class="file-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                      <polyline points="14 2 14 8 20 8" />
                    </svg>
                    <div class="file-details">
                      <strong class="file-name">{{ archivos.comprobante_pago.name }}</strong>
                      <span class="file-size">{{ formatearTamanio(archivos.comprobante_pago.size) }}</span>
                    </div>
                  </div>
                  <button type="button" class="btn-remove-file" @click="eliminarArchivo('comprobante_pago')" title="Quitar archivo">
                    &times;
                  </button>
                </div>

                <span v-if="erroresArchivos.comprobante_pago" class="error-msg">
                  {{ erroresArchivos.comprobante_pago }}
                </span>
              </div>

              <!-- CAMPO 4: CONSENTIMIENTO INFORMADO (CONDICIONAL MENORES) -->
              <div
                v-if="esMenorEdad"
                class="upload-field-card card-minor"
                :class="{ 'has-file': !!archivos.consentimiento_informado, 'has-error': !!erroresArchivos.consentimiento_informado }"
              >
                <div class="field-label-row">
                  <span class="field-title">4. Consentimiento Informado</span>
                  <span class="req-tag text-amber">* Requerido para menores</span>
                </div>
                <span class="field-hint">Firmado por el acudiente o tutor legal adjuntando cédula del acudiente. Máx. 2 MB.</span>

                <div v-if="!archivos.consentimiento_informado" class="dropzone-area">
                  <input
                    type="file"
                    id="file-consentimiento"
                    class="file-input-hidden"
                    accept=".pdf,.jpg,.jpeg,.png"
                    @change="seleccionarArchivo($event, 'consentimiento_informado')"
                  />
                  <label for="file-consentimiento" class="dropzone-label">
                    <svg class="upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                      <polyline points="17 8 12 3 7 8" />
                      <line x1="12" y1="3" x2="12" y2="15" />
                    </svg>
                    <span class="dropzone-text">Seleccionar consentimiento firmado</span>
                    <span class="dropzone-sub">Máx. 2 MB</span>
                  </label>
                </div>

                <div v-else class="file-loaded-box">
                  <div class="file-meta">
                    <svg class="file-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                      <polyline points="14 2 14 8 20 8" />
                    </svg>
                    <div class="file-details">
                      <strong class="file-name">{{ archivos.consentimiento_informado.name }}</strong>
                      <span class="file-size">{{ formatearTamanio(archivos.consentimiento_informado.size) }}</span>
                    </div>
                  </div>
                  <button type="button" class="btn-remove-file" @click="eliminarArchivo('consentimiento_informado')" title="Quitar archivo">
                    &times;
                  </button>
                </div>

                <span v-if="erroresArchivos.consentimiento_informado" class="error-msg">
                  {{ erroresArchivos.consentimiento_informado }}
                </span>
              </div>
            </div>
          </div>

          <!-- PASO 3: TÉRMINOS Y ENVÍO -->
          <div class="step-card submit-card">
            <div class="terms-box">
              <label class="terms-label">
                <input type="checkbox" v-model="aceptoTerminos" />
                <span>
                  Declaro que la información suministrada y los documentos adjuntos son verídicos, auténticos y corresponden a los requisitos institucionales de la Universidad del Valle Seccional Palmira.
                </span>
              </label>
            </div>

            <div v-if="errorEnvio" class="alert-box-error">
              <strong>Error al procesar la inscripción:</strong>
              <p>{{ errorEnvio }}</p>
            </div>

            <div class="submit-actions-bar">
              <button type="button" class="btn-cancel" @click="irAlCatalogo" :disabled="enviando">
                Cancelar
              </button>

              <button
                type="button"
                class="btn-submit-inscription"
                :disabled="!formularioValido || enviando"
                @click="enviarInscripcion"
              >
                <span v-if="!enviando">Enviar Inscripción</span>
                <span v-else class="btn-loading-text">
                  <span class="btn-spinner"></span>
                  Subiendo documentos a Google Drive...
                </span>
              </button>
            </div>
          </div>
          </template>
        </section>
      </div>
    </main>

    <!-- MODAL DE CONFIRMACIÓN EXITOSA -->
    <div v-if="modalExito.visible" class="modal-backdrop" @dblclick.self="irAlCatalogo">
      <div class="modal-card modal-success">
        <div class="success-icon-box">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <polyline points="20 6 9 17 4 12" />
          </svg>
        </div>

        <h2 class="success-title">¡Inscripción Enviada Exitosamente!</h2>
        <p class="success-desc">
          Tus documentos han sido recibidos y almacenados con seguridad en Google Drive.
          Tu solicitud se encuentra formalizada en estado:
        </p>

        <div class="status-badge-highlight">
          <span>PENDIENTE DE REVISIÓN</span>
        </div>

        <div class="receipt-box">
          <div class="receipt-row">
            <span>Radicado N°:</span>
            <strong>#INS-{{ modalExito.inscripcionId }}</strong>
          </div>
          <div class="receipt-row">
            <span>Programa:</span>
            <strong>{{ modalExito.programa }}</strong>
          </div>
          <div class="receipt-row">
            <span>Aspirante:</span>
            <strong>{{ authStore.user?.nombres_apellidos }}</strong>
          </div>
          <div class="receipt-row">
            <span>Sede:</span>
            <span>Universidad del Valle - Seccional Palmira</span>
          </div>
        </div>

        <p class="next-steps-hint">
          El equipo administrativo de Educación Continua revisará tus soportes. Puedes verificar el estado en tu panel institucional.
        </p>

        <div class="success-actions">
          <button type="button" class="btn-primary" @click="irAlCatalogo">
            Volver a la Oferta Académica
          </button>
        </div>
      </div>
    </div>

    <!-- FOOTER INSTITUCIONAL OFICIAL UNIFICADO -->
    <AppPublicFooter />
  </div>
</template>

<style scoped>
/* ==========================================================================
   PALETA OFICIAL UNIVALLE
   Rojo Principal:   #C20E1A
   Rojo Marca:       #E20613
   Rojo Funcional:   #9B1D1C
   Azul Marino:      #0B1C30
   Azul Pálido:      #EFF4FF
   ========================================================================== */

.inscripcion-layout {
  min-height: 100vh;
  background: #f8fafc;
  display: flex;
  flex-direction: column;
}

/* HEADER */
.inscripcion-header {
  background: #ffffff;
  border-bottom: 2px solid #c20e1a;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
  position: sticky;
  top: 0;
  z-index: 50;
}

.header-inner {
  max-width: 1280px;
  margin: 0 auto;
  padding: 0.75rem 1.5rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.brand-block {
  display: flex;
  align-items: center;
  gap: 1rem;
  cursor: pointer;
}

.header-logo {
  height: 48px;
  width: auto;
}

.brand-text {
  display: flex;
  flex-direction: column;
}

.univ-title {
  font-size: 1.15rem;
  font-weight: 800;
  color: #0b1c30;
}

.campus-sub {
  font-size: 0.72rem;
  font-weight: 700;
  color: #c20e1a;
  letter-spacing: 0.05em;
}

.btn-back-nav {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: #f1f5f9;
  color: #334155;
  border: 1px solid #cbd5e1;
  padding: 0.5rem 1rem;
  border-radius: 6px;
  font-weight: 600;
  font-size: 0.88rem;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-back-nav:hover {
  background: #e2e8f0;
  color: #0b1c30;
}

.icon-svg {
  width: 18px;
  height: 18px;
}

/* MAIN */
.inscripcion-main {
  max-width: 1280px;
  margin: 0 auto;
  padding: 1.5rem;
  flex: 1;
  width: 100%;
}

.breadcrumb-bar {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.85rem;
  margin-bottom: 1.5rem;
}

.bc-link {
  color: #64748b;
  text-decoration: none;
}

.bc-link:hover {
  color: #c20e1a;
}

.bc-sep {
  color: #94a3b8;
}

.bc-current {
  color: #0b1c30;
  font-weight: 700;
}

/* ESTADOS */
.state-container {
  background: #ffffff;
  border-radius: 8px;
  padding: 3rem;
  text-align: center;
  border: 1px solid #e2e8f0;
}

.spinner-univalle {
  width: 44px;
  height: 44px;
  border: 4px solid #f1f5f9;
  border-top-color: #c20e1a;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  margin: 0 auto 1rem auto;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.state-msg {
  color: #64748b;
  font-size: 0.95rem;
}

.error-state h3 {
  color: #c20e1a;
  margin-bottom: 0.5rem;
}

.error-icon-box {
  width: 48px;
  height: 48px;
  background: #fee2e2;
  color: #c20e1a;
  font-weight: 800;
  font-size: 1.5rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1rem auto;
}

.btn-retry {
  background: #c20e1a;
  color: #ffffff;
  padding: 0.5rem 1.25rem;
  border-radius: 6px;
  border: none;
  font-weight: 600;
  cursor: pointer;
  margin-top: 1rem;
}

/* GRID LAYOUT */
.inscripcion-content-grid {
  display: grid;
  grid-template-columns: 360px 1fr;
  gap: 1.5rem;
  align-items: start;
}

@media (max-width: 960px) {
  .inscripcion-content-grid {
    grid-template-columns: 1fr;
  }
}

/* SIDEBAR CARD */
.course-summary-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 1.5rem;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.summary-card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.pill-modality {
  font-size: 0.72rem;
  font-weight: 800;
  padding: 0.2rem 0.55rem;
  border-radius: 4px;
  background: #eff6ff;
  color: #1d4ed8;
  border: 1px solid #bfdbfe;
}

.code-badge {
  font-size: 0.72rem;
  font-family: monospace;
  font-weight: 700;
  color: #64748b;
  background: #f1f5f9;
  padding: 0.2rem 0.45rem;
  border-radius: 4px;
}

.course-name {
  font-size: 1.2rem;
  font-weight: 800;
  color: #0b1c30;
  line-height: 1.35;
}

.course-meta-list {
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
  border-top: 1px solid #f1f5f9;
  border-bottom: 1px solid #f1f5f9;
  padding: 0.75rem 0;
}

.meta-row {
  display: flex;
  justify-content: space-between;
  font-size: 0.85rem;
}

.meta-lbl {
  color: #64748b;
  font-weight: 600;
}

.meta-val {
  color: #0f172a;
  font-weight: 700;
  text-align: right;
}

.price-val {
  color: #c20e1a;
  font-size: 1.05rem;
}

.text-red {
  color: #c20e1a !important;
}

.aspirante-preview-box {
  background: #eff4ff;
  border: 1px solid #dbeafe;
  border-radius: 6px;
  padding: 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

.box-tag {
  font-size: 0.68rem;
  font-weight: 800;
  color: #1e40af;
  text-transform: uppercase;
}

.aspirante-name {
  font-size: 0.95rem;
  color: #0f172a;
}

.aspirante-detail {
  font-size: 0.78rem;
  color: #475569;
}

.support-hint-box {
  background: #fffbeb;
  border: 1px solid #fef3c7;
  border-radius: 6px;
  padding: 0.75rem;
  font-size: 0.78rem;
  color: #78350f;
  line-height: 1.4;
}

.support-hint-box code {
  display: block;
  font-weight: 700;
  margin-top: 0.25rem;
  word-break: break-all;
}

/* FORM CONTAINER */
.form-container {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.step-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 1.5rem;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.step-header {
  display: flex;
  gap: 1rem;
  align-items: flex-start;
  margin-bottom: 1.25rem;
}

.step-number {
  background: #c20e1a;
  color: #ffffff;
  font-weight: 800;
  font-size: 1rem;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.step-title {
  font-size: 1.1rem;
  font-weight: 800;
  color: #0b1c30;
  margin-bottom: 0.25rem;
}

.step-sub {
  font-size: 0.88rem;
  color: #64748b;
  line-height: 1.45;
}

.text-important {
  color: #c20e1a;
  font-weight: 700;
}

/* PLANTILLAS GRID */
.templates-grid {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.template-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 0.85rem 1rem;
}

.template-icon {
  width: 38px;
  height: 38px;
  background: #eff6ff;
  color: #1d4ed8;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.template-icon svg {
  width: 20px;
  height: 20px;
}

.template-info {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.template-name {
  font-size: 0.92rem;
  color: #0f172a;
}

.template-desc {
  font-size: 0.78rem;
  color: #64748b;
  margin: 0;
}

.template-badges {
  display: flex;
  gap: 0.4rem;
  margin-top: 0.2rem;
}

.badge-req {
  font-size: 0.68rem;
  font-weight: 700;
  background: #fee2e2;
  color: #c20e1a;
  padding: 0.1rem 0.4rem;
  border-radius: 3px;
}

.badge-menor {
  font-size: 0.68rem;
  font-weight: 700;
  background: #fef3c7;
  color: #d97706;
  padding: 0.1rem 0.4rem;
  border-radius: 3px;
}

.btn-download-tpl {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  background: #ffffff;
  color: #c20e1a;
  border: 1px solid #c20e1a;
  padding: 0.45rem 0.85rem;
  border-radius: 4px;
  font-size: 0.82rem;
  font-weight: 700;
  text-decoration: none;
  cursor: pointer;
  transition: all 0.2s ease;
  white-space: nowrap;
}

.btn-download-tpl:hover {
  background: #c20e1a;
  color: #ffffff;
}

.btn-download-tpl svg {
  width: 14px;
  height: 14px;
}

/* TOGGLE MENOR DE EDAD */
.minor-toggle-box {
  background: #fffbeb;
  border: 1px solid #fef3c7;
  border-radius: 8px;
  padding: 1rem;
  display: flex;
  gap: 1rem;
  align-items: center;
  margin-bottom: 1.5rem;
}

.toggle-switch {
  position: relative;
  display: inline-block;
  width: 48px;
  height: 26px;
  flex-shrink: 0;
}

.toggle-switch input {
  opacity: 0;
  width: 0;
  height: 0;
}

.slider {
  position: absolute;
  cursor: pointer;
  inset: 0;
  background-color: #cbd5e1;
  transition: 0.3s;
  border-radius: 26px;
}

.slider:before {
  position: absolute;
  content: "";
  height: 20px;
  width: 20px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  transition: 0.3s;
  border-radius: 50%;
}

input:checked + .slider {
  background-color: #c20e1a;
}

input:checked + .slider:before {
  transform: translateX(22px);
}

.toggle-label-wrap {
  display: flex;
  flex-direction: column;
}

.toggle-title {
  font-size: 0.92rem;
  font-weight: 700;
  color: #78350f;
}

.toggle-desc {
  font-size: 0.78rem;
  color: #92400e;
}

/* UPLOAD FIELDS GRID */
.upload-fields-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1.25rem;
}

.upload-field-card {
  background: #f8fafc;
  border: 1.5px dashed #cbd5e1;
  border-radius: 8px;
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  transition: all 0.2s ease;
}

.upload-field-card.has-file {
  border-style: solid;
  border-color: #10b981;
  background: #f0fdf4;
}

.upload-field-card.has-error {
  border-color: #ef4444;
  background: #fef2f2;
}

.card-minor {
  border-color: #f59e0b;
}

.field-label-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.field-title {
  font-size: 0.95rem;
  font-weight: 700;
  color: #0b1c30;
}

.req-tag {
  font-size: 0.72rem;
  font-weight: 700;
  color: #c20e1a;
}

.text-amber {
  color: #d97706 !important;
}

.field-hint {
  font-size: 0.78rem;
  color: #64748b;
}

/* DROPZONE */
.dropzone-area {
  margin-top: 0.5rem;
}

.file-input-hidden {
  display: none;
}

.dropzone-label {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.25rem;
  background: #ffffff;
  border: 1px dashed #94a3b8;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.2s ease;
  text-align: center;
}

.dropzone-label:hover {
  background: #f1f5f9;
  border-color: #c20e1a;
}

.upload-icon {
  width: 28px;
  height: 28px;
  color: #c20e1a;
  margin-bottom: 0.35rem;
}

.dropzone-text {
  font-size: 0.88rem;
  font-weight: 700;
  color: #0f172a;
}

.dropzone-sub {
  font-size: 0.72rem;
  color: #94a3b8;
}

/* FILE LOADED */
.file-loaded-box {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #ffffff;
  border: 1px solid #86efac;
  border-radius: 6px;
  padding: 0.75rem 1rem;
  margin-top: 0.5rem;
}

.file-meta {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.file-icon {
  width: 24px;
  height: 24px;
  color: #10b981;
}

.file-details {
  display: flex;
  flex-direction: column;
}

.file-name {
  font-size: 0.85rem;
  color: #0f172a;
  word-break: break-all;
}

.file-size {
  font-size: 0.72rem;
  color: #64748b;
}

.btn-remove-file {
  background: #fee2e2;
  color: #ef4444;
  border: none;
  font-size: 1.25rem;
  width: 28px;
  height: 28px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-remove-file:hover {
  background: #ef4444;
  color: #ffffff;
}

.error-msg {
  font-size: 0.78rem;
  color: #ef4444;
  font-weight: 600;
  margin-top: 0.25rem;
}

/* SUBMIT CARD */
.submit-card {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.terms-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 1rem;
}

.terms-label {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  font-size: 0.85rem;
  color: #334155;
  line-height: 1.45;
  cursor: pointer;
}

.terms-label input {
  margin-top: 0.2rem;
  cursor: pointer;
}

.alert-box-error {
  background: #fef2f2;
  border: 1px solid #fecdd3;
  border-radius: 6px;
  padding: 0.85rem;
  font-size: 0.85rem;
  color: #991b1b;
}

.alert-box-error p {
  margin: 0.25rem 0 0 0;
}

.submit-actions-bar {
  display: flex;
  justify-content: flex-end;
  gap: 1rem;
  align-items: center;
}

.btn-cancel {
  background: transparent;
  border: 1px solid #cbd5e1;
  color: #475569;
  padding: 0.65rem 1.25rem;
  border-radius: 6px;
  font-weight: 600;
  font-size: 0.88rem;
  cursor: pointer;
}

.btn-submit-inscription {
  background: #c20e1a;
  color: #ffffff;
  border: none;
  padding: 0.75rem 1.75rem;
  border-radius: 6px;
  font-weight: 700;
  font-size: 0.95rem;
  cursor: pointer;
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.btn-submit-inscription:hover:not(:disabled) {
  background: #9b1d1c;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(194, 14, 26, 0.25);
}

.btn-submit-inscription:disabled {
  background: #cbd5e1;
  color: #94a3b8;
  cursor: not-allowed;
}

.btn-loading-text {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.btn-spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-top-color: #ffffff;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}

/* MODAL ÉXITO */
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

.modal-success {
  max-width: 520px;
  background: #ffffff;
  border-radius: 8px;
  padding: 2rem;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1rem;
}

.success-icon-box {
  width: 64px;
  height: 64px;
  background: #dcfce7;
  color: #16a34a;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.success-icon-box svg {
  width: 36px;
  height: 36px;
}

.success-title {
  font-size: 1.35rem;
  font-weight: 800;
  color: #0b1c30;
}

.success-desc {
  font-size: 0.9rem;
  color: #64748b;
  line-height: 1.5;
}

.status-badge-highlight {
  background: #fef3c7;
  color: #b45309;
  border: 1px solid #fde68a;
  padding: 0.35rem 1rem;
  border-radius: 20px;
  font-size: 0.82rem;
  font-weight: 800;
  letter-spacing: 0.04em;
}

.receipt-box {
  width: 100%;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 0.85rem 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  font-size: 0.85rem;
}

.receipt-row {
  display: flex;
  justify-content: space-between;
}

.receipt-row span {
  color: #64748b;
}

.receipt-row strong {
  color: #0f172a;
}

.next-steps-hint {
  font-size: 0.8rem;
  color: #64748b;
  line-height: 1.4;
}

.success-actions {
  width: 100%;
  margin-top: 0.5rem;
}

.btn-primary {
  width: 100%;
  background: #c20e1a;
  color: #ffffff;
  border: none;
  padding: 0.75rem 1.5rem;
  border-radius: 6px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-primary:hover {
  background: #9b1d1c;
}

/* AVISO YA INSCRITO EN FORMULARIO */
.already-enrolled-form-card {
  background: #ffffff;
  border: 1px solid #bbf7d0;
  border-left: 6px solid #16a34a;
  border-radius: 8px;
  padding: 2.5rem 2rem;
  display: flex;
  gap: 1.5rem;
  align-items: flex-start;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.aefc-icon {
  width: 48px;
  height: 48px;
  background: #dcfce7;
  color: #16a34a;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.aefc-icon svg {
  width: 24px;
  height: 24px;
}

.aefc-body {
  flex: 1;
}

.aefc-title {
  font-size: 1.35rem;
  font-weight: 800;
  color: #0b1c30;
  margin: 0 0 0.5rem;
}

.aefc-text {
  font-size: 0.95rem;
  color: #334155;
  margin: 0 0 1rem;
  line-height: 1.5;
}

.aefc-status-row {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  margin-bottom: 0.75rem;
}

.aefc-label {
  font-size: 0.85rem;
  font-weight: 600;
  color: #64748b;
}

.aefc-chip {
  background: #dcfce7;
  color: #15803d;
  font-weight: 800;
  font-size: 0.82rem;
  padding: 0.25rem 0.75rem;
  border-radius: 9999px;
  letter-spacing: 0.3px;
}

.aefc-subhint {
  font-size: 0.85rem;
  color: #64748b;
  margin: 0 0 1.5rem;
  line-height: 1.4;
}

.aefc-actions {
  display: flex;
  gap: 1rem;
  flex-wrap: wrap;
}

.aefc-actions .btn-primary {
  width: auto;
  padding: 0.65rem 1.25rem;
}

.btn-secondary {
  background: #f1f5f9;
  color: #334155;
  border: 1px solid #cbd5e1;
  padding: 0.65rem 1.25rem;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-secondary:hover {
  background: #e2e8f0;
}
</style>
