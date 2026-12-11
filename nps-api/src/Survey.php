<?php
declare(strict_types=1);

/** Partie publique : configuration du questionnaire, état du lien, enregistrement d'une réponse. */
final class Survey
{
    public const SEGMENT_KEYS = ['low' => 'detractor', 'mid' => 'neutral', 'high' => 'promoter'];

    public static function segmentKey(int $score, array $thresholds): string
    {
        if ($score <= $thresholds['detractor_max']) {
            return 'low';
        }
        return $score <= $thresholds['neutral_max'] ? 'mid' : 'high';
    }

    public static function testimonialLabel(?string $choice): string
    {
        if ($choice === null || $choice === '') {
            return '';
        }
        return [
            'refused'      => 'Refuse d’être contacté',
            'not_refused'  => 'N’a pas refusé',
            'accepted'     => 'Accepte d’être contacté',
            'not_accepted' => 'N’a pas accepté',
        ][$choice] ?? '';
    }

    /** Réponses d'une ligne, dans l'ordre des questions (answers_json, sinon answer_1..3 des anciennes lignes). */
    public static function answersOf(array $r): array
    {
        $all = isset($r['answers_json']) && $r['answers_json'] !== null ? json_decode((string)$r['answers_json'], true) : null;
        if (is_array($all)) {
            return array_values(array_map('strval', $all));
        }
        $out = [];
        foreach ([1, 2, 3] as $i) {
            if (($r['answer_' . $i] ?? null) !== null) {
                $out[] = (string) $r['answer_' . $i];
            }
        }
        return $out;
    }

    /**
     * Choix multiples d'une ligne : ['question' => texte affiché, 'keys' => [...], 'labels' => [...]],
     * ou null si la question n'était pas posée.
     */
    /**
     * Questions et réponses dans l'ordre affiché au client, choix multiple compris :
     * [['question' => …, 'answer' => …, 'choice' => bool], …].
     */
    public static function orderedQa(array $r): array
    {
        $questions = array_values(json_decode((string)($r['questions_json'] ?? ''), true) ?: []);
        $answers = self::answersOf($r);
        $qa = [];
        foreach ($questions as $i => $q) {
            $qa[] = ['question' => (string)$q, 'answer' => (string)($answers[$i] ?? ''), 'choice' => false];
        }
        if ($c = self::choicesOf($r)) {
            $pos = isset($c['position']) && is_int($c['position']) ? max(0, min($c['position'], count($qa))) : count($qa);
            array_splice($qa, $pos, 0, [['question' => (string)$c['question'], 'answer' => implode(', ', $c['labels']), 'choice' => true]]);
        }
        return $qa;
    }

    public static function choicesOf(array $r): ?array
    {
        $c = isset($r['choices_json']) && $r['choices_json'] !== null ? json_decode((string)$r['choices_json'], true) : null;
        return is_array($c) ? $c + ['question' => '', 'keys' => [], 'labels' => []] : null;
    }

    public static function signature(string $contactId): string
    {
        return substr(hash_hmac('sha256', 'nps|' . $contactId, (string) Config::get('app_secret')), 0, 24);
    }

    /** Configuration publique : uniquement les textes et la logique d'affichage. */
    public static function publicConfig(): array
    {
        $s = Settings::survey();
        return [
            'version'          => $s['version'],
            'languages'        => $s['languages'],
            'default_language' => $s['default_language'],
            'thresholds'       => $s['thresholds'],
            'consent'          => $s['consent'],
            'identity'         => $s['identity'],
            'choice'           => $s['choice'],
            'texts'            => array_intersect_key($s['texts'], array_flip($s['languages'])),
            'allow_preview'    => (bool) Config::get('survey.allow_preview', false),
            // Protection anti-robot (reCAPTCHA v3) : null si désactivée.
            'captcha'          => Captcha::publicConfig(),
        ];
    }

    public static function activeCampaign(?string $code = null): ?array
    {
        if ($code !== null && $code !== '') {
            $c = Db::one('SELECT * FROM nps_campaigns WHERE code = ?', [$code]);
        } else {
            $c = Db::one('SELECT * FROM nps_campaigns WHERE is_active = 1 ORDER BY id DESC LIMIT 1');
        }
        return $c ?: null;
    }

