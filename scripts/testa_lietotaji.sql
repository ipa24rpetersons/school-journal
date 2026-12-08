-- 1. skola: administrators, skolotājs, skolēns, vecāks
INSERT INTO lietotaji (skola_id, epasts, paroles_hash, loma, skolotajs_id, skolens_id) VALUES
(1, 'admin1@skola.lv',   'x', 'administrators', NULL, NULL),
(1, 'skolotajs1@skola.lv', 'x', 'skolotajs',    1,    NULL),
(1, 'skolens1@skola.lv', 'x', 'skolens',        NULL, 1),
(1, 'vecaks1@skola.lv',  'x', 'vecaks',         NULL, NULL);

-- vecāks (jaunākais lietotājs 1. skolā) ir skolēna ar id 1 vecāks
INSERT INTO vecaki_skoleni (lietotajs_id, skolens_id, skola_id)
SELECT id, 1, 1 FROM lietotaji WHERE epasts = 'vecaks1@skola.lv';