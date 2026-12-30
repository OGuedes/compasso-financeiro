const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })

/** A API trabalha em centavos (inteiro). money() recebe centavos e mostra em reais. */
export function money(cents) {
  return brl.format((Number(cents) || 0) / 100)
}

/** Centavos → valor para um <input type=number> em reais ("1600.50"). */
export function centsToInput(cents) {
  return cents === null || cents === undefined || cents === '' ? '' : (Number(cents) / 100).toFixed(2).replace('.', ',')
}

export function monthLabel(month) {
  const [year, monthNumber] = month.split('-').map(Number)
  return new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric' }).format(new Date(year, monthNumber - 1, 1))
}

export function dateLabel(date) {
  return new Intl.DateTimeFormat('pt-BR').format(new Date(`${date}T12:00:00`))
}

/** Centavos (inteiro) → "R$ 1.234,56". */
export function moneyFromCents(cents) {
  return money(cents)
}

/** "50.000,00", "50000" ou "1234.5" → centavos inteiros, sem passar por float acumulado. */
export function parseCents(text) {
  const clean = String(text ?? '').trim().replace(/[^\d,.-]/g, '')
  if (!clean) return null
  const normalized = clean.includes(',') ? clean.replace(/\./g, '').replace(',', '.') : clean
  const [whole, fraction = ''] = normalized.split('.')
  if (!/^-?\d+$/.test(whole) || !/^\d*$/.test(fraction)) return null
  const sign = whole.startsWith('-') ? -1 : 1
  return sign * (Math.abs(parseInt(whole, 10)) * 100 + parseInt((fraction + '00').slice(0, 2), 10))
}

/** Mostra CPF (11) ou CNPJ (14) com máscara. */
export function formatDocument(digits) {
  const d = String(digits ?? '')
  if (d.length === 11) return d.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4')
  if (d.length === 14) return d.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5')
  return d
}

/** User-Agent → "Chrome no Windows", "Safari no iPhone" (nome legível do aparelho). */
export function deviceLabel(ua = navigator.userAgent) {
  if (!ua || !ua.startsWith('Mozilla')) return ua || 'Aparelho sem nome'
  const os = /iPhone/.test(ua) ? 'iPhone' : /iPad/.test(ua) ? 'iPad' : /Android/.test(ua) ? 'Android'
    : /Windows/.test(ua) ? 'Windows' : /Mac OS X/.test(ua) ? 'Mac' : /Linux/.test(ua) ? 'Linux' : 'outro sistema'
  const browser = /Edg\//.test(ua) ? 'Edge' : /OPR\//.test(ua) ? 'Opera' : /Firefox\//.test(ua) ? 'Firefox'
    : /Chrome\//.test(ua) ? 'Chrome' : /Safari\//.test(ua) ? 'Safari' : 'Navegador'
  return `${browser} no ${os}`
}
