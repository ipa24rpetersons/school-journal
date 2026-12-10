BEGIN;

INSERT INTO skolas (nosaukums) VALUES
('2. vidusskola'), ('3. ģimnāzija'), ('4. pamatskola'),
('5. vidusskola'), ('6. ģimnāzija');

DO $$
DECLARE
    v_skola      INTEGER;
    v_skolotaji  INTEGER[];  
    v_prieksmeti INTEGER[];  
BEGIN
    FOR v_skola IN 2..6 LOOP

        INSERT INTO prieksmeti (nosaukums, skola_id)
        SELECT n, v_skola
        FROM unnest(ARRAY['Matemātika','Latviešu valoda','Angļu valoda','Vēsture',
                          'Bioloģija','Fizika','Ķīmija','Ģeogrāfija',
                          'Sports','Informātika']) AS n;

        INSERT INTO skolotaji (pilns_vards, epasts, skola_id)
        SELECT
            (ARRAY['Anna','Jānis','Līga','Andris','Inese'])[1 + g % 5] || ' ' ||
            (ARRAY['Bērziņš','Kalniņš','Ozols','Liepiņš','Krūmiņš'])[1 + (g / 5) % 5],
            'skolotajs' || v_skola || '_' || g || '@skola.lv',
            v_skola
        FROM generate_series(1, 20) AS g;

        SELECT array_agg(id ORDER BY id) INTO v_skolotaji
        FROM skolotaji WHERE skola_id = v_skola;
        SELECT array_agg(id ORDER BY id) INTO v_prieksmeti
        FROM prieksmeti WHERE skola_id = v_skola;

        INSERT INTO klases (nosaukums, audzinatajs_id, skola_id)
        SELECT (4 + gr)::text || chr(64 + l),
               v_skolotaji[(gr - 1) * 2 + l],
               v_skola
        FROM generate_series(1, 5) AS gr, generate_series(1, 2) AS l;

        INSERT INTO skoleni (pilns_vards, klase_id, skola_id)
        SELECT
            (ARRAY['Elza','Roberts','Marta','Artūrs','Sofija'])[1 + (g + k.id) % 5] || ' ' ||
            (ARRAY['Vītols','Eglīte','Jansons','Zariņa','Ozoliņš'])[1 + (g / 5) % 5],
            k.id,
            v_skola
        FROM klases k, generate_series(1, 25) AS g
        WHERE k.skola_id = v_skola;

        INSERT INTO atzimes (skolens_id, prieksmets_id, skolotajs_id, atzime, datums, skola_id)
        SELECT s.id, p, v_skolotaji[1 + p % 20],
               4 + floor(random() * 7)::int,
               CURRENT_DATE - (d * 10),
               v_skola
        FROM skoleni s, unnest(v_prieksmeti) AS p, generate_series(1, 3) AS d
        WHERE s.skola_id = v_skola;

        INSERT INTO kavejumi (skolens_id, prieksmets_id, datums, attaisnots, skola_id)
        SELECT s.id, v_prieksmeti[1 + s.id % 10], CURRENT_DATE - d, random() < 0.5, v_skola
        FROM skoleni s, generate_series(1, 5) AS d
        WHERE s.skola_id = v_skola AND random() < 0.3;

        INSERT INTO stundu_saraksts (klase_id, prieksmets_id, skolotajs_id, nedelas_diena, stundas_nr, skola_id)
        SELECT k.id,
               v_prieksmeti[1 + (k.id + d + st) % 10],
               v_skolotaji[1 + (k.id * 3 + d + st) % 20],
               d, st, v_skola
        FROM klases k, generate_series(1, 5) AS d, generate_series(1, 6) AS st
        WHERE k.skola_id = v_skola;

    END LOOP;
END $$;

COMMIT;