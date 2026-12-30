import { useCallback, useEffect, useRef, useState } from 'react'
import { AlertCircle, ArrowRight, CheckCircle2, ChevronDown, CreditCard, Landmark, PiggyBank, ReceiptText } from 'lucide-react'
import { Link } from 'react-router-dom'
import { useMonth } from '../context/MonthContext'
import api from '../services/api'
import { dateLabel, money, monthLabel } from '../utils/format'
import { ErrorState, LoadingState } from '../components/Feedback'
import '../styles/painel-v2.css'

const CATEGORY_COLORS = ['#1f7a62', '#e17855', '#d6a735', '#416f83', '#7e6a9c', '#8a7964']

function hello() {
  const h = new Date().getHours()
  return h < 12 ? 'Bom dia' : h < 18 ? 'Boa tarde' : 'Boa noite'
}

/** Número que conta até o valor (1-(1-t)^4, 1300ms), como no modelo V2. */
function CountUp({ cents }) {
  const [value, setValue] = useState(0)
  const frame = useRef(0)
  useEffect(() => {
    if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) { setValue(cents); return undefined }
    const start = performance.now()
    const tick = (now) => {
      const t = Math.min(1, (now - start) / 1300)
      setValue(Math.round(cents * (1 - (1 - t) ** 4)))
      if (t < 1) frame.current = requestAnimationFrame(tick)
    }
    frame.current = requestAnimationFrame(tick)
    // Se o navegador não roda quadros (aba em segundo plano, janela minimizada), garante o valor final.
    const done = setTimeout(() => setValue(cents), 1400)
    return () => { cancelAnimationFrame(frame.current); clearTimeout(done) }
  }, [cents])
  return <>{money(value)}</>
}

function Title({ text }) {
  return <h1 aria-label={text}>{text.split(' ').map((word, i) => <span key={i} aria-hidden="true">{i > 0 && ' '}<span className="w" style={{ '--i': i }}>{word}</span></span>)}</h1>
}

const percentOf = (part, whole) => (whole > 0 ? Math.round((part / whole) * 100) : 0)

/** Linha da divisão da renda: clicar abre os valores reais (itens do grupo ou a conta do saldo). */
function SplitRow({ row, n, income, max, month, summary }) {
  const [open, setOpen] = useState(false)
  const [items, setItems] = useState(null)

  async function toggle() {
    const next = !open
    setOpen(next)
    if (next && items === null && (row.key === 'fixed' || row.key === 'purchases')) {
      try {
        const { data } = await api.get(row.key === 'fixed' ? '/expenses' : '/purchases', { params: { mes: month } })
        setItems([...data].sort((a, b) => b.valor - a.valor))
      } catch { setItems([]) }
    }
  }

  return (
    <div className={`split ${open ? 'open' : ''}`}>
      <button type="button" className="r" style={{ '--n': n, '--bar': row.color }} aria-expanded={open} onClick={toggle}>
        <i style={{ width: `${(Math.max(0, row.value) / max) * 100}%` }} />
        <span className="dot" style={{ background: row.color }} /><span className="name">{row.name}</span>
        <b>{money(row.value)} <small>· {percentOf(Math.max(0, row.value), income)}%</small></b>
        <ChevronDown size={16} className="chev" />
      </button>
      {open && (
        <div className="split-detail">
          {(row.key === 'fixed' || row.key === 'purchases') && (
            items === null ? <p className="muted">Carregando…</p>
              : items.length === 0 ? <p className="muted">Nada lançado em {monthLabel(month)}.</p>
              : <ul>{items.map((it) => (
                <li key={it.id}>
                  <span>{it.nome}<small>{row.key === 'fixed' ? `${it.pago ? 'Pago' : 'A pagar'}${it.dia_vencimento ? ` · dia ${it.dia_vencimento}` : ''}` : dateLabel(it.data)}{it.categoria_nome ? ` · ${it.categoria_nome}` : ''}</small></span>
                  <b>{money(it.valor)}</b>
                </li>
              ))}</ul>
          )}
          {row.key === 'goal' && (
            <p>Você separa <b>{String(summary.percentual_meta).replace('.', ',')}%</b> da renda: <b>{money(summary.valor_meta_economia)}</b> de {money(income)}.</p>
          )}
          {row.key === 'free' && (
            <ul className="calc">
              <li><span>Renda</span><b>{money(income)}</b></li>
              <li><span>− Gastos fixos</span><b>{money(summary.total_gastos_fixos)}</b></li>
              <li><span>− Compras</span><b>{money(summary.total_compras_eventuais)}</b></li>
              <li><span>− Meta de economia</span><b>{money(summary.valor_meta_economia)}</b></li>
              <li className="total"><span>= Saldo livre</span><b>{money(summary.saldo_disponivel)}</b></li>
            </ul>
          )}
          <Link className="link" to={row.to}>{row.link ?? `Abrir ${row.name.toLowerCase()}`} <ArrowRight size={14} /></Link>
        </div>
      )}
    </div>
  )
}

