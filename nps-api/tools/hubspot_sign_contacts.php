<?php
declare(strict_types=1);

/**
 * Option de sécurité « liens signés » : écrit dans chaque contact HubSpot la signature de son lien
 * (propriété hubspot.signature_property). L'email HubSpot ajoute alors &sig={{ contact.nps_link_signature }}.
 *
 *   php tools/hubspot_sign_contacts.php            → tous les contacts
 *   php tools/hubspot_sign_contacts.php --dry-run  → compte sans rien écrire
 *
 * Changer app_secret invalide toutes les signatures : relancer alors ce script.
 */
if (PHP_SAPI !== 'cli') {
    exit("CLI uniquement.\n");
}
require __DIR__ . '/../src/boot.php';

$prop = Config::get('hubspot.signature_property');
if (!HubSpot::enabled() || !$prop) {
    exit("HubSpot désactivé ou hubspot.signature_property vide.\n");
}
$dry = in_array('--dry-run', $argv, true);
$after = null;
$count = 0;
do {
    [$s, $d] = HubSpot::request('GET', '/crm/v3/objects/contacts?limit=100&properties=' . rawurlencode($prop) . ($after ? '&after=' . rawurlencode($after) : ''));
    if ($s >= 300) {
        exit("Erreur HubSpot HTTP $s : " . ($d['message'] ?? '') . "\n");
    }
    $inputs = [];
    foreach ($d['results'] ?? [] as $c) {
        $sig = Survey::signature((string)$c['id']);
        if (($c['properties'][$prop] ?? null) !== $sig) {
            $inputs[] = ['id' => (string)$c['id'], 'properties' => [$prop => $sig]];
        }
    }
    if ($inputs && !$dry) {
        [$s, $d2] = HubSpot::request('POST', '/crm/v3/objects/contacts/batch/update', ['inputs' => $inputs]);
        if ($s >= 300) {
            exit("Erreur HubSpot HTTP $s : " . ($d2['message'] ?? '') . "\n");
        }
    }
    $count += count($inputs);
    $after = $d['paging']['next']['after'] ?? null;
} while ($after);
echo ($dry ? 'À signer : ' : 'Contacts signés : ') . $count . "\n";
