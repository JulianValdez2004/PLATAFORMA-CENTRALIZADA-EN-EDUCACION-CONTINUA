import { defineStore } from 'pinia'
import { ref } from 'vue'
import apiClient from '../services/api'

export const useSoporteStore = defineStore('soporte', () => {
  const mostrarModalAyuda = ref(false)
  const cargando = ref(false)
  const error = ref('')

  // Valores predeterminados institucionales de Univalle Seccional Palmira
  const infoSoporte = ref({
    titulo: 'Ayuda y Soporte Institucional',
    descripcion: 'El Sistema Integrado de Educación Continua de la Universidad del Valle Seccional Palmira permite consultar la oferta académica, inscribirse en línea y gestionar certificaciones oficiales.',
    direccion: 'Carrera 31 # 44-53, Palmira, Valle del Cauca. Edificio Administrativo - Coordinación de Extensión.',
    correo_soporte: 'educacioncontinua.palmira@correounivalle.edu.co',
    telefono_pbx: '+57 (602) 271 8000 Ext. 3100 / 3105',
    horario_atencion: 'Lunes a Viernes de 8:00 a.m. a 12:00 m. y de 2:00 p.m. a 6:00 p.m.',
    whatsapp: '+57 315 777 0001',
    enlace_preguntas_frecuentes: 'https://palmira.univalle.edu.co/educacion-continua',
    url_politica_datos: 'https://www.univalle.edu.co/politica-de-tratamiento-de-la-informacion-personal',
    actualizado_en: null,
  })

  function abrirModalAyuda() {
    mostrarModalAyuda.value = true
    // Si no se ha cargado la configuración de la BD, recargarla
    if (!infoSoporte.value.actualizado_en) {
      cargarConfiguracionSoporte()
    }
  }

  function cerrarModalAyuda() {
    mostrarModalAyuda.value = false
  }

  async function cargarConfiguracionSoporte() {
    cargando.value = true
    error.value = ''
    try {
      const res = await apiClient.get('/configuracion/soporte')
      if (res.data?.data) {
        infoSoporte.value = { ...infoSoporte.value, ...res.data.data }
      }
    } catch (err) {
      console.warn('No se pudo cargar la configuración de soporte desde el servidor, usando valores base:', err)
    } finally {
      cargando.value = false
    }
  }

  async function guardarConfiguracionSoporte(payload) {
    cargando.value = true
    error.value = ''
    try {
      const res = await apiClient.put('/admin/configuracion/soporte', payload)
      if (res.data?.data) {
        infoSoporte.value = { ...infoSoporte.value, ...res.data.data }
      }
      return { exito: true, mensaje: res.data?.mensaje || 'Configuración guardada exitosamente.' }
    } catch (err) {
      const msg = err.response?.data?.message || err.response?.data?.error || 'Error al guardar la configuración de soporte.'
      error.value = msg
      return { exito: false, mensaje: msg }
    } finally {
      cargando.value = false
    }
  }

  return {
    mostrarModalAyuda,
    cargando,
    error,
    infoSoporte,
    abrirModalAyuda,
    cerrarModalAyuda,
    cargarConfiguracionSoporte,
    guardarConfiguracionSoporte,
  }
})
