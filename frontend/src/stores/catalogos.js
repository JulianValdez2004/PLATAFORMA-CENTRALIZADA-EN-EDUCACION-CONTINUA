import { defineStore } from 'pinia'
import { ref } from 'vue'
import apiClient from '../services/api'

export const useCatalogosStore = defineStore('catalogos', () => {
  const roles = ref([])
  const tiposAspirantes = ref([])
  const tiposDocumento = ref([])
  const cargando = ref(false)
  const error = ref(null)

  async function cargarCatalogos() {
    cargando.value = true
    error.value = null
    try {
      const response = await apiClient.get('/catalogos')
      roles.value = response.data.roles
      tiposAspirantes.value = response.data.tipos_aspirantes
      tiposDocumento.value = response.data.tipos_documento
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Error al conectar con la API'
    } finally {
      cargando.value = false
    }
  }

  return {
    roles,
    tiposAspirantes,
    tiposDocumento,
    cargando,
    error,
    cargarCatalogos,
  }
})
