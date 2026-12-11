<?php
declare(strict_types=1);

/**
 * Crée dans HubSpot le groupe « NPS Eminence » et les propriétés contact utilisées par l'API.
 *   php tools/hubspot_setup.php
 */
if (PHP_SAPI !== 'cli') {
    exit("CLI uniquement.\n");
}
require __DIR__ . '/../src/boot.php';

if (!HubSpot::enabled()) {
    exit("HubSpot n'est pas activé : renseigner hubspot.enabled et hubspot.access_token dans config.php.\n");
}
foreach (HubSpot::setupProperties() as $line) {
    echo $line . "\n";
}
