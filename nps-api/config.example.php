<?php
/**
 * Eminence Group — NPS API : configuration technique.
 *
 * Copier ce fichier en config.php et le remplir. config.php ne doit JAMAIS être versionné
 * ni déposé dans un dossier public sans la protection .htaccess fournie.
 *
 * Les contenus du questionnaire (textes FR/EN, questions, seuils, case témoignage)
 * ne sont pas ici : ils se modifient dans le back-office, page « Paramètres ».
 */
return [
    // 'production' masque le détail des erreurs ; 'development' les affiche dans les réponses JSON.
    'env' => 'production',

    // Fuseau utilisé pour l'affichage et les exports (les dates sont stockées en UTC).
    'timezone' => 'Europe/Zurich',

    'db' => [
        // 'mysql' en production (Infomaniak), 'sqlite' pour un test local sans serveur MySQL.
        'driver'      => 'mysql',
        'host'        => 'xxxx.myd.infomaniak.com',
        'port'        => 3306,
        'name'        => 'xxxx_nps',
        'user'        => 'xxxx_nps',
        'pass'        => '',
        'sqlite_path' => __DIR__ . '/storage/nps.sqlite',
    ],

    // Origines (schéma + domaine, sans chemin) autorisées à appeler l'API. Pas de « * ».
    // Inutile si le questionnaire, le back-office et l'API sont sur le même domaine.
    'cors_origins' => [
        'https://nps.eminence-group.com',
    ],

    // Secret aléatoire de 64 caractères minimum : signature des liens et empreinte des IP.
    // Générer avec : php -r "echo bin2hex(random_bytes(32));"
    'app_secret' => 'CHANGE_ME',

    'survey' => [
        // URL publique du questionnaire, utilisée pour construire les liens d'exemple.
        'public_url'               => 'https://nps.eminence-group.com/',
        // true : le lien doit contenir &sig=… (voir tools/sign_link.php et README « Sécuriser les liens »).
        'require_signature'        => false,
        // true : l'ID reçu doit correspondre à un contact HubSpot existant (si HubSpot est activé).
        'verify_contact_in_hubspot'=> true,
        // Autorise ?preview=1 : le questionnaire s'affiche sans ID et n'enregistre rien.
        'allow_preview'            => true,
        'max_answer_length'        => 5000,
        // Envois maximum par adresse IP et par heure.
        'rate_limit_per_hour'      => 30,
    ],

    'admin' => [
        'token_ttl_hours'    => 12,
        // Tentatives de connexion par IP et par quart d'heure.
        'login_max_attempts' => 8,
    ],

    'hubspot' => [
        'enabled'      => false,
        // Jeton d'une « Private App » HubSpot. Scopes : crm.objects.contacts.read,
        // crm.objects.contacts.write, crm.schemas.contacts.read, crm.schemas.contacts.write.
        'access_token' => '',
        // ID du portail HubSpot : sert à construire le lien vers la fiche dans le back-office.
        'portal_id'    => '',
        // Région du portail pour le lien vers la fiche : 'app' (US) ou 'app-eu1' (UE).
        'app_host'     => 'app-eu1.hubspot.com',
        // Ajoute une note sur la timeline du contact avec la note et les réponses.
        'create_note'  => true,
        'timeout'      => 8,
        // Groupe de propriétés créé par tools/hubspot_setup.php.
        'property_group'       => 'nps_eminence',
        'property_group_label' => 'NPS Eminence',
        // Noms internes des propriétés contact écrites à chaque réponse. Mettre null pour ne pas écrire un champ.
        'properties' => [
            'score'        => 'nps_score',
            'segment'      => 'nps_segment',
            'language'     => 'nps_language',
            'answer_1'     => 'nps_answer_1',
            'answer_2'     => 'nps_answer_2',
            'answer_3'     => 'nps_answer_3',
            // Toutes les questions et réponses (utile au-delà de 3 questions).
            'answers_all'  => 'nps_answers_all',
            // Question à choix multiple (ex. leviers stratégiques 2027), libellés séparés par « ; ».
            'choices'      => 'nps_choices',
            'testimonial'  => 'nps_testimonial_contact',
            'submitted_at' => 'nps_submitted_at',
            'campaign'     => 'nps_campaign',
            'response_id'  => 'nps_response_id',
        ],
        // Propriété contact qui reçoit la signature du lien (si survey.require_signature = true).
        // Remplie par : php tools/hubspot_sign_contacts.php
        'signature_property' => 'nps_link_signature',
    ],

    // Accès lecture seule pour le Dashboard Sales (Power BI, Looker Studio, Excel…).
    // En-tête : X-Api-Key: <clé>. Laisser vide pour désactiver.
    'sales_api' => [
        'keys' => [],
    ],
];
