SET app.skola_id = '1';

\echo '--- 1. Skolens megina ierakstit kavejumu: jabut KLUDAI'
SET app.loma = 'skolens';
INSERT INTO kavejumi (skolens_id, prieksmets_id, datums, attaisnots, skola_id)
VALUES (1, 1, '2030-01-01', false, 1);

\echo '--- 2. Skolotajs ieraksta kavejumu: jabut INSERT 0 1'
SET app.loma = 'skolotajs';
INSERT INTO kavejumi (skolens_id, prieksmets_id, datums, attaisnots, skola_id)
VALUES (1, 1, '2030-01-01', false, 1);

\echo '--- 3. Tas pats velreiz: jabut KLUDAI (dublikats)'
INSERT INTO kavejumi (skolens_id, prieksmets_id, datums, attaisnots, skola_id)
VALUES (1, 1, '2030-01-01', false, 1);

\echo '--- 4. Skolotajs megina dzest: jabut DELETE 0'
DELETE FROM kavejumi WHERE datums = '2030-01-01';
