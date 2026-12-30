import { useRef, useState } from 'react'
import { Download, Paperclip, X } from 'lucide-react'
import { attachmentLink, uploadAttachment } from '../services/api'

const ACCEPT = 'application/pdf,image/png,image/jpeg'
const MAX_BYTES = 10 * 1024 * 1024

function formatSize(bytes) {
  return bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`
}

/**
 * Anexa um comprovante (PDF, PNG ou JPG, até 10 MB).
 * Sem attachableId, o arquivo sobe antes e o formulário vincula o id ao salvar o item.
 */
export default function AttachmentUploader({ value, onChange, attachableType, attachableId, label = 'Comprovante', readOnly = false }) {
  const input = useRef(null)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  async function handleFile(event) {
    const file = event.target.files?.[0]
    event.target.value = ''
    if (!file) return
    setError('')
    if (file.size > MAX_BYTES) return setError('O comprovante deve ter no máximo 10 MB.')
    if (!ACCEPT.split(',').includes(file.type)) return setError('Envie um PDF, PNG ou JPG.')
    setBusy(true)
    try {
      const { data } = await uploadAttachment(file, { attachableType, attachableId })
      onChange?.(data.attachment)
    } catch (err) {
      setError(err.userMessage)
    } finally {
      setBusy(false)
    }
  }

  async function handleDownload() {
    setError('')
    try {
      const { data } = await attachmentLink(value.id)
      window.location.assign(data.url)
    } catch (err) {
      setError(err.userMessage)
    }
  }

  return (
    <div className="attachment-field">
      {label && <span className="attachment-label">{label}</span>}
      {value ? (
        <div className="attachment-chip">
          <Paperclip size={15} />
          <span className="attachment-name" title={value.file_name}>{value.file_name}</span>
          <span className="attachment-size">{formatSize(value.file_size)}</span>
          <button type="button" className="button ghost compact" onClick={handleDownload} aria-label="Baixar comprovante"><Download size={15} /></button>
          {!readOnly && <button type="button" className="button ghost compact" onClick={() => onChange?.(null)} aria-label="Remover comprovante"><X size={15} /></button>}
        </div>
      ) : (
        <button type="button" className="button secondary compact" disabled={busy} onClick={() => input.current?.click()}>
          <Paperclip size={15} /> {busy ? 'Enviando…' : 'Anexar PDF ou foto'}
        </button>
      )}
      <input ref={input} type="file" accept={ACCEPT} hidden onChange={handleFile} />
      {error && <span className="field-error" role="alert">{error}</span>}
    </div>
  )
}
