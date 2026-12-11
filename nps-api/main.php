<?php
declare(strict_types=1);

/**
 * Eminence Group — NPS API. Point d'entrée unique.
 *
 * Toutes les URL /api/* arrivent ici : .htaccess sous Apache (Infomaniak),
 * ou `php -S localhost:8080 main.php` en local.
 */

require __DIR__ . '/src/boot.php';

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$pos = strpos($uriPath, '/api/');
$path = '/' . trim($pos === false ? $uriPath : substr($uriPath, $pos + 4), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    Http::securityHeaders();
    Http::cors();

    $route = function (string $m, string $pattern) use ($method, $path): ?array {
        if ($m !== $method) {
            return null;
        }
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[0-9]+)', $pattern) . '$#';
        return preg_match($regex, $path, $mt) ? array_filter($mt, 'is_string', ARRAY_FILTER_USE_KEY) : null;
    };

    /* ---------- Public : questionnaire ---------- */
    if ($route('GET', '/survey/config') !== null) {
        Http::json(Survey::publicConfig());
    } elseif ($route('GET', '/survey/status') !== null) {
        Http::json(Survey::status($_GET));
    } elseif ($route('POST', '/survey/responses') !== null) {
        Http::json(Survey::submit(Http::body()), 201);
    } elseif ($route('GET', '/health') !== null) {
        Db::one('SELECT 1 AS ok');
        Http::json(['status' => 'ok']);

    /* ---------- Back-office : session ---------- */
    } elseif ($route('POST', '/admin/login') !== null) {
        Http::json(Auth::login(Http::body()));
    } elseif ($route('POST', '/admin/logout') !== null) {
        Auth::logout();
        Http::json(['status' => 'ok']);
    } elseif ($route('GET', '/admin/me') !== null) {
        $me = Auth::require();
        Http::json([
            'user'             => Auth::publicUser($me),
            'hubspotEnabled'   => HubSpot::enabled(),
            'publicUrl'        => Config::get('survey.public_url'),
            'requireSignature' => (bool) Config::get('survey.require_signature'),
        ]);
    } elseif ($route('POST', '/admin/password') !== null) {
        $me = Auth::require();
        Auth::changeOwnPassword($me, Http::body());
        Http::json(['status' => 'ok']);

    /* ---------- Back-office : réponses ---------- */
    } elseif ($route('GET', '/admin/stats') !== null) {
        Auth::require();
        Http::json(Admin::stats($_GET));
    } elseif ($route('GET', '/admin/responses') !== null) {
        Auth::require();
        Http::json(Admin::listResponses($_GET));
    } elseif ($p = $route('GET', '/admin/responses/{id}')) {
        Auth::require();
        Http::json(Admin::getResponse((int)$p['id']));
    } elseif ($p = $route('DELETE', '/admin/responses/{id}')) {
        $me = Auth::require('admin');
        Admin::deleteResponse((int)$p['id'], $me);
        Http::json(['status' => 'deleted']);
    } elseif ($p = $route('POST', '/admin/responses/{id}/resync')) {
        Auth::require();
        Http::json(Admin::resync((int)$p['id']));
    } elseif ($route('GET', '/admin/export') !== null) {
        $me = Auth::require();
        Auth::audit((int)$me['id'], 'export_csv', http_build_query(array_intersect_key($_GET, array_flip(['campaign', 'segment', 'from', 'to', 'q']))));
        Admin::sendCsv(Admin::exportRows($_GET), 'nps-eminence-' . gmdate('Y-m-d') . '.csv');

    /* ---------- Back-office : paramètres ---------- */
    } elseif ($route('GET', '/admin/settings') !== null) {
        Auth::require('admin');
        Http::json(['survey' => Settings::survey(), 'defaults' => Settings::defaults(), 'consentPresets' => Settings::CONSENT_PRESETS]);
    } elseif ($route('PUT', '/admin/settings') !== null) {
        $me = Auth::require('admin');
        $saved = Settings::saveSurvey(Http::body()['survey'] ?? [], (int)$me['id']);
        Auth::audit((int)$me['id'], 'update_settings', $saved['version']);
        Http::json(['survey' => $saved]);

    /* ---------- Back-office : protection anti-robot (reCAPTCHA v3) ---------- */
    } elseif ($route('GET', '/admin/captcha') !== null) {
        Auth::require('admin');
        Http::json(Captcha::adminView());
    } elseif ($route('PUT', '/admin/captcha') !== null) {
        $me = Auth::require('admin');
        $saved = Captcha::save(Http::body(), (int)$me['id']);
        Auth::audit((int)$me['id'], 'update_captcha', $saved['enabled'] ? 'enabled' : 'disabled');
        Http::json($saved);
    } elseif ($route('POST', '/admin/captcha/test') !== null) {
        Auth::require('admin');
        Http::json(Captcha::test(Http::body()['token'] ?? null));

    /* ---------- Back-office : campagnes ---------- */
    } elseif ($route('GET', '/admin/campaigns') !== null) {
        Auth::require();
        Http::json(Admin::campaigns());
    } elseif ($route('POST', '/admin/campaigns') !== null) {
        $me = Auth::require('admin');
        $c = Admin::saveCampaign(Http::body(), null);
        Auth::audit((int)$me['id'], 'create_campaign', $c['code']);
        Http::json($c, 201);
    } elseif ($p = $route('PUT', '/admin/campaigns/{id}')) {
        $me = Auth::require('admin');
        $c = Admin::saveCampaign(Http::body(), (int)$p['id']);
        Auth::audit((int)$me['id'], 'update_campaign', $c['code']);
        Http::json($c);

    /* ---------- Back-office : comptes ---------- */
    } elseif ($route('GET', '/admin/users') !== null) {
        Auth::require('admin');
        Http::json(array_map([Auth::class, 'publicUser'], Db::all('SELECT * FROM nps_admins ORDER BY username')));
    } elseif ($route('POST', '/admin/users') !== null) {
        $me = Auth::require('admin');
        $u = Auth::createUser(Http::body());
        Auth::audit((int)$me['id'], 'create_user', $u['username']);
        Http::json($u, 201);
    } elseif ($p = $route('PUT', '/admin/users/{id}')) {
        $me = Auth::require('admin');
        $u = Auth::updateUser((int)$p['id'], Http::body(), $me);
        Auth::audit((int)$me['id'], 'update_user', $u['username']);
        Http::json($u);
    } elseif ($route('GET', '/admin/audit') !== null) {
        Auth::require('admin');
        Http::json(Admin::auditLog());

    /* ---------- Dashboard Sales (lecture seule, clé d'API) ---------- */
    } elseif ($route('GET', '/sales/responses') !== null || $route('GET', '/sales/stats') !== null) {
        $key = (string)($_SERVER['HTTP_X_API_KEY'] ?? '');
        $ok = false;
        foreach ((array) Config::get('sales_api.keys', []) as $k) {
            if (is_string($k) && strlen($k) >= 24 && hash_equals($k, $key)) {
                $ok = true;
            }
        }
        if (!$ok) {
            throw new HttpError(401, 'invalid_api_key');
        }
        $q = $_GET;
        if (!empty($q['campaign']) && !ctype_digit((string)$q['campaign'])) {
            $c = Db::one('SELECT id FROM nps_campaigns WHERE code = ?', [(string)$q['campaign']]);
            $q['campaign'] = $c ? (int)$c['id'] : -1;
        }
        if (str_ends_with($path, '/stats')) {
            Http::json(Admin::stats($q));
        } elseif (($q['format'] ?? 'json') === 'csv') {
            Admin::sendCsv(Admin::exportRows($q), 'nps-eminence-sales.csv');
        } else {
            Http::json(Admin::exportRows($q));
        }
    } else {
        throw new HttpError(404, 'not_found');
    }
} catch (HttpError $e) {
    $payload = ['error' => $e->errorCode];
    if ($e->getMessage() !== $e->errorCode) {
        $payload['message'] = $e->getMessage();
    }
    Http::json($payload, $e->getCode() ?: 400);
} catch (Throwable $e) {
    error_log('[nps-api] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $payload = ['error' => 'server_error'];
    if (class_exists('Config', false) && Config::isDev()) {
        $payload['message'] = $e->getMessage();
    }
    if (!headers_sent()) {
        Http::json($payload, 500);
    }
}
