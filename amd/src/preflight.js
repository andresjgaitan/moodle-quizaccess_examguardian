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
 * Preflight automated technical checklist and start button gating.
 *
 * Keeps the "Start attempt" button disabled until JS/connection check, active window check,
 * and reading acknowledgement checkbox are all satisfied. Fullscreen is requested smoothly
 * upon entering attempt.php so browser navigation never triggers duplicate prompts.
 *
 * @module     quizaccess_examguardian/preflight
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as Str from 'core/str';

/**
 * Update visual checkmark and badge for a single checklist row.
 *
 * @param {HTMLElement|null} item Checklist item container.
 * @param {boolean} passed Whether the check passed.
 * @param {Object} labels Translated status strings.
 */
const updateCheckRow = (item, passed, labels) => {
    if (!item) {
        return;
    }
    item.classList.toggle('is-passed', passed);
    const icon = item.querySelector('[data-role="icon"]');
    const badge = item.querySelector('[data-role="status"]');

    if (icon) {
        icon.textContent = passed ? '\u2713' : '\u25CB';
        icon.classList.toggle('text-success', passed);
    }
    if (badge) {
        badge.textContent = passed ? labels.ok : labels.pending;
        badge.classList.toggle('text-bg-success', passed);
        badge.classList.toggle('text-bg-secondary', !passed);
    }
};

/**
 * Initialise preflight checklist verification.
 */
export const init = async() => {
    const root = document.querySelector('[data-region="eg-preflight"]');
    const form = document.getElementById('mod_quiz_preflight_form');

    if (!root || !form) {
        return;
    }

    const submitBtn = form.querySelector('input[name="submitbutton"], #id_submitbutton, button[type="submit"]');
    const ackCheckbox = form.querySelector('input[name="examguardian_ack"], #id_examguardian_ack');
    const jsRow = root.querySelector('[data-check="js"]');
    const focusRow = root.querySelector('[data-check="focus"]');

    let labels = {ok: 'OK', pending: '...'};
    try {
        const fetched = await Str.get_strings([
            {key: 'preflight_status_ok', component: 'quizaccess_examguardian'},
            {key: 'preflight_status_pending', component: 'quizaccess_examguardian'},
        ]);
        labels = {ok: fetched[0], pending: fetched[1]};
    } catch (e) {
        // Keep minimal fallback labels.
    }

    /**
     * Evaluate checklist criteria and enable/disable the Start attempt button.
     */
    const evaluateAll = () => {
        const jsOk = true;
        const focusOk = !document.hidden;
        const ackOk = Boolean(ackCheckbox && ackCheckbox.checked);

        updateCheckRow(jsRow, jsOk, labels);
        updateCheckRow(focusRow, focusOk, labels);

        const allReady = jsOk && focusOk && ackOk;
        if (submitBtn) {
            submitBtn.disabled = !allReady;
            submitBtn.setAttribute('aria-disabled', allReady ? 'false' : 'true');
        }
    };

    if (ackCheckbox) {
        ackCheckbox.addEventListener('change', evaluateAll);
    }

    document.addEventListener('visibilitychange', evaluateAll);
    window.addEventListener('focus', evaluateAll);
    window.addEventListener('blur', evaluateAll);

    // Mark legitimate transition from preflight into attempt.php so initial fullscreen prompt is neutral.
    form.addEventListener('submit', () => {
        try {
            window.sessionStorage.setItem('examguardian_nav_ts', String(Date.now()));
        } catch (e) {
            // Ignore storage errors in restricted contexts.
        }
    });

    evaluateAll();
};
