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
    </header>

    <div id="carte"></div>

    <!-- Message au joueur (clic pour fermer) -->
    <div class="message" v-if="message" @click="message = ''">{{ message }}</div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/vue@3.5.13/dist/vue.global.prod.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>