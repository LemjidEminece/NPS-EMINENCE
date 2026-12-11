-- Eminence Group — NPS : schéma MySQL / MariaDB (utf8mb4).
-- Importer via phpMyAdmin (Infomaniak) ou lancer : php tools/install.php

CREATE TABLE IF NOT EXISTS nps_campaigns (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code          VARCHAR(40)  NOT NULL,
  name          VARCHAR(120) NOT NULL,
  is_active     TINYINT(1)   NOT NULL DEFAULT 0,
  invited_count INT UNSIGNED NULL,
  starts_at     DATETIME     NULL,
  ends_at       DATETIME     NULL,
  created_at    DATETIME     NOT NULL,
  UNIQUE KEY uq_campaign_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nps_settings (
  setting_key   VARCHAR(64) NOT NULL PRIMARY KEY,
  setting_value LONGTEXT    NOT NULL,
  updated_at    DATETIME    NOT NULL,
  updated_by    INT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nps_responses (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  public_id           CHAR(32)     NOT NULL,
  campaign_id         INT UNSIGNED NOT NULL,
  hubspot_contact_id  VARCHAR(32)  NOT NULL,
  language            VARCHAR(5)   NOT NULL,
  score               TINYINT UNSIGNED NOT NULL,
  segment             VARCHAR(16)  NOT NULL,
  answer_1            TEXT NULL,
  answer_2            TEXT NULL,
  answer_3            TEXT NULL,
  questions_json      TEXT NOT NULL,
  answers_json        TEXT NULL,
  choices_json        TEXT NULL,
  choice_keys         VARCHAR(700) NULL,
  testimonial_choice  VARCHAR(20)  NULL,
  consent_mode        VARCHAR(10)  NULL,
  survey_version      VARCHAR(40)  NOT NULL,
  contact_email       VARCHAR(190) NULL,
  contact_firstname   VARCHAR(120) NULL,
  contact_lastname    VARCHAR(120) NULL,
  company_name        VARCHAR(190) NULL,
  owner_id            VARCHAR(32)  NULL,
  declared_lastname   VARCHAR(150) NULL,
  declared_firstname  VARCHAR(150) NULL,
  declared_email      VARCHAR(254) NULL,
  hubspot_sync_status VARCHAR(16)  NOT NULL DEFAULT 'pending',
  hubspot_sync_error  TEXT NULL,
  hubspot_synced_at   DATETIME NULL,
  hubspot_note_id     VARCHAR(32)  NULL,
  ip_hash             CHAR(64)     NULL,
  user_agent          VARCHAR(255) NULL,
  created_at          DATETIME     NOT NULL,
  UNIQUE KEY uq_response_public (public_id),
  UNIQUE KEY uq_response_contact (campaign_id, hubspot_contact_id),
  KEY ix_response_created (created_at),
  KEY ix_response_segment (segment),
  CONSTRAINT fk_response_campaign FOREIGN KEY (campaign_id) REFERENCES nps_campaigns(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nps_admins (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(80)  NOT NULL,
  display_name  VARCHAR(120) NULL,
  email         VARCHAR(190) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          VARCHAR(16)  NOT NULL DEFAULT 'viewer',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  last_login_at DATETIME     NULL,
  created_at    DATETIME     NOT NULL,
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nps_admin_tokens (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_id   INT UNSIGNED NOT NULL,
  token_hash CHAR(64)     NOT NULL,
  expires_at DATETIME     NOT NULL,
  created_at DATETIME     NOT NULL,
  UNIQUE KEY uq_token_hash (token_hash),
  CONSTRAINT fk_token_admin FOREIGN KEY (admin_id) REFERENCES nps_admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nps_rate_limits (
  bucket   VARCHAR(100) NOT NULL PRIMARY KEY,
  hits     INT UNSIGNED NOT NULL,
  reset_at INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nps_audit_log (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_id   INT UNSIGNED NULL,
  action     VARCHAR(40)  NOT NULL,
  target     VARCHAR(190) NULL,
  created_at DATETIME     NOT NULL,
  KEY ix_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
