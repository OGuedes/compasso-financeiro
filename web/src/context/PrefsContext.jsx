import { createContext, useCallback, useContext, useLayoutEffect, useRef, useState } from 'react'

/** Preferências visuais (tema, destaque, animações, cor própria, cantos) + toasts com Desfazer. */
const DEFAULTS = { theme: 'light', accent: 'compasso', motion: 'on', customAccent: '', radius: 28 }
const KEY = 'compasso_prefs'
const PrefsContext = createContext(null)

function load() {
  try { return { ...DEFAULTS, ...JSON.parse(localStorage.getItem(KEY) || '{}') } } catch { return DEFAULTS }
}

export function PrefsProvider({ children }) {
  const [prefs, setPrefs] = useState(load)
  const [toasts, setToasts] = useState([])
  const seq = useRef(0)

  useLayoutEffect(() => {
    const root = document.documentElement
    root.dataset.theme = prefs.theme
    root.dataset.accent = prefs.accent
    root.dataset.motion = prefs.motion
    root.style.setProperty('--r', `${prefs.radius}px`)
    if (prefs.customAccent) {
      root.style.setProperty('--accent', prefs.customAccent)
      root.style.setProperty('--accent-2', `color-mix(in srgb, ${prefs.customAccent} 55%, #fff)`)
      root.style.setProperty('--accent-soft', `color-mix(in srgb, ${prefs.customAccent} 16%, var(--card))`)
    } else {
      ['--accent', '--accent-2', '--accent-soft'].forEach((p) => root.style.removeProperty(p))
    }
    localStorage.setItem(KEY, JSON.stringify(prefs))
  }, [prefs])

  const toast = useCallback((message, undo) => {
    const id = ++seq.current
    setToasts((list) => [...list.slice(-2), { id, message, undo }])
    setTimeout(() => setToasts((list) => list.filter((t) => t.id !== id)), 4000)
  }, [])

  /** Muda preferências com toast e Desfazer. */
  const update = useCallback((patch, message) => {
    setPrefs((current) => {
      const before = current
      if (message) setTimeout(() => toast(message, () => setPrefs(before)), 0)
      return { ...current, ...patch }
    })
  }, [toast])

  const reset = useCallback(() => update(DEFAULTS, 'Visual restaurado'), [update])

  return (
    <PrefsContext.Provider value={{ prefs, update, reset, toast }}>
      {children}
      <div className="v2-toasts" aria-live="polite">
        {toasts.map((t) => (
          <div key={t.id} className="v2-toast">{t.message}{t.undo && <button onClick={() => { t.undo(); setToasts((l) => l.filter((x) => x.id !== t.id)) }}>Desfazer</button>}</div>
        ))}
      </div>
    </PrefsContext.Provider>
  )
}

// eslint-disable-next-line react-refresh/only-export-components -- hook do próprio contexto
export function usePrefs() {
  return useContext(PrefsContext)
}
