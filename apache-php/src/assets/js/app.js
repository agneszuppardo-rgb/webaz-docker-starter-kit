// Les objets Leaflet sont gardés HORS de Vue : Vue les transformerait en
// proxys réactifs, ce qui peut casser Leaflet.
let carte;
const marqueurs = {}; // id de l'objet -> { marqueur, objet }

Vue.createApp({
  data() {
    return {
      inventaire: [],  // objets récupérés par le joueur
      selection: null, // id de l'objet sélectionné dans l'inventaire
      message: '',     // message affiché au joueur
    };
  },

  // La carte est créée dans mounted : le DOM (#carte) existe à ce moment
  mounted() {
    this.initCarte();
    this.chargerObjetsDepart();
  },

  methods: {
    // Crée la carte Leaflet avec le fond OpenStreetMap
    initCarte() {
      carte = L.map('carte').setView([48.8575, 2.343], 15);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
      }).addTo(carte);
      // Un marqueur n'est visible qu'à partir de son niveau de zoom minimum
      carte.on('zoomend', () => this.majVisibilite());
    },

    // Appelle l'API : uniquement les objets utiles au départ du jeu
    async chargerObjetsDepart() {
      try {
        const reponse = await fetch('api/objets');
        const objets = await reponse.json();
        objets.forEach(objet => this.ajouterMarqueur(objet));
      } catch (e) {
        this.message = 'Impossible de charger le jeu.';
      }
    },

    // Crée le marqueur d'un objet (position, icône, clic)
    ajouterMarqueur(objet) {
      const icone = L.icon({
        iconUrl: objet.icone.url,
        iconSize: objet.icone.taille,
        iconAnchor: objet.icone.ancre,
      });
      const marqueur = L.marker([objet.lat, objet.lng], { icon: icone, title: objet.nom });
      marqueur.on('click', () => this.clicObjet(objet));
      marqueurs[objet.id] = { marqueur, objet };
      this.majVisibilite();
    },

    // Affiche ou masque chaque marqueur selon le zoom courant
    majVisibilite() {
      const zoom = carte.getZoom();
      for (const id in marqueurs) {
        const { marqueur, objet } = marqueurs[id];
        const visible = zoom >= objet.minZoom;
        if (visible && !carte.hasLayer(marqueur)) marqueur.addTo(carte);
        if (!visible && carte.hasLayer(marqueur)) carte.removeLayer(marqueur);
      }
    },

    // Action déclenchée au clic, selon le type de l'objet
    clicObjet(objet) {
      switch (objet.type) {
        case 'recuperable':
          this.recuperer(objet);
          break;
        case 'code':
          // L'objet affiche simplement son code à 4 chiffres
          this.message = `Code : ${objet.code}`;
          break;
        default:
          // bloque_par_objet et bloque_par_code : étape suivante
          this.message = 'Cet objet est bloqué...';
      }
    },

    // Objet récupérable : passe dans l'inventaire et disparaît de la carte
    recuperer(objet) {
      this.inventaire.push(objet);
      carte.removeLayer(marqueurs[objet.id].marqueur);
      delete marqueurs[objet.id];
      this.message = `Vous avez récupéré : ${objet.nom} (+${objet.indice})`;
    },

    // Sélection (ou désélection) d'un objet de l'inventaire
    selectionner(objet) {
      this.selection = this.selection === objet.id ? null : objet.id;
    },
  },
}).mount('#app');