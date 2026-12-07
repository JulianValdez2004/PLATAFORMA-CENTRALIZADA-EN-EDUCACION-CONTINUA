import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import apiClient from '../services/api'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('sia_token') || null)
  const user = ref(JSON.parse(localStorage.getItem('sia_user') || 'null'))
  const loading = ref(false)
  const authTransition = ref(null)
  const error = ref(null)
  const mostrarConfigAspirante = ref(false)

  function abrirConfigAspirante() {
    mostrarConfigAspirante.value = true
  }

  function cerrarConfigAspirante() {
    mostrarConfigAspirante.value = false
  }

  async function refrescarUsuario() {
    if (!token.value) return null
    try {
      const res = await apiClient.get('/auth/me')
      if (res.data?.usuario) {
        user.value = res.data.usuario
        localStorage.setItem('sia_user', JSON.stringify(res.data.usuario))
        return res.data.usuario
      }
    } catch {
      // Silencioso
    }
    return null
  }

  async function actualizarPerfil(payload) {
    const res = await apiClient.put('/auth/perfil', payload)
    if (res.data?.usuario) {
      user.value = res.data.usuario
      localStorage.setItem('sia_user', JSON.stringify(res.data.usuario))
    }
    return res.data
  }

  const LAST_ACTIVITY_KEY = 'sia_last_activity'
  const INACTIVITY_MINUTES_KEY = 'sia_inactivity_minutes'

  const isAuthenticated = computed(() => !!token.value)
  const userRole = computed(() => {
    return user.value?.perfil_activo || (typeof user.value?.rol === 'string' ? user.value?.rol : user.value?.rol?.nombre) || ''
  })
  const isAdmin = computed(() => {
    const rol = userRole.value.toLowerCase()
    return ['administrador', 'superadmin', 'coordinador_educacion_continua', 'analista_financiero'].includes(rol)
  })
  const isAspirante = computed(() => {
    const rol = userRole.value.toLowerCase()
    return rol === 'aspirante'
  })
  const isMonitor = computed(() => {
    const rol = userRole.value.toLowerCase()
    return ['monitor', 'revisor_documental'].includes(rol)
  })

  // 4 horas (240 min) para administradores y monitores; 30 min para aspirantes
  const inactividadMaxMs = computed(() => {
    const storedMin = Number(localStorage.getItem(INACTIVITY_MINUTES_KEY))
    if (storedMin > 0) {
      return storedMin * 60 * 1000
    }
    return (isAdmin.value || isMonitor.value) ? 240 * 60 * 1000 : 30 * 60 * 1000
  })

  function registrarActividad() {
    if (!token.value) return
    localStorage.setItem(LAST_ACTIVITY_KEY, String(Date.now()))
  }

  function sincronizarDesdeStorage() {
    const storedToken = localStorage.getItem('sia_token') || null
    const storedUser = JSON.parse(localStorage.getItem('sia_user') || 'null')
    token.value = storedToken
    user.value = storedUser
    if (storedToken) {
      apiClient.defaults.headers.common['Authorization'] = `Bearer ${storedToken}`
    } else {
      delete apiClient.defaults.headers.common['Authorization']
    }
  }

  async function verificarInactividad() {
    if (!token.value) return false
    const lastRaw = localStorage.getItem(LAST_ACTIVITY_KEY)
    if (!lastRaw) {
      registrarActividad()
      return false
    }
    const elapsed = Date.now() - Number(lastRaw)
    if (elapsed >= inactividadMaxMs.value) {
      await logout(true)
      return true
    }
    return false
  }
  const monitorPermisos = computed(() => {
    if (isAdmin.value) {
      return ['resumen', 'programas', 'inscripciones', 'aspirantes', 'docentes', 'usuarios', 'parametros', 'reportes', 'configuracion']
    }
    const perms = user.value?.monitor?.permisos
    if (Array.isArray(perms) && perms.length > 0) {
      return perms
    }
    return ['resumen', 'inscripciones', 'aspirantes']
  })

  function tienePermiso(seccion) {
    if (isAdmin.value) return true
    if (!isMonitor.value) return false
    return monitorPermisos.value.includes(seccion)
  }

  // Inicializar token en axios si existe
  if (token.value) {
    apiClient.defaults.headers.common['Authorization'] = `Bearer ${token.value}`
  }

  async function login(credentials, maybePassword, maybeRol) {
    loading.value = true
    authTransition.value = 'login'
    error.value = null

    const payload = typeof credentials === 'object' && credentials !== null
      ? credentials
      : { login: credentials, password: maybePassword, rol: maybeRol }

    try {
      const response = await apiClient.post('/auth/login', {
        login: payload.login,
        password: payload.password,
        rol: payload.rol,
      })

      const data = response.data
      token.value = data.access_token
      user.value = data.usuario

      localStorage.setItem('sia_token', data.access_token)
      localStorage.setItem('sia_user', JSON.stringify(data.usuario))
      if (data.inactividad_minutos) {
        localStorage.setItem(INACTIVITY_MINUTES_KEY, String(data.inactividad_minutos))
      } else {
        localStorage.removeItem(INACTIVITY_MINUTES_KEY)
      }
      registrarActividad()

      apiClient.defaults.headers.common['Authorization'] = `Bearer ${data.access_token}`
      await new Promise((resolve) => setTimeout(resolve, 350))

      return { success: true, data }
    } catch (err) {
      const message = err.response?.data?.error || err.response?.data?.message || 'Error al validar credenciales en el servidor.'
      error.value = message
      return {
        success: false,
        error: message,
        status: err.response?.status,
        data: err.response?.data,
      }
    } finally {
      loading.value = false
      authTransition.value = null
    }
  }

  async function register(payload) {
    loading.value = true
    error.value = null

    try {
      const response = await apiClient.post('/auth/registro', payload)
      const data = response.data

      token.value = data.access_token
      user.value = data.usuario

      localStorage.setItem('sia_token', data.access_token)
      localStorage.setItem('sia_user', JSON.stringify(data.usuario))
      if (data.inactividad_minutos) {
        localStorage.setItem(INACTIVITY_MINUTES_KEY, String(data.inactividad_minutos))
      } else {
        localStorage.removeItem(INACTIVITY_MINUTES_KEY)
      }
      registrarActividad()

      apiClient.defaults.headers.common['Authorization'] = `Bearer ${data.access_token}`

      return { success: true, data }
    } catch (err) {
      const message = err.response?.data?.error || err.response?.data?.message || 'Error al procesar el registro en el servidor.'
      error.value = message
      return { success: false, error: message }
    } finally {
      loading.value = false
    }
  }

  async function logout(soloLocal = false) {
    loading.value = true
    authTransition.value = 'logout'
    const inicio = Date.now()
    try {
      if (!soloLocal && token.value) {
        await apiClient.post('/auth/logout')
      }
    } catch (err) {
      // Invalida de forma silenciosa si el token ya expiró en el servidor
      console.warn('Logout en servidor advertencia:', err?.response?.data || err.message)
    } finally {
      const restante = Math.max(0, 400 - (Date.now() - inicio))
      if (restante > 0) {
        await new Promise((resolve) => setTimeout(resolve, restante))
      }
      token.value = null
      user.value = null
      localStorage.removeItem('sia_token')
      localStorage.removeItem('sia_user')
      localStorage.removeItem(LAST_ACTIVITY_KEY)
      localStorage.removeItem(INACTIVITY_MINUTES_KEY)
      sessionStorage.clear()
      delete apiClient.defaults.headers.common['Authorization']
      loading.value = false
      authTransition.value = null
    }
  }

  return {
    token,
    user,
    loading,
    authTransition,
    error,
    isAuthenticated,
    userRole,
    isAdmin,
    isAspirante,
    isMonitor,
    monitorPermisos,
    inactividadMaxMs,
    mostrarConfigAspirante,
    tienePermiso,
    abrirConfigAspirante,
    cerrarConfigAspirante,
    refrescarUsuario,
    actualizarPerfil,
    registrarActividad,
    sincronizarDesdeStorage,
    verificarInactividad,
    login,
    register,
    logout,
  }
})
