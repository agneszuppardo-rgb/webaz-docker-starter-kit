<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Les bijoux de la couronne</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="assets/css/style.css">
    
</head>
<body>
<div id="app">
    <div class="saisie intro" v-if="intro">               <!-- fenetre de contextualisation du jeu qui s'affiche au démarrage -->
        <h2>Contexte du jeu</h2>
        <p>Les bijoux de la couronne d'Eugénie ont été volés! Partez à la poursuite des voleurs et retrouvez le trésor perdu. Vous avez 15 minutes pour le récupérer avant qu'il ne disparaisse à jamais!</p>
        <button @click="intro= false"> Fermer</button>
    </div>
    <header>
        <h1>Les bijoux de la couronne</h1>
        <!-- Inventaire : un clic sélectionne un objet (utile pour débloquer un autre objet) -->
        <div class="inventaire">
            <div v-for="objet in inventaire" :key="objet.id"
                 class="slot" :class="{ selectionne: selection === objet.id }"
                 :title="objet.nom" @click="selectionner(objet)">
                <img :src="objet.icone.url" :alt="objet.nom">
            </div>
        </div>
        <label><input type="checkbox" v-model="tricher"> Tricher</label>     <!-- si l'on coche cette case la carte de chaleur s'affichera pour montrer la position approximative des objets sur la carte -->
    </header>

    <div id="carte"></div>

    <!-- Message au joueur (clic pour fermer) -->
    <div class="message" v-if="message" @click="message = ''">{{ message }}</div>
    <form class="saisie" v-if="coffre" @submit.prevent="verifierCode">
        <input v-model="saisie" maxlength="4" inputmode="numeric" placeholder="Code">
        <button>Valider</button>
        <button type="button" @click="coffre = null">Fermer</button>
    </form>
    <div class="saisie classement" v-if="accueil">
    <h2>Table des scores</h2>
    <ol>
        <li v-for="s in scores" :key="s.id">{{ s.pseudo }} : {{ s.score }}</li>
    </ol>
    <!-- Recharger la page relance une nouvelle partie -->
    <button @click="accueil = false" v-if="inventaire.length === 0">Jouer</button>
    <a href="">Nouvelle partie</a>
</div>

<form class="saisie" v-if="scoreFinal !== null" @submit.prevent="enregistrerScore">
    <p>Bravo ! Score : {{ scoreFinal }}</p>
    <input v-model="pseudo" maxlength="20" placeholder="Pseudo" required>
    <button>Enregistrer</button>
</form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>       <!-- librairie de cartographie -->
<script src="https://unpkg.com/vue@3.5.13/dist/vue.global.prod.js"></script>
<script src="assets/js/app.js?v=3"></script>                                  <!-- script principal de l'application -->
</body>
</html>