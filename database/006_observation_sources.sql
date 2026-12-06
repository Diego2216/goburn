-- Apply once after 005. Existing records remain untouched.
ALTER TABLE observations ADD COLUMN source_label VARCHAR(120) NOT NULL DEFAULT 'Consulta manual',
    ADD COLUMN source_url VARCHAR(2048) NULL;
