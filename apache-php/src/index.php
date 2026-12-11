
<?php session_start();
/*Flight::set('flight.handle_errors', false)*/
// forcer l'affichage des erreurs serveurs
ini_set('display_errors', 1);
// inclusion de votre fichier de routes
include('index.inc.php');

