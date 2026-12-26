/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Provides translated messages for the en admin interface.
 */

export default {
  "siteBrandingSubtitle": "Logo subtitle",
  "siteBranding": {"heading":"Game branding","title":"Logo title","help":"This title appears in the top menu. The square displays its first letter.","save":"Save"},
  "extensionSettings": { "title": "Extensions", "help": "Disabling an extension suspends its elements and effects without deleting progress. Pending production resumes on reactivation; officer recruitment is refunded when due. Affected fleets return without completing their mission." },
  "adminModules": { "title": "Modules", "perUniverse": "These settings apply to the selected universe.", "universe": "Universe", "noUniverses": "No universes available.", "enableFactions": "Enable factions", "factionsHelp": "Disabling factions suspends their bonuses, restrictions and diplomatic relations without deleting their settings.", "global": "These settings apply to all universes.", "enableOfficers": "Enable officers", "individual": "Available officers", "help": "Disabled officers cannot be recruited and their prerequisites are ignored. Pending recruitments are refunded when due. Individual selections are retained when the module is disabled.", "warning": "Spy and Commander research bonuses are suspended when these officers are disabled.", "save": "Save", "saved": "Module settings saved." },
  "licenseKeys": { "title": "License key generator", "hint": "Create unique, single-use access keys for new registrations.", "quantity": "Number of keys (1 to 50)", "generate": "Generate keys", "generated": "Keys generated", "oneTime": "Copy them now: they will not be shown again after you leave this page.", "history": "Key history", "empty": "No keys generated.", "createdAt": "Created at", "status": "Status", "usedBy": "Registered account", "redeemedAt": "Used at", "available": "Available", "used": "Used", "pagination": "Key pages" },
  "changelogManual": {
    "title": "Manual changelog",
    "hint": "This text is identical in all languages and is immediately visible when the version is public.",
    "version": "Version",
    "date": "Date",
    "type": "Type",
    "description": "Description",
    "add": "Add entry",
    "saved": "Entry saved."
  },
  "changelogPublication": {
    "published": "Public",
    "publish": "Make public",
    "unpublish": "Hide from public",
    "empty": "No public changes yet.",
    "saved": "Visibility updated.",
    "baseline": "Initial development milestone; publishing this changelog does not indicate a software release. Dates indicate when changes were made."
  },
  "adminFlights": {
    "title": "Next fleets in flight (up to 25)",
    "empty": "No fleets in flight.",
    "player": "Player",
    "mission": "Mission",
    "arrival": "Arrival"
  },
  "adminStats": {
    "title": "Statistics",
    "players": "Players",
    "planets": "Planets",
    "universes": "Universes",
    "fleets": "Fleets in flight"
  },
  "adminLevels": {
    "level0": "Player",
    "level1": "Operator",
    "level2": "Moderator",
    "level3": "Administrator",
    "level4": "Founder"
  },
  "adminPlayerDetails": {
    "faction": "Current faction",
    "lastIp": "Last IP used",
    "registeredCountry": "Registered country",
    "currentCountry": "Country of last connection",
    "vpnDetected": "VPN detected",
    "registrationEmail": "Registration email",
    "lastUserAgent": "Last web user agent",
    "lastPage": "Last visited page",
    "connectionStatus": "Current connection status",
    "sessionDuration": "Session duration",
    "online": "Online",
    "offline": "Offline",
    "yes": "Yes",
    "no": "No",
    "unknown": "Unknown"
  },
  "adminAudit": {
    "title": "Last 50 actions",
    "empty": "No actions recorded.",
    "actors": "Actor #{actor} · Player #{target} · Planet #{planet}"
  },
  "adminModeration": {
    "title": "Moderation",
    "protected": "You cannot modify your own account or one with an equal or higher level.",
    "suspendedUntil": "Suspended until {date}",
    "days": "Duration in days (1 to 365)",
    "reason": "Reason",
    "suspend": "Suspend account",
    "unsuspend": "Lift suspension",
    "storageLimit": "Additions cannot exceed storage capacity."
  },
  "adminUniverses": {
    "title": "Open a new universe",
    "hint": "Create an active universe. New players can choose it when founding their empire.",
    "name": "Universe name",
    "slug": "Unique identifier",
    "galaxies": "Galaxies (1 to 9)",
    "systems": "Systems per galaxy (1 to 499)",
    "economySpeed": "Economy speed (0.1 to 100)",
    "fleetSpeed": "Fleet speed (0.1 to 100)",
    "create": "Create and open universe",
    "created": "Universe created and opened.",
    "list": "Existing universes",
    "empty": "No universes.",
    "open": "Open",
    "galaxiesShort": "galaxies",
    "systemsShort": "systems",
    "namedSystems": "{count} systems named",
    "generatingNames": "Generating celestial names…",
    "speeds": "Economy ×{economy} · fleets ×{fleet}",
    "status": { "active": "Open", "closed": "Closed" }
  },
  "admin": {
    "previous": "Previous",
    "next": "Next",
    "title": "Administration",
    "eyebrow": "HIGH COMMAND",
    "subtitle": "Manage players and their planets.",
    "overview": "Overview",
    "elements": "Elements",
    "resources": "Resources",
    "roles": "Roles",
    "universes": "Universes",
    "licenseKeys": "License keys",
    "players": "Players",
    "search": "Search for a player",
    "searchButton": "Search",
    "noPlayers": "No players found.",
    "pagination": "Player pages",
    "selection": "Selection",
    "selectPlayer": "Select a player.",
    "playerLevel": "Admin level: {level}",
    "planet": "Planet",
    "selectPlanet": "Select a planet",
    "noPlanets": "This player has no planets.",
    "selectPlanetFirst": "Select a planet to continue.",
    "category": "Category",
    "selectCategory": "Select a category",
    "element": "Element",
    "selectElement": "Select an element",
    "noElements": "No elements available.",
    "amount": "Amount",
    "adminLevel": "Admin level",
    "submit": "Save",
    "saving": "Saving…",
    "success": "Changes saved."
  }
};
