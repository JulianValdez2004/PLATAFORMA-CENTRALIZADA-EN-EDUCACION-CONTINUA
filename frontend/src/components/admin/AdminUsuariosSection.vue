<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue'
import apiClient from '../../services/api'
import { useAuthStore } from '../../stores/auth'
import { suscribirTiempoReal, notificarCambio } from '../../services/realtime'
import PaginacionInstitucional from '../common/PaginacionInstitucional.vue'

const authStore = useAuthStore()

// --- ESTADOS REACTIVOS ---
const usuarios = ref([])
const metricas = ref({
  total: 0,
  administradores: 0,
  monitores: 0,
  monitores_estudiantes: 0,
})

const cargando = ref(false)
const errorCarga = ref('')
const busqueda = ref('')
const filtroRol = ref('all') // 'all' | 'administrador' | 'monitor'
const filtroSoloEstudiante = ref(false)

// Catálogo de carreras Univalle Palmira
const carreras = ref([])

// Toast de notificación
const toast = reactive({
  visible: false,
  mensaje: '',
  tipo: 'success', // 'success' | 'error'
})
let toastTimeout = null

function mostrarNotificacion(mensaje, tipo = 'success') {
  toast.mensaje = mensaje
  toast.tipo = tipo
  toast.visible = true
  if (toastTimeout) clearTimeout(toastTimeout)
  toastTimeout = setTimeout(() => {
    toast.visible = false
  }, 4000)
}

// Modal (Creación y Edición)
const modalAbierto = ref(false)
const modalModo = ref('crear') // 'crear' | 'editar'
const usuarioEditandoId = ref(null)
const guardando = ref(false)
const errorModal = ref('')
const mostrarPassword = ref(false)
const mostrarPasswordConfirmacion = ref(false)

const formInicial = () => ({
  rol: 'administrador',
  nombres: '',
  apellidos: '',
  correo: '',
  telefono: '',
  password: '',
  password_confirmacion: '',
  cargo: '',
  es_estudiante: true,
  carrera_id: null,
  carrera: '',
  codigo_estudiante: '',
  semestre_actual: 1,
  permisos: ['resumen', 'inscripciones', 'aspirantes'],
})

const formUsuario = reactive(formInicial())

// Módulos configurables para monitores
const modulosDelegables = [
  { id: 'resumen', nombre: 'Resumen', descripcion: 'Métricas institucionales y estados clave' },
  { id: 'programas', nombre: 'Programas y Cursos', descripcion: 'Gestión y consulta de ofertas académicas' },
  { id: 'inscripciones', nombre: 'Inscripciones y Pagos', descripcion: 'Revisión documental, cuotas y aprobación' },
  { id: 'devoluciones', nombre: 'Devolución de Dinero', descripcion: 'Gestión de reembolsos de inscripciones rechazadas' },
  { id: 'aspirantes', nombre: 'Aspirantes', descripcion: 'Consulta de hojas de vida y perfiles' },
  { id: 'docentes', nombre: 'Docentes', descripcion: 'Consulta de la planta de docentes asignados' },
]

const modulosExclusivosAdmin = [
  { id: 'usuarios', nombre: 'Usuarios y Roles', descripcion: 'Control total de cuentas y permisos' },
  { id: 'parametros', nombre: 'Parámetros Académicos', descripcion: 'Reglas y periodos institucionales' },
  { id: 'reportes', nombre: 'Reportes y Finanzas', descripcion: 'Exportación de balances y estadísticas' },
  { id: 'configuracion', nombre: 'Configuración y Soporte', descripcion: 'Parámetros del sistema y canales de ayuda' },
]

function togglePermisoMonitor(moduloId) {
  if (!Array.isArray(formUsuario.permisos)) {
    formUsuario.permisos = []
  }
  const idx = formUsuario.permisos.indexOf(moduloId)
  if (idx >= 0) {
    if (formUsuario.permisos.length <= 1) {
      mostrarNotificacion('El monitor debe conservar al menos un módulo habilitado.', 'error')
      return
    }
    formUsuario.permisos.splice(idx, 1)
  } else {
    formUsuario.permisos.push(moduloId)
  }
}

function monitorTienePermiso(moduloId) {
  return Array.isArray(formUsuario.permisos) && formUsuario.permisos.includes(moduloId)
}

// Modal de confirmación para Bloqueo / Activación
const confirmBloqueo = reactive({
  visible: false,
  usuario: null,
  procesando: false,
})

// --- CARGA DE DATOS ---
async function cargarUsuarios(silencioso = false) {
  if (!silencioso) cargando.value = true
  errorCarga.value = ''
  try {
    const params = {}
    if (filtroRol.value !== 'all') {
      params.rol = filtroRol.value
    }
    if (busqueda.value.trim()) {
      params.q = busqueda.value.trim()
    }

    const res = await apiClient.get('/admin/usuarios', { params })
    usuarios.value = res.data.data || []
    if (res.data.metricas) {
      metricas.value = res.data.metricas
    }
  } catch (err) {
    console.error('Error al cargar usuarios:', err)
    if (!silencioso) {
      errorCarga.value = 'No se pudo cargar el directorio de usuarios. Intente de nuevo.'
    }
  } finally {
    cargando.value = false
  }
}

async function cargarCarreras() {
  try {
    const res = await apiClient.get('/catalogos')
    if (res.data && res.data.carreras) {
      carreras.value = res.data.carreras
    }
  } catch (err) {
    console.warn('No se pudo cargar el catálogo de carreras:', err)
  }
}

// --- FILTRADO CLIENT-SIDE AUXILIAR ---
const usuariosFiltrados = computed(() => {
  return usuarios.value.filter((u) => {
    // Filtro por rol
    if (filtroRol.value !== 'all' && u.rol !== filtroRol.value) {
      return false
    }
    if (filtroSoloEstudiante.value && !(u.es_estudiante || u.codigo_estudiante || u.carrera)) {
      return false
    }

    // Filtro por búsqueda
    const q = busqueda.value.trim().toLowerCase()
    if (!q) return true

    const nombreCompleto = (u.nombre_completo || '').toLowerCase()
    const correo = (u.correo || '').toLowerCase()
    const codigo = (u.codigo_estudiante || '').toLowerCase()
    const cargo = (u.cargo || '').toLowerCase()
    const carrera = (u.carrera || '').toLowerCase()

    return (
      nombreCompleto.includes(q) ||
      correo.includes(q) ||
      codigo.includes(q) ||
      cargo.includes(q) ||
      carrera.includes(q)
    )
  })
})

// Control de paginación institucional de usuarios
const paginaActual = ref(1)
const porPagina = ref(10)

watch([busqueda, filtroRol], () => {
  paginaActual.value = 1
})

const usuariosPaginados = computed(() => {
  const inicio = (paginaActual.value - 1) * porPagina.value
  return usuariosFiltrados.value.slice(inicio, inicio + porPagina.value)
})

function cambiarFiltroRol(nuevoRol, soloEstudiante = false) {
  if (nuevoRol !== 'all' && filtroRol.value === nuevoRol && filtroSoloEstudiante.value === soloEstudiante) {
    filtroRol.value = 'all'
    filtroSoloEstudiante.value = false
    return
  }
  filtroRol.value = nuevoRol
  filtroSoloEstudiante.value = soloEstudiante
}

// --- MANEJO DEL MODAL DE CREACIÓN / EDICIÓN ---
function abrirModalCrear() {
  modalModo.value = 'crear'
  usuarioEditandoId.value = null
  Object.assign(formUsuario, formInicial())
  if (carreras.value.length > 0) {
    formUsuario.carrera_id = carreras.value[0].carrera_id
    formUsuario.carrera = carreras.value[0].nombre
  }
  errorModal.value = ''
  mostrarPassword.value = false
  mostrarPasswordConfirmacion.value = false
  modalAbierto.value = true
}

function abrirModalEditar(u) {
  modalModo.value = 'editar'
  usuarioEditandoId.value = u.usuario_id
  formUsuario.rol = u.rol
  formUsuario.nombres = u.nombres || ''
  formUsuario.apellidos = u.apellidos || ''
  formUsuario.correo = u.correo || ''
  formUsuario.telefono = u.telefono || ''
  formUsuario.password = '' // Opcional en edición
  formUsuario.password_confirmacion = ''
  mostrarPassword.value = false
  mostrarPasswordConfirmacion.value = false
  formUsuario.cargo = u.cargo || ''
  formUsuario.es_estudiante = Boolean(u.es_estudiante)
  formUsuario.carrera_id = u.carrera_id || (carreras.value[0]?.carrera_id || null)
  formUsuario.carrera = u.carrera || ''
  formUsuario.codigo_estudiante = u.codigo_estudiante || ''
  formUsuario.semestre_actual = u.semestre_actual || 1
  formUsuario.permisos = Array.isArray(u.permisos) && u.permisos.length > 0
    ? [...u.permisos]
    : ['resumen', 'inscripciones', 'aspirantes']
  errorModal.value = ''
  modalAbierto.value = true
}

