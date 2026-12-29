import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Mail, Lock, AlertCircle, ArrowLeft } from 'lucide-react'
import { login } from '../services/api'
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
      const response = await login({ email, password })
      const { token, requires_2fa } = response.data
      localStorage.setItem('compasso_2fa_email', email)
      if (token) {
        localStorage.setItem('compasso_token', token)
        if (requires_2fa) {
          navigate('/2fa/verify')
        } else if (!localStorage.getItem('compasso_active_profile')) {
          navigate('/perfis')
        } else {
          navigate('/')
        }
      } else {
        navigate('/2fa/verify')
      }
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
