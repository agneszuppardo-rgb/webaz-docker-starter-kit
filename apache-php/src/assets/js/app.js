console.log('app.js version 2 chargé');
// Les objets Leaflet sont gardés HORS de Vue : Vue les transformerait en
// proxys réactifs, ce qui peut casser Leaflet.
let carte;
let chaleur; // couche WMS, elle est gardée hors de vue pour ne pas la recréer à chaque zoom 
const marqueurs = {}; // id de l'objet -> { marqueur, objet }

Vue.createApp({
  data() {
    return {
      inventaire: [],  // objets récupérés par le joueur
      selection: null, // id de l'objet sélectionné dans l'inventaire
      message: '',     // message affiché au joueur
      coffre: null,    // objet dont on saisit le code
      saisie: '',      // code tapé par le joueur
      scores: [], 
      accueil: true, 
      scoreFinal: null, 
      pseudo: '',
      tricher: false,
    };
  },

  // La carte est créée dans mounted : le DOM (#carte) existe à ce moment
  mounted() {
    this.initCarte();
    this.chargerObjetsDepart();
    this.chargerScores();
  },
  watch: {
    // Affiche ou retire la carte de chaleur quand la case change
        tricher(actif) {
      if (actif) chaleur.addTo(carte);
      else carte.removeLayer(chaleur);
    },
  },
// début des methodes 
  methods: {
    // Crée la carte Leaflet avec le fond OpenStreetMap
    initCarte() {
      carte = L.map('carte').setView([48.8810, 2.3358], 15);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
      }).addTo(carte);
      // Un marqueur n'est visible qu'à partir de son niveau de zoom minimum
      carte.on('zoomend', () => this.majVisibilite());
      carte.setMinZoom(14)
      chaleur = L.tileLayer.wms('http://localhost:8080/geoserver/carto/wms', {
        layers: 'carto:objets',
        format: 'image/png',
        transparent: true,
      });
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
    async clicObjet(objet) {
      switch (objet.type) {
        case 'recuperable':
          this.recuperer(objet);
          break;
        case 'code':
          // L'objet affiche simplement son code à 4 chiffres
          this.message = `Code : ${objet.code}`;
          break;
          // bloque_par_objet et bloque_par_code : 
        case 'bloque_par_objet':
          if (this.selection === objet.idBloque) {
            this.debloquer(objet);
        } else {
            // quand le joueur n'a pas le bon objet on demande à l'API quel objet est nécessaire
            const reponse = await fetch(`api/objets/${objet.idBloque}`);
            const bloquant = await reponse.json();
            this.message = `${objet.indice} (objet requis : ${bloquant.nom})`;
          }
          break;
        case 'bloque_par_code':
          this.coffre = objet; // affiche le formulaire
          this.saisie = '';
          this.message = objet.indice;
          break;
      }
    },

    // Objet récupérable : passe dans l'inventaire et disparaît de la carte
    recuperer(objet) {
      this.inventaire.push(objet);
      carte.removeLayer(marqueurs[objet.id].marqueur);
      delete marqueurs[objet.id];
      this.message = `Vous avez récupéré : ${objet.nom}` + (objet.indice ? ` (${objet.indice})` : '');
      
      // Certains objets changent le zoom quand on les récupère
      if (objet.zoomApresRecup) {
        carte.setMinZoom(0);
        carte.flyTo(carte.getCenter(), objet.zoomApresRecup); // dézoom animé
 }
      if (objet.final) this.terminer();
    },

    // Sélection (ou désélection) d'un objet de l'inventaire
    selectionner(objet) {
      this.selection = this.selection === objet.id ? null : objet.id;
    },
    // Retire l'objet bloqué et fait apparaître celui qu'il libère
    async debloquer(objet) {
      carte.removeLayer(marqueurs[objet.id].marqueur);
      delete marqueurs[objet.id];
      const reponse = await fetch(`api/objets/${objet.idLibere}`);
      this.ajouterMarqueur(await reponse.json());
      this.message = 'Débloqué ! Un nouvel objet est apparu.';
    },

    async verifierCode() {
      const reponse = await fetch(`api/objets/${this.coffre.idBloque}`);
      const objetCode = await reponse.json();
      if (this.saisie === objetCode.code) {
        this.debloquer(this.coffre);
        this.coffre = null;
      } else {
        this.message = 'Code incorrect.';
      }
    },

    async chargerScores() {
      const reponse = await fetch('api/scores');
      this.scores = await reponse.json();
    },

    async terminer() {
      const reponse = await fetch('api/fin', { method: 'POST' });
      this.scoreFinal = (await reponse.json()).score;
    },

    async enregistrerScore() {
      const reponse = await fetch('api/scores', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ pseudo: this.pseudo }),
      });
      if (!reponse.ok) {
        this.message = 'Score non enregistré.';
        return;
      }
      this.scoreFinal = null;
      await this.chargerScores();
      this.accueil = true;
    },
  }, // fin des methodes
  

  
}).mount('#app');