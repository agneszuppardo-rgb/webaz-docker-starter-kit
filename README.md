# Les bijoux de la couronne

Jeu d'enquête géographique jouable dans le navigateur, réalisé à partir du Docker Starter Kit fourni (Apache, PHP, Flight, PostgreSQL/PostGIS, pgAdmin, GeoServer).

Auteurs : Agnes Zuppardo, Mickael Anny

## 1. Présentation du jeu

Les bijoux de la couronne d'Eugénie ont été volés. Le joueur doit retrouver le plus de bijoux possible, en suivant les indices, avant la fin du temps imparti (15 minutes).

L'enquête commence à pied, au cœur du Louvre. La première mission est de trouver la couronne, puis une trottinette pour aller plus loin. Un indice la situe près d'un goûter bien connu : une madeleine.

Une fois la trottinette récupérée, la carte se dézoome et le terrain de recherche s'agrandit. Des boucles d'oreilles et d'autres trésors y sont cachés, mais certaines pistes sont de fausses pistes.

Au bureau de police, un enquêteur donne des indices. Plus loin, on trouve une voiture, qu'il faut débloquer avec sa clé. Au volant, on rejoint Geodata Paris, où un ingénieur donne un code secret. Ce code ouvre un coffre-fort qui contient la dernière partie du butin.

### Comment jouer

- Les objets sont affichés sur la carte, mais seulement à partir d'un certain niveau de zoom : il faut zoomer pour les découvrir.
- Un clic sur un objet le place dans l'inventaire (en haut de l'écran).
- Un clic sur un objet de l'inventaire le sélectionne. C'est nécessaire pour en débloquer d'autres, par exemple sélectionner la clé puis cliquer sur la voiture.
- Le coffre-fort demande un code à 4 chiffres.
- La case « Tricher » affiche une carte de chaleur indiquant la zone approximative des objets (elle demande que GeoServer soit démarré).
- La partie se termine quand le trésor final est récupéré. Le joueur entre alors son pseudo et son score est enregistré.

## 2. Installation

Il faut installer Git et Docker Desktop.

1. Lancer Docker Desktop et attendre qu'il indique « Engine running ».
2. Récupérer le projet :

```
git clone https://github.com/agneszuppardo-rgb/webaz-docker-starter-kit.git
cd webaz-docker-starter-kit
```

3. Lancer les services (le premier lancement peut prendre plusieurs minutes) :

```
docker compose up -d
```

4. Attendre une ou deux minutes, puis ouvrir http://localhost:1234 dans le navigateur.

Autres adresses utiles :

- pgAdmin (base de données) : http://localhost:5050, identifiant `admin@admin.com`, mot de passe `admin`
- GeoServer : http://localhost:8080/geoserver, identifiant `admin`, mot de passe `geoserver`

Dans pgAdmin, la base se connecte avec l'hôte `db`, le port `5432`, l'utilisateur `postgres`, le mot de passe `postgres` et la base `mydb`.

Commandes utiles :

```
docker compose ps         # voir si les services tournent
docker compose down       # arrêter
docker compose down -v    # arrêter et supprimer la base (repartir de zéro)
docker compose logs db    # voir les messages de la base de données
```

Le fichier `db/init.sql` n'est lu qu'à la première création de la base. Après l'avoir modifié, il faut faire `docker compose down -v` puis `docker compose up -d`.

En cas de problème :

- « docker n'est pas reconnu » : Docker n'est pas installé, ou il faut rouvrir le terminal.
- « failed to connect to the docker API » : Docker Desktop n'est pas démarré.
- « Impossible de charger le jeu » : la base n'est pas initialisée. Consulter `docker compose logs db`, puis refaire `docker compose down -v` et `docker compose up -d`.
- http://localhost:8080 donne une erreur 404 : utiliser l'adresse complète http://localhost:8080/geoserver et patienter quelques minutes.

## 3. Calcul du score

Le score dépend seulement du temps :

```
score = max(0, 900 - temps écoulé en secondes)
```

- Le chronomètre démarre au chargement de la page d'accueil. Recharger la page relance donc une partie.
- Il s'arrête quand le trésor final est récupéré.
- Le calcul est fait côté serveur, à partir de l'heure de début et de l'heure de fin.
- Plus la partie est rapide, plus le score est élevé : 900 au maximum, 0 au bout de 15 minutes.
- Le joueur saisit un pseudo (20 caractères maximum). Le score est enregistré dans la table `scores` et le top 10 s'affiche sur l'écran d'accueil.

## 4. Solution : ordre et position des objets

Les coordonnées sont données sous la forme (longitude, latitude), comme dans `db/init.sql`.

