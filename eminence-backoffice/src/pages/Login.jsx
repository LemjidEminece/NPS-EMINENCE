import { useState } from 'react'
import { useAuth } from '../auth.jsx'

const BASE = import.meta.env.BASE_URL

export default function Login() {
  const { login } = useAuth()
  const [username, setUsername] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  async function submit(e) {
    e.preventDefault()
    setBusy(true)
    setError('')
    try {
      await login(username.trim(), password)
    } catch (err) {
      setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="login">
      <form onSubmit={submit}>
        <img src={BASE + 'logo.png'} alt="Eminence Group" />
        <div className="login-intro">
          <h1>Back-office NPS</h1>
          <p className="muted">Consultation et export des réponses clients.</p>
        </div>
        {error && <div className="alert error" role="alert">{error}</div>}
        <label className="field">
          <span>Identifiant</span>
          <input id="login-username" type="text" autoComplete="username" value={username} onChange={(e) => setUsername(e.target.value)} required />
        </label>
        <label className="field">
          <span>Mot de passe</span>
          <input id="login-password" type="password" autoComplete="current-password" value={password} onChange={(e) => setPassword(e.target.value)} required />
        </label>
        <button className="btn" type="submit" disabled={busy}>
          {busy ? 'Connexion…' : 'Se connecter'}
        </button>
      </form>
    </div>
  )
}
