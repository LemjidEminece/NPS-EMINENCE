<?php
declare(strict_types=1);

/** Initialisation commune : chargement des classes et de la configuration. */

const NPS_ROOT = __DIR__ . '/..';

require __DIR__ . '/Db.php';
require __DIR__ . '/Http.php';
require __DIR__ . '/RateLimit.php';
require __DIR__ . '/Settings.php';
require __DIR__ . '/HubSpot.php';
require __DIR__ . '/Captcha.php';
require __DIR__ . '/Survey.php';
require __DIR__ . '/Auth.php';
require __DIR__ . '/Admin.php';
require __DIR__ . '/Migrations.php';

final class Config
{
    private static ?array $cfg = null;

    public static function all(): array
    {
        if (self::$cfg === null) {
            $file = getenv('NPS_CONFIG') ?: NPS_ROOT . '/config.php';
            if (!is_file($file)) {
                throw new RuntimeException('config.php manquant : copier config.example.php en config.php.');
            }
            self::$cfg = require $file;
        }
        return self::$cfg;
    }

    /** Lecture par chemin pointé : Config::get('hubspot.enabled'). */
    public static function get(string $path, $default = null)
    {
        $node = self::all();
        foreach (explode('.', $path) as $key) {
            if (!is_array($node) || !array_key_exists($key, $node)) {
                return $default;
            }
            $node = $node[$key];
        }
        return $node;
    }

    public static function isDev(): bool
    {
        return self::get('env') === 'development';
    }
}

// Aucun avertissement PHP ne doit s'afficher dans une réponse web, même avec 'env' => 'development' :
// il casserait le JSON et les exports CSV. Les messages vont dans le journal d'erreurs du serveur.
ini_set('display_errors', PHP_SAPI === 'cli' ? '1' : '0');
ini_set('log_errors', '1');

date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');
