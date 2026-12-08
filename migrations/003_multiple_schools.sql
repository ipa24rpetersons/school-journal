-- 003_vairakas_skolas.sql
-- Pārveido datubāzi no vienas skolas uz vairākām.
-- Izmantojam ALTER TABLE un UPDATE, nevis DROP TABLE, tāpēc vecie dati saglabājas.
-- Viss ir vienā transakcijā: ja kaut kas neizdodas, nekas netiek mainīts.

BEGIN;

-- 1. Jaunā tabula ar skolām
CREATE TABLE skolas (
    id         SERIAL PRIMARY KEY,
    nosaukums  TEXT NOT NULL UNIQUE
);

-- 2. Esošā skola kļūst par 1. skolu
INSERT INTO skolas (id, nosaukums) VALUES (1, '1. vidusskola');
-- nākamā jaunā skola dabūs id 2 (SERIAL skaitītājs jāpārliek)
SELECT setval('skolas_id_seq', 1);

-- 3. Pievienojam skola_id (sākumā drīkst būt tukšs)
ALTER TABLE skolotaji       ADD COLUMN skola_id INTEGER REFERENCES skolas(id);
ALTER TABLE klases          ADD COLUMN skola_id INTEGER REFERENCES skolas(id);
ALTER TABLE skoleni         ADD COLUMN skola_id INTEGER REFERENCES skolas(id);
ALTER TABLE prieksmeti      ADD COLUMN skola_id INTEGER REFERENCES skolas(id);
ALTER TABLE atzimes         ADD COLUMN skola_id INTEGER REFERENCES skolas(id);
ALTER TABLE kavejumi        ADD COLUMN skola_id INTEGER REFERENCES skolas(id);
ALTER TABLE stundu_saraksts ADD COLUMN skola_id INTEGER REFERENCES skolas(id);

-- 4. Visus vecos ierakstus piesaistām 1. skolai
UPDATE skolotaji       SET skola_id = 1;
UPDATE klases          SET skola_id = 1;
UPDATE skoleni         SET skola_id = 1;
UPDATE prieksmeti      SET skola_id = 1;
UPDATE atzimes         SET skola_id = 1;
UPDATE kavejumi        SET skola_id = 1;
UPDATE stundu_saraksts SET skola_id = 1;

-- 5. Tagad skola_id ir obligāts
ALTER TABLE skolotaji       ALTER COLUMN skola_id SET NOT NULL;
ALTER TABLE klases          ALTER COLUMN skola_id SET NOT NULL;
ALTER TABLE skoleni         ALTER COLUMN skola_id SET NOT NULL;
ALTER TABLE prieksmeti      ALTER COLUMN skola_id SET NOT NULL;
ALTER TABLE atzimes         ALTER COLUMN skola_id SET NOT NULL;
ALTER TABLE kavejumi        ALTER COLUMN skola_id SET NOT NULL;
ALTER TABLE stundu_saraksts ALTER COLUMN skola_id SET NOT NULL;

-- 6. UNIQUE ierobežojumi: tagad unikāli vienas skolas ietvaros
ALTER TABLE klases     DROP CONSTRAINT klases_nosaukums_key;
ALTER TABLE klases     ADD CONSTRAINT klases_skola_nosaukums_unikals UNIQUE (skola_id, nosaukums);

ALTER TABLE prieksmeti DROP CONSTRAINT prieksmeti_nosaukums_key;
ALTER TABLE prieksmeti ADD CONSTRAINT prieksmeti_skola_nosaukums_unikals UNIQUE (skola_id, nosaukums);

-- e-pasts paliek unikāls visā sistēmā (to izmantosim pieteikšanai), tāpēc to nemainām

-- 7. Indeksi, lai vaicājumi pēc skolas būtu ātri
CREATE INDEX idx_skolotaji_skola  ON skolotaji(skola_id);
CREATE INDEX idx_klases_skola     ON klases(skola_id);
CREATE INDEX idx_skoleni_skola    ON skoleni(skola_id);
CREATE INDEX idx_atzimes_skola    ON atzimes(skola_id);
CREATE INDEX idx_kavejumi_skola   ON kavejumi(skola_id);
CREATE INDEX idx_stundu_skola     ON stundu_saraksts(skola_id);

COMMIT;