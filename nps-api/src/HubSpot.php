<?php
declare(strict_types=1);

/**
 * Client HubSpot minimal (API CRM v3, jeton de Private App).
 * Le jeton ne quitte jamais le serveur.
 */
final class HubSpot
{
    private const BASE = 'https://api.hubapi.com';
    /** Type d'association HubSpot « note → contact ». */
    private const NOTE_TO_CONTACT = 202;

    public static function enabled(): bool
    {
        return (bool) Config::get('hubspot.enabled') && Config::get('hubspot.access_token') !== '';
    }

    /** @return array{0:int,1:array} statut HTTP et corps décodé */
    public static function request(string $method, string $path, ?array $body = null): array
    {
        $ch = curl_init(self::BASE . $path);
        $headers = [
            'Authorization: Bearer ' . Config::get('hubspot.access_token'),
            'Accept: application/json',
        ];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => (int) Config::get('hubspot.timeout', 8),
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            throw new RuntimeException('HubSpot injoignable : ' . $err);
        }
        // Pas de curl_close() : sans effet depuis PHP 8.0 et obsolète en PHP 8.5.
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $data = json_decode((string)$raw, true);
        return [$status, is_array($data) ? $data : []];
    }

    /** Renvoie le contact ou null s'il n'existe pas. */
    public static function getContact(string $contactId): ?array
    {
        [$status, $data] = self::request('GET', '/crm/v3/objects/contacts/' . rawurlencode($contactId)
            . '?properties=email,firstname,lastname,company,hubspot_owner_id');
        if ($status === 404) {
            return null;
        }
        if ($status >= 300) {
            throw new RuntimeException('Lecture du contact HubSpot impossible (HTTP ' . $status . ') : ' . ($data['message'] ?? ''));
        }
        return $data['properties'] ?? [];
    }

    /**
     * Écrit la réponse dans la fiche contact et ajoute une note sur sa timeline.
     * Met à jour le statut de synchronisation de la réponse. Ne lève pas d'exception.
     */
    public static function syncResponse(int $responseId): bool
    {
        $r = Db::one('SELECT r.*, c.code AS campaign_code FROM nps_responses r JOIN nps_campaigns c ON c.id = r.campaign_id WHERE r.id = ?', [$responseId]);
        if (!$r) {
            return false;
        }
        if (!self::enabled()) {
            Db::update('nps_responses', ['hubspot_sync_status' => 'disabled', 'hubspot_sync_error' => null], 'id = :id', [':id' => $responseId]);
            return false;
        }
        try {
            $contact = self::getContact($r['hubspot_contact_id']);
            if ($contact === null) {
                throw new RuntimeException('Contact HubSpot ' . $r['hubspot_contact_id'] . ' introuvable.');
            }
            $props = self::buildProperties($r);
            $path = '/crm/v3/objects/contacts/' . rawurlencode($r['hubspot_contact_id']);
            [$status, $data] = self::request('PATCH', $path, ['properties' => $props]);
            // Une propriété absente ou mal typée dans HubSpot (nom interne erroné, type incompatible) ne doit pas bloquer
            // tout l'envoi : on réessaie une fois sans les propriétés refusées, et on le note.
            $skipped = [];
            if ($status === 400) {
                $detail = (string)($data['message'] ?? '') . ' ' . json_encode($data['errors'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                $skipped = self::rejectedProperties(stripslashes($detail), array_keys($props));
                if ($skipped && count($skipped) < count($props)) {
                    [$status, $data] = self::request('PATCH', $path, ['properties' => array_diff_key($props, array_flip($skipped))]);
                }
            }
            if ($status >= 300) {
                throw new RuntimeException('Écriture HubSpot refusée (HTTP ' . $status . ') : ' . ($data['message'] ?? ''));
            }
            $noteId = $r['hubspot_note_id'];
            if (Config::get('hubspot.create_note', true) && !$noteId) {
                $noteId = self::createNote($r);
            }
            Db::update('nps_responses', [
                'hubspot_sync_status' => 'success',
                'hubspot_sync_error'  => $skipped ? 'Propriétés refusées par HubSpot (ignorées) : ' . implode(', ', $skipped) : null,
                'hubspot_synced_at'   => Db::now(),
                'hubspot_note_id'     => $noteId,
                'contact_email'       => self::cut($contact['email'] ?? null, 190),
                'contact_firstname'   => self::cut($contact['firstname'] ?? null, 120),
                'contact_lastname'    => self::cut($contact['lastname'] ?? null, 120),
                'company_name'        => self::cut($contact['company'] ?? null, 190),
                'owner_id'            => self::cut($contact['hubspot_owner_id'] ?? null, 32),
            ], 'id = :id', [':id' => $responseId]);
            return true;
        } catch (Throwable $e) {
            Db::update('nps_responses', [
                'hubspot_sync_status' => 'error',
                'hubspot_sync_error'  => self::cut($e->getMessage(), 1000),
            ], 'id = :id', [':id' => $responseId]);
            return false;
        }
    }

    /** Noms de propriétés cités dans un message d'erreur de validation HubSpot. */
    private static function rejectedProperties(string $message, array $names): array
    {
        return array_values(array_filter($names, fn($n) => strpos($message, '"' . $n . '"') !== false));
    }

    /** Propriétés écrites par défaut : complétées ou remplacées par hubspot.properties dans config.php. */
    private const DEFAULT_PROPERTIES = [
        'score' => 'nps_score', 'segment' => 'nps_segment', 'language' => 'nps_language',
        'answer_1' => 'nps_answer_1', 'answer_2' => 'nps_answer_2', 'answer_3' => 'nps_answer_3',
        'answers_all' => 'nps_answers_all',
        'choices' => 'nps_choices',
        'testimonial' => 'nps_testimonial_contact', 'submitted_at' => 'nps_submitted_at',
        'campaign' => 'nps_campaign', 'response_id' => 'nps_response_id',
    ];

    private static function propertyMap(): array
    {
        return array_merge(self::DEFAULT_PROPERTIES, (array) Config::get('hubspot.properties', []));
    }

    private static function buildProperties(array $r): array
    {
        $map = self::propertyMap();
        $answers = Survey::answersOf($r);
        $qaText = '';
        // Ordre affiché au client : la question à choix multiple est à sa place.
        foreach (Survey::orderedQa($r) as $i => $x) {
            $qaText .= ($i + 1) . '. ' . $x['question'] . "\n" . $x['answer'] . "\n\n";
        }
        $qaText = trim($qaText);
        $values = [
            'score'        => (string) $r['score'],
            'segment'      => $r['segment'],
            'language'     => $r['language'],
            'answer_1'     => $answers[0] ?? '',
            'answer_2'     => $answers[1] ?? '',
            'answer_3'     => $answers[2] ?? '',
            // Toutes les questions et réponses, quel que soit leur nombre.
            'answers_all'  => mb_substr($qaText, 0, 65000),
            // Question à choix multiple : libellés cochés, séparés par « ; ».
            'choices'      => ($c = Survey::choicesOf($r)) ? implode('; ', $c['labels']) : '',
            'testimonial'  => $r['testimonial_choice'] ?? '',
            'submitted_at' => gmdate('Y-m-d\TH:i:s\Z', strtotime($r['created_at'] . ' UTC')),
            'campaign'     => $r['campaign_code'],
            'response_id'  => $r['public_id'],
        ];
        // Seules les propriétés ci-dessus sont écrites : Nom / Prénom / Email saisis et last_nps_score
        // ont été retirés à la demande du client, même si un ancien config.php les cite encore.
        $props = [];
        foreach ($values as $logical => $value) {
            if (!empty($map[$logical])) {
                $props[$map[$logical]] = $value;
            }
        }
        return $props;
    }

    private static function createNote(array $r): ?string
    {
        $labels = ['detractor' => 'Détracteur', 'neutral' => 'Neutre', 'promoter' => 'Sponsor'];
        $html = '<p><strong>NPS ' . htmlspecialchars($r['campaign_code']) . ' — note ' . (int)$r['score'] . '/10 ('
            . ($labels[$r['segment']] ?? $r['segment']) . ')</strong></p>';
        foreach (Survey::orderedQa($r) as $x) {
            $html .= '<p><em>' . htmlspecialchars($x['question']) . '</em><br>' . nl2br(htmlspecialchars($x['answer'])) . '</p>';
        }
        if ($r['testimonial_choice']) {
            $html .= '<p>Case témoignage : ' . htmlspecialchars(Survey::testimonialLabel($r['testimonial_choice'])) . '</p>';
        }
        [$status, $data] = self::request('POST', '/crm/v3/objects/notes', [
            'properties' => [
                'hs_timestamp' => gmdate('Y-m-d\TH:i:s\Z', strtotime($r['created_at'] . ' UTC')),
                'hs_note_body' => $html,
            ],
            'associations' => [[
                'to'    => ['id' => $r['hubspot_contact_id']],
                'types' => [['associationCategory' => 'HUBSPOT_DEFINED', 'associationTypeId' => self::NOTE_TO_CONTACT]],
            ]],
        ]);
        if ($status >= 300) {
            throw new RuntimeException('Création de la note HubSpot refusée (HTTP ' . $status . ') : ' . ($data['message'] ?? ''));
        }
        return isset($data['id']) ? (string)$data['id'] : null;
    }

    /** Crée le groupe et les propriétés contact s'ils n'existent pas. Retourne un journal lisible. */
    public static function setupProperties(): array
    {
        $log = [];
        $group = Config::get('hubspot.property_group', 'nps_eminence');
        [$s] = self::request('POST', '/crm/v3/properties/contacts/groups', ['name' => $group, 'label' => Config::get('hubspot.property_group_label', 'NPS Eminence')]);
        $log[] = "Groupe $group : " . ($s < 300 ? 'créé' : ($s === 409 ? 'existe déjà' : "erreur HTTP $s"));

        $opt = fn(array $pairs) => array_map(fn($v, $l) => ['value' => $v, 'label' => $l], array_keys($pairs), array_values($pairs));
        $defs = [
            'score'        => ['label' => 'NPS — Note (0-10)', 'type' => 'number', 'fieldType' => 'number'],
            'segment'      => ['label' => 'NPS — Segment', 'type' => 'enumeration', 'fieldType' => 'select',
                               'options' => $opt(['detractor' => 'Détracteur', 'neutral' => 'Neutre', 'promoter' => 'Sponsor'])],
            'language'     => ['label' => 'NPS — Langue', 'type' => 'enumeration', 'fieldType' => 'select',
                               'options' => $opt(['fr' => 'Français', 'en' => 'English'])],
            'answer_1'     => ['label' => 'NPS — Réponse 1', 'type' => 'string', 'fieldType' => 'textarea'],
            'answer_2'     => ['label' => 'NPS — Réponse 2', 'type' => 'string', 'fieldType' => 'textarea'],
            'answer_3'     => ['label' => 'NPS — Réponse 3', 'type' => 'string', 'fieldType' => 'textarea'],
            'answers_all'  => ['label' => 'NPS — Questions et réponses', 'type' => 'string', 'fieldType' => 'textarea'],
            'choices'      => ['label' => 'NPS — Choix multiple (leviers)', 'type' => 'string', 'fieldType' => 'text'],
            'testimonial'  => ['label' => 'NPS — Case témoignage', 'type' => 'enumeration', 'fieldType' => 'select',
                               'options' => $opt([
                                   'refused'      => 'Refuse d’être contacté',
                                   'not_refused'  => 'N’a pas refusé',
                                   'accepted'     => 'Accepte d’être contacté',
                                   'not_accepted' => 'N’a pas accepté',
                               ])],
            'submitted_at' => ['label' => 'NPS — Date de réponse', 'type' => 'datetime', 'fieldType' => 'date'],
            'campaign'     => ['label' => 'NPS — Campagne', 'type' => 'string', 'fieldType' => 'text'],
            'response_id'  => ['label' => 'NPS — ID réponse', 'type' => 'string', 'fieldType' => 'text'],
        ];
        $wanted = self::propertyMap();
        if (Config::get('hubspot.signature_property')) {
            $wanted['signature'] = Config::get('hubspot.signature_property');
            $defs['signature'] = ['label' => 'NPS — Signature du lien', 'type' => 'string', 'fieldType' => 'text'];
        }
        foreach ($wanted as $logical => $name) {
            if (!$name || !isset($defs[$logical])) {
                continue;
            }
            $payload = ['name' => $name, 'groupName' => $group] + $defs[$logical];
            [$s, $d] = self::request('POST', '/crm/v3/properties/contacts', $payload);
            $log[] = "Propriété $name : " . ($s < 300 ? 'créée' : ($s === 409 ? 'existe déjà' : "erreur HTTP $s " . ($d['message'] ?? '')));
        }
        return $log;
    }

    private static function cut(?string $v, int $len): ?string
    {
        return $v === null || $v === '' ? null : mb_substr($v, 0, $len);
    }
}
