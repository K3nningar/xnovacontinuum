/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Provides translated messages for the it admin interface.
 */

export default {
  "siteBrandingSubtitle": "Sottotitolo del logo",
  "siteBranding": {"heading":"Identità del gioco","title":"Titolo del logo","help":"Questo titolo appare nel menu superiore. Il quadrato mostra la sua prima lettera.","save":"Salva"},
  "extensionSettings": { "title": "Espansioni", "help": "Disattivare un'espansione sospende i suoi elementi ed effetti senza cancellare i progressi. Le produzioni in attesa riprendono alla riattivazione; i reclutamenti degli ufficiali vengono rimborsati alla scadenza. Le flotte interessate tornano senza completare la missione." },
  "adminModules": { "title": "Moduli", "perUniverse": "Queste impostazioni si applicano solo a questo universo.", "universe": "Universo", "noUniverses": "Nessun universo disponibile.", "enableFactions": "Attiva fazioni", "factionsHelp": "Disattivare le fazioni sospende bonus, restrizioni e relazioni diplomatiche senza eliminare la configurazione.", "global": "Queste impostazioni si applicano a tutti gli universi.", "enableOfficers": "Attiva ufficiali", "individual": "Ufficiali disponibili", "help": "Gli ufficiali disattivati non possono essere reclutati e i loro requisiti vengono ignorati. I reclutamenti in attesa sono rimborsati alla scadenza. Le scelte individuali vengono conservate.", "warning": "I bonus di ricerca di Spia e Comandante sono sospesi quando questi ufficiali sono disattivati.", "save": "Salva", "saved": "Impostazioni dei moduli salvate." },
  "licenseKeys": { "title": "Generatore di chiavi di licenza", "hint": "Crea chiavi di accesso uniche e monouso per le nuove registrazioni.", "quantity": "Numero di chiavi (da 1 a 50)", "generate": "Genera chiavi", "generated": "Chiavi generate", "oneTime": "Copiale ora: non verranno mostrate di nuovo dopo aver lasciato questa pagina.", "history": "Cronologia chiavi", "empty": "Nessuna chiave generata.", "createdAt": "Creata il", "status": "Stato", "usedBy": "Account registrato", "redeemedAt": "Usata il", "available": "Disponibile", "used": "Usata", "pagination": "Pagine delle chiavi" },
  "changelogManual": {
    "title": "Registro manuale delle modifiche",
    "hint": "Questo testo è identico in tutte le lingue ed è immediatamente visibile quando la versione è pubblica.",
    "version": "Versione",
    "date": "Data",
    "type": "Tipo",
    "description": "Descrizione",
    "add": "Aggiungi voce",
    "saved": "Voce salvata."
  },
  "changelogPublication": {
    "published": "Pubblico",
    "publish": "Rendi pubblico",
    "unpublish": "Nascondi al pubblico",
    "empty": "Nessuna modifica pubblica per ora.",
    "saved": "Visibilità aggiornata.",
    "baseline": "Primo traguardo di sviluppo; pubblicare il registro non significa pubblicare il software. Le date indicano quando sono state apportate le modifiche."
  },
  "adminFlights": {
    "title": "Prossime flotte in volo (massimo 25)",
    "empty": "Nessuna flotta in volo.",
    "player": "Giocatore",
    "mission": "Missione",
    "arrival": "Arrivo"
  },
  "adminStats": {
    "title": "Statistiche",
    "players": "Giocatori",
    "planets": "Pianeti",
    "universes": "Universi",
    "fleets": "Flotte in volo"
  },
  "adminLevels": {
    "level0": "Giocatore",
    "level1": "Operatore",
    "level2": "Moderatore",
    "level3": "Amministratore",
    "level4": "Fondatore"
  },
  "adminPlayerDetails": {
    "faction": "Fazione attuale",
    "lastIp": "Ultimo indirizzo IP utilizzato",
    "registeredCountry": "Paese di registrazione",
    "currentCountry": "Paese dell’ultima connessione",
    "vpnDetected": "VPN rilevata",
    "registrationEmail": "Indirizzo e-mail di registrazione",
    "lastUserAgent": "Ultimo agente web utilizzato",
    "lastPage": "Ultima pagina visitata",
    "connectionStatus": "Stato della connessione attuale",
    "sessionDuration": "Durata della sessione",
    "online": "Online",
    "offline": "Offline",
    "yes": "Sì",
    "no": "No",
    "unknown": "Sconosciuto"
  },
  "adminAudit": {
    "title": "Ultime 50 azioni",
    "empty": "Nessuna azione registrata.",
    "actors": "Autore #{actor} · Giocatore #{target} · Pianeta #{planet}"
  },
  "adminModeration": {
    "title": "Moderazione",
    "protected": "Non puoi modificare il tuo account o un account di livello uguale o superiore.",
    "suspendedUntil": "Sospeso fino al {date}",
    "days": "Durata in giorni (da 1 a 365)",
    "reason": "Motivo",
    "suspend": "Sospendi account",
    "unsuspend": "Revoca sospensione",
    "storageLimit": "Le aggiunte non possono superare la capacità di stoccaggio."
  },
  "adminUniverses": {
    "title": "Apri un nuovo universo",
    "hint": "Crea un universo attivo. I nuovi giocatori potranno sceglierlo quando fondano il proprio impero.",
    "name": "Nome dell’universo",
    "slug": "Identificatore univoco",
    "galaxies": "Galassie (da 1 a 9)",
    "systems": "Sistemi per galassia (da 1 a 499)",
    "economySpeed": "Velocità economica (da 0,1 a 100)",
    "fleetSpeed": "Velocità flotte (da 0,1 a 100)",
    "create": "Crea e apri universo",
    "created": "Universo creato e aperto.",
    "list": "Universi esistenti",
    "empty": "Nessun universo.",
    "open": "Apri",
    "galaxiesShort": "galassie",
    "systemsShort": "sistemi",
    "namedSystems": "{count} sistemi nominati",
    "generatingNames": "Generazione dei nomi celesti…",
    "speeds": "Economia ×{economy} · flotte ×{fleet}",
    "status": { "active": "Aperto", "closed": "Chiuso" }
  },
  "admin": {
    "previous": "Precedente",
    "next": "Successivo",
    "title": "Amministrazione",
    "eyebrow": "ALTO COMANDO",
    "subtitle": "Gestisci i giocatori e i loro pianeti.",
    "overview": "Panoramica",
    "elements": "Elementi",
    "resources": "Risorse",
    "roles": "Ruoli",
    "universes": "Universi",
    "licenseKeys": "Chiavi di licenza",
    "players": "Giocatori",
    "search": "Cerca un giocatore",
    "searchButton": "Cerca",
    "noPlayers": "Nessun giocatore trovato.",
    "pagination": "Pagine dei giocatori",
    "selection": "Selezione",
    "selectPlayer": "Seleziona un giocatore.",
    "playerLevel": "Livello amministratore: {level}",
    "planet": "Pianeta",
    "selectPlanet": "Seleziona un pianeta",
    "noPlanets": "Questo giocatore non ha pianeti.",
    "selectPlanetFirst": "Seleziona un pianeta per continuare.",
    "category": "Categoria",
    "selectCategory": "Seleziona una categoria",
    "element": "Elemento",
    "selectElement": "Seleziona un elemento",
    "noElements": "Nessun elemento disponibile.",
    "amount": "Quantità",
    "adminLevel": "Livello amministratore",
    "submit": "Salva",
    "saving": "Salvataggio…",
    "success": "Modifica salvata."
  }
};
