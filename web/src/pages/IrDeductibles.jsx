import { useCallback, useEffect, useState } from 'react'
import { Check, Plus, Trash2 } from 'lucide-react'
import AttachmentUploader from '../components/AttachmentUploader'
import { EmptyState, ErrorState, LoadingState } from '../components/Feedback'
import PageHeader from '../components/PageHeader'
import api from '../services/api'
import { formatDocument, moneyFromCents, parseCents } from '../utils/format'

const currentYear = new Date().getFullYear()
const blank = { type: 'saude', description: '', amount: '', year: String(currentYear), recipient: '', attachment: null }

export default function IrDeductibles() {
  const [types, setTypes] = useState({})
  const [items, setItems] = useState([])
  const [year, setYear] = useState(String(currentYear))
  const [form, setForm] = useState(blank)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')

  const load = useCallback(async () => {
    setLoading(true); setError('')
    try {
      const [typeResponse, itemResponse] = await Promise.all([api.get('/ir/types'), api.get('/ir/deductibles', { params: { year } })])
      setTypes(typeResponse.data.deductibles); setItems(itemResponse.data)
    } catch (requestError) { setError(requestError.userMessage) }
    finally { setLoading(false) }
  }, [year])

  useEffect(() => { load() }, [load])

  function update(field, value) { setForm((current) => ({ ...current, [field]: value })) }

  async function submit(event) {
    event.preventDefault(); setError(''); setNotice('')
    const cents = parseCents(form.amount)
    if (cents === null || cents <= 0) return setError('Informe um valor maior que zero, por exemplo 3.000,00.')
    setSaving(true)
    try {
      await api.post('/ir/deductibles', {
        type: form.type, description: form.description.trim() || null, amount_cents: cents,
        year: Number(form.year), recipient_cpf_cnpj: form.recipient.trim() || null,
        attachment_id: form.attachment?.id ?? null,
      })
      setNotice('Dedutível cadastrado.'); setForm({ ...blank, year: form.year }); setYear(form.year); await load()
    } catch (requestError) { setError(requestError.userMessage) }
    finally { setSaving(false) }
  }

  async function remove(item) {
    if (!window.confirm('Excluir este dedutível? O comprovante anexado também será apagado.')) return
    try { await api.delete(`/ir/deductibles/${item.id}`); setNotice('Dedutível excluído.'); await load() }
    catch (requestError) { setError(requestError.userMessage) }
  }

  const total = items.reduce((sum, item) => sum + item.amount_cents, 0)

  return (
    <>
      <PageHeader title="Dedutíveis" description="Saúde e educação que abatem do IR, com quem recebeu e o comprovante." />
      {notice && <div className="notice" role="status"><Check size={17} />{notice}</div>}
      {error && <ErrorState message={error} onRetry={load} />}
      <div className="management-layout">
        <section className="form-panel" aria-labelledby="ded-form-title">
          <div className="panel-heading"><div><h2 id="ded-form-title">Adicionar dedutível</h2><p>Guarde o recibo agora para não procurar na época do IR.</p></div></div>
          <form onSubmit={submit}>
            <label><span>Tipo *</span>
              <select value={form.type} onChange={(event) => update('type', event.target.value)}>
                {Object.entries(types).map(([key, label]) => <option key={key} value={key}>{label}</option>)}
              </select>
            </label>
            <label><span>Descrição</span><input maxLength="255" value={form.description} onChange={(event) => update('description', event.target.value)} placeholder="Ex.: Mensalidade da escola" /></label>
            <div className="form-row">
              <label><span>Valor *</span><input required inputMode="decimal" value={form.amount} onChange={(event) => update('amount', event.target.value)} placeholder="3.000,00" /></label>
              <label><span>Ano *</span><input required type="number" min="2000" max={currentYear + 1} value={form.year} onChange={(event) => update('year', event.target.value)} /></label>
            </div>
            <label><span>CPF ou CNPJ de quem recebeu</span><input inputMode="numeric" maxLength="18" value={form.recipient} onChange={(event) => update('recipient', event.target.value)} placeholder="Ex.: CNPJ da escola" /></label>
            <AttachmentUploader label="Recibo ou nota" value={form.attachment} onChange={(attachment) => update('attachment', attachment)} />
            <div className="form-actions">
              <button className="button primary" disabled={saving}>{saving ? 'Salvando…' : <><Plus size={17} /> Cadastrar dedutível</>}</button>
            </div>
          </form>
        </section>

        <section className="list-panel" aria-labelledby="ded-list-title">
          <div className="list-toolbar">
            <div><h2 id="ded-list-title">Dedutíveis de {year}</h2><p>{items.length} registro(s) · {moneyFromCents(total)}</p></div>
            <label className="month-picker"><span>Ano</span><input type="number" min="2000" max={currentYear + 1} value={year} onChange={(event) => setYear(event.target.value)} /></label>
          </div>
          {loading ? <LoadingState /> : items.length === 0 ? <EmptyState title="Nenhum dedutível neste ano" description="Cadastre o primeiro pelo formulário." /> : (
            <ul className="purchase-list">
              {items.map((item) => (
                <li key={item.id}>
                  <span className="purchase-date"><span>{item.year}</span></span>
                  <div className="purchase-info">
                    <strong>{item.description || types[item.type] || item.type}</strong>
                    <small>{(types[item.type] || item.type).split(' (')[0]}{item.recipient_cpf_cnpj ? ` · ${formatDocument(item.recipient_cpf_cnpj)}` : ''}</small>
                    {item.attachments[0] && <AttachmentUploader label="" value={item.attachments[0]} readOnly />}
                  </div>
                  <strong className="purchase-value">{moneyFromCents(item.amount_cents)}</strong>
                  <div className="row-actions"><button className="icon-button danger" onClick={() => remove(item)} aria-label="Excluir dedutível"><Trash2 size={17} /></button></div>
                </li>
              ))}
            </ul>
          )}
        </section>
      </div>
    </>
  )
}
