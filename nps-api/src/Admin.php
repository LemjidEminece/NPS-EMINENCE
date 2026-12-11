<?php
declare(strict_types=1);

/** Back-office et Dashboard Sales : réponses, statistiques, exports, campagnes. */
final class Admin
{
    public const SEGMENT_LABELS = ['detractor' => 'Détracteur', 'neutral' => 'Neutre', 'promoter' => 'Sponsor'];
    public const SYNC_LABELS = ['pending' => 'En attente', 'success' => 'Synchronisée', 'error' => 'Erreur', 'disabled' => 'HubSpot désactivé'];

    /* ---------------- Réponses ---------------- */

    /** Construit la clause WHERE à partir des filtres de l'URL. */
    private static function filters(array $q): array
    {
        $where = ['1 = 1'];
        $p = [];
        if (!empty($q['campaign'])) {
            $where[] = 'r.campaign_id = :campaign';
            $p[':campaign'] = (int)$q['campaign'];
        }
        if (!empty($q['choice']) && is_string($q['choice']) && preg_match('/^[a-z0-9_]{1,40}$/', $q['choice'])) {
            // Réponses ayant coché cette option de la question à choix multiple.
            $where[] = 'r.choice_keys LIKE :choice';
            $p[':choice'] = '%,' . $q['choice'] . ',%';
        }
        if (!empty($q['segment']) && is_string($q['segment']) && isset(self::SEGMENT_LABELS[$q['segment']])) {
            $where[] = 'r.segment = :segment';
            $p[':segment'] = $q['segment'];
        }
        if (isset($q['scoreMin']) && $q['scoreMin'] !== '') {
            $where[] = 'r.score >= :smin';
            $p[':smin'] = max(0, min(10, (int)$q['scoreMin']));
        }
        if (isset($q['scoreMax']) && $q['scoreMax'] !== '') {
            $where[] = 'r.score <= :smax';
            $p[':smax'] = max(0, min(10, (int)$q['scoreMax']));
        }
        if (!empty($q['language']) && in_array($q['language'], ['fr', 'en'], true)) {
            $where[] = 'r.language = :lang';
            $p[':lang'] = $q['language'];
        }
        if (!empty($q['sync']) && is_string($q['sync']) && isset(self::SYNC_LABELS[$q['sync']])) {
            $where[] = 'r.hubspot_sync_status = :sync';
            $p[':sync'] = $q['sync'];
        }
        if (!empty($q['testimonial']) && in_array($q['testimonial'], ['refused', 'not_refused', 'accepted', 'not_accepted'], true)) {
            $where[] = 'r.testimonial_choice = :testi';
            $p[':testi'] = $q['testimonial'];
        }
        if (!empty($q['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $q['from'])) {
            $where[] = 'r.created_at >= :from';
            $p[':from'] = self::localDayToUtc($q['from'], false);
        }
        if (!empty($q['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $q['to'])) {
            $where[] = 'r.created_at <= :to';
            $p[':to'] = self::localDayToUtc($q['to'], true);
        }
        if (!empty($q['q'])) {
            // « ! » comme caractère d'échappement : identique sous MySQL et SQLite.
            $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr(trim((string)$q['q']), 0, 100)) . '%';
            $cols = ['r.hubspot_contact_id', 'r.contact_email', 'r.contact_firstname', 'r.contact_lastname', 'r.company_name', 'r.declared_lastname', 'r.declared_firstname', 'r.declared_email', 'r.answers_json', 'r.choices_json', 'r.answer_1', 'r.answer_2', 'r.answer_3'];
            $where[] = '(' . implode(' OR ', array_map(fn($c, $i) => "$c LIKE :q$i ESCAPE '!'", $cols, array_keys($cols))) . ')';
            foreach ($cols as $i => $_) {
                $p[":q$i"] = $term;
            }
        }
        return [implode(' AND ', $where), $p];
    }

    private static function localDayToUtc(string $day, bool $endOfDay): string
    {
        $tz = new DateTimeZone((string) Config::get('timezone', 'Europe/Zurich'));
        $d = new DateTime($day . ($endOfDay ? ' 23:59:59' : ' 00:00:00'), $tz);
        $d->setTimezone(new DateTimeZone('UTC'));
        return $d->format('Y-m-d H:i:s');
    }

    public static function listResponses(array $q): array
    {
        [$where, $p] = self::filters($q);
        $page = max(1, (int)($q['page'] ?? 1));
        $per = max(10, min(200, (int)($q['perPage'] ?? 25)));
        $sortCol = ['date' => 'r.created_at', 'score' => 'r.score', 'company' => 'r.company_name'][$q['sort'] ?? 'date'] ?? 'r.created_at';
        $dir = strtolower((string)($q['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
        $total = (int) Db::one("SELECT COUNT(*) AS n FROM nps_responses r WHERE $where", $p)['n'];
        $rows = Db::all(
            "SELECT r.*, c.code AS campaign_code, c.name AS campaign_name FROM nps_responses r
             JOIN nps_campaigns c ON c.id = r.campaign_id WHERE $where
             ORDER BY $sortCol $dir, r.id DESC LIMIT $per OFFSET " . (($page - 1) * $per),
            $p
        );
        return ['total' => $total, 'page' => $page, 'perPage' => $per, 'items' => array_map([self::class, 'present'], $rows)];
    }

    public static function getResponse(int $id): array
    {
        $r = Db::one('SELECT r.*, c.code AS campaign_code, c.name AS campaign_name FROM nps_responses r JOIN nps_campaigns c ON c.id = r.campaign_id WHERE r.id = ?', [$id]);
        if (!$r) {
            throw new HttpError(404, 'not_found');
        }
        return self::present($r);
    }

    /** Forme une réponse pour le back-office (jamais l'empreinte IP). */
    public static function present(array $r): array
    {
        $questions = json_decode($r['questions_json'], true) ?: [];
        $answers = Survey::answersOf($r);
        $qa = [];
        foreach (array_values($questions) as $i => $question) {
            $qa[] = ['question' => $question, 'answer' => $answers[$i] ?? ''];
        }
        $portal = Config::get('hubspot.portal_id');
        return [
            'id'                => (int)$r['id'],
            'publicId'          => $r['public_id'],
            'campaignId'        => (int)$r['campaign_id'],
            'campaignCode'      => $r['campaign_code'] ?? null,
            'campaignName'      => $r['campaign_name'] ?? null,
            'contactId'         => $r['hubspot_contact_id'],
            'contactEmail'      => $r['contact_email'],
            'contactFirstname'  => $r['contact_firstname'],
            'contactLastname'   => $r['contact_lastname'],
            'company'           => $r['company_name'],
            'ownerId'           => $r['owner_id'],
            'declaredLastname'  => $r['declared_lastname'] ?? null,
            'declaredFirstname' => $r['declared_firstname'] ?? null,
            'declaredEmail'     => $r['declared_email'] ?? null,
            'language'          => $r['language'],
            'score'             => (int)$r['score'],
            'segment'           => $r['segment'],
            'segmentLabel'      => self::SEGMENT_LABELS[$r['segment']] ?? $r['segment'],
            'qa'                => $qa,
            'choice'            => Survey::choicesOf($r),
            // Questions dans l'ordre affiché au client, choix multiple compris.
            'steps'             => Survey::orderedQa($r),
            'testimonialChoice' => $r['testimonial_choice'],
            'testimonialLabel'  => Survey::testimonialLabel($r['testimonial_choice']),
            'surveyVersion'     => $r['survey_version'],
            'syncStatus'        => $r['hubspot_sync_status'],
            'syncError'         => $r['hubspot_sync_error'],
            'syncedAt'          => self::iso($r['hubspot_synced_at']),
            'hubspotUrl'        => $portal ? sprintf('https://%s/contacts/%s/record/0-1/%s', Config::get('hubspot.app_host', 'app-eu1.hubspot.com'), rawurlencode((string)$portal), rawurlencode($r['hubspot_contact_id'])) : null,
            'createdAt'         => self::iso($r['created_at']),
        ];
    }

    private static function iso(?string $utc): ?string
    {
        return $utc ? gmdate('Y-m-d\TH:i:s\Z', strtotime($utc . ' UTC')) : null;
    }

    public static function deleteResponse(int $id, array $me): void
    {
        $r = Db::one('SELECT public_id FROM nps_responses WHERE id = ?', [$id]);
        if (!$r) {
            throw new HttpError(404, 'not_found');
        }
        Db::exec('DELETE FROM nps_responses WHERE id = ?', [$id]);
        Auth::audit((int)$me['id'], 'delete_response', $r['public_id']);
    }

    public static function resync(int $id): array
    {
        if (!HubSpot::enabled()) {
            throw new HttpError(409, 'hubspot_disabled', 'HubSpot n’est pas activé dans config.php.');
        }
        HubSpot::syncResponse($id);
        return self::getResponse($id);
    }

    /* ---------------- Statistiques ---------------- */

    public static function stats(array $q): array
    {
        [$where, $p] = self::filters($q);
        $byScore = array_fill(0, 11, 0);
        foreach (Db::all("SELECT r.score, COUNT(*) AS n FROM nps_responses r WHERE $where GROUP BY r.score", $p) as $row) {
            $byScore[(int)$row['score']] = (int)$row['n'];
        }
        $total = array_sum($byScore);
        $seg = ['detractor' => 0, 'neutral' => 0, 'promoter' => 0];
        foreach (Db::all("SELECT r.segment, COUNT(*) AS n FROM nps_responses r WHERE $where GROUP BY r.segment", $p) as $row) {
            $seg[$row['segment']] = (int)$row['n'];
        }
        $lang = [];
        foreach (Db::all("SELECT r.language, COUNT(*) AS n FROM nps_responses r WHERE $where GROUP BY r.language", $p) as $row) {
            $lang[$row['language']] = (int)$row['n'];
        }
        $sync = [];
        foreach (Db::all("SELECT r.hubspot_sync_status AS s, COUNT(*) AS n FROM nps_responses r WHERE $where GROUP BY r.hubspot_sync_status", $p) as $row) {
            $sync[$row['s']] = (int)$row['n'];
        }
        $testi = [];
        foreach (Db::all("SELECT r.testimonial_choice AS t, COUNT(*) AS n FROM nps_responses r WHERE $where AND r.testimonial_choice IS NOT NULL GROUP BY r.testimonial_choice", $p) as $row) {
            $testi[$row['t']] = (int)$row['n'];
        }
        // Réponses par jour, en heure locale.
        $tz = new DateTimeZone((string) Config::get('timezone', 'Europe/Zurich'));
        $daily = [];
        foreach (Db::all("SELECT r.created_at FROM nps_responses r WHERE $where", $p) as $row) {
            $d = (new DateTime($row['created_at'], new DateTimeZone('UTC')))->setTimezone($tz)->format('Y-m-d');
            $daily[$d] = ($daily[$d] ?? 0) + 1;
        }
        ksort($daily);

        $sum = 0;
        foreach ($byScore as $s => $n) {
            $sum += $s * $n;
        }
        $pct = fn(int $n) => $total ? round($n * 100 / $total, 1) : 0.0;
        $standardPromoters = $byScore[9] + $byScore[10];
        $standardDetractors = array_sum(array_slice($byScore, 0, 7));

        $invited = null;
        if (!empty($q['campaign'])) {
            $c = Db::one('SELECT invited_count FROM nps_campaigns WHERE id = ?', [(int)$q['campaign']]);
            $invited = $c && $c['invited_count'] !== null ? (int)$c['invited_count'] : null;
        }
        return [
            'total'           => $total,
            'averageScore'    => $total ? round($sum / $total, 2) : null,
            // Score selon la segmentation Eminence (seuils du questionnaire).
            'npsBusiness'     => $total ? round($pct($seg['promoter']) - $pct($seg['detractor']), 1) : null,
            // NPS standard du marché : 9-10 promoteurs, 0-6 détracteurs.
            'npsStandard'     => $total ? round($pct($standardPromoters) - $pct($standardDetractors), 1) : null,
            'segments'        => $seg,
            'segmentsPct'     => array_map($pct, $seg),
            'byScore'         => $byScore,
            'byLanguage'      => $lang,
            'sync'            => $sync,
            'testimonial'     => $testi,
            'daily'           => $daily,
            'invited'         => $invited,
            'responseRate'    => $invited ? round($total * 100 / $invited, 1) : null,
            // Seuils des catégories : utiles au tableau de bord, y compris pour les comptes en lecture seule.
            'thresholds'      => Settings::survey()['thresholds'],
            'choices'         => self::choiceStats($where, $p, $total),
        ];
    }

    /** Nombre de réponses par option de la question à choix multiple (ordre et libellés actuels). */
    private static function choiceStats(string $where, array $p, int $total): array
    {
        $choice = Settings::survey()['choice'] ?? null;
        if (!$choice) {
            return ['label' => null, 'answered' => 0, 'options' => []];
        }
        $counts = [];
        $answered = 0;
        foreach (Db::all("SELECT r.choice_keys FROM nps_responses r WHERE $where AND r.choice_keys IS NOT NULL", $p) as $row) {
            $answered++;
            foreach (array_filter(explode(',', (string)$row['choice_keys'])) as $k) {
                $counts[$k] = ($counts[$k] ?? 0) + 1;
            }
        }
        $options = [];
        foreach ($choice['options'] as $o) {
            $n = $counts[$o['key']] ?? 0;
            unset($counts[$o['key']]);
            $options[] = ['key' => $o['key'], 'label' => $o['fr'], 'count' => $n, 'pct' => $answered ? round($n * 100 / $answered, 1) : 0.0];
        }
        // Options supprimées depuis, mais présentes dans d'anciennes réponses.
        foreach ($counts as $k => $n) {
            $options[] = ['key' => $k, 'label' => $k . ' (option retirée)', 'count' => $n, 'pct' => $answered ? round($n * 100 / $answered, 1) : 0.0];
        }
        return ['label' => $choice['label'], 'enabled' => (bool)$choice['enabled'], 'answered' => $answered, 'options' => $options];
    }

    /* ---------------- Export ---------------- */

    public static function exportRows(array $q): array
    {
        [$where, $p] = self::filters($q);
        $rows = Db::all(
            "SELECT r.*, c.code AS campaign_code, c.name AS campaign_name FROM nps_responses r
             JOIN nps_campaigns c ON c.id = r.campaign_id WHERE $where ORDER BY r.created_at DESC, r.id DESC",
            $p
        );
        $tz = new DateTimeZone((string) Config::get('timezone', 'Europe/Zurich'));
        $presented = array_map([self::class, 'present'], $rows);
        // Autant de colonnes Question/Réponse que la réponse qui en a le plus (minimum 3).
        $maxQ = 3;
        $hasDeclared = false;
        foreach ($presented as $x) {
            $maxQ = max($maxQ, count($x['qa']));
            $hasDeclared = $hasDeclared || $x['declaredLastname'] || $x['declaredFirstname'] || $x['declaredEmail'];
        }
        // Colonne de la question à choix multiple, si elle est posée ou l'a été.
        $choiceSetting = Settings::survey()['choice'] ?? null;
        $anyChoice = (bool) array_filter($presented, fn($x) => $x['choice'] !== null);
        $choiceHeader = ($anyChoice || !empty($choiceSetting['enabled'])) ? ($choiceSetting['label'] ?? 'Choix multiple') : null;
        $out = [];
        foreach ($rows as $k => $r) {
            $x = $presented[$k];
            $local = (new DateTime($r['created_at'], new DateTimeZone('UTC')))->setTimezone($tz)->format('Y-m-d H:i');
            $line = [
                'ID réponse'          => $x['publicId'],
                'Date'                => $local,
                'Campagne'            => $x['campaignCode'],
            ];
            if ($hasDeclared) {
                // Coordonnées saisies par le client (étape « Vos coordonnées », si elle a été utilisée).
                $line['Nom saisi'] = $x['declaredLastname'];
                $line['Prénom saisi'] = $x['declaredFirstname'];
                $line['Email saisi'] = $x['declaredEmail'];
            }
            $line += [
                // Fiche contact HubSpot : remplies à la synchronisation (vides tant que HubSpot n'est pas connecté).
                'ID contact HubSpot'  => $x['contactId'],
                'Nom (HubSpot)'       => $x['contactLastname'],
                'Prénom (HubSpot)'    => $x['contactFirstname'],
                'Email (HubSpot)'     => $x['contactEmail'],
                'Entreprise (HubSpot)' => $x['company'],
                'Langue'              => strtoupper($x['language']),
                'Note'                => $x['score'],
                'Segment'             => $x['segmentLabel'],
            ];
            for ($i = 0; $i < $maxQ; $i++) {
                $line['Question ' . ($i + 1)] = $x['qa'][$i]['question'] ?? '';
                $line['Réponse ' . ($i + 1)] = $x['qa'][$i]['answer'] ?? '';
            }
            if ($choiceHeader !== null) {
                $line[$choiceHeader] = $x['choice'] ? implode(', ', $x['choice']['labels']) : '';
            }
            $line['Case témoignage'] = $x['testimonialLabel'];
            $line['Version questionnaire'] = $x['surveyVersion'];
            $line['Statut HubSpot'] = self::SYNC_LABELS[$x['syncStatus']] ?? $x['syncStatus'];
            $line['Fiche HubSpot'] = $x['hubspotUrl'];
            $out[] = $line;
        }
        return $out;
    }

    /** Envoie un CSV compatible Excel (UTF-8 avec BOM, séparateur point-virgule). */
    public static function sendCsv(array $rows, string $filename): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $fh = fopen('php://output', 'w');
        fwrite($fh, "\xEF\xBB\xBF");
        if ($rows) {
            fputcsv($fh, array_keys($rows[0]), ';', '"', '');
            foreach ($rows as $row) {
                // Neutralise les formules (=, +, -, @) pour éviter toute injection dans Excel.
                fputcsv($fh, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, array_values($row)), ';', '"', '');
            }
        } else {
            fwrite($fh, "Aucune réponse\n");
        }
        fclose($fh);
    }

    /* ---------------- Campagnes ---------------- */

    public static function campaigns(): array
    {
        $rows = Db::all('SELECT c.*, (SELECT COUNT(*) FROM nps_responses r WHERE r.campaign_id = c.id) AS responses FROM nps_campaigns c ORDER BY c.id DESC');
        return array_map(fn($c) => [
            'id'           => (int)$c['id'],
            'code'         => $c['code'],
            'name'         => $c['name'],
            'isActive'     => (int)$c['is_active'] === 1,
            'invitedCount' => $c['invited_count'] === null ? null : (int)$c['invited_count'],
            'startsAt'     => self::iso($c['starts_at']),
            'endsAt'       => self::iso($c['ends_at']),
            'responses'    => (int)$c['responses'],
            'createdAt'    => self::iso($c['created_at']),
        ], $rows);
    }

    public static function saveCampaign(array $b, ?int $id): array
    {
        $code = trim((string)($b['code'] ?? ''));
        $name = trim((string)($b['name'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_-]{2,40}$/', $code)) {
            throw new HttpError(422, 'invalid_code', 'Code campagne : 2 à 40 caractères (lettres, chiffres, - et _).');
        }
        if ($name === '' || mb_strlen($name) > 120) {
            throw new HttpError(422, 'invalid_name', 'Le nom de la campagne est obligatoire (120 caractères maximum).');
        }
        $toUtc = function ($v) {
            if (empty($v)) {
                return null;
            }
            $t = strtotime((string)$v);
            if ($t === false) {
                throw new HttpError(422, 'invalid_date', 'Date de campagne invalide.');
            }
            return gmdate('Y-m-d H:i:s', $t);
        };
        $row = [
            'code'          => $code,
            'name'          => $name,
            'is_active'     => !empty($b['isActive']) ? 1 : 0,
            'invited_count' => isset($b['invitedCount']) && $b['invitedCount'] !== '' && $b['invitedCount'] !== null ? max(0, (int)$b['invitedCount']) : null,
            'starts_at'     => $toUtc($b['startsAt'] ?? null),
            'ends_at'       => $toUtc($b['endsAt'] ?? null),
        ];
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            if ($row['is_active']) {
                // Une seule campagne active à la fois : c'est elle qui reçoit les réponses.
                Db::exec('UPDATE nps_campaigns SET is_active = 0' . ($id ? ' WHERE id <> ' . (int)$id : ''));
            }
            if ($id) {
                if (!Db::one('SELECT id FROM nps_campaigns WHERE id = ?', [$id])) {
                    throw new HttpError(404, 'not_found');
                }
                Db::update('nps_campaigns', $row, 'id = :id', [':id' => $id]);
            } else {
                $id = Db::insert('nps_campaigns', $row + ['created_at' => Db::now()]);
            }
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            if (Db::isUniqueViolation($e)) {
                throw new HttpError(409, 'code_taken', 'Ce code de campagne existe déjà.');
            }
            throw $e;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        foreach (self::campaigns() as $c) {
            if ($c['id'] === $id) {
                return $c;
            }
        }
        throw new HttpError(500, 'server_error');
    }

    public static function auditLog(): array
    {
        return Db::all(
            'SELECT l.id, l.action, l.target, l.created_at AS createdAt, a.username
             FROM nps_audit_log l LEFT JOIN nps_admins a ON a.id = l.admin_id
             ORDER BY l.id DESC LIMIT 200'
        );
    }
}
