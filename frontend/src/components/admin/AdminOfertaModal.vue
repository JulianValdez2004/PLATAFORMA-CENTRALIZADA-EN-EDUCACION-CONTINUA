<script setup>
import { reactive, computed, watch, onMounted, ref } from 'vue'
import apiClient from '../../services/api'
import { notificarCambio } from '../../services/realtime'

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  modo: {
    type: String,
    default: 'crear', // 'crear' | 'editar'
  },
  oferta: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['update:modelValue', 'cerrar', 'guardado'])

// Catálogos
const categorias = ref([])
const tiposInscripcion = ref([])
const periodosAcademicos = ref([])
const estadosOferta = ref([])
const docentes = ref([])
const catalogosCargados = ref(false)

const guardando = ref(false)
const errorModal = ref('')

// Formulario reactivo
const form = reactive({
  nombre: '',
  categoria_id: '',
  tipo_inscripcion_id: '',
  modalidad: 'Virtual',
  periodo_academico_id: '',
  docente_id: '',
  intensidad_horaria: 40,
  cupo_maximo: 30,
  precio_base_raw: 0,
  recaudacion_minima_raw: 0,
  precio_base_formatted: '',
  recaudacion_minima_formatted: '',
  fecha_apertura: '2026-02-01',
  fecha_cierre_inscripciones: '2026-04-30',
  fecha_inicio: '2026-05-10',
  fecha_fin: '2026-06-20',
  estado_oferta_id: 1,
  imagen_url: '',
  descripcion: '',
})

// Helpers monetarios
function formatMoney(num) {
  if (num === null || num === undefined || isNaN(num)) return '$ 0'
  return '$ ' + Math.round(Number(num)).toLocaleString('es-CO')
}

function parseMoney(str) {
  if (!str) return 0
  const clean = String(str).replace(/[^0-9]/g, '')
  return parseFloat(clean) || 0
}

function limpiarFecha(fechaStr) {
  if (!fechaStr) return ''
  return String(fechaStr).split('T')[0].split(' ')[0]
}

function onInputPrecioBase(e) {
  const num = parseMoney(e.target.value)
  form.precio_base_raw = num
  form.precio_base_formatted = num > 0 ? formatMoney(num) : ''
}

function onInputRecaudacionMinima(e) {
  const num = parseMoney(e.target.value)
  form.recaudacion_minima_raw = num
  form.recaudacion_minima_formatted = num > 0 ? formatMoney(num) : ''
}

function onInputSoloNumeros(e, campo) {
  const clean = e.target.value.replace(/[^0-9]/g, '')
  form[campo] = clean ? parseInt(clean, 10) : ''
}

// Cargar catálogos desde el backend
async function cargarCatalogos() {
  if (catalogosCargados.value) return
  try {
    const res = await apiClient.get('/catalogos')
    if (res.data) {
      categorias.value = res.data.categorias_ofertas || []
      tiposInscripcion.value = res.data.tipos_inscripcion || []
      periodosAcademicos.value = res.data.periodos_academicos || []
      estadosOferta.value = res.data.estados_oferta || []
      docentes.value = res.data.docentes || []
      catalogosCargados.value = true
    }
  } catch (err) {
    console.error('Error cargando catálogos en modal de oferta:', err)
  }
}

// Honorarios calculados del docente
const docenteSeleccionado = computed(() => {
  if (!form.docente_id) return null
  return docentes.value.find(d => Number(d.docente_id) === Number(form.docente_id)) || null
})

const costoHonorariosDocente = computed(() => {
  if (!docenteSeleccionado.value) return 0
  const valorHora = parseFloat(docenteSeleccionado.value.valor_hora_base) || 0
  const horas = parseInt(form.intensidad_horaria, 10) || 0
  return valorHora * horas
})

const gastoImprevistos = computed(() => {
  const cupoMax = parseInt(form.cupo_maximo, 10) || 0
  const precio = parseFloat(form.precio_base_raw) || 0
  return Math.round(cupoMax * precio * 0.05)
})

