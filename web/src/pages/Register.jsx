import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Mail, User, AlertCircle, ArrowRight } from 'lucide-react'
import { register } from '../services/api'
import PageHeader from '../components/PageHeader'
import { ErrorState } from '../components/Feedback'

export default function Register() {
  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const navigate = useNavigate()

  async function submit(event) {
    event.preventDefault()
    setLoading(true)
    setError('')
    setNotice('')
    try {
      await register({ name, email, password })
      setNotice('Conta criada com sucesso. Verifique o seu e-mail e depois faça login.')
    } catch (requestError) {
      setError(requestError.userMessage || 'Não foi possível criar a conta.')
    } finally {
      setLoading(false)
    }
  }

  return (
    <>
      <PageHeader
        title="Criar a sua conta"
        description="Comece com o seu e-mail. A senha deve ter pelo menos 8 caracteres."
        action={<a className="button ghost" href="/login"><ArrowLeft size={16} /> Já tenho conta</a>}
      />
      {notice && <div className="notice" role="status"><Mail size={16} />{notice}</div>}
      {error && <ErrorState message={error} />}
      <form className="form-panel" onSubmit={submit} style={{ maxWidth: 460 }}>
        <div>
          <label><span>Seu nome</span></label>
          <input
            required
            type="text"
            autoComplete="name"
            value={name}
            onChange={(event) => setName(event.target.value)}
            placeholder="Maria da Silva"
          />
        </div>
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
            minLength={8}
            type="password"
            autoComplete="new-password"
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            placeholder="••••••••"
          />
        </div>
        <div className="form-actions">
          <button className="button primary" disabled={loading}>
            <User size={16} /> {loading ? 'Criando…' : 'Criar conta'}
          </button>
        </div>
      </form>
      <p style={{ marginTop: 22, fontSize: '0.72rem', color: '#66766f', textAlign: 'center' }}>
        Já tem uma conta?{' '}
        <a className="text-link" href="/login">Fazer login <ArrowRight size={16} /></a>
      </p>
    </>
  )
}