function cerrarModal() {
  modalAbierto.value = false
  errorModal.value = ''
}

function alCambiarCarrera() {
  const seleccionada = carreras.value.find((c) => c.carrera_id === formUsuario.carrera_id)
  formUsuario.carrera = seleccionada ? seleccionada.nombre : ''
}

// Restricción estricta de números
function filtrarSoloNumeros(campo, e) {
  const limpio = e.target.value.replace(/\D/g, '')
  formUsuario[campo] = limpio
}

const regexPasswordSegura = /^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/

function evaluarReglasPassword(pass) {
  const val = pass || ''
  return [
    { key: 'len', label: 'Mínimo 8 caracteres', ok: val.length >= 8 },
    { key: 'upper', label: '1 letra mayúscula', ok: /[A-Z]/.test(val) },
    { key: 'num', label: '1 número', ok: /\d/.test(val) },
    { key: 'spec', label: '1 carácter especial', ok: /[^A-Za-z0-9]/.test(val) },
  ]
}

const estadoConfirmacionPassword = computed(() => {
  if (!formUsuario.password && !formUsuario.password_confirmacion) return ''
  if (!formUsuario.password_confirmacion) return 'pendiente'
  return formUsuario.password === formUsuario.password_confirmacion ? 'coincide' : 'no_coincide'
})

async function enviarFormulario() {
  errorModal.value = ''

  const correoTrim = formUsuario.correo.trim().toLowerCase()
  if (formUsuario.rol === 'monitor' && !correoTrim.endsWith('@correounivalle.edu.co')) {
    errorModal.value = 'El correo del monitor debe tener el dominio institucional @correounivalle.edu.co.'
    return
  }

  const passwordIngresada = formUsuario.password || ''
  if (modalModo.value === 'crear' || passwordIngresada.length > 0) {
    if (!regexPasswordSegura.test(passwordIngresada)) {
      errorModal.value = 'La contraseña no cumple con el formato requerido: debe tener mínimo 8 caracteres, al menos una letra mayúscula, un número y un carácter especial (ej. @, #, *, $, !).'
      return
    }
    if (passwordIngresada !== formUsuario.password_confirmacion) {
      errorModal.value = 'Las contraseñas no coinciden. Verifica que ambos campos tengan exactamente la misma contraseña.'
      return
    }
  }

  guardando.value = true

  try {
    const payload = {
      nombres: formUsuario.nombres.trim(),
      apellidos: formUsuario.apellidos.trim(),
      correo: formUsuario.correo.trim().toLowerCase(),
      telefono: formUsuario.telefono.trim(),
    }

    if (modalModo.value === 'crear') {
      payload.rol = formUsuario.rol
      payload.password = formUsuario.password
    } else if (formUsuario.password && formUsuario.password.trim().length >= 8) {
      payload.password = formUsuario.password.trim()
    }

    if (formUsuario.rol === 'administrador') {
      payload.cargo = formUsuario.cargo.trim()
    } else {
      payload.es_estudiante = Boolean(formUsuario.es_estudiante)
      if (payload.es_estudiante) {
        payload.carrera_id = formUsuario.carrera_id
        payload.carrera = formUsuario.carrera || 'Carrera Univalle'
        payload.codigo_estudiante = formUsuario.codigo_estudiante.trim()
        payload.semestre_actual = Number(formUsuario.semestre_actual)
      }
      payload.permisos = formUsuario.permisos
    }

    if (modalModo.value === 'crear') {
      const res = await apiClient.post('/admin/usuarios', payload)
      cerrarModal()
      mostrarNotificacion(
        `Usuario ${res.data.usuario?.nombre_completo || ''} creado con éxito como ${formUsuario.rol.toUpperCase()}.`
      )
    } else {
      const res = await apiClient.put(`/admin/usuarios/${usuarioEditandoId.value}`, payload)
      cerrarModal()
      mostrarNotificacion(
        `Datos de ${res.data.usuario?.nombre_completo || 'usuario'} actualizados exitosamente.`
      )
    }

    await cargarUsuarios()
  } catch (err) {
    console.error('Error al procesar formulario de usuario:', err)
    if (err.response?.data?.errors) {
      const errs = err.response.data.errors
      const primerError = Object.values(errs)[0]
      errorModal.value = Array.isArray(primerError) ? primerError[0] : primerError
    } else if (err.response?.data?.error) {
      errorModal.value = err.response.data.error
    } else {
      errorModal.value = 'Ocurrió un error al procesar el usuario. Revisa los datos ingresados.'
    }
  } finally {
    guardando.value = false
  }
}

// --- MANEJO DE BLOQUEO / ACTIVACIÓN ---
function solicitarToggleEstado(u) {
  confirmBloqueo.usuario = u
  confirmBloqueo.visible = true
}

function cancelarToggleEstado() {
  confirmBloqueo.visible = false
  confirmBloqueo.usuario = null
}

async function ejecutarToggleEstado() {
  if (!confirmBloqueo.usuario) return
  const u = confirmBloqueo.usuario
  confirmBloqueo.procesando = true

  try {
    const res = await apiClient.patch(`/admin/usuarios/${u.usuario_id}/toggle-estado`)
    const nuevoEstado = res.data.estado_cuenta
    u.estado_cuenta = nuevoEstado

    mostrarNotificacion(
      res.data.mensaje || `Estado del usuario actualizado a ${nuevoEstado.toUpperCase()}.`,
      nuevoEstado === 'activo' ? 'success' : 'error'
    )
    cancelarToggleEstado()
  } catch (err) {
    console.error('Error al cambiar estado del usuario:', err)
    const msg = err.response?.data?.error || 'No fue posible actualizar el estado del usuario.'
    mostrarNotificacion(msg, 'error')
    cancelarToggleEstado()
  } finally {
    confirmBloqueo.procesando = false
  }
}

// Utilidad para avatar de iniciales
function obtenerIniciales(nombre) {
  if (!nombre) return 'U'
  const partes = nombre.trim().split(/\s+/)
  if (partes.length >= 2) {
    return (partes[0][0] + partes[1][0]).toUpperCase()
  }
  return nombre.slice(0, 2).toUpperCase()
}

let desuscribirRealtime = null

onMounted(async () => {
  await Promise.all([cargarUsuarios(), cargarCarreras()])
  desuscribirRealtime = suscribirTiempoReal(() => {
    cargarUsuarios(true)
  })
})

onUnmounted(() => {
  if (desuscribirRealtime) desuscribirRealtime()
})
</script>

