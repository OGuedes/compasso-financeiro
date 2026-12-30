import { useCallback, useEffect, useState } from 'react'
import { useLocation, useNavigate } from 'react-router-dom'
import { AlertTriangle, AppWindow, BadgeCheck, ScrollText, CheckCircle2, Github, LogOut, Search, ShieldCheck, Users } from 'lucide-react'
import api, { clearSession, startPendingSession } from '../services/api'
import { moneyFromCents } from '../utils/format'
import { ErrorState, LoadingState } from '../components/Feedback'

const ERRORS = {
  sessao: 'A sessão de login expirou. Tente de novo.',
  provedor: 'Não foi possível falar com o provedor de login. Tente de novo.',
  'nao-autorizado': 'Esta conta não está autorizada como administrador.',
  expirou: 'A sessão de administrador expirou (8 horas). Entre de novo.',
}

/** Sessão do master vencida ou revogada: volta para a entrada pedindo login e 2FA de novo. */
export function useAdminGuard() {
  const navigate = useNavigate()
  return useCallback((err) => {
    if (err?.response?.status !== 401 && err?.response?.status !== 403) return false
    clearSession()
    localStorage.removeItem('compasso_admin_login')
    navigate('/admin?erro=expirou', { replace: true })
    return true
  }, [navigate])
}

function GoogleMark() {
  return (
    <svg width="16" height="16" viewBox="0 0 48 48" aria-hidden="true">
      <path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.5 30.2 0 24 0 14.6 0 6.6 5.4 2.6 13.2l7.8 6.1C12.3 13.6 17.7 9.5 24 9.5z" />
      <path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4 7.1-10 7.1-17.5z" />
      <path fill="#FBBC05" d="M10.4 28.7A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.2.9-4.7l-7.8-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.8-6.1z" />
      <path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.5-5.8c-2.1 1.4-4.8 2.3-8.4 2.3-6.3 0-11.7-4.1-13.6-9.8l-7.8 6.1C6.6 42.6 14.6 48 24 48z" />
    </svg>
  )
}

/** Entrada do master: GitHub ou Google, depois o código do autenticador (D27). */
export function AdminLogin() {
  const location = useLocation()
  const navigate = useNavigate()
  const params = new URLSearchParams(location.search)
  const ticket = params.get('ticket')
  const [error, setError] = useState(ERRORS[params.get('erro')] ?? '')
  const [busy, setBusy] = useState(Boolean(ticket))

  useEffect(() => {
    if (!ticket) return
    api.post('/admin/auth/exchange', { ticket })
      .then(({ data }) => {
        startPendingSession(data.token)
        localStorage.setItem('compasso_admin_login', '1')
        navigate(data.two_factor_enabled ? '/2fa/verify' : '/2fa/setup', { replace: true })
      })
      .catch((err) => { setError(err.userMessage || 'Link de entrada inválido.'); setBusy(false); navigate('/admin', { replace: true }) })
  }, [ticket, navigate])

  async function go(provider) {
    setBusy(true)
    setError('')
    try {
      const { data } = await api.get(`/admin/auth/${provider}/redirect`)
      window.location.assign(data.url)
    } catch (err) {
      setError(err.userMessage || 'Não foi possível iniciar o login.')
      setBusy(false)
    }
  }

  return (
    <div className="admin-login">
      <h1><ShieldCheck size={22} /> Administração</h1>
      <p>Acesso restrito. Depois do GitHub ou Google, o código do autenticador é obrigatório.</p>
      {error && <div className="feedback error" role="alert"><AlertTriangle size={18} /><p>{error}</p></div>}
      <button className="button oauth" type="button" disabled={busy} onClick={() => go('github')}><Github size={16} /> Entrar com GitHub</button>
      <button className="button oauth" type="button" disabled={busy} onClick={() => go('google')}><GoogleMark /> Entrar com Google</button>
      <a className="link-muted" href="#/login">Voltar ao login comum</a>
    </div>
  )
}

