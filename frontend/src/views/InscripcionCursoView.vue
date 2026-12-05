<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useSoporteStore } from '../stores/soporte'
import apiClient from '../services/api'
import AppPublicHeader from '../components/layout/AppPublicHeader.vue'
import AppPublicFooter from '../components/layout/AppPublicFooter.vue'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const soporteStore = useSoporteStore()

const documentoUsuario = computed(() => {
  const u = authStore.user || {}
  const doc =
    u.aspirante?.numero_documento ||
    u.monitor?.numero_documento ||
    u.administrador?.numero_documento ||
    u.numero_documento
  const tipo = u.aspirante?.tipo_documento?.codigo || u.aspirante?.tipo_documento?.nombre || ''
  if (!doc) return 'No registrado'
  return tipo ? `${tipo} ${doc}` : doc
})

const ofertaId = route.params.ofertaId
const oferta = ref(null)
const plantillas = ref([])
const cargando = ref(true)
const enviando = ref(false)
const errorCarga = ref('')
const errorEnvio = ref('')
const inscripcionExistente = ref(null)

// Catálogos institucionales y descuentos por rol
const catalogoDescuentos = ref([])
const catalogoTiposAspirante = ref([])

// Modalidad de pago y selección de cuotas
const modalidadPago = ref('contado')
const numeroCuotas = ref(2)

// Control automático de menor de edad según fecha de nacimiento del aspirante
const esMenorEdad = computed(() => {
  const fn = authStore.user?.aspirante?.fecha_nacimiento
  if (!fn) return false
  const nacimiento = new Date(fn)
  if (isNaN(nacimiento.getTime())) return false
  const hoy = new Date()
  let edad = hoy.getFullYear() - nacimiento.getFullYear()
  const m = hoy.getMonth() - nacimiento.getMonth()
  if (m < 0 || (m === 0 && hoy.getDate() < nacimiento.getDate())) {
    edad--
  }
  return edad < 18
})

const esCursoPreicfes = computed(() => {
  const cat = (oferta.value?.categoria?.nombre || oferta.value?.nombre || '').toLowerCase()
  return cat.includes('preicfes')
})

const plantillasVisibles = computed(() => {
  return plantillas.value
    .filter((plt) => {
      if (plt.tipo_soporte === 'ficha_inscripcion_preicfes') return esCursoPreicfes.value
      if (plt.tipo_soporte === 'ficha_inscripcion') return !esCursoPreicfes.value
      if (plt.solo_menor_edad && !esMenorEdad.value) return false
      return true
    })
    .sort((a, b) => (a.tipo_soporte === 'link_prl' ? 1 : 0) - (b.tipo_soporte === 'link_prl' ? 1 : 0))
})
const aceptoTerminos = ref(false)

// Archivos seleccionados y errores individuales
const archivos = reactive({
  documento_identidad: null,
  ficha_inscripcion: null,
  comprobante_pago: null,
  consentimiento_informado: null,
  tabulado_universitario: null,
  diploma_acta_grado: null,
})

