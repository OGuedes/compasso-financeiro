import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { Briefcase, Check, Sparkles, User, Users } from 'lucide-react'
import { ErrorState, LoadingState } from '../components/Feedback'
import AppearanceSettings from '../components/AppearanceSettings'
import TrustedDevices from '../components/TrustedDevices'
import AccountPrivacy from '../components/AccountPrivacy'
import PageHeader from '../components/PageHeader'
import { useProfileTools } from '../context/ProfileToolsContext'
import api from '../services/api'

const PURPOSES = [
  { key: 'personal', label: 'Pessoal', hint: 'Minhas finanças (CPF)', icon: User },
  { key: 'business', label: 'Empresa', hint: 'Meu MEI ou empresa (CNPJ)', icon: Briefcase },
  { key: 'both', label: 'Os dois', hint: 'Pessoal e empresa, separados', icon: Users },
]

/** mode="welcome": primeiro acesso (finalidade + ferramentas). mode="settings": só ferramentas. */
export default function Onboarding({ mode = 'welcome' }) {
  const { info, loading, refresh, setInfo } = useProfileTools()
  const navigate = useNavigate()
  const [purpose, setPurpose] = useState(null)
  const [tools, setTools] = useState({})
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')

  useEffect(() => { if (!info) refresh() }, []) // eslint-disable-line react-hooks/exhaustive-deps
  useEffect(() => {
    if (!info) return
    setTools(info.tools)
    setPurpose(info.purpose ?? (info.profile.type === 'pj' ? 'business' : 'personal'))
  }, [info])

  if (!info) return loading ? <LoadingState /> : <ErrorState message="Escolha um perfil primeiro." onRetry={() => navigate('/perfis')} />

  const welcome = mode === 'welcome'
  const missingType = purpose === 'both' && !info.has_profiles.includes(info.profile.type === 'pf' ? 'pj' : 'pf')
    ? (info.profile.type === 'pf' ? 'empresa (CNPJ)' : 'pessoal (CPF)') : null

  function toggle(key) { setTools((current) => ({ ...current, [key]: !current[key] })) }

  async function save() {
    setSaving(true); setError(''); setNotice('')
    try {
      const { data } = await api.put('/onboarding/tools', { purpose, tools })
      setInfo(data)
      if (welcome) navigate('/')
      else setNotice('Ferramentas atualizadas. O menu já mostra só o que está ligado.')
    } catch (requestError) { setError(requestError.userMessage) }
    finally { setSaving(false) }
  }

  return (
    <>
      <PageHeader
        title={welcome ? 'Boas-vindas ao Compasso' : 'Configurações'}
        description={welcome ? `Vamos montar o Compasso do perfil "${info.profile.name}". Dá para mudar tudo depois em Configurações.` : `Ferramentas do perfil "${info.profile.name}".`}
      />
      {notice && <div className="notice" role="status"><Check size={17} />{notice}</div>}
      {error && <ErrorState message={error} />}

      {welcome && (
        <section className="form-panel onboarding-block">
          <div className="panel-heading"><div><h2>Para quem é este Compasso?</h2><p>Pessoa física e empresa ficam em perfis separados, como pede a lei.</p></div></div>
          <div className="choice-grid">
            {PURPOSES.map(({ key, label, hint, icon: Icon }) => (
              <button key={key} type="button" className={`choice ${purpose === key ? 'on' : ''}`} aria-pressed={purpose === key} onClick={() => setPurpose(key)}>
                <Icon size={20} /><strong>{label}</strong><small>{hint}</small>
              </button>
            ))}
          </div>
          {missingType && <p className="onboarding-hint">Depois, crie também o perfil de {missingType} em <Link to="/perfis/create">Perfis</Link>.</p>}
        </section>
      )}

      <section className="form-panel onboarding-block">
        <div className="panel-heading"><div><h2>Quais ferramentas você quer usar?</h2><p>O app mostra só o que estiver marcado.</p></div></div>
        <div className="tool-list">
          {info.catalog.map((tool) => {
            const locked = tool.always
            const soon = !tool.ready
            return (
              <label key={tool.key} className={`tool-item ${tools[tool.key] ? 'on' : ''}`}>
                <input type="checkbox" checked={Boolean(tools[tool.key])} disabled={locked} onChange={() => toggle(tool.key)} />
                <span><strong>{tool.label}{soon && <em className="soon"><Sparkles size={12} /> em breve</em>}{locked && <em className="soon">sempre ligado</em>}</strong><small>{tool.hint}</small></span>
              </label>
            )
          })}
        </div>
        <div className="form-actions">
          <button className="button primary" disabled={saving} onClick={save}>{saving ? 'Salvando…' : welcome ? 'Começar' : 'Salvar ferramentas'}</button>
        </div>
      </section>
      {!welcome && <AppearanceSettings />}
      {!welcome && <TrustedDevices />}
      {!welcome && <AccountPrivacy />}
    </>
  )
}
