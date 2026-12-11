import { useCallback, useEffect, useState } from 'react'
import { Navigate } from 'react-router-dom'
import { api } from '../api.js'
import { useAuth } from '../auth.jsx'
import { fmtDateTime } from '../format.js'

const EMPTY = { username: '', displayName: '', email: '', role: 'viewer', password: '', isActive: true }
const ACTIONS = {
  login: 'Connexion',
  export_csv: 'Export CSV',
  delete_response: 'Suppression de réponse',
  update_settings: 'Modification du questionnaire',
  create_campaign: 'Création de campagne',
  update_campaign: 'Modification de campagne',
  create_user: 'Création de compte',
  update_user: 'Modification de compte',
}

export default function Users() {
  const { isAdmin, session } = useAuth()
  const [users, setUsers] = useState([])
  const [audit, setAudit] = useState([])
  const [form, setForm] = useState(null)
  const [editId, setEditId] = useState(null)
  const [msg, setMsg] = useState(null)

  const load = useCallback(async () => {
    try {
      const [u, a] = await Promise.all([api('/admin/users'), api('/admin/audit')])
      setUsers(u)
      setAudit(a)
    } catch (e) {
      setMsg({ type: 'error', text: e.message })
    }
  }, [])

  useEffect(() => {
    if (isAdmin) load()
  }, [isAdmin, load])

  if (!isAdmin) return <Navigate to="/" replace />

  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }))

  async function save(e) {
    e.preventDefault()
    try {
      const body = { ...form }
      if (editId && !body.password) delete body.password
      await api('/admin/users' + (editId ? '/' + editId : ''), { method: editId ? 'PUT' : 'POST', body })
      setForm(null)
      setMsg({ type: 'ok', text: 'Compte enregistré.' })
      load()
    } catch (err) {
      setMsg({ type: 'error', text: err.message })
    }
  }

  return (
    <>
      <div className="page-head">
        <div>
          <h1>Utilisateurs</h1>
          <p>« Lecture et export » : consultation du tableau de bord, des réponses et export CSV. « Administrateur » : en plus, paramètres, campagnes, comptes et suppression.</p>
        </div>
        {!form && <button type="button" className="btn" onClick={() => { setEditId(null); setForm(EMPTY); setMsg(null) }}>Nouveau compte</button>}
      </div>

      {msg && <div className={'alert ' + msg.type}>{msg.text}</div>}

      {form && (
        <form className="card" onSubmit={save}>
          <h2>{editId ? 'Modifier le compte' : 'Nouveau compte'}</h2>
          <div className="filters">
            <label className="field"><span>Identifiant</span>
              <input id="u-username" type="text" value={form.username} onChange={set('username')} disabled={!!editId} required autoComplete="off" />
            </label>
            <label className="field"><span>Nom affiché</span><input id="u-name" type="text" value={form.displayName || ''} onChange={set('displayName')} /></label>
            <label className="field"><span>Email</span><input id="u-email" type="email" value={form.email || ''} onChange={set('email')} /></label>
            <label className="field"><span>Rôle</span>
              <select id="u-role" value={form.role} onChange={set('role')}>
                <option value="viewer">Lecture et export</option>
                <option value="admin">Administrateur</option>
              </select>
            </label>
            <label className="field"><span>{editId ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe'}</span>
              <input id="u-password" type="password" value={form.password} onChange={set('password')} minLength={12} required={!editId} autoComplete="new-password" />
              <small>12 caractères minimum.</small>
            </label>
          </div>
          {editId && <label className="check"><input id="u-active" type="checkbox" checked={form.isActive} onChange={set('isActive')} /> Compte actif</label>}
          <div className="toolbar">
            <button type="submit" className="btn">Enregistrer</button>
            <button type="button" className="link-btn" onClick={() => setForm(null)}>Annuler</button>
          </div>
        </form>
      )}

      <div className="table-wrap">
        <table>
          <thead><tr><th>Identifiant</th><th>Nom</th><th>Rôle</th><th>Statut</th><th>Dernière connexion</th><th></th></tr></thead>
          <tbody>
            {users.map((u) => (
              <tr key={u.id}>
                <td>{u.username}{u.id === session.user.id && <span className="muted small"> (vous)</span>}</td>
                <td>{u.displayName || '—'}<div className="muted small">{u.email}</div></td>
                <td>{u.role === 'admin' ? 'Administrateur' : 'Lecture et export'}</td>
                <td>{u.isActive ? <span className="pill success">Actif</span> : <span className="pill pending">Désactivé</span>}</td>
                <td className="small">{u.lastLoginAt ? fmtDateTime(u.lastLoginAt.replace(' ', 'T') + 'Z') : 'Jamais'}</td>
                <td><button type="button" className="link-btn" onClick={() => { setEditId(u.id); setForm({ ...u, password: '' }); setMsg(null) }}>Modifier</button></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <section className="card">
        <div className="card-head"><h2>Journal d’activité</h2><span>200 dernières actions</span></div>
        <div className="table-wrap">
          <table>
            <thead><tr><th>Date</th><th>Compte</th><th>Action</th><th>Détail</th></tr></thead>
            <tbody>
              {audit.map((a) => (
                <tr key={a.id}>
                  <td className="small num">{fmtDateTime(a.createdAt.replace(' ', 'T') + 'Z')}</td>
                  <td>{a.username || '—'}</td>
                  <td>{ACTIONS[a.action] || a.action}</td>
                  <td className="small muted"><div className="truncate">{a.target}</div></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>
    </>
  )
}
