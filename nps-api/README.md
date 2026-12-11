# nps-api — API et base de données NPS Eminence Group

Le projet est en PHP 8.1+, sans Composer. Il utilise MySQL en production, ou SQLite pour un test local. L'installation, HubSpot et le Dashboard Sales sont décrits dans le [README principal](../README.md).

## Fichiers

| Chemin | Contenu |
|---|---|
| `main.php` | Point d'entrée unique, qui reçoit toutes les routes `/api/*` |
| `.htaccess` | Réécriture vers `main.php` et blocage de `src/`, `sql/`, `tools/`, `storage/` et `config.php` |
| `config.example.php` | Modèle de configuration, à copier en `config.php` (non versionné) |
| `src/` | Classes : `Db`, `Http`, `RateLimit`, `Settings` (contenus et validation), `Survey` (questionnaire public), `Auth`, `Admin` (statistiques, liste, export), `HubSpot` |
| `sql/` | Schéma MySQL et schéma SQLite |
| `tools/install.php` | Crée les tables, le contenu V31, la campagne et le premier administrateur ; met à jour une base existante |
| `tools/migrate.php` | Met à jour la structure d'une base existante (colonnes des coordonnées, `answers_json` pour plus de 3 questions, `choices_json` et `choice_keys` pour le choix multiple). Sans SSH : fichiers de `sql/migrations/` |
| `tools/reset_password.php --id=1` | Génère un nouveau mot de passe pour un compte du back-office (aussi `--user=…` ou `--password=…`) ; ferme ses sessions |
| `tools/hubspot_setup.php` | Crée le groupe et les propriétés contact dans HubSpot |
| `tools/hubspot_resend.php` | Renvoie vers HubSpot les réponses en échec (tâche planifiée) ; `--include-disabled` envoie aussi celles reçues avant l'activation de HubSpot, `--dry-run` pour tester |
| `tools/hubspot_sign_contacts.php` | Remplit la signature des liens dans HubSpot (`--dry-run` pour tester) |
| `tools/sign_link.php <id> [fr\|en]` | Génère un lien de test, signé si besoin |

## Routes

Routes publiques, utilisées par le questionnaire :

- `GET  /api/survey/config` : textes, seuils, case témoignage et question à choix multiple (avec `positions` : sa place dans chaque catégorie). Ne renvoie aucune donnée client.
- `GET  /api/survey/status?id=…&sig=…` : état du lien, parmi `open`, `answered`, `closed` et `invalid`.
- `POST /api/survey/responses` : enregistre une réponse. Un second envoi du même contact sur la même campagne renvoie 409. Le champ `choices` contient les clés des options cochées (ex. `["data","ai"]`) ; une clé inconnue, ou aucune clé si la question est obligatoire, renvoie 422 `invalid_choices`.
- `GET  /api/health`

Routes du back-office (en-tête `Authorization: Bearer <jeton>`) :

- `POST /api/admin/login`, `POST /api/admin/logout`, `GET /api/admin/me`, `POST /api/admin/password`
- `GET /api/admin/stats`, `GET /api/admin/responses`, `GET /api/admin/responses/{id}`, `DELETE …/{id}` (admin), `POST …/{id}/resync`
- `GET /api/admin/export` : CSV en UTF-8, séparateur `;`, ouvrable dans Excel
- `GET|PUT /api/admin/settings` (admin), `GET|POST /api/admin/campaigns`, `PUT /api/admin/campaigns/{id}`
- `GET|POST /api/admin/users`, `PUT /api/admin/users/{id}`, `GET /api/admin/audit` (admin)

Routes du Dashboard Sales (en-tête `X-Api-Key`, lecture seule) :

- `GET /api/sales/responses?campaign=NPS-2026[&format=csv]`
- `GET /api/sales/stats?campaign=NPS-2026`

Les filtres des routes `stats`, `responses` et `export` sont : `campaign`, `segment` (`low`, `mid`, `high`), `scoreMin`, `scoreMax`, `language`, `from`, `to` (AAAA-MM-JJ), `sync`, `testimonial` et `q`.

## Sécurité

- Un contact ne peut répondre qu'une fois par campagne, ce que garantit un index unique dans la base.
- L'ID du lien doit être numérique.
- Le lien peut être signé en HMAC (`require_signature`).
- On peut vérifier que l'ID correspond bien à un contact HubSpot existant.
- Les envois sont limités par adresse IP. L'IP n'est jamais stockée en clair : seule une empreinte HMAC est conservée.
- Les mots de passe sont stockés avec `password_hash`. Les jetons sont hachés en SHA-256 et expirent.
- Un journal d'audit trace les exports, suppressions et changements de paramètres.
- L'export CSV neutralise les formules (`=`, `+`, `-`, `@`).
- Les erreurs détaillées ne s'affichent qu'en `env => development`.
