import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1',
  timeout: 10000,
  headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('compasso_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  const activeProfile = localStorage.getItem('compasso_active_profile')
  if (activeProfile) config.headers['X-Active-Profile'] = activeProfile
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const fields = error.response?.data?.error?.fields
    const fieldMessage = fields ? Object.values(fields).flat()[0] : null
    error.userMessage = fieldMessage || error.response?.data?.error?.message || 'Não foi possível falar com o servidor. Tente novamente.'
    return Promise.reject(error)
  },
)

export function login(credentials) {
  return api.post('/login', credentials)
}

export function register(data) {
  return api.post('/register', data)
}

export function logout() {
  return api.post('/logout')
}

export function twoFactorSetup() {
  return api.post('/2fa/setup')
}

export function twoFactorVerify(code) {
  return api.post('/2fa/verify', { code })
}

export function twoFactorRecovery(recoveryCode) {
  return api.post('/2fa/recovery', { recovery_code: recoveryCode })
}

export default api

export function uploadAttachment(file, { attachableType, attachableId } = {}) {
  const form = new FormData()
  form.append('file', file)
  if (attachableType) form.append('attachable_type', attachableType)
  if (attachableId) form.append('attachable_id', attachableId)
  return api.post('/attachments', form, { headers: { 'Content-Type': 'multipart/form-data' }, timeout: 60000 })
}

export function attachmentLink(id) {
  return api.get(`/attachments/${id}/download`)
}
