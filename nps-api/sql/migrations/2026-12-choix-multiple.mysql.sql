-- NPS Eminence — question à choix multiple (ex. « Leviers stratégiques 2027 »).
-- À importer une seule fois dans phpMyAdmin (équivalent : php tools/migrate.php).
ALTER TABLE nps_responses
  ADD COLUMN choices_json TEXT NULL AFTER answers_json,
  ADD COLUMN choice_keys  VARCHAR(700) NULL AFTER choices_json;
