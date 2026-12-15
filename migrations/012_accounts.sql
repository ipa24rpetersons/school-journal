BEGIN;

CREATE FUNCTION mans_paroles_hash() RETURNS TEXT
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT paroles_hash FROM lietotaji
     WHERE id = NULLIF(current_setting('app.lietotajs_id', true), '')::int
$$;

CREATE FUNCTION mainit_savu_paroli(p_hash TEXT) RETURNS void
LANGUAGE sql SECURITY DEFINER SET search_path = public AS $$
    UPDATE lietotaji SET paroles_hash = p_hash
     WHERE id = NULLIF(current_setting('app.lietotajs_id', true), '')::int
$$;

CREATE FUNCTION mainit_savu_epastu(p_epasts TEXT) RETURNS void
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE
    v_id INTEGER := NULLIF(current_setting('app.lietotajs_id', true), '')::int;
    v_skolotajs INTEGER;
BEGIN
    UPDATE lietotaji SET epasts = p_epasts WHERE id = v_id RETURNING skolotajs_id INTO v_skolotajs;
    IF v_skolotajs IS NOT NULL THEN
        UPDATE skolotaji SET epasts = p_epasts WHERE id = v_skolotajs;
    END IF;
END $$;

GRANT EXECUTE ON FUNCTION mans_paroles_hash(), mainit_savu_paroli(TEXT), mainit_savu_epastu(TEXT) TO lietotne;

CREATE POLICY lomu_lasisana ON lietotaji AS RESTRICTIVE FOR SELECT TO lietotne
USING (
    current_setting('app.loma', true) = 'administrators'
    OR id = NULLIF(current_setting('app.lietotajs_id', true), '')::int
);

CREATE POLICY tikai_admin_ievade ON skoleni AS RESTRICTIVE FOR INSERT TO lietotne
WITH CHECK (current_setting('app.loma', true) = 'administrators');

CREATE POLICY tikai_admin_labosana ON skoleni AS RESTRICTIVE FOR UPDATE TO lietotne
USING (current_setting('app.loma', true) = 'administrators')
WITH CHECK (current_setting('app.loma', true) = 'administrators');

CREATE POLICY tikai_admin_dzesana ON skoleni AS RESTRICTIVE FOR DELETE TO lietotne
USING (current_setting('app.loma', true) = 'administrators');

COMMIT;