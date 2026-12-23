/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Assembles translated messages for the Italian locale.
 */

import mergeMessages from './mergeMessages.js';
import shared from './it/shared.js';
import messages from './it/messages.js';
import artifacts from './it/artifacts.js';
import factions from './it/factions.js';
import merchant from './it/merchant.js';
import extensions from './it/extensions.js';
import welcome from './it/welcome.js';
import auth from './it/auth.js';
import changelog from './it/changelog.js';
import overview from './it/overview.js';
import admin from './it/admin.js';
import announcements from './it/announcements.js';
import declarations from './it/declarations.js';
import galaxy from './it/galaxy.js';
import moon from './it/moon.js';
import buildings from './it/buildings.js';
import research from './it/research.js';
import combat from './it/combat.js';
import fleet from './it/fleet.js';
import officers from './it/officers.js';
import unitCatalog from './it/unit-catalog.js';
import shipyard from './it/shipyard.js';
import defences from './it/defences.js';

export default mergeMessages(shared, messages, artifacts, factions, merchant, extensions, welcome, auth, changelog, overview, admin, announcements, declarations, galaxy, moon, buildings, research, combat, fleet, officers, unitCatalog, shipyard, defences);
