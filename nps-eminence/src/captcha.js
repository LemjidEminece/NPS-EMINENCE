// Google reCAPTCHA v3 (invisible) : chargé seulement si la protection est activée dans le back-office.
// Le script est chargé dès l'ouverture du questionnaire (Google s'appuie sur le comportement de la page),
// et un jeton est demandé au moment de l'envoi.

let loading = null

export function loadCaptcha(siteKey) {
  if (!siteKey) return Promise.reject(new Error('no site key'))
  if (loading) return loading
  loading = new Promise((resolve, reject) => {
    const s = document.createElement('script')
    s.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(siteKey)
    s.async = true
    s.defer = true
    s.onload = () => window.grecaptcha.ready(() => resolve(window.grecaptcha))
    s.onerror = () => {
      loading = null // bloqueur de publicité, réseau… : nouvel essai possible au prochain envoi
      reject(new Error('reCAPTCHA script blocked'))
    }
    document.head.appendChild(s)
  })
  return loading
}

/** Jeton à joindre à la réponse ; rejette si reCAPTCHA est bloqué ou ne répond pas. */
export async function captchaToken(siteKey, action) {
  const g = await loadCaptcha(siteKey)
  return Promise.race([
    g.execute(siteKey, { action }),
    new Promise((_, reject) => setTimeout(() => reject(new Error('reCAPTCHA timeout')), 10000)),
  ])
}
