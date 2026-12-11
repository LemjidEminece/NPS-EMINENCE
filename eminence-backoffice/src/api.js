const API = (import.meta.env.VITE_API_URL || '../api').replace(/\/$/, '')
const KEY = 'nps_admin_token'

export const tokenStore = {
  get: () => {
    try {
      return sessionStorage.getItem(KEY)
    } catch {
      return null
    }
  },
  set: (t) => {
    try {
      sessionStorage.setItem(KEY, t)
    } catch {
      /* stockage indisponible : la session dure jusqu'au rechargement */
    }
  },
  clear: () => {
    try {
      sessionStorage.removeItem(KEY)
    } catch {
      /* rien */
    }
  },
}

let onUnauthorized = () => {}
export const setUnauthorizedHandler = (fn) => {
  onUnauthorized = fn
}

export class ApiError extends Error {
  constructor(status, code, message) {
    super(message || code)
    this.status = status
    this.code = code
  }
}

const MESSAGES = {
  invalid_credentials: 'Identifiant ou mot de passe incorrect.',
  too_many_requests: 'Trop de tentatives. Réessayez dans quelques minutes.',
  forbidden: 'Votre compte n’a pas les droits pour cette action.',
  server_error: 'Erreur du serveur. Réessayez ou contactez le support.',
  not_found: 'Élément introuvable.',
}

export async function api(path, { method = 'GET', body, raw = false } = {}) {
  const token = tokenStore.get()
  let res
  try {
    res = await fetch(API + path, {
      method,
      headers: {
        Accept: 'application/json',
        ...(body ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: 'Bearer ' + token } : {}),
      },
      body: body ? JSON.stringify(body) : undefined,
    })
  } catch {
    throw new ApiError(0, 'network', 'Serveur injoignable. Vérifiez votre connexion.')
  }
  if (res.status === 401 && path !== '/admin/login') {
    tokenStore.clear()
    onUnauthorized()
  }
  if (raw && res.ok) return res
  const data = await res.json().catch(() => null)
  if (!res.ok) {
    const code = data?.error || 'server_error'
    throw new ApiError(res.status, code, data?.message || MESSAGES[code] || 'Une erreur est survenue (' + code + ').')
  }
  if (data === null) {
    // Réponse non JSON (ex. avertissement PHP affiché par le serveur) : message clair plutôt qu'une erreur JavaScript.
    throw new ApiError(res.status, 'bad_response', 'Réponse inattendue du serveur. Vérifiez la configuration PHP (display_errors) ou contactez le support.')
  }
  return data
}

export const qs = (obj) => {
  const p = new URLSearchParams()
  Object.entries(obj).forEach(([k, v]) => {
    if (v !== '' && v !== null && v !== undefined) p.set(k, v)
  })
  const s = p.toString()
  return s ? '?' + s : ''
}

/** Télécharge l'export CSV avec le jeton d'accès. */
export async function downloadCsv(filters) {
  const res = await api('/admin/export' + qs(filters), { raw: true })
  const blob = await res.blob()
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = 'nps-eminence-' + new Date().toISOString().slice(0, 10) + '.csv'
  document.body.appendChild(a)
  a.click()
  a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}
