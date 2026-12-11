import { useState } from 'react'
import { api } from '../api.js'
import { useAuth } from '../auth.jsx'

export default function Account() {
  const { session } = useAuth()
  const [form, setForm] = useState({ currentPassword: '', newPassword: '', confirm: '' })
  const [msg, setMsg] = useState(null)
  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }))

  async function save(e) {
    e.preventDefault()
    if (form.newPassword !== form.confirm) {
      setMsg({ type: 'error', text: 'Les deux nouveaux mots de passe ne sont pas identiques.' })
      return
    }
    try {
      await api('/admin/password', { method: 'POST', body: { currentPassword: form.currentPassword, newPassword: form.newPassword } })
      setForm({ currentPassword: '', newPassword: '', confirm: '' })
      setMsg({ type: 'ok', text: 'Mot de passe modifié.' })
    } catch (err) {
      setMsg({ type: 'error', text: err.message })
    }
  }

  return (
    <>
      <div className="page-head">
        <div>
          <h1>Mon compte</h1>
          <p>Connecté en tant que {session.user.username} ({session.user.role === 'admin' ? 'administrateur' : 'lecture et export'}).</p>
        </div>
      </div>
      <form className="card" onSubmit={save} style={{ maxWidth: 520 }}>
        <h2>Changer de mot de passe</h2>
        {msg && <div className={'alert ' + msg.type}>{msg.text}</div>}
        <label className="field"><span>Mot de passe actuel</span><input id="a-current" type="password" autoComplete="current-password" value={form.currentPassword} onChange={set('currentPassword')} required /></label>
        <label className="field"><span>Nouveau mot de passe</span><input id="a-new" type="password" autoComplete="new-password" minLength={12} value={form.newPassword} onChange={set('newPassword')} required /><small>12 caractères minimum.</small></label>
        <label className="field"><span>Confirmer</span><input id="a-confirm" type="password" autoComplete="new-password" value={form.confirm} onChange={set('confirm')} required /></label>
        <div className="toolbar"><button type="submit" className="btn">Enregistrer</button></div>
      </form>
    </>
  )
}
