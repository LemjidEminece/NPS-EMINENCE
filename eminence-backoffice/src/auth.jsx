import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import { api, setUnauthorizedHandler, tokenStore } from './api.js'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [session, setSession] = useState(null) // { user, hubspotEnabled, publicUrl, requireSignature }
  const [ready, setReady] = useState(false)

  const refresh = useCallback(async () => {
    if (!tokenStore.get()) {
      setSession(null)
      setReady(true)
      return
    }
    try {
      setSession(await api('/admin/me'))
    } catch {
      setSession(null)
    } finally {
      setReady(true)
    }
  }, [])

  useEffect(() => {
    setUnauthorizedHandler(() => setSession(null))
    refresh()
  }, [refresh])

  const login = useCallback(
    async (username, password) => {
      const r = await api('/admin/login', { method: 'POST', body: { username, password } })
      tokenStore.set(r.token)
      await refresh()
    },
    [refresh],
  )

  const logout = useCallback(async () => {
    try {
      await api('/admin/logout', { method: 'POST', body: {} })
    } catch {
      /* déjà déconnecté */
    }
    tokenStore.clear()
    setSession(null)
  }, [])

  const value = useMemo(
    () => ({ session, ready, login, logout, isAdmin: session?.user?.role === 'admin' }),
    [session, ready, login, logout],
  )
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

// eslint-disable-next-line react-refresh/only-export-components
export const useAuth = () => useContext(AuthContext)
