import { useCallback, useEffect, useState } from 'react'
import { Check, Plus, Trash2 } from 'lucide-react'
import AttachmentUploader from '../components/AttachmentUploader'
import { EmptyState, ErrorState, LoadingState } from '../components/Feedback'
import PageHeader from '../components/PageHeader'
import api from '../services/api'
import { dateLabel, formatDocument, moneyFromCents, parseCents } from '../utils/format'

const blank = { kind: 'car', group: '02', code: '01', description: '', acquisition_date: '', amount: '', owner: '', attachment: null }

export default function IrAssets() {
  const [types, setTypes] = useState({})
  const [assets, setAssets] = useState([])
  const [form, setForm] = useState(blank)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')

  const load = useCallback(async () => {
    setLoading(true); setError('')
    try {
      const [typeResponse, assetResponse] = await Promise.all([api.get('/ir/types'), api.get('/ir/assets')])
      setTypes(typeResponse.data.assets); setAssets(assetResponse.data)
    } catch (requestError) { setError(requestError.userMessage) }
    finally { setLoading(false) }
  }, [])

  useEffect(() => { load() }, [load])

  function update(field, value) { setForm((current) => ({ ...current, [field]: value })) }

  function chooseKind(kind) {
    const type = types[kind] || {}
    setForm((current) => ({ ...current, kind, group: type.group ?? '', code: type.code ?? '' }))
  }

  async function submit(event) {
    event.preventDefault(); setError(''); setNotice('')
    const cents = form.amount ? parseCents(form.amount) : null
    if (form.amount && (cents === null || cents <= 0)) return setError('Informe um valor maior que zero, por exemplo 50.000,00.')
    setSaving(true)
    try {
      await api.post('/ir/assets', {
        group: form.group, code: form.code, description: form.description.trim(),
        acquisition_date: form.acquisition_date || null,
        acquisition_amount_cents: cents,
        owner_cpf_cnpj: form.owner.trim() || null,
        attachment_id: form.attachment?.id ?? null,
      })
      setNotice('Bem cadastrado.'); setForm(blank); await load()
    } catch (requestError) { setError(requestError.userMessage) }
    finally { setSaving(false) }
  }

  async function remove(asset) {
    if (!window.confirm(`Excluir "${asset.description}"? O comprovante anexado também será apagado.`)) return
    try { await api.delete(`/ir/assets/${asset.id}`); setNotice('Bem excluído.'); await load() }
    catch (requestError) { setError(requestError.userMessage) }
  }

  const isOther = form.kind === 'other'

  return (
    <>
      <PageHeader title="Meus bens" description="Carro, imóvel, ações: o que você tem fica guardado no formato da declaração do IR." />
      {notice && <div className="notice" role="status"><Check size={17} />{notice}</div>}
      {error && <ErrorState message={error} onRetry={load} />}
      <div className="management-layout">
        <section className="form-panel" aria-labelledby="asset-form-title">
          <div className="panel-heading"><div><h2 id="asset-form-title">Adicionar bem</h2><p>Comece pelo que você comprou. O código da Receita é preenchido para você.</p></div></div>
          <form onSubmit={submit}>
            <label><span>O que é? *</span>
              <select value={form.kind} onChange={(event) => chooseKind(event.target.value)}>
                {Object.entries(types).map(([key, type]) => <option key={key} value={key}>{type.label}</option>)}
              </select>
            </label>
            <div className="form-row">
              <label><span>Grupo</span><input required inputMode="numeric" maxLength="2" readOnly={!isOther} value={form.group} onChange={(event) => update('group', event.target.value.replace(/\D/g, ''))} /></label>
              <label><span>Código</span><input required inputMode="numeric" maxLength="4" readOnly={!isOther} value={form.code} onChange={(event) => update('code', event.target.value.replace(/\D/g, ''))} /></label>
            </div>
            <label><span>Descrição *</span><input required maxLength="255" value={form.description} onChange={(event) => update('description', event.target.value)} placeholder="Ex.: Meu carro, Onix 2022, placa ABC1D23" /></label>
            <div className="form-row">
              <label><span>Valor pago</span><input inputMode="decimal" value={form.amount} onChange={(event) => update('amount', event.target.value)} placeholder="50.000,00" /></label>
              <label><span>Data da compra</span><input type="date" value={form.acquisition_date} onChange={(event) => update('acquisition_date', event.target.value)} /></label>
            </div>
            <label><span>CPF ou CNPJ do titular</span><input inputMode="numeric" maxLength="18" value={form.owner} onChange={(event) => update('owner', event.target.value)} placeholder="Opcional" /></label>
            <AttachmentUploader label="Nota ou contrato" value={form.attachment} onChange={(attachment) => update('attachment', attachment)} />
            <div className="form-actions">
              <button className="button primary" disabled={saving}>{saving ? 'Salvando…' : <><Plus size={17} /> Cadastrar bem</>}</button>
            </div>
          </form>
        </section>

        <section className="list-panel" aria-labelledby="assets-list-title">
          <div className="list-toolbar"><div><h2 id="assets-list-title">Bens cadastrados</h2><p>{assets.length} bem(ns)</p></div></div>
          {loading ? <LoadingState /> : assets.length === 0 ? <EmptyState title="Nenhum bem cadastrado" description="Cadastre o primeiro bem pelo formulário." /> : (
            <ul className="purchase-list">
              {assets.map((asset) => (
                <li key={asset.id}>
                  <span className="purchase-date"><span>{asset.group}.{asset.code}</span></span>
                  <div className="purchase-info">
                    <strong>{asset.description}</strong>
                    <small>
                      {asset.acquisition_date ? `Comprado em ${dateLabel(asset.acquisition_date)}` : 'Sem data de compra'}
                      {asset.owner_cpf_cnpj ? ` · ${formatDocument(asset.owner_cpf_cnpj)}` : ''}
                    </small>
                    {asset.attachments[0] && <AttachmentUploader label="" value={asset.attachments[0]} readOnly />}
                  </div>
                  <strong className="purchase-value">{asset.acquisition_amount_cents ? moneyFromCents(asset.acquisition_amount_cents) : '—'}</strong>
                  <div className="row-actions"><button className="icon-button danger" onClick={() => remove(asset)} aria-label={`Excluir ${asset.description}`}><Trash2 size={17} /></button></div>
                </li>
              ))}
            </ul>
          )}
        </section>
      </div>
    </>
  )
}
