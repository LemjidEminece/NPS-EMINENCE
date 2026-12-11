# eminence-backoffice — back-office NPS (remis au client)

Interface React 19 et Vite, servie dans le dossier `admin/` à côté du questionnaire, pour consulter et exporter les réponses enregistrées dans la base NPS et pour régler le questionnaire.

## Pages

| Page | Rôle requis | Contenu |
|---|---|---|
| Tableau de bord | viewer | Réponses, taux de réponse, note moyenne, NPS métier et standard, histogramme 0–10, catégories, graphique du choix multiple, derniers détracteurs, suivi HubSpot, réponses par jour |
| Réponses | viewer | Filtres (dont l'option du choix multiple), recherche, détail des questions et réponses, lien vers la fiche HubSpot, renvoi vers HubSpot, **export CSV** ; suppression réservée à l'admin |
| Campagnes | viewer (modification : admin) | Code, nom, dates, nombre d'invités, campagne active |
| Paramètres | admin (masqué pour le compte « Lecture et export ») | Modèle de lien HubSpot, seuils, langues, case témoignage, question à choix multiple (question et options FR/EN, ordre, obligatoire ou non), questions par catégorie (FR/EN, 1 à 10, ajout / retrait / ↑↓ pour l'ordre, la question à choix multiple comprise : sa place se règle dans chaque catégorie), tous les textes de l'interface |
| Utilisateurs | admin | Comptes, rôles, activation, journal d'audit |
| Mon compte | viewer | Changement de mot de passe |

Le premier administrateur est créé par `php tools/install.php --admin=… --password=…` (voir `nps-api`).

## Commandes

```
npm install
npm run dev      # http://localhost:5174/  — /api est redirigé vers VITE_DEV_API_PROXY
npm run build    # dist/ à déposer dans admin/, l'API étant dans ../api/
npm run lint
```

Variables `.env` : `VITE_API_URL` (par défaut `../api`, relatif), `VITE_BASE` (par défaut `./`), `VITE_DEV_API_PROXY`.

Le jeton de session est gardé dans `sessionStorage`. Il disparaît à la fermeture de l'onglet et expire au bout de 12 h côté serveur.