<template>
  <div class="admin-usuarios-container">
    <!-- Header de sección estandarizado -->
    <div class="section-top-header">
      <div class="title-block">
        <h2 class="section-title">Directorio de Administradores y Monitores</h2>
        <p class="section-subtitle">
          Gestiona el personal con acceso a funciones operativas y directivas (excluye aspirantes).
        </p>
      </div>

      <button type="button" class="btn-primary-create" @click="abrirModalCrear" id="btn-nuevo-usuario">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <line x1="12" y1="5" x2="12" y2="19" />
          <line x1="5" y1="12" x2="19" y2="12" />
        </svg>
        <span>Crear nuevo usuario</span>
      </button>
    </div>

    <!-- 1. MÉTRICAS CLAVE SUPERIORES (ESTILO ESTANDARIZADO ASPIRANTES) -->
    <div class="metricas-grid">
      <!-- Total Personal -->
      <div
        class="metric-card metric-clickable"
        :class="{ 'metric-active': filtroRol === 'all' && !filtroSoloEstudiante }"
        @click="cambiarFiltroRol('all', false)"
        title="Mostrar todo el personal"
      >
        <div class="metric-icon-box icon-red">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Total Personal</span>
          <strong class="metric-val">{{ metricas.total }}</strong>
          <span class="metric-sub">Cuentas institucionales activas</span>
        </div>
      </div>

      <!-- Administradores -->
      <div
        class="metric-card metric-clickable"
        :class="{ 'metric-active': filtroRol === 'administrador' }"
        @click="cambiarFiltroRol('administrador', false)"
        title="Filtrar administradores"
      >
        <div class="metric-icon-box icon-indigo">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Administradores</span>
          <strong class="metric-val">{{ metricas.administradores }}</strong>
          <span class="metric-sub">Control total de módulos</span>
        </div>
      </div>

      <!-- Monitores de Apoyo -->
      <div
        class="metric-card metric-clickable"
        :class="{ 'metric-active': filtroRol === 'monitor' && !filtroSoloEstudiante }"
        @click="cambiarFiltroRol('monitor', false)"
        title="Filtrar monitores de apoyo"
      >
        <div class="metric-icon-box icon-blue">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
            <path d="M6 12v5c3 3 9 3 12 0v-5" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Monitores de Apoyo</span>
          <strong class="metric-val">{{ metricas.monitores }}</strong>
          <span class="metric-sub">Gestión operativa de cursos</span>
        </div>
      </div>

      <!-- Monitores Estudiantes -->
      <div
        class="metric-card metric-clickable"
        :class="{ 'metric-active': filtroRol === 'monitor' && filtroSoloEstudiante }"
        @click="cambiarFiltroRol('monitor', true)"
        title="Filtrar monitores estudiantes"
      >
        <div class="metric-icon-box icon-amber">
          <svg class="icon-svg" viewBox="0 0 24 24">
            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
            <path d="M6 6h10M6 10h10" />
          </svg>
        </div>
        <div class="metric-body">
          <span class="metric-label">Monitores Estudiantes</span>
          <strong class="metric-val">{{ metricas.monitores_estudiantes }}</strong>
          <span class="metric-sub">Estudiantes regulares activos</span>
        </div>
      </div>
    </div>

    <!-- 2. BARRA DE HERRAMIENTAS Y CONTROL -->
    <section class="toolbar-box">

      <!-- Fila de Filtros y Búsqueda -->
      <div class="filters-action-row">
        <!-- Buscador en tiempo real -->
        <div class="search-input-wrapper">
          <svg class="search-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <input
            type="text"
            v-model="busqueda"
            class="search-input-field"
            placeholder="Buscar por nombre, apellido, correo o código..."
            @input="cargarUsuarios"
          />
          <button
            v-if="busqueda"
            type="button"
            class="btn-clear-search"
            @click="busqueda = ''; cargarUsuarios()"
            title="Limpiar búsqueda"
          >
            ✕
          </button>
        </div>

        <!-- Píldoras de Filtro por Rol -->
        <div class="filter-pills-bar">
          <button
            type="button"
            class="filter-pill-button"
            :class="{ active: filtroRol === 'all' }"
            @click="cambiarFiltroRol('all')"
          >
            <span>Todos</span>
            <span class="counter-badge">{{ metricas.total }}</span>
          </button>

          <button
            type="button"
            class="filter-pill-button"
            :class="{ active: filtroRol === 'administrador' }"
            @click="cambiarFiltroRol('administrador')"
          >
            <span>Administradores</span>
            <span class="counter-badge">{{ metricas.administradores }}</span>
          </button>

          <button
            type="button"
            class="filter-pill-button"
            :class="{ active: filtroRol === 'monitor' }"
            @click="cambiarFiltroRol('monitor')"
          >
            <span>Monitores</span>
            <span class="counter-badge">{{ metricas.monitores }}</span>
          </button>
        </div>
      </div>
    </section>

    <!-- 3. TABLA DE USUARIOS (Con table-layout: fixed estricto para evitar desalineación) -->
    <div class="table-card-wrapper">
      <table class="users-data-table">
        <colgroup>
          <col class="col-user" />
          <col class="col-role" />
          <col class="col-contact" />
          <col class="col-academic" />
          <col class="col-status" />
          <col class="col-actions" />
        </colgroup>

        <thead>
          <tr>
            <th class="th-cell">Usuario / Personal</th>
            <th class="th-cell">Rol Asignado</th>
            <th class="th-cell">Contacto Institucional</th>
            <th class="th-cell">Cargo / Perfil Académico</th>
            <th class="th-cell">Estado</th>
            <th class="th-cell text-right">Acciones</th>
          </tr>
        </thead>

        <tbody>
          <!-- Estado cargando -->
          <tr v-if="cargando">
            <td colspan="6" class="empty-state-cell">
              <div class="loading-state-box">
                <svg class="spinner-svg spinning" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <line x1="12" y1="2" x2="12" y2="6" />
                  <line x1="12" y1="18" x2="12" y2="22" />
                  <line x1="4.93" y1="4.93" x2="7.76" y2="7.76" />
                  <line x1="16.24" y1="16.24" x2="19.07" y2="19.07" />
                  <line x1="2" y1="12" x2="6" y2="12" />
                  <line x1="18" y1="12" x2="22" y2="12" />
                  <line x1="4.93" y1="19.07" x2="7.76" y2="16.24" />
                  <line x1="16.24" y1="7.76" x2="19.07" y2="4.93" />
                </svg>
                <span>Cargando directorio de usuarios...</span>
              </div>
            </td>
          </tr>

          <!-- Estado error -->
          <tr v-else-if="errorCarga">
            <td colspan="6" class="empty-state-cell text-error">
              <span>{{ errorCarga }}</span>
              <button type="button" class="btn-retry" @click="cargarUsuarios">Reintentar</button>
            </td>
          </tr>

          <!-- Estado vacío -->
          <tr v-else-if="usuariosFiltrados.length === 0">
            <td colspan="6" class="empty-state-cell">
              <div class="empty-box">
                <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                  <circle cx="11" cy="11" r="8" />
                  <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <span class="empty-title">No se encontraron usuarios</span>
                <span class="empty-desc">Intenta ajustar los términos de búsqueda o cambiar el filtro de rol.</span>
              </div>
            </td>
          </tr>

          <!-- Filas de Usuarios -->
          <tr v-else v-for="u in usuariosPaginados" :key="u.usuario_id" class="table-row">
            <!-- 1. Usuario / Personal -->
            <td class="td-cell">
              <div class="user-identity-cell">
                <div
                  class="avatar-circle-sm"
                  :class="u.rol === 'administrador' ? 'avatar-admin' : 'avatar-monitor'"
                >
                  {{ obtenerIniciales(u.nombre_completo) }}
                </div>
                <div class="user-name-meta">
                  <span class="user-name-text">{{ u.nombre_completo }}</span>
                  <span class="user-email-text">{{ u.correo }}</span>
                </div>
              </div>
            </td>

            <!-- 2. Rol Asignado -->
            <td class="td-cell">
              <span
                class="role-chip"
                :class="u.rol === 'administrador' ? 'role-chip-admin' : 'role-chip-monitor'"
              >
                <svg v-if="u.rol === 'administrador'" class="chip-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                  <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                </svg>
                <svg v-else class="chip-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                  <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                  <path d="M6 12v5c3 3 9 3 12 0v-5" />
                </svg>
                <span>{{ u.rol === 'administrador' ? 'ADMINISTRADOR' : 'MONITOR' }}</span>
              </span>

              <!-- Permisos de módulos activos para monitores -->
              <div v-if="u.rol === 'monitor' && u.permisos && u.permisos.length" class="table-monitor-perms">
                <span
                  v-for="p in u.permisos"
                  :key="p"
                  class="table-perm-pill"
                  :title="'Permiso concedido para ' + p"
                >
                  {{ p }}
                </span>
              </div>
            </td>

            <!-- 3. Contacto Institucional -->
            <td class="td-cell">
              <div class="contact-meta">
                <span class="contact-email">{{ u.correo }}</span>
                <span class="contact-phone">Tel: {{ u.telefono || 'Sin registrar' }}</span>
              </div>
            </td>

            <!-- 4. Cargo / Perfil Académico (Con Badge de Ancho Fijo) -->
            <td class="td-cell">
              <div class="academic-info-cell">
                <div class="academic-header-line">
                  <!-- Tag de tamaño y posición FIJA -->
                  <span v-if="u.es_estudiante" class="fixed-status-tag tag-student">Estudiante</span>
                  <span v-else-if="u.rol === 'administrador'" class="fixed-status-tag tag-official">Funcionario</span>
                  <span v-else class="fixed-status-tag tag-external">Apoyo Ext.</span>

                  <!-- Cargo o Carrera truncada limpiamente -->
                  <span
                    class="academic-primary-title"
                    :title="u.cargo || u.carrera || 'Personal Institucional'"
                  >
                    {{ u.cargo || u.carrera || 'Personal Institucional' }}
                  </span>
                </div>

                <div class="academic-subtext">
                  <template v-if="u.es_estudiante">
                    Cód: {{ u.codigo_estudiante || 'N/A' }} • Semestre {{ u.semestre_actual || 'N/A' }}
                  </template>
                  <template v-else-if="u.rol === 'administrador'">
                    Responsable de Gestión
                  </template>
                  <template v-else>
                    Monitor de Apoyo Logístico
                  </template>
                </div>
              </div>
            </td>

            <!-- 5. Estado -->
            <td class="td-cell">
              <span
                class="status-chip"
                :class="u.estado_cuenta === 'activo' ? 'chip-active' : 'chip-blocked'"
              >
                {{ u.estado_cuenta === 'activo' ? 'Activo' : 'Bloqueado' }}
              </span>
            </td>

            <!-- 6. Acciones (Editar y Bloquear / Desbloquear) -->
            <td class="td-cell text-right">
              <div class="table-actions-group">
                <!-- Botón Editar -->
                <button
                  type="button"
                  class="btn-table-action btn-edit"
                  @click="abrirModalEditar(u)"
                  title="Editar datos del usuario"
                >
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                  </svg>
                </button>

                <!-- Botón Bloquear / Desbloquear -->
                <button
                  type="button"
                  class="btn-table-action"
                  :class="u.estado_cuenta === 'activo' ? 'btn-block' : 'btn-unblock'"
                  @click="solicitarToggleEstado(u)"
                  :title="u.estado_cuenta === 'activo' ? 'Bloquear / Inactivar usuario' : 'Desbloquear / Activar usuario'"
                >
                  <!-- Inhabilitar Icon -->
                  <svg v-if="u.estado_cuenta === 'activo'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                  </svg>
                  <!-- Habilitar Icon -->
                  <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="20 6 9 17 4 12" />
                  </svg>
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Paginación Institucional de Usuarios -->
      <PaginacionInstitucional
        v-model:paginaActual="paginaActual"
        v-model:porPagina="porPagina"
        :totalElementos="usuariosFiltrados.length"
        etiqueta="usuarios del sistema"
        :opcionesPorPagina="[5, 10, 20, 50]"
      />
    </div>

    <!-- 4. MODAL CREAR / EDITAR USUARIO -->
    <!-- NOTA UX/UI: 
         - Cierre al hacer DOBLE CLIC en el fondo (@dblclick.self="cerrarModal") para evitar salidas accidentales.
         - SIN backdrop-filter: blur para mantener el layout visible y no disperso. -->
    <transition name="modal-fade">
      <div
        v-if="modalAbierto"
        class="modal-backdrop-layer"
        @dblclick.self="cerrarModal"
      >
        <div class="modal-card-dialog" role="dialog" aria-modal="true" aria-labelledby="modal-title">
          
          <!-- Encabezado del Modal -->
          <div class="modal-card-header">
            <div class="modal-title-row">
              <div class="modal-header-icon-box">
                <svg v-if="modalModo === 'crear'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                  <circle cx="9" cy="7" r="4" />
                  <line x1="19" y1="8" x2="19" y2="14" />
                  <line x1="22" y1="11" x2="16" y2="11" />
                </svg>
                <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                  <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z" />
                </svg>
              </div>
              <div>
                <h3 id="modal-title" class="modal-heading">
                  {{ modalModo === 'crear' ? 'Registrar nuevo usuario' : 'Editar información del usuario' }}
                </h3>
                <p class="modal-subheading">
                  {{ modalModo === 'crear' ? 'Crea una cuenta institucional para administrador o monitor de apoyo.' : 'Actualiza los datos personales, de contacto y perfil asignado.' }}
                </p>
              </div>
            </div>

            <button type="button" class="btn-modal-close" @click="cerrarModal" title="Cerrar ventana">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
              </svg>
            </button>
          </div>

          <!-- Formulario -->
          <form @submit.prevent="enviarFormulario" class="modal-body-form">
            <!-- Alerta de Error en Modal -->
            <div v-if="errorModal" class="modal-error-alert">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="8" x2="12" y2="12" />
                <line x1="12" y1="16" x2="12.01" y2="16" />
              </svg>
              <span>{{ errorModal }}</span>
            </div>

            <!-- Paso 1: Selector de Rol (En edición se muestra bloqueado/informativo) -->
            <div class="form-section-block">
              <span class="form-step-tag">1. Tipo de Usuario <span class="req">*</span></span>
              <div class="role-cards-grid">
                <!-- Tarjeta Administrador -->
                <div
                  class="role-card-option"
                  :class="{
                    selected: formUsuario.rol === 'administrador',
                    disabled: modalModo === 'editar' && formUsuario.rol !== 'administrador',
                  }"
                  @click="modalModo === 'crear' ? (formUsuario.rol = 'administrador') : null"
                >
                  <div class="role-radio-circle">
                    <span v-if="formUsuario.rol === 'administrador'" class="radio-dot"></span>
                  </div>
                  <div class="role-card-content">
                    <span class="role-title">Administrador</span>
                    <p class="role-description">
                      Acceso total a programas, inscripciones, reportes y configuración institucional.
                    </p>
                  </div>
                </div>

                <!-- Tarjeta Monitor -->
                <div
                  class="role-card-option"
                  :class="{
                    selected: formUsuario.rol === 'monitor',
                    disabled: modalModo === 'editar' && formUsuario.rol !== 'monitor',
                  }"
                  @click="modalModo === 'crear' ? (formUsuario.rol = 'monitor') : null"
                >
                  <div class="role-radio-circle">
                    <span v-if="formUsuario.rol === 'monitor'" class="radio-dot"></span>
                  </div>
                  <div class="role-card-content">
                    <span class="role-title">Monitor</span>
                    <p class="role-description">
                      Apoyo operativo, control de asistencia y seguimiento de cursos asignados.
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Paso 2: Información Personal (Sin nombre_usuario, login exclusivo por correo/password) -->
            <div class="form-section-block">
              <span class="form-step-tag">2. Información Personal y Credenciales</span>

              <div class="form-fields-grid-2">
                <div class="field-item">
                  <label class="field-label">Nombres <span class="req">*</span></label>
                  <input
                    type="text"
                    v-model="formUsuario.nombres"
                    class="field-text-input"
                    placeholder="Ej: Carlos Andrés"
                    required
                  />
                </div>

                <div class="field-item">
                  <label class="field-label">Apellidos <span class="req">*</span></label>
                  <input
                    type="text"
                    v-model="formUsuario.apellidos"
                    class="field-text-input"
                    placeholder="Ej: Reyes López"
                    required
                  />
                </div>
              </div>

              <div class="form-fields-grid-2">
                <div class="field-item">
                  <label class="field-label">Correo Electrónico Institucional <span class="req">*</span></label>
                  <input
                    type="email"
                    v-model="formUsuario.correo"
                    class="field-text-input"
                    placeholder="ejemplo@correounivalle.edu.co"
                    required
                  />
                </div>

                <!-- Campo numérico estricto para teléfono -->
                <div class="field-item">
                  <label class="field-label">Número de Teléfono / Celular <span class="req">*</span></label>
                  <input
                    type="tel"
                    inputmode="numeric"
                    :value="formUsuario.telefono"
                    @input="filtrarSoloNumeros('telefono', $event)"
                    class="field-text-input"
                    placeholder="Ej: 3157891234 (Solo números)"
                    maxlength="15"
                    required
                  />
                </div>
              </div>

              <div class="field-item">
                <label class="field-label">
                  {{ modalModo === 'crear' ? 'Contraseña Temporal *' : 'Nueva Contraseña (Opcional)' }}
                </label>
                <div class="password-input-wrap">
                  <input
                    :type="mostrarPassword ? 'text' : 'password'"
                    v-model="formUsuario.password"
                    autocomplete="new-password"
                    class="field-text-input has-eye-btn"
                    :placeholder="modalModo === 'crear' ? 'Ej: Univalle2026*' : 'Dejar en blanco para conservar la actual'"
                    :required="modalModo === 'crear'"
                  />
                  <button
                    type="button"
                    class="btn-toggle-eye"
                    @click="mostrarPassword = !mostrarPassword"
                    :title="mostrarPassword ? 'Ocultar contraseña' : 'Ver contraseña'"
                  >
                    <svg v-if="mostrarPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                      <line x1="1" y1="1" x2="23" y2="23" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  </button>
                </div>
                <div v-if="formUsuario.password" class="pass-rules-list">
                  <span
                    v-for="regla in evaluarReglasPassword(formUsuario.password)"
                    :key="regla.key"
                    :class="['pass-rule-item', regla.ok ? 'ok' : 'err']"
                  >
                    {{ regla.ok ? '✓' : '✕' }} {{ regla.label }}
                  </span>
                </div>
                <span v-else class="password-format-hint">
                  Mínimo 8 caracteres, 1 mayúscula, 1 número y 1 carácter especial (ej. @, #, *, !).
                </span>
              </div>
            </div>

            <div v-if="modalModo === 'crear' || formUsuario.password" class="form-row-2" style="margin-top: 0.75rem;">
              <div class="field-item">
                <label class="field-label">
                  Repetir Contraseña <span class="req">*</span>
                </label>
                <div class="password-input-wrap">
                  <input
                    :type="mostrarPasswordConfirmacion ? 'text' : 'password'"
                    v-model="formUsuario.password_confirmacion"
                    autocomplete="new-password"
                    class="field-text-input has-eye-btn"
                    placeholder="Repite la contraseña exactamente"
                    :required="modalModo === 'crear' || Boolean(formUsuario.password)"
                  />
                  <button
                    type="button"
                    class="btn-toggle-eye"
                    @click="mostrarPasswordConfirmacion = !mostrarPasswordConfirmacion"
                    :title="mostrarPasswordConfirmacion ? 'Ocultar contraseña' : 'Ver contraseña'"
                  >
                    <svg v-if="mostrarPasswordConfirmacion" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                      <line x1="1" y1="1" x2="23" y2="23" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  </button>
                </div>
                <span v-if="estadoConfirmacionPassword === 'coincide'" class="match-hint match-ok">
                  ✓ Las contraseñas coinciden
                </span>
                <span v-else-if="estadoConfirmacionPassword === 'no_coincide'" class="match-hint match-err">
                  ✕ Las contraseñas no coinciden
                </span>
              </div>
              <div></div>
            </div>

            <!-- Paso 3: Datos Específicos según Rol -->
            <!-- CASO A: Administrador -->
            <div v-if="formUsuario.rol === 'administrador'" class="role-specific-card">
              <div class="specific-title-row">
                <svg class="specific-icon icon-red" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                </svg>
                <span class="specific-title">Datos del Cargo Administrativo</span>
              </div>

              <div class="field-item">
                <label class="field-label">Cargo Institucional <span class="req">*</span></label>
                <input
                  type="text"
                  v-model="formUsuario.cargo"
                  class="field-text-input"
                  placeholder="Ej: Coordinador de Educación Continua Palmira"
                  :required="formUsuario.rol === 'administrador'"
                />
              </div>
            </div>

            <!-- CASO B: Monitor -->
            <div v-else class="role-specific-card">
              <div class="specific-title-row">
                <svg class="specific-icon icon-blue" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                  <path d="M6 12v5c3 3 9 3 12 0v-5" />
                </svg>
                <span class="specific-title">Perfil Operativo de Monitor</span>
              </div>

              <!-- Switch: ¿Es Estudiante Activo? -->
              <div class="student-switch-box">
                <div>
                  <span class="switch-title">¿Es estudiante activo de la Universidad del Valle?</span>
                  <p class="switch-subtitle">
                    Indica si el monitor es estudiante matriculado en algún programa de la sede.
                  </p>
                </div>
                <label class="custom-switch-label">
                  <input type="checkbox" v-model="formUsuario.es_estudiante" />
                  <span class="switch-slider"></span>
                </label>
              </div>

              <!-- Campos Académicos Condicionales -->
              <transition name="slide-fade">
                <div v-if="formUsuario.es_estudiante" class="student-academic-fields">
                  <!-- Selector de Carrera (Borde e iluminación en rojo Univalle) -->
                  <div class="field-item">
                    <label class="field-label">Programa Académico / Carrera <span class="req">*</span></label>
                    <select
                      v-model="formUsuario.carrera_id"
                      class="field-select-input"
                      @change="alCambiarCarrera"
                      :required="formUsuario.es_estudiante"
                    >
                      <option :value="null" disabled>Selecciona el programa académico...</option>
                      <option
                        v-for="c in carreras"
                        :key="c.carrera_id"
                        :value="c.carrera_id"
                      >
                        {{ c.codigo ? c.codigo + ' - ' : '' }}{{ c.nombre }}
                      </option>
                    </select>
                  </div>

                  <div class="form-fields-grid-2">
                    <!-- Código numérico estricto -->
                    <div class="field-item">
                      <label class="field-label">Código de Estudiante <span class="req">*</span></label>
                      <input
                        type="text"
                        inputmode="numeric"
                        :value="formUsuario.codigo_estudiante"
                        @input="filtrarSoloNumeros('codigo_estudiante', $event)"
                        class="field-text-input"
                        placeholder="Ej: 202124589 (Solo números)"
                        maxlength="15"
                        :required="formUsuario.es_estudiante"
                      />
                    </div>

                    <!-- Selector de Semestre (Borde e iluminación en rojo Univalle) -->
                    <div class="field-item">
                      <label class="field-label">Semestre Actual <span class="req">*</span></label>
                      <select
                        v-model="formUsuario.semestre_actual"
                        class="field-select-input"
                        :required="formUsuario.es_estudiante"
                      >
                        <option v-for="s in 10" :key="s" :value="s">
                          {{ s }}° Semestre
                        </option>
                      </select>
                    </div>
                  </div>
                </div>
              </transition>
            </div>

            <!-- Paso 4: Permisos de Acceso a Módulos (Solo para Monitores) -->
            <div v-if="formUsuario.rol === 'monitor'" class="form-section-block permissions-management-block">
              <div class="permissions-header-box">
                <div>
                  <span class="form-step-tag">4. Permisos de Módulos para Monitor <span class="req">*</span></span>
                  <p class="permissions-subtitle">
                    Indica a qué apartados del panel tendrá acceso el monitor. Los módulos estratégicos se encuentran reservados exclusivamente a la cuenta Administrador.
                  </p>
                </div>
              </div>

              <!-- Módulos Delegables -->
              <div class="perm-subgroup">
                <div class="permissions-section-label">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="subgroup-icon icon-delegable">
                    <polyline points="9 11 12 14 22 4" />
                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                  </svg>
                  <span>Módulos Operativos Delegables (Selecciona los accesos permitidos):</span>
                </div>
                <div class="permissions-grid">
                  <div
                    v-for="mod in modulosDelegables"
                    :key="mod.id"
                    class="perm-select-card"
                    :class="{ active: monitorTienePermiso(mod.id) }"
                    @click="togglePermisoMonitor(mod.id)"
                    role="checkbox"
                    :aria-checked="monitorTienePermiso(mod.id)"
                    tabindex="0"
                  >
                    <div class="perm-checkbox-custom" :class="{ checked: monitorTienePermiso(mod.id) }">
                      <svg v-if="monitorTienePermiso(mod.id)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                        <polyline points="20 6 9 17 4 12" />
                      </svg>
                    </div>
                    <div class="perm-card-texts">
                      <strong class="perm-card-name">{{ mod.nombre }}</strong>
                      <span class="perm-card-desc">{{ mod.descripcion }}</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Módulos Exclusivos Administrador (Bloqueados) -->
              <div class="perm-subgroup locked-subgroup">
                <div class="permissions-section-label label-locked">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="subgroup-icon icon-locked">
                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                  </svg>
                  <span>Módulos Exclusivos de Administrador (No delegables a monitores):</span>
                </div>
                <div class="permissions-grid locked-grid">
                  <div
                    v-for="mod in modulosExclusivosAdmin"
                    :key="mod.id"
                    class="perm-select-card card-locked"
                    title="Módulo exclusivo para Administradores de Educación Continua."
                  >
                    <div class="perm-lock-icon">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                      </svg>
                    </div>
                    <div class="perm-card-texts">
                      <div class="perm-card-title-locked">
                        <strong class="perm-card-name text-muted">{{ mod.nombre }}</strong>
                        <span class="badge-locked-pill">Exclusivo Admin</span>
                      </div>
                      <span class="perm-card-desc text-muted">{{ mod.descripcion }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Botones del Modal -->
            <div class="modal-card-footer">
              <span class="modal-hint-text">Doble clic en el fondo para salir sin guardar</span>

              <div class="modal-footer-buttons">
                <button
                  type="button"
                  class="btn-modal-cancel"
                  @click="cerrarModal"
                  :disabled="guardando"
                >
                  Cancelar
                </button>

                <button
                  type="submit"
                  class="btn-modal-submit"
                  :disabled="guardando"
                >
                  <svg v-if="guardando" class="spinner-svg-inline spinning" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="2" x2="12" y2="6" />
                    <line x1="12" y1="18" x2="12" y2="22" />
                    <line x1="4.93" y1="4.93" x2="7.76" y2="7.76" />
                    <line x1="16.24" y1="16.24" x2="19.07" y2="19.07" />
                    <line x1="2" y1="12" x2="6" y2="12" />
                    <line x1="18" y1="12" x2="22" y2="12" />
                    <line x1="4.93" y1="19.07" x2="7.76" y2="16.24" />
                    <line x1="16.24" y1="7.76" x2="19.07" y2="4.93" />
                  </svg>
                  <span>{{ guardando ? 'Guardando...' : (modalModo === 'crear' ? 'Guardar y crear usuario' : 'Guardar cambios') }}</span>
                </button>
              </div>
            </div>
          </form>

        </div>
      </div>
    </transition>

    <!-- 5. MODAL DE CONFIRMACIÓN DE BLOQUEO / ACTIVACIÓN -->
    <transition name="modal-fade">
      <div
        v-if="confirmBloqueo.visible"
        class="modal-backdrop-layer"
        @dblclick.self="cancelarToggleEstado"
      >
        <div class="confirm-dialog-card" role="alertdialog">
          <div class="confirm-icon-box" :class="confirmBloqueo.usuario?.estado_cuenta === 'activo' ? 'icon-warn' : 'icon-info'">
            <svg v-if="confirmBloqueo.usuario?.estado_cuenta === 'activo'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
              <path d="M7 11V7a5 5 0 0 1 10 0v4" />
            </svg>
            <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
              <path d="M7 11V7a5 5 0 0 1 9.9-1" />
            </svg>
          </div>

          <h4 class="confirm-heading">
            {{ confirmBloqueo.usuario?.estado_cuenta === 'activo' ? '¿Bloquear acceso a este usuario?' : '¿Desbloquear cuenta de usuario?' }}
          </h4>

          <p class="confirm-text">
            <template v-if="confirmBloqueo.usuario?.estado_cuenta === 'activo'">
              El usuario <strong>{{ confirmBloqueo.usuario?.nombre_completo }}</strong> no podrá ingresar al sistema y todas sus sesiones activas se cerrarán inmediatamente.
            </template>
            <template v-else>
              El usuario <strong>{{ confirmBloqueo.usuario?.nombre_completo }}</strong> recuperará el acceso regular a la plataforma institucional.
            </template>
          </p>

          <div class="confirm-actions-row">
            <button
              type="button"
              class="btn-modal-cancel"
              @click="cancelarToggleEstado"
              :disabled="confirmBloqueo.procesando"
            >
              Cancelar
            </button>

            <button
              type="button"
              class="btn-confirm-action"
              :class="confirmBloqueo.usuario?.estado_cuenta === 'activo' ? 'btn-danger-confirm' : 'btn-success-confirm'"
              @click="ejecutarToggleEstado"
              :disabled="confirmBloqueo.procesando"
            >
              {{ confirmBloqueo.procesando ? 'Procesando...' : (confirmBloqueo.usuario?.estado_cuenta === 'activo' ? 'Sí, bloquear acceso' : 'Sí, desbloquear') }}
            </button>
          </div>
        </div>
      </div>
    </transition>

    <!-- 6. TOAST NOTIFICACIÓN FLOTANTE -->
    <transition name="toast-slide">
      <div v-if="toast.visible" class="toast-floating-alert" :class="toast.tipo">
        <svg class="toast-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
          <polyline points="22 4 12 14.01 9 11.01" />
        </svg>
        <span class="toast-text">{{ toast.mensaje }}</span>
      </div>
    </transition>
  </div>
</template>

<style scoped>
/* ==========================================================================
   PALETA INSTITUCIONAL UNIVERSIDAD DEL VALLE (DISEÑO LIMPIO SIN DESENFOQUE)
   ========================================================================== */
.admin-usuarios-container {
  display: flex;
  flex-direction: column;
  gap: 24px;
  width: 100%;
}

/* 1. MÉTRICAS (KPIs ESTILO ESTANDARIZADO ASPIRANTES) */
.metricas-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 16px;
}

.metric-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 12px;
  padding: 1.1rem 1.25rem;
  display: flex;
  align-items: center;
  gap: 1rem;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.metric-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
}

