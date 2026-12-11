CREATE EXTENSION IF NOT EXISTS postgis;
CREATE TYPE type_objet AS ENUM
  ('recuperable', 'code', 'bloque_par_objet', 'bloque_par_code');

CREATE TABLE objets (
    id               SERIAL PRIMARY KEY,
    nom              TEXT NOT NULL,
    type             type_objet NOT NULL,
    geom             geometry(Point, 4326) NOT NULL,
    min_zoom_visible INT NOT NULL DEFAULT 15,
    depart           BOOLEAN NOT NULL DEFAULT FALSE,  -- chargé au démarrage du jeu
    est_final        BOOLEAN NOT NULL DEFAULT FALSE,  -- sa récupération termine le jeu
    icone_url        TEXT NOT NULL,
    icone_taille     INT[] NOT NULL DEFAULT '{32,32}',
    icone_ancre      INT[] NOT NULL DEFAULT '{16,32}',
    code             CHAR(4),                         -- type 'code'
    indice           TEXT,                            -- types bloqués
    id_bloque        INT REFERENCES objets(id) DEFERRABLE INITIALLY DEFERRED,
    id_libere        INT REFERENCES objets(id) DEFERRABLE INITIALLY DEFERRED
);
CREATE TABLE scores (
    id       SERIAL PRIMARY KEY,
    pseudo   TEXT NOT NULL,
    score    INT NOT NULL,
    date_fin TIMESTAMPTZ NOT NULL DEFAULT now()
);
INSERT INTO objets
 (id, nom, type, geom, depart, est_final, icone_url, code, indice, id_bloque, id_libere)
VALUES
 (1, 'Couronne',     'recuperable',      ST_SetSRID(ST_MakePoint(2.3449, 48.8596), 4326), TRUE,  FALSE, 'assets/img/cle.png',      NULL,   NULL,                          NULL, NULL),
 (2, 'Temoin_Indice','recuperable', ST_SetSRID(ST_MakePoint(2.3414, 48.8571), 4326), TRUE,  FALSE, 'assets/img/coffre.png',   NULL,   'Il faut une clé pour l''ouvrir', 1,    3),
 (3, 'Trotinette',        'recuperable',             ST_SetSRID(ST_MakePoint(2.3262, 48.8705), 4326), FALSE, FALSE, 'assets/img/parchemin.png','4172', NULL,                          NULL, NULL),
 (4, 'Paire_Boucle_Oreille',         'bloque_par_objet',  ST_SetSRID(ST_MakePoint(2.2933, 48.8559), 4326), TRUE,  FALSE, 'assets/img/digicode.png', NULL,   'Le code est sur le parchemin',  3,    5),
 (5, 'Fausse_piste1',           'recuperable',      ST_SetSRID(ST_MakePoint(2.3369, 48.8472), 4326), FALSE, TRUE,  'assets/img/tresor.png',   NULL,   NULL,                          NULL, NULL);
