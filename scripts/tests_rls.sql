\echo '--- 1. Nav izvēlēta skola: jāredz 0 skolēnu'
SELECT count(*) AS skoleni FROM skoleni;

\echo '--- 2. Skola 1: jāredz 1200 skolēnu un 36000 atzīmes'
SET app.skola_id = '1';
SELECT count(*) AS skoleni FROM skoleni;
SELECT count(*) AS atzimes FROM atzimes;

\echo '--- 3. Skola 2: jāredz 250 skolēnu un 7500 atzīmes'
SET app.skola_id = '2';
SELECT count(*) AS skoleni FROM skoleni;
SELECT count(*) AS atzimes FROM atzimes;

\echo '--- 4. Skola 2 grib redzēt 1. skolas skolēnu ar id 1: jābūt 0 rindu'
SELECT * FROM skoleni WHERE id = 1;

\echo '--- 5. Skola 2 grib ierakstīt atzīmi 1. skolas skolēnam: jābūt KĻŪDAI'
INSERT INTO atzimes (skolens_id, prieksmets_id, skolotajs_id, atzime, skola_id)
SELECT 1, (SELECT min(id) FROM prieksmeti), (SELECT min(id) FROM skolotaji), 8, 2;

\echo '--- 6. Skola 2 grib ierakstīt datus uz 1. skolas vārda: jābūt KĻŪDAI'
INSERT INTO atzimes (skolens_id, prieksmets_id, skolotajs_id, atzime, skola_id)
SELECT 1, 1, 1, 8, 1;