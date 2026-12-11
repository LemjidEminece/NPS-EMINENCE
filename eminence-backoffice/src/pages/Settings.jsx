import { useEffect, useState } from 'react'
import { Navigate } from 'react-router-dom'
import { api } from '../api.js'
import { useAuth } from '../auth.jsx'
import { segmentRanges } from '../format.js'
import CaptchaCard from './CaptchaCard.jsx'

const LANGS = { fr: 'Français', en: 'English' }
const SEG_KEYS = { low: 'detractor', mid: 'neutral', high: 'promoter' }

const TEXT_LABELS = [
  ['initial', 'Question initiale (0 à 10)'],
  ['kicker', 'Surtitre'],
  ['lowLabel', 'Légende 0'],
  ['highLabel', 'Légende 10'],
  ['placeholder', 'Texte indicatif du champ'],
  ['validate', 'Bouton « question suivante »'],
  ['submit', 'Bouton d’envoi'],
  ['back', 'Bouton « précédent »'],
  ['question', 'Mot « Question » (progression)'],
  ['error', 'Message si réponse vide'],
  ['consent', 'Case témoignage (sponsors)'],
  ['choiceHint', 'Choix multiple : aide sous la question'],
  ['choiceError', 'Choix multiple : aucune option cochée'],
  ['sending', 'Bouton pendant l’envoi'],
  ['sendError', 'Erreur d’envoi'],
  ['captchaError', 'Erreur de la protection anti-robot'],
  ['thanksTitle', 'Remerciement : titre'],
  ['thanksText', 'Remerciement : texte'],
  ['alreadyTitle', 'Déjà répondu : titre'],
  ['alreadyText', 'Déjà répondu : texte'],
  ['invalidTitle', 'Lien invalide : titre'],
  ['invalidText', 'Lien invalide : texte'],
  ['closedTitle', 'Enquête terminée : titre'],
  ['closedText', 'Enquête terminée : texte'],
  ['previewNotice', 'Bandeau du mode aperçu'],
  ['title', 'Titre de l’onglet du navigateur'],
  ['tagline', 'Signature à côté du logo'],
  ['footerAddress1', 'Pied de page : adresse ligne 1'],
  ['footerAddress2', 'Pied de page : adresse ligne 2'],
  ['footerPhone', 'Pied de page : téléphone'],
  ['footerCopy', 'Pied de page : copyright'],
]

const clone = (x) => JSON.parse(JSON.stringify(x))

// Nombre maximal de questions par catégorie (identique à Settings::MAX_QUESTIONS côté API).
const MAX_QUESTIONS = 10
const MAX_OPTIONS = 15

// Déplace un élément d'un tableau (même déplacement en FR et en EN).
const move = (arr, from, to) => {
  const [x] = arr.splice(from, 1)
  arr.splice(to, 0, x)
}

// Place de la question à choix multiple dans un scénario : nombre de questions ouvertes avant elle
// (absente ou hors limites = en dernier), comme Settings::choicePositions côté API.
const choicePos = (f, seg) => {
  const n = f.texts.fr.questions[seg].length
  const p = f.choice?.positions?.[seg]
  return Number.isInteger(p) && p >= 0 && p <= n ? p : n
}
const setChoicePos = (f, seg, p) => {
  f.choice.positions = { ...(f.choice.positions || {}), [seg]: p }
}
// Étapes d'un scénario dans l'ordre affiché : index de question ouverte, ou 'choice'.
const stepsOf = (f, seg) => {
  const items = f.texts.fr.questions[seg].map((_, i) => i)
  if (f.choice?.enabled) items.splice(choicePos(f, seg), 0, 'choice')
  return items
}
// Déplace l'étape n° d d'un cran (dir = -1 vers le haut, +1 vers le bas).
const moveStep = (f, seg, d, dir) => {
  const items = stepsOf(f, seg)
  const a = items[d]
  const b = items[d + dir]
  if (b === undefined) return
  const pos = choicePos(f, seg)
  if (a === 'choice') setChoicePos(f, seg, pos + dir)
  else if (b === 'choice') setChoicePos(f, seg, pos - dir)
  else {
    move(f.texts.fr.questions[seg], a, b)
    move(f.texts.en.questions[seg], a, b)
  }
}

