import { useCallback, useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { ArrowLeft, Ban, Eye, KeyRound, LogOut, ShieldCheck, Unlock } from 'lucide-react'
import api from '../services/api'
import { dateLabel, money, monthLabel } from '../utils/format'
import { ErrorState, LoadingState } from '../components/Feedback'
import { useAdminGuard } from '../hooks/useAdminGuard'

const thisMonth = () => new Date().toISOString().slice(0, 7)

/** Conta de um usuário vista pelo master (D28): ações de conta e leitura dos lançamentos com motivo. */
export default function AdminUser() {
  const { id } = useParams()
  const navigate = useNavigate()
  const guard = useAdminGuard()
  const [user, setUser] = useState(null)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [view, setView] = useState({ profile: '', mes: thisMonth(), reason: '' })
  const [data, setData] = useState(null)
  const [viewError, setViewError] = useState('')

  const load = useCallback(async () => {
    try { const { data: u } = await api.get(`/admin/users/${id}`); setUser(u); setView((v) => ({ ...v, profile: v.profile || String(u.profiles[0]?.id ?? '') })) } catch (err) { if (!guard(err)) setError(err.userMessage) }
  }, [id, guard])
  useEffect(() => { load() }, [load])

  async function act(path, question, done) {
    if (!window.confirm(question)) return
    try { await api.post(`/admin/users/${id}/${path}`); setNotice(done); load() } catch (err) { if (!guard(err)) setNotice(err.userMessage) }
  }

  async function openData(event) {
    event.preventDefault()
    setViewError(''); setData(null)
    try {
      const { data: d } = await api.post(`/admin/users/${id}/profiles/${view.profile}/view`, { mes: view.mes, reason: view.reason.trim() })
      setData(d)
    } catch (err) { if (!guard(err)) setViewError(err.userMessage) }
  }

  if (error) return <ErrorState message={error} onRetry={load} />
  if (!user) return <LoadingState label="Abrindo a conta…" />

  return (
    <div className="admin-panel">
      <header className="admin-head">
        <div>
          <button type="button" className="link-btn" onClick={() => navigate('/admin/painel')}><ArrowLeft size={14} /> Administração</button>
          <h1>{user.name}</h1>
          <p>{user.email} · desde {dateLabel(user.created_at.slice(0, 10))}</p>
        </div>
      </header>
      {notice && <div className="notice" role="status"><ShieldCheck size={17} />{notice}</div>}

      <section className="admin-counts">
        <div className="card"><span>Situação</span><b className={user.blocked ? 'warn' : ''}>{user.blocked ? 'Bloqueada' : 'Ativa'}</b></div>
        <div className="card"><span>2FA</span><b>{user.two_factor_enabled ? 'Ligado' : 'Desligado'}</b></div>
        <div className="card"><span>Sessões abertas</span><b>{user.sessions}</b></div>
        <div className="card"><span>Aparelhos confiáveis</span><b>{user.trusted_devices}</b></div>
      </section>

      {!user.is_admin && (
        <section className="card admin-card">
          <h2>Gerenciar conta</h2>
          <div className="row">
            {user.blocked
              ? <button type="button" className="button ghost" onClick={() => act('unblock', `Desbloquear ${user.email}?`, 'Conta desbloqueada.')}><Unlock size={16} /> Desbloquear</button>
              : <button type="button" className="button ghost danger" onClick={() => act('block', `Bloquear ${user.email}? A pessoa sai de todos os aparelhos e não consegue entrar.`, 'Conta bloqueada e sessões encerradas.')}><Ban size={16} /> Bloquear</button>}
            <button type="button" className="button ghost" onClick={() => act('reset-2fa', `Zerar o 2FA de ${user.email}? Use só depois de confirmar a identidade da pessoa.`, '2FA zerado. No próximo login a pessoa configura de novo.')}><KeyRound size={16} /> Zerar 2FA</button>
            <button type="button" className="button ghost" onClick={() => act('revoke-sessions', `Encerrar todas as sessões de ${user.email}?`, 'Sessões encerradas.')}><LogOut size={16} /> Encerrar sessões</button>
          </div>
        </section>
      )}

      <section className="card admin-card">
        <h2><Eye size={18} /> Ver lançamentos (só leitura)</h2>
        {user.profiles.length === 0 ? <p className="muted">Esta conta ainda não tem perfis.</p> : (
          <form className="fiscal-form" onSubmit={openData}>
            <label>Perfil
              <select value={view.profile} onChange={(e) => setView({ ...view, profile: e.target.value })}>
                {user.profiles.map((p) => <option key={p.id} value={p.id}>{p.name} ({p.type === 'pj' ? 'MEI' : 'PF'})</option>)}
              </select>
            </label>
            <label>Mês<input type="month" value={view.mes} onChange={(e) => setView({ ...view, mes: e.target.value })} /></label>
            <label className="wide">Motivo do acesso (fica registrado)<input value={view.reason} onChange={(e) => setView({ ...view, reason: e.target.value })} placeholder="Ex.: usuário pediu ajuda pelo suporte" /></label>
            {viewError && <p className="err">{viewError}</p>}
            <div className="row"><button type="submit" className="button primary" disabled={view.reason.trim().length < 10}><Eye size={16} /> Abrir</button></div>
          </form>
        )}
        {data && <UserData data={data} />}
      </section>
    </div>
  )
}

function UserData({ data }) {
  const s = data.summary
  return (
    <div className="admin-data">
      <p className="muted">{data.profile.name} · {monthLabel(data.month)} · somente leitura</p>
      <div className="admin-counts">
        <div className="card"><span>Renda</span><b>{money(s.salario_total)}</b></div>
        <div className="card"><span>Gastos fixos</span><b>{money(s.total_gastos_fixos)}</b></div>
        <div className="card"><span>Compras</span><b>{money(s.total_compras_eventuais)}</b></div>
        <div className="card"><span>Saldo livre</span><b>{money(s.saldo_disponivel)}</b></div>
      </div>
      <DataTable title="Rendas" rows={data.incomes} cols={[['Descrição', (r) => r.descricao], ['Valor', (r) => money(r.valor)]]} />
      <DataTable title="Gastos fixos" rows={data.expenses} cols={[['Nome', (r) => r.nome], ['Vencimento', (r) => (r.dia_vencimento ? `dia ${r.dia_vencimento}` : '—')], ['Situação', (r) => (r.pago ? 'Pago' : 'A pagar')], ['Valor', (r) => money(r.valor)]]} />
      <DataTable title="Compras" rows={data.purchases} cols={[['Nome', (r) => r.nome], ['Data', (r) => dateLabel(String(r.data).slice(0, 10))], ['Valor', (r) => money(r.valor)]]} />
      <DataTable title="Dívidas (todas)" rows={data.debts} cols={[['Nome', (r) => r.name], ['Total', (r) => money(r.total_amount_cents)], ['Saldo devedor', (r) => money(r.saldo_devedor)], ['Situação', (r) => (r.situacao === 'quitada' ? 'Quitada' : 'Aberta')]]} />
    </div>
  )
}

function DataTable({ title, rows, cols }) {
  const list = Array.isArray(rows) ? rows : rows?.data ?? rows?.items ?? []
  return (
    <div className="admin-scroll">
      <h3>{title} <small>({list.length})</small></h3>
      {list.length === 0 ? <p className="muted">Nada neste mês.</p> : (
        <table className="admin-table">
          <thead><tr>{cols.map(([c]) => <th key={c}>{c}</th>)}</tr></thead>
          <tbody>{list.map((r, i) => <tr key={r.id ?? i}>{cols.map(([c, f]) => <td key={c}>{f(r)}</td>)}</tr>)}</tbody>
        </table>
      )}
    </div>
  )
}
