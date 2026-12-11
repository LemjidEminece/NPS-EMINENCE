<?php
declare(strict_types=1);

/**
 * Mises à jour de structure pour une base déjà installée.
 * Idempotent : chaque colonne n'est ajoutée que si elle manque.
 * Lancé par tools/install.php et tools/migrate.php.
 */
final class Migrations
{
    /** table => [colonne => [type MySQL, type SQLite]] */
    private const COLUMNS = [
        'nps_responses' => [
            // V31 — coordonnées saisies par le client à la dernière étape.
            'declared_lastname'  => ['VARCHAR(150) NULL', 'TEXT NULL'],
            'declared_firstname' => ['VARCHAR(150) NULL', 'TEXT NULL'],
            'declared_email'     => ['VARCHAR(254) NULL', 'TEXT NULL'],
            // Toutes les réponses (nombre de questions libre) ; answer_1..3 restent remplies pour la compatibilité.
            'answers_json'       => ['TEXT NULL', 'TEXT NULL'],
            // Question à choix multiple : réponse affichée (JSON) et clés « ,data,ai, » pour le filtre.
            'choices_json'       => ['TEXT NULL', 'TEXT NULL'],
            'choice_keys'        => ['VARCHAR(700) NULL', 'TEXT NULL'],
        ],
    ];

    public static function run(): array
    {
        $log = [];
        $mysql = Db::driver() === 'mysql';
        foreach (self::COLUMNS as $table => $cols) {
            $existing = self::columns($table);
            foreach ($cols as $col => [$typeMysql, $typeSqlite]) {
                if (in_array($col, $existing, true)) {
                    continue;
                }
                Db::pdo()->exec("ALTER TABLE $table ADD COLUMN $col " . ($mysql ? $typeMysql : $typeSqlite));
                $log[] = "Colonne $table.$col ajoutée.";
            }
        }
        return $log;
    }

    private static function columns(string $table): array
    {
        if (Db::driver() === 'mysql') {
            return array_column(Db::all("SHOW COLUMNS FROM $table"), 'Field');
        }
        return array_column(Db::all("PRAGMA table_info($table)"), 'name');
    }
}