    private static function isOpen(array $campaign): bool
    {
        $now = Db::now();
        return (int)$campaign['is_active'] === 1
            && (empty($campaign['starts_at']) || $campaign['starts_at'] <= $now)
            && (empty($campaign['ends_at']) || $campaign['ends_at'] >= $now);
    }

    /** Vérifie le format de l'ID HubSpot et la signature éventuelle. */
    private static function checkLink(string $id, ?string $sig): void
    {
        if (!preg_match('/^[0-9]{1,20}$/', $id)) {
            throw new HttpError(400, 'invalid_link');
        }
        if (Config::get('survey.require_signature')) {
            if (!is_string($sig) || !hash_equals(self::signature($id), $sig)) {
                throw new HttpError(403, 'invalid_link');
            }
        }
    }

    /** État du lien, sans aucune donnée de réponse : open | answered | closed | invalid. */
    public static function status(array $q): array
    {
        RateLimit::hit('status:' . Http::ipHash(), 120, 3600);
        try {
            self::checkLink((string)($q['id'] ?? ''), $q['sig'] ?? null);
        } catch (HttpError $e) {
            return ['state' => 'invalid'];
        }
        $campaign = self::activeCampaign($q['c'] ?? null);
        if (!$campaign || !self::isOpen($campaign)) {
            return ['state' => 'closed'];
        }
        $done = Db::one('SELECT id FROM nps_responses WHERE campaign_id = ? AND hubspot_contact_id = ?', [$campaign['id'], (string)$q['id']]);
        return ['state' => $done ? 'answered' : 'open'];
    }