export default function Dashboard() {
  const { month } = useMonth()
  const [summary, setSummary] = useState(null)
  const [alerts, setAlerts] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  const load = useCallback(async () => {
    setLoading(true); setError('')
    try {
      const [summaryResponse, alertsResponse] = await Promise.all([api.get('/summary', { params: { mes: month } }), api.get('/alerts')])
      setSummary(summaryResponse.data); setAlerts(alertsResponse.data)
    } catch (requestError) {
      setError(requestError.response?.status === 403 && !localStorage.getItem('compasso_active_profile')
        ? 'Escolha um perfil para ver o painel.' : requestError.userMessage)
    } finally { setLoading(false) }
  }, [month])

  useEffect(() => { load() }, [load])

  if (loading) return <LoadingState label={`Organizando ${monthLabel(month)}…`} />
  if (error) return <ErrorState message={error} onRetry={load} />

  const s = summary
  const income = s.salario_total
  const tiles = [
    { to: '/renda-meta', icon: Landmark, label: 'Renda', value: income, note: 'Total recebido' },
    { to: '/gastos', icon: ReceiptText, label: 'Gastos fixos', value: s.total_gastos_fixos, note: `${money(s.total_pago)} já pagos` },
    { to: '/compras', icon: CreditCard, label: 'Compras', value: s.total_compras_eventuais, note: 'Gastos eventuais' },
    { to: '/renda-meta', icon: PiggyBank, label: 'Meta', value: s.valor_meta_economia, note: `${String(s.percentual_meta).replace('.', ',')}% da renda`, on: true },
  ]
  const destination = [
    { key: 'fixed', name: 'Gastos fixos', value: s.total_gastos_fixos, color: '#416f83', to: '/gastos' },
    { key: 'purchases', name: 'Compras', value: s.total_compras_eventuais, color: '#e17855', to: '/compras' },
    { key: 'goal', name: 'Meta de economia', value: s.valor_meta_economia, color: '#d6a735', to: '/renda-meta', link: 'Ajustar a meta' },
    { key: 'free', name: 'Saldo livre', value: s.saldo_disponivel, color: '#1f7a62', to: '/renda-meta', link: 'Ajustar renda e meta' },
  ]
  const maxDestination = Math.max(1, ...destination.map((d) => Math.max(0, d.value)))
  const categories = s.gastos_por_categoria.slice(0, 6)
  const maxCategory = Math.max(1, ...categories.map((c) => c.total))
  const negative = s.saldo_disponivel < 0

  return (
    <div className="pv2">
      <section className="phead">
        <div><Title text={`Seu mês em ${monthLabel(month)}`} /><p>Veja o que entrou, o que ainda pede atenção e quanto permanece livre.</p></div>
        <div className="act"><Link className="button primary" to="/gastos">Registrar gasto <ArrowRight size={17} /></Link></div>
      </section>

      <article className="card" style={{ '--d': '0ms' }}>
        <div className="ov">
          <div className="rv">
            <p className="hello">{hello()}! Este é o seu saldo livre</p>
            <div className="huge"><span><CountUp cents={s.saldo_disponivel} /></span><small>depois de gastos e da meta</small></div>
            <div className="vs">
              <span className={`chg ${negative ? 'down' : 'up'}`}>{negative ? 'Estourado' : `${percentOf(s.saldo_disponivel, income)}% da renda`}</span>
              {income === 0 ? 'Cadastre a renda do mês para ver a proporção.' : `de ${money(income)} recebidos`}
            </div>
          </div>
          <div className="tiles">
            {tiles.map(({ to, icon: Icon, label, value, note, on }, n) => (
              <Link key={label} to={to} className={`tile rv ${on ? 'on' : ''}`} style={{ '--i': n }}>
                <span className="tl"><i><Icon size={14} /></i>{label}</span>
                <b>{money(value)}</b>
                <small>{note}</small>
              </Link>
            ))}
          </div>
        </div>
        <div className="divider" />
        <div className="head rv" style={{ '--i': 4 }}><div><h2>Para onde vai a renda</h2><span className="sub">Como {money(income)} se dividem neste mês</span></div></div>
        <div className="hb">
          {destination.map((d, n) => (
            <SplitRow key={d.key} row={d} n={n} income={income} max={maxDestination} month={month} summary={s} />
          ))}
        </div>
      </article>

      <section className="g3">
        <article className="card hero" style={{ '--d': '70ms' }}>
          <div className="rv"><span className="pill">A pagar em {monthLabel(month)}</span></div>
          <div className="bignum rv" style={{ '--i': 1 }}><CountUp cents={s.total_a_pagar} /></div>
          <p className="rv" style={{ '--i': 2 }}>{s.total_a_pagar > 0 ? `${alerts.length} conta(s) vencendo nos próximos dias` : 'Tudo pago por enquanto'}</p>
          <div className="spacer" />
          <Link className="btn-white rv" style={{ '--i': 3 }} to="/gastos">Ver gastos fixos <ArrowRight size={16} /></Link>
        </article>

        <article className="card" style={{ '--d': '140ms' }}>
          <div className="head rv"><div><h2>Para onde foi</h2><span className="sub">Fixos e compras por categoria</span></div><Link className="ghost-btn" to="/compras">Compras</Link></div>
          {categories.length === 0 ? (
            <div className="clear rv"><strong>Nenhum gasto neste mês</strong><span>Cadastre um gasto ou uma compra para ver a distribuição.</span></div>
          ) : (
            <div className="hb">
              {categories.map((c, n) => (
                <div key={c.categoria} className="r" style={{ '--n': n, '--bar': CATEGORY_COLORS[n % CATEGORY_COLORS.length] }}>
                  <i style={{ width: `${(c.total / maxCategory) * 100}%` }} />
                  <span className="name">{c.categoria}</span><b>{money(c.total)}</b>
                </div>
              ))}
            </div>
          )}
        </article>

        <article className="card" style={{ '--d': '210ms' }}>
          <div className="head rv"><div><h2>Vencendo logo</h2><span className="sub">Próximos cinco dias</span></div></div>
          {alerts.length === 0 ? (
            <div className="clear rv"><CheckCircle2 size={30} /><strong>Nada urgente por aqui</strong><span>Não há contas vencendo nos próximos cinco dias.</span></div>
          ) : (
            <ul className="due">
              {alerts.slice(0, 5).map((alert, n) => (
                <li key={alert.id} style={{ '--n': n }}>
                  <span className="fi"><AlertCircle size={17} /></span>
                  <div className="tx"><b>{alert.nome}</b><small>{alert.dias_restantes === 0 ? 'Vence hoje' : `Vence em ${alert.dias_restantes} dia${alert.dias_restantes > 1 ? 's' : ''}`}</small></div>
                  <b>{money(alert.valor)}</b>
                </li>
              ))}
            </ul>
          )}
          <Link className="link" to="/gastos">Ver todos os gastos <ArrowRight size={15} /></Link>
        </article>
      </section>
    </div>
  )
}