.metric-clickable {
  cursor: pointer;
}

.metric-active {
  border-color: #c20e1a;
  box-shadow: 0 0 0 2px rgba(194, 14, 26, 0.14);
  background: #fffafa;
}

.metric-icon-box {
  width: 46px;
  height: 46px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.icon-red {
  background: #FFF1F2;
  color: #C20E1A;
  border: 1px solid #FECDD3;
}

.icon-indigo {
  background: #EEF2FF;
  color: #4F46E5;
  border: 1px solid #C7D2FE;
}

.icon-blue {
  background: #F0F9FF;
  color: #0284C7;
  border: 1px solid #BAE6FD;
}

.icon-amber {
  background: #FEF3C7;
  color: #D97706;
  border: 1px solid #FDE68A;
}

.icon-svg {
  width: 22px;
  height: 22px;
  stroke: currentColor;
  stroke-width: 2;
  stroke-linecap: round;
  stroke-linejoin: round;
  fill: none;
}

.metric-body {
  display: flex;
  flex-direction: column;
}

.metric-label {
  font-size: 0.78rem;
  font-weight: 600;
  color: #64748B;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.metric-val {
  font-size: 1.6rem;
  font-weight: 800;
  color: #0F172A;
  line-height: 1.2;
}

.metric-sub {
  font-size: 0.72rem;
  color: #94A3B8;
}

/* 2. BARRA DE HERRAMIENTAS Y CONTROL */
.toolbar-box {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px 14px 0 0;
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 20px;
  border-bottom: 1px solid #f1f5f9;
}

.toolbar-header-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.section-top-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
}

