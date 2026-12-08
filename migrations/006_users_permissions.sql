-- 006_lietotaji_lomas.sql
-- Lietotāji, lomas un tiesības vienas skolas iekšienē.

BEGIN;

CREATE TABLE lietotaji (
    id            SERIAL PRIMARY KEY,
    skola_id      INTEGER NOT NULL REFERENCES skolas(id),
    epasts        TEXT NOT NULL UNIQUE,
    paroles_hash  TEXT NOT NULL,   -- parole NEKAD netiek glabāta tīrā tekstā
    loma          TEXT NOT NULL CHECK (loma IN ('administrators','skolotajs','skolens','vecaks')),
    skolotajs_id  INTEGER,         -- aizpildīts, ja loma = skolotajs
    skolens_id    INTEGER,         -- aizpildīts, ja loma = skolens
    FOREIGN KEY (skolotajs_id, skola_id) REFERENCES skolotaji (id, skola_id),
    FOREIGN KEY (skolens_id, skola_id)   REFERENCES skoleni (id, skola_id),
    CHECK (
        (loma = 'skolotajs' AND skolotajs_id IS NOT NULL AND skolens_id IS NULL) OR
        (loma = 'skolens'   AND skolens_id   IS NOT NULL AND skolotajs_id IS NULL) OR
        (loma IN ('administrators','vecaks') AND skolotajs_id IS NULL AND skolens_id IS NULL)
    )
);

-- Vecāks <-> bērns (vienam vecākam var būt vairāki bērni)
CREATE TABLE vecaki_skoleni (
    lietotajs_id  INTEGER NOT NULL REFERENCES lietotaji(id) ON DELETE CASCADE,
    skolens_id    INTEGER NOT NULL REFERENCES skoleni(id),
    skola_id      INTEGER NOT NULL REFERENCES skolas(id),
    PRIMARY KEY (lietotajs_id, skolens_id),
    FOREIGN KEY (skolens_id, skola_id) REFERENCES skoleni (id, skola_id)
);

GRANT SELECT, INSERT, UPDATE, DELETE ON lietotaji, vecaki_skoleni TO lietotne;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO lietotne;

ALTER TABLE lietotaji      ENABLE ROW LEVEL SECURITY;
ALTER TABLE vecaki_skoleni ENABLE ROW LEVEL SECURITY;
CREATE POLICY skolas_izolacija ON lietotaji      TO lietotne
    USING (skola_id = NULLIF(current_setting('app.skola_id', true), '')::int)
    WITH CHECK (skola_id = NULLIF(current_setting('app.skola_id', true), '')::int);
CREATE POLICY skolas_izolacija ON vecaki_skoleni TO lietotne
    USING (skola_id = NULLIF(current_setting('app.skola_id', true), '')::int)
    WITH CHECK (skola_id = NULLIF(current_setting('app.skola_id', true), '')::int);

-- Palīgfunkcijas: ko drīkst redzēt pašreizējais lietotājs.
-- Lietotne pēc pieteikšanās iestata: app.loma, app.lietotajs_id
CREATE FUNCTION pasreizejais_skolens_ids() RETURNS SETOF INTEGER
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT skolens_id FROM lietotaji
     WHERE id = NULLIF(current_setting('app.lietotajs_id', true), '')::int
       AND loma = 'skolens'
    UNION
    SELECT skolens_id FROM vecaki_skoleni
     WHERE lietotajs_id = NULLIF(current_setting('app.lietotajs_id', true), '')::int
$$;

CREATE FUNCTION pasreizejais_skolotajs_id() RETURNS INTEGER
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT skolotajs_id FROM lietotaji
     WHERE id = NULLIF(current_setting('app.lietotajs_id', true), '')::int
       AND loma = 'skolotajs'
$$;

GRANT EXECUTE ON FUNCTION pasreizejais_skolens_ids(), pasreizejais_skolotajs_id() TO lietotne;

-- Otrs RLS slānis: atzīmes un kavējumi pēc lomas.
-- Politikas ar vienādu komandu apvienojas ar OR, bet papildus skolas politikai
-- jāizpildās arī šai, tāpēc izmantojam RESTRICTIVE.
CREATE POLICY lomu_piekluve_lasisana ON atzimes AS RESTRICTIVE FOR SELECT TO lietotne
USING (
    current_setting('app.loma', true) = 'administrators'
    OR (current_setting('app.loma', true) IN ('skolens','vecaks')
        AND skolens_id IN (SELECT pasreizejais_skolens_ids()))
    OR (current_setting('app.loma', true) = 'skolotajs'
        AND skolotajs_id = pasreizejais_skolotajs_id())
);

CREATE POLICY lomu_piekluve_lasisana ON kavejumi AS RESTRICTIVE FOR SELECT TO lietotne
USING (
    current_setting('app.loma', true) = 'administrators'
    OR (current_setting('app.loma', true) IN ('skolens','vecaks')
        AND skolens_id IN (SELECT pasreizejais_skolens_ids()))
    OR current_setting('app.loma', true) = 'skolotajs'
);

-- Rakstīt atzīmes drīkst tikai skolotājs (savā vārdā) vai administrators
CREATE POLICY lomu_piekluve_rakstisana ON atzimes AS RESTRICTIVE FOR INSERT TO lietotne
WITH CHECK (
    current_setting('app.loma', true) = 'administrators'
    OR (current_setting('app.loma', true) = 'skolotajs'
        AND skolotajs_id = pasreizejais_skolotajs_id())
);

CREATE POLICY lomu_piekluve_labosana ON atzimes AS RESTRICTIVE FOR UPDATE TO lietotne
USING (
    current_setting('app.loma', true) = 'administrators'
    OR (current_setting('app.loma', true) = 'skolotajs'
        AND skolotajs_id = pasreizejais_skolotajs_id())
)
WITH CHECK (
    current_setting('app.loma', true) = 'administrators'
    OR (current_setting('app.loma', true) = 'skolotajs'
        AND skolotajs_id = pasreizejais_skolotajs_id())
);

CREATE POLICY lomu_piekluve_dzesana ON atzimes AS RESTRICTIVE FOR DELETE TO lietotne
USING (current_setting('app.loma', true) = 'administrators');

COMMIT;