import { useEffect, useRef } from 'react'

// Une question ouverte à la fois, avec progression, retour arrière et case témoignage sur la dernière étape sponsor.
// step / total : place dans le parcours complet (choix multiple compris). final = true : cette étape envoie.
export default function QuestionStep({
  t,
  question,
  step,
  value,
  showError,
  onChange,
  onBack,
  onNext,
  showConsent,
  consentChecked,
  onConsent,
  sending,
  sendError,
  focusToken,
  final,
  total,
}) {
  const inputRef = useRef(null)
  const areaRef = useRef(null)
  const last = !!final

  useEffect(() => {
    if (!focusToken) return
    inputRef.current?.focus({ preventScroll: true })
  }, [focusToken])

  // Fait apparaître la question si elle sort de l'écran (comportement V30).
  useEffect(() => {
    requestAnimationFrame(() => {
      const area = areaRef.current
      if (!area) return
      const rect = area.getBoundingClientRect()
      if (rect.bottom > window.innerHeight - 16 || rect.top < 0) {
        area.scrollIntoView({ block: 'nearest', behavior: 'auto' })
      }
    })
  }, [step, question])

  return (
    <div className="questions" id="questions" ref={areaRef}>
      <div className="question-progress">
        <span aria-live="polite">
          {t.question} {step + 1} / {total}
        </span>
        <span className="question-dots" aria-hidden="true">
          {Array.from({ length: total }, (_, i) => (
            <i key={i} className={i < step ? 'done' : i === step ? 'active' : ''} />
          ))}
        </span>
      </div>
      <div className="question-step" key={step}>
        <div className="field">
          <label htmlFor="answer">{question}</label>
          <textarea
            id="answer"
            name={'answer' + (step + 1)}
            ref={inputRef}
            placeholder={t.placeholder}
            value={value}
            required
            maxLength={5000}
            aria-describedby="answerError"
            aria-invalid={showError ? 'true' : undefined}
            onChange={(e) => onChange(e.target.value)}
          />
          <p id="answerError" className="question-error" role="alert" hidden={!showError}>
            {showError ? t.error : ''}
          </p>
        </div>
        {showConsent && (
          <label className="consent">
            <input type="checkbox" id="consent" checked={consentChecked} onChange={(e) => onConsent(e.target.checked)} />
            {t.consent}
          </label>
        )}
        <div className="step-actions">
          {step > 0 && (
            <button type="button" className="back-btn" onClick={onBack} disabled={sending}>
              ← {t.back}
            </button>
          )}
          <button
            type="button"
            className="submit"
            id="submit"
            onClick={onNext}
            disabled={sending}
            aria-busy={sending ? 'true' : undefined}
          >
            {last ? (sending ? t.sending : t.submit) : t.validate + ' →'}
          </button>
        </div>
        {sendError && (
          <p className="send-error" role="alert">
            {t[sendError] || t.sendError}
          </p>
        )}
      </div>
    </div>
  )
}
