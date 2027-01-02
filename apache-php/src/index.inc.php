<?php
declare(strict_types=1);
require_once 'flight/Flight.php';
require_once 'db.inc.php';
//page d'accueil inventaire  
Flight::route('/', function() {
    $_SESSION['debut'] = time();   // départ du chronomètre (qui va servir pour calculer le score final)
    unset($_SESSION['fin']);
    Flight::render('accueil');
});

Flight::route('/test-db', function () {           // route pour tester la connexion à la base de données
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
Flight::route('GET /api/test', function () {       // route pour tester l'API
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
        'minZoom'  => (int) $r['min_zoom_visible'],                                // niveau de zoom minimum pour afficher l'objet sur la carte
        'depart'   => (bool) $r['depart'],                                         // dit si l objet est visible sur la carte depuis le départ du jeu
        'final'    => (bool) $r['est_final'],                                      // dit si l objet est le dernier à etre récupérer pour terminer le jeu
        'icone'    => [
            'url'    => $r['icone_url'],
            'taille' => $versTableau($r['icone_taille']),                          // taille de l'icone en pixels (largeur, hauteur)
            'ancre'  => $versTableau($r['icone_ancre']),                           // point d'ancrage de l'icone (x, y) par rapport au coin supérieur gauche de l'image
        ],
        'indice'   => $r['indice'],                                                // texte qui donne des indices pour trouver les objets suivants
        'idBloque' => $r['id_bloque'] !== null ? (int) $r['id_bloque'] : null,     // fait reference a l id de l'objet qui bloque celui-ci (par exemple : le coffre fort est bloqué par l'ingénieur)
        'idLibere' => $r['id_libere'] !== null ? (int) $r['id_libere'] : null,     // fait reference a l id de l'objet qui libere celui-ci (par exemple : l'ingénieur libère le coffre fort)
        'zoomApresRecup' => $r['zoom_apres_recup'] !== null ? (int) $r['zoom_apres_recup'] : null,     // defini le niveau de zoom apres qu'on ai recupéré l'objet (par exemple : après avoir récupéré la trotinette le niveau de zoom est diminué pour voir la carte plus globalement et trouver les autres objets)
    ];
    
    // Le code n'est envoyé que pour les objets "code", jamais pour les autres
    if ($r['type'] === 'code') {
        $objet['code'] = $r['code'];
    }
    return $objet;
}
// comme indiqué dans la consigne on a ajouté la possibilité de récupérer un objet précis en utilisant son id dans l'url ou en utilisant un paramètre de requête
// GET api/objets        -> renvoie les objets de départ
// GET api/objets/N      -> renvoie un objet précis
// GET api/objets?id=N   -> idem
Flight::route('GET /api/objets(/@id)', function ($id) {            
    $id = $id ?? Flight::request()->query['id'] ?? null;

        $sql = 'SELECT id, nom, type, ST_X(geom) AS lng, ST_Y(geom) AS lat,        
                   min_zoom_visible, depart, est_final, icone_url,
                   icone_taille, icone_ancre, code, indice, id_bloque, id_libere,
                   zoom_apres_recup
            FROM objets ';                                          // on selectionne toutes les colonnes de l'objet sauf la colonne geom qui est convertie en lat/lng pour être utilisable par Leaflet
          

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


// Route pour arrêter le chronomètre quand l'objet final est trouvé
Flight::route('POST /api/fin', function () {
    if (!isset($_SESSION['debut'])) {                              // si la partie n'a pas été démarrée, on renvoie une erreur
        Flight::json(['erreur' => 'Aucune partie en cours'], 400);
        return;
    }
    $_SESSION['fin'] ??= time();
    Flight::json(['score' => max(0, 900 - ($_SESSION['fin'] - $_SESSION['debut']))]);      // le score est calculé en fonction du temps écoulé depuis le début de la partie (900 secondes - temps écoulé), avec un minimum de 0
});

// Route pour enregistre le score
Flight::route('POST /api/scores', function () {
    $pseudo = trim((string) (Flight::request()->data['pseudo'] ?? ''));
    if ($pseudo === '' || !isset($_SESSION['debut'], $_SESSION['fin'])) {
        Flight::json(['erreur' => 'Score refusé'], 400);
        return;
    }
    $score = max(0, 900 - ($_SESSION['fin'] - $_SESSION['debut']));
    $stmt = getPdo()->prepare('INSERT INTO scores (pseudo, score) VALUES (:p, :s)');     // on insère le pseudo et le score dans la table scores de la base de données
    $stmt->execute([':p' => mb_substr($pseudo, 0, 20), ':s' => $score]);                 // pour eviter les abus on limite le pseudo a 20 caractères
    unset($_SESSION['debut'], $_SESSION['fin']);                                         // un seul enregistrement par partie
    Flight::json(['ok' => true], 201);
});

// Top 10 des scores
Flight::route('GET /api/scores', function () {
    Flight::json(getPdo()->query(
        'SELECT id, pseudo, score FROM scores ORDER BY score DESC, date_fin LIMIT 10'
    )->fetchAll());
});


Flight::start();

?>
