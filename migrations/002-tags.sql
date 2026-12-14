-- A matter's tags, as typed (JSON list of strings); matched ignoring case and accents in the service.
ALTER TABLE matters ADD COLUMN tags JSONB NOT NULL DEFAULT '[]';
