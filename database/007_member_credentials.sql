-- Apply manually, once; additive only. Existing access records are preserved.
CREATE TABLE IF NOT EXISTS member_credentials (
    email VARCHAR(254) NOT NULL PRIMARY KEY,
    password_hash VARCHAR(255) CHARACTER SET ascii NOT NULL,
    must_change BOOLEAN NOT NULL DEFAULT 1,
    temporary_until DATETIME NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
