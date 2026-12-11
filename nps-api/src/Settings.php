<?php
declare(strict_types=1);

/**
 * Contenu du questionnaire, modifiable depuis le back-office.
 * Les valeurs par défaut reprennent mot pour mot la maquette V31 validée.
 */
final class Settings
{
    public const SEGMENTS = ['low', 'mid', 'high'];

    /** Nombre maximal de questions par catégorie. */
    public const MAX_QUESTIONS = 10;

    /** Clés de texte obligatoires dans chaque langue. */
    public const TEXT_KEYS = [
        'title', 'tagline', 'kicker', 'initial', 'lowLabel', 'highLabel', 'placeholder', 'validate', 'submit',
        'back', 'question', 'error', 'consent', 'thanksTitle', 'thanksText', 'sending', 'sendError',
        'alreadyTitle', 'alreadyText', 'invalidTitle', 'invalidText', 'closedTitle', 'closedText',
        'previewNotice', 'footerAddress1', 'footerAddress2', 'footerPhone', 'footerCopy',
        // V31 — étape « Vos coordonnées ».
        'identityTitle', 'lastNameLabel', 'firstNameLabel', 'emailLabel', 'requiredError', 'emailError',
        // Question à choix multiple (fin du questionnaire).
        'choiceHint', 'choiceError',
        // Protection anti-robot (reCAPTCHA) : envoi refusé.
        'captchaError',
    ];

    /** Nombre maximal d'options pour la question à choix multiple. */
    public const MAX_OPTIONS = 15;

    /** Textes de la case témoignage selon le mode : ceux de la V30 (refus) et ceux du brief (accord). */
    public const CONSENT_PRESETS = [
        'refuse' => [
            'fr' => "Je refuse qu'Eminence Group me contacte afin que nous examinions et validions ensemble un témoignage avant sa publication.",
            'en' => 'I disagree that Eminence Group may contact me to review and approve a testimonial together before publication.',
        ],
        'accept' => [
            'fr' => "J'accepte qu'Eminence Group me contacte afin que nous examinions et validions ensemble un témoignage avant sa publication.",
            'en' => 'I agree that Eminence Group may contact me to review and approve a testimonial together before publication.',
        ],
    ];

