-- 007_pieteiksanas.sql
-- Funkcija pieteikšanai: atrod lietotāju pēc e-pasta, apejot RLS.
-- Atgriež tikai to, kas vajadzīgs paroles pārbaudei.

CREATE FUNCTION atrast_lietotaju(p_epasts TEXT)
RETURNS TABLE (id INTEGER, skola_id INTEGER, paroles_hash TEXT, loma TEXT)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT l.id, l.skola_id, l.paroles_hash, l.loma
      FROM lietotaji l
     WHERE l.epasts = p_epasts
$$;

GRANT EXECUTE ON FUNCTION atrast_lietotaju(TEXT) TO lietotne;