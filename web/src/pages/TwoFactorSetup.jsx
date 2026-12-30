import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Phone, Download, AlertCircle, Check, ArrowLeft, RotateCw } from 'lucide-react'
import QRCode from 'qrcode'
import { finishTwoFactor, twoFactorSetup, twoFactorVerify } from '../services/api'
import PageHeader from '../components/PageHeader'
import { ErrorState, LoadingState } from '../components/Feedback'

export default function TwoFactorSetup() {
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [data, setData] = useState(null)
  const [error, setError] = useState('')
  const [code, setCode] = useState('')
  const [qrImage, setQrImage] = useState('')
  const navigate = useNavigate()

  useEffect(() => {
    twoFactorSetup()
      .then(async (response) => {
        setData(response.data)
        // QR gerado no próprio navegador: o segredo do 2FA nunca sai para outro site.
        setQrImage(await QRCode.toDataURL(response.data.qr_code_uri, { width: 260, margin: 2 }))
      })
      .catch((err) => setError(err.userMessage || 'Não foi possível iniciar o 2FA.'))
      .finally(() => setLoading(false))
  }, [])

  if (loading) return <LoadingState label="Preparando o 2FA…" />
  if (error) return <ErrorState message={error} onRetry={() => window.location.reload()} />

  const { secret_key, recovery_codes } = data

  async function confirm(event) {
    event.preventDefault()
    setSaving(true)
    setError('')
    try {
      const response = await twoFactorVerify(code.trim())
      finishTwoFactor(response.data.token, response.data.device_token)
      localStorage.removeItem('compasso_2fa_email')
      navigate(response.data.is_admin ? '/admin/painel' : localStorage.getItem('compasso_active_profile') ? '/' : '/perfis')
    } catch (err) {
      setError(err.userMessage || 'Código de 6 dígitos inválido.')
    } finally {
      setSaving(false)
    }
  }

  return (
    <>
      <PageHeader
        title="Configurar o app autenticador"
        description="O 2FA é obrigatório no Compasso. Escaneie o QR code ou insira a chave no seu aplicativo (Google Authenticator, Authy, etc.)."
        action={<a className="button ghost" href="#/login"><ArrowLeft size={16} /> Voltar ao login</a>}
      />
      {error && <ErrorState message={error} />}
      <div style={{ maxWidth: 560, margin: '0 auto' }}>
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 22, alignItems: 'start', marginBottom: 22 }}>
          <div style={{ border: '1px solid #d8d9cf', borderRadius: 15, padding: 14, background: '#fffdf8' }}>
            <p style={{ margin: 0, fontSize: '0.68rem', color: '#66766f', fontWeight: 750 }}>Digitalize o QR code</p>
            {qrImage && <img src={qrImage} alt="QR code do 2FA" style={{ width: '100%', height: 'auto', borderRadius: 10, display: 'block', margin: '8px 0' }} />}
            <button className="button ghost compact" style={{ marginTop: 8, width: '100%' }} onClick={() => window.location.reload()}>
              <RotateCw size={14} /> Gerar outro
            </button>
          </div>
          <div style={{ border: '1px solid #d8d9cf', borderRadius: 15, padding: 14, background: '#fffdf8' }}>
            <p style={{ margin: '0 0 10px', fontSize: '0.68rem', color: '#66766f', fontWeight: 750 }}>Chave (insira manualmente)</p>
            <div style={{ fontFamily: 'ui-monospace, SFMono-Regular, monospace', fontSize: '0.8rem', letterSpacing: '.06em', background: '#f1f3ed', borderRadius: 10, padding: 12, wordBreak: 'break-all', color: '#18312b' }}>{secret_key}</div>
            <p style={{ margin: '10px 0 0', fontSize: '0.68rem', color: '#66766f' }}>Guarde esta chave em um lugar seguro.</p>
          </div>
        </div>

        <div style={{ border: '1px solid #d8d9cf', borderRadius: 15, padding: 14, background: '#fffdf8', marginBottom: 18 }}>
          <p style={{ margin: '0 0 8px', fontSize: '0.68rem', color: '#66766f', fontWeight: 750 }}>Códigos de recuperação</p>
          <p style={{ margin: '0 0 10px', fontSize: '0.7rem', color: '#66766f' }}>Guarde estes códigos. Cada um serve uma única vez, se perder o acesso ao app autenticador.</p>
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8 }}>
            {recovery_codes.map((recoveryCode, index) => (
              <span key={index} style={{ display: 'inline-block', fontFamily: 'ui-monospace, monospace', fontSize: '0.72rem', fontWeight: 750, padding: '4px 8px', borderRadius: 8, background: '#e8e7df', color: '#18312b' }}>{recoveryCode}</span>
            ))}
          </div>
          <p style={{ marginTop: 10, fontSize: '0.68rem', color: '#d96542' }}>
            <Check size={12} style={{ verticalAlign: 'middle', marginRight: 4 }} /> Depois de salvar os códigos, confirme com o código de 6 dígitos do app.
          </p>
        </div>

        <form onSubmit={confirm} style={{ maxWidth: 320 }}>
          <label><span>Código de 6 dígitos do app</span></label>
          <input
            required
            maxLength={6}
            autoComplete="off"
            inputMode="numeric"
            type="text"
            value={code}
            onChange={(event) => setCode(event.target.value.replace(/\D/g, '').slice(0, 6))}
            placeholder="123456"
            style={{ width: '150px' }}
          />
          <button className="button primary" type="submit" disabled={saving || code.length !== 6} style={{ marginTop: 10 }}>
            <Check size={16} /> {saving ? 'Confirmando…' : 'Ativar 2FA'}
          </button>
        </form>
      </div>
    </>
  )
}
