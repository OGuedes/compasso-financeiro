import { useState } from 'react'
import { ArrowRight, Mail, User } from 'lucide-react'
import { register } from '../services/api'
import PageHeader from '../components/PageHeader'
import { ErrorState } from '../components/Feedback'

export default function Register() {
  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [accept, setAccept] = useState(false)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')

  async function submit(event) {
    event.preventDefault()
    setLoading(true)
    setError('')
    setNotice('')
    try {
      await register({ name, email, password, accept_terms: accept })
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
          <label className="check-field">
            <input type="checkbox" checked={accept} onChange={(e) => setAccept(e.target.checked)} />
            <span>Li e aceito os <a href="#/termos">termos de uso</a> e a <a href="#/privacidade">política de privacidade</a>.</span>
          </label>
          <button className="button primary" disabled={loading || !accept}>
            <User size={16} /> {loading ? 'Criando…' : 'Criar conta'}
          </button>
        </div>
      </form>
      <p style={{ marginTop: 22, fontSize: '0.72rem', color: '#66766f', textAlign: 'center' }}>
        Já tem uma conta?{' '}
        <a className="text-link" href="#/login">Fazer login <ArrowRight size={16} /></a>
      </p>
    </>
  )
}
