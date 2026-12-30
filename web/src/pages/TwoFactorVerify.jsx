import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Phone, AlertCircle, Key, ArrowLeft } from 'lucide-react'
import { twoFactorVerify, twoFactorRecovery, finishTwoFactor } from '../services/api'
import PageHeader from '../components/PageHeader'
import { ErrorState } from '../components/Feedback'

export default function TwoFactorVerify() {
  const email = localStorage.getItem('compasso_2fa_email') ?? ''
  const [code, setCode] = useState('')
  const [recoveryCode, setRecoveryCode] = useState('')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [mode, setMode] = useState('code')
  const navigate = useNavigate()
  const isAdminLogin = localStorage.getItem('compasso_admin_login') === '1'
  const [trust, setTrust] = useState(!isAdminLogin)

  async function submitCode(event) {
    event.preventDefault()
    setLoading(true)
    setError('')
    try {
      const response = await twoFactorVerify(code.trim(), trust)
      finishTwoFactor(response.data.token, response.data.device_token)
      localStorage.removeItem('compasso_2fa_email')
      navigate(response.data.is_admin ? '/admin/painel' : localStorage.getItem('compasso_active_profile') ? '/' : '/perfis')
    } catch (err) {
      setError(err.userMessage || 'Código inválido.')
    } finally {
      setLoading(false)
    }
  }

  async function submitRecovery(event) {
    event.preventDefault()
    setLoading(true)
    setError('')
    try {
      const response = await twoFactorRecovery(recoveryCode.trim())
      finishTwoFactor(response.data.token, response.data.device_token)
      localStorage.removeItem('compasso_2fa_email')
      navigate(response.data.is_admin ? '/admin/painel' : localStorage.getItem('compasso_active_profile') ? '/' : '/perfis')
    } catch (err) {
      setError(err.userMessage || 'Código de recuperação inválido.')
    } finally {
      setLoading(false)
    }
  }

  return (
    <>
      <PageHeader
        title="Segunda etapa de verificação"
        description="Digite o código de 6 dígitos do seu aplicativo autenticador para concluir o acesso."
        action={<a className="button ghost" href={isAdminLogin ? '#/admin' : '#/login'}><ArrowLeft size={16} /> Voltar ao login</a>}
      />
      {error && <div className="feedback error" role="alert"><AlertCircle size={20} /><div><strong>Erro</strong><p>{error}</p></div></div>}
      <div style={{ maxWidth: 440, margin: '0 auto' }}>
        {email && <p style={{ marginBottom: 14, fontSize: '0.72rem', color: '#66766f' }}>Conta: <strong>{email}</strong></p>}
        {mode === 'code' ? (
          <>
            <form onSubmit={submitCode}>
              <label><span>Código de 6 dígitos</span></label>
              <input
                required
                maxLength={6}
                autoComplete="off"
                inputMode="numeric"
                type="text"
                value={code}
                onChange={(event) => setCode(event.target.value.replace(/\D/g, '').slice(0, 6))}
                placeholder="123456"
              />
              {!isAdminLogin && <label className="check-field" style={{ marginTop: 12 }}>
                <input type="checkbox" checked={trust} onChange={(e) => setTrust(e.target.checked)} />
                <span>Confiar neste aparelho por 30 dias</span>
              </label>}
              <button className="button primary" type="submit" disabled={loading || code.length !== 6} style={{ marginTop: 10 }}>
                <Phone size={16} /> {loading ? 'Verificando…' : 'Confirmar código'}
              </button>
            </form>
            <p style={{ marginTop: 12, fontSize: '0.7rem', textAlign: 'center' }}>
              Não tem o app por perto?{' '}
              <button type="button" className="text-link" onClick={() => setMode('recovery')}>Usar código de recuperação</button>
            </p>
          </>
        ) : (
          <>
            <form onSubmit={submitRecovery}>
              <label><span>Código de recuperação</span></label>
              <input
                required
                autoComplete="off"
                type="text"
                value={recoveryCode}
                onChange={(event) => setRecoveryCode(event.target.value)}
                placeholder="abc123def456"
              />
              <button className="button primary" type="submit" disabled={loading || !recoveryCode} style={{ marginTop: 10 }}>
                <Key size={16} /> {loading ? 'Verificando…' : 'Usar código de recuperação'}
              </button>
            </form>
            <p style={{ marginTop: 12, fontSize: '0.7rem', textAlign: 'center' }}>
              <button type="button" className="text-link" onClick={() => setMode('code')}><ArrowLeft size={14} style={{ verticalAlign: 'middle', marginRight: 4 }} /> Voltar ao código do app</button>
            </p>
          </>
        )}
      </div>
    </>
  )
}
