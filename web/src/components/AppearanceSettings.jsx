import { RotateCcw } from 'lucide-react'
import { usePrefs } from '../context/PrefsContext'

const ACCENTS = [
  { key: 'compasso', label: 'Verde Compasso', color: '#1f7a62' },
  { key: 'esmeralda', label: 'Esmeralda', color: '#0d8a62' },
  { key: 'cobalto', label: 'Cobalto', color: '#2546d6' },
  { key: 'coral', label: 'Coral', color: '#d9542f' },
  { key: 'violeta', label: 'Violeta', color: '#6d3fd6' },
  { key: 'grafite', label: 'Grafite', color: '#2a2a2e' },
]

export default function AppearanceSettings() {
  const { prefs, update, reset } = usePrefs()
  return (
    <section className="form-panel onboarding-block v2-settings" style={{ '--d': '160ms' }}>
      <div className="panel-heading"><div><h2>Visual</h2><p>Fica salvo neste aparelho.</p></div></div>
      <div className="v2-srow">
        <div><b>Tema</b><small>Claro ou escuro</small></div>
        <div className="v2-seg" role="group" aria-label="Tema">
          {[['light', 'Claro'], ['dark', 'Escuro']].map(([key, label]) => (
            <button key={key} className={prefs.theme === key ? 'on' : ''} aria-pressed={prefs.theme === key} onClick={() => update({ theme: key }, `Tema ${label.toLowerCase()}`)}>{label}</button>
          ))}
        </div>
      </div>
      <div className="v2-srow">
        <div><b>Cor de destaque</b><small>Paletas prontas ou a sua cor</small></div>
        <div className="v2-swatches">
          {ACCENTS.map((a) => (
            <button key={a.key} className={`v2-swatch ${!prefs.customAccent && prefs.accent === a.key ? 'on' : ''}`} style={{ background: a.color }} aria-label={a.label} title={a.label} onClick={() => update({ accent: a.key, customAccent: '' }, `Destaque ${a.label}`)} />
          ))}
          <input className="v2-color" type="color" aria-label="Cor própria" value={prefs.customAccent || '#1f7a62'} onChange={(e) => update({ customAccent: e.target.value })} />
        </div>
      </div>
      <div className="v2-srow">
        <div><b>Cantos</b><small>{prefs.radius}px nos cartões</small></div>
        <input className="v2-range" type="range" min="8" max="36" value={prefs.radius} aria-label="Raio dos cantos" onChange={(e) => update({ radius: Number(e.target.value) })} />
      </div>
      <div className="v2-srow">
        <div><b>Animações</b><small>Entradas, números e transições</small></div>
        <button className={`v2-sw ${prefs.motion === 'on' ? 'on' : ''}`} role="switch" aria-checked={prefs.motion === 'on'} aria-label="Animações" onClick={() => update({ motion: prefs.motion === 'on' ? 'off' : 'on' }, prefs.motion === 'on' ? 'Animações desligadas' : 'Animações ligadas')} />
      </div>
      <div className="v2-srow">
        <div><b>Abertura</b><small>Mostrar a intro de novo</small></div>
        <button className="button secondary compact" onClick={() => { sessionStorage.removeItem('compasso_intro'); window.location.reload() }}>Repetir abertura</button>
      </div>
      <div className="form-actions"><button className="button ghost" onClick={reset}><RotateCcw size={16} />Restaurar padrão</button></div>
    </section>
  )
}