    public static function defaults(): array
    {
        return [
            'version'          => '2026-v31',
            'default_language' => 'fr',
            'languages'        => ['fr', 'en'],
            'thresholds'       => ['detractor_max' => 5, 'neutral_max' => 7],
            'consent'          => ['enabled' => true, 'mode' => 'refuse'],
            // Étape finale « Vos coordonnées » (nom, prénom, email obligatoires).
            'identity'         => ['enabled' => false],
            // Question à choix multiple posée en dernier, identique pour les 3 scénarios.
            'choice'           => self::defaultChoice(),
            'texts' => [
                'fr' => [
                    'title'          => 'Eminence Group — Votre avis compte',
                    'tagline'        => 'The intelligence that transforms',
                    'kicker'         => 'Votre expérience, notre priorité',
                    'initial'        => 'Sur une échelle de 0 à 10, quelle est la probabilité que vous recommandiez Eminence Group à un collègue ou à un partenaire, au regard de votre expérience en 2026 ?',
                    'lowLabel'       => '0 = Pas du tout probable',
                    'highLabel'      => '10 = Tout à fait probable',
                    'placeholder'    => 'Votre réponse…',
                    'validate'       => 'Valider',
                    'submit'         => 'Envoyer',
                    'back'           => 'Précédent',
                    'question'       => 'Question',
                    'error'          => 'Merci de renseigner votre réponse avant de continuer.',
                    'consent'        => self::CONSENT_PRESETS['refuse']['fr'],
                    'thanksTitle'    => 'Merci pour votre retour.',
                    'thanksText'     => 'Votre avis nous aide à améliorer notre accompagnement.',
                    'sending'        => 'Envoi en cours…',
                    'sendError'      => "Votre réponse n'a pas pu être enregistrée. Vérifiez votre connexion puis cliquez à nouveau sur Envoyer.",
                    'captchaError'   => "La vérification anti-robot n'a pas abouti. Désactivez un éventuel bloqueur de publicité, rechargez la page puis cliquez à nouveau sur Envoyer.",
                    'alreadyTitle'   => 'Vous avez déjà répondu.',
                    'alreadyText'    => 'Votre avis a bien été enregistré. Merci pour le temps que vous nous avez accordé.',
                    'invalidTitle'   => 'Ce lien n’est pas valide.',
                    'invalidText'    => 'Utilisez le lien personnel reçu par email. Si le problème persiste, contactez votre interlocuteur Eminence Group.',
                    'closedTitle'    => 'Cette enquête est terminée.',
                    'closedText'     => 'Merci de votre intérêt. Les réponses ne sont plus acceptées pour cette campagne.',
                    'previewNotice'  => 'Mode aperçu : aucune réponse ne sera enregistrée.',
                    'footerAddress1' => 'Rue du Grand-Pré 64/66',
                    'footerAddress2' => '1202 Genève',
                    'footerPhone'    => '+41 22 731 10 76',
                    'footerCopy'     => '2026 Eminence-group . All rights reserved',
                    'identityTitle'  => 'Vos coordonnées',
                    'lastNameLabel'  => 'Nom',
                    'firstNameLabel' => 'Prénom',
                    'emailLabel'     => 'Email',
                    'requiredError'  => 'Merci de renseigner ce champ.',
                    'emailError'     => 'Merci de saisir une adresse email valide.',
                    'choiceHint'     => 'Plusieurs réponses possibles.',
                    'choiceError'    => 'Merci de sélectionner au moins une réponse.',
                    'questions' => [
                        'low' => [
                            'Quel aspect de notre accompagnement a le moins bien répondu à vos attentes ?',
                            'Pouvez-vous décrire une situation concrète et ses conséquences pour votre équipe/entreprise ?',
                            'Quel changement devrions-nous mettre en place en priorité ?',
                        ],
                        'mid' => [
                            'Qu’appréciez-vous déjà dans notre collaboration et souhaitez-vous que nous conservions ?',
                            'Quelle amélioration concrète vous donnerait davantage envie de nous recommander ?',
                        ],
                        'high' => [
                            'Si vous deviez décrire votre expérience avec Eminence Group à un collègue, que lui diriez-vous ?',
                            'Quel projet, résultat ou moment de notre collaboration illustre le mieux votre expérience ?',
                            'Que devrions-nous continuer à faire ou faire évoluer pour vous accompagner au mieux dans le futur ?',
                        ],
                    ],
                ],
                'en' => [
                    'title'          => 'Eminence Group — Your feedback matters',
                    'tagline'        => 'The intelligence that transforms',
                    'kicker'         => 'Your experience, our priority',
                    'initial'        => 'Based on your experience in 2026, how likely are you to recommend Eminence Group to a colleague or business partner?',
                    'lowLabel'       => '0 = Not at all likely',
                    'highLabel'      => '10 = Extremely likely',
                    'placeholder'    => 'Your answer…',
                    'validate'       => 'Confirm',
                    'submit'         => 'Submit',
                    'back'           => 'Previous',
                    'question'       => 'Question',
                    'error'          => 'Please enter your answer before continuing.',
                    'consent'        => self::CONSENT_PRESETS['refuse']['en'],
                    'thanksTitle'    => 'Thank you for your feedback.',
                    'thanksText'     => 'Your feedback helps us improve our support.',
                    'sending'        => 'Sending…',
                    'sendError'      => 'Your answer could not be saved. Check your connection, then click Submit again.',
                    'captchaError'   => 'The anti-robot check did not succeed. Disable any ad blocker, reload the page, then click Submit again.',
                    'alreadyTitle'   => 'You have already answered.',
                    'alreadyText'    => 'Your feedback has been recorded. Thank you for your time.',
                    'invalidTitle'   => 'This link is not valid.',
                    'invalidText'    => 'Please use the personal link you received by email. If the problem persists, contact your Eminence Group representative.',
                    'closedTitle'    => 'This survey is closed.',
                    'closedText'     => 'Thank you for your interest. Answers are no longer accepted for this campaign.',
                    'previewNotice'  => 'Preview mode: no answer will be saved.',
                    'footerAddress1' => 'Rue du Grand-Pré 64/66',
                    'footerAddress2' => '1202 Geneva',
                    'footerPhone'    => '+41 22 731 10 76',
                    'footerCopy'     => '2026 Eminence-group . All rights reserved',
                    'identityTitle'  => 'Your contact details',
                    'lastNameLabel'  => 'Last name',
                    'firstNameLabel' => 'First name',
                    'emailLabel'     => 'Email',
                    'requiredError'  => 'Please complete this field.',
                    'emailError'     => 'Please enter a valid email address.',
                    'choiceHint'     => 'Several answers possible.',
                    'choiceError'    => 'Please select at least one option.',
                    'questions' => [
                        'low' => [
                            'Where did our support fall short of your expectations?',
                            'Could you share a specific example and tell us how it affected your team?',
                            'What should we change first?',
                        ],
                        'mid' => [
                            'What do you value about working with us that you’d like us to keep doing?',
                            'What specific improvement would make you more likely to recommend us?',
                        ],
                        'high' => [
                            'If a colleague asked you about your experience working with Eminence Group, what would you tell them?',
                            'Which project, result or moment best illustrates that experience?',
                            'What should we keep doing or change to support you better next year?',
                        ],
                    ],
                ],
            ],
        ];
    }

