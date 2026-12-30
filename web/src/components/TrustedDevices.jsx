import { useEffect, useState } from 'react'
import { MonitorSmartphone, ShieldOff } from 'lucide-react'
import { usePrefs } from '../context/PrefsContext'
import api, { DEVICE_TOKEN } from '../services/api'
import { dateLabel, deviceLabel } from '../utils/format'

/** Aparelhos confiáveis (30 dias sem pedir o código 2FA) e o botão para desconfiar de todos. */
export default function TrustedDevices() {
  const { toast } = usePrefs()
  const [devices, setDevices] = useState(null)
  const [confirming, setConfirming] = useState(false)
  const [busy, setBusy] = useState(false)

  useEffect(() => { api.get('/devices').then(({ data }) => setDevices(data)).catch(() => setDevices([])) }, [])

  async function revokeAll() {
    setBusy(true)
    try {
      const { data } = await api.delete('/devices')
      localStorage.removeItem(DEVICE_TOKEN)
      setDevices([]); setConfirming(false)
      toast(data.message)
    } catch (e) { toast(e.userMessage) }
    finally { setBusy(false) }
  }

  return (
    <section className="form-panel onboarding-block v2-settings" style={{ '--d': '220ms' }}>
      <div className="panel-heading"><div><h2>Aparelhos confiáveis</h2><p>Nestes aparelhos o login não pede o código do autenticador por 30 dias.</p></div></div>
      {devices === null && <p className="muted">Carregando…</p>}
      {devices?.length === 0 && <p className="muted">Nenhum aparelho confiável agora. Todo login vai pedir o código.</p>}
      {devices?.map((d) => (
        <div className="v2-srow" key={d.id}>
          <div style={{ display: 'flex', gap: 12, alignItems: 'center', minWidth: 0 }}>
            <MonitorSmartphone size={20} />
            <div style={{ minWidth: 0 }}><b style={{ overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{deviceLabel(d.name ?? '')}</b><small>{d.last_used_at && `Usado em ${dateLabel(d.last_used_at.slice(0, 10))} · `}confiável até {dateLabel(d.expires_at.slice(0, 10))}</small></div>
          </div>
        </div>
      ))}
      {devices?.length > 0 && (
        <div className="form-actions">
          {confirming ? (<>
            <span className="muted">Todos vão pedir o código no próximo login, inclusive este.</span>
            <button className="button secondary" onClick={() => setConfirming(false)}>Cancelar</button>
            <button className="button primary" disabled={busy} onClick={revokeAll}>{busy ? 'Removendo…' : 'Confirmar'}</button>
          </>) : (
            <button className="button secondary" onClick={() => setConfirming(true)}><ShieldOff size={16} />Desconfiar de todos</button>
          )}
        </div>
      )}
    </section>
  )
}
