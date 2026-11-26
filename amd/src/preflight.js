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
 * Keeps the "Start attempt" button disabled until JS/connection check, active window focus check,
 * and reading acknowledgement checkbox are all satisfied. Immediately reflects focus loss with a
 * visible error state ("Incorrecto" / "Inactive") and restores green check when focus returns.
 *
 * @module     quizaccess_examguardian/preflight
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as Str from 'core/str';
import * as AgentDetector from 'quizaccess_examguardian/agent_detector';

/**
 * Update visual icon, border state, and status badge for a single checklist row.
 *
 * @param {HTMLElement|null} item Checklist item container.
 * @param {'ok'|'failed'|'pending'} rowState Visual check state.
 * @param {Object} labels Translated status strings.
 */
const updateCheckRow = (item, rowState, labels) => {
    if (!item) {
        return;
    }
    const isOk = rowState === 'ok';
    const isFailed = rowState === 'failed';

    item.classList.toggle('is-passed', isOk);
    item.classList.toggle('is-failed', isFailed);

    const icon = item.querySelector('[data-role="icon"]');
    const badge = item.querySelector('[data-role="status"]');

    if (icon) {
        icon.textContent = isOk ? '\u2713' : (isFailed ? '\u2715' : '\u25CB');
        icon.classList.toggle('text-success', isOk);
        icon.classList.toggle('text-danger', isFailed);
    }
    if (badge) {
        badge.textContent = isOk ? labels.ok : (isFailed ? labels.failed : labels.pending);
        badge.classList.toggle('text-bg-success', isOk);
        badge.classList.toggle('text-bg-danger', isFailed);
        badge.classList.toggle('text-bg-secondary', !isOk && !isFailed);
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
    const agentsRow = root.querySelector('[data-check="agents"]');

    let labels = {ok: 'Ready', failed: 'Inactive', pending: '...'};
    try {
        const fetched = await Str.get_strings([
            {key: 'preflight_status_ok', component: 'quizaccess_examguardian'},
            {key: 'preflight_status_failed', component: 'quizaccess_examguardian'},
            {key: 'preflight_status_pending', component: 'quizaccess_examguardian'},
        ]);
        labels = {ok: fetched[0], failed: fetched[1], pending: fetched[2]};
    } catch (e) {
        // Keep minimal fallback labels.
    }

    let windowFocused = document.hasFocus();

    /**
     * Evaluate checklist criteria and enable/disable the Start attempt button.
     */
    const evaluateAll = () => {
        const jsOk = true;
        const focusOk = !document.hidden && windowFocused;
        const agentsOk = agentsRow ? !AgentDetector.detectAutomationOrAgent().detected : true;
        const ackOk = Boolean(ackCheckbox && ackCheckbox.checked);

        updateCheckRow(jsRow, jsOk ? 'ok' : 'failed', labels);
        updateCheckRow(focusRow, focusOk ? 'ok' : 'failed', labels);
        if (agentsRow) {
            updateCheckRow(agentsRow, agentsOk ? 'ok' : 'failed', labels);
        }

        const allReady = jsOk && focusOk && agentsOk && ackOk;
        if (submitBtn) {
            submitBtn.disabled = !allReady;
            submitBtn.setAttribute('aria-disabled', allReady ? 'false' : 'true');
        }
    };

    if (ackCheckbox) {
        ackCheckbox.addEventListener('change', evaluateAll);
    }

    window.addEventListener('blur', () => {
        windowFocused = false;
        evaluateAll();
    });

    window.addEventListener('focus', () => {
        windowFocused = true;
        evaluateAll();
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            windowFocused = false;
        } else {
            windowFocused = document.hasFocus();
        }
        evaluateAll();
    });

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
