import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import { useLocation } from 'react-router-dom'
import api from '../services/api'

/** Perfil ativo + ferramentas escolhidas no primeiro acesso (GET /onboarding). */
const ProfileToolsContext = createContext({ info: null, loading: false, refresh: async () => {}, setInfo: () => {} })

export function ProfileToolsProvider({ children }) {
  const location = useLocation()
  const [info, setInfo] = useState(null)
  const [loading, setLoading] = useState(false)
  const token = localStorage.getItem('compasso_token')
  const profileId = localStorage.getItem('compasso_active_profile')

  const refresh = useCallback(async () => {
    if (!localStorage.getItem('compasso_token') || !localStorage.getItem('compasso_active_profile')) { setInfo(null); return null }
    setLoading(true)
    try {
      const { data } = await api.get('/onboarding')
      setInfo(data)
      localStorage.setItem('compasso_active_profile_type', data.profile.type)
      return data
    } catch {
      setInfo(null)
      return null
    } finally { setLoading(false) }
  }, [])

  // Relê quando o login ou o perfil ativo mudam (a troca acontece entre telas).
  useEffect(() => {
    if (!info || String(info.profile.id) !== String(profileId)) refresh()
  }, [token, profileId, location.pathname]) // eslint-disable-line react-hooks/exhaustive-deps

  return <ProfileToolsContext.Provider value={{ info, loading, refresh, setInfo }}>{children}</ProfileToolsContext.Provider>
}

// eslint-disable-next-line react-refresh/only-export-components -- hook do próprio contexto
export function useProfileTools() {
  return useContext(ProfileToolsContext)
}

/** Ferramenta ligada no perfil ativo? Sem dados ainda, não esconde nada. */
// eslint-disable-next-line react-refresh/only-export-components -- hook do próprio contexto
export function useHasTool() {
  const { info } = useProfileTools()
  return (tool) => !tool || !info || Boolean(info.tools[tool])
}
