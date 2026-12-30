export default function PageHeader({ title, description, action }) {
  return (
    <header className="page-header">
      <div>
        <h1 aria-label={title}>{title.split(' ').map((word, i) => <span key={i} aria-hidden="true">{i > 0 && ' '}<span className="w" style={{ '--i': i }}>{word}</span></span>)}</h1>
        {description && <p>{description}</p>}
      </div>
      {action}
    </header>
  )
}
