import { useCallback } from 'react'
import { useNavigate } from 'react-router-dom'
import { clearSession } from '../services/api'

/** Sessão do master vencida ou revogada: volta para a entrada pedindo login e 2FA de novo. */
export function useAdminGuard() {
  const navigate = useNavigate()
  return useCallback((err) => {
    if (err?.response?.status !== 401 && err?.response?.status !== 403) return false
    clearSession()
    localStorage.removeItem('compasso_admin_login')
    navigate('/admin?erro=expirou', { replace: true })
    return true
  }, [navigate])
}
