import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import apiClient from '../services/api'

export const useOfertasStore = defineStore('ofertas', () => {
  const ofertas = ref([
    {
      oferta_academica_id: 1,
      nombre: 'Fundamentos de programación',
      descripcion: 'Aprende las bases de la lógica computacional, algoritmos y estructuras de datos utilizando Python.',
      modalidad: 'Virtual',
      area: 'Tecnología',
      intensidad_horaria: 40,
      precio_base: 350000,
      periodo_academico: '2026-1',
      categoria: { nombre: 'Cursos' },
    },
    {
      oferta_academica_id: 2,
      nombre: 'Gestión de proyectos',
      descripcion: 'Dirección y gestión de proyectos bajo estándares PMI y marcos de agilidad como Scrum aplicados a la región.',
      modalidad: 'Presencial',
      area: 'Negocios',
      intensidad_horaria: 32,
      precio_base: 420000,
      periodo_academico: '2026-1',
      categoria: { nombre: 'Cursos' },
    },
    {
      oferta_academica_id: 3,
      nombre: 'Diseño de experiencias UX',
      descripcion: 'Diseño centrado en el usuario, investigación de audiencias, prototipado interactivo en Figma y pruebas de usabilidad.',
      modalidad: 'Virtual',
      area: 'Diseño',
      intensidad_horaria: 36,
      precio_base: 380000,
      periodo_academico: '2026-1',
      categoria: { nombre: 'Cursos' },
    },
    {
      oferta_academica_id: 4,
      nombre: 'Marketing digital',
      descripcion: 'Estrategias de posicionamiento digital, SEO/SEM, gestión de campañas en Meta/Google y análisis de métricas ROI.',
      modalidad: 'Presencial',
      area: 'Negocios',
      intensidad_horaria: 28,
      precio_base: 310000,
      periodo_academico: '2026-1',
      categoria: { nombre: 'Cursos' },
    },
    {
      oferta_academica_id: 5,
      nombre: 'Análisis de datos',
      descripcion: 'Transformación de datos, modelado relacional y construcción de tableros de control con SQL y Power BI.',
      modalidad: 'Virtual',
      area: 'Tecnología',
      intensidad_horaria: 48,
      precio_base: 460000,
      periodo_academico: '2026-1',
      categoria: { nombre: 'Cursos' },
    },
    {
      oferta_academica_id: 6,
      nombre: 'Comunicación efectiva',
      descripcion: 'Desarrollo de habilidades de expresión oral, negociación, persuasión, redacción ejecutiva y oratoria moderna.',
      modalidad: 'Presencial',
      area: 'Salud',
      intensidad_horaria: 24,
      precio_base: 250000,
      periodo_academico: '2026-1',
      categoria: { nombre: 'Cursos' },
    },
  ])

  const cargando = ref(false)
  const error = ref(null)

  // Filtros activos
  const filtroModalidad = ref('Todas')
  const filtroArea = ref('Todas')
  const filtroDuracion = ref('Cualquier duración')
  const busquedaTexto = ref('')

  async function cargarOfertas() {
    cargando.value = true
    error.value = null
    try {
      const response = await apiClient.get('/ofertas')
      if (response.data?.data && response.data.data.length > 0) {
        ofertas.value = response.data.data
      }
    } catch (err) {
      console.warn('API no disponible o error cargando ofertas, usando datos predeterminados:', err.message)
      error.value = 'Conectado en modo local con catálogo institucional predeterminado.'
    } finally {
      cargando.value = false
    }
  }

  function limpiarFiltros() {
    filtroModalidad.value = 'Todas'
    filtroArea.value = 'Todas'
    filtroDuracion.value = 'Cualquier duración'
    busquedaTexto.value = ''
  }

  const ofertasFiltradas = computed(() => {
    return ofertas.value.filter((item) => {
      // Filtro modalidad
      if (filtroModalidad.value !== 'Todas' && item.modalidad?.toLowerCase() !== filtroModalidad.value.toLowerCase()) {
        return false
      }
      // Filtro área
      if (filtroArea.value !== 'Todas' && item.area?.toLowerCase() !== filtroArea.value.toLowerCase()) {
        return false
      }
      // Filtro duración
      if (filtroDuracion.value === 'Corto (< 30 horas)' && item.intensidad_horaria >= 30) {
        return false
      }
      if (filtroDuracion.value === 'Medio (30-40 horas)' && (item.intensidad_horaria < 30 || item.intensidad_horaria > 40)) {
        return false
      }
      if (filtroDuracion.value === 'Extendido (> 40 horas)' && item.intensidad_horaria <= 40) {
        return false
      }
      // Búsqueda de texto
      if (busquedaTexto.value.trim() !== '') {
        const query = busquedaTexto.value.toLowerCase()
        const matchesNombre = item.nombre.toLowerCase().includes(query)
        const matchesDesc = (item.descripcion || '').toLowerCase().includes(query)
        if (!matchesNombre && !matchesDesc) return false
      }
      return true
    })
  })

  return {
    ofertas,
    ofertasFiltradas,
    cargando,
    error,
    filtroModalidad,
    filtroArea,
    filtroDuracion,
    busquedaTexto,
    cargarOfertas,
    limpiarFiltros,
  }
})
