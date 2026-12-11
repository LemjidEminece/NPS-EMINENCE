<?php
declare(strict_types=1);

/**
 * Comptes du back-office. Deux rôles :
 *  - admin  : tout, y compris paramètres, campagnes, comptes et suppression de réponses ;
 *  - viewer : consultation, statistiques et export.
 */
final class Auth
{
    public const ROLES = ['admin', 'viewer'];

    public static function login(array $b): array
    {
        $bucket = 'login:' . Http::ipHash();
        RateLimit::hit($bucket, (int) Config::get('admin.login_max_attempts', 8), 900);

        $username = trim((string)($b['username'] ?? ''));
        $password = (string)($b['password'] ?? '');
        $admin = $username === '' ? null : Db::one('SELECT * FROM nps_admins WHERE username = ?', [$username]);
        // Vérifie toujours un hash pour ne pas révéler l'existence du compte par le temps de réponse.
        $hash = $admin['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        if (!password_verify($password, $hash) || !$admin || (int)$admin['is_active'] !== 1) {
            throw new HttpError(401, 'invalid_credentials');
        }
        RateLimit::reset($bucket);

        $token = bin2hex(random_bytes(32));
        $ttl = (int) Config::get('admin.token_ttl_hours', 12) * 3600;
        Db::exec('DELETE FROM nps_admin_tokens WHERE expires_at < ?', [Db::now()]);
        Db::insert('nps_admin_tokens', [
            'admin_id'   => (int)$admin['id'],
            'token_hash' => hash('sha256', $token),
            'expires_at' => Db::now($ttl),
            'created_at' => Db::now(),
        ]);
        Db::update('nps_admins', ['last_login_at' => Db::now()], 'id = :id', [':id' => $admin['id']]);
        self::audit((int)$admin['id'], 'login', null);
        return ['token' => $token, 'expiresIn' => $ttl, 'user' => self::publicUser($admin)];
    }

    public static function logout(): void
    {
        $t = Http::bearer();
        if ($t) {
            Db::exec('DELETE FROM nps_admin_tokens WHERE token_hash = ?', [hash('sha256', $t)]);
        }
    }

    /** Renvoie l'utilisateur connecté ou lève 401 / 403. */
    public static function require(string $role = 'viewer'): array
    {
        $t = Http::bearer();
        if (!$t) {
            throw new HttpError(401, 'unauthenticated');
        }
        $u = Db::one(
            'SELECT a.* FROM nps_admin_tokens t JOIN nps_admins a ON a.id = t.admin_id
             WHERE t.token_hash = ? AND t.expires_at > ? AND a.is_active = 1',
            [hash('sha256', $t), Db::now()]
        );
        if (!$u) {
            throw new HttpError(401, 'unauthenticated');
        }
        if ($role === 'admin' && $u['role'] !== 'admin') {
            throw new HttpError(403, 'forbidden');
        }
        return $u;
    }

    public static function publicUser(array $a): array
    {
        return [
            'id'          => (int)$a['id'],
            'username'    => $a['username'],
            'displayName' => $a['display_name'],
            'email'       => $a['email'],
            'role'        => $a['role'],
            'isActive'    => (int)$a['is_active'] === 1,
            'lastLoginAt' => $a['last_login_at'],
            'createdAt'   => $a['created_at'],
        ];
    }

    public static function validatePassword(string $p): void
    {
        if (mb_strlen($p) < 12) {
            throw new HttpError(422, 'weak_password', 'Le mot de passe doit contenir au moins 12 caractères.');
        }
    }

    public static function createUser(array $b): array
    {
        $username = trim((string)($b['username'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9._@-]{3,80}$/', $username)) {
            throw new HttpError(422, 'invalid_username', 'Identifiant : 3 à 80 caractères (lettres, chiffres, . _ @ -).');
        }
        $role = in_array($b['role'] ?? '', self::ROLES, true) ? $b['role'] : 'viewer';
        self::validatePassword((string)($b['password'] ?? ''));
        try {
            $id = Db::insert('nps_admins', [
                'username'      => $username,
                'display_name'  => mb_substr(trim((string)($b['displayName'] ?? '')), 0, 120) ?: null,
                'email'         => mb_substr(trim((string)($b['email'] ?? '')), 0, 190) ?: null,
                'password_hash' => password_hash((string)$b['password'], PASSWORD_DEFAULT),
                'role'          => $role,
                'is_active'     => 1,
                'created_at'    => Db::now(),
            ]);
        } catch (PDOException $e) {
            if (Db::isUniqueViolation($e)) {
                throw new HttpError(409, 'username_taken', 'Cet identifiant existe déjà.');
            }
            throw $e;
        }
        return self::publicUser(Db::one('SELECT * FROM nps_admins WHERE id = ?', [$id]));
    }

    public static function updateUser(int $id, array $b, array $me): array
    {
        $u = Db::one('SELECT * FROM nps_admins WHERE id = ?', [$id]);
        if (!$u) {
            throw new HttpError(404, 'not_found');
        }
        $row = [];
        if (array_key_exists('displayName', $b)) {
            $row['display_name'] = mb_substr(trim((string)$b['displayName']), 0, 120) ?: null;
        }
        if (array_key_exists('email', $b)) {
            $row['email'] = mb_substr(trim((string)$b['email']), 0, 190) ?: null;
        }
        if (isset($b['role']) && in_array($b['role'], self::ROLES, true)) {
            $row['role'] = $b['role'];
        }
        if (array_key_exists('isActive', $b)) {
            $row['is_active'] = $b['isActive'] ? 1 : 0;
        }
        if (!empty($b['password'])) {
            self::validatePassword((string)$b['password']);
            $row['password_hash'] = password_hash((string)$b['password'], PASSWORD_DEFAULT);
        }
        if ($id === (int)$me['id'] && ((isset($row['role']) && $row['role'] !== 'admin') || (isset($row['is_active']) && !$row['is_active']))) {
            throw new HttpError(422, 'self_lockout', 'Vous ne pouvez pas retirer vos propres droits administrateur.');
        }
        if ($row) {
            Db::update('nps_admins', $row, 'id = :id', [':id' => $id]);
        }
        if (isset($row['password_hash']) || (isset($row['is_active']) && !$row['is_active'])) {
            Db::exec('DELETE FROM nps_admin_tokens WHERE admin_id = ?', [$id]);
        }
        return self::publicUser(Db::one('SELECT * FROM nps_admins WHERE id = ?', [$id]));
    }

    public static function changeOwnPassword(array $me, array $b): void
    {
        if (!password_verify((string)($b['currentPassword'] ?? ''), $me['password_hash'])) {
            throw new HttpError(422, 'wrong_password', 'Mot de passe actuel incorrect.');
        }
        self::validatePassword((string)($b['newPassword'] ?? ''));
        Db::update('nps_admins', ['password_hash' => password_hash((string)$b['newPassword'], PASSWORD_DEFAULT)], 'id = :id', [':id' => $me['id']]);
    }

    public static function audit(?int $adminId, string $action, ?string $target): void
    {
        Db::insert('nps_audit_log', [
            'admin_id'   => $adminId,
            'action'     => $action,
            'target'     => $target === null ? null : mb_substr($target, 0, 190),
            'created_at' => Db::now(),
        ]);
    }
}
