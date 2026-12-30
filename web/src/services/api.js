import axios from 'axios'
import { deviceLabel } from '../utils/format'

export const FULL_TOKEN = 'compasso_token'
export const PENDING_TOKEN = 'compasso_pending_token'
/** Chave do aparelho confiável (30 dias sem pedir o código). Sobrevive ao sair. */
export const DEVICE_TOKEN = 'compasso_device_token'

/** Depois da senha: guarda só o token provisório (não abre o sistema). */
export function startPendingSession(token) {
  localStorage.removeItem(FULL_TOKEN)
  localStorage.setItem(PENDING_TOKEN, token)
}

/** Depois do código 2FA: troca o provisório pelo completo. */
export function finishTwoFactor(token, deviceToken) {
  localStorage.removeItem(PENDING_TOKEN)
  localStorage.setItem(FULL_TOKEN, token)
  if (deviceToken) localStorage.setItem(DEVICE_TOKEN, deviceToken)
}

export function clearSession() {
  localStorage.removeItem(PENDING_TOKEN)
  localStorage.removeItem(FULL_TOKEN)
}

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1',
  timeout: 10000,
  headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
})

api.interceptors.request.use((config) => {
  // Rotas /2fa usam o token provisório do login; o resto, o token completo.
  const key = config.url?.startsWith('/2fa/') ? PENDING_TOKEN : FULL_TOKEN
  const token = localStorage.getItem(key)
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
    // Termos novos ou exclusão pendente (T-101): leva para a tela da conta.
    const code = error.response?.data?.error?.code
    // Não redireciona nas páginas públicas: a pessoa precisa conseguir ler os termos antes de aceitar.
    const path = window.location.hash.replace(/^#/, '').split('?')[0]
    const exempt = ['/conta/pendente', '/termos', '/privacidade', '/login', '/register', '/admin'].includes(path)
    if ((code === 'terms_required' || code === 'account_frozen') && !exempt) {
      window.location.hash = '#/conta/pendente'
    }
    return Promise.reject(error)
  },
)

export function login(credentials) {
  const deviceToken = localStorage.getItem(DEVICE_TOKEN)
  return api.post('/login', deviceToken ? { ...credentials, device_token: deviceToken } : credentials)
}

export function register(data) { // data inclui accept_terms

  return api.post('/register', data)
}

export function logout() {
  return api.post('/logout')
}

export function twoFactorSetup() {
  return api.post('/2fa/setup')
}

export function twoFactorVerify(code, trustDevice = true) {
  return api.post('/2fa/verify', { code, trust_device: trustDevice, device_name: deviceLabel() })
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
