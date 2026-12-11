-- Eminence Group — NPS : schéma SQLite (tests locaux uniquement).

CREATE TABLE IF NOT EXISTS nps_campaigns (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  code          TEXT NOT NULL UNIQUE,
  name          TEXT NOT NULL,
  is_active     INTEGER NOT NULL DEFAULT 0,
  invited_count INTEGER NULL,
  starts_at     TEXT NULL,
  ends_at       TEXT NULL,
  created_at    TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS nps_settings (
  setting_key   TEXT PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at    TEXT NOT NULL,
  updated_by    INTEGER NULL
);

CREATE TABLE IF NOT EXISTS nps_responses (
  id                  INTEGER PRIMARY KEY AUTOINCREMENT,
  public_id           TEXT NOT NULL UNIQUE,
  campaign_id         INTEGER NOT NULL REFERENCES nps_campaigns(id),
  hubspot_contact_id  TEXT NOT NULL,
  language            TEXT NOT NULL,
  score               INTEGER NOT NULL,
  segment             TEXT NOT NULL,
  answer_1            TEXT NULL,
  answer_2            TEXT NULL,
  answer_3            TEXT NULL,
  questions_json      TEXT NOT NULL,
  answers_json        TEXT NULL,
  choices_json        TEXT NULL,
  choice_keys         TEXT NULL,
  testimonial_choice  TEXT NULL,
  consent_mode        TEXT NULL,
  survey_version      TEXT NOT NULL,
  contact_email       TEXT NULL,
  contact_firstname   TEXT NULL,
  contact_lastname    TEXT NULL,
  company_name        TEXT NULL,
  owner_id            TEXT NULL,
  declared_lastname   TEXT NULL,
  declared_firstname  TEXT NULL,
  declared_email      TEXT NULL,
  hubspot_sync_status TEXT NOT NULL DEFAULT 'pending',
  hubspot_sync_error  TEXT NULL,
  hubspot_synced_at   TEXT NULL,
  hubspot_note_id     TEXT NULL,
  ip_hash             TEXT NULL,
  user_agent          TEXT NULL,
  created_at          TEXT NOT NULL,
  UNIQUE (campaign_id, hubspot_contact_id)
);
CREATE INDEX IF NOT EXISTS ix_response_created ON nps_responses(created_at);

CREATE TABLE IF NOT EXISTS nps_admins (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  username      TEXT NOT NULL UNIQUE,
  display_name  TEXT NULL,
  email         TEXT NULL,
  password_hash TEXT NOT NULL,
  role          TEXT NOT NULL DEFAULT 'viewer',
  is_active     INTEGER NOT NULL DEFAULT 1,
  last_login_at TEXT NULL,
  created_at    TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS nps_admin_tokens (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  admin_id   INTEGER NOT NULL REFERENCES nps_admins(id) ON DELETE CASCADE,
  token_hash TEXT NOT NULL UNIQUE,
  expires_at TEXT NOT NULL,
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS nps_rate_limits (
  bucket   TEXT PRIMARY KEY,
  hits     INTEGER NOT NULL,
  reset_at INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS nps_audit_log (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  admin_id   INTEGER NULL,
  action     TEXT NOT NULL,
  target     TEXT NULL,
  created_at TEXT NOT NULL
);
