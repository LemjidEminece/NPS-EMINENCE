-- NPS Eminence — passage V31 : coordonnées saisies par le client (dernière étape).
-- À importer une seule fois dans phpMyAdmin si la base a été créée avant la V31.
-- (Équivalent : php tools/migrate.php)
ALTER TABLE nps_responses
  ADD COLUMN declared_lastname  VARCHAR(150) NULL AFTER owner_id,
  ADD COLUMN declared_firstname VARCHAR(150) NULL AFTER declared_lastname,
  ADD COLUMN declared_email     VARCHAR(254) NULL AFTER declared_firstname;
