SET app.skola_id = '1';

\echo '--- Administrators: jāredz visas 36000 atzīmes'
SET app.loma = 'administrators';
SELECT count(*) FROM atzimes;

\echo '--- Skolēns (id 1): jāredz tikai savas 30 atzīmes (10 priekšmeti x 3)'
SET app.loma = 'skolens';
SELECT set_config('app.lietotajs_id', (SELECT id::text FROM lietotaji WHERE epasts='skolens1@skola.lv'), false);
SELECT count(*) FROM atzimes;

\echo '--- Vecāks: jāredz bērna 30 atzīmes'
SET app.loma = 'vecaks';
SELECT set_config('app.lietotajs_id', (SELECT id::text FROM lietotaji WHERE epasts='vecaks1@skola.lv'), false);
SELECT count(*) FROM atzimes;

\echo '--- Skolotājs 1: jāredz tikai pašu izliktās atzīmes'
SET app.loma = 'skolotajs';
SELECT set_config('app.lietotajs_id', (SELECT id::text FROM lietotaji WHERE epasts='skolotajs1@skola.lv'), false);
SELECT count(*) FROM atzimes;

\echo '--- Skolēns mēģina ierakstīt atzīmi: jābūt KĻŪDAI'
SET app.loma = 'skolens';
SELECT set_config('app.lietotajs_id', (SELECT id::text FROM lietotaji WHERE epasts='skolens1@skola.lv'), false);
INSERT INTO atzimes (skolens_id, prieksmets_id, skolotajs_id, atzime, atzimes_veids, skola_id)
VALUES (1, 1, 1, 10, 'tests', 1);