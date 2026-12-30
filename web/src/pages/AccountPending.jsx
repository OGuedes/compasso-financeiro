import { useCallback, useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { AlertTriangle, CheckCircle2, LogOut } from 'lucide-react'
import api, { clearSession, logout } from '../services/api'
import { LoadingState } from '../components/Feedback'
import AccountPrivacy from '../components/AccountPrivacy'

/** Conta que precisa de atenção (T-101): termos novos para aceitar ou exclusão pendente. */
export default function AccountPending() {
  const navigate = useNavigate()
  const [info, setInfo] = useState(null)
  const [read, setRead] = useState(false)
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const load = useCallback(async () => {
    try {
      const { data } = await api.get('/account')
      if (data.terms.accepted && !data.deletion) { navigate('/', { replace: true }); return }
      setInfo(data)
    } catch { navigate('/login', { replace: true }) }
  }, [navigate])
  useEffect(() => { load() }, [load])

  async function run(fn) {
    setBusy(true); setError('')
    try { await fn(); await load() } catch (err) { setError(err.userMessage) } finally { setBusy(false) }
  }
  async function exit() { try { await logout() } catch { /* já saiu */ } clearSession(); navigate('/login') }

  if (!info) return <LoadingState label="Verificando a conta…" />
  const when = info.deletion && new Date(info.deletion.scheduled_for).toLocaleDateString('pt-BR')

  return (
    <div className="pending-account">
      {info.deletion ? (
        <>
          <h1><AlertTriangle size={22} /> Conta marcada para exclusão</h1>
          <p>Seus dados serão apagados de vez em <strong>{when}</strong>. Até lá, a conta fica congelada.</p>
          <button type="button" className="button primary" disabled={busy} onClick={() => run(() => api.post('/account/cancel-deletion'))}><CheckCircle2 size={16} /> Cancelar a exclusão</button>
          <p className="muted">Se quiser mesmo excluir, não precisa fazer nada. Você ainda pode baixar seus dados abaixo.</p>
        </>
      ) : (
        <>
          <h1>Termos atualizados</h1>
          <p>{info.terms.changes_summary}</p>
          <p>Leia os <a href="#/termos">termos de uso</a> e a <a href="#/privacidade">política de privacidade</a> (versão {info.terms.version}).</p>
          <label className="check-field"><input type="checkbox" checked={read} onChange={(e) => setRead(e.target.checked)} /><span>Li e aceito os termos de uso e a política de privacidade.</span></label>
          <button type="button" className="button primary" disabled={!read || busy} onClick={() => run(() => api.post('/account/terms/accept', { version: info.terms.version }))}>Aceitar e continuar</button>
          <p className="muted">Se não concordar, você pode baixar seus dados ou excluir a conta abaixo.</p>
        </>
      )}
      {error && <p className="err" role="alert">{error}</p>}
      <AccountPrivacy />
      <button type="button" className="button ghost" onClick={exit}><LogOut size={16} /> Sair</button>
    </div>
  )
}
