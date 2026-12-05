CREATE TABLE entitlements (
    subscription_id VARCHAR(100) CHARACTER SET ascii PRIMARY KEY,
    email VARCHAR(254) NOT NULL,
    active BOOLEAN NOT NULL,
    effective_at VARCHAR(28) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    INDEX member_access (email, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE login_codes (
    email VARCHAR(254) PRIMARY KEY,
    digest CHAR(64) NOT NULL,
    issued_at DATETIME NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
