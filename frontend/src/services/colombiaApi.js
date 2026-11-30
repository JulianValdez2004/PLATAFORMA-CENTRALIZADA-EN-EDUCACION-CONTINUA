import axios from 'axios'

const API_COLOMBIA_BASE = 'https://api-colombia.com/api/v1'

let departamentosCache = null
const ciudadesPorDepartamentoCache = new Map()

/**
 * Obtiene los departamentos de Colombia desde api-colombia.com ordenados alfabéticamente.
 * @returns {Promise<Array<{id: number, name: string}>>}
 */
export async function obtenerDepartamentosColombia() {
  if (departamentosCache) {
    return departamentosCache
  }
  const { data } = await axios.get(`${API_COLOMBIA_BASE}/Department`, { timeout: 15000 })
  const lista = Array.isArray(data)
    ? data
        .map((d) => ({ id: d.id, name: String(d.name || '').trim() }))
        .filter((d) => d.id && d.name)
        .sort((a, b) => a.name.localeCompare(b.name, 'es'))
    : []
  departamentosCache = lista
  return lista
}

/**
 * Obtiene los municipios/ciudades de un departamento dado desde api-colombia.com.
 * @param {number|string} departmentId
 * @returns {Promise<Array<{id: number, name: string}>>}
 */
export async function obtenerCiudadesPorDepartamento(departmentId) {
  if (!departmentId) return []
  const key = String(departmentId)
  if (ciudadesPorDepartamentoCache.has(key)) {
    return ciudadesPorDepartamentoCache.get(key)
  }
  const { data } = await axios.get(`${API_COLOMBIA_BASE}/Department/${key}/cities`, { timeout: 15000 })
  const lista = Array.isArray(data)
    ? data
        .map((c) => ({ id: c.id, name: String(c.name || '').trim() }))
        .filter((c) => c.id && c.name)
        .sort((a, b) => a.name.localeCompare(b.name, 'es'))
    : []
  ciudadesPorDepartamentoCache.set(key, lista)
  return lista
}