.section-title {
  font-size: 22px;
  font-weight: 800;
  color: #0F172A;
  letter-spacing: -0.4px;
  line-height: 1.2;
  margin: 0;
}

.section-subtitle {
  font-size: 13.5px;
  color: #64748B;
  margin: 4px 0 0;
}

.btn-primary-create {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #c20e1a;
  color: #ffffff;
  padding: 10px 18px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 700;
  border: none;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(194, 14, 26, 0.22);
  transition: all 0.18s ease;
}

.btn-primary-create:hover {
  background: #9b1d1c;
  transform: translateY(-1px);
  box-shadow: 0 6px 16px rgba(194, 14, 26, 0.32);
}

.btn-primary-create svg {
  width: 17px;
  height: 17px;
}

.filters-action-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.search-input-wrapper {
  position: relative;
  flex: 1;
  max-width: 440px;
}

.search-svg {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  width: 16px;
  height: 16px;
  color: #94a3b8;
  pointer-events: none;
}

.search-input-field {
  width: 100%;
  padding: 10px 38px 10px 40px;
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  font-size: 13px;
  color: #0b1c30;
  outline: none;
  background: #ffffff;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.search-input-field:hover {
  border-color: #c20e1a;
}

.search-input-field:focus {
  border-color: #c20e1a;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.12);
}

