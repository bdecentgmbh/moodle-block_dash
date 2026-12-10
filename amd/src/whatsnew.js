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
 * What's new widget: mark everything as seen.
 *
 * @module     block_dash/whatsnew
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {setUserPreference} from 'core_user/repository';
import Notification from 'core/notification';

const SELECTOR = '[data-action="block_dash-whatsnew-seen"]';
let initialised = false;

/**
 * Store the time of the list as seen and replace the list by the message that nothing is new.
 *
 * @param {HTMLElement} button
 */
const markSeen = async(button) => {
    button.disabled = true;
    try {
        await setUserPreference('block_dash_whatsnew_seen', button.dataset.time);
        const widget = button.closest('.dash-glance-whatsnew');
        widget.querySelector('[data-region="whatsnew-list"]').remove();
        widget.querySelector('[data-region="whatsnew-seen"]').hidden = false;
        button.closest('[data-region="whatsnew-actions"]').remove();
    } catch (error) {
        button.disabled = false;
        Notification.exception(error);
    }
};

/**
 * Listen to the "Mark all as seen" buttons of the page.
 */
export const init = () => {
    if (initialised) {
        return;
    }
    initialised = true;
    document.addEventListener('click', (e) => {
        const button = e.target.closest(SELECTOR);
        if (button) {
            e.preventDefault();
            markSeen(button);
        }
    });
};
