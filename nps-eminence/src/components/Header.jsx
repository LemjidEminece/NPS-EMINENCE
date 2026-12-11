const BASE = import.meta.env.BASE_URL

const FLAGS = {
  fr: (
    <svg viewBox="0 0 18 18" width="18" height="18" xmlns="http://www.w3.org/2000/svg">
      <path fill="#16359b" d="M0 0h6v18H0z" />
      <path fill="#fff" d="M6 0h6v18H6z" />
      <path fill="#e23c48" d="M12 0h6v18h-6z" />
    </svg>
  ),
  en: (
    <svg viewBox="0 0 24 24" width="18" height="18" xmlns="http://www.w3.org/2000/svg">
      <rect width="24" height="24" fill="#17346d" />
      <path d="m0 0 24 24m0-24L0 24" stroke="#fff" strokeWidth="5" />
      <path d="m0 0 24 24m0-24L0 24" stroke="#c82a43" strokeWidth="2" />
      <path d="M12 0v24M0 12h24" stroke="#fff" strokeWidth="8" />
      <path d="M12 0v24M0 12h24" stroke="#c82a43" strokeWidth="4.5" />
    </svg>
  ),
}

const LANG_NAMES = { fr: 'FR — Français', en: 'EN — English' }

export default function Header({ lang, languages, tagline, onLanguage, languageLabel }) {
  return (
    <header>
      <div className="brand-left">
        <img className="logo" alt="Eminence Group" src={BASE + 'assets/logo.png'} />
        <span className="brand-divider" aria-hidden="true"></span>
        <div className="brand-tagline">{tagline}</div>
      </div>
      {languages.length > 1 && (
        <div className="header-right">
          <div className="language">
            <span className="lang-flag" aria-hidden="true">{FLAGS[lang]}</span>
            <span aria-hidden="true">{lang.toUpperCase()}</span>
            <span className="chevron" aria-hidden="true"></span>
            <select id="language" aria-label={languageLabel} value={lang} onChange={(e) => onLanguage(e.target.value)}>
              {languages.map((l) => (
                <option key={l} value={l}>
                  {LANG_NAMES[l] || l}
                </option>
              ))}
            </select>
          </div>
        </div>
      )}
    </header>
  )
}
