-- Apply once after 003_analysis_page.sql; take a backup first.
CREATE TABLE advertisers (
    page_id VARCHAR(64) NOT NULL PRIMARY KEY,
    display_name VARCHAR(180) NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE analyses
    ADD COLUMN niche VARCHAR(80) NOT NULL DEFAULT '',
    ADD COLUMN language_code VARCHAR(12) NOT NULL DEFAULT '',
    ADD COLUMN offer_market VARCHAR(3) NOT NULL DEFAULT '',
    ADD COLUMN funnel_type VARCHAR(24) NOT NULL DEFAULT '',
    ADD COLUMN product_type VARCHAR(24) NOT NULL DEFAULT '',
    ADD INDEX analysis_page (page_id, published_at);
CREATE TABLE favorites (
    email VARCHAR(254) NOT NULL,
    analysis_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (email, analysis_id),
    CONSTRAINT favorites_analysis_fk FOREIGN KEY (analysis_id) REFERENCES analyses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
