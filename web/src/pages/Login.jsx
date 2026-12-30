import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Mail, Lock, AlertCircle, ArrowLeft } from 'lucide-react'
import { finishTwoFactor, login, startPendingSession } from '../services/api'
import PageHeader from '../components/PageHeader'
import { ErrorState } from '../components/Feedback'

export default function Login() {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const navigate = useNavigate()

  async function submit(event) {
    event.preventDefault()
    setLoading(true)
    setError('')
    try {
      const { data } = await login({ email, password })
      if (!data.requires_2fa) {
        // Aparelho confiável: o 2FA já foi feito aqui nos últimos 30 dias.
        finishTwoFactor(data.token)
        navigate(localStorage.getItem('compasso_active_profile') ? '/' : '/perfis')
        return
      }
      startPendingSession(data.token)
      localStorage.setItem('compasso_2fa_email', email)
      navigate(data.two_factor_enabled ? '/2fa/verify' : '/2fa/setup')
    } catch (requestError) {
      setError(requestError.userMessage || 'Não foi possível entrar.')
    } finally {
      setLoading(false)
    }
  }

  return (
    <>
      <PageHeader
        title="Entrar no Compasso"
        description="Use o seu e-mail e senha para acessar o seu planejamento financeiro."
        action={<a className="button ghost" href="/register"><ArrowLeft size={16} /> Criar conta</a>}
      />
      {error && <ErrorState message={error} />}
      <form className="form-panel" onSubmit={submit} style={{ maxWidth: 420 }}>
        <div>
          <label><span>E-mail</span></label>
          <input
            required
            type="email"
            autoComplete="email"
            value={email}
            onChange={(event) => setEmail(event.target.value)}
            placeholder="seu@email.com"
          />
        </div>
        <div>
          <label><span>Senha</span></label>
          <input
            required
            type="password"
            autoComplete="current-password"
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            placeholder="••••••••"
          />
        </div>
        <div className="form-actions">
          <button className="button primary" disabled={loading}>
            <Lock size={16} /> {loading ? 'Entrando…' : 'Entrar'}
          </button>
        </div>
      </form>
      <p style={{ marginTop: 22, fontSize: '0.72rem', color: '#66766f', textAlign: 'center' }}>
        O acesso a cada perfil exige a segunda etapa (2FA). Caso ainda não tenha configurado, você será guiado após o primeiro login.
      </p>
    </>
  )
}
