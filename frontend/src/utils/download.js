import api from '../api/axios'

export async function downloadFile(endpoint, params = {}, fallbackFilename = 'report') {
  try {
    const response = await api.get(endpoint, {
      params,
      responseType: 'blob',
    })

    const disposition = response.headers['content-disposition'] || ''
    const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/)
    const filename = match ? match[1].replace(/['"]/g, '') : fallbackFilename

    const url = window.URL.createObjectURL(new Blob([response.data]))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', filename)
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(url)
  } catch (err) {
    if (err.response?.data instanceof Blob) {
      const text = await err.response.data.text()
      try {
        const json = JSON.parse(text)
        throw new Error(json.message || 'Export failed on server.')
      } catch {
        throw new Error(text || 'Export failed on server.')
      }
    }
    throw err
  }
}