export default function SettingsPage() {
  const { isAdmin, session } = useAuth()
  const [form, setForm] = useState(null)
  const [presets, setPresets] = useState(null)
  const [msg, setMsg] = useState(null)
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    if (!isAdmin) return
    api('/admin/settings')
      .then((r) => {
        setForm(r.survey)
        setPresets(r.consentPresets)
      })
      .catch((e) => setMsg({ type: 'error', text: e.message }))
  }, [isAdmin])

  // Compte « Lecture et export » : pas d'accès aux paramètres, même par l'adresse directe.
  if (!isAdmin) return <Navigate to="/" replace />
  if (!form) return msg ? <div className="alert error">{msg.text}</div> : <div className="page-loading" />

  const ro = !isAdmin
  const update = (fn) => {
    setForm((f) => {
      const n = clone(f)
      fn(n)
      return n
    })
    setMsg(null)
  }
  const ranges = segmentRanges(form.thresholds)

  async function save() {
    setBusy(true)
    setMsg(null)
    try {
      const r = await api('/admin/settings', { method: 'PUT', body: { survey: form } })
      setForm(r.survey)
      setMsg({ type: 'ok', text: 'Paramètres enregistrés. Le questionnaire en ligne utilise désormais ce contenu.' })
    } catch (e) {
      setMsg({ type: 'error', text: e.message })
    } finally {
      setBusy(false)
    }
  }

  const base = (session.publicUrl || '').replace(/\/?$/, '/')
  const sig = session.requireSignature ? '&sig={{ contact.nps_link_signature }}' : ''
  const emailLink = (l) => `${base}?id={{ contact.hs_object_id }}${sig}&lang=${l}`

  return (
    <>
      <div className="page-head">
        <div>
          <h1>Paramètres du questionnaire</h1>
          <p>
            Textes FR/EN, questions par segment, seuils et case témoignage. Les réponses déjà reçues gardent le texte des questions affiché au client.
            {ro && ' Votre compte est en lecture seule.'}
          </p>
        </div>
      </div>

      {msg && <div className={'alert ' + msg.type} role="status">{msg.text}</div>}

      <section className="card">
        <div className="card-head"><h2>Lien à insérer dans l’email HubSpot</h2></div>
        <p className="muted">
          HubSpot remplace <code>{'{{ contact.hs_object_id }}'}</code> par l’ID du contact : c’est ainsi que chaque réponse est rattachée à sa fiche client.
          {session.requireSignature && ' Les liens signés sont activés : la propriété nps_link_signature doit être remplie (tools/hubspot_sign_contacts.php).'}
        </p>
        {form.languages.map((l) => (
          <div key={l} className="field">
            <span>Version {LANGS[l]}</span>
            <div className="code">{emailLink(l)}</div>
          </div>
        ))}
        <p className="small muted">
          Aperçu sans enregistrement : <a href={`${base}?preview=1`} target="_blank" rel="noreferrer">{base}?preview=1</a> (si l’aperçu est autorisé dans config.php).
        </p>
      </section>

      <CaptchaCard />

      <section className="card">
        <div className="card-head"><h2>Général</h2></div>
        <div className="filters">
          <label className="field"><span>Version du questionnaire</span>
            <input id="s-version" type="text" value={form.version} disabled={ro} onChange={(e) => update((f) => { f.version = e.target.value })} />
            <small>Changez-la à chaque modification de contenu : elle est enregistrée avec chaque réponse.</small>
          </label>
          <label className="field"><span>Fin des détracteurs (note ≤)</span>
            <input id="s-dmax" type="number" min="0" max="8" value={form.thresholds.detractor_max} disabled={ro}
              onChange={(e) => update((f) => { f.thresholds.detractor_max = parseInt(e.target.value || '0', 10) })} />
          </label>
          <label className="field"><span>Fin des neutres (note ≤)</span>
            <input id="s-nmax" type="number" min="1" max="9" value={form.thresholds.neutral_max} disabled={ro}
              onChange={(e) => update((f) => { f.thresholds.neutral_max = parseInt(e.target.value || '0', 10) })} />
          </label>
          <label className="field"><span>Langue par défaut</span>
            <select id="s-deflang" value={form.default_language} disabled={ro} onChange={(e) => update((f) => { f.default_language = e.target.value })}>
              {form.languages.map((l) => <option key={l} value={l}>{LANGS[l]}</option>)}
            </select>
          </label>
        </div>
        <p className="small muted">
          Segments actuels : détracteurs {ranges.detractor.range} · neutres {ranges.neutral.range} · sponsors {ranges.promoter.range}.
        </p>
        <div className="toolbar">
          {Object.entries(LANGS).map(([l, name]) => (
            <label key={l} className="check">
              <input type="checkbox" id={'s-lang-' + l} disabled={ro} checked={form.languages.includes(l)}
                onChange={(e) => update((f) => {
                  f.languages = e.target.checked ? [...new Set([...f.languages, l])] : f.languages.filter((x) => x !== l)
                  if (!f.languages.includes(f.default_language)) f.default_language = f.languages[0] || 'fr'
                })} />
              Proposer le {name.toLowerCase()}
            </label>
          ))}
        </div>
      </section>

      <section className="card">
        <div className="card-head"><h2>Case témoignage (sponsors)</h2><span>Affichée sous la dernière question des sponsors</span></div>
        <label className="check">
          <input type="checkbox" id="s-consent" disabled={ro} checked={form.consent.enabled} onChange={(e) => update((f) => { f.consent.enabled = e.target.checked })} />
          Afficher la case
        </label>
        <label className="field" style={{ maxWidth: 520 }}><span>Sens de la case</span>
          <select id="s-consent-mode" disabled={ro} value={form.consent.mode} onChange={(e) => update((f) => { f.consent.mode = e.target.value })}>
            <option value="refuse">Refus : cochée = le client refuse d’être contacté</option>
            <option value="accept">Accord : cochée = le client accepte d’être contacté</option>
          </select>
          <small>Une case non cochée en mode refus ne vaut pas accord explicite. Le texte doit correspondre au sens choisi.</small>
        </label>
        {!ro && presets && (
          <div className="toolbar">
            <button type="button" className="btn btn-ghost" onClick={() => update((f) => {
              f.texts.fr.consent = presets[f.consent.mode].fr
              f.texts.en.consent = presets[f.consent.mode].en
            })}>Appliquer le texte prévu pour ce sens</button>
          </div>
        )}
      </section>

      <section className="card">
        <div className="card-head"><h2>Questions par segment</h2><span>1 à {MAX_QUESTIONS} questions ouvertes par catégorie, plus la question à choix multiple, affichées une par une dans cet ordre (↑ ↓ pour le changer)</span></div>
        {Object.entries(SEG_KEYS).map(([seg, segName]) => (
          <div key={seg} className="rows">
            <h3><span className={'pill ' + segName}>{ranges[segName].label} · notes {ranges[segName].range}</span></h3>
            <div className="texts-grid">
              <span className="head"></span><span className="head">Français</span><span className="head">English</span>
              {stepsOf(form, seg).map((it, d, all) =>
                it === 'choice' ? (
                  <ChoiceStepRow key="choice" d={d} last={d === all.length - 1} seg={seg} form={form} ro={ro} update={update} />
                ) : (
                  <QuestionRow key={it} i={it} d={d} last={d === all.length - 1} seg={seg} form={form} ro={ro} update={update} />
                ),
              )}
            </div>
            {!ro && form.texts.fr.questions[seg].length < MAX_QUESTIONS && (
              <button type="button" className="link-btn" style={{ alignSelf: 'flex-start' }}
                onClick={() => update((f) => {
                  // Si le choix multiple est en dernier, il le reste.
                  const n = f.texts.fr.questions[seg].length
                  if (choicePos(f, seg) === n) setChoicePos(f, seg, n + 1)
                  f.texts.fr.questions[seg].push('')
                  f.texts.en.questions[seg].push('')
                })}>
                + Ajouter une question
              </button>
            )}
          </div>
        ))}
      </section>

      {form.choice && <ChoiceCard form={form} ro={ro} update={update} />}

      <section className="card">
        <div className="card-head"><h2>Textes de l’interface</h2></div>
        <div className="texts-grid">
          <span className="head">Élément</span><span className="head">Français</span><span className="head">English</span>
          {TEXT_LABELS.map(([k, label]) => (
            <TextRow key={k} k={k} label={label} form={form} ro={ro} update={update} />
          ))}
        </div>
      </section>

      {!ro && (
        <div className="sticky-actions">
          <button type="button" className="btn" onClick={save} disabled={busy}>{busy ? 'Enregistrement…' : 'Enregistrer'}</button>
        </div>
      )}
    </>
  )
}

