INSERT INTO lietotaji (skola_id, epasts, paroles_hash, loma, skolens_id)
SELECT s.skola_id, 'skolens' || s.skola_id || '@skola.lv',
       (SELECT paroles_hash FROM lietotaji WHERE epasts = 'admin1@skola.lv'),
       'skolens', s.id
  FROM (SELECT DISTINCT ON (skola_id) id, skola_id FROM skoleni ORDER BY skola_id, id) s
ON CONFLICT (epasts) DO NOTHING;

INSERT INTO lietotaji (skola_id, epasts, paroles_hash, loma)
SELECT s.skola_id, 'vecaks' || s.skola_id || '@skola.lv',
       (SELECT paroles_hash FROM lietotaji WHERE epasts = 'admin1@skola.lv'),
       'vecaks'
  FROM (SELECT DISTINCT ON (skola_id) id, skola_id FROM skoleni ORDER BY skola_id, id) s
ON CONFLICT (epasts) DO NOTHING;

INSERT INTO vecaki_skoleni (lietotajs_id, skolens_id, skola_id)
SELECT v.id, s.id, s.skola_id
  FROM (SELECT DISTINCT ON (skola_id) id, skola_id FROM skoleni ORDER BY skola_id, id) s
  JOIN lietotaji v ON v.epasts = 'vecaks' || s.skola_id || '@skola.lv'
ON CONFLICT DO NOTHING;

INSERT INTO lietotaji (skola_id, epasts, paroles_hash, loma, skolotajs_id)
SELECT t.skola_id, 'demo.skolotajs' || t.skola_id || '@skola.lv',
       (SELECT paroles_hash FROM lietotaji WHERE epasts = 'admin1@skola.lv'),
       'skolotajs', t.skolotajs_id
  FROM (
    SELECT DISTINCT ON (skola_id) skola_id, skolotajs_id
      FROM (SELECT skola_id, skolotajs_id, count(*) AS c FROM atzimes GROUP BY 1, 2) x
     ORDER BY skola_id, c DESC, skolotajs_id
  ) t
ON CONFLICT (epasts) DO NOTHING;

SELECT skola_id, loma, count(*) FROM lietotaji GROUP BY 1, 2 ORDER BY 1, 2;