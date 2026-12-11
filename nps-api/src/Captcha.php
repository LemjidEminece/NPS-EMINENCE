<?php
declare(strict_types=1);

/**
 * Protection anti-robot du questionnaire : Google reCAPTCHA v3 (invisible, sans case à cocher).
 *
 * Réglages modifiables dans le back-office (page Paramètres → « Protection anti-robot »),
 * enregistrés dans nps_settings sous la clé « captcha », séparément du contenu du questionnaire.
 * La clé secrète est chiffrée avec app_secret et n'est jamais renvoyée au navigateur.
 */
final class Captcha
{
    private const KEY = 'captcha';
    private const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';
    /** Action envoyée par le questionnaire, contrôlée à la vérification. */
    public const ACTION = 'nps_submit';
    public const TEST_ACTION = 'admin_test';

    private static function defaults(): array
    {
        return ['enabled' => false, 'site_key' => '', 'secret' => '', 'min_score' => 0.5];
    }

    /** Réglages complets, clé secrète déchiffrée : usage interne uniquement. */
    private static function settings(): array
    {
        $row = Db::one('SELECT setting_value FROM nps_settings WHERE setting_key = ?', [self::KEY]);
        $data = $row ? json_decode($row['setting_value'], true) : null;
        $s = array_merge(self::defaults(), is_array($data) ? $data : []);
        $s['secret'] = self::decrypt((string)($s['secret'] ?? ''));
        return $s;
    }

    /** Protection réellement active : activée et les deux clés renseignées. */
    private static function active(array $s): bool
    {
        return !empty($s['enabled']) && $s['site_key'] !== '' && $s['secret'] !== '';
    }

    /** Ce que reçoit le questionnaire : uniquement la clé de site, publique par nature. */
    public static function publicConfig(): ?array
    {
        $s = self::settings();
        return self::active($s) ? ['siteKey' => $s['site_key'], 'action' => self::ACTION] : null;
    }

    /** Ce que voit le back-office : jamais la clé secrète, seulement si elle est renseignée. */
    public static function adminView(): array
    {
        $s = self::settings();
        return [
            'enabled'   => (bool)$s['enabled'],
            'active'    => self::active($s),
            'siteKey'   => $s['site_key'],
            'secretSet' => $s['secret'] !== '',
            'minScore'  => (float)$s['min_score'],
            'testAction'=> self::TEST_ACTION,
        ];
    }

    /** Enregistre les réglages. Clé secrète vide = on garde celle déjà enregistrée. */
    public static function save(array $b, ?int $adminId): array
    {
        $fail = fn(string $m) => throw new HttpError(422, 'invalid_captcha_settings', $m);
        $cur = self::settings();

        $siteKey = trim((string)($b['siteKey'] ?? ''));
        if ($siteKey !== '' && !preg_match('/^[A-Za-z0-9_-]{20,100}$/', $siteKey)) {
            $fail('Clé de site invalide : copiez-la telle quelle depuis la console Google reCAPTCHA.');
        }
        $secret = trim((string)($b['secret'] ?? ''));
        if ($secret !== '' && !preg_match('/^[A-Za-z0-9_-]{20,100}$/', $secret)) {
            $fail('Clé secrète invalide : copiez-la telle quelle depuis la console Google reCAPTCHA.');
        }
        if (!empty($b['clearSecret'])) {
            $cur['secret'] = '';
        }
        if ($secret !== '') {
            $cur['secret'] = $secret;
        }
        $min = $b['minScore'] ?? 0.5;
        if (!is_numeric($min) || $min < 0.1 || $min > 0.9) {
            $fail('Score minimum : entre 0,1 (tolérant) et 0,9 (strict).');
        }
        $enabled = (bool)($b['enabled'] ?? false);
        if ($enabled && ($siteKey === '' || $cur['secret'] === '')) {
            $fail('Pour activer la protection, renseignez la clé de site et la clé secrète.');
        }

        $stored = [
            'enabled'   => $enabled,
            'site_key'  => $siteKey,
            'secret'    => self::encrypt($cur['secret']),
            'min_score' => round((float)$min, 1),
        ];
        $json = json_encode($stored, JSON_UNESCAPED_SLASHES);
        if (Db::one('SELECT setting_key FROM nps_settings WHERE setting_key = ?', [self::KEY])) {
            Db::update('nps_settings', ['setting_value' => $json, 'updated_at' => Db::now(), 'updated_by' => $adminId], 'setting_key = :k', [':k' => self::KEY]);
        } else {
            Db::insert('nps_settings', ['setting_key' => self::KEY, 'setting_value' => $json, 'updated_at' => Db::now(), 'updated_by' => $adminId]);
        }
        return self::adminView();
    }

