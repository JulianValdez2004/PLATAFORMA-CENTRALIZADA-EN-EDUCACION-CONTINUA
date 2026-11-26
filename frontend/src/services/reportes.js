import apiClient from './api'

/**
 * Descarga el reporte integral en formato Excel (.xlsx) para una oferta académica.
 * @param {number|string} ofertaId ID de la oferta académica
 * @param {string} [nombrePrograma] Nombre de la oferta para fallback de nombre de archivo
 */
export async function descargarReporteExcelOferta(ofertaId, nombrePrograma = '') {
  if (!ofertaId) {
    throw new Error('ID de oferta inválido')
  }

  const response = await apiClient.get(`/admin/ofertas/${ofertaId}/exportar-excel`, {
    responseType: 'blob',
    headers: {
      Accept: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    },
  })

  let filename = `Reporte_SIA_${nombrePrograma ? nombrePrograma.replace(/[^a-zA-Z0-9_\-]/g, '_') : ofertaId}.xlsx`
  const disposition = response.headers?.['content-disposition'] || response.headers?.['Content-Disposition'] || ''
  if (disposition && disposition.includes('filename=')) {
    const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/)
    if (match && match[1]) {
      filename = match[1].replace(/['"]/g, '').trim()
    }
  }

  const blob = new Blob([response.data], {
    type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
  })
  const url = window.URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  document.body.appendChild(a)
  a.click()
  a.remove()
  window.URL.revokeObjectURL(url)
  return filename
}
