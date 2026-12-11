import { useCallback, useEffect, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { api, downloadCsv, qs } from '../api.js'
import { useAuth } from '../auth.jsx'
import { useCampaigns } from '../useCampaigns.js'
import { SEGMENTS, SYNC, TESTIMONIAL, contactName, fmtDateTime, fmtNum } from '../format.js'

const EMPTY = { campaign: '', segment: '', scoreMin: '', scoreMax: '', language: '', sync: '', testimonial: '', choice: '', from: '', to: '', q: '' }

function Detail({ id, onClose, onChanged }) {
  const { isAdmin, session } = useAuth()
  const [r, setR] = useState(null)
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const [confirmDelete, setConfirmDelete] = useState(false)

  useEffect(() => {
    api('/admin/responses/' + id).then(setR).catch((e) => setError(e.message))
  }, [id])

  useEffect(() => {
    const onKey = (e) => e.key === 'Escape' && onClose()
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [onClose])

  async function resync() {
    setBusy(true)
    setError('')
    try {
      setR(await api(`/admin/responses/${id}/resync`, { method: 'POST', body: {} }))
      onChanged()
    } catch (e) {
      setError(e.message)
    } finally {
      setBusy(false)
    }
  }

  async function remove() {
    setBusy(true)
    try {
      await api('/admin/responses/' + id, { method: 'DELETE' })
      onChanged()
      onClose()
    } catch (e) {
      setError(e.message)
      setBusy(false)
    }
  }

  return (
    <>
      <div className="drawer-backdrop" onClick={onClose} />
      <aside className="drawer" role="dialog" aria-modal="true" aria-label="Détail de la réponse">
        <div className="drawer-head">
          <div>
            <h2>{r ? contactName(r) : 'Réponse'}</h2>
            {r?.company && <p className="muted">{r.company}</p>}
          </div>
          <button type="button" className="btn btn-ghost" onClick={onClose}>Fermer</button>
        </div>
        {error && <div className="alert error">{error}</div>}
        {r && (
          <>
            <div className="toolbar">
              <span className={'score-badge ' + r.segment}>{r.score}</span>
              <span className={'pill ' + r.segment}>{r.segmentLabel}</span>
              <span className="pill">{r.language.toUpperCase()}</span>
              <span className={'pill ' + r.syncStatus}>HubSpot : {SYNC[r.syncStatus]}</span>
            </div>
            {/* Ordre vu par le client, choix multiple à sa place. */}
            {(r.steps || r.qa).map((x, i) => (
              <div className="qa" key={i}>
                <em>Question {i + 1} · {x.question}</em>
                <p>{x.answer || '—'}</p>
              </div>
            ))}
            <dl className="meta">
              {r.testimonialChoice && (<><dt>Case témoignage</dt><dd>{TESTIMONIAL[r.testimonialChoice]}</dd></>)}
              <dt>Date</dt><dd>{fmtDateTime(r.createdAt)}</dd>
              <dt>Campagne</dt><dd>{r.campaignName} ({r.campaignCode})</dd>
              <dt>ID contact HubSpot</dt>
              <dd>{r.hubspotUrl ? <a href={r.hubspotUrl} target="_blank" rel="noreferrer">{r.contactId} — ouvrir la fiche</a> : r.contactId}</dd>
              <dt>Email (fiche HubSpot)</dt><dd>{r.contactEmail || '—'}</dd>
              {(r.declaredLastname || r.declaredFirstname || r.declaredEmail) && (<>
                <dt>Coordonnées saisies</dt>
                <dd>{[r.declaredFirstname, r.declaredLastname].filter(Boolean).join(' ')}{r.declaredEmail && <><br />{r.declaredEmail}</>}</dd>
              </>)}
              <dt>Version du questionnaire</dt><dd>{r.surveyVersion}</dd>
              <dt>ID réponse</dt><dd className="small">{r.publicId}</dd>
              {r.syncedAt && (<><dt>Synchronisée le</dt><dd>{fmtDateTime(r.syncedAt)}</dd></>)}
              {r.syncError && (<><dt>Erreur HubSpot</dt><dd className="small">{r.syncError}</dd></>)}
            </dl>
            <div className="toolbar">
              {session.hubspotEnabled && r.syncStatus !== 'success' && (
                <button type="button" className="btn" onClick={resync} disabled={busy}>Relancer la synchronisation HubSpot</button>
              )}
              {isAdmin && !confirmDelete && (
                <button type="button" className="btn btn-danger" onClick={() => setConfirmDelete(true)} disabled={busy}>Supprimer la réponse</button>
              )}
            </div>
            {confirmDelete && (
              <div className="alert error">
                <p>La réponse sera supprimée définitivement de la base NPS. Les données déjà écrites dans HubSpot ne sont pas effacées.</p>
                <div className="toolbar" style={{ marginTop: 8 }}>
                  <button type="button" className="btn btn-danger" onClick={remove} disabled={busy}>Confirmer la suppression</button>
                  <button type="button" className="link-btn" onClick={() => setConfirmDelete(false)}>Annuler</button>
                </div>
              </div>
            )}
          </>
        )}
      </aside>
    </>
  )
}

export default function Responses() {
  const [params, setParams] = useSearchParams()
  const { campaigns } = useCampaigns()
  const [filters, setFilters] = useState(() => ({ ...EMPTY, ...Object.fromEntries([...params].filter(([k]) => k in EMPTY)) }))
  const [applied, setApplied] = useState(filters)
  const [page, setPage] = useState(1)
  const [data, setData] = useState(null)
  const [error, setError] = useState('')
  const [exporting, setExporting] = useState(false)
  const openId = params.get('open')
  // Options de la question à choix multiple (via les statistiques : accessibles à tous les comptes).
  const [choiceMeta, setChoiceMeta] = useState(null)
  useEffect(() => {
    api('/admin/stats')
      .then((s) => setChoiceMeta(s.choices?.options?.length ? s.choices : null))
      .catch(() => {})
  }, [])

  const load = useCallback(async () => {
    try {
      setData(await api('/admin/responses' + qs({ ...applied, page, perPage: 25 })))
      setError('')
    } catch (e) {
      setError(e.message)
    }
  }, [applied, page])

  useEffect(() => {
    load()
  }, [load])

  const set = (k) => (e) => setFilters((f) => ({ ...f, [k]: e.target.value }))
  const apply = (e) => {
    e?.preventDefault()
    setPage(1)
    setApplied(filters)
  }
  const reset = () => {
    setFilters(EMPTY)
    setApplied(EMPTY)
    setPage(1)
  }
  const open = (id) => {
    const p = new URLSearchParams(params)
    if (id) p.set('open', id)
    else p.delete('open')
    setParams(p, { replace: true })
  }

  async function exportCsv() {
    setExporting(true)
    try {
      await downloadCsv(applied)
    } catch (e) {
      setError(e.message)
    } finally {
      setExporting(false)
    }
  }

  const pages = data ? Math.max(1, Math.ceil(data.total / data.perPage)) : 1

  return (
    <>
      <div className="page-head">
        <div>
          <h1>Réponses</h1>
          <p>Chaque ligne correspond au lien personnel d’un contact HubSpot. Cliquez sur une ligne pour lire les réponses.</p>
        </div>
        <div className="toolbar">
          <button type="button" className="btn" onClick={exportCsv} disabled={exporting}>
            {exporting ? 'Export en cours…' : 'Exporter en CSV (Excel)'}
          </button>
        </div>
      </div>

      <form className="card" onSubmit={apply}>
        <div className="filters">
          <label className="field"><span>Recherche</span>
            <input id="f-q" type="search" placeholder="Email, entreprise, ID, mot dans une réponse" value={filters.q} onChange={set('q')} />
          </label>
          <label className="field"><span>Campagne</span>
            <select id="f-campaign" value={filters.campaign} onChange={set('campaign')}>
              <option value="">Toutes</option>
              {campaigns.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>
          </label>
          <label className="field"><span>Segment</span>
            <select id="f-segment" value={filters.segment} onChange={set('segment')}>
              <option value="">Tous</option>
              {Object.entries(SEGMENTS).map(([k, s]) => <option key={k} value={k}>{s.label}</option>)}
            </select>
          </label>
          {choiceMeta && (
            <label className="field"><span>{choiceMeta.label}</span>
              <select id="f-choice" value={filters.choice} onChange={set('choice')}>
                <option value="">Toutes</option>
                {choiceMeta.options.map((o) => <option key={o.key} value={o.key}>{o.label}</option>)}
              </select>
            </label>
          )}
          <label className="field"><span>Note min.</span>
            <input id="f-smin" type="number" min="0" max="10" value={filters.scoreMin} onChange={set('scoreMin')} />
          </label>
          <label className="field"><span>Note max.</span>
            <input id="f-smax" type="number" min="0" max="10" value={filters.scoreMax} onChange={set('scoreMax')} />
          </label>
          <label className="field"><span>Langue</span>
            <select id="f-lang" value={filters.language} onChange={set('language')}>
              <option value="">Toutes</option><option value="fr">Français</option><option value="en">English</option>
            </select>
          </label>
          <label className="field"><span>Case témoignage</span>
            <select id="f-testi" value={filters.testimonial} onChange={set('testimonial')}>
              <option value="">Toutes</option>
              {Object.entries(TESTIMONIAL).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
            </select>
          </label>
          <label className="field"><span>Statut HubSpot</span>
            <select id="f-sync" value={filters.sync} onChange={set('sync')}>
              <option value="">Tous</option>
              {Object.entries(SYNC).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
            </select>
          </label>
          <label className="field"><span>Du</span><input id="f-from" type="date" value={filters.from} onChange={set('from')} /></label>
          <label className="field"><span>Au</span><input id="f-to" type="date" value={filters.to} onChange={set('to')} /></label>
        </div>
        <div className="toolbar">
          <button type="submit" className="btn">Filtrer</button>
          <button type="button" className="link-btn" onClick={reset}>Réinitialiser</button>
          <span className="muted small">L’export CSV reprend les filtres appliqués.</span>
        </div>
      </form>

      {error && <div className="alert error">{error}</div>}

      {data && (
        <>
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Date</th><th>Contact</th><th>Note</th><th>Segment</th><th>Première réponse</th><th>Langue</th><th>HubSpot</th>
                </tr>
              </thead>
              <tbody>
                {data.items.length === 0 && (
                  <tr><td colSpan="7" className="empty">Aucune réponse ne correspond à ces filtres.</td></tr>
                )}
                {data.items.map((r) => (
                  <tr key={r.id} className="clickable" onClick={() => open(r.id)} tabIndex={0} onKeyDown={(e) => e.key === 'Enter' && open(r.id)}>
                    <td className="num small">{fmtDateTime(r.createdAt)}</td>
                    <td>
                      <div>{contactName(r)}</div>
                      <div className="muted small">{r.company || 'ID ' + r.contactId}</div>
                    </td>
                    <td><span className={'score-badge ' + r.segment}>{r.score}</span></td>
                    <td><span className={'pill ' + r.segment}>{r.segmentLabel}</span></td>
                    <td><div className="truncate">{r.qa[0]?.answer}</div></td>
                    <td>{r.language.toUpperCase()}</td>
                    <td><span className={'pill ' + r.syncStatus}>{SYNC[r.syncStatus]}</span></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <div className="pagination">
            <span className="muted">{fmtNum(data.total)} réponse(s)</span>
            <div className="toolbar">
              <button type="button" className="btn btn-ghost" disabled={page <= 1} onClick={() => setPage(page - 1)}>Précédent</button>
              <span>Page {page} / {pages}</span>
              <button type="button" className="btn btn-ghost" disabled={page >= pages} onClick={() => setPage(page + 1)}>Suivant</button>
            </div>
          </div>
        </>
      )}

      {openId && <Detail id={openId} onClose={() => open(null)} onChanged={load} />}
    </>
  )
}
