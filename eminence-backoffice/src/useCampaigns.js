import { useCallback, useEffect, useState } from 'react'
import { api } from './api.js'

/** Liste des campagnes et campagne sélectionnée par défaut (l'active, sinon la plus récente). */
export function useCampaigns() {
  const [campaigns, setCampaigns] = useState([])
  const [error, setError] = useState('')

  const reload = useCallback(async () => {
    try {
      setCampaigns(await api('/admin/campaigns'))
      setError('')
    } catch (e) {
      setError(e.message)
    }
  }, [])

  useEffect(() => {
    reload()
  }, [reload])

  const defaultId = (campaigns.find((c) => c.isActive) || campaigns[0])?.id ?? ''
  return { campaigns, defaultId, error, reload }
}
