import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { User, Mail, ArrowLeft } from 'lucide-react'
import api from '../services/api'
import PageHeader from '../components/PageHeader'
import { ErrorState } from '../components/Feedback'

export default function CreateProfile() {
  const [name, setName] = useState('')
  const [type, setType] = useState('pf')
  const [document, setDocument] = useState('')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const navigate = useNavigate()

  async function submit(event) {
    event.preventDefault()
    setLoading(true)
    setError('')
    try {
      const payload = { name, type }
      if (type === 'pf') payload.cpf = document
      else payload.cnpj = document

      const response = await api.post('/profiles', payload)
      localStorage.setItem('compasso_active_profile', response.data.profile.id)
      localStorage.setItem('compasso_active_profile_type', response.data.profile.type)
      navigate('/')
    } catch (err) {
      setError(err.userMessage || 'Não foi possível criar o perfil.')
    } finally {
      setLoading(false)
    }
  }

  return (
    <>
      <PageHeader
        title="Novo perfil"
        description="Escolha se este perfil é pessoa física (CPF) ou pessoa jurídica (CNPJ). Cada perfil mantém seus próprios dados."
        action={<a className="button ghost" href="/profiles"><ArrowLeft size={16} /> Voltar aos perfis</a>}
      />
      {error && <div className="feedback error" role="alert"><User size={20} /><div><strong>Erro</strong><p>{error}</p></div></div>}
      <form className="form-panel" onSubmit={submit} style={{ maxWidth: 460 }}>
        <div>
          <label><span>Nome do perfil</span></label>
          <input
            required
            type="text"
            value={name}
            onChange={(event) => setName(event.target.value)}
            placeholder="Pessoal / Minha empresa"
          />
        </div>
        <div>
          <label><span>Tipo</span></label>
          <div style={{ display: 'flex', gap: 14, marginBottom: 10 }}>
            <label style={{ display: 'flex', alignItems: 'center', gap: 6, cursor: 'pointer' }}>
              <input type="radio" name="type" value="pf" checked={type === 'pf'} onChange={() => setType('pf')} />
              PF — Pessoa física
            </label>
            <label style={{ display: 'flex', alignItems: 'center', gap: 6, cursor: 'pointer' }}>
              <input type="radio" name="type" value="pj" checked={type === 'pj'} onChange={() => setType('pj')} />
              PJ — Pessoa jurídica
            </label>
          </div>
        </div>
        <div>
          <label><span>{type === 'pf' ? 'CPF' : 'CNPJ'}</span></label>
          <input
            required
            type="text"
            value={document}
            onChange={(event) => setDocument(event.target.value)}
            placeholder={type === 'pf' ? '000.000.000-00' : '00.000.000/0000-00'}
          />
          <p style={{ marginTop: 4, fontSize: '0.68rem', color: '#66766f' }}>
            O documento é criptografado e serve para isolar os dados deste perfil.
          </p>
        </div>
        <div className="form-actions">
          <button className="button primary" type="submit" disabled={loading}>
            <User size={16} /> {loading ? 'Criando…' : 'Criar perfil'}
          </button>
        </div>
      </form>
      <p style={{ marginTop: 22, fontSize: '0.72rem', color: '#66766f', textAlign: 'center' }}>
        Já tem um perfil?{' '}
        <a className="text-link" href="/profiles">Selecionar perfil existente <ArrowLeft size={16} /></a>
      </p>
    </>
  )
}