    public static function defaultChoice(): array
    {
        $opt = fn(string $key, string $fr, string $en) => ['key' => $key, 'fr' => $fr, 'en' => $en];
        return [
            'enabled'  => true,
            'required' => true,
            // Nom court utilisé dans le back-office, l'export et HubSpot.
            'label'    => 'Leviers stratégiques 2027',
            'question' => [
                'fr' => 'Sur quel levier stratégique envisagez-vous d’investir en 2027 ?',
                'en' => 'Which strategic lever do you plan to invest in by 2027?',
            ],
            'options'  => [
                $opt('data', 'Data', 'Data'),
                $opt('digital_strategy', 'Stratégie digitale', 'Digital strategy'),
                $opt('acquisition', 'Acquisition', 'Acquisition'),
                $opt('web', 'Web', 'Web'),
                $opt('crm', 'CRM', 'CRM'),
                $opt('digital_transformation', 'Transformation digitale', 'Digital transformation'),
                $opt('ai', 'IA', 'AI'),
            ],
        ];
    }

    public static function survey(): array
    {
        $row = Db::one('SELECT setting_value FROM nps_settings WHERE setting_key = ?', ['survey']);
        if (!$row) {
            return self::defaults();
        }
        $data = json_decode($row['setting_value'], true);
        return is_array($data) ? self::complete($data) : self::defaults();
    }

    /**
     * Complète un contenu enregistré avant une évolution (ex. V30 → V31) avec les
     * réglages et textes apparus depuis, sans toucher à ce qui a été personnalisé.
     */
    private static function complete(array $data): array
    {
        $def = self::defaults();
        // Étape « Vos coordonnées » retirée à la demande du client : toujours désactivée,
        // même si d'anciens paramètres enregistrés l'avaient activée.
        $data['identity'] = ['enabled' => false];
        $data['choice'] = (isset($data['choice']) && is_array($data['choice'])) ? $data['choice'] : $def['choice'];
        $counts = [];
        foreach (self::SEGMENTS as $seg) {
            $counts[$seg] = count((array)($data['texts']['fr']['questions'][$seg] ?? []));
        }
        $data['choice']['positions'] = self::choicePositions($data['choice']['positions'] ?? null, $counts);
        foreach (['fr', 'en'] as $lang) {
            foreach (self::TEXT_KEYS as $k) {
                if (!isset($data['texts'][$lang][$k]) || $data['texts'][$lang][$k] === '') {
                    $data['texts'][$lang][$k] = $def['texts'][$lang][$k];
                }
            }
        }
        return $data;
    }

