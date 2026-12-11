import { HashRouter, Navigate, NavLink, Route, Routes } from 'react-router-dom'
import { AuthProvider, useAuth } from './auth.jsx'
import Login from './pages/Login.jsx'
import Dashboard from './pages/Dashboard.jsx'
import Responses from './pages/Responses.jsx'
import SettingsPage from './pages/Settings.jsx'
import Campaigns from './pages/Campaigns.jsx'
import Users from './pages/Users.jsx'
import Account from './pages/Account.jsx'

const BASE = import.meta.env.BASE_URL

function Layout({ children }) {
  const { session, logout, isAdmin } = useAuth()
  const nav = [
    ['/', 'Tableau de bord'],
    ['/reponses', 'Réponses'],
    ['/campagnes', 'Campagnes'],
    // Réservé aux administrateurs : le compte « Lecture et export » ne voit pas les paramètres.
    ...(isAdmin ? [['/parametres', 'Paramètres du questionnaire'], ['/utilisateurs', 'Utilisateurs']] : []),
    ['/compte', 'Mon compte'],
  ]
  return (
    <div className="shell">
      <aside className="sidebar">
        <div className="sidebar-brand">
          <img src={BASE + 'logo.png'} alt="Eminence Group" />
          <span>NPS clients</span>
        </div>
        <nav>
          {nav.map(([to, label]) => (
            <NavLink key={to} to={to} end={to === '/'}>
              {label}
            </NavLink>
          ))}
        </nav>
        <div className="sidebar-user">
          <div>
            <strong>{session.user.displayName || session.user.username}</strong>
            <span>{session.user.role === 'admin' ? 'Administrateur' : 'Lecture et export'}</span>
          </div>
          <button type="button" className="link-btn" onClick={logout}>
            Se déconnecter
          </button>
        </div>
      </aside>
      <main className="content">{children}</main>
    </div>
  )
}

function Protected({ children }) {
  const { session, ready } = useAuth()
  if (!ready) return <div className="page-loading" role="status" aria-label="Chargement" />
  if (!session) return <Navigate to="/connexion" replace />
  return <Layout>{children}</Layout>
}

function AppRoutes() {
  const { session, ready } = useAuth()
  return (
    <Routes>
      <Route path="/connexion" element={ready && session ? <Navigate to="/" replace /> : <Login />} />
      <Route path="/" element={<Protected><Dashboard /></Protected>} />
      <Route path="/reponses" element={<Protected><Responses /></Protected>} />
      <Route path="/campagnes" element={<Protected><Campaigns /></Protected>} />
      <Route path="/parametres" element={<Protected><SettingsPage /></Protected>} />
      <Route path="/utilisateurs" element={<Protected><Users /></Protected>} />
      <Route path="/compte" element={<Protected><Account /></Protected>} />
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}

export default function App() {
  return (
    <AuthProvider>
      <HashRouter>
        <AppRoutes />
      </HashRouter>
    </AuthProvider>
  )
}
