import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api, qs } from '../api.js'
import { useCampaigns } from '../useCampaigns.js'
import { SEGMENTS, SYNC, TESTIMONIAL, contactName, fmtDateTime, fmtNum, fmtSigned } from '../format.js'

const segOfScore = (s, th) => (s <= th.detractor_max ? 'detractor' : s <= th.neutral_max ? 'neutral' : 'promoter')

export default function Dashboard() {
  const { campaigns, defaultId } = useCampaigns()
  const [campaign, setCampaign] = useState(null)
  const [stats, setStats] = useState(null)
  const [thresholds, setThresholds] = useState({ detractor_max: 5, neutral_max: 7 })
  const [detractors, setDetractors] = useState([])
  const [error, setError] = useState('')

  const selected = campaign ?? defaultId

  useEffect(() => {
    let off = false
    const f = { campaign: selected }
    Promise.all([
      api('/admin/stats' + qs(f)),
      api('/admin/responses' + qs({ ...f, segment: 'detractor', perPage: 10 })),
    ])
      .then(([s, d]) => {
        if (off) return
        setStats(s)
        if (s.thresholds) setThresholds(s.thresholds)
        setDetractors(d.items)
        setError('')
      })
      .catch((e) => !off && setError(e.message))
    return () => {
      off = true
    }
  }, [selected])

  const max = stats ? Math.max(1, ...stats.byScore) : 1
  const days = stats ? Object.entries(stats.daily) : []
  const dayMax = Math.max(1, ...days.map(([, n]) => n))
  const total = stats?.total || 0

  return (
    <>
      <div className="page-head">
        <div>
          <h1>Tableau de bord</h1>
          <p>Vue Sales des réponses NPS. Les chiffres se mettent à jour à chaque nouvelle réponse.</p>
        </div>
        <label className="field" style={{ minWidth: 220 }}>
          <span>Campagne</span>
          <select id="dash-campaign" value={selected} onChange={(e) => setCampaign(e.target.value)}>
            <option value="">Toutes les campagnes</option>
            {campaigns.map((c) => (
              <option key={c.id} value={c.id}>
                {c.name} ({c.code}){c.isActive ? ' — active' : ''}
              </option>
            ))}
          </select>
        </label>
      </div>

      {error && <div className="alert error">{error}</div>}

      {stats && (
        <>
          <div className="grid grid-4">
            <div className="card kpi">
              <span className="kpi-label">Réponses</span>
              <span className="kpi-value">{fmtNum(total)}</span>
              <span className="kpi-note">
                {stats.responseRate !== null ? `${fmtNum(stats.responseRate, 1)} % des ${fmtNum(stats.invited)} invités` : 'Renseignez le nombre d’invités dans Campagnes pour le taux de réponse'}
              </span>
            </div>
            <div className="card kpi">
              <span className="kpi-label">Score NPS Eminence</span>
              <span className="kpi-value">{fmtSigned(stats.npsBusiness)}</span>
              <span className="kpi-note">% sponsors − % détracteurs, seuils du questionnaire</span>
            </div>
            <div className="card kpi">
              <span className="kpi-label">NPS standard</span>
              <span className="kpi-value">{fmtSigned(stats.npsStandard)}</span>
              <span className="kpi-note">Seuils du marché : 9–10 promoteurs, 0–6 détracteurs</span>
            </div>
            <div className="card kpi">
              <span className="kpi-label">Note moyenne</span>
              <span className="kpi-value">{stats.averageScore === null ? '—' : fmtNum(stats.averageScore, 1)}</span>
              <span className="kpi-note">sur 10</span>
            </div>
          </div>

          <div className="grid grid-2">
            <div className="card">
              <div className="card-head">
                <h2>Répartition des notes</h2>
                <span>Nombre de réponses par note</span>
              </div>
              <div className="bars" role="img" aria-label="Histogramme des notes de 0 à 10">
                {stats.byScore.map((n, s) => (
                  <div className="bar" key={s}>
                    <span className="bar-value">{n || ''}</span>
                    <div className={'bar-fill ' + segOfScore(s, thresholds)} style={{ height: `${(n / max) * 100}%` }} />
                    <span className="bar-label">{s}</span>
                  </div>
                ))}
              </div>
            </div>

            <div className="card">
              <div className="card-head">
                <h2>Segments</h2>
                <span>Classification du questionnaire</span>
              </div>
              <div className="stack" aria-hidden="true">
                {Object.keys(SEGMENTS).map((k) => (
                  <div key={k} className={k} style={{ width: `${stats.segmentsPct[k]}%` }} />
                ))}
              </div>
              <div className="rows">
                {Object.entries(SEGMENTS).map(([k, s]) => (
                  <div className="row" key={k}>
                    <span className={'pill ' + k}>{s.label}</span>
                    <span>
                      <b>{fmtNum(stats.segments[k])}</b> <span className="muted">({fmtNum(stats.segmentsPct[k], 1)} %)</span>
                    </span>
                  </div>
                ))}
              </div>
            </div>
          </div>

          {stats.choices?.options?.length > 0 && (stats.choices.enabled || stats.choices.answered > 0) && (
            <div className="card">
              <div className="card-head">
                <h2>{stats.choices.label}</h2>
                <span>
                  {fmtNum(stats.choices.answered)} réponse{stats.choices.answered > 1 ? 's' : ''} · plusieurs choix possibles · % des répondants
                </span>
              </div>
              <div className="hbars">
                {stats.choices.options
                  .slice()
                  .sort((a, b) => b.count - a.count)
                  .map((o) => (
                    <Link key={o.key} to={`/reponses?choice=${o.key}`} className="hbar" title={`Voir les réponses : ${o.label}`}>
                      <span className="hbar-label">{o.label}</span>
                      <span className="hbar-track"><span className="hbar-fill" style={{ width: `${o.pct}%` }} /></span>
                      <span className="hbar-value"><b>{fmtNum(o.count)}</b> <span className="muted">({fmtNum(o.pct, 1)} %)</span></span>
                    </Link>
                  ))}
              </div>
            </div>
          )}

          <div className="grid grid-2">
            <div className="card">
              <div className="card-head">
                <h2>Derniers détracteurs</h2>
                <Link to="/reponses?segment=detractor">Voir tous</Link>
              </div>
              {detractors.length === 0 ? (
                <p className="muted">Aucun détracteur sur cette sélection.</p>
              ) : (
                <div className="rows">
                  {detractors.slice(0, 6).map((r) => (
                    <div className="row" key={r.id}>
                      <span>
                        <span className={'score-badge ' + r.segment}>{r.score}</span>{' '}
                        <Link to={`/reponses?open=${r.id}`}>{contactName(r)}</Link>
                        {r.company && <span className="muted"> · {r.company}</span>}
                      </span>
                      <span className="muted small">{fmtDateTime(r.createdAt)}</span>
                    </div>
                  ))}
                </div>
              )}
            </div>

            <div className="card">
              <div className="card-head">
                <h2>Suivi</h2>
              </div>
              <div className="rows">
                <div className="row"><span>Réponses en français</span><b>{fmtNum(stats.byLanguage.fr || 0)}</b></div>
                <div className="row"><span>Réponses en anglais</span><b>{fmtNum(stats.byLanguage.en || 0)}</b></div>
                {Object.entries(TESTIMONIAL).map(([k, label]) =>
                  stats.testimonial[k] ? (
                    <div className="row" key={k}><span>Sponsors : {label.toLowerCase()}</span><b>{fmtNum(stats.testimonial[k])}</b></div>
                  ) : null,
                )}
                {Object.entries(SYNC).map(([k, label]) =>
                  stats.sync[k] ? (
                    <div className="row" key={k}><span>HubSpot : {label.toLowerCase()}</span><b>{fmtNum(stats.sync[k])}</b></div>
                  ) : null,
                )}
              </div>
              {days.length > 0 && (
                <>
                  <h3>Réponses par jour</h3>
                  <div className="daily" role="img" aria-label="Réponses par jour">
                    {days.map(([d, n]) => (
                      <div key={d} title={`${d} : ${n}`} style={{ height: `${(n / dayMax) * 100}%` }} />
                    ))}
                  </div>
                  <div className="row small muted"><span>{days[0][0]}</span><span>{days[days.length - 1][0]}</span></div>
                </>
              )}
            </div>
          </div>
        </>
      )}
    </>
  )
}