function QuestionRow({ i, d, last, seg, form, ro, update }) {
  const count = form.texts.fr.questions[seg].length
  const shift = (dir) => update((f) => moveStep(f, seg, d, dir))
  const remove = () => update((f) => {
    if (i < choicePos(f, seg)) setChoicePos(f, seg, choicePos(f, seg) - 1)
    f.texts.fr.questions[seg].splice(i, 1)
    f.texts.en.questions[seg].splice(i, 1)
  })
  return (
    <>
      <div className="key">
        <label htmlFor={`q-${seg}-${i}-fr`}>Question {d + 1}</label>
        {!ro && (
          <div className="q-tools">
            <button type="button" className="icon-btn" title="Monter" aria-label={`Monter la question ${d + 1}`} disabled={d === 0} onClick={() => shift(-1)}>↑</button>
            <button type="button" className="icon-btn" title="Descendre" aria-label={`Descendre la question ${d + 1}`} disabled={last} onClick={() => shift(1)}>↓</button>
            {count > 1 && (
              <button type="button" className="link-btn small" onClick={remove}>
                Retirer
              </button>
            )}
          </div>
        )}
      </div>
      {['fr', 'en'].map((l) => (
        <textarea key={l} id={`q-${seg}-${i}-${l}`} rows="2" disabled={ro} value={form.texts[l].questions[seg][i]}
          onChange={(e) => update((f) => { f.texts[l].questions[seg][i] = e.target.value })} />
      ))}
    </>
  )
}

