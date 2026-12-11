import { useEffect, useRef } from 'react'

// Question à choix multiple posée en dernier (ex. « levier stratégique 2027 »), identique pour les 3 scénarios.
export default function ChoiceStep({
  t,
  lang,
  choice,
  step,
  total,
  selected,
  showError,
  onToggle,
  onBack,
  onNext,
  final,
  showConsent,
  consentChecked,
  onConsent,
  sending,
  sendError,
  focusToken,
}) {
  const areaRef = useRef(null)
  const firstRef = useRef(null)

  useEffect(() => {
    if (!focusToken) return
    firstRef.current?.focus({ preventScroll: true })
  }, [focusToken])

  useEffect(() => {
    requestAnimationFrame(() => {
      const area = areaRef.current
      if (!area) return
      const rect = area.getBoundingClientRect()
      if (rect.bottom > window.innerHeight - 16 || rect.top < 0) {
        area.scrollIntoView({ block: 'nearest', behavior: 'auto' })
      }
    })
  }, [])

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
      <div className="question-step choice-step">
        <fieldset className="choice-field" aria-describedby="choiceHint choiceError" aria-invalid={showError ? 'true' : undefined}>
          <legend className="choice-question">{choice.question[lang]}</legend>
          <p id="choiceHint" className="choice-hint">{t.choiceHint}</p>
          <div className="choice-options">
            {choice.options.map((o, i) => {
              const on = selected.includes(o.key)
              return (
                <label key={o.key} className={'choice-option' + (on ? ' is-on' : '')}>
                  <input
                    type="checkbox"
                    name="choices"
                    value={o.key}
                    checked={on}
                    ref={i === 0 ? firstRef : undefined}
                    onChange={() => onToggle(o.key)}
                    disabled={sending}
                  />
                  <span>{o[lang] || o.fr}</span>
                </label>
              )
            })}
          </div>
          <p id="choiceError" className="question-error" role="alert" hidden={!showError}>
            {showError ? t.choiceError : ''}
          </p>
        </fieldset>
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
          <button type="button" className="submit" id="submit" onClick={onNext} disabled={sending} aria-busy={sending ? 'true' : undefined}>
            {final ? (sending ? t.sending : t.submit) : t.validate + ' →'}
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
