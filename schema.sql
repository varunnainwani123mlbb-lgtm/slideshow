-- Import this file in phpMyAdmin after creating the database `visitor_slideshow`
-- (collation utf8mb4_unicode_ci).

CREATE TABLE IF NOT EXISTS visitors (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  token_hash    CHAR(64)     NOT NULL,           -- sha256 of the random cookie value
  name          VARCHAR(60)  NOT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_visitors_token (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS photos (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  visitor_id    INT UNSIGNED NOT NULL,
  filename      VARCHAR(64)  NOT NULL,           -- random name, original name is never stored
  width         SMALLINT UNSIGNED NOT NULL,
  height        SMALLINT UNSIGNED NOT NULL,
  bytes         INT UNSIGNED NOT NULL,
  consent_at    DATETIME     NOT NULL,           -- when the visitor ticked the consent box
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_photos_filename (filename),
  KEY idx_photos_visitor (visitor_id, id),
  KEY idx_photos_created (created_at),
  CONSTRAINT fk_photos_visitor FOREIGN KEY (visitor_id)
    REFERENCES visitors (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
