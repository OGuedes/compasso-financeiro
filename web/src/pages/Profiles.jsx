import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Plus, RotateCw, ShieldCheck } from 'lucide-react'
import api, { clearSession, logout } from '../services/api'
import PageHeader from '../components/PageHeader'
import { ErrorState, LoadingState } from '../components/Feedback'

const TYPE_LABEL = { pf: 'Pessoa física (CPF)', pj: 'Pessoa jurídica (CNPJ)' }

export default function Profiles() {
  const [profiles, setProfiles] = useState([])
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState({})
  const [error, setError] = useState('')
  const navigate = useNavigate()

  useEffect(() => {
    api
      .get('/profiles')
      .then((response) => setProfiles(response.data.profiles ?? []))
      .catch((err) => setError(err.userMessage || 'Não foi possível carregar os perfis.'))
      .finally(() => setLoading(false))
  }, [])

  async function switchProfile(profile) {
    setSaving({ [profile.id]: true })
    setError('')
    try {
      await api.post(`/profiles/${profile.id}/switch`)
      localStorage.setItem('compasso_active_profile', profile.id)
      localStorage.setItem('compasso_active_profile_type', profile.type)
      navigate('/')
    } catch (err) {
      setError(err.userMessage || 'Não foi possível trocar de perfil.')
    } finally {
      setSaving({ [profile.id]: false })
    }
  }

  async function handleLogout() {
    try {
      await logout()
    } catch { /* sessão já encerrada no servidor */ }
    clearSession()
    localStorage.removeItem('compasso_active_profile')
    localStorage.removeItem('compasso_active_profile_type')
    navigate('/login')
  }

  if (loading) return <LoadingState label="Carregando perfis…" />
  if (error) return <ErrorState message={error} onRetry={() => window.location.reload()} />

  const activeId = localStorage.getItem('compasso_active_profile')

  return (
    <>
      <PageHeader
        title="Seus perfis"
        description="Cada perfil tem os próprios dados, categorias e relatórios. Troque de perfil a qualquer momento."
        action={<a className="button primary" href="#/perfis/create"><Plus size={16} /> Novo perfil</a>}
      />
      {error && <div className="feedback error" role="alert"><ShieldCheck size={20} /><div><strong>Erro</strong><p>{error}</p></div></div>}
      <div style={{ maxWidth: 700, margin: '0 auto' }}>
        <p style={{ fontSize: '0.72rem', color: '#66766f', marginBottom: 18 }}>
          Escolha com qual perfil deseja trabalhar. Os dados de cada perfil ficam isolados uns dos outros.
        </p>
        <div style={{ display: 'grid', gap: 12 }}>
          {profiles.map((profile) => {
            const active = String(profile.id) === activeId
            return (
              <div key={profile.id} style={{ border: '1px solid #d8d9cf', borderRadius: 15, padding: 16, background: '#fffdf8', display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                <div>
                  <strong style={{ color: '#18312b' }}>{profile.name}</strong>
                  <p style={{ margin: '2px 0 0', fontSize: '0.7rem', color: '#66766f' }}>
                    {TYPE_LABEL[profile.type]} <span style={{ marginLeft: 8, fontSize: '0.62rem', fontWeight: 750, color: '#66766f' }}>{active ? 'ativo' : ''}</span>
                  </p>
                </div>
                <div style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
                  {active ? (
                    <span style={{ display: 'inline-flex', alignItems: 'center', gap: 6, fontSize: '0.68rem', fontWeight: 750, color: '#1b5b49', background: '#dceae3', borderRadius: '999px', padding: '4px 10px' }}>
                      <ShieldCheck size={14} /> Ativo
                    </span>
                  ) : (
                    <button
                      className="button primary compact"
                      disabled={saving[profile.id]}
                      onClick={() => switchProfile(profile)}
                    >
                      {saving[profile.id] ? <RotateCw size={14} /> : 'Usar perfil'}
                    </button>
                  )}
                </div>
              </div>
            )
          })}
        </div>
        <p style={{ marginTop: 26, fontSize: '0.7rem', color: '#66766f', textAlign: 'center' }}>
          <button className="text-link" onClick={handleLogout}>Sair da conta</button>
        </p>
      </div>
    </>
  )
}
