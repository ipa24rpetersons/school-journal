-- 002_seed_data.sql
-- Izdomāti testa dati vienai skolai (pirms migrācijas uz vairākām skolām).

INSERT INTO prieksmeti (nosaukums) VALUES
('Matemātika'), ('Latviešu valoda'), ('Angļu valoda'), ('Vēsture'),
('Bioloģija'), ('Fizika'), ('Ķīmija'), ('Ģeogrāfija'),
('Sports'), ('Informātika');

-- 100 skolotāju
INSERT INTO skolotaji (pilns_vards, epasts)
SELECT
    CASE WHEN g % 2 = 0 THEN
        (ARRAY['Anna','Līga','Inese','Dace','Ilze'])[1 + (g / 2) % 5] || ' ' ||
        (ARRAY['Bērziņa','Kalniņa','Ozola','Liepiņa','Krūmiņa'])[1 + (g / 10) % 5]
    ELSE
        (ARRAY['Jānis','Andris','Mārtiņš','Kārlis','Edgars'])[1 + (g / 2) % 5] || ' ' ||
        (ARRAY['Bērziņš','Kalniņš','Ozols','Liepiņš','Krūmiņš'])[1 + (g / 10) % 5]
    END,
    'skolotajs' || g || '@skola.lv'
FROM generate_series(1, 100) AS g;

-- 40 klases: 5.-12. klase, katrā 5 paralēlklases (A-E)
INSERT INTO klases (nosaukums, audzinatajs_id)
SELECT (4 + gr)::text || chr(64 + l), (gr - 1) * 5 + l
FROM generate_series(1, 8) AS gr, generate_series(1, 5) AS l;

-- 1200 skolēnu, pa 30 katrā klasē
INSERT INTO skoleni (pilns_vards, klase_id)
SELECT
    CASE WHEN g % 2 = 0 THEN
        (ARRAY['Elza','Marta','Sofija','Emīlija','Katrīna'])[1 + g % 5] || ' ' ||
        (ARRAY['Vītola','Eglīte','Jansone','Zariņa','Ozoliņa'])[1 + (g / 5) % 5]
    ELSE
        (ARRAY['Roberts','Artūrs','Gustavs','Rihards','Daniels'])[1 + g % 5] || ' ' ||
        (ARRAY['Vītols','Eglītis','Jansons','Zariņš','Ozoliņš'])[1 + (g / 5) % 5]
    END,
    1 + (g - 1) / 30
FROM generate_series(1, 1200) AS g;

-- Atzīmes: katram skolēnam 3 atzīmes katrā priekšmetā (36 000 rindu)
INSERT INTO atzimes (skolens_id, prieksmets_id, skolotajs_id, atzime, datums)
SELECT s.id, p.id, 1 + (p.id * 7) % 100,
       4 + floor(random() * 7)::int,
       CURRENT_DATE - (d * 10)
FROM skoleni s
CROSS JOIN prieksmeti p
CROSS JOIN generate_series(1, 3) AS d;

-- Kavējumi: apmēram 30% skolēnu ir daži kavējumi
INSERT INTO kavejumi (skolens_id, prieksmets_id, datums, attaisnots)
SELECT s.id, 1 + s.id % 10, CURRENT_DATE - d, random() < 0.5
FROM skoleni s, generate_series(1, 5) AS d
WHERE random() < 0.3;

-- Stundu saraksts: 5 dienas x 6 stundas katrai klasei
INSERT INTO stundu_saraksts (klase_id, prieksmets_id, skolotajs_id, nedelas_diena, stundas_nr)
SELECT k.id, 1 + (k.id + d + s) % 10, 1 + (k.id * 3 + d + s) % 100, d, s
FROM klases k, generate_series(1, 5) AS d, generate_series(1, 6) AS s;