    public static function saveSurvey(array $data, ?int $adminId): array
    {
        $clean = self::validate($data);
        $json = json_encode($clean, JSON_UNESCAPED_UNICODE);
        $exists = Db::one('SELECT setting_key FROM nps_settings WHERE setting_key = ?', ['survey']);
        if ($exists) {
            Db::update('nps_settings', ['setting_value' => $json, 'updated_at' => Db::now(), 'updated_by' => $adminId], 'setting_key = :k', [':k' => 'survey']);
        } else {
            Db::insert('nps_settings', ['setting_key' => 'survey', 'setting_value' => $json, 'updated_at' => Db::now(), 'updated_by' => $adminId]);
        }
        return $clean;
    }

    /** Valide et normalise le contenu ; lève 422 avec un message lisible en cas d'erreur. */
    public static function validate(array $d): array
    {
        $fail = fn(string $m) => throw new HttpError(422, 'invalid_settings', $m);

        $version = trim((string)($d['version'] ?? ''));
        if ($version === '' || mb_strlen($version) > 40) {
            $fail('La version du questionnaire est obligatoire (40 caractères maximum).');
        }
        $dm = $d['thresholds']['detractor_max'] ?? null;
        $nm = $d['thresholds']['neutral_max'] ?? null;
        if (!is_int($dm) || !is_int($nm) || $dm < 0 || $nm <= $dm || $nm > 9) {
            $fail('Seuils invalides : il faut 0 ≤ fin des détracteurs < fin des neutres ≤ 9.');
        }
        $languages = array_values(array_intersect(['fr', 'en'], (array)($d['languages'] ?? [])));
        if (!$languages) {
            $fail('Au moins une langue doit être active.');
        }
        $default = in_array($d['default_language'] ?? '', $languages, true) ? $d['default_language'] : $languages[0];
        $mode = $d['consent']['mode'] ?? 'refuse';
        if (!in_array($mode, ['refuse', 'accept'], true)) {
            $fail('Mode de la case témoignage inconnu.');
        }

        $texts = [];
        $counts = null;
        foreach (['fr', 'en'] as $lang) {
            $src = $d['texts'][$lang] ?? null;
            if (!is_array($src)) {
                $fail("Textes manquants pour la langue $lang.");
            }
            foreach (self::TEXT_KEYS as $k) {
                $v = trim((string)($src[$k] ?? ''));
                if ($v === '' && !in_array($k, ['footerAddress2', 'footerPhone', 'tagline'], true)) {
                    $fail("Texte « $k » vide en $lang.");
                }
                if (mb_strlen($v) > 1000) {
                    $fail("Texte « $k » trop long en $lang (1000 caractères maximum).");
                }
                $texts[$lang][$k] = $v;
            }
            foreach (self::SEGMENTS as $seg) {
                $qs = array_values(array_filter(array_map(fn($q) => trim((string)$q), (array)($src['questions'][$seg] ?? [])), fn($q) => $q !== ''));
                if (count($qs) < 1 || count($qs) > self::MAX_QUESTIONS) {
                    $fail("Il faut entre 1 et " . self::MAX_QUESTIONS . " questions pour le segment $seg en $lang.");
                }
                foreach ($qs as $q) {
                    if (mb_strlen($q) > 500) {
                        $fail("Une question du segment $seg en $lang dépasse 500 caractères.");
                    }
                }
                $texts[$lang]['questions'][$seg] = $qs;
                $counts[$lang][$seg] = count($qs);
            }
        }
        if ($counts['fr'] !== $counts['en']) {
            $fail('Le nombre de questions doit être identique en français et en anglais pour chaque segment.');
        }

        return [
            'version'          => $version,
            'default_language' => $default,
            'languages'        => $languages,
            'thresholds'       => ['detractor_max' => $dm, 'neutral_max' => $nm],
            'consent'          => ['enabled' => (bool)($d['consent']['enabled'] ?? true), 'mode' => $mode],
            'identity'         => ['enabled' => false],
            'choice'           => self::validateChoice($d['choice'] ?? null, $fail)
                                  + ['positions' => self::choicePositions($d['choice']['positions'] ?? null, $counts['fr'])],
            'texts'            => $texts,
        ];
    }

