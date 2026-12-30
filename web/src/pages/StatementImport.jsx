import { useEffect, useMemo, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import { FileUp, RotateCcw } from 'lucide-react'
import { ErrorState } from '../components/Feedback'
import PageHeader from '../components/PageHeader'
import { usePrefs } from '../context/PrefsContext'
import api from '../services/api'
import { dateLabel, money } from '../utils/format'

const KINDS = [['purchase', 'Compra'], ['income', 'Renda'], ['skip', 'Ignorar']]

/** Importação manual de extrato OFX/CSV: prévia, conferência e importação sem duplicar. */
export default function StatementImport() {
  const { toast } = usePrefs()
  const input = useRef(null)
  const [preview, setPreview] = useState(null)
  const [rows, setRows] = useState([])
  const [categories, setCategories] = useState([])
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [result, setResult] = useState(null)
  const [dragging, setDragging] = useState(false)

  useEffect(() => { api.get('/categories').then(({ data }) => setCategories(data)).catch(() => {}) }, [])

  async function send(file) {
    if (!file) return
    setBusy(true); setError(''); setResult(null)
    const form = new FormData()
    form.append('file', file)
    try {
      const { data } = await api.post('/imports/preview', form, { headers: { 'Content-Type': 'multipart/form-data' }, timeout: 60000 })
      setPreview({ ...data, filename: file.name })
      setRows(data.rows.map((r) => ({ ...r, kind: r.duplicate ? 'skip' : r.kind, categoria_id: null })))
    } catch (e) { setError(e.userMessage) }
    finally { setBusy(false); if (input.current) input.current.value = '' }
  }

  function patch(index, values) { setRows((list) => list.map((r, i) => (i === index ? { ...r, ...values } : r))) }

  const counts = useMemo(() => ({
    purchase: rows.filter((r) => !r.duplicate && r.kind === 'purchase').length,
    income: rows.filter((r) => !r.duplicate && r.kind === 'income').length,
  }), [rows])

  async function commit() {
    setBusy(true); setError('')
    try {
      const { data } = await api.post('/imports', { rows: rows.filter((r) => !r.duplicate) })
      setResult(data); setPreview(null); setRows([])
      toast(`${data.purchases + data.incomes} lançamento(s) importado(s)`)
    } catch (e) { setError(e.userMessage) }
    finally { setBusy(false) }
  }

  return (
    <>
      <PageHeader title="Importar extrato" description="Baixe o extrato em OFX ou CSV no site ou app do banco e suba aqui. Você confere tudo antes de importar." />
      {error && <ErrorState message={error} />}

      {result && (
        <div className="notice" role="status">
          Importados: {result.purchases} compra(s) e {result.incomes} renda(s). {result.skipped > 0 && `${result.skipped} ignorado(s). `}{result.duplicates > 0 && `${result.duplicates} já existia(m). `}
          <Link to="/compras">Ver compras</Link>
        </div>
      )}

      {!preview && (
        <section
          className={`form-panel import-drop ${dragging ? 'on' : ''}`}
          onDragOver={(e) => { e.preventDefault(); setDragging(true) }}
          onDragLeave={() => setDragging(false)}
          onDrop={(e) => { e.preventDefault(); setDragging(false); send(e.dataTransfer.files[0]) }}
        >
          <span className="import-icon"><FileUp size={26} /></span>
          <h2>Arraste o arquivo aqui</h2>
          <p>OFX ou CSV, até 2 MB. Saídas viram compras e entradas viram renda.</p>
          <button className="button primary" disabled={busy} onClick={() => input.current?.click()}>{busy ? 'Lendo…' : 'Escolher arquivo'}</button>
          <input ref={input} type="file" accept=".ofx,.csv,.txt,.qfx" hidden onChange={(e) => send(e.target.files[0])} />
          <small>Se você subir o mesmo período de novo, o que já foi importado não se repete.</small>
        </section>
      )}

      {preview && (
        <section className="list-panel">
          <div className="list-toolbar import-toolbar">
            <div>
              <h2>{preview.filename}</h2>
              <p>{preview.summary.total} lançamento(s) · saídas {money(Math.abs(preview.summary.out_cents))} · entradas {money(preview.summary.in_cents)}{preview.summary.duplicates > 0 && ` · ${preview.summary.duplicates} já importado(s)`}</p>
            </div>
            <div className="import-actions">
              <button className="button secondary" onClick={() => { setPreview(null); setRows([]) }}><RotateCcw size={16} />Outro arquivo</button>
              <button className="button primary" disabled={busy || counts.purchase + counts.income === 0} onClick={commit}>
                {busy ? 'Importando…' : `Importar ${counts.purchase + counts.income}`}
              </button>
            </div>
          </div>
          <div className="data-table-wrap">
            <table className="data-table import-table">
              <thead><tr><th>Data</th><th>Descrição</th><th>Valor</th><th>Vai para</th><th>Categoria</th></tr></thead>
              <tbody>
                {rows.map((r, i) => (
                  <tr key={r.external_id} className={r.duplicate ? 'is-paid' : ''}>
                    <td data-label="Data">{dateLabel(r.date)}</td>
                    <td data-label="Descrição"><strong>{r.description}</strong>{r.duplicate && <small>Já importado</small>}</td>
                    <td data-label="Valor" className={`money-cell ${r.amount_cents < 0 ? 'neg' : 'pos'}`}>{r.amount_cents < 0 ? '−' : '+'}{money(Math.abs(r.amount_cents))}</td>
                    <td data-label="Vai para">
                      <select aria-label={`Destino de ${r.description}`} value={r.kind} disabled={r.duplicate} onChange={(e) => patch(i, { kind: e.target.value })}>
                        {KINDS.map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                      </select>
                    </td>
                    <td data-label="Categoria">
                      {r.kind === 'purchase' && !r.duplicate ? (
                        <select aria-label={`Categoria de ${r.description}`} value={r.categoria_id ?? ''} onChange={(e) => patch(i, { categoria_id: e.target.value ? Number(e.target.value) : null })}>
                          <option value="">Sem categoria</option>
                          {categories.map((c) => <option key={c.id} value={c.id}>{c.nome}</option>)}
                        </select>
                      ) : <span className="muted">—</span>}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      )}
    </>
  )
}
