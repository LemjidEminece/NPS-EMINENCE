import { useState } from 'react'
import { api } from '../api.js'
import { useAuth } from '../auth.jsx'
import { useCampaigns } from '../useCampaigns.js'
import { fmtDateTime, fmtNum } from '../format.js'

const EMPTY = { code: '', name: '', isActive: true, invitedCount: '', startsAt: '', endsAt: '' }

// Convertit une date ISO UTC en valeur de champ datetime-local (heure locale du navigateur).
const toLocalInput = (iso) => {
  if (!iso) return ''
  const d = new Date(iso)
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
}

export default function Campaigns() {
  const { isAdmin } = useAuth()
  const { campaigns, reload, error: loadError } = useCampaigns()
  const [form, setForm] = useState(null)
  const [editId, setEditId] = useState(null)
  const [msg, setMsg] = useState(null)
  const [busy, setBusy] = useState(false)

  const edit = (c) => {
    setEditId(c ? c.id : null)
    setForm(c ? { ...c, invitedCount: c.invitedCount ?? '', startsAt: toLocalInput(c.startsAt), endsAt: toLocalInput(c.endsAt) } : EMPTY)
    setMsg(null)
  }
  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }))

  async function save(e) {
    e.preventDefault()
    setBusy(true)
    try {
      const body = {
        ...form,
        startsAt: form.startsAt ? new Date(form.startsAt).toISOString() : null,
        endsAt: form.endsAt ? new Date(form.endsAt).toISOString() : null,
      }
      await api('/admin/campaigns' + (editId ? '/' + editId : ''), { method: editId ? 'PUT' : 'POST', body })
      await reload()
      setForm(null)
      setMsg({ type: 'ok', text: 'Campagne enregistrée.' })
    } catch (err) {
      setMsg({ type: 'error', text: err.message })
    } finally {
      setBusy(false)
    }
  }

  return (
    <>
      <div className="page-head">
        <div>
          <h1>Campagnes</h1>
          <p>Une seule campagne est active : c’est elle qui reçoit les réponses. Un contact ne peut répondre qu’une fois par campagne.</p>
        </div>
        {isAdmin && !form && <button type="button" className="btn" onClick={() => edit(null)}>Nouvelle campagne</button>}
      </div>

      {(msg || loadError) && <div className={'alert ' + (msg?.type || 'error')}>{msg?.text || loadError}</div>}

      {form && (
        <form className="card" onSubmit={save}>
          <h2>{editId ? 'Modifier la campagne' : 'Nouvelle campagne'}</h2>
          <div className="filters">
            <label className="field"><span>Code</span>
              <input id="c-code" type="text" value={form.code} onChange={set('code')} placeholder="NPS-2026" required />
              <small>Écrit dans HubSpot (propriété nps_campaign).</small>
            </label>
            <label className="field"><span>Nom</span><input id="c-name" type="text" value={form.name} onChange={set('name')} required /></label>
            <label className="field"><span>Nombre de clients invités</span>
              <input id="c-invited" type="number" min="0" value={form.invitedCount} onChange={set('invitedCount')} />
              <small>Sert au calcul du taux de réponse.</small>
            </label>
            <label className="field"><span>Ouverture (facultatif)</span><input id="c-start" type="datetime-local" value={form.startsAt} onChange={set('startsAt')} /></label>
            <label className="field"><span>Clôture (facultatif)</span><input id="c-end" type="datetime-local" value={form.endsAt} onChange={set('endsAt')} /></label>
          </div>
          <label className="check"><input id="c-active" type="checkbox" checked={form.isActive} onChange={set('isActive')} /> Campagne active (désactive les autres)</label>
          <div className="toolbar">
            <button type="submit" className="btn" disabled={busy}>Enregistrer</button>
            <button type="button" className="link-btn" onClick={() => setForm(null)}>Annuler</button>
          </div>
        </form>
      )}

      <div className="table-wrap">
        <table>
          <thead>
            <tr><th>Campagne</th><th>Statut</th><th>Réponses</th><th>Invités</th><th>Ouverture</th><th>Clôture</th>{isAdmin && <th></th>}</tr>
          </thead>
          <tbody>
            {campaigns.length === 0 && <tr><td colSpan="7" className="empty">Aucune campagne.</td></tr>}
            {campaigns.map((c) => (
              <tr key={c.id}>
                <td><div>{c.name}</div><div className="muted small">{c.code}</div></td>
                <td>{c.isActive ? <span className="pill success">Active</span> : <span className="pill pending">Inactive</span>}</td>
                <td className="num">{fmtNum(c.responses)}</td>
                <td className="num">{c.invitedCount === null ? '—' : fmtNum(c.invitedCount)}</td>
                <td className="small">{c.startsAt ? fmtDateTime(c.startsAt) : 'Dès l’activation'}</td>
                <td className="small">{c.endsAt ? fmtDateTime(c.endsAt) : 'Sans date'}</td>
                {isAdmin && <td><button type="button" className="link-btn" onClick={() => edit(c)}>Modifier</button></td>}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  )
}