// Viabilidad financiera y cálculo de mínimo de inscritos
const viabilidad = computed(() => {
  const precio = form.precio_base_raw || 0
  const recMin = form.recaudacion_minima_raw || 0
  const cupoMax = parseInt(form.cupo_maximo, 10) || 0
  const honorarios = costoHonorariosDocente.value
  const imprevistos = gastoImprevistos.value
  const costoTotal = honorarios + imprevistos

  let minimoInscritos = 0
  if (precio > 0 && recMin > 0) {
    minimoInscritos = Math.ceil(recMin / precio)
  }

  const porcentajeCupo = cupoMax > 0 ? Math.round((minimoInscritos / cupoMax) * 100) : 0
  const superaCupo = cupoMax > 0 && minimoInscritos > cupoMax
  const menorQueDocente = costoTotal > 0 && recMin > 0 && recMin < costoTotal

  let esViable = true
  let alertaTexto = ''

  if (menorQueDocente) {
    esViable = false
    alertaTexto = `La recaudación mínima (${formatMoney(recMin)}) no cubre los costos operativos (${formatMoney(costoTotal)} = Docentes: ${formatMoney(honorarios)} + Imprevistos 5%: ${formatMoney(imprevistos)}).`
  } else if (superaCupo) {
    esViable = false
    alertaTexto = `El mínimo requerido (${minimoInscritos} inscritos) supera el cupo máximo ofertado (${cupoMax} cupos).`
  } else if (minimoInscritos <= 0 && recMin > 0) {
    esViable = false
    alertaTexto = 'Define un precio base válido para calcular el punto de equilibrio.'
  }

  return {
    minimoInscritos,
    porcentajeCupo,
    superaCupo,
    menorQueDocente,
    esViable,
    alertaTexto,
  }
})

// Inicializar formulario al abrir el modal
function poblarFormulario() {
  errorModal.value = ''
  if (props.modo === 'editar' && props.oferta) {
    const o = props.oferta
    form.nombre = o.nombre || ''
    form.categoria_id = o.categoria_id || ''
    form.tipo_inscripcion_id = o.tipo_inscripcion_id || ''
    form.modalidad = o.modalidad || 'Virtual'
    form.periodo_academico_id = o.periodo_academico_id || ''
    form.docente_id = (o.docentes && o.docentes[0]) ? o.docentes[0].docente_id : ''
    form.intensidad_horaria = o.intensidad_horaria || 40
    form.cupo_maximo = o.cupo_maximo || 30
    form.precio_base_raw = parseFloat(o.precio_base) || 0
    form.recaudacion_minima_raw = parseFloat(o.recaudacion_minima) || 0
    form.precio_base_formatted = form.precio_base_raw > 0 ? formatMoney(form.precio_base_raw) : ''
    form.recaudacion_minima_formatted = form.recaudacion_minima_raw > 0 ? formatMoney(form.recaudacion_minima_raw) : ''
    form.fecha_apertura = limpiarFecha(o.fecha_apertura) || '2026-02-01'
    form.fecha_cierre_inscripciones = limpiarFecha(o.fecha_cierre_inscripciones) || '2026-04-30'
    form.fecha_inicio = limpiarFecha(o.fecha_inicio) || '2026-05-10'
    form.fecha_fin = limpiarFecha(o.fecha_fin) || '2026-06-20'
    form.estado_oferta_id = o.estado_oferta_id || 1
    form.imagen_url = o.imagen_url || ''
    form.descripcion = o.descripcion || ''
  } else {
    form.nombre = ''
    form.categoria_id = ''
    form.tipo_inscripcion_id = ''
    form.modalidad = ''
    form.periodo_academico_id = ''
    form.docente_id = ''
    form.intensidad_horaria = ''
    form.cupo_maximo = ''
    form.precio_base_raw = 0
    form.recaudacion_minima_raw = 0
    form.precio_base_formatted = ''
    form.recaudacion_minima_formatted = ''
    form.fecha_apertura = ''
    form.fecha_cierre_inscripciones = ''
    form.fecha_inicio = ''
    form.fecha_fin = ''
    form.estado_oferta_id = ''
    form.imagen_url = ''
    form.descripcion = ''
  }
}

watch(
  () => props.modelValue,
  async (abierto) => {
    if (abierto) {
      await cargarCatalogos()
      poblarFormulario()
    }
  }
)

onMounted(() => {
  cargarCatalogos()
})

