import { useCallback, useEffect, useState } from 'react'
import { AlertTriangle, Check, CircleCheck, Clock, Plus, Undo2 } from 'lucide-react'
import AttachmentUploader from '../components/AttachmentUploader'
import { EmptyState, ErrorState, LoadingState } from '../components/Feedback'
import PageHeader from '../components/PageHeader'
import { useMonth } from '../context/MonthContext'
import api from '../services/api'
import { dateLabel, monthLabel, moneyFromCents, parseCents } from '../utils/format'

function DasRow({ month, onChanged, onError }) {
  const [paying, setPaying] = useState(false)
  const [receipt, setReceipt] = useState(null)
  const das = month.das

  async function pay() {
    try { await api.patch(`/pj/das/${das.id}/pay`, { attachment_id: receipt?.id ?? null }); setPaying(false); setReceipt(null); onChanged('DAS marcada como paga.') }
    catch (requestError) { onError(requestError.userMessage) }
  }

  async function unpay() {
    if (!window.confirm('Voltar esta DAS para pendente?')) return
    try { await api.patch(`/pj/das/${das.id}/unpay`); onChanged('DAS voltou para pendente.') }
    catch (requestError) { onError(requestError.userMessage) }
  }

  return (
    <li className="das-row">
      <div className="purchase-info">
        <strong>{monthLabel(month.month_reference)}</strong>
        <small>Faturamento {moneyFromCents(month.revenue_cents)}</small>
      </div>
      {das && (
        <>
          <div className="das-status">
            <strong>{moneyFromCents(das.estimated_das_cents)}</strong>
            {das.status === 'paid'
              ? <span className="das-badge paid"><CircleCheck size={14} /> Paga{das.paid_at ? ` em ${dateLabel(das.paid_at.slice(0, 10))}` : ''}</span>
              : <span className={`das-badge ${das.overdue ? 'late' : 'pending'}`}><Clock size={14} /> {das.overdue ? 'Vencida' : 'Vence'} {dateLabel(das.due_date)}</span>}
          </div>
          <div className="row-actions">
            {das.status === 'paid'
              ? <>{das.attachments[0] && <AttachmentUploader label="" value={das.attachments[0]} readOnly />}<button className="button ghost compact" onClick={unpay}><Undo2 size={15} /> Desfazer</button></>
              : !paying && <button className="button secondary compact" onClick={() => setPaying(true)}><Check size={15} /> Marcar como paga</button>}
          </div>
          {paying && (
            <div className="das-pay">
              <AttachmentUploader label="Comprovante de pagamento (opcional)" value={receipt} onChange={setReceipt} />
              <div className="form-actions">
                <button className="button ghost compact" onClick={() => { setPaying(false); setReceipt(null) }}>Cancelar</button>
                <button className="button primary compact" onClick={pay}><Check size={15} /> Confirmar pagamento</button>
              </div>
            </div>
          )}
        </>
      )}
    </li>
  )
}