// Ligne « choix multiple » dans la liste d'un scénario : seule sa position se règle ici,
// la question et les options se modifient dans la carte « Question à choix multiple ».
function ChoiceStepRow({ d, last, seg, form, ro, update }) {
  const shift = (dir) => update((f) => moveStep(f, seg, d, dir))
  return (
    <>
      <div className="key">
        <span>Question {d + 1} <span className="pill choice-pill">Choix multiple</span></span>
        {!ro && (
          <div className="q-tools">
            <button type="button" className="icon-btn" title="Monter" aria-label={`Monter la question à choix multiple`} disabled={d === 0} onClick={() => shift(-1)}>↑</button>
            <button type="button" className="icon-btn" title="Descendre" aria-label={`Descendre la question à choix multiple`} disabled={last} onClick={() => shift(1)}>↓</button>
          </div>
        )}
      </div>
      {['fr', 'en'].map((l) => (
        <div key={l} className="choice-preview">
          <strong>{form.choice.question?.[l] || '—'}</strong>
          <small className="muted">{(form.choice.options || []).map((o) => o[l]).filter(Boolean).join(' · ')}</small>
        </div>
      ))}
    </>
  )
}

function TextRow({ k, label, form, ro, update }) {
  const long = ['initial', 'consent', 'sendError', 'captchaError', 'invalidText', 'closedText', 'alreadyText', 'thanksText'].includes(k)
  return (
    <>
      <label className="key" htmlFor={`t-${k}-fr`}>{label}</label>
      {['fr', 'en'].map((l) =>
        long ? (
          <textarea key={l} id={`t-${k}-${l}`} rows="3" disabled={ro} value={form.texts[l][k]} onChange={(e) => update((f) => { f.texts[l][k] = e.target.value })} />
        ) : (
          <input key={l} id={`t-${k}-${l}`} type="text" disabled={ro} value={form.texts[l][k]} onChange={(e) => update((f) => { f.texts[l][k] = e.target.value })} />
        ),
      )}
    </>
  )
}

