import { useEffect, useState } from 'react'
import { api } from '../api.js'

// Protection anti-robot du questionnaire : Google reCAPTCHA v3 (invisible).
// Réglages enregistrés à part du contenu du questionnaire (bouton dédié).
// La clé secrète n'est jamais renvoyée par l'API : on sait seulement si elle est renseignée.

let scriptFor = null
function loadRecaptcha(siteKey) {
  if (scriptFor?.key === siteKey) return scriptFor.promise
  const promise = new Promise((resolve, reject) => {
    const s = document.createElement('script')
    s.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(siteKey)
    s.async = true
    s.onload = () => window.grecaptcha.ready(() => resolve(window.grecaptcha))
    s.onerror = () => reject(new Error('Script reCAPTCHA bloqué (bloqueur de publicité ?) ou réseau indisponible.'))
    document.head.appendChild(s)
  })
  scriptFor = { key: siteKey, promise }
  return promise
}

export default function CaptchaCard() {
  const [view, setView] = useState(null)
  const [form, setForm] = useState({ enabled: false, siteKey: '', secret: '', minScore: 0.5 })
  const [msg, setMsg] = useState(null)
  const [busy, setBusy] = useState(false)
  const [test, setTest] = useState(null)

  const apply = (v) => {
    setView(v)
    setForm({ enabled: v.enabled, siteKey: v.siteKey, secret: '', minScore: v.minScore })
  }

  useEffect(() => {
    api('/admin/captcha').then(apply).catch((e) => setMsg({ type: 'error', text: e.message }))
  }, [])

  if (!view) return null
  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }))

  async function save(extra = {}) {
    setBusy(true)
    setMsg(null)
    setTest(null)
    try {
      apply(await api('/admin/captcha', { method: 'PUT', body: { ...form, minScore: Number(form.minScore), ...extra } }))
      setMsg({ type: 'ok', text: 'Protection anti-robot enregistrée.' })
    } catch (e) {
      setMsg({ type: 'error', text: e.message })
    } finally {
      setBusy(false)
    }
  }

  async function runTest() {
    setBusy(true)
    setMsg(null)
    setTest(null)
    try {
      const g = await loadRecaptcha(view.siteKey)
      const token = await g.execute(view.siteKey, { action: view.testAction })
      setTest(await api('/admin/captcha/test', { method: 'POST', body: { token } }))
    } catch (e) {
      setTest({ ok: false, error: e.message })
    } finally {
      setBusy(false)
    }
  }

  const dirty = form.enabled !== view.enabled || form.siteKey !== view.siteKey || form.secret !== '' || Number(form.minScore) !== view.minScore

  return (
    <section className="card">
      <div className="card-head">
        <h2>Protection anti-robot (Google reCAPTCHA v3)</h2>
        <span className={'pill ' + (view.active ? 'success' : 'pending')}>{view.active ? 'Active' : 'Désactivée'}</span>
      </div>
      <p className="muted small">
        Invisible pour le client : aucune case à cocher. Google attribue un score à chaque envoi (0 = robot, 1 = humain) et
        l’API refuse les réponses sous le score minimum. Créez les clés sur{' '}
        <a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noreferrer">la console reCAPTCHA</a>{' '}
        (type « Basé sur les scores (v3) »), en ajoutant le domaine du questionnaire.
      </p>

      {msg && <div className={'alert ' + msg.type} role="status">{msg.text}</div>}

      <div className="filters">
        <label className="field"><span>Clé de site (publique)</span>
          <input id="cap-site" type="text" autoComplete="off" spellCheck={false} value={form.siteKey} onChange={set('siteKey')} />
        </label>
        <label className="field"><span>Clé secrète</span>
          <input id="cap-secret" type="password" autoComplete="new-password" spellCheck={false} value={form.secret} onChange={set('secret')}
            placeholder={view.secretSet ? 'Enregistrée — laisser vide pour la garder' : 'À renseigner'} />
          <small>Chiffrée en base, jamais réaffichée.</small>
        </label>
        <label className="field"><span>Score minimum</span>
          <input id="cap-score" type="number" min="0.1" max="0.9" step="0.1" value={form.minScore} onChange={set('minScore')} />
          <small>0,5 conseillé. Plus haut = plus strict.</small>
        </label>
      </div>
      <label className="check">
        <input type="checkbox" id="cap-enabled" checked={form.enabled} onChange={set('enabled')} />
        Activer la protection sur le questionnaire
      </label>

      <div className="toolbar">
        <button type="button" className="btn" onClick={() => save()} disabled={busy || !dirty}>Enregistrer la protection</button>
        {view.siteKey && view.secretSet && (
          <button type="button" className="btn btn-ghost" onClick={runTest} disabled={busy}>Tester les clés enregistrées</button>
        )}
        {view.secretSet && !view.enabled && (
          <button type="button" className="link-btn" onClick={() => save({ clearSecret: true, enabled: false })} disabled={busy}>Effacer la clé secrète</button>
        )}
      </div>

      {test && (
        <div className={'alert ' + (test.ok ? 'ok' : 'error')} role="status">
          {test.ok ? 'Clés valides : Google a vérifié le jeton.' : 'Échec du test : ' + (test.error || 'inconnu') + '.'}
          {test.score !== null && test.score !== undefined && ` Score obtenu : ${test.score}.`}
          {test.hostname && ` Domaine : ${test.hostname}.`}
          {!test.ok && test.error?.includes('invalid-input-secret') && ' La clé secrète ne correspond pas.'}
          {!test.ok && test.error === 'browser-error' && ' Le domaine du back-office est-il déclaré dans la console reCAPTCHA ?'}
        </div>
      )}
    </section>
  )
}
