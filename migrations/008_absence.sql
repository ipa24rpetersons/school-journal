BEGIN;

CREATE POLICY lomu_piekluve_rakstisana ON kavejumi AS RESTRICTIVE FOR INSERT TO lietotne
WITH CHECK (current_setting('app.loma', true) IN ('administrators', 'skolotajs'));

CREATE POLICY lomu_piekluve_labosana ON kavejumi AS RESTRICTIVE FOR UPDATE TO lietotne
USING (current_setting('app.loma', true) IN ('administrators', 'skolotajs'))
WITH CHECK (current_setting('app.loma', true) IN ('administrators', 'skolotajs'));

CREATE POLICY lomu_piekluve_dzesana ON kavejumi AS RESTRICTIVE FOR DELETE TO lietotne
USING (current_setting('app.loma', true) = 'administrators');

COMMIT;