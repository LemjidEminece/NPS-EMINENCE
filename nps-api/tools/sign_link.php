<?php
declare(strict_types=1);

/**
 * Affiche le lien d'un contact (utile pour un test ou un envoi manuel).
 *   php tools/sign_link.php 123456789 [fr|en]
 */
if (PHP_SAPI !== 'cli') {
    exit("CLI uniquement.\n");
}
require __DIR__ . '/../src/boot.php';

$id = $argv[1] ?? '';
if (!preg_match('/^[0-9]{1,20}$/', $id)) {
    exit("Usage : php tools/sign_link.php <ID contact HubSpot> [fr|en]\n");
}
$params = ['id' => $id];
if (!empty($argv[2])) {
    $params['lang'] = $argv[2];
}
if (Config::get('survey.require_signature')) {
    $params['sig'] = Survey::signature($id);
}
echo rtrim((string) Config::get('survey.public_url'), '/') . '/?' . http_build_query($params) . "\n";
