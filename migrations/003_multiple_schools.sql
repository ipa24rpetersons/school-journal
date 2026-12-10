BEGIN;

CREATE TABLE skolas (
    id         SERIAL PRIMARY KEY,
    nosaukums  TEXT NOT NULL UNIQUE
);

INSERT INTO skolas (id, nosaukums) VALUES (1, '1. vidusskola');
SELECT setval('skolas_id_seq', 1);

ALTER TABLE skolotaji       ADD COLUMN skola_id INTEGER REFERENCES skolas(id);
ALTER TABLE klases          ADD COLUMN skola_id INTEGER REFERENCES skolas(id);
ALTER TABLE skoleni         ADD COLUMN skola_id INTEGER REFERENCES skolas(id);
ALTER TABLE prieksmeti      ADD COLUMN skola_id INTEGER REFERENCES skolas(id);
ALTER TABLE atzimes         ADD COLUMN skola_id INTEGER REFERENCES skolas(id);
ALTER TABLE kavejumi        ADD COLUMN skola_id INTEGER REFERENCES skolas(id);
ALTER TABLE stundu_saraksts ADD COLUMN skola_id INTEGER REFERENCES skolas(id);

UPDATE skolotaji       SET skola_id = 1;
UPDATE klases          SET skola_id = 1;
UPDATE skoleni         SET skola_id = 1;
UPDATE prieksmeti      SET skola_id = 1;
UPDATE atzimes         SET skola_id = 1;
UPDATE kavejumi        SET skola_id = 1;
UPDATE stundu_saraksts SET skola_id = 1;

ALTER TABLE skolotaji       ALTER COLUMN skola_id SET NOT NULL;
ALTER TABLE klases          ALTER COLUMN skola_id SET NOT NULL;
ALTER TABLE skoleni         ALTER COLUMN skola_id SET NOT NULL;
ALTER TABLE prieksmeti      ALTER COLUMN skola_id SET NOT NULL;
ALTER TABLE atzimes         ALTER COLUMN skola_id SET NOT NULL;
ALTER TABLE kavejumi        ALTER COLUMN skola_id SET NOT NULL;
ALTER TABLE stundu_saraksts ALTER COLUMN skola_id SET NOT NULL;

ALTER TABLE klases     DROP CONSTRAINT klases_nosaukums_key;
ALTER TABLE klases     ADD CONSTRAINT klases_skola_nosaukums_unikals UNIQUE (skola_id, nosaukums);

ALTER TABLE prieksmeti DROP CONSTRAINT prieksmeti_nosaukums_key;
ALTER TABLE prieksmeti ADD CONSTRAINT prieksmeti_skola_nosaukums_unikals UNIQUE (skola_id, nosaukums);

CREATE INDEX idx_skolotaji_skola  ON skolotaji(skola_id);
CREATE INDEX idx_klases_skola     ON klases(skola_id);
CREATE INDEX idx_skoleni_skola    ON skoleni(skola_id);
CREATE INDEX idx_atzimes_skola    ON atzimes(skola_id);
CREATE INDEX idx_kavejumi_skola   ON kavejumi(skola_id);
CREATE INDEX idx_stundu_skola     ON stundu_saraksts(skola_id);

COMMIT;