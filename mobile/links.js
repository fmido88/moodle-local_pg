// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Moodle app code that opens the links to pages of local_pg (p.php, index.php and the router) in the app.
 * "this" gives access to the app services and PG_STRINGS is added by the server.
 *
 * @copyright   2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const context = this;

/**
 * A number from a text, to give each linked page its own route.
 *
 * @param {string} text The text.
 * @return {number}
 */
const hashOf = (text) => {
    let hash = 0;
    for (let i = 0; i < text.length; i++) {
        hash = ((hash << 5) - hash + text.charCodeAt(i)) | 0;
    }
    return Math.abs(hash);
};

/**
 * Handler of the links to pages.
 */
class PgLinkHandler extends this.CoreContentLinksHandlerBase {

    constructor() {
        super();

        this.name = 'PluginLocalPg';
        this.priority = 0;
        this.pattern = new RegExp(
            '/local/pg/(?:index|p)\\.php(?:/[A-Za-z0-9_-]+|\\?.*(?:id|page|shortname)=)|/local_pg/[A-Za-z0-9_-]+/?(?:[?#].*)?$'
        );
    }

    getActions(siteIds, url) {
        return [{
            action: async(siteId) => {
                const navigator = context.CoreNavigatorService;
                if (!navigator || typeof navigator.navigateToSitePath !== 'function') {
                    context.CoreDomUtilsProvider.showAlert('', PG_STRINGS.linkerror);
                    return;
                }
                await navigator.navigateToSitePath('siteplugins/content/local_pg/mobile_page/' + hashOf(url), {
                    params: {
                        // The bar shows the title only when it is set, the page itself shows its own name.
                        title: PG_STRINGS.pages,
                        args: {url: url},
                    },
                    siteId: siteId,
                });
            },
        }];
    }

}

this.CoreContentLinksDelegate.registerHandler(new PgLinkHandler());
