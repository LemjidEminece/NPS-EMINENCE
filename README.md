# NPS Eminence Group — campagne 2026

L'ensemble comprend trois briques, toutes dans ce dossier :

| Dossier | Rôle | Techno |
|---|---|---|
| [nps-eminence/](nps-eminence/) | Questionnaire client (FR/EN), ouvert depuis le lien de l'email HubSpot | React 19 + Vite |
| [eminence-backoffice/](eminence-backoffice/) | Back-office remis au client : tableau de bord, réponses, export CSV, paramètres, campagnes, comptes | React 19 + Vite |
| [nps-api/](nps-api/) | API + base de données NPS + synchronisation HubSpot + accès Dashboard Sales | PHP 8.1+ (sans Composer), MySQL |

Le design du questionnaire reprend la page validée par le client, `eminence_nps_v31_motif.html` (couleurs, motif, typographie Montserrat, mise en page).

---

## 1. Parcours client

1. HubSpot envoie l'email de la campagne. Chaque lien contient l'ID du contact :
   `https://nps.eminence-group.com/?id={{ contact.hs_object_id }}&lang=fr`
2. Le client choisit une note de 0 à 10. Les questions qui suivent dépendent de la note :
   - 0–5 : 3 questions ;
   - 6–7 : 2 questions ;
   - 8–10 : 3 questions.
   Pour les 3 catégories, une **question à choix multiple** s'ajoute : « Sur quel levier stratégique envisagez-vous d'investir en 2027 ? » (Data, Stratégie digitale, Acquisition, Web, CRM, Transformation digitale, IA). **Sa place se règle pour chaque catégorie** (en dernier par défaut). Pour les 8–10, la case « témoignage » est sur la dernière étape.
   **Aucune catégorie n'est affichée au client.**
3. Les questions s'affichent **une par une**. « Valider » fait passer à la suivante et « Précédent » permet de revenir en arrière.
4. La dernière étape porte le bouton « Envoyer » / « Submit ».
   L'étape « Vos coordonnées » (Nom, Prénom, Email) a été **retirée** à la demande du client : elle n'apparaît plus, même si d'anciens paramètres l'avaient activée.
5. Le client peut changer de langue FR/EN à tout moment sans perdre ses réponses.
6. Après l'envoi, la réponse est enregistrée dans la base NPS, puis écrite sur la fiche du contact dans HubSpot (propriétés et note).
7. Un même contact ne peut répondre qu'**une fois par campagne**. S'il rouvre le lien, il voit « Vous avez déjà répondu ».
8. Le client ne voit jamais les réponses des autres. L'API publique sait seulement :
   - lire les textes du questionnaire ;
   - dire si le lien est valide ou si ce contact a déjà répondu ;
   - enregistrer une réponse.

Écrans prévus : questionnaire, merci, déjà répondu, lien invalide, campagne fermée, et aperçu (`?preview=1`, aucun enregistrement).

## 2. Tout est paramétrable

| Quoi | Où |
|---|---|
| Textes FR/EN : question initiale, questions par catégorie, boutons, messages, pied de page | Back-office → **Paramètres** (admin uniquement) |
| Questions par catégorie : ajout, suppression et **ordre** (1 à 10 par catégorie), et seuils des catégories (par défaut 0–5 / 6–7 / 8–10) | Back-office → **Paramètres** |
| Question à choix multiple : sa **place dans chaque catégorie** (↑ ↓ parmi les questions de Détracteur, Neutre, Sponsor), affichée ou non, réponse obligatoire ou non, nom court, question FR/EN, options FR/EN (2 à 15) et leur ordre | Back-office → **Paramètres** |
| Case témoignage : activée ou non, sens et texte FR/EN | Back-office → **Paramètres** |
| Langues proposées et langue par défaut | Back-office → **Paramètres** |
| Campagne active, dates d'ouverture et de fermeture, nombre d'invités (pour le taux de réponse) | Back-office → **Campagnes** |
| Comptes du back-office : rôle `admin` (tout) ou `viewer` (consultation et export) | Back-office → **Utilisateurs** |
| Base de données, HubSpot, sécurité des liens, clés du Dashboard Sales, CORS | `nps-api/config.php` |

Chaque réponse garde une copie des questions exactement telles qu'elles ont été affichées, avec la version du contenu. Modifier les textes plus tard ne fausse donc pas l'historique.

### À trancher : le sens de la case témoignage

Le brief et la page V30 ne disent pas la même chose :

- **page V30 validée** : « Je **refuse** qu'Eminence Group me contacte… ». Le client coche pour refuser ;
- **brief contenu** : « J'**accepte** qu'Eminence Group me contacte… ». Le client coche pour accepter.

