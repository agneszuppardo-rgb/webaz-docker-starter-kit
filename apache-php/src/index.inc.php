<?php
declare(strict_types=1);
require_once 'flight/Flight.php';
require_once 'db.inc.php';
//page d'accueil inventaire  
Flight::route('/', function() {
    $_SESSION['debut'] = time();   // départ du chronomètre
    unset($_SESSION['fin']);
    Flight::render('accueil');
});

Flight::route('/test-db', function () {
    $host = 'db';
    $port = 5432;
    $dbname = 'mydb';
    $user = 'postgres';
    $pass = 'postgres';

    // Connexion BDD
    $link = pg_connect("host=$host port=$port dbname=$dbname user=$user password=$pass");

    $sql = "SELECT * FROM objets";
    $query = pg_query($link, $sql);
    $results = pg_fetch_all($query);
    Flight::json($results);
});
Flight::route('GET /api/test', function () {
    Flight::json(['ok' => true]);
});

// Transforme une ligne SQL en tableau prêt pour le JSON.
// Les types sont forcés explicitement : PDO peut renvoyer des chaînes
// pour les nombres, et le code doit rester une chaîne ("0427" ≠ 427).
function formatObjet(array $r): array
{
    // Les colonnes INT[] arrivent sous la forme "{32,32}" : on les convertit en tableau
    $versTableau = fn($s) => array_map('intval', explode(',', trim($s, '{}')));

    $objet = [
        'id'       => (int) $r['id'],
        'nom'      => $r['nom'],
        'type'     => $r['type'],
        // Choix de géométrie : lat/lng en nombres, directement utilisables par Leaflet
        'lat'      => (float) $r['lat'],
        'lng'      => (float) $r['lng'],
        'minZoom'  => (int) $r['min_zoom_visible'],
        'depart'   => (bool) $r['depart'],
        'final'    => (bool) $r['est_final'],
        'icone'    => [
            'url'    => $r['icone_url'],
            'taille' => $versTableau($r['icone_taille']),
            'ancre'  => $versTableau($r['icone_ancre']),
        ],
        'indice'   => $r['indice'],
        'idBloque' => $r['id_bloque'] !== null ? (int) $r['id_bloque'] : null,
        'idLibere' => $r['id_libere'] !== null ? (int) $r['id_libere'] : null,
        'zoomApresRecup' => $r['zoom_apres_recup'] !== null ? (int) $r['zoom_apres_recup'] : null,
    ];
    
    // Le code n'est envoyé que pour les objets "code", jamais pour les autres
    if ($r['type'] === 'code') {
        $objet['code'] = $r['code'];
    }
    return $objet;
}

// GET api/objets        -> objets de départ
// GET api/objets/N      -> un objet précis
// GET api/objets?id=N   -> idem
Flight::route('GET /api/objets(/@id)', function ($id) {
    $id = $id ?? Flight::request()->query['id'] ?? null;

        $sql = 'SELECT id, nom, type, ST_X(geom) AS lng, ST_Y(geom) AS lat,
                   min_zoom_visible, depart, est_final, icone_url,
                   icone_taille, icone_ancre, code, indice, id_bloque, id_libere,
                   zoom_apres_recup
            FROM objets ';
          

    if ($id !== null) {
        $stmt = getPdo()->prepare($sql . 'WHERE id = :id');
        $stmt->execute([':id' => (int) $id]);
        $row = $stmt->fetch();
        if (!$row) {
            Flight::json(['erreur' => 'Objet introuvable'], 404);
            return;
        }
        $data = formatObjet($row);
    } else {
        $rows = getPdo()->query($sql . 'WHERE depart = TRUE ORDER BY id')->fetchAll();
        $data = array_map('formatObjet', $rows);
    }

    Flight::json($data, 200, true, 'utf-8', JSON_UNESCAPED_UNICODE);
});


// Arrête le chronomètre quand l'objet final est trouvé
Flight::route('POST /api/fin', function () {
    if (!isset($_SESSION['debut'])) {
        Flight::json(['erreur' => 'Aucune partie en cours'], 400);
        return;
    }
    $_SESSION['fin'] ??= time();
    Flight::json(['score' => max(0, 10000 - ($_SESSION['fin'] - $_SESSION['debut']))]);
});

// Enregistre le score
Flight::route('POST /api/scores', function () {
    $pseudo = trim((string) (Flight::request()->data['pseudo'] ?? ''));
    if ($pseudo === '' || !isset($_SESSION['debut'], $_SESSION['fin'])) {
        Flight::json(['erreur' => 'Score refusé'], 400);
        return;
    }
    $score = max(0, 10000 - ($_SESSION['fin'] - $_SESSION['debut']));
    $stmt = getPdo()->prepare('INSERT INTO scores (pseudo, score) VALUES (:p, :s)');
    $stmt->execute([':p' => mb_substr($pseudo, 0, 20), ':s' => $score]);
    unset($_SESSION['debut'], $_SESSION['fin']); // un seul enregistrement par partie
    Flight::json(['ok' => true], 201);
});

// Top 10
Flight::route('GET /api/scores', function () {
    Flight::json(getPdo()->query(
        'SELECT id, pseudo, score FROM scores ORDER BY score DESC, date_fin LIMIT 10'
    )->fetchAll());
});


Flight::start();

?>
