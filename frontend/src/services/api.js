import axios from 'axios'

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
  timeout: 60000,
})

// Interceptor de respuesta para seguridad, control de actividad y revocación de sesión
apiClient.interceptors.response.use(
  (response) => {
    if (localStorage.getItem('sia_token') && !String(response.config?.url || '').includes('realtime-poll')) {
      localStorage.setItem('sia_last_activity', String(Date.now()))
    }
    return response
  },
  (error) => {
    if (error.response && error.response.status === 401) {
      // Token revocado, manipulado o vencido: purga inmediata de credenciales locales
      localStorage.removeItem('sia_token')
      localStorage.removeItem('sia_user')
      localStorage.removeItem('sia_last_activity')
      localStorage.removeItem('sia_inactivity_minutes')
      sessionStorage.clear()
      delete apiClient.defaults.headers.common['Authorization']

      // Si nos encontramos en una vista protegida, redirigir a login
      const currentPath = window.location.pathname
      if (currentPath !== '/login' && currentPath !== '/' && currentPath !== '/registro') {
        window.location.href = '/login?expired=1'
      }
    }
    return Promise.reject(error)
  }
)

export default apiClient
