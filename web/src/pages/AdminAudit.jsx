import { useCallback, useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { ArrowLeft, ScrollText } from 'lucide-react'
import api from '../services/api'
import { LoadingState } from '../components/Feedback'
import { useAdminGuard } from '../hooks/useAdminGuard'

const LABELS = {
  'auth.provider_ok': 'Entrou pelo provedor',
  'auth.denied': 'Entrada negada',
  'users.list': 'Listou usuários',
  'user.show': 'Abriu conta',
  'user.view_data': 'Viu lançamentos',
  'user.block': 'Bloqueou conta',
  'user.unblock': 'Desbloqueou conta',
  'user.reset_2fa': 'Zerou 2FA',
  'user.revoke_sessions': 'Encerrou sessões',
  'fiscal.create': 'Cadastrou valores fiscais',
  'fiscal.update': 'Editou valores fiscais',
  'fiscal.confirm': 'Confirmou valores fiscais',
  'cli.reset_2fa': 'Zerou 2FA do master (servidor)',
}
const FILTERS = [['', 'Tudo'], ['auth', 'Entradas'], ['user.', 'Contas'], ['fiscal', 'Fiscal']]

function details(meta) {
  if (!meta) return ''
  const parts = []
  if (meta.email) parts.push(meta.email)
  if (meta.login) parts.push(meta.login)
  if (meta.month) parts.push(`mês ${meta.month}`)
  if (meta.reason) parts.push(`motivo: ${meta.reason}`)
  if (meta.q) parts.push(`busca: ${meta.q}`)
  if (meta.sessions !== undefined) parts.push(`${meta.sessions} sessão(ões)`)
  return parts.join(' · ')
}

/** Registro de tudo o que o master fez e das entradas negadas. */
export default function AdminAudit() {
  const navigate = useNavigate()
  const guard = useAdminGuard()
  const [filter, setFilter] = useState('')
  const [page, setPage] = useState(1)
  const [data, setData] = useState(null)

  const load = useCallback(async () => {
    try { const { data: r } = await api.get('/admin/audit', { params: { action: filter || undefined, page } }); setData(r) } catch (err) { guard(err) }
  }, [filter, page, guard])
  useEffect(() => { load() }, [load])

  return (
    <div className="admin-panel">
      <header className="admin-head">
        <div>
          <button type="button" className="link-btn" onClick={() => navigate('/admin/painel')}><ArrowLeft size={14} /> Administração</button>
          <h1><ScrollText size={22} /> Registro de ações</h1>
          <p>Tudo o que o administrador fez e as tentativas de entrada negadas.</p>
        </div>
      </header>
      <div className="row">
        {FILTERS.map(([v, l]) => <button key={v} type="button" className={`button ${filter === v ? 'primary' : 'ghost'} small`} onClick={() => { setFilter(v); setPage(1) }}>{l}</button>)}
      </div>
      {!data ? <LoadingState label="Carregando o registro…" /> : (
        <section className="card admin-card">
          <div className="admin-scroll">
            <table className="admin-table">
              <thead><tr><th>Quando</th><th>Ação</th><th>Detalhes</th><th>IP</th></tr></thead>
              <tbody>
                {data.data.map((l) => (
                  <tr key={l.id}>
                    <td>{new Date(l.created_at).toLocaleString('pt-BR')}</td>
                    <td className={l.action === 'auth.denied' ? 'warn' : ''}>{LABELS[l.action] ?? l.action}</td>
                    <td className="wrap">{details(l.meta) || l.target || '—'}</td>
                    <td>{l.ip}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <div className="row">
            <button type="button" className="button ghost small" disabled={page <= 1} onClick={() => setPage(page - 1)}>Anterior</button>
            <span className="muted">Página {data.meta.page} de {data.meta.last_page} · {data.meta.total} registros</span>
            <button type="button" className="button ghost small" disabled={page >= data.meta.last_page} onClick={() => setPage(page + 1)}>Próxima</button>
          </div>
        </section>
      )}
    </div>
  )
}
