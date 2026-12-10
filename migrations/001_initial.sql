CREATE TABLE skolotaji (
    id            SERIAL PRIMARY KEY,
    pilns_vards   TEXT NOT NULL,
    epasts        TEXT NOT NULL UNIQUE
);

CREATE TABLE klases (
    id              SERIAL PRIMARY KEY,
    nosaukums       TEXT NOT NULL UNIQUE,         
    audzinatajs_id  INTEGER REFERENCES skolotaji(id)  
);

CREATE TABLE skoleni (
    id           SERIAL PRIMARY KEY,
    pilns_vards  TEXT NOT NULL,
    klase_id     INTEGER NOT NULL REFERENCES klases(id)
);

CREATE TABLE prieksmeti (
    id         SERIAL PRIMARY KEY,
    nosaukums  TEXT NOT NULL UNIQUE               
);

CREATE TABLE atzimes (
    id            SERIAL PRIMARY KEY,
    skolens_id    INTEGER NOT NULL REFERENCES skoleni(id),
    prieksmets_id INTEGER NOT NULL REFERENCES prieksmeti(id),
    skolotajs_id  INTEGER NOT NULL REFERENCES skolotaji(id),
    atzime        INTEGER NOT NULL CHECK (atzime BETWEEN 1 AND 10),
    atzimes_veids TEXT NOT NULL DEFAULT 'ikdienas',   
    datums        DATE NOT NULL DEFAULT CURRENT_DATE,
    UNIQUE (skolens_id, prieksmets_id, datums, atzimes_veids)
);

CREATE TABLE kavejumi (
    id            SERIAL PRIMARY KEY,
    skolens_id    INTEGER NOT NULL REFERENCES skoleni(id),
    prieksmets_id INTEGER NOT NULL REFERENCES prieksmeti(id),
    datums        DATE NOT NULL,
    attaisnots    BOOLEAN NOT NULL DEFAULT FALSE,
    UNIQUE (skolens_id, prieksmets_id, datums)
);

CREATE TABLE stundu_saraksts (
    id            SERIAL PRIMARY KEY,
    klase_id      INTEGER NOT NULL REFERENCES klases(id),
    prieksmets_id INTEGER NOT NULL REFERENCES prieksmeti(id),
    skolotajs_id  INTEGER NOT NULL REFERENCES skolotaji(id),
    nedelas_diena INTEGER NOT NULL CHECK (nedelas_diena BETWEEN 1 AND 5),  
    stundas_nr    INTEGER NOT NULL CHECK (stundas_nr BETWEEN 1 AND 10),
    UNIQUE (klase_id, nedelas_diena, stundas_nr)
);