.btn-clear-search {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  background: transparent;
  border: none;
  color: #94a3b8;
  font-size: 14px;
  cursor: pointer;
  padding: 2px 6px;
}

.btn-clear-search:hover {
  color: #0b1c30;
}

.filter-pills-bar {
  display: flex;
  align-items: center;
  gap: 6px;
  background: #f1f5f9;
  padding: 4px;
  border-radius: 10px;
}

.filter-pill-button {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  border: none;
  background: transparent;
  padding: 6px 14px;
  font-size: 12px;
  font-weight: 600;
  color: #64748b;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.filter-pill-button:hover {
  color: #0b1c30;
}

.filter-pill-button.active {
  background: #ffffff;
  color: #0b1c30;
  font-weight: 700;
  box-shadow: 0 1px 3px rgba(11, 28, 48, 0.08);
}

.counter-badge {
  background: #e2e8f0;
  color: #475569;
  font-size: 10px;
  padding: 1px 6px;
  border-radius: 10px;
}

.filter-pill-button.active .counter-badge {
  background: #fff1f2;
  color: #c20e1a;
  font-weight: 800;
}

/* 3. TABLA DE USUARIOS (table-layout: fixed ESTRICTO) */
.table-card-wrapper {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-top: none;
  border-radius: 0 0 14px 14px;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(11, 28, 48, 0.03);
}

.users-data-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed; /* OBLIGATORIO: previene toda desalineación */
}

/* Anchos fijos por columna para sumar exactamente 100% */
.col-user { width: 24%; }
.col-role { width: 14%; }
.col-contact { width: 20%; }
.col-academic { width: 22%; }
.col-status { width: 10%; }
.col-actions { width: 10%; }

.th-cell {
  background: #f8fafc;
  padding: 14px 16px;
  font-size: 11px;
  text-transform: uppercase;
  font-weight: 700;
  letter-spacing: 0.6px;
  color: #64748b;
  border-bottom: 1px solid #e2e8f0;
  text-align: left;
}

.td-cell {
  padding: 14px 16px;
  font-size: 13px;
  color: #1e293b;
  border-bottom: 1px solid #f1f5f9;
  vertical-align: middle;
  overflow: hidden;
}

.table-row:last-child .td-cell {
  border-bottom: none;
}

.table-row:hover .td-cell {
  background: #fbfdfe;
}

/* Celda de Usuario */
.user-identity-cell {
  display: flex;
  align-items: center;
  gap: 10px;
  overflow: hidden;
}

.avatar-circle-sm {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 12px;
  flex-shrink: 0;
}

.avatar-admin {
  background: #fee2e2;
  color: #991b1b;
  border: 1px solid #fca5a5;
}

.avatar-monitor {
  background: #dbeafe;
  color: #1e40af;
  border: 1px solid #bfdbfe;
}

