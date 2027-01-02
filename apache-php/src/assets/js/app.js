console.log('app.js version 3 chargé');   // verifier ce n'est pas une ancienne version qui se charge
// Les objets Leaflet sont gardés en dehors de Vue car Vue les transformerait en proxys réactifs, ce qui peut casser Leaflet.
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
      scores: [],       // tableau des scores
      accueil: true, 
      scoreFinal: null,   // score final du joueur (temps écoulé en secondes)
      pseudo: '',        // nom du joueur pour enregistrer le score
      tricher: false,    // carte de chaleur affichée ou non
      intro: true,        // fenêtre d'introduction du contexte du jeu qui s'affiche au démarrage
    };
  },

  // La carte est créée dans mounted : le DOM (#carte) existe à ce moment
  mounted() {
    this.initCarte();
    this.chargerObjetsDepart();
    this.chargerScores();
  },
  watch: {
    // Affiche ou retire la carte de chaleur quand la case est coché ou non
        tricher(actif) {
      if (actif) chaleur.addTo(carte);    // ajoute la couche WMS
      else carte.removeLayer(chaleur);    // retire la couche WMS
    },
  },
// début des methodes 
  methods: {
    // Crée la carte Leaflet avec le fond OpenStreetMap
    initCarte() {
      carte = L.map('carte').setView([48.8621, 2.3374], 15);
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
        const reponse = await fetch('api/objets'); // on appelle uniquement les objets de depart (depart = true)
        const objets = await reponse.json();       
        objets.forEach(objet => this.ajouterMarqueur(objet));
      } catch (e) {                                      // si l'API ne répond pas ou renvoie une erreur
        this.message = 'Impossible de charger le jeu.';  // message d'erreur affiché au joueur
      }
    },

    // Crée le marqueur d'un objet (position, icône, clic)
    ajouterMarqueur(objet) {
      const icone = L.icon({
        iconUrl: objet.icone.url,          // URL de l'image de l'icône
        iconSize: objet.icone.taille,      // taille de l'icône en pixels
        iconAnchor: objet.icone.ancre,     // point de l'icône qui correspond à la position de l'objet
      });
      const marqueur = L.marker([objet.lat, objet.lng], { icon: icone, title: objet.nom });
      marqueur.on('click', () => this.clicObjet(objet)); // clic sur le marqueur : on appelle la méthode clicObjet avec l'objet correspondant
      marqueurs[objet.id] = { marqueur, objet };         // on garde le marqueur pour pouvoir le retirer plus tard
      this.majVisibilite();                              // affiche le marqueur si le zoom est suffisant
    },

    // Affiche ou masque chaque marqueur selon le zoom courant
    majVisibilite() {
      const zoom = carte.getZoom();     // niveau de zoom courant
      for (const id in marqueurs) {
        const { marqueur, objet } = marqueurs[id];
        const visible = zoom >= objet.minZoom;
        if (visible && !carte.hasLayer(marqueur)) marqueur.addTo(carte);
        if (!visible && carte.hasLayer(marqueur)) carte.removeLayer(marqueur);
      }
    },

    // Action déclenchée au clic, selon le type de l'objet
    async clicObjet(objet) {
      switch (objet.type) {          // differents cas pour chaque type d'objet
        case 'recuperable':
          this.recuperer(objet);
          break;
        case 'code':
          // L'objet affiche simplement son code à 4 chiffres
          this.message = `Code : ${objet.code}`;
          break;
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
      this.inventaire.push(objet);                          // ajoute l'objet à l'inventaire du joueur
      carte.removeLayer(marqueurs[objet.id].marqueur);
      delete marqueurs[objet.id];
      this.message = `Vous avez récupéré : ${objet.nom}` + (objet.indice ? ` (${objet.indice})` : '');
      
      // Certains objets changent le zoom quand on les récupère   (c'est le cas de la trotinette qui dézoome pour voir la ville)
      if (objet.zoomApresRecup) {
        carte.setMinZoom(0);
        carte.flyTo(carte.getCenter(), objet.zoomApresRecup); // dézoom animé
 }
      if (objet.final) this.terminer();
    },

    // Sélection (ou désélection) d'un objet de l'inventaire    (ça va nous servir pour debloquer la voiture avec la cle)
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

    async verifierCode() {                     // methode pour verifier le code saisi par le joueur et debloquer le coffre si le code est correct
      const reponse = await fetch(`api/objets/${this.coffre.idBloque}`);    // on appelle l'API pour récupérer l'objet bloqué par le coffre
      const objetCode = await reponse.json();
      if (this.saisie === objetCode.code) {
        this.debloquer(this.coffre);
        this.coffre = null;
      } else {
        this.message = 'Code incorrect.';
      }
    },

    async chargerScores() {             // methode pour charger les scores depuis l'API et les stocker dans la variable scores
      const reponse = await fetch('api/scores');  // on appelle l'API pour récupérer les scores
      this.scores = await reponse.json();
    },

    async terminer() {                    // methode pour terminer le jeu et calculer le score final
      const reponse = await fetch('api/fin', { method: 'POST' });    // on utilise la méthode POST pour signaler la fin du jeu et calculer le score
      this.scoreFinal = (await reponse.json()).score;
    },

    async enregistrerScore() {            // methode pour enregistrer le score final du joueur avec son pseudo
      const reponse = await fetch('api/scores', {
        method: 'POST',                   // on utilise la methode POST pour envoyer le pseudo et le score au serveur
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ pseudo: this.pseudo }),   // on envoie le pseudo du joueur au serveur pour enregistrer le score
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