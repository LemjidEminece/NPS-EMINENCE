const API = (import.meta.env.VITE_API_URL || 'api').replace(/\/$/, '')

// Délai maximal d'une requête : au-delà, l'envoi est considéré en échec (message + réponses conservées).
const TIMEOUT_MS = 20000

async function call(path, options = {}) {
  const res = await fetch(API + path, {
    headers: { Accept: 'application/json', ...(options.body ? { 'Content-Type': 'application/json' } : {}) },
    credentials: 'omit',
    referrerPolicy: 'no-referrer',
    signal: AbortSignal.timeout(TIMEOUT_MS),
    ...options,
  })
  const data = await res.json().catch(() => null)
  return { ok: res.ok, status: res.status, data }
}

export const getConfig = () => call('/survey/config')

export const getStatus = ({ id, sig, campaign }) => {
  const q = new URLSearchParams({ id })
  if (sig) q.set('sig', sig)
  if (campaign) q.set('c', campaign)
  return call('/survey/status?' + q.toString())
}

export const submitResponse = (payload) =>
  call('/survey/responses', { method: 'POST', body: JSON.stringify(payload) })
