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
    id_libere        INT REFERENCES objets(id) DEFERRABLE INITIALLY DEFERRED,
    zoom_apres_recup INT,
);
CREATE TABLE scores (
    id       SERIAL PRIMARY KEY,
    pseudo   TEXT NOT NULL,
    score    INT NOT NULL,
    date_fin TIMESTAMPTZ NOT NULL DEFAULT now()
);
DELETE FROM objets WHERE id IN (1,2,3,4,5,6,7,8,9,10,11);
-- puis relancer votre INSERT
INSERT INTO objets
 (id, nom, type, geom, min_zoom_visible, depart, est_final, icone_url, code, indice, id_bloque, id_libere,zoom_apres_recup)
VALUES
 (1, 'Couronne',     'recuperable',      ST_SetSRID(ST_MakePoint(2.3449, 48.8596), 4326),15, TRUE,  FALSE, 'assets/img/couronne.png',      NULL,   NULL,                          NULL, NULL,NULL),
 (2, 'Temoin_Indice','recuperable', ST_SetSRID(ST_MakePoint(2.3414, 48.8571), 4326), 15, TRUE,  FALSE, 'assets/img/indice.png',   NULL,   'Pour te deplacer plus loin cherche la trotinette qui se trouve a coté d un gouter', NULL,    NULL,NULL),
 (3, 'Trotinette',        'recuperable',             ST_SetSRID(ST_MakePoint(2.3262, 48.8705), 4326),17, TRUE, FALSE, 'assets/img/trotinette.png',NULL, NULL,                          NULL, NULL,13),
 (4, 'Paire_Boucle_Oreille',         'recuperable',  ST_SetSRID(ST_MakePoint(2.2933, 48.8559), 4326),15,  TRUE,  FALSE, 'assets/img/boucle_oreille.png', NULL,   'Bravo vous avez trouvé une boucle d oreille',  NULL,    NULL,NULL),
 (5, 'Fausse_piste1',           'recuperable',      ST_SetSRID(ST_MakePoint(2.3369, 48.8472), 4326),15,  TRUE, FALSE,  'assets/img/fausse_piste1.png',   NULL,   'Dommage cherchez encore',                          NULL, NULL,NULL),
 (6, 'Enqueteur',           'recuperable',      ST_SetSRID(ST_MakePoint(2.3373, 48.8505), 4326), 15, TRUE, FALSE,  'assets/img/enqueteur.png',   NULL,   'Pour trouver la clé de la voiture pensez pizza',                          NULL, NULL,NULL),
 (7, 'voiture',           'bloque_par_objet',      ST_SetSRID(ST_MakePoint(2.3476, 48.8385), 4326),15,  TRUE, FALSE,  'assets/img/voiture.png',   NULL,   'Il te faut une clé. Une fois la voiture récupéré trouve l ingénieur saura te guider',                          8,9,NULL),
 (8, 'cle',           'recuperable',      ST_SetSRID(ST_MakePoint(2.3555, 48.8313), 4326),18,  TRUE, FALSE,  'assets/img/cle.png',   NULL,   NULL,                          NULL, NULL,NULL),
 (9, 'Ingenieur',           'code',      ST_SetSRID(ST_MakePoint(2.5869, 48.8411), 4326),15,  FALSE, FALSE,  'assets/img/ingenieur.png',   '4821',   NULL, NULL, NULL,NULL),
 (10, 'Coffre_fort',           'bloque_par_code',      ST_SetSRID(ST_MakePoint(2.6037, 48.8564), 4326),15,  FALSE, FALSE,  'assets/img/coffre_fort.png',   NULL, 'Un ingénieur connaît le code.', 9, 11,NULL),
 (11, 'Tresor', 'recuperable', ST_SetSRID(ST_MakePoint(2.6037, 48.8564), 4326),15, FALSE, TRUE, 'assets/img/tresor.png', NULL, NULL, NULL, NULL,NULL);

