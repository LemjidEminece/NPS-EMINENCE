<?php
declare(strict_types=1);

/**
 * Génère un nouveau mot de passe pour un compte du back-office (accès perdu, compte bloqué…).
 *
 *   php tools/reset_password.php --id=1
 *   php tools/reset_password.php --user=prenom.nom
 *   php tools/reset_password.php --id=1 --password='MotDePasseChoisi12+'
 *
 * Sans --password, un mot de passe aléatoire de 20 caractères est généré et affiché une seule fois.
 * Le compte est réactivé et ses sessions ouvertes sont fermées.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../src/boot.php';

$opts = getopt('', ['id::', 'user::', 'password::']);
if (!empty($opts['id'])) {
    $admin = Db::one('SELECT * FROM nps_admins WHERE id = ?', [(int)$opts['id']]);
} elseif (!empty($opts['user'])) {
    $admin = Db::one('SELECT * FROM nps_admins WHERE username = ?', [(string)$opts['user']]);
} else {
    fwrite(STDERR, "Préciser --id=… ou --user=…\n");
    foreach (Db::all('SELECT id, username, role, is_active FROM nps_admins ORDER BY id') as $a) {
        fwrite(STDERR, sprintf("  id %d  %-24s %-6s %s\n", $a['id'], $a['username'], $a['role'], $a['is_active'] ? 'actif' : 'désactivé'));
    }
    exit(1);
}
if (!$admin) {
    fwrite(STDERR, "Compte introuvable.\n");
    exit(1);
}

if (!empty($opts['password'])) {
    $password = (string)$opts['password'];
} else {
    // Alphabet sans caractères ambigus (0/O, 1/l/I).
    $alphabet = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789-_';
    $password = '';
    for ($i = 0; $i < 20; $i++) {
        $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
}

try {
    Auth::validatePassword($password);
} catch (HttpError $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

Db::update('nps_admins', ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'is_active' => 1], 'id = :id', [':id' => (int)$admin['id']]);
Db::exec('DELETE FROM nps_admin_tokens WHERE admin_id = ?', [(int)$admin['id']]);
Auth::audit(null, 'reset_password_cli', $admin['username']);

echo "Mot de passe réinitialisé pour {$admin['username']} (id {$admin['id']}).\n";
if (empty($opts['password'])) {
    echo "Nouveau mot de passe : $password\n";
    echo "Il ne sera plus affiché : notez-le, puis changez-le dans le back-office (Mon compte).\n";
}
