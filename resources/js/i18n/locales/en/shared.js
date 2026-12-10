/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.4.0-alpha
 * Revision : 34ddc84
 * Description : Provides translated messages for the en shared interface.
 */

export default {
  "artifactNeedsExcavator": "Build an excavator on one of your planets to search for artifacts.",
  "artifactAccessHint": "Search available from the Artifacts menu.",
  "artifacts": { "title": "Artifacts", "drawDescription": "One search per UTC day and account: a 0.1% chance of finding an artifact available in this universe. Only one artifact can be held at a time.", "draw": "Search", "disabled": "The World of Wonders extension is disabled.", "heldElsewhere": "Your artifact is in another universe.", "held": "Use your artifact before searching again.", "drawnToday": "You have already searched today.", "nothing": "No artifact found.", "found": "Artifact found: {name}!", "used": "Artifact used.", "inventory": "Inventory", "empty": "No artifact in this universe.", "chooseFleet": "Fleet in flight", "chooseShip": "Owned ship type (legendary or higher)", "activate": "Use artifact", "permanentEffects": "Permanent effects", "noEffects": "No permanent effects." },
  "merchant": { "comingSoon": "This feature is under development and will be available later." },
  "officers": { "merchant": "Unlocks the Merchant menu from Friday at 19:00 until Monday at 03:00, Zurich time." },
  "officerNames": { "merchant": "Axiom the Collector" },
  "elementDescriptions": { "officer_merchant": "Unlocks the Merchant menu from Friday at 19:00 until Monday at 03:00, Zurich time." },
  "factionEditor": { "imageUpload": "Upload image file", "imageChoose": "Choose file", "imageNone": "No file selected", "elements": "Available elements", "elementsHelp": "Uncheck elements unavailable to this faction. Open a category to edit names and images.", "buildings": "Buildings", "ships": "Ships", "defences": "Defences", "available": "Available", "unavailable": "Unavailable", "customize": "Customize", "customName": "Custom name (optional)", "customImage": "Custom image (optional local path)", "statistics": "Combat multipliers", "statisticsHelp": "From 0.1 to 10; 1 keeps the normal values.", "attack": "Attack", "shield": "Shield", "hull": "Hull" },
  "factions": { "moduleDisabled": "The factions module is currently disabled.", "title": "Factions", "faction": "Faction", "historical": "Faction 0 keeps the original rules.", "universes": "Universes", "create": "Create a faction", "key": "Identifier", "name": "Name", "description": "Description", "image": "Image (local path)", "diplomacy": "Diplomacy", "hint": "Factions with no defined relationship are neutral. Members of the same faction are allied, except in faction 0.", "other": "Other faction", "choose": "Select", "relation": "Relationship", "war": "At war", "neutral": "Neutral", "allied": "Allied", "save": "Save", "roster": "Members and configuration", "configure": "Configure", "elements": "Elements (JSON)", "settingsHelp": "Categories buildings, ships and defences: available, name, image. Statistics multipliers: attack, shield, hull, from 0.1 to 10.", "opening": "Opening", "openNow": "Open immediately", "configureBefore": "Configure before opening", "membersPlanets": "{members} members · {planets} planets", "directoryTitle": "Faction Codex", "directoryEyebrow": "EMPIRE ARCHIVES", "directorySubtitle": "Discover the factions available in this universe.", "current": "Your faction", "directoryDescription": "Review each faction’s banner, bonuses and signature elements.", "viewDirectory": "View all factions", "noDescription": "No description has been published yet.", "exclusiveElements": "Exclusive and custom elements", "noExclusiveElements": "No exclusive elements configured.", "adminHint": "Administrators can edit faction profiles, bonuses and exclusive elements.", "manage": "Manage factions" },
  "rarities": {
    "ordinary": "Common",
    "remarkable": "Remarkable",
    "exceptional": "Exceptional",
    "epic": "Epic",
    "legendary": "Legendary",
    "mythic": "Mythic",
    "signature": "Signature",
    "unique": "Unique"
  },
  "extensionCatalog": {
    "legendTitle": "Rarity and extension legend",
    "qualityLabel": "Rarity",
    "extensionLabel": "Extension",
    "referenceOnly": "Spreadsheet reference only. Missing data has not been invented, and these entries do not activate the items in game.",
    "buildingsHeading": "Extension buildings",
    "moonHeading": "Referenced moon building",
    "shipsHeading": "Extension ships",
    "officersHeading": "Extension officers",
    "artifactsHeading": "Artifacts and rare devices",
    "categories": {
      "all": "All",
      "artifacts": "Artifacts",
      "special": "Special"
    },
    "packs": {
      "ground_command": "Ground Command",
      "world_of_wonders": "World of Wonders",
      "trading_aces": "Trading Aces",
      "imperial_fleet": "Imperial Fleet"
    },
    "items": {
      "recruitment_center": { "name": "Recruitment Centre" },
      "excavator": { "name": "Excavator", "effect": "Allows artifacts to be extracted." },
      "particle_accelerator": { "name": "Particle Accelerator", "effect": "Halves research time for Epic-or-higher technologies started on this planet." },
      "spatial_dock": { "name": "Spatial Dock", "effect": "Repairs returning fleets at a planet that has a moon." },
      "super_cargo": { "name": "Super Transporter" },
      "colossal_cargo": { "name": "Colossal Transporter" },
      "drill": { "name": "Drill" },
      "scout": { "name": "Scout" },
      "reaper": { "name": "Reaper" },
      "collector": { "name": "Axiom the Collector", "effect": "Unlocks the Merchant menu from Friday at 19:00 until Monday at 03:00, Zurich time." },
      "pioneer": { "name": "Pioneer-class AI Vesper-12 (Explorer)", "effect": "Unlocks the Scout." },
      "prospector": { "name": "Prospector Juno Karst (Collector)", "effect": "Unlocks the Drill." },
      "synchronous_metaflux": { "name": "Synchronous Metaflux", "effect": "Lets a fleet move immediately to a chosen destination, once." },
      "crystallium_9": { "name": "Crystallium-9", "effect": "Adds a permanent 5% production bonus to mines." },
      "pyroplasma_nova": { "name": "Pyroplasma Nova", "effect": "Installs a schematic on an owned Legendary-or-higher ship type, increasing its shields by 8%." }
    }
  },
  "elementInfo": {
    "open": "View details for {name}",
    "close": "Close details",
    "requirements": "Requirements",
    "details": "Detailed information",
    "unavailable": "No extended description is available for this element."
  },
  "common": {
    "dayShort": "d",
    "hourShort": "h",
    "minuteShort": "min",
    "language": "Language",
    "close": "Close",
    "cancel": "Cancel",
    "select": "Select",
    "level": "Level",
    "levelShort": "Lvl.",
    "resources": "Resources",
    "metal": "Metal",
    "crystal": "Crystal",
    "deuterium": "Deuterium",
    "energy": "Energy",
    "requirements": "Requirements",
    "none": "No requirements",
    "nextLevel": "NEXT LEVEL",
    "maxLevel": "Maximum level",
    "resourcesMissing": "Insufficient resources",
    "missingRequirements": "Requirements not met",
    "soon": "Coming soon",
    "languageNames": {
      "fr": "French",
      "en": "English",
      "de": "German",
      "es": "Spanish",
      "it": "Italian"
    }
  },
  "nav": {
    "command": "Command center",
    "buildings": "Facilities",
    "moonBuildings": "Lunar buildings",
    "research": "Laboratory",
    "fleet": "Flight deck",
    "combatSimulator": "Combat simulator",
    "shipyard": "Shipyard",
    "defences": "Defense center",
    "officers": "High command",
    "merchant": "Merchant",
    "multiAccounts": "Multi-account declaration",
    "licenseKeys": "License keys",
    "online": "UNIVERSE ONLINE",
    "commander": "COMMANDER",
    "faction": "Faction",
    "logout": "Log out",
    "empire": "Empire",
    "resourcesOf": "{scope} resources",
    "footer": "A new universe, the same pioneering spirit.",
    "technologyTree": "Technology tree"
  },
  "hud": {
    "navigation": "Game navigation",
    "openMenu": "Open menu",
    "closeMenu": "Close menu"
  }
};
