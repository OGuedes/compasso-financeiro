import { useEffect, useState } from 'react'
import { Download, FileText, Trash2 } from 'lucide-react'
import api from '../services/api'

function download(data) {
  const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `compasso-dados-${new Date().toISOString().slice(0, 10)}.json`
  a.click()
  URL.revokeObjectURL(url)
}

/** Configurações → Privacidade e dados (T-101): baixar tudo e excluir a conta, com o código do autenticador. */
export default function AccountPrivacy() {
  const [info, setInfo] = useState(null)
  const [mode, setMode] = useState(null) // 'export' | 'delete'
  const [code, setCode] = useState('')
  const [confirm, setConfirm] = useState('')
  const [busy, setBusy] = useState(false)
  const [message, setMessage] = useState({ kind: '', text: '' })

  useEffect(() => { api.get('/account').then(({ data }) => setInfo(data)).catch(() => {}) }, [])

  function open(next) { setMode(mode === next ? null : next); setCode(''); setConfirm(''); setMessage({ kind: '', text: '' }) }

  async function submit(event) {
    event.preventDefault()
    setBusy(true); setMessage({ kind: '', text: '' })
    try {
      if (mode === 'export') {
        const { data } = await api.post('/account/export', { code })
        download(data)
        setMessage({ kind: 'ok', text: 'Arquivo baixado. Guarde em lugar seguro: ele tem todos os seus dados.' })
        setMode(null)
      } else {
        await api.post('/account/delete', { code, confirm })
        window.location.hash = '#/conta/pendente'
      }
    } catch (err) {
      setMessage({ kind: 'err', text: err.userMessage })
    } finally { setBusy(false) }
  }

  const days = info?.grace_days ?? 30
  return (
    <section className="form-panel onboarding-block v2-settings account-privacy" style={{ '--d': '280ms' }}>
      <div className="panel-heading"><div><h2>Privacidade e dados</h2><p>Seus dados são seus: baixe tudo ou exclua a conta quando quiser. As duas ações pedem o código do autenticador.</p></div></div>
      <div className="row">
        <button type="button" className="button ghost" onClick={() => open('export')}><Download size={16} /> Baixar meus dados</button>
        <button type="button" className="button ghost danger" onClick={() => open('delete')}><Trash2 size={16} /> Excluir minha conta</button>
        <a className="button ghost" href="#/termos"><FileText size={16} /> Termos</a>
        <a className="button ghost" href="#/privacidade"><FileText size={16} /> Privacidade</a>
      </div>
      {message.text && <p className={message.kind === 'ok' ? 'ok' : 'err'} role="status">{message.text}</p>}
      {mode && (
        <form className="account-step" onSubmit={submit}>
          {mode === 'export'
            ? <p>Você vai baixar um arquivo JSON com a conta, os perfis e todos os lançamentos. Os arquivos dos comprovantes não entram.</p>
            : <p><strong>A conta fica congelada por {days} dias e depois é apagada de vez</strong>, com perfis, lançamentos e comprovantes. Para desistir, é só entrar de novo dentro do prazo. Baixe seus dados antes, se quiser guardar.</p>}
          {mode === 'delete' && (
            <label>Digite EXCLUIR para confirmar<input value={confirm} onChange={(e) => setConfirm(e.target.value.toUpperCase())} autoComplete="off" /></label>
          )}
          <label>Código do autenticador<input inputMode="numeric" value={code} onChange={(e) => setCode(e.target.value.replace(/\D/g, '').slice(0, 6))} placeholder="123456" autoComplete="one-time-code" /></label>
          <button type="submit" className={`button ${mode === 'delete' ? 'danger-solid' : 'primary'}`} disabled={busy || code.length !== 6 || (mode === 'delete' && confirm !== 'EXCLUIR')}>
            {busy ? 'Aguarde…' : mode === 'export' ? 'Baixar arquivo' : 'Excluir minha conta'}
          </button>
        </form>
      )}
    </section>
  )
}
