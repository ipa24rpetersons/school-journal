BEGIN;

ALTER TABLE lietotaji ADD COLUMN visas_skolas BOOLEAN NOT NULL DEFAULT false;
UPDATE lietotaji SET visas_skolas = true WHERE epasts = 'admin1@skola.lv';

CREATE FUNCTION lietotajs_visas_skolas(p_id INTEGER) RETURNS BOOLEAN
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT coalesce(
        (SELECT l.visas_skolas AND l.loma = 'administrators' FROM lietotaji l WHERE l.id = p_id),
        false)
$$;

CREATE FUNCTION visu_skolu_saraksts() RETURNS TABLE (id INTEGER, nosaukums TEXT)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT s.id, s.nosaukums FROM skolas s ORDER BY s.id
$$;

GRANT EXECUTE ON FUNCTION lietotajs_visas_skolas(INTEGER), visu_skolu_saraksts() TO lietotne;

CREATE POLICY tikai_admin_ievade ON skolotaji AS RESTRICTIVE FOR INSERT TO lietotne
WITH CHECK (current_setting('app.loma', true) = 'administrators');

CREATE POLICY tikai_admin_labosana ON skolotaji AS RESTRICTIVE FOR UPDATE TO lietotne
USING (current_setting('app.loma', true) = 'administrators')
WITH CHECK (current_setting('app.loma', true) = 'administrators');

CREATE POLICY tikai_admin_dzesana ON skolotaji AS RESTRICTIVE FOR DELETE TO lietotne
USING (current_setting('app.loma', true) = 'administrators');

CREATE POLICY tikai_admin_ievade ON lietotaji AS RESTRICTIVE FOR INSERT TO lietotne
WITH CHECK (current_setting('app.loma', true) = 'administrators');

CREATE POLICY tikai_admin_labosana ON lietotaji AS RESTRICTIVE FOR UPDATE TO lietotne
USING (current_setting('app.loma', true) = 'administrators')
WITH CHECK (current_setting('app.loma', true) = 'administrators');

CREATE POLICY tikai_admin_dzesana ON lietotaji AS RESTRICTIVE FOR DELETE TO lietotne
USING (current_setting('app.loma', true) = 'administrators');

COMMIT;