.user-name-meta {
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.user-name-text {
  font-weight: 700;
  color: #0b1c30;
  font-size: 13px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.user-email-text {
  font-size: 11px;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Celda de Rol */
.role-chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.3px;
}

.chip-icon {
  width: 13px;
  height: 13px;
}

.role-chip-admin {
  background: #fef2f2;
  color: #991b1b;
  border: 1px solid #fca5a5;
}

.role-chip-monitor {
  background: #eff6ff;
  color: #1e40af;
  border: 1px solid #bfdbfe;
}

/* Celda de Contacto */
.contact-meta {
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.contact-email {
  font-weight: 600;
  color: #0b1c30;
  font-size: 12px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.contact-phone {
  font-size: 11px;
  color: #64748b;
}

/* Celda de Cargo / Perfil Académico con Tag de Ancho Fijo */
.academic-info-cell {
  display: flex;
  flex-direction: column;
  gap: 3px;
  overflow: hidden;
}

.academic-header-line {
  display: flex;
  align-items: center;
  gap: 8px;
  overflow: hidden;
}

/* TAG DE ANCHO Y POSICIÓN FIJA (No cambia su disposición por el texto) */
.fixed-status-tag {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 78px;
  height: 20px;
  flex-shrink: 0;
  border-radius: 4px;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.3px;
  text-transform: uppercase;
}

.tag-student {
  background: #fef3c7;
  color: #92400e;
  border: 1px solid #fcd34d;
}

.tag-official {
  background: #fee2e2;
  color: #991b1b;
  border: 1px solid #fca5a5;
}

.tag-external {
  background: #f1f5f9;
  color: #475569;
  border: 1px solid #cbd5e1;
}

.academic-primary-title {
  font-size: 12px;
  font-weight: 600;
  color: #0b1c30;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  flex: 1;
}

.academic-subtext {
  font-size: 11px;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Celda de Estado */
.status-chip {
  display: inline-flex;
  align-items: center;
  padding: 3px 8px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 700;
}

.chip-active {
  background: #f0fdf4;
  color: #166534;
  border: 1px solid #86efac;
}

.chip-blocked {
  background: #fef2f2;
  color: #991b1b;
  border: 1px solid #fca5a5;
}

/* Celda de Acciones (Editar y Bloquear) */
.table-actions-group {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.btn-table-action {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: #64748b;
  transition: all 0.16s ease;
}

.btn-table-action svg {
  width: 15px;
  height: 15px;
}

.btn-edit:hover {
  border-color: #2563eb;
  background: #eff6ff;
  color: #1e40af;
}

.btn-block:hover {
  border-color: #ef4444;
  background: #fef2f2;
  color: #991b1b;
}

.btn-unblock:hover {
  border-color: #22c55e;
  background: #f0fdf4;
  color: #166534;
}

.text-right {
  text-align: right;
}

/* Estados de carga y vacío */
.empty-state-cell {
  padding: 48px 24px;
  text-align: center;
}

.loading-state-box,
.empty-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  color: #64748b;
}

.spinner-svg {
  width: 28px;
  height: 28px;
  color: #c20e1a;
}

.empty-icon {
  width: 42px;
  height: 42px;
  color: #94a3b8;
}

.empty-title {
  font-size: 14px;
  font-weight: 700;
  color: #0b1c30;
}

.empty-desc {
  font-size: 12px;
  color: #64748b;
}

.text-error {
  color: #dc2626;
  font-weight: 600;
}

.btn-retry {
  margin-top: 8px;
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  padding: 6px 14px;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
}

/* 4. MODAL CREAR / EDITAR USUARIO
   - SIN backdrop-filter: blur (Mantiene el layout visible y definido)
   - Cierre exclusivo por doble clic o botones */
.modal-backdrop-layer {
  position: fixed;
  inset: 0;
  background: rgba(11, 28, 48, 0.45); /* Capa oscura translúcida SIN desenfoque */
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 20px;
}

.modal-card-dialog {
  background: #ffffff;
  border-radius: 16px;
  width: 100%;
  max-width: 660px;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 20px 45px -10px rgba(11, 28, 48, 0.35);
  border: 1px solid #e2e8f0;
  display: flex;
  flex-direction: column;
}

.modal-card-header {
  padding: 22px 26px;
  border-bottom: 1px solid #f1f5f9;
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: sticky;
  top: 0;
  background: #ffffff;
  z-index: 5;
}

.modal-title-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.modal-header-icon-box {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  background: #fff1f2;
  color: #c20e1a;
  border: 1px solid #fecdd3;
  display: flex;
  align-items: center;
  justify-content: center;
}

.modal-header-icon-box svg {
  width: 20px;
  height: 20px;
}

.modal-heading {
  font-size: 17px;
  font-weight: 800;
  color: #0b1c30;
}

.modal-subheading {
  font-size: 12px;
  color: #64748b;
}

.btn-modal-close {
  width: 34px;
  height: 34px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #64748b;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-modal-close:hover {
  background: #fee2e2;
  color: #c20e1a;
  border-color: #fecdd3;
}

.btn-modal-close svg {
  width: 16px;
  height: 16px;
}

.modal-body-form {
  padding: 24px 26px;
  display: flex;
  flex-direction: column;
  gap: 22px;
}

.modal-error-alert {
  display: flex;
  align-items: center;
  gap: 10px;
  background: #fef2f2;
  border: 1px solid #fca5a5;
  color: #991b1b;
  padding: 10px 14px;
  border-radius: 8px;
  font-size: 12.5px;
  font-weight: 600;
}

.modal-error-alert svg {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
}

.form-section-block {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.form-step-tag {
  font-size: 11px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.6px;
  color: #64748b;
}

/* Tarjetas de Rol */
.role-cards-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}

.role-card-option {
  border: 2px solid #e2e8f0;
  border-radius: 12px;
  padding: 14px 16px;
  cursor: pointer;
  display: flex;
  align-items: flex-start;
  gap: 12px;
  background: #ffffff;
  transition: all 0.18s ease;
}

.role-card-option:hover:not(.disabled) {
  border-color: #c20e1a;
  background: #fffafa;
}

.role-card-option.selected {
  border-color: #c20e1a;
  background: #fff8f8;
  box-shadow: 0 3px 10px rgba(194, 14, 26, 0.08);
}

.role-card-option.disabled {
  opacity: 0.55;
  cursor: not-allowed;
  background: #f8fafc;
}

.role-radio-circle {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  border: 2px solid #cbd5e1;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-top: 2px;
  flex-shrink: 0;
}

.role-card-option.selected .role-radio-circle {
  border-color: #c20e1a;
}

.radio-dot {
  width: 8px;
  height: 8px;
  background: #c20e1a;
  border-radius: 50%;
}

.role-title {
  font-size: 13.5px;
  font-weight: 800;
  color: #0b1c30;
}

.role-description {
  font-size: 11px;
  color: #64748b;
  margin-top: 2px;
  line-height: 1.35;
}

/* Campos de Formulario */
.form-fields-grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}

.field-item {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.field-label {
  font-size: 12px;
  font-weight: 700;
  color: #1e293b;
}

.req {
  color: #c20e1a;
}

.field-text-input,
.field-select-input {
  width: 100%;
  padding: 9px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 13px;
  color: #0b1c30;
  background: #ffffff;
  outline: none;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

/* SELECTORES E INPUTS: SUBRAYADO Y FOCO EN ROJO UNIVALLE */
.field-text-input:hover,
.field-select-input:hover {
  border-color: #c20e1a !important;
}

.field-text-input:focus,
.field-select-input:focus {
  border-color: #c20e1a !important;
  outline: none !important;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.14) !important;
}

/* Contenedor específico según rol */
.role-specific-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 18px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.specific-title-row {
  display: flex;
  align-items: center;
  gap: 8px;
}

.specific-icon {
  width: 16px;
  height: 16px;
}

.icon-red { color: #c20e1a; }
.icon-blue { color: #1e40af; }

.specific-title {
  font-size: 13px;
  font-weight: 700;
  color: #0b1c30;
}

/* Switch Estudiante */
.student-switch-box {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 14px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  gap: 16px;
}

.switch-title {
  font-size: 12.5px;
  font-weight: 700;
  color: #0b1c30;
  display: block;
}

.switch-subtitle {
  font-size: 11px;
  color: #64748b;
  margin-top: 1px;
}

.custom-switch-label {
  position: relative;
  display: inline-block;
  width: 42px;
  height: 22px;
  flex-shrink: 0;
}

.custom-switch-label input {
  opacity: 0;
  width: 0;
  height: 0;
}

.switch-slider {
  position: absolute;
  cursor: pointer;
  inset: 0;
  background-color: #cbd5e1;
  transition: 0.25s;
  border-radius: 22px;
}

.switch-slider:before {
  position: absolute;
  content: "";
  height: 16px;
  width: 16px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  transition: 0.25s;
  border-radius: 50%;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
}

.custom-switch-label input:checked + .switch-slider {
  background-color: #c20e1a;
}

.custom-switch-label input:checked + .switch-slider:before {
  transform: translateX(20px);
}

.student-academic-fields {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

/* Pie del modal */
.modal-card-footer {
  padding: 16px 26px;
  border-top: 1px solid #f1f5f9;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  background: #fafafa;
  border-radius: 0 0 16px 16px;
  flex-wrap: wrap;
}

.modal-hint-text {
  font-size: 11px;
  color: #94a3b8;
  font-style: italic;
}

.modal-footer-buttons {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-left: auto;
}

.btn-modal-cancel {
  padding: 9px 16px;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  font-size: 13px;
  font-weight: 600;
  color: #475569;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-modal-cancel:hover:not(:disabled) {
  background: #f1f5f9;
  color: #0b1c30;
}

.btn-modal-submit {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 9px 20px;
  border-radius: 8px;
  border: none;
  background: #c20e1a;
  font-size: 13px;
  font-weight: 700;
  color: #ffffff;
  cursor: pointer;
  box-shadow: 0 3px 10px rgba(194, 14, 26, 0.2);
  transition: all 0.15s ease;
}

.btn-modal-submit:hover:not(:disabled) {
  background: #9b1d1c;
}

.btn-modal-submit:disabled,
.btn-modal-cancel:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* 5. MODAL DE CONFIRMACIÓN DE BLOQUEO / ACTIVACIÓN */
.confirm-dialog-card {
  background: #ffffff;
  border-radius: 14px;
  width: 100%;
  max-width: 440px;
  padding: 24px;
  box-shadow: 0 20px 45px -10px rgba(11, 28, 48, 0.35);
  border: 1px solid #e2e8f0;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.confirm-icon-box {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 14px;
}

.confirm-icon-box svg {
  width: 24px;
  height: 24px;
}

.icon-warn {
  background: #fef2f2;
  color: #c20e1a;
  border: 1px solid #fecdd3;
}

.icon-info {
  background: #f0fdf4;
  color: #166534;
  border: 1px solid #bbf7d0;
}

.confirm-heading {
  font-size: 16px;
  font-weight: 800;
  color: #0b1c30;
  margin-bottom: 8px;
}

.confirm-text {
  font-size: 12.5px;
  color: #64748b;
  line-height: 1.45;
  margin-bottom: 20px;
}

.confirm-actions-row {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  width: 100%;
}

.btn-confirm-action {
  padding: 9px 18px;
  border-radius: 8px;
  border: none;
  font-size: 13px;
  font-weight: 700;
  color: #ffffff;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-danger-confirm {
  background: #c20e1a;
  box-shadow: 0 3px 10px rgba(194, 14, 26, 0.25);
}

.btn-danger-confirm:hover:not(:disabled) {
  background: #9b1d1c;
}

.btn-success-confirm {
  background: #16a34a;
  box-shadow: 0 3px 10px rgba(22, 163, 74, 0.25);
}

.btn-success-confirm:hover:not(:disabled) {
  background: #15803d;
}

/* 6. TOAST NOTIFICACIÓN FLOTANTE */
.toast-floating-alert {
  position: fixed;
  bottom: 28px;
  right: 28px;
  background: #0b1c30;
  color: #ffffff;
  padding: 12px 18px;
  border-radius: 10px;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.35);
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13px;
  font-weight: 600;
  z-index: 2000;
}

.toast-floating-alert.success .toast-svg {
  color: #10b981;
}

.toast-floating-alert.error .toast-svg {
  color: #ef4444;
}

.toast-svg {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
}

/* Animaciones */
.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.spinner-svg-inline {
  width: 16px;
  height: 16px;
}

.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.2s ease;
}
.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

.slide-fade-enter-active {
  transition: all 0.2s ease-out;
}
.slide-fade-leave-active {
  transition: all 0.15s ease-in;
}
.slide-fade-enter-from,
.slide-fade-leave-to {
  transform: translateY(-6px);
  opacity: 0;
}

.toast-slide-enter-active {
  transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
.toast-slide-leave-active {
  transition: all 0.2s ease-in;
}
.toast-slide-enter-from,
.toast-slide-leave-to {
  transform: translateY(20px);
  opacity: 0;
}

/* Estilos de Permisos de Monitores en Tabla y Modal */
.table-monitor-perms {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 6px;
}

.table-perm-pill {
  display: inline-block;
  font-size: 10px;
  font-weight: 700;
  text-transform: capitalize;
  padding: 1px 6px;
  border-radius: 4px;
  background-color: #f1f5f9;
  color: #475569;
  border: 1px solid #e2e8f0;
}

.permissions-management-block {
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px dashed #e2e8f0;
}

.permissions-header-box {
  margin-bottom: 12px;
}

.permissions-subtitle {
  font-size: 12px;
  color: #64748b;
  margin-top: 4px;
  line-height: 1.4;
}

.perm-subgroup {
  margin-bottom: 16px;
}

.permissions-section-label {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  font-weight: 700;
  color: #0b1c30;
  margin-bottom: 8px;
}

.permissions-section-label.label-locked {
  color: #64748b;
  margin-top: 16px;
}

.subgroup-icon {
  width: 14px;
  height: 14px;
}

.icon-delegable {
  color: #16a34a;
}

.icon-locked {
  color: #94a3b8;
}

.permissions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 10px;
}

.perm-select-card {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 8px;
  border: 1.5px solid #e2e8f0;
  background: #ffffff;
  cursor: pointer;
  transition: all 0.2s ease;
  user-select: none;
}

.perm-select-card:hover {
  border-color: #cbd5e1;
  background: #f8fafc;
}

.perm-select-card.active {
  border-color: #c20e1a;
  background: #fffbfb;
  box-shadow: 0 2px 6px rgba(194, 14, 26, 0.08);
}

.perm-checkbox-custom {
  width: 18px;
  height: 18px;
  border-radius: 4px;
  border: 1.5px solid #cbd5e1;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-top: 2px;
  background: #ffffff;
  transition: all 0.15s ease;
}

.perm-checkbox-custom.checked {
  background: #c20e1a;
  border-color: #c20e1a;
  color: #ffffff;
}

.perm-checkbox-custom svg {
  width: 12px;
  height: 12px;
  stroke: #ffffff;
}

.perm-card-texts {
  display: flex;
  flex-direction: column;
}

.perm-card-name {
  font-size: 13px;
  font-weight: 700;
  color: #0b1c30;
}

.perm-card-desc {
  font-size: 11px;
  color: #64748b;
  margin-top: 2px;
  line-height: 1.3;
}

.card-locked {
  background: #f8fafc;
  border-color: #e2e8f0;
  cursor: not-allowed;
  opacity: 0.8;
}

.card-locked:hover {
  border-color: #e2e8f0;
  background: #f8fafc;
}

.perm-lock-icon {
  width: 18px;
  height: 18px;
  color: #94a3b8;
  flex-shrink: 0;
  margin-top: 2px;
}

.perm-lock-icon svg {
  width: 16px;
  height: 16px;
}

.perm-card-title-locked {
  display: flex;
  align-items: center;
  gap: 6px;
}

.badge-locked-pill {
  font-size: 9px;
  font-weight: 800;
  text-transform: uppercase;
  padding: 1px 5px;
  border-radius: 4px;
  background: #fee2e2;
  color: #991b1b;
  letter-spacing: 0.3px;
}

.text-muted {
  color: #64748b !important;
}

@media (max-width: 1100px) {
  .kpi-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 640px) {
  .kpi-grid {
    grid-template-columns: 1fr;
  }
  .role-cards-grid,
  .form-fields-grid-2 {
    grid-template-columns: 1fr;
  }
}

.password-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.field-text-input.has-eye-btn {
  padding-right: 40px;
}

.btn-toggle-eye {
  position: absolute;
  right: 10px;
  background: transparent;
  border: none;
  color: #64748b;
  cursor: pointer;
  padding: 4px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 4px;
}

.btn-toggle-eye:hover {
  color: #0b1c30;
}

.btn-toggle-eye svg {
  width: 17px;
  height: 17px;
}

.password-format-hint {
  display: block;
  margin-top: 4px;
  font-size: 0.74rem;
  color: #64748b;
  line-height: 1.35;
}

.match-hint {
  display: block;
  margin-top: 4px;
  font-size: 0.76rem;
  font-weight: 700;
}

.match-hint.match-ok {
  color: #059669;
}

.match-hint.match-err {
  color: #dc2626;
}

.pass-rules-list {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 12px;
  margin-top: 6px;
}

.pass-rule-item {
  font-size: 0.74rem;
  font-weight: 600;
}

.pass-rule-item.ok {
  color: #059669;
}

.pass-rule-item.err {
  color: #dc2626;
}
</style>
