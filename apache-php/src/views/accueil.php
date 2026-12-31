<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>geoEscape</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="assets/css/style.css">
    
</head>
<body>
<div id="app">
    <header>
        <h1>geoEscape</h1>
        <!-- Inventaire : un clic sélectionne un objet (utile pour débloquer) -->
        <div class="inventaire">
            <div v-for="objet in inventaire" :key="objet.id"
                 class="slot" :class="{ selectionne: selection === objet.id }"
                 :title="objet.nom" @click="selectionner(objet)">
                <img :src="objet.icone.url" :alt="objet.nom">
            </div>
        </div>
        <label><input type="checkbox" v-model="tricher"> Tricher</label>
    </header>

    <div id="carte"></div>

    <!-- Message au joueur (clic pour fermer) -->
    <div class="message" v-if="message" @click="message = ''">{{ message }}</div>
    <form class="saisie" v-if="coffre" @submit.prevent="verifierCode">
        <input v-model="saisie" maxlength="4" inputmode="numeric" placeholder="Code">
        <button>Valider</button>
        <button type="button" @click="coffre = null">Fermer</button>
    </form>
    <div class="saisie" v-if="accueil">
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

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/vue@3.5.13/dist/vue.global.prod.js"></script>
<script src="assets/js/app.js?v=2"></script>
</body>
</html>