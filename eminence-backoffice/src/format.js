export const SEGMENTS = {
  detractor: { label: 'Détracteur', range: '0–5' },
  neutral: { label: 'Neutre', range: '6–7' },
  promoter: { label: 'Sponsor', range: '8–10' },
}

export const SYNC = {
  pending: 'En attente',
  success: 'Synchronisée',
  error: 'Erreur',
  disabled: 'HubSpot désactivé',
}

export const TESTIMONIAL = {
  refused: 'Refuse d’être contacté',
  not_refused: 'N’a pas refusé',
  accepted: 'Accepte d’être contacté',
  not_accepted: 'N’a pas accepté',
}

const dtf = new Intl.DateTimeFormat('fr-CH', { dateStyle: 'short', timeStyle: 'short', timeZone: 'Europe/Zurich' })
const df = new Intl.DateTimeFormat('fr-CH', { dateStyle: 'medium', timeZone: 'Europe/Zurich' })

export const fmtDateTime = (iso) => (iso ? dtf.format(new Date(iso)) : '—')
export const fmtDate = (iso) => (iso ? df.format(new Date(iso)) : '—')
export const fmtNum = (n, digits = 0) =>
  n === null || n === undefined ? '—' : Number(n).toLocaleString('fr-CH', { minimumFractionDigits: digits, maximumFractionDigits: digits })
export const fmtSigned = (n) => (n === null || n === undefined ? '—' : (n > 0 ? '+' : '') + fmtNum(n, 1))

export const contactName = (r) =>
  [r.contactFirstname, r.contactLastname].filter(Boolean).join(' ') ||
  [r.declaredFirstname, r.declaredLastname].filter(Boolean).join(' ') ||
  r.contactEmail || r.declaredEmail || 'Contact ' + r.contactId

/** Segments recalculés avec les seuils courants pour les libellés de plage. */
export function segmentRanges(th) {
  if (!th) return SEGMENTS
  return {
    detractor: { label: 'Détracteur', range: `0–${th.detractor_max}` },
    neutral: { label: 'Neutre', range: `${th.detractor_max + 1}–${th.neutral_max}` },
    promoter: { label: 'Sponsor', range: `${th.neutral_max + 1}–10` },
  }
}