function cerrar() {
  emit('update:modelValue', false)
  emit('cerrar')
  errorModal.value = ''
}

function onOverlayDblClick(e) {
  if (e.target.classList.contains('modal-overlay')) {
    cerrar()
  }
}

async function guardarOferta() {
  errorModal.value = ''

  if (!form.nombre.trim()) {
    errorModal.value = 'El nombre del programa académico es obligatorio.'
    return
  }
  if (!form.categoria_id) {
    errorModal.value = 'Selecciona una categoría para el programa.'
    return
  }
  if (!form.tipo_inscripcion_id) {
    errorModal.value = 'Selecciona el tipo de inscripción (área de conocimiento).'
    return
  }
  if (!form.docente_id) {
    errorModal.value = 'Debes asignar un docente responsable para garantizar la viabilidad horaria.'
    return
  }
  if (!form.periodo_academico_id) {
    errorModal.value = 'Selecciona el periodo académico correspondiente.'
    return
  }
  if (!form.precio_base_raw || form.precio_base_raw <= 0) {
    errorModal.value = 'El precio base por participante debe ser mayor a cero.'
    return
  }
  if (!form.recaudacion_minima_raw || form.recaudacion_minima_raw <= 0) {
    errorModal.value = 'Ingresa el valor de recaudación mínima requerido.'
    return
  }
  if (!viabilidad.value.esViable) {
    errorModal.value = viabilidad.value.alertaTexto || 'Los parámetros de recaudación o cupo no son viables.'
    return
  }
  if (!form.fecha_apertura || !form.fecha_cierre_inscripciones || !form.fecha_inicio || !form.fecha_fin) {
    errorModal.value = 'Debes completar todas las fechas del cronograma académico.'
    return
  }

  const payload = {
    nombre: form.nombre.trim(),
    categoria_id: form.categoria_id,
    tipo_inscripcion_id: form.tipo_inscripcion_id,
    modalidad: form.modalidad,
    periodo_academico_id: form.periodo_academico_id,
    docente_id: form.docente_id,
    intensidad_horaria: form.intensidad_horaria,
    cupo_maximo: form.cupo_maximo,
    precio_base: form.precio_base_raw,
    recaudacion_minima: form.recaudacion_minima_raw,
    minimo_inscritos: viabilidad.value.minimoInscritos,
    fecha_apertura: form.fecha_apertura,
    fecha_cierre_inscripciones: form.fecha_cierre_inscripciones,
    fecha_inicio: form.fecha_inicio,
    fecha_fin: form.fecha_fin,
    estado_oferta_id: form.estado_oferta_id,
    imagen_url: form.imagen_url ? form.imagen_url.trim() : null,
    descripcion: form.descripcion ? form.descripcion.trim() : null,
  }

  guardando.value = true
  try {
    let res
    if (props.modo === 'editar' && props.oferta) {
      const id = props.oferta.oferta_academica_id
      res = await apiClient.put(`/admin/ofertas/${id}`, payload)
      notificarCambio('oferta_actualizada', { id })
    } else {
      res = await apiClient.post('/admin/ofertas', payload)
      notificarCambio('oferta_creada', { id: res.data?.data?.oferta_academica_id })
    }

    emit('guardado', res.data)
    cerrar()
  } catch (err) {
    console.error('Error guardando oferta académica:', err)
    if (err.response && err.response.data && err.response.data.errors) {
      const errs = err.response.data.errors
      const firstKey = Object.keys(errs)[0]
      errorModal.value = errs[firstKey][0]
    } else if (err.response && err.response.data && err.response.data.error) {
      errorModal.value = err.response.data.error
    } else {
      errorModal.value = 'Ocurrió un error inesperado al procesar la solicitud con el servidor.'
    }
  } finally {
    guardando.value = false
  }
}
</script>

