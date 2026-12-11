import { useEffect, useMemo, useState } from 'react'
import { DEFAULT_CONFIG, A11Y } from './defaultContent.js'
import { getConfig, getStatus, submitResponse } from './api.js'
import { captchaToken, loadCaptcha } from './captcha.js'
import Header from './components/Header.jsx'
import Footer from './components/Footer.jsx'
import Motifs from './components/Motifs.jsx'
import QuestionStep from './components/QuestionStep.jsx'
import ChoiceStep from './components/ChoiceStep.jsx'
import StatusScreen from './components/StatusScreen.jsx'

// Paramètres du lien envoyé par HubSpot : ?id={{ contact.hs_object_id }}[&sig=…][&lang=en][&c=CAMPAGNE]
const params = new URLSearchParams(window.location.search)
const LINK = {
  id: (params.get('id') || '').trim(),
  sig: params.get('sig') || '',
  lang: params.get('lang') || '',
  campaign: params.get('c') || '',
  preview: params.get('preview') === '1',
}
// L'ID reste dans l'URL pour qu'un rechargement de page fonctionne ; la page n'envoie
// aucun référent (meta referrer no-referrer) et ne charge aucune ressource tierce.

// Première langue préférée du navigateur parmi celles proposées (fr-CH → fr, en-US → en).
const browserLang = (available) => {
  const prefs = (navigator.languages && navigator.languages.length ? navigator.languages : [navigator.language || ''])
  for (const p of prefs) {
    const code = String(p).toLowerCase().split('-')[0]
    if (available.includes(code)) return code
  }
  return ''
}

const categoryOf =(score, th) => (score <= th.detractor_max ? 'low' : score <= th.neutral_max ? 'mid' : 'high')