Le mode V30 (*refuse*) est actif par défaut, pour respecter la page validée. Pour passer à la version du brief, aller dans **Paramètres → Case témoignage**, choisir le sens « Accord », cliquer sur « Appliquer le texte prévu pour ce sens », puis enregistrer.

Dans les exports et dans HubSpot, la valeur est toujours explicite : `refused`, `not_refused`, `accepted` ou `not_accepted`.

### À noter : le calcul du NPS

Le tableau de bord affiche deux chiffres :

- le **NPS métier**, calculé avec les seuils du brief : sponsors 8–10 et détracteurs 0–5 ;
- le **NPS standard** du marché : promoteurs 9–10 et détracteurs 0–6.

Les deux sont affichés pour éviter toute confusion lors des comparaisons.

## 3. Installation en production (Infomaniak, hébergement web PHP + MySQL)

Les trois briques se déposent **dans un même dossier**, au choix : à la racine d'un sous-domaine (`nps.eminence-group.com`) ou dans un sous-dossier, par exemple `https://eminence-group.ch/nps-eminence/`. Les builds utilisent des chemins relatifs, il n'y a donc rien à recompiler selon l'emplacement.

```
nps-eminence/           ← contenu de nps-eminence\dist\ (index.html + assets/)
nps-eminence/admin/     ← contenu de eminence-backoffice\dist\
nps-eminence/api/       ← contenu de nps-api\ (avec son .htaccess)
```

Le questionnaire appelle `api/`, et le back-office appelle `../api/`. Ces trois dossiers doivent donc rester côte à côte.

1. **Base de données.** Créer une base MySQL et son utilisateur dans le Manager Infomaniak.
2. **API**
   - Déposer le contenu de `nps-api/` dans `api/`, sans `config.php` ni `storage/nps.sqlite` du poste local.
   - Copier `config.example.php` en `config.php`, puis le remplir : `db`, `app_secret`, `survey.public_url`, `hubspot`, `sales_api`.
   - Installer en SSH :
     ```
     php tools/install.php --admin=prenom.nom --password='MotDePasseLong' --campaign=NPS-2026 --campaign-name="NPS 2026"
     ```
     Cette commande crée les tables, charge le contenu V31 et la campagne, met à jour une base existante, et crée le premier administrateur.
   - Sans SSH : importer `sql/schema.mysql.sql` dans phpMyAdmin, puis lancer `tools/install.php` une fois depuis la console PHP d'Infomaniak.
   - **Base créée avant la V31** (sans les colonnes des coordonnées) : lancer `php tools/migrate.php`, ou importer `sql/migrations/2026-12-v31-coordonnees.mysql.sql` dans phpMyAdmin. Le script peut être relancé sans risque. Le fichier SQL, lui, ne doit être importé qu'une fois.
   - **Mise à jour d'une base existante** : `php tools/migrate.php` ajoute toutes les colonnes manquantes. Sans SSH, importer une seule fois chacun des fichiers de `sql/migrations/` pas encore importés : `2026-12-questions-illimitees.mysql.sql` (plus de 3 questions), puis `2026-12-choix-multiple.mysql.sql` (question à choix multiple).
   - Vérifier : `https://…/api/health` doit répondre `{"status":"ok"}`, et `https://…/api/config.php` doit répondre **403**.
3. **Questionnaire**
   - Dans `nps-eminence/`, lancer `npm ci` puis `npm run build`.
   - Déposer le contenu de `dist/` dans le dossier choisi, par exemple `nps-eminence/`. Le `.env` par défaut (`VITE_API_URL=api`, `VITE_BASE=./`) fonctionne partout.
4. **Back-office**
   - Dans `eminence-backoffice/`, lancer `npm ci` puis `npm run build`.
   - Déposer le contenu de `dist/` dans `admin/`, à côté du questionnaire (`.env` par défaut : `VITE_API_URL=../api`, `VITE_BASE=./`).
5. **Tâche planifiée** (Manager → Tâches planifiées, toutes les 15 min) : `php /chemin/api/tools/hubspot_resend.php`.
   Elle renvoie vers HubSpot les réponses dont l'envoi a échoué. La base reste la source de vérité, donc aucune réponse n'est perdue si HubSpot est indisponible.
