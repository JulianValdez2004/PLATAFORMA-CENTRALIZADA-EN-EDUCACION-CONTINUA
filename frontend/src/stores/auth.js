import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import apiClient from '../services/api'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('sia_token') || null)
  const user = ref(JSON.parse(localStorage.getItem('sia_user') || 'null'))
  const loading = ref(false)
  const error = ref(null)

  const isAuthenticated = computed(() => !!token.value)
  const userRole = computed(() => user.value?.rol || '')

  // Inicializar token en axios si existe
  if (token.value) {
    apiClient.defaults.headers.common['Authorization'] = `Bearer ${token.value}`
  }

  async function login(credentials) {
    loading.value = true
    error.value = null

    try {
      const response = await apiClient.post('/auth/login', {
        login: credentials.login,
        password: credentials.password,
        rol: credentials.rol,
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

  function logout() {
    token.value = null
    user.value = null
    localStorage.removeItem('sia_token')
    localStorage.removeItem('sia_user')
    delete apiClient.defaults.headers.common['Authorization']
  }

  return {
    token,
    user,
    loading,
    error,
    isAuthenticated,
    userRole,
    login,
    logout,
  }
})
