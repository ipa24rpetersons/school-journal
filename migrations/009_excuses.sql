BEGIN;

CREATE TABLE attaisinajumi (
    id            SERIAL PRIMARY KEY,
    skola_id      INTEGER NOT NULL REFERENCES skolas(id),
    skolens_id    INTEGER NOT NULL,
    datums_no     DATE NOT NULL,
    datums_lidz   DATE NOT NULL,
    iemesls       TEXT NOT NULL CHECK (length(trim(iemesls)) BETWEEN 3 AND 500),
    iesniedza_id  INTEGER REFERENCES lietotaji(id),
    izveidots     TIMESTAMPTZ NOT NULL DEFAULT now(),
    CHECK (datums_lidz >= datums_no),
    FOREIGN KEY (skolens_id, skola_id) REFERENCES skoleni (id, skola_id)
);

CREATE INDEX idx_attaisinajumi_skolens ON attaisinajumi (skolens_id, datums_no, datums_lidz);

GRANT SELECT, INSERT ON attaisinajumi TO lietotne;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO lietotne;

ALTER TABLE attaisinajumi ENABLE ROW LEVEL SECURITY;

CREATE POLICY skolas_izolacija ON attaisinajumi TO lietotne
    USING (skola_id = NULLIF(current_setting('app.skola_id', true), '')::int)
    WITH CHECK (skola_id = NULLIF(current_setting('app.skola_id', true), '')::int);

CREATE POLICY lomu_lasisana ON attaisinajumi AS RESTRICTIVE FOR SELECT TO lietotne
USING (
    current_setting('app.loma', true) IN ('administrators', 'skolotajs')
    OR (current_setting('app.loma', true) IN ('skolens', 'vecaks')
        AND skolens_id IN (SELECT pasreizejais_skolens_ids()))
);

CREATE POLICY lomu_rakstisana ON attaisinajumi AS RESTRICTIVE FOR INSERT TO lietotne
WITH CHECK (
    current_setting('app.loma', true) IN ('administrators', 'skolotajs')
    OR (current_setting('app.loma', true) IN ('skolens', 'vecaks')
        AND skolens_id IN (SELECT pasreizejais_skolens_ids()))
);

CREATE FUNCTION auto_attaisinat_kavejumu() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM attaisinajumi a
         WHERE a.skolens_id = NEW.skolens_id
           AND a.skola_id = NEW.skola_id
           AND NEW.datums BETWEEN a.datums_no AND a.datums_lidz
    ) THEN
        NEW.attaisnots := true;
    END IF;
    RETURN NEW;
END $$;

CREATE TRIGGER kavejums_auto_attaisinat
BEFORE INSERT ON kavejumi
FOR EACH ROW EXECUTE FUNCTION auto_attaisinat_kavejumu();

CREATE FUNCTION attaisinat_esosos_kavejumus() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    UPDATE kavejumi
       SET attaisnots = true
     WHERE skolens_id = NEW.skolens_id
       AND skola_id = NEW.skola_id
       AND datums BETWEEN NEW.datums_no AND NEW.datums_lidz
       AND NOT attaisnots;
    RETURN NEW;
END $$;

CREATE TRIGGER attaisinajums_atjaunina_kavejumus
AFTER INSERT ON attaisinajumi
FOR EACH ROW EXECUTE FUNCTION attaisinat_esosos_kavejumus();

COMMIT;