    /**
     * Position de la question à choix multiple dans chaque scénario : nombre de questions
     * ouvertes affichées avant elle (0 = en premier). Absente ou hors limites : en dernier.
     */
    public static function choicePositions($positions, array $counts): array
    {
        $out = [];
        foreach (self::SEGMENTS as $seg) {
            $n = $counts[$seg] ?? 0;
            $p = is_array($positions) ? ($positions[$seg] ?? null) : null;
            $out[$seg] = (is_int($p) && $p >= 0 && $p <= $n) ? $p : $n;
        }
        return $out;
    }

    private static function validateChoice($c, callable $fail): array
    {
        if (!is_array($c)) {
            return self::defaultChoice();
        }
        $label = trim((string)($c['label'] ?? ''));
        if ($label === '' || mb_strlen($label) > 80) {
            $fail('Question à choix multiple : le nom court est obligatoire (80 caractères maximum).');
        }
        $question = [];
        foreach (['fr', 'en'] as $lang) {
            $q = trim((string)($c['question'][$lang] ?? ''));
            if ($q === '' || mb_strlen($q) > 500) {
                $fail("Question à choix multiple : le texte $lang est obligatoire (500 caractères maximum).");
            }
            $question[$lang] = $q;
        }
        $options = [];
        $used = [];
        foreach ((array)($c['options'] ?? []) as $o) {
            $fr = trim((string)($o['fr'] ?? ''));
            $en = trim((string)($o['en'] ?? ''));
            if ($fr === '' && $en === '') {
                continue; // ligne vide ignorée
            }
            if ($fr === '' || $en === '' || mb_strlen($fr) > 120 || mb_strlen($en) > 120) {
                $fail('Question à choix multiple : chaque option doit avoir un libellé FR et EN (120 caractères maximum).');
            }
            // La clé identifie l'option dans les statistiques : elle ne change plus une fois créée.
            $key = (string)($o['key'] ?? '');
            if (!preg_match('/^[a-z0-9_]{1,40}$/', $key)) {
                $key = self::slug($fr);
            }
            $base = $key;
            for ($n = 2; isset($used[$key]); $n++) {
                $key = substr($base, 0, 36) . '_' . $n;
            }
            $used[$key] = true;
            $options[] = ['key' => $key, 'fr' => $fr, 'en' => $en];
        }
        if (count($options) < 2 || count($options) > self::MAX_OPTIONS) {
            $fail('Question à choix multiple : il faut entre 2 et ' . self::MAX_OPTIONS . ' options.');
        }
        return [
            'enabled'  => (bool)($c['enabled'] ?? true),
            'required' => (bool)($c['required'] ?? true),
            'label'    => $label,
            'question' => $question,
            'options'  => $options,
        ];
    }

    private static function slug(string $s): string
    {
        // Translittération sans extension : accents français et courants.
        $t = strtr(mb_strtolower($s), [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ú' => 'u', 'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae', '’' => '', "'" => '',
        ]);
        $t = trim(preg_replace('/[^a-z0-9]+/', '_', $t), '_');
        return substr($t !== '' ? $t : 'option', 0, 40);
    }
}
