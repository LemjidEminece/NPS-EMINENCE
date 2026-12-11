<?php
declare(strict_types=1);

/**
 * Met à jour la structure d'une base déjà installée (ex. passage à la V31 : coordonnées).
 * Sans risque à relancer.  Usage : php tools/migrate.php
 * Sans SSH : importer sql/migrations/2026-12-v31-coordonnees.mysql.sql dans phpMyAdmin.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../src/boot.php';

$log = Migrations::run();
echo $log ? implode("\n", $log) . "\n" : "Base déjà à jour.\n";