<template>
  <div
    v-if="modelValue"
    class="modal-overlay"
    @dblclick.self="onOverlayDblClick"
  >
    <div class="modal-dialog" role="dialog" aria-modal="true">
      <!-- Header del Modal -->
      <div class="modal-header">
        <div class="header-icon-box">
          <svg class="icon-svg icon-lg" viewBox="0 0 24 24">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
            <path d="M6 12v5c3 3 9 3 12 0v-5" />
          </svg>
        </div>
        <div class="header-text-block">
          <h3 class="modal-title">
            {{ modo === 'crear' ? 'Registrar Nueva Oferta de Educación Continua' : 'Editar Oferta de Educación Continua' }}
          </h3>
          <p class="modal-subtitle">
            Parámetros curriculares, asignación docente y viabilidad financiera para la Seccional Palmira.
          </p>
        </div>
        <button
          type="button"
          class="modal-close-btn"
          title="Cerrar modal"
          @click="cerrar"
        >
          <svg class="icon-svg" viewBox="0 0 24 24">
            <line x1="18" x2="6" y1="6" y2="18" />
            <line x1="6" x2="18" y1="6" y2="18" />
          </svg>
        </button>
      </div>

      <!-- Banner de Error dentro del Modal -->
      <div v-if="errorModal" class="modal-error-banner" role="alert">
        <svg class="icon-svg icon-sm text-danger" viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="10" />
          <line x1="12" y1="8" x2="12" y2="12" />
          <line x1="12" y1="16" x2="12.01" y2="16" />
        </svg>
        <span>{{ errorModal }}</span>
      </div>

      <!-- Formulario en Dos Columnas -->
      <form class="modal-body-form" @submit.prevent="guardarOferta">
        <div class="modal-columns-grid">
          <!-- COLUMNA 1: INFORMACIÓN CURRICULAR Y DOCENTE -->
          <div class="form-column">
            <div class="column-header-tag">
              <svg class="icon-svg" viewBox="0 0 24 24">
                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
              </svg>
              <span>1. Información General y Docente</span>
            </div>

            <!-- Nombre del Programa -->
            <div class="form-field">
              <label class="field-label">
                Nombre del Programa <span class="required">*</span>
              </label>
              <input
                v-model="form.nombre"
                type="text"
                class="field-input"
                placeholder="Ej: Diplomado en Inteligencia Artificial Aplicada"
                required
              />
            </div>

            <!-- Categoría y Tipo de Inscripción -->
            <div class="form-row-2">
              <div class="form-field">
                <label class="field-label">Categoría <span class="required">*</span></label>
                <select v-model="form.categoria_id" class="field-select" required>
                  <option value="" disabled>Selecciona una categoría</option>
                  <option v-for="cat in categorias" :key="cat.categoria_id" :value="cat.categoria_id">
                    {{ cat.nombre }}
                  </option>
                </select>
              </div>

              <div class="form-field">
                <label class="field-label">Tipo Inscripción (Área) <span class="required">*</span></label>
                <select v-model="form.tipo_inscripcion_id" class="field-select" required>
                  <option value="" disabled>Selecciona un tipo de inscripción</option>
                  <option v-for="tipo in tiposInscripcion" :key="tipo.tipo_inscripcion_id" :value="tipo.tipo_inscripcion_id">
                    {{ tipo.nombre }}
                  </option>
                </select>
              </div>
            </div>

            <!-- Modalidad y Periodo Académico -->
            <div class="form-row-2">
              <div class="form-field">
                <label class="field-label">Modalidad <span class="required">*</span></label>
                <select v-model="form.modalidad" class="field-select" required>
                  <option value="" disabled>Selecciona una modalidad</option>
                  <option value="Virtual">Virtual (PAT)</option>
                  <option value="Presencial">Presencial</option>
                </select>
              </div>

              <div class="form-field">
                <label class="field-label">Periodo Académico <span class="required">*</span></label>
                <select v-model="form.periodo_academico_id" class="field-select" required>
                  <option value="" disabled>Selecciona un periodo académico</option>
                  <option v-for="per in periodosAcademicos" :key="per.periodo_academico_id" :value="per.periodo_academico_id">
                    {{ per.codigo || `${per.anio}-${per.periodo}` }}
                  </option>
                </select>
              </div>
            </div>

            <!-- Docente Responsable con Tarifa Horaria Base -->
            <div class="form-field">
              <label class="field-label">Docente Responsable <span class="required">*</span></label>
              <select v-model="form.docente_id" class="field-select" required>
                <option value="" disabled>Selecciona un docente registrado...</option>
                <option v-for="doc in docentes" :key="doc.docente_id" :value="doc.docente_id">
                  {{ doc.nombres_apellidos }} — {{ formatMoney(doc.valor_hora_base) }}/hora
                </option>
              </select>

              <!-- Previsualización de honorarios calculados del docente -->
              <div class="docente-cost-preview">
                <span class="preview-title">Honorarios Proyectados Docente:</span>
                <strong class="preview-amount">{{ formatMoney(costoHonorariosDocente) }} COP</strong>
              </div>
            </div>

            <!-- Intensidad Horaria y Cupo Máximo -->
            <div class="form-row-2">
              <div class="form-field">
                <label class="field-label">Intensidad Horaria (Horas) <span class="required">*</span></label>
                <input
                  :value="form.intensidad_horaria"
                  type="text"
                  class="field-input text-right"
                  maxlength="4"
                  required
                  @input="onInputSoloNumeros($event, 'intensidad_horaria')"
                />
              </div>

              <div class="form-field">
                <label class="field-label">Cupo Máximo de Cupos <span class="required">*</span></label>
                <input
                  :value="form.cupo_maximo"
                  type="text"
                  class="field-input text-right"
                  maxlength="4"
                  required
                  @input="onInputSoloNumeros($event, 'cupo_maximo')"
                />
              </div>
            </div>

            <!-- URL Imagen del Programa -->
            <div class="form-field">
              <label class="field-label">
                URL de Imagen del Curso <span class="optional-label">(Opcional)</span>
              </label>
              <div class="image-url-box">
                <div class="image-thumb-box">
                  <img
                    v-if="form.imagen_url && form.imagen_url.startsWith('http')"
                    :src="form.imagen_url"
                    alt="Miniatura"
                    class="image-thumb"
                    @error="form.imagen_url = ''"
                  />
                  <svg v-else class="icon-svg icon-sm text-muted" viewBox="0 0 24 24">
                    <rect width="18" height="18" x="3" y="3" rx="2" ry="2" />
                    <circle cx="9" cy="9" r="2" />
                    <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />
                  </svg>
                </div>
                <input
                  v-model="form.imagen_url"
                  type="url"
                  class="field-input"
                  placeholder="https://ejemplo.com/banner-curso.jpg"
                />
              </div>
            </div>

            <!-- Descripción y Objetivos -->
            <div class="form-field">
              <label class="field-label">Descripción & Alcance del Programa</label>
              <textarea
                v-model="form.descripcion"
                class="field-textarea"
                rows="3"
                placeholder="Describe brevemente el alcance del curso, público objetivo y competencias a certificar..."
              ></textarea>
            </div>
          </div>

          <!-- COLUMNA 2: VIABILIDAD FINANCIERA Y CRONOGRAMA -->
          <div class="form-column">
            <div class="column-header-tag">
              <svg class="icon-svg" viewBox="0 0 24 24">
                <line x1="12" x2="12" y1="2" y2="22" />
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
              </svg>
              <span>2. Viabilidad Financiera & Cronograma</span>
            </div>

            <!-- Precio Base y Recaudación Mínima (Formateados como Moneda) -->
            <div class="form-row-2">
              <div class="form-field">
                <label class="field-label">Precio Base (COP) <span class="required">*</span></label>
                <input
                  :value="form.precio_base_formatted"
                  type="text"
                  class="field-input text-right"
                  placeholder="$ 350.000"
                  required
                  @input="onInputPrecioBase"
                />
              </div>

              <div class="form-field">
                <label class="field-label">Recaudación Mínima (COP) <span class="required">*</span></label>
                <input
                  :value="form.recaudacion_minima_formatted"
                  type="text"
                  class="field-input text-right"
                  placeholder="$ 5.250.000"
                  required
                  @input="onInputRecaudacionMinima"
                />
              </div>
            </div>

            <!-- CAJA DE VIABILIDAD Y VALIDACIÓN DE CUPO MÁXIMO -->
            <div
              class="viabilidad-card"
              :class="{ 'inviable': !viabilidad.esViable }"
            >
              <div class="viabilidad-card-header">
                <span class="viabilidad-card-title">Análisis de Viabilidad & Punto de Equilibrio</span>
                <span
                  class="viabilidad-status-badge"
                  :class="viabilidad.esViable ? 'badge-viable' : 'badge-inviable'"
                >
                  <svg v-if="viabilidad.esViable" class="icon-svg icon-sm" viewBox="0 0 24 24">
                    <polyline points="20 6 9 17 4 12" />
                  </svg>
                  <svg v-else class="icon-svg icon-sm" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="15" x2="9" y1="9" y2="15" />
                    <line x1="9" x2="15" y1="9" y2="15" />
                  </svg>
                  <span>{{ viabilidad.esViable ? 'Viable' : 'Inviable' }}</span>
                </span>
              </div>

              <div class="viabilidad-stats-grid">
                <div class="viabilidad-stat-item">
                  <span class="stat-number">{{ viabilidad.minimoInscritos }}</span>
                  <span class="stat-label">Inscritos Mínimos Requeridos</span>
                </div>
                <div class="viabilidad-stat-item border-left">
                  <span
                    class="stat-number"
                    :class="{ 'text-danger': viabilidad.superaCupo }"
                  >
                    {{ viabilidad.porcentajeCupo }}%
                  </span>
                  <span class="stat-label">
                    Ocupación requerida ({{ viabilidad.minimoInscritos }} / {{ form.cupo_maximo || 0 }} cupos)
                  </span>
                </div>
              </div>

              <!-- Alerta Contextual de Inviabilidad -->
              <div v-if="viabilidad.alertaTexto" class="viabilidad-alert">
                <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
                  <circle cx="12" cy="12" r="10" />
                  <line x1="12" x2="12" y1="8" y2="12" />
                  <line x1="12" x2="12.01" y1="16" y2="16" />
                </svg>
                <span>{{ viabilidad.alertaTexto }}</span>
              </div>
            </div>

            <!-- Cronograma de Fechas -->
            <div class="cronograma-title">Fechas Oficiales del Programa</div>

            <div class="form-row-2">
              <div class="form-field">
                <label class="field-label">Apertura Inscripciones <span class="required">*</span></label>
                <input
                  v-model="form.fecha_apertura"
                  type="date"
                  class="field-input"
                  required
                />
              </div>

              <div class="form-field">
                <label class="field-label">Cierre Inscripciones <span class="required">*</span></label>
                <input
                  v-model="form.fecha_cierre_inscripciones"
                  type="date"
                  class="field-input"
                  :min="form.fecha_apertura"
                  required
                />
              </div>
            </div>

            <div class="form-row-2">
              <div class="form-field">
                <label class="field-label">Inicio de Clases <span class="required">*</span></label>
                <input
                  v-model="form.fecha_inicio"
                  type="date"
                  class="field-input"
                  :min="form.fecha_cierre_inscripciones"
                  required
                />
              </div>

              <div class="form-field">
                <label class="field-label">Finalización de Clases <span class="required">*</span></label>
                <input
                  v-model="form.fecha_fin"
                  type="date"
                  class="field-input"
                  :min="form.fecha_inicio"
                  required
                />
              </div>
            </div>

            <!-- Estado Inicial -->
            <div class="form-field">
              <label class="field-label">Estado de la Oferta <span class="required">*</span></label>
              <select v-model="form.estado_oferta_id" class="field-select" required>
                <option value="" disabled>Selecciona un estado</option>
                <option v-for="est in estadosOferta" :key="est.estado_oferta_id" :value="est.estado_oferta_id">
                  {{ est.nombre }}
                </option>
              </select>
            </div>
          </div>
        </div>

        <!-- Footer del Modal -->
        <div class="modal-footer">
          <div class="modal-footer-hint">
            <svg class="icon-svg icon-sm" viewBox="0 0 24 24">
              <circle cx="12" cy="12" r="10" />
              <line x1="12" x2="12" y1="16" y2="12" />
              <line x1="12" x2="12.01" y1="8" y2="8" />
            </svg>
            <span>Haz doble clic fuera del modal o presiona Cancelar para cerrar sin perder datos.</span>
          </div>

          <div class="modal-buttons-group">
            <button
              type="button"
              class="btn-secondary"
              :disabled="guardando"
              @click="cerrar"
            >
              Cancelar
            </button>

            <button
              type="submit"
              class="btn-primary"
              :disabled="guardando || !viabilidad.esViable"
              :title="!viabilidad.esViable ? 'No se puede guardar una oferta con parámetros financieramente inviables' : 'Guardar oferta académica'"
            >
              <svg v-if="!guardando" class="icon-svg" viewBox="0 0 24 24">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
                <polyline points="17 21 17 13 7 13 7 21" />
                <polyline points="7 3 7 8 15 8" />
              </svg>
              <div v-else class="spinner-mini"></div>
              <span>{{ guardando ? 'Guardando...' : (modo === 'crear' ? 'Guardar Oferta de Educación Continua' : 'Actualizar Oferta') }}</span>
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</template>