export default function App() {
  const [config, setConfig] = useState(null)
  const [screen, setScreen] = useState('loading') // loading | survey | thanks | already | invalid | closed
  const [preview, setPreview] = useState(false)
  const [lang, setLang] = useState('fr')
  const [score, setScore] = useState(null)
  const [category, setCategory] = useState(null)
  const [step, setStep] = useState(0)
  const [answers, setAnswers] = useState([])
  const [consentChecked, setConsentChecked] = useState(false)
  const [showError, setShowError] = useState(false)
  const [sending, setSending] = useState(false)
  const [sendError, setSendError] = useState(false)
  const [focusToken, setFocusToken] = useState(0)
  const [choices, setChoices] = useState([])
  const [choiceError, setChoiceError] = useState(false)

  useEffect(() => {
    let cancelled = false
    ;(async () => {
      let cfg = DEFAULT_CONFIG
      try {
        const r = await getConfig()
        if (r.ok && r.data?.texts) cfg = r.data
      } catch {
        /* API injoignable : contenu V30 de secours */
      }
      // Langue : ?lang= du lien, sinon langue du navigateur (si proposée), sinon langue par défaut.
      const startLang = cfg.languages.includes(LINK.lang) ? LINK.lang : browserLang(cfg.languages) || cfg.default_language
      let next = 'survey'
      let isPreview = false
      if (!LINK.id) {
        if (LINK.preview && cfg.allow_preview) isPreview = true
        else next = 'invalid'
      } else if (!/^[0-9]{1,20}$/.test(LINK.id)) {
        next = 'invalid'
      } else {
        try {
          const s = await getStatus(LINK)
          if (s.ok && s.data?.state === 'answered') next = 'already'
          else if (s.ok && s.data?.state === 'closed') next = 'closed'
          else if (s.ok && s.data?.state === 'invalid') next = 'invalid'
        } catch {
          /* statut inconnu : on affiche le questionnaire, le serveur refusera un doublon */
        }
      }
      if (cancelled) return
      setConfig(cfg)
      setLang(startLang)
      setPreview(isPreview)
      setScreen(next)
      // Protection anti-robot activée dans le back-office : reCAPTCHA v3 chargé dès l'ouverture.
      if (next === 'survey' && !isPreview && cfg.captcha?.siteKey) loadCaptcha(cfg.captcha.siteKey).catch(() => {})
    })()
    return () => {
      cancelled = true
    }
  }, [])

  const t = config ? config.texts[lang] : DEFAULT_CONFIG.texts.fr
  const a11y = A11Y[lang] || A11Y.fr
  const questions = useMemo(() => (category && config ? config.texts[lang].questions[category] : []), [category, config, lang])
  // Question à choix multiple : sa place dans chaque scénario vient des Paramètres
  // (positions[catégorie] = nombre de questions ouvertes avant elle ; absente = en dernier).
  const choice = config?.choice?.enabled && config.choice.options?.length ? config.choice : null
  const rawPos = choice && category ? choice.positions?.[category] : undefined
  const choicePos = Number.isInteger(rawPos) ? Math.min(Math.max(rawPos, 0), questions.length) : questions.length
  const totalQuestions = questions.length + (choice ? 1 : 0)
  const onChoiceStep = !!choice && category !== null && step === choicePos
  // Index de la question ouverte affichée (les étapes après le choix multiple sont décalées d'un cran).
  const qIndex = choice && step > choicePos ? step - 1 : step
  const isLastStep = step === totalQuestions - 1
  // Le consentement témoignage (sponsors) s'affiche sur la dernière question.
  const consentOn = category === 'high' && !!config?.consent?.enabled

  useEffect(() => {
    document.documentElement.lang = lang
    document.title = t.title
  }, [lang, t.title])

  function selectScore(n) {
    const next = categoryOf(n, config.thresholds)
    setScore(n)
    if (next !== category) {
      // Changer de catégorie réinitialise les réponses et la case témoignage (V30).
      setCategory(next)
      setStep(0)
      setAnswers(Array(config.texts[lang].questions[next].length).fill(''))
      setConsentChecked(false)
      setShowError(false)
      setSendError(false)
    }
  }

  function changeAnswer(value) {
    setAnswers((prev) => prev.map((a, i) => (i === qIndex ? value : a)))
    setShowError(false)
    setSendError(false)
  }

  async function advance() {
    if (category === null || sending) return
    if (!(answers[qIndex] || '').trim()) {
      setShowError(true)
      setFocusToken((x) => x + 1)
      return
    }
    if (!isLastStep) {
      // Étape suivante : question ouverte ou choix multiple, selon l'ordre configuré.
      setStep(step + 1)
      setFocusToken((x) => x + 1)
      return
    }
    await send()
  }

  function toggleChoice(key) {
    setChoices((prev) => (prev.includes(key) ? prev.filter((k) => k !== key) : [...prev, key]))
    setChoiceError(false)
    setSendError(false)
  }

  async function advanceChoice() {
    if (sending) return
    if (choice.required && choices.length === 0) {
      setChoiceError(true)
      setFocusToken((x) => x + 1)
      return
    }
    if (!isLastStep) {
      setStep(step + 1)
      setFocusToken((x) => x + 1)
      return
    }
    await send()
  }

  async function send() {
    if (preview) {
      setScreen('thanks')
      window.scrollTo(0, 0)
      return
    }
    setSending(true)
    setSendError(false)
    try {
      let token
      if (config.captcha?.siteKey) {
        try {
          token = await captchaToken(config.captcha.siteKey, config.captcha.action)
        } catch {
          // reCAPTCHA bloqué (bloqueur de publicité…) ou injoignable : message dédié, réponses conservées.
          setSendError('captchaError')
          return
        }
      }
      const r = await submitResponse({
        captchaToken: token,
        contactId: LINK.id,
        sig: LINK.sig || undefined,
        campaign: LINK.campaign || undefined,
        language: lang,
        surveyVersion: config.version,
        score,
        answers: answers.map((a) => a.trim()),
        testimonialChecked: consentOn ? consentChecked : undefined,
        // Clés dans l'ordre des options configurées.
        choices: choice ? choice.options.map((o) => o.key).filter((k) => choices.includes(k)) : undefined,
      })
      const code = r.data?.error
      if (r.ok) setScreen('thanks')
      else if (r.status === 409) setScreen('already')
      else if (r.status === 410) setScreen('closed')
      else if (code === 'invalid_link') setScreen('invalid')
      else if (code === 'captcha_failed') setSendError('captchaError')
      else if (code === 'invalid_choices' && choice) {
        setStep(choicePos)
        setChoiceError(true)
      }
      else setSendError(true)
      if (r.ok || r.status === 409 || r.status === 410 || code === 'invalid_link') window.scrollTo(0, 0)
    } catch {
      setSendError(true)
    } finally {
      setSending(false)
    }
  }

  const languages = config ? config.languages : ['fr']

  return (
    <main>
      <Header lang={lang} languages={screen === 'loading' ? [] : languages} tagline={t.tagline} onLanguage={setLang} languageLabel={a11y.language} />

      {screen === 'loading' && <div className="loading" role="status" aria-label="Chargement / Loading" />}

      {screen === 'survey' && (
        <>
          {preview && <p className="preview-banner">{t.previewNotice}</p>}
          <section id="survey">
            <div className="hero-scene">
              <Motifs score={score} label={a11y.graphic} />
              <div className="hero">
                <p className="kicker">{t.kicker}</p>
                <h1 className="main-question">{t.initial}</h1>
              </div>
            </div>
            <div className="form-card" id="form">
              <div className="scores" id="scores" role="group" aria-label={a11y.scoreGroup}>
                {Array.from({ length: 11 }, (_, i) => (
                  <button
                    key={i}
                    type="button"
                    aria-pressed={score === i ? 'true' : 'false'}
                    aria-label={a11y.scoreLabel(i)}
                    onClick={() => selectScore(i)}
                    disabled={sending}
                  >
                    {i}
                  </button>
                ))}
              </div>
              <div className="legend">
                <span>{t.lowLabel}</span>
                <span>{t.highLabel}</span>
              </div>
              {onChoiceStep && (
                <ChoiceStep
                  t={t}
                  lang={lang}
                  choice={choice}
                  step={step}
                  total={totalQuestions}
                  selected={choices}
                  showError={choiceError}
                  onToggle={toggleChoice}
                  onBack={() => {
                    setStep(step - 1)
                    setChoiceError(false)
                    setSendError(false)
                    setFocusToken((x) => x + 1)
                  }}
                  onNext={advanceChoice}
                  final={isLastStep}
                  showConsent={consentOn && isLastStep}
                  consentChecked={consentChecked}
                  onConsent={setConsentChecked}
                  sending={sending}
                  sendError={sendError}
                  focusToken={focusToken}
                />
              )}
              {category && questions.length > 0 && !onChoiceStep && qIndex < questions.length && (
                <QuestionStep
                  t={t}
                  question={questions[qIndex]}
                  step={step}
                  value={answers[qIndex] || ''}
                  showError={showError}
                  onChange={changeAnswer}
                  onBack={() => {
                    setStep(step - 1)
                    setShowError(false)
                    setFocusToken((x) => x + 1)
                  }}
                  onNext={advance}
                  showConsent={consentOn && isLastStep}
                  consentChecked={consentChecked}
                  onConsent={setConsentChecked}
                  sending={sending}
                  sendError={sendError}
                  focusToken={focusToken}
                  final={isLastStep}
                  total={totalQuestions}
                />
              )}
            </div>
          </section>
        </>
      )}

      {screen === 'thanks' && <StatusScreen id="thanks" title={t.thanksTitle} text={t.thanksText} check />}
      {screen === 'already' && <StatusScreen id="already" title={t.alreadyTitle} text={t.alreadyText} check />}
      {screen === 'invalid' && <StatusScreen id="invalid" title={t.invalidTitle} text={t.invalidText} />}
      {screen === 'closed' && <StatusScreen id="closed" title={t.closedTitle} text={t.closedText} />}

      {screen === 'survey' && !preview && config?.captcha && <CaptchaNotice lang={lang} />}

      <Footer t={t} />
    </main>
  )
}

// Mention imposée par Google quand le badge reCAPTCHA est masqué (voir production.css).
function CaptchaNotice({ lang }) {
  const fr = lang === 'fr'
  return (
    <p className="captcha-notice">
      {fr ? 'Ce questionnaire est protégé par reCAPTCHA. Les ' : 'This survey is protected by reCAPTCHA. The Google '}
      <a href="https://policies.google.com/privacy" target="_blank" rel="noreferrer">{fr ? 'règles de confidentialité' : 'Privacy Policy'}</a>
      {fr ? ' et les ' : ' and '}
      <a href="https://policies.google.com/terms" target="_blank" rel="noreferrer">{fr ? 'conditions d’utilisation' : 'Terms of Service'}</a>
      {fr ? ' de Google s’appliquent.' : ' apply.'}
    </p>
  )
}