    /**
     * Vérifie le jeton envoyé avec une réponse. Sans effet si la protection est désactivée.
     * Lève 403 captcha_failed si le jeton est absent, invalide, d'une autre action ou sous le score minimum.
     */
    public static function verifySubmission($token): void
    {
        $s = self::settings();
        if (!self::active($s)) {
            return;
        }
        $r = self::check($s, $token, self::ACTION);
        if ($r['unreachable']) {
            // Google injoignable : on n'empêche pas les vrais clients de répondre (le plafond par IP reste actif).
            error_log('[nps-api] reCAPTCHA injoignable, réponse acceptée sans vérification : ' . $r['error']);
            return;
        }
        if (!$r['ok']) {
            throw new HttpError(403, 'captcha_failed');
        }
    }

    /** Test depuis le back-office : vérifie un jeton avec les réglages enregistrés et renvoie le détail. */
    public static function test($token): array
    {
        $s = self::settings();
        if ($s['site_key'] === '' || $s['secret'] === '') {
            throw new HttpError(409, 'captcha_not_configured', 'Enregistrez d’abord la clé de site et la clé secrète.');
        }
        $r = self::check($s, $token, self::TEST_ACTION);
        unset($r['unreachable']);
        return $r;
    }

    /** @return array{ok:bool,unreachable:bool,score:?float,action:?string,hostname:?string,error:?string} */
    private static function check(array $s, $token, string $action): array
    {
        $out = ['ok' => false, 'unreachable' => false, 'score' => null, 'action' => null, 'hostname' => null, 'error' => null];
        if (!is_string($token) || $token === '' || strlen($token) > 4000) {
            $out['error'] = 'missing-input-response';
            return $out;
        }
        // Tests locaux uniquement : en développement, l'URL de vérification peut pointer vers un faux serveur.
        $url = Config::isDev() ? (string) Config::get('captcha_verify_url', self::VERIFY_URL) : self::VERIFY_URL;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['secret' => $s['secret'], 'response' => $token, 'remoteip' => Http::clientIp()]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
        ]);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($raw === false || $status >= 500) {
            $out['unreachable'] = true;
            $out['error'] = $raw === false ? curl_error($ch) : 'HTTP ' . $status;
            return $out;
        }
        $d = json_decode((string)$raw, true);
        if (!is_array($d)) {
            $out['unreachable'] = true;
            $out['error'] = 'réponse illisible';
            return $out;
        }
        $out['score'] = isset($d['score']) ? (float)$d['score'] : null;
        $out['action'] = $d['action'] ?? null;
        $out['hostname'] = $d['hostname'] ?? null;
        if (empty($d['success'])) {
            $out['error'] = implode(', ', (array)($d['error-codes'] ?? ['refusé']));
        } elseif ($out['action'] !== $action) {
            $out['error'] = 'action inattendue';
        } elseif ($out['score'] === null || $out['score'] < (float)$s['min_score']) {
            $out['error'] = 'score trop bas';
        } else {
            $out['ok'] = true;
        }
        return $out;
    }

    /* Chiffrement de la clé secrète en base (AES-256-GCM, clé dérivée de app_secret). */

    private static function cryptoKey(): string
    {
        return hash_hmac('sha256', 'captcha-secret', (string) Config::get('app_secret'), true);
    }

    private static function encrypt(string $plain): string
    {
        if ($plain === '' || !function_exists('openssl_encrypt')) {
            return $plain;
        }
        $iv = random_bytes(12);
        $tag = '';
        $c = openssl_encrypt($plain, 'aes-256-gcm', self::cryptoKey(), OPENSSL_RAW_DATA, $iv, $tag);
        return 'enc:' . base64_encode($iv . $tag . $c);
    }

    private static function decrypt(string $stored): string
    {
        if (!str_starts_with($stored, 'enc:')) {
            return $stored;
        }
        $raw = base64_decode(substr($stored, 4), true);
        if ($raw === false || strlen($raw) < 29 || !function_exists('openssl_decrypt')) {
            return '';
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::cryptoKey(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        // app_secret changé : la clé ne peut plus être lue, il faudra la ressaisir.
        return $plain === false ? '' : $plain;
    }
}
