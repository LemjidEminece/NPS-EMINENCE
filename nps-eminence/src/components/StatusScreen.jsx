export function CheckIcon() {
  return (
    <svg className="thanks-check" viewBox="0 0 80 80" width="80" height="80" fill="none" aria-hidden="true">
      <path d="M13 42 L32 61 L70 23" stroke="#4F46F0" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  )
}

// Écrans de fin : remerciement, déjà répondu, lien invalide, campagne close.
export default function StatusScreen({ id, title, text, check }) {
  return (
    <section id={id} className={id === 'thanks' ? undefined : 'status-screen'} aria-live="polite">
      {check && <CheckIcon />}
      <h2>{title}</h2>
      <p>
        <span>{text}</span>
      </p>
    </section>
  )
}