<style scoped>
/* MODAL: ESTILOS Y ANIMACIÓN */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background: rgba(15, 23, 42, 0.48);
  z-index: 10000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
}

.modal-dialog {
  background: #FFFFFF;
  width: 100%;
  max-width: 1040px;
  max-height: 94vh;
  border-radius: 16px;
  display: flex;
  flex-direction: column;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
  border: 1px solid #E2E8F0;
  animation: modalEnter 0.22s ease-out;
}

@keyframes modalEnter {
  from {
    opacity: 0;
    transform: translateY(14px) scale(0.98);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.modal-header {
  padding: 20px 28px;
  border-bottom: 1px solid #E2E8F0;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.header-icon-box {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  background: #FFF1F2;
  border: 1px solid #FECDD3;
  color: #C20E1A;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.header-text-block {
  flex: 1;
  margin-left: 14px;
}

.modal-title {
  font-size: 18px;
  font-weight: 800;
  color: #0F172A;
  letter-spacing: -0.3px;
  margin: 0;
}

.modal-subtitle {
  font-size: 13px;
  color: #64748B;
  margin: 2px 0 0 0;
}

.modal-close-btn {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  border: 1px solid #CBD5E1;
  background: #FFFFFF;
  color: #64748B;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.15s ease;
}

.modal-close-btn:hover {
  border-color: #C20E1A;
  color: #C20E1A;
  background: #FFF1F2;
}

.modal-error-banner {
  background: #FEF2F2;
  border-bottom: 1px solid #FECACA;
  padding: 10px 28px;
  display: flex;
  align-items: center;
  gap: 8px;
  color: #991B1B;
  font-size: 13px;
  font-weight: 600;
}

.modal-body-form {
  padding: 24px 28px;
  overflow-y: auto;
  flex: 1;
  display: flex;
  flex-direction: column;
}

.modal-columns-grid {
  display: grid;
  grid-template-columns: 1.12fr 1fr;
  gap: 28px;
}

.form-column {
  display: flex;
  flex-direction: column;
  gap: 15px;
}

.column-header-tag {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.6px;
  color: #C20E1A;
  padding-bottom: 6px;
  border-bottom: 2px solid #FFF1F2;
}

.form-field {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.form-row-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}

.field-label {
  font-size: 12px;
  font-weight: 700;
  color: #0F172A;
}

.required {
  color: #C20E1A;
}

.optional-label {
  font-weight: 400;
  color: #94A3B8;
}

.field-input,
.field-select,
.field-textarea {
  width: 100%;
  height: 40px;
  padding: 0 13px;
  border: 1.5px solid #CBD5E1;
  border-radius: 8px;
  font-size: 13px;
  color: #0F172A;
  background: #FFFFFF;
  outline: none;
  transition: all 0.18s ease;
  box-sizing: border-box;
}

.field-textarea {
  height: 72px;
  padding: 9px 13px;
  resize: vertical;
}

.field-input:hover,
.field-select:hover,
.field-textarea:hover {
  border-color: #C20E1A;
}

.field-input:focus,
.field-select:focus,
.field-textarea:focus {
  border-color: #C20E1A;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.12);
}

.field-input.text-right {
  text-align: right;
  font-weight: 700;
}

/* Previsualización costo docente */
.docente-cost-preview {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #F8FAFC;
  border: 1px solid #E2E8F0;
  border-radius: 6px;
  padding: 7px 12px;
  font-size: 11.5px;
  margin-top: 2px;
}

.preview-title {
  color: #64748B;
  font-weight: 600;
}

.preview-amount {
  color: #C20E1A;
  font-weight: 800;
}

/* CAJA DE VIABILIDAD */
.viabilidad-card {
  background: #FFF8F8;
  border: 1.5px dashed #FECDD3;
  border-radius: 12px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  transition: all 0.2s ease;
}

.viabilidad-card.inviable {
  background: #FEF2F2;
  border-color: #DC2626;
  border-style: solid;
}

.viabilidad-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.viabilidad-card-title {
  font-size: 11.5px;
  font-weight: 700;
  color: #0F172A;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.viabilidad-status-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 3px 9px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 800;
  text-transform: uppercase;
}

.badge-viable {
  background: #16A34A;
  color: #FFFFFF;
}

.badge-inviable {
  background: #DC2626;
  color: #FFFFFF;
}

.viabilidad-stats-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  background: #FFFFFF;
  border: 1px solid #FECACA;
  border-radius: 9px;
  padding: 12px 14px;
}

.viabilidad-stat-item {
  display: flex;
  flex-direction: column;
}

.viabilidad-stat-item.border-left {
  border-left: 1px solid #FECACA;
  padding-left: 14px;
}

.stat-number {
  font-size: 22px;
  font-weight: 800;
  color: #C20E1A;
  line-height: 1;
}

.stat-label {
  font-size: 11px;
  color: #64748B;
  font-weight: 600;
  margin-top: 4px;
}

.viabilidad-alert {
  background: #FEE2E2;
  border: 1px solid #FCA5A5;
  color: #991B1B;
  padding: 9px 12px;
  border-radius: 7px;
  font-size: 11.5px;
  font-weight: 600;
  display: flex;
  align-items: flex-start;
  gap: 8px;
  line-height: 1.35;
}

.cronograma-title {
  font-size: 11.5px;
  font-weight: 700;
  text-transform: uppercase;
  color: #64748B;
  letter-spacing: 0.4px;
  margin-top: 4px;
}

.image-url-box {
  display: flex;
  align-items: center;
  gap: 10px;
}

.image-thumb-box {
  width: 40px;
  height: 40px;
  border-radius: 6px;
  border: 1px solid #CBD5E1;
  background: #F1F5F9;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  flex-shrink: 0;
}

.image-thumb {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.modal-footer {
  margin-top: 24px;
  padding-top: 18px;
  border-top: 1px solid #E2E8F0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.modal-footer-hint {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 11.5px;
  color: #64748B;
}

.modal-buttons-group {
  display: flex;
  align-items: center;
  gap: 12px;
}

.btn-secondary {
  height: 40px;
  padding: 0 18px;
  background: #FFFFFF;
  border: 1px solid #CBD5E1;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  color: #334155;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-secondary:hover:not(:disabled) {
  background: #F8FAFC;
  border-color: #94A3B8;
  color: #0F172A;
}

.btn-primary {
  height: 40px;
  padding: 0 20px;
  background: #C20E1A;
  border: none;
  border-radius: 8px;
  font-size: 13.5px;
  font-weight: 700;
  color: #FFFFFF;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  box-shadow: 0 4px 12px rgba(194, 14, 26, 0.22);
  transition: all 0.18s ease;
}

.btn-primary:hover:not(:disabled) {
  background: #9B0B15;
  transform: translateY(-1px);
  box-shadow: 0 6px 16px rgba(194, 14, 26, 0.32);
}

.btn-primary:disabled {
  background: #94A3B8;
  box-shadow: none;
  cursor: not-allowed;
}

.spinner-mini {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.35);
  border-top-color: #FFFFFF;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.icon-svg {
  width: 18px;
  height: 18px;
  stroke: currentColor;
  stroke-width: 2;
  stroke-linecap: round;
  stroke-linejoin: round;
  fill: none;
  display: inline-block;
  vertical-align: middle;
  flex-shrink: 0;
}

.icon-lg {
  width: 22px;
  height: 22px;
}

.icon-sm {
  width: 15px;
  height: 15px;
}

.text-danger { color: #DC2626 !important; }
.text-muted { color: #94A3B8 !important; }

@media (max-width: 900px) {
  .modal-columns-grid {
    grid-template-columns: 1fr;
  }
}
</style>