function ChoiceCard({ form, ro, update }) {
  const c = form.choice
  const shift = (i, to) => update((f) => move(f.choice.options, i, to))
  return (
    <section className="card">
      <div className="card-head">
        <h2>Question à choix multiple</h2>
        <span>Même question pour les 3 scénarios ; sa place dans chaque scénario se règle dans « Questions par segment »</span>
      </div>
      <div className="row-checks">
        <label className="check">
          <input type="checkbox" id="c-enabled" disabled={ro} checked={!!c.enabled} onChange={(e) => update((f) => { f.choice.enabled = e.target.checked })} />
          Poser cette question
        </label>
        <label className="check">
          <input type="checkbox" id="c-required" disabled={ro} checked={!!c.required} onChange={(e) => update((f) => { f.choice.required = e.target.checked })} />
          Au moins une option obligatoire
        </label>
      </div>
      <label className="field" style={{ maxWidth: 420 }}><span>Nom court (tableau de bord, export, HubSpot)</span>
        <input id="c-label" type="text" disabled={ro} maxLength={80} value={c.label} onChange={(e) => update((f) => { f.choice.label = e.target.value })} />
      </label>
      <div className="texts-grid">
        <span className="head"></span><span className="head">Français</span><span className="head">English</span>
        <label className="key" htmlFor="c-q-fr">Question</label>
        {['fr', 'en'].map((l) => (
          <textarea key={l} id={`c-q-${l}`} rows="2" disabled={ro} value={c.question[l]} onChange={(e) => update((f) => { f.choice.question[l] = e.target.value })} />
        ))}
        {c.options.map((o, i) => (
          <OptionRow key={o.key || 'new-' + i} o={o} i={i} count={c.options.length} ro={ro} update={update} shift={shift} />
        ))}
      </div>
      {!ro && c.options.length < MAX_OPTIONS && (
        <button type="button" className="link-btn" style={{ alignSelf: 'flex-start' }}
          onClick={() => update((f) => { f.choice.options.push({ key: '', fr: '', en: '' }) })}>
          + Ajouter une option
        </button>
      )}
      <small className="muted">Plusieurs options peuvent être cochées par le client. Les statistiques suivent chaque option même si son libellé est modifié ensuite.</small>
    </section>
  )
}

function OptionRow({ o, i, count, ro, update, shift }) {
  return (
    <>
      <div className="key">
        <label htmlFor={`c-o-${i}-fr`}>Option {i + 1}</label>
        {!ro && (
          <div className="q-tools">
            <button type="button" className="icon-btn" title="Monter" aria-label={`Monter l’option ${i + 1}`} disabled={i === 0} onClick={() => shift(i, i - 1)}>↑</button>
            <button type="button" className="icon-btn" title="Descendre" aria-label={`Descendre l’option ${i + 1}`} disabled={i === count - 1} onClick={() => shift(i, i + 1)}>↓</button>
            {count > 2 && (
              <button type="button" className="link-btn small" onClick={() => update((f) => { f.choice.options.splice(i, 1) })}>Retirer</button>
            )}
          </div>
        )}
      </div>
      {['fr', 'en'].map((l) => (
        <input key={l} id={`c-o-${i}-${l}`} type="text" maxLength={120} disabled={ro} value={o[l]} onChange={(e) => update((f) => { f.choice.options[i][l] = e.target.value })} />
      ))}
    </>
  )
}
