# nps-eminence — questionnaire NPS client (FR/EN)

L'interface est en React 19 et Vite. Elle reprend fidèlement la page validée `eminence_nps_v31_motif.html` : le CSS (V30 + ajouts V31) est dans `src/v30.css`, et la police Montserrat est hébergée localement.

## Lien envoyé par HubSpot

```
https://nps.eminence-group.com/?id={{ contact.hs_object_id }}&lang=fr
```

| Paramètre | Rôle |
|---|---|
| `id` | ID du contact HubSpot, obligatoire |
| `lang` | Langue d'affichage, `fr` ou `en`, modifiable dans la page |
| `sig` | Signature du lien, si l'API l'exige (`require_signature`) |
| `c` | Code de campagne, facultatif ; par défaut la campagne active |
| `preview=1` | Aperçu sans ID : rien n'est enregistré |

## Comportement

- Note de 0 à 10. Les questions dépendent de la note, mais la catégorie n'est jamais affichée.
- Les questions arrivent une par une : « Valider » passe à la suivante et « Précédent » revient en arrière.
- Une question à choix multiple (leviers stratégiques 2027, plusieurs réponses possibles, au moins une demandée), commune aux 3 catégories, s'insère parmi les questions ouvertes à la place réglée dans Paramètres pour chaque catégorie (`choice.positions`, en dernier par défaut). La dernière étape, quelle qu'elle soit, porte la case témoignage (8–10) et le bouton « Envoyer » / « Submit ».
- Le nombre de questions par catégorie (1 à 10) et leur ordre viennent des Paramètres.
- Si l'API ne répond pas dans les 20 secondes, un message d'erreur s'affiche et les réponses sont conservées.
- Si la note change, les questions de la nouvelle catégorie repartent de zéro.
- Si l'envoi échoue, un message s'affiche et les réponses sont conservées pour réessayer.
- Les textes viennent de l'API, donc du back-office → Paramètres. `src/defaultContent.js` sert de secours si l'API est indisponible.

## Commandes

```
npm install
npm run dev      # http://localhost:5173/?id=123&lang=fr  — /api est redirigé vers VITE_DEV_API_PROXY
npm run build    # dist/ à déposer dans le dossier choisi (chemins relatifs), avec l'API dans api/ à côté
npm run lint
```

Variables `.env` : `VITE_API_URL` (par défaut `api`, relatif), `VITE_BASE` (par défaut `./`), `VITE_DEV_API_PROXY`.
