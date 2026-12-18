/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.4.1-alpha
 * Revision : 34ddc84
 * Description : Assembles translated messages for the Spanish locale.
 */

import mergeMessages from './mergeMessages.js';
import shared from './es/shared.js';
import messages from './es/messages.js';
import artifacts from './es/artifacts.js';
import factions from './es/factions.js';
import merchant from './es/merchant.js';
import extensions from './es/extensions.js';
import welcome from './es/welcome.js';
import auth from './es/auth.js';
import changelog from './es/changelog.js';
import overview from './es/overview.js';
import admin from './es/admin.js';
import announcements from './es/announcements.js';
import declarations from './es/declarations.js';
import galaxy from './es/galaxy.js';
import moon from './es/moon.js';
import buildings from './es/buildings.js';
import research from './es/research.js';
import combat from './es/combat.js';
import fleet from './es/fleet.js';
import officers from './es/officers.js';
import unitCatalog from './es/unit-catalog.js';
import shipyard from './es/shipyard.js';
import defences from './es/defences.js';

export default mergeMessages(shared, messages, artifacts, factions, merchant, extensions, welcome, auth, changelog, overview, admin, announcements, declarations, galaxy, moon, buildings, research, combat, fleet, officers, unitCatalog, shipyard, defences);
