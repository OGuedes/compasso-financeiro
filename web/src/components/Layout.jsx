import { useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react'
import { BarChart3, Building2, ChevronLeft, ChevronRight, Compass, CreditCard, FileHeart, HandCoins, House, Landmark, LogOut, Moon, ReceiptText, Search, Settings, ShieldCheck, Sun, Upload, Users } from 'lucide-react'
import { NavLink, useLocation, useNavigate } from 'react-router-dom'
import { useMonth } from '../context/MonthContext'
import { usePrefs } from '../context/PrefsContext'
import { useHasTool, useProfileTools } from '../context/ProfileToolsContext'
import { clearSession, logout as apiLogout } from '../services/api'
import { monthLabel } from '../utils/format'

const navigation = [
  { to: '/', label: 'Visão geral', icon: BarChart3 },
  { to: '/gastos', label: 'Gastos fixos', icon: ReceiptText },
  { to: '/compras', label: 'Compras', icon: CreditCard },
  { to: '/importar', label: 'Importar extrato', icon: Upload },
  { to: '/renda-meta', label: 'Renda e meta', icon: Landmark },
  { to: '/dividas', label: 'Dívidas', icon: HandCoins },
  { to: '/ir/bens', label: 'Meus bens', icon: House, tool: 'ir', sep: true },
  { to: '/ir/dedutiveis', label: 'Dedutíveis', icon: FileHeart, tool: 'ir' },
  { to: '/das', label: 'DAS e faturamento', icon: Building2, tool: 'das', onlyPj: true },
  { to: '/configuracoes', label: 'Configurações', icon: Settings, sep: true },
]

// A abertura toca uma vez por carregamento da página, e só se ela abrir na Visão geral.
let introPlayed = false

function Intro() {
  const { pathname } = useLocation()
  const [state, setState] = useState(() => (!introPlayed && pathname === '/' ? 'show' : 'done'))
  useEffect(() => {
    if (state !== 'show') return undefined
    introPlayed = true
    const a = setTimeout(() => setState('leaving'), 1300)
    const b = setTimeout(() => setState('done'), 1800)
    return () => { clearTimeout(a); clearTimeout(b) }
  }, [state])
  if (state === 'done') return null
  return (
    <div className={`v2-boot ${state === 'leaving' ? 'leaving' : ''}`} aria-hidden="true">
      <div><span className="v2-mark"><Compass size={44} /></span><strong>Compasso</strong><small>seu mês, em perspectiva</small></div>
    </div>
  )
}

function CommandPalette({ items, onClose }) {
  const navigate = useNavigate()
  const { prefs, update } = usePrefs()
  const [query, setQuery] = useState('')
  const [hl, setHl] = useState(0)
  const actions = useMemo(() => [
    ...items.map((i) => ({ label: i.label, hint: 'ir', icon: i.icon, run: () => navigate(i.to) })),
    { label: 'Trocar de perfil', hint: 'ir', icon: Users, run: () => navigate('/perfis') },
    { label: prefs.theme === 'dark' ? 'Tema claro' : 'Tema escuro', hint: 'tema', icon: prefs.theme === 'dark' ? Sun : Moon, run: () => update({ theme: prefs.theme === 'dark' ? 'light' : 'dark' }, 'Tema alterado') },
  ], [items, navigate, prefs.theme, update])
  const q = query.trim().toLowerCase()
  const results = actions.filter((a) => a.label.toLowerCase().includes(q))

  function run(action) { onClose(); action.run() }
  function onKey(event) {
    if (event.key === 'ArrowDown') { event.preventDefault(); setHl((h) => Math.min(h + 1, results.length - 1)) }
    if (event.key === 'ArrowUp') { event.preventDefault(); setHl((h) => Math.max(h - 1, 0)) }
    if (event.key === 'Enter' && results[hl]) run(results[hl])
    if (event.key === 'Escape') onClose()
  }

  return (
    <div className="v2-scrim" onMouseDown={(e) => e.target === e.currentTarget && onClose()}>
      <div className="v2-cmdk" role="dialog" aria-label="Buscar">
        <label><Search size={20} /><input autoFocus placeholder="Buscar telas e ações…" value={query} onChange={(e) => { setQuery(e.target.value); setHl(0) }} onKeyDown={onKey} /></label>
        <div className="res">
          {results.length === 0 && <p className="none">Nada encontrado.</p>}
          {results.map((a, i) => { const Icon = a.icon; return (
            <button key={a.label} className={`it ${i === hl ? 'hl' : ''}`} onMouseEnter={() => setHl(i)} onClick={() => run(a)}><Icon size={18} />{a.label}<small>{a.hint}</small></button>
          ) })}
        </div>
      </div>
    </div>
  )
}

const MONTHS = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez']

/** Escolha do mês de referência: ano com setas e grade de 12 meses. */
function MonthGrid({ month, onPick }) {
  const [year, setYear] = useState(Number(month.slice(0, 4)))
  const current = month
  const today = new Date().toISOString().slice(0, 7)
  return (
    <div className="v2-months">
      <div className="v2-months-head">
        <button className="v2-ib" aria-label="Ano anterior" onClick={() => setYear((y) => y - 1)}><ChevronLeft size={18} /></button>
        <strong>{year}</strong>
        <button className="v2-ib" aria-label="Próximo ano" onClick={() => setYear((y) => y + 1)}><ChevronRight size={18} /></button>
      </div>
      <div className="v2-months-grid">
        {MONTHS.map((label, i) => {
          const value = `${year}-${String(i + 1).padStart(2, '0')}`
          return (
            <button key={value} style={{ '--i': i }} className={`${value === current ? 'on' : ''} ${value === today ? 'now' : ''}`} aria-pressed={value === current} onClick={() => onPick(value)}>{label}</button>
          )
        })}
      </div>
      {current !== today && <button className="it" onClick={() => onPick(today)}>Voltar para o mês atual</button>}
    </div>
  )
}

function Popover({ anchor, onClose, children }) {
  const ref = useRef(null)
  const [pos, setPos] = useState(null)
  useLayoutEffect(() => {
    const r = anchor.getBoundingClientRect()
    const w = 280
    setPos({ top: r.bottom + 10, left: Math.max(8, Math.min(r.right - w, window.innerWidth - w - 8)) })
  }, [anchor])
  useEffect(() => {
    const close = (e) => { if (e.type === 'keydown' ? e.key === 'Escape' : !ref.current?.contains(e.target) && !anchor.contains(e.target)) onClose() }
    document.addEventListener('mousedown', close); document.addEventListener('keydown', close); window.addEventListener('resize', onClose)
    return () => { document.removeEventListener('mousedown', close); document.removeEventListener('keydown', close); window.removeEventListener('resize', onClose) }
  }, [anchor, onClose])
  return pos && <div ref={ref} className="v2-pop" style={pos}>{children}</div>
}

const AUTH_PATHS = ['/login', '/register', '/2fa/setup', '/2fa/verify']

/** Telas de entrada: cartão centralizado com a marca, sem topo nem dock. */
function AuthShell({ children }) {
  return (
    <div className="auth-screen">
      <div className="auth-box">
        <div className="auth-brand"><span className="v2-mark"><Compass size={24} /></span><strong>Compasso</strong></div>
        {children}
      </div>
    </div>
  )
}

export default function Layout({ children }) {
  const { pathname } = useLocation()
  if (AUTH_PATHS.includes(pathname) || pathname === '/admin') return <AuthShell>{children}</AuthShell>
  if (pathname.startsWith('/admin/') || ['/termos', '/privacidade', '/conta/pendente'].includes(pathname)) return <div className="admin-screen">{children}</div>
  return <AppShell>{children}</AppShell>
}

function AppShell({ children }) {
  const { month, setMonth } = useMonth()
  const location = useLocation()
  const navigate = useNavigate()
  const { info } = useProfileTools()
  const { prefs, update } = usePrefs()
  const hasTool = useHasTool()
  const isPj = (info?.profile.type ?? localStorage.getItem('compasso_active_profile_type')) === 'pj'
  const items = navigation.filter((item) => (!item.onlyPj || isPj) && hasTool(item.tool))
  const [cmdk, setCmdk] = useState(false)
  const [menu, setMenu] = useState(null)
  const dockRef = useRef(null)
  const [ind, setInd] = useState(null)
  const profileName = info?.profile.name ?? 'Escolher perfil'

  useEffect(() => {
    const onKey = (e) => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); setCmdk((v) => !v) } }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [])

  // Indicador do dock desliza até o item ativo.
  useLayoutEffect(() => {
    const active = dockRef.current?.querySelector('.v2-dk.active')
    setInd(active ? active.offsetLeft : null)
    active?.scrollIntoView?.({ block: 'nearest', inline: 'nearest' })
  }, [location.pathname, items.length])

  async function logout() {
    try { await apiLogout() } catch { /* sessão já expirada */ }
    const wasAdmin = localStorage.getItem('compasso_admin_login') === '1'
    clearSession(); localStorage.removeItem('compasso_admin_login'); navigate(wasAdmin ? '/admin' : '/login')
  }
  const isAdmin = localStorage.getItem('compasso_admin_login') === '1'

  return (
    <div className="v2-app">
      <Intro />
      <div className="v2-wrap">
        <header className="v2-top">
          <NavLink className="v2-brand" to="/" aria-label="Compasso, visão geral"><span className="v2-mark"><Compass size={22} /></span><span className="nm">Compasso</span></NavLink>
          <button className="v2-pill v2-profile" onClick={(e) => setMenu({ kind: 'profile', anchor: e.currentTarget })}>
            <span className="dot">{isPj ? 'PJ' : 'PF'}</span><span className="lbl">{profileName}</span>
          </button>
          <span className="v2-spacer" />
          <button className="v2-pill v2-month" aria-label={`Mês de referência: ${monthLabel(month)}`} aria-haspopup="dialog" onClick={(e) => setMenu({ kind: 'month', anchor: e.currentTarget })}>
            <span className="lbl">Mês</span><span className="chip">{monthLabel(month)}</span>
          </button>
          <div className="v2-icons">
            <button className="v2-ib" aria-label="Buscar (Ctrl+K)" title="Buscar (Ctrl+K)" onClick={() => setCmdk(true)}><Search size={20} /></button>
            <button className="v2-ib" aria-label={prefs.theme === 'dark' ? 'Tema claro' : 'Tema escuro'} onClick={() => update({ theme: prefs.theme === 'dark' ? 'light' : 'dark' }, prefs.theme === 'dark' ? 'Tema claro' : 'Tema escuro')}>{prefs.theme === 'dark' ? <Sun size={20} /> : <Moon size={20} />}</button>
          </div>
          <button className="v2-avatar" aria-label="Sua conta" onClick={(e) => setMenu({ kind: 'me', anchor: e.currentTarget })}><span>{profileName.trim()[0]?.toUpperCase() ?? 'C'}</span></button>
        </header>
        <main className="v2-main" key={location.pathname}>{children}</main>
      </div>

      <nav className="v2-dock" aria-label="Navegação principal">
        <div className="v2-dock-in" ref={dockRef}>
          <span className="v2-dind" style={{ transform: `translateX(${ind ?? 0}px)`, opacity: ind === null ? 0 : 1 }} />
          {items.map(({ to, label, icon: Icon, sep }) => (
            <span key={to} style={{ display: 'contents' }}>
              {sep && <span className="v2-dsep" />}
              <NavLink to={to} end={to === '/'} className={({ isActive }) => `v2-dk ${isActive ? 'active' : ''}`} aria-label={label}>
                <Icon size={20} strokeWidth={1.8} aria-hidden="true" /><span className="dt">{label}</span>
              </NavLink>
            </span>
          ))}
        </div>
      </nav>

      {cmdk && <CommandPalette items={items} onClose={() => setCmdk(false)} />}
      {menu && (
        <Popover anchor={menu.anchor} onClose={() => setMenu(null)}>
          {menu.kind === 'month' ? (
            <MonthGrid month={month} onPick={(value) => { setMonth(value); setMenu(null) }} />
          ) : menu.kind === 'profile' ? (<>
            <h4>Perfil ativo</h4>
            <button className="it on" style={{ '--i': 0 }}>{profileName}<small>{isPj ? 'Empresa' : 'Pessoal'}</small></button>
            <hr />
            <button className="it" style={{ '--i': 1 }} onClick={() => { setMenu(null); navigate('/perfis') }}><Users size={18} />Trocar ou criar perfil</button>
          </>) : (<>
            <h4>Sua conta</h4>
            <button className="it" style={{ '--i': 0 }} onClick={() => { setMenu(null); navigate('/configuracoes') }}><Settings size={18} />Configurações e visual</button>
            <button className="it" style={{ '--i': 1 }} onClick={() => { setMenu(null); navigate('/perfis') }}><Users size={18} />Perfis</button>
            {isAdmin && <button className="it" style={{ '--i': 2 }} onClick={() => { setMenu(null); navigate('/admin/painel') }}><ShieldCheck size={18} />Administração</button>}
            <hr />
            <button className="it danger" style={{ '--i': 2 }} onClick={logout}><LogOut size={18} />Sair</button>
          </>)}
        </Popover>
      )}
    </div>
  )
}
