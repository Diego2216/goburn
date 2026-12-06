-- Apply once after 004. Back up the database first.
CREATE TABLE creative_previews (
    analysis_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    mime_type VARCHAR(32) NOT NULL,
    image_data MEDIUMBLOB NOT NULL,
    source_url VARCHAR(2048) NOT NULL,
    rights_note VARCHAR(240) NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT creative_analysis_fk FOREIGN KEY (analysis_id) REFERENCES analyses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
