-- NPS Eminence — plus de 3 questions par catégorie : toutes les réponses sont stockées en JSON.
-- À importer une seule fois dans phpMyAdmin (équivalent : php tools/migrate.php).
ALTER TABLE nps_responses ADD COLUMN answers_json TEXT NULL AFTER questions_json;
