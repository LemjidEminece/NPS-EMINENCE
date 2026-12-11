<?php
declare(strict_types=1);

/**
 * Renvoie vers HubSpot les réponses qui n'y sont pas encore écrites.
 *
 *   php tools/hubspot_resend.php                      réponses en échec (error) ou restées en attente (pending)
 *   php tools/hubspot_resend.php --include-disabled   ajoute les réponses reçues avant l'activation de HubSpot
 *   php tools/hubspot_resend.php --dry-run            affiche seulement ce qui serait envoyé
 *   php tools/hubspot_resend.php --limit=200          nombre maximum de réponses par passage (défaut 50)
 *
 * À lancer en tâche planifiée toutes les 15 minutes (sans --include-disabled).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require __DIR__ . '/../src/boot.php';

$opts = getopt('', ['include-disabled', 'dry-run', 'limit::']);
$limit = max(1, min(1000, (int)($opts['limit'] ?? 50)));
$dry = isset($opts['dry-run']);

if (!HubSpot::enabled()) {
    exit("HubSpot n'est pas activé : renseigner hubspot.enabled et hubspot.access_token dans config.php.\n");
}

$statuses = ['error', 'pending'];
if (isset($opts['include-disabled'])) {
    $statuses[] = 'disabled';
}
$in = implode(',', array_fill(0, count($statuses), '?'));
// Une réponse « pending » de moins de 2 minutes est peut-être encore en cours d'envoi.
$rows = Db::all(
    "SELECT id, hubspot_contact_id, hubspot_sync_status FROM nps_responses
     WHERE hubspot_sync_status IN ($in) AND (hubspot_sync_status <> 'pending' OR created_at < ?)
     ORDER BY id LIMIT $limit",
    array_merge($statuses, [Db::now(-120)])
);

if (!$rows) {
    exit("Rien à renvoyer.\n");
}
$ok = 0;
$ko = 0;
foreach ($rows as $r) {
    $label = '#' . $r['id'] . ' (contact ' . $r['hubspot_contact_id'] . ', ' . $r['hubspot_sync_status'] . ')';
    if ($dry) {
        echo "À envoyer : $label\n";
        continue;
    }
    if (HubSpot::syncResponse((int)$r['id'])) {
        $ok++;
        echo "OK     $label\n";
    } else {
        $ko++;
        $err = Db::one('SELECT hubspot_sync_error FROM nps_responses WHERE id = ?', [(int)$r['id']]);
        echo "ÉCHEC  $label : " . ($err['hubspot_sync_error'] ?? '?') . "\n";
    }
}
echo $dry ? count($rows) . " réponse(s) à envoyer.\n" : "$ok envoyée(s), $ko en échec.\n";
