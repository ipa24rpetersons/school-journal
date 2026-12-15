BEGIN;

ALTER TABLE attaisinajumi RENAME TO attaisnojumi;
ALTER SEQUENCE attaisinajumi_id_seq RENAME TO attaisnojumi_id_seq;
ALTER INDEX idx_attaisinajumi_skolens RENAME TO idx_attaisnojumi_skolens;

CREATE OR REPLACE FUNCTION auto_attaisinat_kavejumu() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM attaisnojumi a
         WHERE a.skolens_id = NEW.skolens_id
           AND a.skola_id = NEW.skola_id
           AND NEW.datums BETWEEN a.datums_no AND a.datums_lidz
    ) THEN
        NEW.attaisnots := true;
    END IF;
    RETURN NEW;
END $$;

ALTER FUNCTION auto_attaisinat_kavejumu() RENAME TO auto_attaisnot_kavejumu;
ALTER FUNCTION attaisinat_esosos_kavejumus() RENAME TO attaisnot_esosos_kavejumus;
ALTER TRIGGER kavejums_auto_attaisinat ON kavejumi RENAME TO kavejums_auto_attaisnot;
ALTER TRIGGER attaisinajums_atjaunina_kavejumus ON attaisnojumi RENAME TO attaisnojums_atjaunina_kavejumus;

COMMIT;