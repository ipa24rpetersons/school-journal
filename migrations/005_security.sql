-- 005_drosiba.sql
-- 1) Saliktās atslēgas: nevar sajaukt dažādu skolu datus
-- 2) Row-Level Security: katra skola redz tikai savus datus

BEGIN;

-- 1. Katrā tabulā (id, skola_id) pāris jābūt unikālam,
--    lai uz to varētu atsaukties no citām tabulām
ALTER TABLE skolotaji  ADD CONSTRAINT skolotaji_id_skola_uq  UNIQUE (id, skola_id);
ALTER TABLE klases     ADD CONSTRAINT klases_id_skola_uq     UNIQUE (id, skola_id);
ALTER TABLE skoleni    ADD CONSTRAINT skoleni_id_skola_uq    UNIQUE (id, skola_id);
ALTER TABLE prieksmeti ADD CONSTRAINT prieksmeti_id_skola_uq UNIQUE (id, skola_id);

-- Saliktās ārējās atslēgas: ieraksts un tā saistītie ieraksti ir vienā skolā
ALTER TABLE klases ADD CONSTRAINT klases_audzinatajs_skola_fk
    FOREIGN KEY (audzinatajs_id, skola_id) REFERENCES skolotaji (id, skola_id);

ALTER TABLE skoleni ADD CONSTRAINT skoleni_klase_skola_fk
    FOREIGN KEY (klase_id, skola_id) REFERENCES klases (id, skola_id);

ALTER TABLE atzimes
    ADD CONSTRAINT atzimes_skolens_skola_fk
        FOREIGN KEY (skolens_id, skola_id) REFERENCES skoleni (id, skola_id),
    ADD CONSTRAINT atzimes_prieksmets_skola_fk
        FOREIGN KEY (prieksmets_id, skola_id) REFERENCES prieksmeti (id, skola_id),
    ADD CONSTRAINT atzimes_skolotajs_skola_fk
        FOREIGN KEY (skolotajs_id, skola_id) REFERENCES skolotaji (id, skola_id);

ALTER TABLE kavejumi
    ADD CONSTRAINT kavejumi_skolens_skola_fk
        FOREIGN KEY (skolens_id, skola_id) REFERENCES skoleni (id, skola_id),
    ADD CONSTRAINT kavejumi_prieksmets_skola_fk
        FOREIGN KEY (prieksmets_id, skola_id) REFERENCES prieksmeti (id, skola_id);

ALTER TABLE stundu_saraksts
    ADD CONSTRAINT stundu_klase_skola_fk
        FOREIGN KEY (klase_id, skola_id) REFERENCES klases (id, skola_id),
    ADD CONSTRAINT stundu_prieksmets_skola_fk
        FOREIGN KEY (prieksmets_id, skola_id) REFERENCES prieksmeti (id, skola_id),
    ADD CONSTRAINT stundu_skolotajs_skola_fk
        FOREIGN KEY (skolotajs_id, skola_id) REFERENCES skolotaji (id, skola_id);

-- 2. Lietotnes loma BEZ superlietotāja tiesībām
--    (superlietotājam RLS nedarbojas, tāpēc lietotne nedrīkst pieslēgties kā "journal")
CREATE ROLE lietotne LOGIN PASSWORD 'lietotne_dev';
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO lietotne;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO lietotne;

-- 3. RLS: ieraksts ir redzams tikai tad, ja tā skola_id sakrīt ar sesijas iestatījumu app.skola_id
DO $$
DECLARE
    t TEXT;
BEGIN
    FOREACH t IN ARRAY ARRAY['skolotaji','klases','skoleni','prieksmeti',
                             'atzimes','kavejumi','stundu_saraksts']
    LOOP
        EXECUTE format('ALTER TABLE %I ENABLE ROW LEVEL SECURITY', t);
        EXECUTE format(
            'CREATE POLICY skolas_izolacija ON %I TO lietotne
             USING (skola_id = NULLIF(current_setting(''app.skola_id'', true), '''')::int)
             WITH CHECK (skola_id = NULLIF(current_setting(''app.skola_id'', true), '''')::int)',
            t);
    END LOOP;
END $$;

-- pati skolu tabula: redzama tikai savas skolas rinda
ALTER TABLE skolas ENABLE ROW LEVEL SECURITY;
CREATE POLICY skolas_izolacija ON skolas TO lietotne
    USING (id = NULLIF(current_setting('app.skola_id', true), '')::int);

COMMIT;