export default function Das() {
  const { month } = useMonth()
  const year = Number(month.slice(0, 4))
  const [data, setData] = useState(null)
  const [revenueMonth, setRevenueMonth] = useState(month)
  const [amount, setAmount] = useState('')
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')

  const load = useCallback(async () => {
    setLoading(true); setError('')
    try { const { data: overview } = await api.get('/pj/das', { params: { year } }); setData(overview) }
    catch (requestError) { setError(requestError.userMessage) }
    finally { setLoading(false) }
  }, [year])

  useEffect(() => { load() }, [load])
  useEffect(() => { setRevenueMonth(month) }, [month])

  async function chooseActivity(activity) {
    setError('')
    try { await api.put('/pj/activity', { mei_activity: activity }); setNotice('Atividade salva.'); await load() }
    catch (requestError) { setError(requestError.userMessage) }
  }

  async function submit(event) {
    event.preventDefault(); setError(''); setNotice('')
    const cents = parseCents(amount)
    if (cents === null || cents < 0) return setError('Informe o faturamento do mês, por exemplo 5.000,00 (pode ser 0).')
    setSaving(true)
    try {
      await api.post('/pj/revenue', { month_reference: revenueMonth, revenue_cents: cents })
      setNotice(`Faturamento de ${monthLabel(revenueMonth)} salvo.`); setAmount(''); await load()
    } catch (requestError) { setError(requestError.userMessage) }
    finally { setSaving(false) }
  }

  function changed(message) { setNotice(message); load() }

  if (loading && !data) return <LoadingState />
  const limit = data?.limit
  const estimate = data?.monthly_estimate

  return (
    <>
      <PageHeader title="DAS e faturamento" description="Lance o faturamento do mês, acompanhe a DAS e o limite anual do MEI." />
      {notice && <div className="notice" role="status"><Check size={17} />{notice}</div>}
      {error && <ErrorState message={error} onRetry={load} />}
      {data?.fiscal && data.fiscal.year_used !== data.year && (
        <div className="notice fiscal-fallback" role="status"><AlertTriangle size={17} />{data.fiscal.notice}</div>
      )}
      {data && (
        <>
          {limit.alert && (
            <div className={`limit-alert ${limit.exceeded ? 'exceeded' : ''}`} role="alert">
              <AlertTriangle size={20} />
              <div>
                <strong>{limit.exceeded ? 'Você passou do limite anual do MEI.' : `Você já faturou ${String(limit.used_percent).replace('.', ',')}% do limite anual do MEI.`}</strong>
                <span>{limit.exceeded ? 'Fale com um contador sobre o desenquadramento.' : `Faltam ${moneyFromCents(limit.remaining_cents)} para o limite de ${moneyFromCents(limit.annual_limit_cents)} em ${year}.`}</span>
              </div>
            </div>
          )}
          <div className="management-layout">
            <section className="form-panel" aria-labelledby="revenue-form-title">
              <div className="panel-heading"><div><h2 id="revenue-form-title">Faturamento do mês</h2><p>Se já houver valor no mês, ele é substituído.</p></div></div>
              <label><span>Atividade do MEI *</span>
                <select value={data.mei_activity ?? ''} onChange={(event) => chooseActivity(event.target.value)}>
                  {!data.mei_activity && <option value="" disabled>Escolha a atividade</option>}
                  {Object.entries(data.activities).map(([key, label]) => <option key={key} value={key}>{label}</option>)}
                </select>
              </label>
              <form onSubmit={submit}>
                <div className="form-row">
                  <label><span>Mês *</span><input required type="month" value={revenueMonth} onChange={(event) => setRevenueMonth(event.target.value)} /></label>
                  <label><span>Faturamento *</span><input required inputMode="decimal" value={amount} onChange={(event) => setAmount(event.target.value)} placeholder="5.000,00" /></label>
                </div>
                <div className="form-actions"><button className="button primary" disabled={saving || !data.mei_activity}>{saving ? 'Salvando…' : <><Plus size={17} /> Salvar faturamento</>}</button></div>
              </form>
              {estimate && (
                <div className="das-estimate">
                  <span>DAS estimada por mês em {year}</span>
                  <strong>{moneyFromCents(estimate.total_cents)}</strong>
                  <small>INSS {moneyFromCents(estimate.inss_cents)}{estimate.icms_cents ? ` · ICMS ${moneyFromCents(estimate.icms_cents)}` : ''}{estimate.iss_cents ? ` · ISS ${moneyFromCents(estimate.iss_cents)}` : ''}</small>
                  <small className="das-confirm">{data.fiscal?.notice ? `${data.fiscal.notice} ` : ''}A guia oficial sai no PGMEI.</small>
                </div>
              )}
              <div className="limit-meter" aria-label="Uso do limite anual do MEI">
                <div className="limit-meter-label"><span>Limite anual {year}</span><strong>{moneyFromCents(limit.accumulated_cents)} de {moneyFromCents(limit.annual_limit_cents)}</strong></div>
                <div className="limit-meter-track"><div className={`limit-meter-fill ${limit.alert ? 'warn' : ''}`} style={{ width: `${Math.min(100, limit.used_percent)}%` }} /></div>
              </div>
            </section>

            <section className="list-panel" aria-labelledby="das-list-title">
              <div className="list-toolbar"><div><h2 id="das-list-title">Meses de {year}</h2><p>{data.months.length} mês(es) lançado(s)</p></div></div>
              {data.months.length === 0 ? <EmptyState title="Nenhum faturamento lançado" description="Lance o faturamento do mês para ver a DAS e o vencimento." /> : (
                <ul className="purchase-list das-list">
                  {data.months.map((item) => <DasRow key={item.month_reference} month={item} onChanged={changed} onError={setError} />)}
                </ul>
              )}
            </section>
          </div>
        </>
      )}
    </>
  )
}
