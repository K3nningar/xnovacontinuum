/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.4.1-alpha
 * Revision : 34ddc84
 * Description : Provides shared Spanish interface translations.
 */

export default {
  "artifactNeedsExcavator": "Construye una excavadora en uno de tus planetas para buscar artefactos.",
  "artifactAccessHint": "La búsqueda está disponible en el menú Artefactos.",
  "artifacts": { "title": "Artefactos", "drawDescription": "Una búsqueda por día UTC y cuenta: 0,1 % de probabilidad de encontrar un artefacto disponible en este universo. Solo se puede poseer uno a la vez.", "draw": "Buscar", "disabled": "La extensión World of Wonders está desactivada.", "heldElsewhere": "Tu artefacto está en otro universo.", "held": "Usa tu artefacto antes de volver a buscar.", "drawnToday": "Ya has buscado hoy.", "nothing": "No se encontró ningún artefacto.", "found": "Artefacto encontrado: ¡{name}!", "used": "Artefacto utilizado.", "inventory": "Inventario", "empty": "No hay artefactos en este universo.", "chooseFleet": "Flota en camino", "chooseShip": "Tipo de nave en posesión (legendaria o superior)", "activate": "Usar artefacto", "permanentEffects": "Efectos permanentes", "noEffects": "Sin efectos permanentes." },
  "merchant": { "comingSoon": "Esta función está en desarrollo y estará disponible más adelante." },
  "officers": { "merchant": "Desbloquea el menú Mercader desde el viernes a las 19:00 hasta el lunes a las 03:00, hora de Zúrich." },
  "officerNames": { "merchant": "Axiom el Coleccionista" },
  "elementDescriptions": { "officer_merchant": "Desbloquea el menú Mercader desde el viernes a las 19:00 hasta el lunes a las 03:00, hora de Zúrich." },
  "factionEditor": { "imageUpload": "Subir archivo de imagen", "imageChoose": "Seleccionar archivo", "imageNone": "Ningún archivo seleccionado", "elements": "Elementos disponibles", "elementsHelp": "Desmarca los elementos no disponibles para esta facción. Abre una categoría para editar nombres e imágenes.", "buildings": "Edificios", "ships": "Naves", "defences": "Defensas", "available": "Disponible", "unavailable": "No disponible", "customize": "Personalizar", "customName": "Nombre personalizado (opcional)", "customImage": "Imagen personalizada (ruta local opcional)", "statistics": "Multiplicadores de combate", "statisticsHelp": "De 0,1 a 10; 1 conserva los valores normales.", "attack": "Ataque", "shield": "Escudo", "hull": "Casco" },
  "factions": { "moduleDisabled": "El módulo de facciones está desactivado actualmente.", "title": "Facciones", "faction": "Facción", "historical": "La facción 0 conserva las reglas originales.", "universes": "Universos", "create": "Crear una facción", "key": "Identificador", "name": "Nombre", "description": "Descripción", "image": "Imagen (ruta local)", "diplomacy": "Diplomacia", "hint": "Las facciones sin relación definida son neutrales. Los miembros de una misma facción son aliados, excepto en la facción 0.", "other": "Otra facción", "choose": "Seleccionar", "relation": "Relación", "war": "En guerra", "neutral": "Neutral", "allied": "Aliado", "save": "Guardar", "roster": "Miembros y configuración", "configure": "Configurar", "elements": "Elementos (JSON)", "settingsHelp": "Categorías buildings, ships y defences: available, name, image. Multiplicadores statistics: attack, shield, hull, de 0,1 a 10.", "opening": "Apertura", "openNow": "Abrir inmediatamente", "configureBefore": "Configurar antes de abrir", "membersPlanets": "{members} miembros · {planets} planetas" },
  "rarities": {
    "ordinary": "Común",
    "remarkable": "Notable",
    "exceptional": "Excepcional",
    "epic": "Épico",
    "legendary": "Legendario",
    "mythic": "Mítico",
    "signature": "De firma",
    "unique": "Único"
  },
  "extensionCatalog": {
    "legendTitle": "Leyenda de calidades y extensiones",
    "qualityLabel": "Calidad",
    "extensionLabel": "Extensión",
    "referenceOnly": "Referencia del libro de diseño. No se inventan los datos que faltan y estas fichas no activan los elementos en el juego.",
    "buildingsHeading": "Edificios de extensión",
    "moonHeading": "Edificio lunar de referencia",
    "shipsHeading": "Naves de extensión",
    "officersHeading": "Oficiales de extensión",
    "artifactsHeading": "Artefactos y dispositivos raros",
    "categories": {
      "all": "Todas",
      "artifacts": "Artefactos",
      "special": "Especial"
    },
    "packs": {
      "ground_command": "Ground Command",
      "world_of_wonders": "World of Wonders",
      "trading_aces": "Trading Aces",
      "imperial_fleet": "Imperial Fleet"
    },
    "items": {
      "recruitment_center": { "name": "Centro de reclutamiento" },
      "excavator": { "name": "Excavadora", "effect": "Permite extraer artefactos." },
      "particle_accelerator": { "name": "Acelerador de partículas", "effect": "Reduce a la mitad la duración de las investigaciones épicas o superiores iniciadas en este planeta." },
      "spatial_dock": { "name": "Dique espacial", "effect": "Repara las flotas que regresan en un planeta que tenga luna." },
      "super_cargo": { "name": "Supertransporte" },
      "colossal_cargo": { "name": "Transporte colosal" },
      "drill": { "name": "Taladro" },
      "scout": { "name": "Explorador" },
      "reaper": { "name": "Segador" },
      "collector": { "name": "Axiom el Coleccionista", "effect": "Permite acceder al menú Mercader desde el viernes a las 19:00 hasta el lunes a las 03:00, hora de Zúrich." },
      "pioneer": { "name": "IA de clase Pioneer Vesper-12 (Explorador)", "effect": "Permite acceder al Explorador." },
      "prospector": { "name": "Prospectora Juno Karst (Recolectora)", "effect": "Permite acceder al Taladro." },
      "synchronous_metaflux": { "name": "Metaflujo sincrónico", "effect": "Permite que una flota llegue inmediatamente al destino elegido, una vez." },
      "crystallium_9": { "name": "Crystallium-9", "effect": "Añade un bonus permanente del 5 % a la producción de las minas." },
      "pyroplasma_nova": { "name": "Pyroplasma Nova", "effect": "Instala un esquema en un tipo de nave poseída de calidad legendaria o superior y aumenta sus escudos un 8 %." }
    }
  },
  "elementInfo": {
    "open": "Ver detalles de {name}",
    "close": "Cerrar detalles",
    "requirements": "Requisitos",
    "details": "Información detallada",
    "unavailable": "No hay una descripción ampliada disponible para este elemento."
  },
  "common": {
    "dayShort": "d",
    "hourShort": "h",
    "minuteShort": "min",
    "language": "Idioma",
    "close": "Cerrar",
    "cancel": "Cancelar",
    "select": "Seleccionar",
    "level": "Nivel",
    "levelShort": "Niv.",
    "resources": "Recursos",
    "metal": "Metal",
    "crystal": "Cristal",
    "deuterium": "Deuterio",
    "energy": "Energía",
    "requirements": "Requisitos",
    "none": "Sin requisitos",
    "nextLevel": "SIGUIENTE NIVEL",
    "maxLevel": "Nivel máximo",
    "resourcesMissing": "Recursos insuficientes",
    "missingRequirements": "Requisitos no cumplidos",
    "soon": "Próximamente",
    "languageNames": {
      "fr": "Francés",
      "en": "Inglés",
      "de": "Alemán",
      "es": "Español",
      "it": "Italiano"
    }
  },
  "nav": {
    "command": "Centro de mando",
    "buildings": "Instalaciones",
    "moonBuildings": "Edificios lunares",
    "research": "Laboratorio",
    "fleet": "Cubierta de vuelo",
    "combatSimulator": "Simulador de combate",
    "shipyard": "Astillero",
    "defences": "Centro de defensa",
    "officers": "Estado mayor",
    "merchant": "Mercader",
    "multiAccounts": "Declaración de multicuentas",
    "licenseKeys": "Claves de licencia",
    "online": "UNIVERSO EN LÍNEA",
    "commander": "COMANDANTE",
    "faction": "Facción",
    "logout": "Cerrar sesión",
    "empire": "Imperio",
    "resourcesOf": "Recursos de {scope}",
    "footer": "Un nuevo universo, el mismo espíritu pionero.",
    "technologyTree": "Árbol tecnológico"
  },
  "hud": {
    "navigation": "Navegación del juego",
    "openMenu": "Abrir menú",
    "closeMenu": "Cerrar menú"
  }
};
