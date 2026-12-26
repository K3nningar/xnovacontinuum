/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Provides translated messages for the fr admin interface.
 */

export default {
  "siteBrandingSubtitle": "Sous-titre du logo",
  "siteBranding": {"heading":"Identité du jeu","title":"Titre du logo","help":"Ce titre apparaît dans le menu supérieur. Le carré affiche sa première lettre.","save":"Enregistrer"},
  "extensionSettings": { "title": "Extensions", "help": "Désactiver une extension suspend ses éléments et leurs effets sans effacer les acquis. Les productions en attente reprennent à la réactivation ; les recrutements d’officiers sont remboursés à leur échéance. Les flottes concernées retournent sans accomplir leur mission." },
  "adminModules": { "title": "Modules", "perUniverse": "Ces réglages concernent uniquement cet univers.", "universe": "Univers", "noUniverses": "Aucun univers disponible.", "enableFactions": "Activer les factions", "factionsHelp": "Désactiver les factions suspend leurs bonus, restrictions et relations diplomatiques sans effacer leur configuration.", "global": "Ces réglages s’appliquent à tous les univers.", "enableOfficers": "Activer les officiers", "individual": "Officiers disponibles", "help": "Un officier désactivé ne peut plus être recruté et ses prérequis sont ignorés. Les recrutements en attente sont remboursés à leur échéance. Les choix individuels sont conservés lorsque le module est désactivé.", "warning": "Les bonus de recherche de l’Espion et du Commandant sont suspendus lorsque ces officiers sont désactivés.", "save": "Enregistrer", "saved": "Configuration des modules enregistrée." },
  "licenseKeys": { "title": "Générateur de clés de licence", "hint": "Créez des clés d’accès uniques et à usage unique pour les nouvelles inscriptions.", "quantity": "Nombre de clés (1 à 50)", "generate": "Générer les clés", "generated": "Clés générées", "oneTime": "Copiez-les maintenant : elles ne seront plus affichées après avoir quitté cette page.", "history": "Historique des clés", "empty": "Aucune clé générée.", "createdAt": "Créée le", "status": "Statut", "usedBy": "Compte utilisé", "redeemedAt": "Utilisée le", "available": "Disponible", "used": "Utilisée", "pagination": "Pages des clés" },
  "changelogManual": {
    "title": "Journal manuel des changements",
    "hint": "Ce texte est identique dans toutes les langues et est immédiatement visible lorsque la version est publique.",
    "version": "Version",
    "date": "Date",
    "type": "Type",
    "description": "Description",
    "add": "Ajouter une entrée",
    "saved": "Entrée enregistrée."
  },
  "changelogPublication": {
    "published": "Public",
    "publish": "Rendre public",
    "unpublish": "Masquer au public",
    "empty": "Aucun changement public pour le moment.",
    "saved": "Visibilité mise à jour.",
    "baseline": "Jalon initial de développement ; la publication du journal ne signifie pas que le logiciel est publié. Les dates indiquent quand les changements ont été effectués."
  },
  "adminFlights": {
    "title": "Prochaines flottes en vol (25 maximum)",
    "empty": "Aucune flotte en vol.",
    "player": "Joueur",
    "mission": "Mission",
    "arrival": "Arrivée"
  },
  "adminStats": {
    "title": "Statistiques",
    "players": "Joueurs",
    "planets": "Planètes",
    "universes": "Univers",
    "fleets": "Flottes en vol"
  },
  "adminLevels": {
    "level0": "Joueur",
    "level1": "Opérateur",
    "level2": "Modérateur",
    "level3": "Administrateur",
    "level4": "Fondateur"
  },
  "adminPlayerDetails": {
    "faction": "Faction actuelle",
    "lastIp": "Dernière IP utilisée",
    "registeredCountry": "Pays enregistré",
    "currentCountry": "Pays de la dernière connexion",
    "vpnDetected": "VPN détecté",
    "registrationEmail": "Adresse e-mail d'inscription",
    "lastUserAgent": "Dernier agent web utilisé",
    "lastPage": "Dernière page visitée",
    "connectionStatus": "Statut de connexion actuel",
    "sessionDuration": "Durée de session",
    "online": "En ligne",
    "offline": "Hors ligne",
    "yes": "Oui",
    "no": "Non",
    "unknown": "Inconnu"
  },
  "adminAudit": {
    "title": "Journal des 50 dernières actions",
    "empty": "Aucune action enregistrée.",
    "actors": "Auteur #{actor} · Joueur #{target} · Planète #{planet}"
  },
  "adminModeration": {
    "title": "Modération",
    "protected": "Vous ne pouvez pas modifier votre compte ni un compte de niveau égal ou supérieur.",
    "suspendedUntil": "Suspendu jusqu’au {date}",
    "days": "Durée en jours (1 à 365)",
    "reason": "Motif",
    "suspend": "Suspendre le compte",
    "unsuspend": "Lever la suspension",
    "storageLimit": "Les ajouts ne peuvent pas dépasser la capacité de stockage."
  },
  "adminUniverses": {
    "title": "Ouvrir un nouvel univers",
    "hint": "Créez un univers actif. Il sera proposé aux nouveaux joueurs lors de la création de leur empire.",
    "name": "Nom de l’univers",
    "slug": "Identifiant unique",
    "galaxies": "Galaxies (1 à 9)",
    "systems": "Systèmes par galaxie (1 à 499)",
    "economySpeed": "Vitesse économique (0,1 à 100)",
    "fleetSpeed": "Vitesse des flottes (0,1 à 100)",
    "create": "Créer et ouvrir l’univers",
    "created": "Univers créé et ouvert.",
    "list": "Univers existants",
    "empty": "Aucun univers.",
    "open": "Ouvrir",
    "galaxiesShort": "galaxies",
    "systemsShort": "systèmes",
    "namedSystems": "{count} systèmes nommés",
    "generatingNames": "Génération des noms célestes…",
    "speeds": "Économie ×{economy} · flottes ×{fleet}",
    "status": { "active": "Ouvert", "closed": "Fermé" }
  },
  "admin": {
    "previous": "Précédent",
    "next": "Suivant",
    "title": "Administration",
    "eyebrow": "HAUT COMMANDEMENT",
    "subtitle": "Gérez les joueurs et leurs planètes.",
    "overview": "Vue générale",
    "elements": "Éléments",
    "resources": "Ressources",
    "roles": "Rôles",
    "universes": "Univers",
    "licenseKeys": "Clés de licence",
    "players": "Joueurs",
    "search": "Rechercher un joueur",
    "searchButton": "Rechercher",
    "noPlayers": "Aucun joueur trouvé.",
    "pagination": "Pages des joueurs",
    "selection": "Sélection",
    "selectPlayer": "Sélectionnez un joueur.",
    "playerLevel": "Niveau administrateur : {level}",
    "planet": "Planète",
    "selectPlanet": "Sélectionnez une planète",
    "noPlanets": "Ce joueur ne possède aucune planète.",
    "selectPlanetFirst": "Sélectionnez une planète pour continuer.",
    "category": "Catégorie",
    "selectCategory": "Sélectionnez une catégorie",
    "element": "Élément",
    "selectElement": "Sélectionnez un élément",
    "noElements": "Aucun élément disponible.",
    "amount": "Quantité",
    "adminLevel": "Niveau administrateur",
    "submit": "Enregistrer",
    "saving": "Enregistrement…",
    "success": "Modification enregistrée."
  }
};
