import { ArrowLeft } from 'lucide-react'
import { PrivacyText, TermsText } from '../legal/content'

function LegalPage({ children }) {
  const back = localStorage.getItem('compasso_token') ? '#/configuracoes' : '#/register'
  return (
    <article className="legal">
      <a className="link-btn" href={back} onClick={(e) => { if (window.history.length > 1) { e.preventDefault(); window.history.back() } }}><ArrowLeft size={14} /> Voltar</a>
      {children}
    </article>
  )
}

export function Terms() { return <LegalPage><TermsText /></LegalPage> }
export function Privacy() { return <LegalPage><PrivacyText /></LegalPage> }