const erroresArchivos = reactive({
  documento_identidad: '',
  ficha_inscripcion: '',
  comprobante_pago: '',
  consentimiento_informado: '',
  tabulado_universitario: '',
  diploma_acta_grado: '',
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
    oferta.value = resOferta.data?.data || resOferta.data?.oferta || resOferta.data

    const estadoId = Number(oferta.value?.estado_oferta_id ?? 1)
    let fechaVencida = false
    if (oferta.value?.fecha_cierre_inscripciones) {
      const limpia = String(oferta.value.fecha_cierre_inscripciones).split('T')[0]
      const [y, m, d] = limpia.split('-').map(Number)
      if (!isNaN(y) && !isNaN(m) && !isNaN(d)) {
        const hoy = new Date()
        hoy.setHours(0, 0, 0, 0)
        const cierre = new Date(y, m - 1, d)
        cierre.setHours(0, 0, 0, 0)
        fechaVencida = cierre < hoy
      }
    }
    if (estadoId !== 1 || fechaVencida) {
      errorCarga.value = 'Las inscripciones para este programa académico no están abiertas o han finalizado.'
      cargando.value = false
      return
    }

    // Cargar información de contacto y soporte dinámica + refrescar usuario
    if (!soporteStore.infoSoporte.actualizado_en) {
      soporteStore.cargarConfiguracionSoporte()
    }
    if (authStore.isAuthenticated) {
      authStore.refrescarUsuario()
    }

    // 2. Cargar catálogos y plantillas de documentos activas
    try {
      const [resCat, resPlantillas] = await Promise.all([
        apiClient.get('/catalogos'),
        apiClient.get('/plantillas-documentos')
      ])
      catalogoDescuentos.value = resCat.data.descuentos || []
      catalogoTiposAspirante.value = resCat.data.tipos_aspirantes || []
      plantillas.value = resPlantillas.data.data || []
    } catch {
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

// Cálculo y Rol de Aspirante para Liquidación y Descuento Institucional
const tipoAspiranteUsuario = computed(() => {
  const asp = authStore.user?.aspirante
  if (!asp) return 'Estudiante Activo Univalle'
  if (asp.tipo_aspirante?.nombre) return asp.tipo_aspirante.nombre
  if (asp.tipo_aspirante_id && catalogoTiposAspirante.value.length) {
    const t = catalogoTiposAspirante.value.find(item => item.tipo_aspirante_id === asp.tipo_aspirante_id)
    if (t) return t.nombre
  }
  return 'Estudiante Activo Univalle'
})

const descuentoAplicable = computed(() => {
  const asp = authStore.user?.aspirante
  const tipoId = asp?.tipo_aspirante_id || 1
  if (!catalogoDescuentos.value.length) {
    return { porcentaje: 20.0, nombre: 'Descuento Estudiante Activo Univalle' }
  }
  const match = catalogoDescuentos.value.find(d => Number(d.tipo_aspirante_id) === Number(tipoId) && d.activo)
  return match || { porcentaje: 0.0, nombre: 'Tarifa Plena Comunidad General' }
})

const liquidacionCalculada = computed(() => {
  const base = Number(oferta.value?.precio_base || 0)
  const pct = Number(descuentoAplicable.value?.porcentaje || 0)
  const ahorro = Math.round(base * (pct / 100))
  const total = Math.max(0, base - ahorro)

  const permiteCuotas = Boolean(oferta.value?.permite_cuotas)
  const numCuot = (permiteCuotas && modalidadPago.value === 'cuotas') ? Number(numeroCuotas.value || 2) : 1
  const valorCuota = Math.round(total / numCuot)

  return {
    precioBase: base,
    porcentajeDescuento: pct,
    valorDescuento: ahorro,
    totalAPagar: total,
    numeroCuotas: numCuot,
    valorPorCuota: valorCuota,
    permiteCuotas,
  }
})

const esEstudianteActivo = computed(() => (tipoAspiranteUsuario.value || '').toLowerCase().includes('estudiante'))
const esEgresado = computed(() => (tipoAspiranteUsuario.value || '').toLowerCase().includes('egresado'))

// Validar formulario completo antes de enviar
const formularioValido = computed(() => {
  if (!archivos.documento_identidad) return false
  if (!archivos.ficha_inscripcion) return false
  if (!archivos.comprobante_pago) return false
  if (esMenorEdad.value && !archivos.consentimiento_informado) return false
  if (esEstudianteActivo.value && !archivos.tabulado_universitario) return false
  if (esEgresado.value && !archivos.diploma_acta_grado) return false
  if (!aceptoTerminos.value) return false
  return true
})

// Enviar formulario a la API
const modalRolAdminVisible = ref(false)

async function enviarInscripcion() {
  errorEnvio.value = ''

  if (!authStore.isAuthenticated) {
    router.push({
      path: '/login',
      query: { redirect: `/inscripcion/${ofertaId}` }
    })
    return
  }

  if (authStore.isAdmin) {
    modalRolAdminVisible.value = true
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
    formData.append('modalidad_pago', liquidacionCalculada.value.permiteCuotas && modalidadPago.value === 'cuotas' ? 'cuotas' : 'contado')
    if (liquidacionCalculada.value.permiteCuotas && modalidadPago.value === 'cuotas') {
      formData.append('numero_cuotas', Number(numeroCuotas.value || 2))
    }
    formData.append('documento_identidad', archivos.documento_identidad)
    formData.append('ficha_inscripcion', archivos.ficha_inscripcion)
    formData.append('comprobante_pago', archivos.comprobante_pago)

    if (esMenorEdad.value && archivos.consentimiento_informado) {
      formData.append('consentimiento_informado', archivos.consentimiento_informado)
    }
    if (esEstudianteActivo.value && archivos.tabulado_universitario) {
      formData.append('tabulado_universitario', archivos.tabulado_universitario)
    }
    if (esEgresado.value && archivos.diploma_acta_grado) {
      formData.append('diploma_acta_grado', archivos.diploma_acta_grado)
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
        'Ocurrió un error al procesar tu inscripción y registrar los documentos de soporte. Por favor intenta de nuevo.'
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
        <router-link to="/" class="bc-link">Oferta Educación Continua</router-link>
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
                {{ oferta?.modalidad === 'Virtual' ? 'VIRTUAL (PAT)' : (oferta?.modalidad || 'Presencial').toUpperCase() }}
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
              <span class="aspirante-detail">Doc: {{ documentoUsuario }}</span>
            </div>

            <!-- Ayuda -->
            <div class="support-hint-box">
              <strong>¿Tienes dudas con el proceso?</strong>
              <p>Comunícate con la Coordinación de Educación Continua al correo: <code>{{ soporteStore.infoSoporte.correo_soporte }}</code></p>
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
              <template v-if="plantillasVisibles.length > 0">
                <template v-for="plt in plantillasVisibles" :key="plt.plantilla_documento_id">
                  <p
                    v-if="plt.tipo_soporte === 'link_prl'"
                    style="font-size: 0.85rem; color: #475569; margin: 12px 0 4px; font-weight: 500;"
                  >
                    Si ya leíste el instructivo de pago, puedes ir a realizar tu pago en línea:
                  </p>
                  <div class="template-item">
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
                    v-if="plt.tipo_soporte === 'link_prl'"
                    :href="plt.url_archivo || plt.url_drive_vista"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn-download-tpl"
                    title="Ir al Portal de Pago en Línea de la Universidad del Valle"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                      <polyline points="15 3 21 3 21 9" />
                      <line x1="10" y1="14" x2="21" y2="3" />
                    </svg>
                    <span>Pagar aquí</span>
                  </a>
                  <a
                    v-else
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

          <!-- PASO 2: LIQUIDACIÓN FINANCIERA & MODALIDAD DE PAGO -->
          <div class="step-card">
            <div class="step-header">
              <span class="step-number">2</span>
              <div>
                <h3 class="step-title">Liquidación Financiera & Beneficio Institucional</h3>
                <p class="step-sub">
                  El sistema detecta automáticamente tu condición institucional para otorgarte el descuento oficial de la Universidad del Valle.
                </p>
              </div>
            </div>

            <div class="liquidacion-summary-box">
              <div class="rol-aspirante-header">
                <div class="rol-info">
                  <span class="rol-tag-title">Rol Institucional Aplicado:</span>
                  <strong class="rol-tag-nombre">{{ tipoAspiranteUsuario }}</strong>
                </div>
                <div class="descuento-pill" :class="liquidacionCalculada.porcentajeDescuento > 0 ? 'pill-descuento' : 'pill-tarifa-plena'">
                  <span v-if="liquidacionCalculada.porcentajeDescuento > 0">
                    {{ liquidacionCalculada.porcentajeDescuento }}% Descuento Aplicado
                  </span>
                  <span v-else>
                    Tarifa Plena
                  </span>
                </div>
              </div>

              <!-- DESGLOSE DE VALORES -->
              <div class="tarifas-desglose-grid">
                <div class="tarifa-col">
                  <span class="tarifa-lbl">Precio Base del Programa</span>
                  <strong class="tarifa-num">{{ formatearPrecio(liquidacionCalculada.precioBase) }}</strong>
                </div>
                <div v-if="liquidacionCalculada.porcentajeDescuento > 0" class="tarifa-col ahorro-col">
                  <span class="tarifa-lbl">Descuento Otorgado (-{{ liquidacionCalculada.porcentajeDescuento }}%)</span>
                  <strong class="tarifa-num ahorro-num">- {{ formatearPrecio(liquidacionCalculada.valorDescuento) }}</strong>
                </div>
                <div class="tarifa-col total-col">
                  <span class="tarifa-lbl">Total Neto a Pagar</span>
                  <strong class="tarifa-num total-num">{{ formatearPrecio(liquidacionCalculada.totalAPagar) }}</strong>
                </div>
              </div>

              <!-- MODALIDAD DE FINANCIACIÓN EN CUOTAS SI ESTÁ HABILITADA -->
              <div v-if="liquidacionCalculada.permiteCuotas" class="financiacion-section">
                <div class="financiacion-header">
                  <svg class="financiacion-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="2" y="5" width="20" height="14" rx="2" />
                    <line x1="2" y1="10" x2="22" y2="10" />
                  </svg>
                  <div>
                    <span class="financiacion-title">Modalidad de Pago Seleccionada</span>
                    <p class="financiacion-sub">Puedes optar por pago único de contado o diferir en cuotas mensuales sin intereses.</p>
                  </div>
                </div>

                <div class="modalidad-cards-grid">
                  <label class="modalidad-card" :class="{ 'card-active': modalidadPago === 'contado' }">
                    <input type="radio" value="contado" v-model="modalidadPago" class="radio-oculto" />
                    <div class="modalidad-card-body">
                      <span class="m-card-title">Pago Total de Contado</span>
                      <strong class="m-card-price">{{ formatearPrecio(liquidacionCalculada.totalAPagar) }}</strong>
                      <span class="m-card-hint">1 solo pago para legalizar tu inscripción</span>
                    </div>
                  </label>

                  <label class="modalidad-card" :class="{ 'card-active': modalidadPago === 'cuotas' }">
                    <input type="radio" value="cuotas" v-model="modalidadPago" class="radio-oculto" />
                    <div class="modalidad-card-body">
                      <span class="m-card-title">Financiación en Cuotas</span>
                      <strong class="m-card-price">Hasta {{ oferta?.max_cuotas || 2 }} Cuotas</strong>
                      <span class="m-card-hint">Divide tu pago a lo largo del periodo académico</span>
                    </div>
                  </label>
                </div>

                <!-- SELECTOR DE NÚMERO DE CUOTAS Y CRONOGRAMA -->
                <div v-if="modalidadPago === 'cuotas'" class="cuotas-timeline-wrapper">
                  <div class="cuotas-num-selector">
                    <label class="field-label-sm">Selecciona el número de cuotas:</label>
                    <div class="cuotas-buttons-group">
                      <button
                        v-for="n in (oferta?.max_cuotas || 2)"
                        :key="n"
                        v-show="n >= 2"
                        type="button"
                        class="btn-cuota-num"
                        :class="{ 'btn-cuota-active': numeroCuotas === n }"
                        @click="numeroCuotas = n"
                      >
                        {{ n }} Cuotas
                      </button>
                    </div>
                  </div>

                  <div class="cuotas-cards-timeline">
                    <div class="cuota-card-item cuota-actual">
                      <span class="c-badge">Cuota #1 (Pago Inicial)</span>
                      <strong class="c-monto">{{ formatearPrecio(liquidacionCalculada.valorPorCuota) }}</strong>
                      <p class="c-desc">Pagas ahora y adjuntas el comprobante en el paso siguiente para formalizar tu inscripción.</p>
                    </div>
                    <div v-for="c in (numeroCuotas - 1)" :key="c" class="cuota-card-item cuota-futura">
                      <span class="c-badge c-badge-futura">Cuota #{{ c + 1 }}</span>
                      <strong class="c-monto">{{ formatearPrecio(liquidacionCalculada.valorPorCuota) }}</strong>
                      <p class="c-desc">La pagarás durante el transcurso del curso desde tu panel de usuario.</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- PASO 3: ADJUNTAR ARCHIVOS -->
          <div class="step-card">
            <div class="step-header">
              <span class="step-number">3</span>
              <div>
                <h3 class="step-title">Carga de Documentos Adjuntos</h3>
                <p class="step-sub">
                  Adjunta cada uno de los archivos solicitados en formato <strong>PDF, JPG o PNG</strong>.
                  <span class="text-important">El tamaño de cada archivo no debe superar los 2 MB.</span>
                </p>
              </div>
            </div>

            <!-- AVISO AUTOMÁTICO MENOR DE EDAD -->
            <div v-if="esMenorEdad" class="minor-toggle-box">
              <div class="toggle-label-wrap">
                <span class="toggle-title">Aspirante menor de 18 años detectado automáticamente</span>
                <span class="toggle-desc">
                  Según tu fecha de nacimiento registrada, es obligatorio adjuntar el <strong>Consentimiento Informado</strong> firmado por tu acudiente.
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
                  <button type="button" class="btn-remove-file" @click="eliminarArchivo('documento_identidad')" title="Quitar archivo" aria-label="Quitar archivo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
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
                  <button type="button" class="btn-remove-file" @click="eliminarArchivo('ficha_inscripcion')" title="Quitar archivo" aria-label="Quitar archivo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                  </button>
                </div>

                <span v-if="erroresArchivos.ficha_inscripcion" class="error-msg">
                  {{ erroresArchivos.ficha_inscripcion }}
                </span>
              </div>

              <!-- CAMPO 3: COMPROBANTE DE PAGO -->
              <div class="upload-field-card" :class="{ 'has-file': !!archivos.comprobante_pago, 'has-error': !!erroresArchivos.comprobante_pago }">
                <div class="field-label-row">
                  <span class="field-title">
                    3. Comprobante de Pago
                    <span class="cuota-pago-tag">
                      {{ liquidacionCalculada.permiteCuotas && modalidadPago === 'cuotas' ? '(Cuota #1: ' + formatearPrecio(liquidacionCalculada.valorPorCuota) + ')' : '(Valor Total: ' + formatearPrecio(liquidacionCalculada.totalAPagar) + ')' }}
                    </span>
                  </span>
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
                  <button type="button" class="btn-remove-file" @click="eliminarArchivo('comprobante_pago')" title="Quitar archivo" aria-label="Quitar archivo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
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
                  <button type="button" class="btn-remove-file" @click="eliminarArchivo('consentimiento_informado')" title="Quitar archivo" aria-label="Quitar archivo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                  </button>
                </div>

                <span v-if="erroresArchivos.consentimiento_informado" class="error-msg">
                  {{ erroresArchivos.consentimiento_informado }}
                </span>
              </div>

              <!-- CAMPO 5: TABULADO UNIVERSITARIO (CONDICIONAL ESTUDIANTE ACTIVO) -->
              <div
                v-if="esEstudianteActivo"
                class="upload-field-card"
                :class="{ 'has-file': !!archivos.tabulado_universitario, 'has-error': !!erroresArchivos.tabulado_universitario }"
              >
                <div class="field-label-row">
                  <span class="field-title">Tabulado Universitario (PDF)</span>
                  <span class="req-tag">* Obligatorio (Estudiante Activo)</span>
                </div>
                <span class="field-hint">Documento PDF del tabulado académico del semestre actual que estás cursando. Máx. 2 MB.</span>

                <div v-if="!archivos.tabulado_universitario" class="dropzone-area">
                  <input
                    type="file"
                    id="file-tabulado"
                    class="file-input-hidden"
                    accept=".pdf,application/pdf"
                    @change="seleccionarArchivo($event, 'tabulado_universitario')"
                  />
                  <label for="file-tabulado" class="dropzone-label">
                    <svg class="upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                      <polyline points="17 8 12 3 7 8" />
                      <line x1="12" y1="3" x2="12" y2="15" />
                    </svg>
                    <span class="dropzone-text">Seleccionar tabulado universitario (PDF)</span>
                    <span class="dropzone-sub">Solo PDF · Máx. 2 MB</span>
                  </label>
                </div>

                <div v-else class="file-loaded-box">
                  <div class="file-meta">
                    <svg class="file-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                      <polyline points="14 2 14 8 20 8" />
                    </svg>
                    <div class="file-details">
                      <strong class="file-name">{{ archivos.tabulado_universitario.name }}</strong>
                      <span class="file-size">{{ formatearTamanio(archivos.tabulado_universitario.size) }}</span>
                    </div>
                  </div>
                  <button type="button" class="btn-remove-file" @click="eliminarArchivo('tabulado_universitario')" title="Quitar archivo" aria-label="Quitar archivo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                  </button>
                </div>

                <span v-if="erroresArchivos.tabulado_universitario" class="error-msg">
                  {{ erroresArchivos.tabulado_universitario }}
                </span>
              </div>

              <!-- CAMPO 6: COPIA DEL DIPLOMA O ACTA DE GRADO (CONDICIONAL EGRESADO) -->
              <div
                v-if="esEgresado"
                class="upload-field-card"
                :class="{ 'has-file': !!archivos.diploma_acta_grado, 'has-error': !!erroresArchivos.diploma_acta_grado }"
              >
                <div class="field-label-row">
                  <span class="field-title">Copia del Diploma o Acta de Grado</span>
                  <span class="req-tag">* Obligatorio (Egresado)</span>
                </div>
                <span class="field-hint">Copia legible del diploma de grado o acta de grado institucional. Máx. 2 MB.</span>

                <div v-if="!archivos.diploma_acta_grado" class="dropzone-area">
                  <input
                    type="file"
                    id="file-diploma"
                    class="file-input-hidden"
                    accept=".pdf,.jpg,.jpeg,.png"
                    @change="seleccionarArchivo($event, 'diploma_acta_grado')"
                  />
                  <label for="file-diploma" class="dropzone-label">
                    <svg class="upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                      <polyline points="17 8 12 3 7 8" />
                      <line x1="12" y1="3" x2="12" y2="15" />
                    </svg>
                    <span class="dropzone-text">Seleccionar diploma o acta de grado</span>
                    <span class="dropzone-sub">PDF o Imagen · Máx. 2 MB</span>
                  </label>
                </div>

                <div v-else class="file-loaded-box">
                  <div class="file-meta">
                    <svg class="file-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                      <polyline points="14 2 14 8 20 8" />
                    </svg>
                    <div class="file-details">
                      <strong class="file-name">{{ archivos.diploma_acta_grado.name }}</strong>
                      <span class="file-size">{{ formatearTamanio(archivos.diploma_acta_grado.size) }}</span>
                    </div>
                  </div>
                  <button type="button" class="btn-remove-file" @click="eliminarArchivo('diploma_acta_grado')" title="Quitar archivo" aria-label="Quitar archivo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                  </button>
                </div>

                <span v-if="erroresArchivos.diploma_acta_grado" class="error-msg">
                  {{ erroresArchivos.diploma_acta_grado }}
                </span>
              </div>
            </div>
          </div>

          <!-- PASO 4: TÉRMINOS Y ENVÍO -->
          <div class="step-card submit-card">
            <div class="terms-box">
              <label class="terms-label">
                <input type="checkbox" v-model="aceptoTerminos" />
                <span>
                  Declaro que la información suministrada y los documentos adjuntos son verídicos, auténticos y corresponden a los requisitos institucionales de la Universidad del Valle Seccional Palmira, y autorizo el tratamiento de mis datos personales conforme a la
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
                  Procesando y cargando documentos...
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
          Tus documentos han sido recibidos y registrados con seguridad en la plataforma.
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
            Volver a la Oferta Educación Continua
          </button>
        </div>
      </div>
    </div>

    <!-- MODAL DE RESTRICCIÓN PARA ROL ADMINISTRADOR (DOBLE CLIC PARA SALIR, FONDO LEGIBLE) -->
    <div
      v-if="modalRolAdminVisible"
      class="admin-block-backdrop"
      @dblclick.self="modalRolAdminVisible = false"
    >
      <div class="admin-block-card" role="dialog" aria-modal="true" aria-labelledby="admin-block-title">
        <header class="admin-block-header">
          <div class="admin-block-title-wrap">
            <span class="admin-block-chip">Restricción de Rol</span>
            <h3 id="admin-block-title" class="admin-block-title">No puedes inscribirte con este rol</h3>
          </div>
          <button
            type="button"
            class="admin-block-close"
            @click="modalRolAdminVisible = false"
            aria-label="Cerrar"
          >
            &times;
          </button>
        </header>

        <div class="admin-block-body">
          <div class="admin-block-icon-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" />
              <line x1="12" y1="8" x2="12" y2="12" />
              <line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
          </div>
          <p class="admin-block-text">
            Tu sesión actual corresponde a una cuenta con rol <strong>Administrador</strong>. Puedes visualizar el flujo de inscripción, pero no es posible enviar solicitudes de matrícula desde este perfil.
          </p>
          <p class="admin-block-hint">
            Si deseas inscribirte a un programa académico, inicia sesión con una cuenta de tipo <strong>Aspirante</strong>. (Haz doble clic fuera de este cuadro para cerrarlo).
          </p>
        </div>

        <footer class="admin-block-footer">
          <button type="button" class="btn-primary" @click="modalRolAdminVisible = false">
            Entendido
          </button>
        </footer>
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
  box-sizing: border-box;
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
  width: 28px;
  height: 28px;
  padding: 0;
  line-height: 1;
  flex-shrink: 0;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-remove-file svg {
  width: 14px;
  height: 14px;
  display: block;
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

/* Liquidación y Descuentos Institucionales */
.liquidacion-summary-box {
  background: #F8FAFC;
  border: 1px solid #E2E8F0;
  border-radius: 12px;
  padding: 1.5rem;
}

.rol-aspirante-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding-bottom: 1.25rem;
  border-bottom: 1px solid #E2E8F0;
  flex-wrap: wrap;
}

.rol-info {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.rol-tag-title {
  font-size: 0.8rem;
  color: #64748B;
  text-transform: uppercase;
  font-weight: 600;
  letter-spacing: 0.5px;
}

.rol-tag-nombre {
  font-size: 1.15rem;
  color: #0F172A;
  font-weight: 800;
}

.descuento-pill {
  font-size: 0.85rem;
  font-weight: 700;
  padding: 0.35rem 0.85rem;
  border-radius: 9999px;
  display: inline-flex;
  align-items: center;
}

.pill-descuento {
  background: #DCFCE7;
  color: #15803D;
  border: 1px solid #86EFAC;
}

.pill-tarifa-plena {
  background: #F1F5F9;
  color: #475569;
  border: 1px solid #CBD5E1;
}

.tarifas-desglose-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 1rem;
  padding: 1.25rem 0;
  border-bottom: 1px dashed #CBD5E1;
}

.tarifa-col {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 8px;
  padding: 1rem;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.tarifa-lbl {
  font-size: 0.75rem;
  color: #64748B;
  text-transform: uppercase;
  font-weight: 600;
}

.tarifa-num {
  font-size: 1.15rem;
  color: #1E293B;
  font-weight: 700;
}

.ahorro-col {
  background: #F0FDF4;
  border-color: #BBF7D0;
}

.ahorro-num {
  color: #16A34A;
}

.total-col {
  background: #FEF2F2;
  border-color: #FECACA;
}

.total-num {
  color: #B91C1C;
  font-size: 1.3rem;
  font-weight: 800;
}

/* Financiación en Cuotas */
.financiacion-section {
  padding-top: 1.25rem;
}

.financiacion-header {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 1rem;
}

.financiacion-icon {
  width: 24px;
  height: 24px;
  color: #B91C1C;
  flex-shrink: 0;
  margin-top: 2px;
}

.financiacion-title {
  font-size: 1rem;
  font-weight: 700;
  color: #0F172A;
  display: block;
}

.financiacion-sub {
  font-size: 0.85rem;
  color: #64748B;
  margin: 2px 0 0;
}

.modalidad-cards-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
  margin-bottom: 1.25rem;
}

.modalidad-card {
  position: relative;
  background: #FFFFFF;
  border: 2px solid #E2E8F0;
  border-radius: 10px;
  padding: 1rem;
  cursor: pointer;
  transition: all 0.2s ease;
  display: block;
}

.modalidad-card:hover {
  border-color: #CBD5E1;
}

.modalidad-card.card-active {
  border-color: #B91C1C;
  background: #FFF5F5;
}

.radio-oculto {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.modalidad-card-body {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.m-card-title {
  font-size: 0.95rem;
  font-weight: 700;
  color: #1E293B;
}

.m-card-price {
  font-size: 1.1rem;
  color: #B91C1C;
  font-weight: 800;
}

.m-card-hint {
  font-size: 0.78rem;
  color: #64748B;
}

.cuotas-timeline-wrapper {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 10px;
  padding: 1.25rem;
}

.cuotas-num-selector {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid #F1F5F9;
  flex-wrap: wrap;
}

.field-label-sm {
  font-size: 0.85rem;
  font-weight: 700;
  color: #334155;
}

.cuotas-buttons-group {
  display: flex;
  gap: 8px;
}

.btn-cuota-num {
  background: #F1F5F9;
  color: #475569;
  border: 1px solid #CBD5E1;
  padding: 6px 14px;
  border-radius: 6px;
  font-weight: 700;
  font-size: 0.85rem;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-cuota-num.btn-cuota-active {
  background: #B91C1C;
  color: #FFFFFF;
  border-color: #B91C1C;
}

.cuotas-cards-timeline {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
  margin-top: 1rem;
}

.cuota-card-item {
  border-radius: 8px;
  padding: 0.85rem;
  border: 1px solid #E2E8F0;
  background: #FAFAFA;
}

.cuota-card-item.cuota-actual {
  background: #FEF2F2;
  border-color: #FCA5A5;
}

.c-badge {
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  color: #B91C1C;
  background: #FEE2E2;
  padding: 2px 8px;
  border-radius: 4px;
  display: inline-block;
}

.c-badge-futura {
  color: #475569;
  background: #E2E8F0;
}

.c-monto {
  display: block;
  font-size: 1.15rem;
  font-weight: 800;
  color: #0F172A;
  margin: 6px 0 4px;
}

.c-desc {
  font-size: 0.75rem;
  color: #64748B;
  margin: 0;
  line-height: 1.3;
}

.cuota-pago-tag {
  font-size: 0.8rem;
  color: #B91C1C;
  font-weight: 700;
  margin-left: 6px;
}

@media (max-width: 640px) {
  .inscripcion-main {
    padding: 1rem 0.85rem 2rem;
  }
  .breadcrumb-bar {
    flex-wrap: wrap;
    gap: 0.35rem;
    margin-bottom: 1rem;
    font-size: 0.8rem;
  }
  .inscripcion-content-grid {
    gap: 1.15rem;
  }
  .course-summary-card {
    padding: 1.15rem;
    gap: 1rem;
  }
  .summary-card-header {
    flex-wrap: wrap;
    gap: 0.5rem;
  }
  .meta-row {
    flex-wrap: wrap;
    gap: 0.25rem;
  }
  .step-card {
    padding: 1.1rem;
  }
  .step-header {
    gap: 0.75rem;
  }
  .step-title {
    font-size: 1rem;
  }
  .template-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.9rem;
  }
  .btn-download-tpl {
    width: 100%;
    justify-content: center;
  }
  .minor-toggle-box {
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.9rem;
  }
  .field-label-row {
    flex-wrap: wrap;
    gap: 0.35rem;
  }
  .upload-field-card {
    padding: 1rem;
  }
  .liquidacion-summary-box {
    padding: 1rem;
  }
  .tarifas-desglose-grid,
  .modalidad-cards-grid,
  .cuotas-cards-timeline {
    grid-template-columns: 1fr;
  }
  .cuotas-timeline-wrapper {
    padding: 1rem;
  }
  .submit-actions-bar {
    flex-direction: column-reverse;
    align-items: stretch;
    gap: 0.75rem;
  }
  .btn-cancel,
  .btn-submit-inscription {
    width: 100%;
    justify-content: center;
    text-align: center;
  }
  .already-enrolled-form-card {
    flex-direction: column;
    padding: 1.35rem 1.1rem;
    gap: 1rem;
  }
  .aefc-title {
    font-size: 1.15rem;
  }
  .aefc-actions {
    flex-direction: column;
    align-items: stretch;
  }
  .aefc-actions > button {
    width: 100%;
  }
  .modal-backdrop {
    padding: 0.75rem;
  }
  .modal-success {
    padding: 1.35rem 1.1rem;
  }
}
/* Modal Restricción Rol Administrador */
.admin-block-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(11, 28, 48, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1200;
  padding: 16px;
}

.admin-block-card {
  background: #ffffff;
  border-radius: 14px;
  width: 100%;
  max-width: 480px;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
  overflow: hidden;
}

.admin-block-header {
  padding: 18px 22px;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.admin-block-chip {
  display: inline-block;
  background: #fff2f4;
  color: #c20e1a;
  font-size: 11px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 6px;
  text-transform: uppercase;
}

.admin-block-title {
  margin: 4px 0 0;
  font-size: 17px;
  font-weight: 800;
  color: #0b1c30;
}

.admin-block-close {
  background: none;
  border: none;
  font-size: 24px;
  color: #64748b;
  cursor: pointer;
  width: 34px;
  height: 34px;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.admin-block-close:hover {
  background: #f1f5f9;
  color: #0b1c30;
}

.admin-block-body {
  padding: 20px 22px;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 12px;
}

.admin-block-icon-box {
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: #fef2f2;
  color: #c20e1a;
  display: flex;
  align-items: center;
  justify-content: center;
}

.admin-block-icon-box svg {
  width: 24px;
  height: 24px;
}

.admin-block-text {
  margin: 0;
  font-size: 13.5px;
  color: #1e293b;
  line-height: 1.5;
}

.admin-block-hint {
  margin: 0;
  font-size: 12.5px;
  color: #64748b;
  line-height: 1.45;
}

.admin-block-footer {
  padding: 14px 22px;
  border-top: 1px solid #e2e8f0;
  display: flex;
  justify-content: flex-end;
}
</style>