const FISCAL_FIELDS = [
  ['minimum_wage_cents', 'Salário mínimo', 'money'],
  ['mei_inss_percent', 'INSS (%)', 'pct'],
  ['mei_icms_cents', 'ICMS', 'money'],
  ['mei_iss_cents', 'ISS', 'money'],
  ['mei_annual_limit_cents', 'Limite anual MEI', 'money'],
  ['limit_alert_percent', 'Alerta do limite (%)', 'int'],
  ['das_due_day', 'Vencimento (dia)', 'int'],
]
const toInput = (v, kind) => (kind === 'money' ? (v / 100).toFixed(2).replace('.', ',') : String(v).replace('.', ','))
const fromInput = (v, kind) => {
  const n = Number(String(v).replace(/\./g, '').replace(',', '.'))
  return kind === 'money' ? Math.round(n * 100) : kind === 'int' ? Math.round(n) : n
}

function FiscalEditor({ rows, onSaved }) {
  const guard = useAdminGuard()
  const latest = rows[0]
  const [year, setYear] = useState(latest ? latest.year + 1 : new Date().getFullYear())
  const [form, setForm] = useState(null)
  const [error, setError] = useState('')

  const pick = useCallback((y) => {
    setYear(y)
    const base = rows.find((r) => r.year === y) ?? rows.find((r) => r.year < y) ?? rows[0]
    setForm(Object.fromEntries(FISCAL_FIELDS.map(([k, , kind]) => [k, base ? toInput(base[k], kind) : ''])))
  }, [rows])
  useEffect(() => { if (!form) pick(year) }, [form, pick, year])

  async function save(confirm) {
    setError('')
    try {
      const body = Object.fromEntries(FISCAL_FIELDS.map(([k, , kind]) => [k, fromInput(form[k], kind)]))
      await api.put(`/admin/fiscal/${year}`, { ...body, confirm })
      onSaved(`Valores de ${year} ${confirm ? 'salvos e confirmados' : 'salvos (a confirmar)'}.`)
    } catch (err) { if (!guard(err)) setError(err.userMessage || 'Não foi possível salvar.') }
  }

  async function confirmYear(y) {
    try { await api.post(`/admin/fiscal/${y}/confirm`); onSaved(`Valores de ${y} confirmados.`) } catch (err) { if (!guard(err)) setError(err.userMessage) }
  }

  return (
    <section className="card admin-card">
      <h2>Valores fiscais do MEI</h2>
      <table className="admin-table">
        <thead><tr><th>Ano</th><th>Salário mínimo</th><th>Limite anual</th><th>Situação</th><th /></tr></thead>
        <tbody>
          {rows.map((r) => (
            <tr key={r.year}>
              <td><button type="button" className="link-btn" onClick={() => pick(r.year)}>{r.year}</button></td>
              <td>{moneyFromCents(r.minimum_wage_cents)}</td>
              <td>{moneyFromCents(r.mei_annual_limit_cents)}</td>
              <td>{r.confirmed_at ? <span className="ok"><BadgeCheck size={14} /> Confirmado</span> : <span className="warn">A confirmar</span>}</td>
              <td>{!r.confirmed_at && <button type="button" className="button ghost small" onClick={() => confirmYear(r.year)}>Confirmar</button>}</td>
            </tr>
          ))}
        </tbody>
      </table>
      {form && (
        <div className="fiscal-form">
          <label>Ano <input type="number" value={year} min="2020" max="2100" onChange={(e) => pick(Number(e.target.value))} /></label>
          {FISCAL_FIELDS.map(([k, label]) => (
            <label key={k}>{label}<input type="text" inputMode="decimal" value={form[k]} onChange={(e) => setForm({ ...form, [k]: e.target.value })} /></label>
          ))}
          {error && <p className="err">{error}</p>}
          <div className="row">
            <button type="button" className="button ghost" onClick={() => save(false)}>Salvar a confirmar</button>
            <button type="button" className="button primary" onClick={() => save(true)}>Salvar e confirmar</button>
          </div>
          <small>Confira no decreto do salário mínimo e no Portal do Empreendedor antes de confirmar.</small>
        </div>
      )}
    </section>
  )
}