6. **HTTPS** obligatoire (Let's Encrypt dans le Manager).

> ⚠️ Ne jamais déployer le dossier `_archive-template-mcdo/`. Il contient l'ancien gabarit McDo, avec des identifiants de base de données en clair. Il est conservé uniquement pour mémoire et peut être supprimé.

## 4. HubSpot

1. Dans HubSpot, ouvrir **Paramètres → Intégrations → Applications privées** et créer une application avec ces scopes :
   - `crm.objects.contacts.read`
   - `crm.objects.contacts.write`
   - `crm.schemas.contacts.read`
   - `crm.schemas.contacts.write`
2. Mettre le jeton dans `config.php` (`hubspot.access_token`, `enabled => true`, `portal_id`).
3. Lancer `php tools/hubspot_setup.php`. Il crée le groupe « NPS Eminence » et les propriétés contact :
   - note, catégorie, langue, réponses 1 à 3, et « Questions et réponses » qui contient toutes les questions quel que soit leur nombre, choix multiple compris ;
   - « Choix multiple (leviers) » (`nps_choices`), avec les libellés cochés ;
   - choix témoignage, date, campagne, ID de réponse.

   Les propriétés « Nom / Prénom / Email saisi » et `last_nps_score` ne sont plus écrites, à la demande du client. Si HubSpot refuse une propriété (absente ou mal typée), la réponse est quand même écrite sans elle, et le back-office l'indique dans le statut HubSpot.

   Après une mise à jour qui ajoute des propriétés (par exemple le choix multiple), relancer `php tools/hubspot_setup.php` : il ne crée que celles qui manquent.
4. Dans l'email marketing, insérer le lien (bouton ou texte) :
   `https://nps.eminence-group.com/?id={{ contact.hs_object_id }}&lang=fr`
   Prévoir un email EN avec `&lang=en`, ou utiliser un token de langue. Le back-office (**Paramètres**) affiche le modèle de lien prêt à copier.
5. Optionnel, pour empêcher qu'un client modifie l'ID dans l'URL et réponde pour un autre :
   - mettre `survey.require_signature => true` ;
   - lancer `php tools/hubspot_sign_contacts.php` (tester d'abord avec `--dry-run`), qui remplit la propriété `nps_link_signature` de chaque contact ;
   - ajouter `&sig={{ contact.nps_link_signature }}` au lien.

   Pour générer un lien signé de test : `php tools/sign_link.php 123456 fr`.

À chaque réponse, la fiche contact est mise à jour, et une note datée contenant la note et les réponses est ajoutée à sa timeline (option `create_note`).

### Protection anti-robot (Google reCAPTCHA v3)

Invisible pour le client : aucune case à cocher. Google attribue un score à chaque envoi (0 = robot, 1 = humain) et l'API refuse les réponses sous le score minimum. Désactivée par défaut, elle se règle dans le back-office : **Paramètres → Protection anti-robot**.

1. Créer les clés sur <https://www.google.com/recaptcha/admin/create> : type **« Basé sur les scores (v3) »**, domaine `eminence-group.ch` (ajouter `localhost` pour tester en local).
2. Dans le back-office, coller la **clé de site** et la **clé secrète**, puis **Enregistrer la protection**.
3. Cliquer sur **Tester les clés enregistrées** : le back-office demande un jeton à Google et l'API le vérifie (score et domaine affichés).
4. Cocher **Activer la protection** et enregistrer.

Fonctionnement :

- La clé secrète est **chiffrée en base** avec `app_secret` et n'est jamais renvoyée au navigateur. Si `app_secret` change, il faut la ressaisir.
- Seule la clé de site (publique) est envoyée au questionnaire, qui charge reCAPTCHA et joint un jeton (action `nps_submit`) à la réponse.
- Refus (jeton absent, invalide, autre action, score trop bas) : HTTP 403 `captcha_failed`. Le client voit le texte « Erreur de la protection anti-robot » (modifiable dans les textes) et garde ses réponses.
- Si Google est injoignable, la réponse est acceptée et l'incident est noté dans le journal PHP : les vrais clients ne sont pas bloqués, et le plafond d'envois par IP reste actif.
- Le badge reCAPTCHA est masqué. Google l'autorise à condition d'afficher sa mention, présente en bas du questionnaire.
- reCAPTCHA transmet des données de navigation à Google : à mentionner dans la politique de confidentialité.

## 5. Dashboard Sales

Deux options, cumulables :

- **Dans HubSpot.** Les propriétés `nps_*` sont des propriétés contact standard. On peut s'en servir pour des rapports, des listes (par exemple « détracteurs 2026 »), des workflows d'alerte au propriétaire du contact et des tableaux de bord HubSpot.
- **Par l'API de lecture**, pour Power BI, Looker Studio ou Excel. Les appels se font avec l'en-tête `X-Api-Key` et une clé définie dans `sales_api.keys` :
  - `GET /api/sales/responses?campaign=NPS-2026` : réponses en JSON. Avec `&format=csv`, export CSV.
  - `GET /api/sales/stats?campaign=NPS-2026` : NPS, répartition, taux de réponse.

## 6. Back-office

Il est accessible sur `…/admin/` (ex. `https://eminence-group.ch/nps-eminence/admin/`) après connexion. Les sessions durent 12 h, les tentatives de connexion sont limitées, et un journal d'audit trace les exports, suppressions et modifications.

- **Tableau de bord** : nombre de réponses, taux de réponse, note moyenne, NPS métier et standard, histogramme 0–10, répartition par catégorie, graphique des réponses au choix multiple (cliquer sur une barre ouvre les réponses correspondantes), derniers détracteurs, suivi HubSpot.
- **Réponses** :
  - filtres par campagne, catégorie, note, langue, dates, statut HubSpot, témoignage, option du choix multiple, et recherche par nom, email, société ou ID ;
  - fiche détaillée avec un lien vers la fiche HubSpot ;
  - renvoi vers HubSpot ;
  - suppression (admin) ;
  - **export CSV**, ouvrable directement dans Excel, avec une colonne pour le choix multiple.
- **Campagnes**, **Paramètres**, **Utilisateurs** (admin), **Mon compte** (changement de mot de passe).

## 7. Développement local

Prérequis : Node 20+ et PHP 8.1+ avec `pdo_sqlite` (ou `pdo_mysql`), `curl` et `mbstring`.

```
cd nps-api
copy config.example.php config.php      # puis 'env' => 'development', driver 'sqlite', cors localhost:5173 et localhost:5174
php tools/install.php --admin=admin.local --password='UnMotDePasseLong'
php -S localhost:8080 main.php
```

```
cd nps-eminence && npm install && npm run dev            # http://localhost:5173/?id=123&lang=fr  (ou ?preview=1)
cd eminence-backoffice && npm install && npm run dev     # http://localhost:5174/
```

Le fichier `.env` de chaque front contient `VITE_DEV_API_PROXY=http://localhost:8080`, qui redirige `/api` vers PHP.

> **Antivirus sur le poste de développement.** Sur le poste où ce projet a été construit, l'antivirus (Avast) supprimait le fichier PHP lancé par `php -S` quelques secondes après les premières requêtes, puis bloquait ce nom de fichier. C'est pour cela que le point d'entrée s'appelle `main.php`. Pour travailler en local, ajouter une exclusion Avast pour le dossier du projet et pour `php.exe`. Ce problème ne concerne pas l'hébergement Infomaniak.

## 8. Ce qui a été vérifié

- **API.** Une recette automatique de 98 contrôles est passée sur SQLite. Elle couvre :
  - les catégories et leurs bornes, les doublons, la validation et les liens invalides ;
  - les rôles admin et viewer, les paramètres, les campagnes et l'export CSV ;
  - l'API Sales et le journal d'audit ;
  - l'étape « Vos coordonnées » retirée : impossible de la réactiver, envoi sans coordonnées accepté, pas de colonnes « saisies » dans l'export, migration d'une base créée avant la V31 ;
  - plus de 3 questions et leur ordre ;
  - le choix multiple : place par catégorie (1re, 2e, en dernier, valeur hors limites ramenée en dernier), ordre conservé dans le détail des réponses, options inconnues refusées, au moins une option obligatoire, doublons retirés, statistiques, filtre et colonne d'export.

  L'échec HubSpot a aussi été testé : la réponse est conservée, son statut passe à `error` et le script de reprise fonctionne.
- **Questionnaire dans le navigateur** :
  - parcours complet jusqu'à « Merci », questions une par une, message d'erreur si le champ est vide ;
  - changement de langue sans perte des réponses, erreur réseau sans perte des réponses ;
  - écrans « déjà répondu », « lien invalide » et « aperçu » ;
  - affichage mobile ;
  - choix multiple en FR et EN : placé en 2e position pour les détracteurs depuis le back-office, puis parcours jusqu'à « Merci » dans cet ordre ; « Question n / n », options cochées, message si rien n'est coché, case témoignage sur cette étape pour les 8–10.
- **Pas encore vérifié** :
  - le back-office dans le navigateur. Le build et le lint passent et ses API sont couvertes par la recette, mais l'antivirus coupait le serveur PHP local ;
  - MySQL réel ;
  - HubSpot réel, qui demande le jeton de l'application privée.

  Ces points sont à valider sur l'environnement Infomaniak de recette avant l'envoi du 15 décembre 2026.
