import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import apiClient from '../services/api'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('sia_token') || null)
  const user = ref(JSON.parse(localStorage.getItem('sia_user') || 'null'))
  const loading = ref(false)
  const error = ref(null)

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

      apiClient.defaults.headers.common['Authorization'] = `Bearer ${data.access_token}`

      return { success: true, data }
    } catch (err) {
      const message = err.response?.data?.error || err.response?.data?.message || 'Error al validar credenciales en el servidor.'
      error.value = message
      return { success: false, error: message }
    } finally {
      loading.value = false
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

  async function logout() {
    loading.value = true
    try {
      if (token.value) {
        await apiClient.post('/auth/logout')
      }
    } catch (err) {
      // Invalida de forma silenciosa si el token ya expiró en el servidor
      console.warn('Logout en servidor advertencia:', err?.response?.data || err.message)
    } finally {
      token.value = null
      user.value = null
      localStorage.removeItem('sia_token')
      localStorage.removeItem('sia_user')
      sessionStorage.clear()
      delete apiClient.defaults.headers.common['Authorization']
      loading.value = false
    }
  }

  return {
    token,
    user,
    loading,
    error,
    isAuthenticated,
    userRole,
    isAdmin,
    isAspirante,
    isMonitor,
    monitorPermisos,
    tienePermiso,
    login,
    register,
    logout,
  }
})
