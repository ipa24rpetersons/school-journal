-- pirms_parbaude.sql
-- Katrai tabulai saskaita rindas un izveido kontrolsummu (md5) no visa satura.
-- Pēc migrācijas palaidīsim to pašu un salīdzināsim rezultātus.

SELECT 'skolotaji' AS tabula, count(*) AS rindas,
       md5(string_agg(concat_ws('|', id, pilns_vards, epasts), ',' ORDER BY id)) AS kontrolsumma
FROM skolotaji WHERE skola_id = 1
UNION ALL
SELECT 'klases', count(*),
       md5(string_agg(concat_ws('|', id, nosaukums, audzinatajs_id), ',' ORDER BY id))
FROM klases WHERE skola_id = 1
UNION ALL
SELECT 'skoleni', count(*),
       md5(string_agg(concat_ws('|', id, pilns_vards, klase_id), ',' ORDER BY id))
FROM skoleni WHERE skola_id = 1
UNION ALL
SELECT 'prieksmeti', count(*),
       md5(string_agg(concat_ws('|', id, nosaukums), ',' ORDER BY id))
FROM prieksmeti WHERE skola_id = 1
UNION ALL
SELECT 'atzimes', count(*),
       md5(string_agg(concat_ws('|', id, skolens_id, prieksmets_id, skolotajs_id, atzime, atzimes_veids, datums), ',' ORDER BY id))
FROM atzimes WHERE skola_id = 1
UNION ALL
SELECT 'kavejumi', count(*),
       md5(string_agg(concat_ws('|', id, skolens_id, prieksmets_id, datums, attaisnots), ',' ORDER BY id))
FROM kavejumi WHERE skola_id = 1
UNION ALL
SELECT 'stundu_saraksts', count(*),
       md5(string_agg(concat_ws('|', id, klase_id, prieksmets_id, skolotajs_id, nedelas_diena, stundas_nr), ',' ORDER BY id))
FROM stundu_saraksts WHERE skola_id = 1;