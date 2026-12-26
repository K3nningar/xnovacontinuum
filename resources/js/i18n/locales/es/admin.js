/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Provides translated messages for the es admin interface.
 */

export default {
  "siteBrandingSubtitle": "Subtítulo del logotipo",
  "siteBranding": {"heading":"Identidad del juego","title":"Título del logotipo","help":"Este título aparece en el menú superior. El cuadrado muestra su primera letra.","save":"Guardar"},
  "extensionSettings": { "title": "Extensiones", "help": "Desactivar una extensión suspende sus elementos y efectos sin borrar el progreso. La producción pendiente se reanuda al reactivarla; los reclutamientos de oficiales se reembolsan al vencer. Las flotas afectadas regresan sin completar su misión." },
  "adminModules": { "title": "Módulos", "perUniverse": "Estos ajustes se aplican al universo seleccionado.", "universe": "Universo", "noUniverses": "No hay universos disponibles.", "enableFactions": "Activar facciones", "factionsHelp": "Desactivar las facciones suspende sus bonificaciones, restricciones y relaciones diplomáticas sin borrar su configuración.", "global": "Estos ajustes se aplican a todos los universos.", "enableOfficers": "Activar oficiales", "individual": "Oficiales disponibles", "help": "Los oficiales desactivados no se pueden reclutar y sus requisitos se ignoran. Los reclutamientos pendientes se reembolsan al vencer. Las selecciones individuales se conservan al desactivar el módulo.", "warning": "Las bonificaciones de investigación del Espía y el Comandante se suspenden al desactivar estos oficiales.", "save": "Guardar", "saved": "Configuración de módulos guardada." },
  "licenseKeys": { "title": "Generador de claves de licencia", "hint": "Crea claves de acceso únicas y de un solo uso para nuevos registros.", "quantity": "Número de claves (1 a 50)", "generate": "Generar claves", "generated": "Claves generadas", "oneTime": "Cópialas ahora: no volverán a mostrarse al salir de esta página.", "history": "Historial de claves", "empty": "No se han generado claves.", "createdAt": "Creada el", "status": "Estado", "usedBy": "Cuenta registrada", "redeemedAt": "Usada el", "available": "Disponible", "used": "Usada", "pagination": "Páginas de claves" },
  "changelogManual": {
    "title": "Registro manual de cambios",
    "hint": "Este texto es idéntico en todos los idiomas y se muestra inmediatamente cuando la versión es pública.",
    "version": "Versión",
    "date": "Fecha",
    "type": "Tipo",
    "description": "Descripción",
    "add": "Añadir entrada",
    "saved": "Entrada guardada."
  },
  "changelogPublication": {
    "published": "Público",
    "publish": "Hacer público",
    "unpublish": "Ocultar al público",
    "empty": "Todavía no hay cambios públicos.",
    "saved": "Visibilidad actualizada.",
    "baseline": "Hito inicial de desarrollo; publicar este registro no significa publicar el software. Las fechas indican cuándo se realizaron los cambios."
  },
  "adminFlights": {
    "title": "Próximas flotas en vuelo (máximo 25)",
    "empty": "No hay flotas en vuelo.",
    "player": "Jugador",
    "mission": "Misión",
    "arrival": "Llegada"
  },
  "adminStats": {
    "title": "Estadísticas",
    "players": "Jugadores",
    "planets": "Planetas",
    "universes": "Universos",
    "fleets": "Flotas en vuelo"
  },
  "adminLevels": {
    "level0": "Jugador",
    "level1": "Operador",
    "level2": "Moderador",
    "level3": "Administrador",
    "level4": "Fundador"
  },
  "adminPlayerDetails": {
    "faction": "Facción actual",
    "lastIp": "Última IP utilizada",
    "registeredCountry": "País de registro",
    "currentCountry": "País de la última conexión",
    "vpnDetected": "VPN detectada",
    "registrationEmail": "Correo electrónico de registro",
    "lastUserAgent": "Último agente web utilizado",
    "lastPage": "Última página visitada",
    "connectionStatus": "Estado de conexión actual",
    "sessionDuration": "Duración de la sesión",
    "online": "En línea",
    "offline": "Desconectado",
    "yes": "Sí",
    "no": "No",
    "unknown": "Desconocido"
  },
  "adminAudit": {
    "title": "Últimas 50 acciones",
    "empty": "No hay acciones registradas.",
    "actors": "Autor #{actor} · Jugador #{target} · Planeta #{planet}"
  },
  "adminModeration": {
    "title": "Moderación",
    "protected": "No puedes modificar tu propia cuenta ni una cuenta de nivel igual o superior.",
    "suspendedUntil": "Suspendido hasta {date}",
    "days": "Duración en días (1 a 365)",
    "reason": "Motivo",
    "suspend": "Suspender cuenta",
    "unsuspend": "Levantar suspensión",
    "storageLimit": "Las adiciones no pueden superar la capacidad de almacenamiento."
  },
  "adminUniverses": {
    "title": "Abrir un nuevo universo",
    "hint": "Crea un universo activo. Los nuevos jugadores podrán elegirlo al fundar su imperio.",
    "name": "Nombre del universo",
    "slug": "Identificador único",
    "galaxies": "Galaxias (de 1 a 9)",
    "systems": "Sistemas por galaxia (de 1 a 499)",
    "economySpeed": "Velocidad económica (de 0,1 a 100)",
    "fleetSpeed": "Velocidad de flotas (de 0,1 a 100)",
    "create": "Crear y abrir universo",
    "created": "Universo creado y abierto.",
    "list": "Universos existentes",
    "empty": "No hay universos.",
    "open": "Abrir",
    "galaxiesShort": "galaxias",
    "systemsShort": "sistemas",
    "namedSystems": "{count} sistemas con nombre",
    "generatingNames": "Generando nombres celestes…",
    "speeds": "Economía ×{economy} · flotas ×{fleet}",
    "status": { "active": "Abierto", "closed": "Cerrado" }
  },
  "admin": {
    "previous": "Anterior",
    "next": "Siguiente",
    "title": "Administración",
    "eyebrow": "ALTO MANDO",
    "subtitle": "Gestiona los jugadores y sus planetas.",
    "overview": "Resumen",
    "elements": "Elementos",
    "resources": "Recursos",
    "roles": "Roles",
    "universes": "Universos",
    "licenseKeys": "Claves de licencia",
    "players": "Jugadores",
    "search": "Buscar jugador",
    "searchButton": "Buscar",
    "noPlayers": "No se encontraron jugadores.",
    "pagination": "Páginas de jugadores",
    "selection": "Selección",
    "selectPlayer": "Selecciona un jugador.",
    "playerLevel": "Nivel de administrador: {level}",
    "planet": "Planeta",
    "selectPlanet": "Selecciona un planeta",
    "noPlanets": "Este jugador no tiene planetas.",
    "selectPlanetFirst": "Selecciona un planeta para continuar.",
    "category": "Categoría",
    "selectCategory": "Selecciona una categoría",
    "element": "Elemento",
    "selectElement": "Selecciona un elemento",
    "noElements": "No hay elementos disponibles.",
    "amount": "Cantidad",
    "adminLevel": "Nivel de administrador",
    "submit": "Guardar",
    "saving": "Guardando…",
    "success": "Cambio guardado."
  }
};