/** Painel do master: avisos, valores fiscais e lista de usuários. Nenhum dado financeiro de usuário. */
export function AdminPanel() {
  const navigate = useNavigate()
  const guard = useAdminGuard()
  const [data, setData] = useState(null)
  const [fiscal, setFiscal] = useState([])
  const [users, setUsers] = useState(null)
  const [q, setQ] = useState('')
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')

  const load = useCallback(async () => {
    setError('')
    try {
      const [o, f] = await Promise.all([api.get('/admin/overview'), api.get('/admin/fiscal')])
      setData(o.data); setFiscal(f.data)
    } catch (err) {
      if (guard(err)) return
      setError(err.userMessage || 'Não foi possível carregar o painel.')
    }
  }, [guard])

  const loadUsers = useCallback(async (term) => {
    try { const { data: r } = await api.get('/admin/users', { params: term ? { q: term } : {} }); setUsers(r) } catch (err) { if (!guard(err)) setUsers({ data: [], meta: { total: 0 } }) }
  }, [guard])

  useEffect(() => {
    if (!localStorage.getItem('compasso_token')) { navigate('/admin', { replace: true }); return }
    load(); loadUsers('')
  }, [load, loadUsers, navigate])

  function saved(message) { setNotice(message); load() }
  async function exit() {
    try { await api.post('/logout') } catch { /* sessão já encerrada */ }
    clearSession(); localStorage.removeItem('compasso_admin_login'); navigate('/admin', { replace: true })
  }

  if (error) return <ErrorState message={error} onRetry={load} />
  if (!data) return <LoadingState label="Abrindo o painel…" />

  return (
    <div className="admin-panel">
      <header className="admin-head">
        <div><h1><ShieldCheck size={22} /> Administração</h1><p>{data.me.name} · sessão de 8 horas · cada ação fica registrada</p></div>
        <div className="row">
          <button type="button" className="button primary" onClick={() => navigate('/perfis')}><AppWindow size={16} /> Abrir o app</button>
          <button type="button" className="button ghost" onClick={() => navigate('/admin/registro')}><ScrollText size={16} /> Registro</button>
          <button type="button" className="button ghost" onClick={exit}><LogOut size={16} /> Sair</button>
        </div>
      </header>
      {notice && <div className="notice" role="status"><CheckCircle2 size={17} />{notice}</div>}

      <section className="card admin-card">
        <h2>Avisos</h2>
        {data.notices.length === 0
          ? <p className="ok"><CheckCircle2 size={16} /> Nada para revisar.</p>
          : <ul className="admin-notices">{data.notices.map((n) => <li key={n.year + n.kind}><AlertTriangle size={16} />{n.message}</li>)}</ul>}
      </section>

      <section className="admin-counts">
        <div className="card"><span>Usuários</span><b>{data.counts.users}</b></div>
        <div className="card"><span>Com 2FA</span><b>{data.counts.users_2fa}</b></div>
        <div className="card"><span>Perfis PF</span><b>{data.counts.profiles_pf}</b></div>
        <div className="card"><span>Perfis MEI</span><b>{data.counts.profiles_pj}</b></div>
      </section>

      <FiscalEditor key={fiscal.map((r) => r.year + String(r.confirmed_at)).join()} rows={fiscal} onSaved={saved} />

      <section className="card admin-card">
        <h2><Users size={18} /> Usuários {users && <small>({users.meta.total})</small>}</h2>
        <form className="admin-search" onSubmit={(e) => { e.preventDefault(); loadUsers(q.trim()) }}>
          <Search size={16} /><input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Buscar por nome ou e-mail" aria-label="Buscar usuários" />
        </form>
        <div className="admin-scroll">
          <table className="admin-table">
            <thead><tr><th>Nome</th><th>E-mail</th><th>2FA</th><th>Perfis</th><th>Situação</th><th>Desde</th></tr></thead>
            <tbody>
              {users?.data.map((u) => (
                <tr key={u.id} className="clickable" onClick={() => navigate(`/admin/usuarios/${u.id}`)}>
                  <td><button type="button" className="link-btn">{u.name}</button></td>
                  <td>{u.email}{!u.email_verified && <small className="warn"> não verificado</small>}</td>
                  <td>{u.two_factor_enabled ? <span className="ok">Ligado</span> : <span className="warn">Desligado</span>}</td>
                  <td>{u.profiles_pf} PF · {u.profiles_pj} MEI</td>
                  <td>{u.blocked ? <span className="warn">Bloqueado</span> : 'Ativo'}</td>
                  <td>{new Date(u.created_at).toLocaleDateString('pt-BR')}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <small className="muted">Clique num usuário para gerenciar a conta. Abrir lançamentos pede motivo e fica registrado (LGPD).</small>
      </section>
    </div>
  )
}