    public static function submit(array $b): array
    {
        RateLimit::hit('submit:' . Http::ipHash(), (int) Config::get('survey.rate_limit_per_hour', 30), 3600);

        $id = (string)($b['contactId'] ?? '');
        self::checkLink($id, $b['sig'] ?? null);
        Captcha::verifySubmission($b['captchaToken'] ?? null);

        $campaign = self::activeCampaign($b['campaign'] ?? null);
        if (!$campaign || !self::isOpen($campaign)) {
            throw new HttpError(410, 'campaign_closed');
        }

        $s = Settings::survey();
        $lang = in_array($b['language'] ?? '', $s['languages'], true) ? $b['language'] : $s['default_language'];

        $score = $b['score'] ?? null;
        if (!is_int($score) || $score < 0 || $score > 10) {
            throw new HttpError(422, 'invalid_score');
        }
        $segKey = self::segmentKey($score, $s['thresholds']);
        $questions = $s['texts'][$lang]['questions'][$segKey];

        $answers = $b['answers'] ?? null;
        if (!is_array($answers) || count($answers) !== count($questions)) {
            throw new HttpError(422, 'invalid_answers');
        }
        $max = (int) Config::get('survey.max_answer_length', 5000);
        $clean = [];
        foreach (array_values($answers) as $a) {
            $a = trim(is_string($a) ? $a : '');
            if ($a === '' || mb_strlen($a) > $max) {
                throw new HttpError(422, 'invalid_answers');
            }
            $clean[] = $a;
        }

        $testimonial = null;
        $mode = null;
        if ($segKey === 'high' && !empty($s['consent']['enabled'])) {
            $mode = $s['consent']['mode'];
            $checked = (bool)($b['testimonialChecked'] ?? false);
            $testimonial = $mode === 'refuse'
                ? ($checked ? 'refused' : 'not_refused')
                : ($checked ? 'accepted' : 'not_accepted');
        }

        // Question à choix multiple (fin du questionnaire, identique pour les 3 scénarios).
        $choicesJson = null;
        $choiceKeys = null;
        $choice = $s['choice'] ?? null;
        if (!empty($choice['enabled'])) {
            $sent = $b['choices'] ?? [];
            if (!is_array($sent)) {
                throw new HttpError(422, 'invalid_choices');
            }
            $byKey = [];
            foreach ($choice['options'] as $o) {
                $byKey[$o['key']] = $o;
            }
            $keys = [];
            foreach ($sent as $k) {
                if (!is_string($k) || !isset($byKey[$k])) {
                    throw new HttpError(422, 'invalid_choices');
                }
                $keys[$k] = true;
            }
            // Ordre des options tel que configuré, sans doublon.
            $keys = array_values(array_filter(array_keys($byKey), fn($k) => isset($keys[$k])));
            if (!$keys && !empty($choice['required'])) {
                throw new HttpError(422, 'invalid_choices');
            }
            $choicesJson = json_encode([
                'question' => $choice['question'][$lang] ?? '',
                'keys'     => $keys,
                'labels'   => array_map(fn($k) => $byKey[$k][$lang] ?? $k, $keys),
                // Place de la question dans le parcours (nombre de questions ouvertes avant elle).
                'position' => min((int)($choice['positions'][$segKey] ?? count($questions)), count($questions)),
            ], JSON_UNESCAPED_UNICODE);
            // « ,data,ai, » : filtre exact par option dans le back-office.
            $choiceKeys = $keys ? ',' . implode(',', $keys) . ',' : '';
        }

        $identity = ['lastName' => null, 'firstName' => null, 'email' => null];
        if (!empty($s['identity']['enabled'])) {
            $src = is_array($b['identity'] ?? null) ? $b['identity'] : [];
            foreach (['lastName' => 150, 'firstName' => 150, 'email' => 254] as $k => $len) {
                $v = trim(is_string($src[$k] ?? null) ? $src[$k] : '');
                if ($v === '' || mb_strlen($v) > $len) {
                    throw new HttpError(422, 'invalid_identity');
                }
                $identity[$k] = $v;
            }
            if (filter_var($identity['email'], FILTER_VALIDATE_EMAIL) === false) {
                throw new HttpError(422, 'invalid_email');
            }
        }

        if (HubSpot::enabled() && Config::get('survey.verify_contact_in_hubspot')) {
            try {
                if (HubSpot::getContact($id) === null) {
                    throw new HttpError(403, 'invalid_link');
                }
            } catch (RuntimeException $e) {
                // HubSpot indisponible : la réponse est gardée et sera synchronisée plus tard.
                if ($e instanceof HttpError) {
                    throw $e;
                }
            }
        }

        $publicId = bin2hex(random_bytes(16));
        try {
            $responseId = Db::insert('nps_responses', [
                'public_id'           => $publicId,
                'campaign_id'         => (int)$campaign['id'],
                'hubspot_contact_id'  => $id,
                'language'            => $lang,
                'score'               => $score,
                'segment'             => self::SEGMENT_KEYS[$segKey],
                'answer_1'            => $clean[0] ?? null,
                'answer_2'            => $clean[1] ?? null,
                'answer_3'            => $clean[2] ?? null,
                'questions_json'      => json_encode($questions, JSON_UNESCAPED_UNICODE),
                'answers_json'        => json_encode($clean, JSON_UNESCAPED_UNICODE),
                'choices_json'        => $choicesJson,
                'choice_keys'         => $choiceKeys,
                'testimonial_choice'  => $testimonial,
                'consent_mode'        => $mode,
                'survey_version'      => $s['version'],
                'declared_lastname'   => $identity['lastName'],
                'declared_firstname'  => $identity['firstName'],
                'declared_email'      => $identity['email'],
                'hubspot_sync_status' => HubSpot::enabled() ? 'pending' : 'disabled',
                'ip_hash'             => Http::ipHash(),
                'user_agent'          => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                'created_at'          => Db::now(),
            ]);
        } catch (PDOException $e) {
            if (Db::isUniqueViolation($e)) {
                throw new HttpError(409, 'already_answered');
            }
            throw $e;
        }

        // La réponse est enregistrée : la synchronisation HubSpot ne peut plus la faire échouer.
        if (HubSpot::enabled()) {
            HubSpot::syncResponse($responseId);
        }
        return ['status' => 'saved', 'responseId' => $publicId];
    }
}
