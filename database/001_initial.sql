CREATE TABLE analyses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    editorial_text TEXT NOT NULL,
    source_url VARCHAR(2048) NOT NULL,
    visibility ENUM('public','subscriber') NOT NULL DEFAULT 'subscriber',
    published_at DATETIME NULL COMMENT 'UTC; NULL indica rascunho',
    INDEX public_feed (visibility, published_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE observations (
    page_id VARCHAR(64) NOT NULL,
    market VARCHAR(16) NOT NULL,
    observed_at DATETIME NOT NULL COMMENT 'UTC',
    active_ads INT UNSIGNED NOT NULL,
    PRIMARY KEY (page_id, market, observed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