1. **Couronne**, au Louvre : (2.3449, 48.8596).
2. **Témoin (indice)** : (2.3414, 48.8571). Il indique de chercher la trottinette près d'un goûter.
3. **Trottinette**, près de la Madeleine : (2.3262, 48.8705). Visible à partir du zoom 17. Une fois récupérée, la carte se dézoome.
4. **Boucles d'oreilles** : (2.2933, 48.8559). C'est un bijou supplémentaire.
5. **Fausse piste** : (2.3369, 48.8472). Elle ne mène à rien.
6. **Enquêteur**, au bureau de police : (2.3373, 48.8505). Il conseille de penser « pizza » pour trouver la clé. (place d'Italie)
7. **Clé de la voiture** : (2.3555, 48.8313). Visible seulement à partir du zoom 18.
8. **Voiture** : (2.3476, 48.8385). Il faut sélectionner la clé dans l'inventaire, puis cliquer sur la voiture. Elle fait apparaître l'ingénieur.
9. **Ingénieur**, à Geodata Paris : (2.5869, 48.8411). Il donne le code du coffre : 4821.
10. **Coffre-fort** : (2.6037, 48.8564). Il faut saisir le code 4821.
11. **Trésor final** : (2.6037, 48.8564), à la même place que le coffre. Le récupérer termine la partie.

Enchaînement principal :

Couronne, témoin, trottinette, enquêteur, clé, voiture, ingénieur, coffre-fort, trésor.

Les boucles d'oreilles et la fausse piste ne sont pas sur le chemin principal.

Côté base de données :

- La voiture (id 7) est bloquée par la clé (id 8) et libère l'ingénieur (id 9).
- Le coffre-fort (id 10) est bloqué par le code de l'ingénieur (id 9) et libère le trésor (id 11, objet final).


## 5. Justification des choix techniques
### Base de données
- On a une seule table 'objets' pour les quatre types, distingués par la colonne 'type' (ENUM). Comme les types partagent presque tous leur attributs, ça evite des jointures. Cependant certaines colonnes restent vides selon le type d'objets.
- La position est stocké sous forme de 'geometry(Point,4326)' 
- `id_bloque` et `id_libere` font référence à d'autres objets : on enrichit ici le jeu en modifiant les données, pas le code 
- `code` est en `CHAR(4)` pour conserver les zéros au début.
- `icone_taille` et `icone_ancre` sont des tableaux d'entiers.
- `zoom_apres_recup` permet à un objet de changer le zoom une fois récupéré.
- La table score contient le pseudo, le score et la date
### API
- Elle a été développée avec FlightPHP, et les réponses sont en JSON.
- La géométrie est convertie avec `ST_X` et `ST_Y` en `lat` et `lng`, directement utilisables par Leaflet. Pour des points, le GeoJSON n'était pas nécessaire.
- Les nombres et booléens sont convertis explicitement et le code reste une chaîne.
- Les requêtes avec paramètres sont préparées (protection contre les injections SQL).
- Le code n'est envoyé que pour l'objet de type `code`. La vérification se fait côté navigateur : un joueur averti peut donc le lire.
### Cartographie
- Leaflet : léger, simple, et suffisant pour des marqueurs et une couche WMS. 
- Le fond choisi a été OpenStreetMap car il est gratuit et sans clé d'API
- Pour la carte de chaleur on a une couche WMS 'carto:objets' publiée dans Geoserver (avec une extension WPS).

## 6. Architecture technique

Services Docker :

- `web` : Apache, PHP et Flight, pour le site et l'API (port 1234)
- `db` : PostgreSQL avec PostGIS, pour les objets et les scores (port 5432)
- `pgadmin` : interface d'administration de la base (port 5050)
- `geoserver` : serveur de cartes, pour la carte de chaleur (port 8080)
- `gdal` : outils de conversion de données géographiques

Fichiers principaux :

- `db/init.sql` : création des tables `objets` et `scores`, et des 11 objets
- `apache-php/src/index.php` et `index.inc.php` : point d'entrée, routes et API
- `apache-php/src/db.inc.php` : connexion à la base
- `apache-php/src/views/accueil.php` : page du jeu
- `apache-php/src/assets/js/app.js` : logique du jeu (Vue 3 et Leaflet)
- `apache-php/src/assets/css/style.css` : mise en forme
- `apache-php/src/assets/img/` : icônes des objets
- `geoserver-workspaces/` : couche et style de la carte de chaleur

Routes de l'API :

- `GET /api/objets` : objets chargés au départ du jeu
- `GET /api/objets/{id}` : un objet précis
- `POST /api/fin` : arrête le chronomètre et calcule le score
- `POST /api/scores` : enregistre le pseudo et le score
- `GET /api/scores` : top 10 des scores

Technologies : PHP, Flight, PostgreSQL/PostGIS, Vue 3, Leaflet, OpenStreetMap, GeoServer, Docker Compose.

## 7. Sauvegarde des données

```
docker compose cp geoserver:/opt/geoserver/data_dir/workspaces/. ./geoserver-workspaces/
docker compose exec -t db pg_dump --inserts -U postgres -d mydb > "./db/backup.sql"
```
