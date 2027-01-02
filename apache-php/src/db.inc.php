<?php
declare(strict_types=1);

// Connexion PDO à PostgreSQL/PostGIS
function getPdo(): PDO
{
    static $pdo = null; // une seule connexion par requête
    if ($pdo === null) {
        $pdo = new PDO(
            'pgsql:host=db;port=5432;dbname=mydb',  // nom du service docker-compose pour la base de données
            'postgres',
            'postgres',
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }
    return $pdo;
}